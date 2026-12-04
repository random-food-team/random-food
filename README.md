# RandomFood

RandomFood là website giúp người dùng khám phá và lựa chọn món ăn phù hợp cho mỗi bữa ăn. Ứng dụng hỗ trợ tìm kiếm, lọc món theo danh mục và vùng miền, cũng như chọn món ngẫu nhiên.

Website được xây dựng bằng PHP theo mô hình MVC, sử dụng MySQL để lưu trữ dữ liệu và có giao diện responsive. Các luồng chính gồm Guest Flow, User Flow và Admin Flow, với những chức năng như quản lý món yêu thích, lịch sử lựa chọn, hồ sơ người dùng và đánh giá món ăn.

## Đăng nhập bằng Google

Trong Google Cloud Console, thêm Authorized redirect URI sau vào OAuth 2.0 Client:

```text
https://randomfood.freepage.cc/oauth-google-callback
```

OAuth credentials được lưu trong `models/oauth.local.php`, file này đã được bỏ qua trong Git. Có thể thay thế bằng các biến môi trường:

```text
GOOGLE_CLIENT_ID
GOOGLE_CLIENT_SECRET
GOOGLE_REDIRECT_URI
```
