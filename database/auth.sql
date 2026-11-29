-- =========================================================
-- PHÂN QUYỀN (RBAC): người dùng -> vai trò -> quyền
--
-- File này chạy được nhiều lần (idempotent):
--   * Cài mới bằng Docker: được nạp tự động (03-auth.sql)
--   * CSDL đang có dữ liệu: chạy thủ công
--       docker compose exec -T db sh -c \
--         'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
--         < database/auth.sql
-- =========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
    RoleID INT AUTO_INCREMENT PRIMARY KEY,
    RoleCode VARCHAR(50) NOT NULL,
    RoleName VARCHAR(100) NOT NULL,
    Description VARCHAR(255),
    CONSTRAINT uq_roles_code UNIQUE (RoleCode)
) CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    PermissionID INT AUTO_INCREMENT PRIMARY KEY,
    PermissionCode VARCHAR(100) NOT NULL,
    PermissionName VARCHAR(150) NOT NULL,
    ModuleName VARCHAR(100) NOT NULL,
    SortOrder INT NOT NULL DEFAULT 0,
    CONSTRAINT uq_permissions_code UNIQUE (PermissionCode)
) CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    RoleID INT NOT NULL,
    PermissionID INT NOT NULL,
    PRIMARY KEY (RoleID, PermissionID),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (RoleID) REFERENCES roles(RoleID)
        ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (PermissionID) REFERENCES permissions(PermissionID)
        ON DELETE CASCADE
) CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Tài khoản đăng nhập trang quản trị (khác với tài khoản khách hàng)
CREATE TABLE IF NOT EXISTS users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(100) NOT NULL,
    Email VARCHAR(255) NOT NULL,
    PasswordHash VARCHAR(255) NOT NULL,
    RoleID INT NOT NULL,
    EmployeeID INT NULL,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    LastLoginAt DATETIME NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_users_email UNIQUE (Email),
    CONSTRAINT fk_users_role
        FOREIGN KEY (RoleID) REFERENCES roles(RoleID),
    CONSTRAINT fk_users_employee
        FOREIGN KEY (EmployeeID) REFERENCES employees(EmployeeID)
        ON DELETE SET NULL
) CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- Vai trò
-- ---------------------------------------------------------
INSERT IGNORE INTO roles (RoleCode, RoleName, Description)
VALUES
    ('admin', 'Quản trị viên', 'Toàn quyền hệ thống'),
    ('sales', 'Nhân viên bán hàng', 'Xử lý đơn hàng và chăm sóc khách hàng'),
    ('warehouse', 'Nhân viên kho', 'Quản lý sản phẩm, danh mục, vận chuyển');

-- ---------------------------------------------------------
-- Quyền: <module>.view = xem, <module>.manage = thêm/sửa/xóa
-- ---------------------------------------------------------
INSERT IGNORE INTO permissions
    (PermissionCode, PermissionName, ModuleName, SortOrder)
VALUES
    ('dashboard.view',    'Xem dashboard',              'Dashboard',  10),
    ('categories.view',   'Xem danh mục',               'Danh mục',   20),
    ('categories.manage', 'Thêm / sửa / xóa danh mục',  'Danh mục',   21),
    ('products.view',     'Xem sản phẩm',               'Sản phẩm',   30),
    ('products.manage',   'Thêm / sửa / xóa sản phẩm',  'Sản phẩm',   31),
    ('customers.view',    'Xem khách hàng',             'Khách hàng', 40),
    ('customers.manage',  'Sửa / xóa khách hàng',       'Khách hàng', 41),
    ('orders.view',       'Xem đơn hàng',               'Đơn hàng',   50),
    ('orders.manage',     'Cập nhật trạng thái đơn',    'Đơn hàng',   51),
    ('shippers.view',     'Xem đơn vị vận chuyển',      'Vận chuyển', 60),
    ('shippers.manage',   'Thêm / sửa / xóa vận chuyển','Vận chuyển', 61),
    ('users.manage',      'Quản lý tài khoản & phân quyền', 'Hệ thống', 90);

-- admin: tất cả quyền (trong code admin cũng luôn được toàn quyền)
INSERT IGNORE INTO role_permissions (RoleID, PermissionID)
SELECT r.RoleID, p.PermissionID
FROM roles r
CROSS JOIN permissions p
WHERE r.RoleCode = 'admin';

-- sales
INSERT IGNORE INTO role_permissions (RoleID, PermissionID)
SELECT r.RoleID, p.PermissionID
FROM roles r
JOIN permissions p ON p.PermissionCode IN (
    'dashboard.view',
    'categories.view',
    'products.view',
    'customers.view', 'customers.manage',
    'orders.view', 'orders.manage',
    'shippers.view'
)
WHERE r.RoleCode = 'sales';

-- warehouse
INSERT IGNORE INTO role_permissions (RoleID, PermissionID)
SELECT r.RoleID, p.PermissionID
FROM roles r
JOIN permissions p ON p.PermissionCode IN (
    'dashboard.view',
    'categories.view', 'categories.manage',
    'products.view', 'products.manage',
    'orders.view',
    'shippers.view', 'shippers.manage'
)
WHERE r.RoleCode = 'warehouse';

-- ---------------------------------------------------------
-- Tài khoản mặc định (ĐỔI MẬT KHẨU sau khi đăng nhập lần đầu)
--   admin@shop.local / Admin@123
--   sales@shop.local / Sales@123
--   kho@shop.local   / Kho@123
-- ---------------------------------------------------------
INSERT IGNORE INTO users (FullName, Email, PasswordHash, RoleID, EmployeeID)
SELECT 'Quản trị viên', 'admin@shop.local',
       '$2y$10$QOgQrFnZkHIgcal21utcyuFNL4V1uWyAXvaoF8nYuEbbqFSO2AkGm',
       RoleID, NULL
FROM roles WHERE RoleCode = 'admin';

INSERT IGNORE INTO users (FullName, Email, PasswordHash, RoleID, EmployeeID)
SELECT 'Nhân viên bán hàng', 'sales@shop.local',
       '$2y$10$VNrcshWqmVIeOHu/CNOr/e/Meb/GXmfVvXMCtHSBN2xQ1sDUfiLUy',
       RoleID, NULL
FROM roles WHERE RoleCode = 'sales';

INSERT IGNORE INTO users (FullName, Email, PasswordHash, RoleID, EmployeeID)
SELECT 'Nhân viên kho', 'kho@shop.local',
       '$2y$10$5CTTrSV.XETrhknTwWTxoeYdsS.WkQRozO9zAkO4l9D0M5z8vsf.G',
       RoleID, NULL
FROM roles WHERE RoleCode = 'warehouse';
