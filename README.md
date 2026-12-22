# Trạm Lưu

Cửa hàng game console viết bằng PHP thuần và MariaDB, dùng cho bài tập nhóm trên Windows 64-bit.

## Mở web

1. Clone kho GitHub hoặc tải **Code → Download ZIP** rồi giải nén toàn bộ.
2. Nếu đã cài XAMPP, bật **MySQL** trong XAMPP Control Panel. Lần đầu khởi tạo dùng cổng 3306, tài khoản `root` và mật khẩu trống theo mặc định.
3. Nhấp đúp **run.bat**. Nếu thiếu môi trường, chọn **1** để tự cài hoặc chọn thư mục XAMPP, **2** để cài riêng phần thiếu từ `tools/`. Không cần bật Apache hay nhập SQL.
4. Trình duyệt tự mở [Trạm Lưu](http://127.0.0.1:18087/). Giữ cửa sổ lệnh mở khi dùng web. Nhấn **Enter** trong cửa sổ đó để tắt.

Các lần sau, mở lại **run.bat** trong cùng thư mục. Nếu dùng MySQL của XAMPP, bật MySQL trước.

## Tài khoản mẫu

| Vai trò | Đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị | `admin` | `123456` |
| Khách hàng | `demo@example.com` | `TramLuu123` |

Mỗi máy có dữ liệu riêng. Chỉ dùng cho demo cục bộ. Thanh toán QR là mô phỏng.

## Chỉnh sửa

Sửa trực tiếp trong `app/` và `public/`, sau đó tải lại trang. Thư mục `database/` chứa cấu trúc và dữ liệu khởi tạo. Không gửi thư mục `runtime/` vì có cấu hình, phiên đăng nhập và dữ liệu của máy.
