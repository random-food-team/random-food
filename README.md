# RandomFood — Website Gợi Ý Món Ăn Ngẫu Nhiên

Website chọn món ăn ngẫu nhiên viết bằng **PHP 8.1+ (OOP)** theo mô hình **MVC**, kết nối **MySQL (PDO)** và thiết kế giao diện responsive.

## Cấu trúc thư mục MVC

- `index.php`: Front controller, khởi tạo session và CSRF token.
- `.htaccess`: Định tuyến Clean URL về `index.php` và bảo vệ file cấu hình/SQL.
- `controllers/BaseController.php`, `controllers/AppController.php`: Lớp Controller cha (CSRF, Flash, Upload ảnh an toàn, Redirect) và Controller điều phối chính.
- `models/Database.php`, `models/BaseModel.php`, `models/FoodModel.php`: Kết nối PDO, lớp Model cha và lớp xử lý nghiệp vụ MySQL.
- `database/randomfood.sql`: File SQL tạo bảng và dữ liệu mẫu đầy đủ.
- `views/layout.php`, `views/shared.php`, `views/guest/`, `views/user/`, `views/admin/`: Tầng giao diện tách riêng theo vai trò.

## Hướng dẫn cài đặt trên XAMPP (Localhost)

1. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
2. Mở `http://localhost/phpmyadmin`, tạo hoặc chạy file `database/randomfood.sql` trong tab **SQL** / **Nhập**.
3. Tạo file `models/database.local.php` với nội dung:
   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'port' => '3306',
       'name' => 'randomfood',
       'user' => 'root',
       'password' => '',
   ];
   ```
4. Truy cập `http://localhost/random-food-main/` trên trình duyệt.

## Tài khoản mẫu để kiểm thử

- **Thành viên:** `minhanh@example.com` — Mật khẩu: `123456`
- **Quản trị viên (Admin):** `giabao@example.com` — Mật khẩu: `123456`
