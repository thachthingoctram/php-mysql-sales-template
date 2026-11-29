# Phân quyền trang quản trị (RBAC)

Mô hình: **Tài khoản (users) → Vai trò (roles) → Quyền (permissions)**, liên kết qua bảng `role_permissions`.
Tài khoản quản trị tách riêng với tài khoản khách hàng (`customers`), session dùng khóa `admin_user_id` nên không ảnh hưởng giỏ hàng.

## Cài đặt

- Cài mới bằng Docker: `database/auth.sql` được nạp tự động (đã thêm vào `compose.yaml`).
- CSDL đang chạy sẵn dữ liệu (volume `mysql_data` đã có): chạy thủ công một lần

```bash
docker compose exec -T db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < database/auth.sql
```

## Tài khoản mặc định (đổi mật khẩu sau lần đăng nhập đầu tại /admin/profile.php)

| Email              | Mật khẩu  | Vai trò            |
|--------------------|-----------|--------------------|
| admin@shop.local   | Admin@123 | Quản trị viên      |
| sales@shop.local   | Sales@123 | Nhân viên bán hàng |
| kho@shop.local     | Kho@123   | Nhân viên kho      |

## Quyền mặc định

| Quyền               | Admin | Bán hàng | Kho |
|---------------------|:-----:|:--------:|:---:|
| dashboard.view      | ✔ | ✔ | ✔ |
| categories.view     | ✔ | ✔ | ✔ |
| categories.manage   | ✔ |   | ✔ |
| products.view       | ✔ | ✔ | ✔ |
| products.manage     | ✔ |   | ✔ |
| customers.view      | ✔ | ✔ |   |
| customers.manage    | ✔ | ✔ |   |
| orders.view         | ✔ | ✔ | ✔ |
| orders.manage       | ✔ | ✔ |   |
| shippers.view       | ✔ | ✔ | ✔ |
| shippers.manage     | ✔ |   | ✔ |
| users.manage        | ✔ |   |   |

Admin chỉnh ma trận này tại **/admin/roles/**. Vai trò admin luôn toàn quyền.

## Dùng trong code

```php
require_once '/var/www/src/config/auth.php';
require_permission('products.manage');   // chưa đăng nhập -> /admin/login.php, thiếu quyền -> 403
```

```php
<?php if (can('products.manage')): ?>
  <a href="edit.php?id=1">Sửa</a>
<?php endif; ?>
```

Khi thêm chức năng mới: thêm dòng vào bảng `permissions`, gọi `require_permission()` ở đầu trang,
và (nếu cần) thêm mục vào `src/includes/admin/navbar.php`.

## Quy tắc an toàn

- Không tự xóa, tự khóa hoặc tự đổi vai trò của chính mình.
- Chỉ admin mới gán vai trò admin, sửa/xóa tài khoản admin, và vào trang phân quyền.
- Quyền đọc lại từ CSDL mỗi lần tải trang: khóa tài khoản / đổi quyền có hiệu lực ngay.
- Sai mật khẩu 5 lần sẽ bị khóa đăng nhập 60 giây; các form dùng CSRF token; đăng xuất bằng POST.
