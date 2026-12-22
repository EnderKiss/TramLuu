# Trạm Lưu

Cửa hàng game console viết bằng PHP thuần và MariaDB, dùng cho bài tập nhóm trên Windows 64-bit.

## Mở web

1. Clone kho GitHub hoặc tải **Code → Download ZIP** rồi giải nén toàn bộ.
2. Nhấp đúp **run.bat**. Chương trình tự bật MySQL của XAMPP nếu cần, chờ kết nối rồi mở [Trạm Lưu](http://127.0.0.1:18087/) trên trình duyệt. Không cần mở XAMPP Control Panel, bật Apache hay nhập SQL.
3. Giữ cửa sổ lệnh mở khi dùng web. Nhấn **Enter** trong cửa sổ đó để dừng web. Đóng riêng tab trình duyệt vẫn để máy chủ chạy.

Nếu **run.bat** đã bật MySQL, Trạm Lưu sẽ yêu cầu chính tiến trình đó dừng khi tắt web. Nếu MySQL đã chạy từ trước hoặc được khởi động lại bằng cách khác, Trạm Lưu sẽ giữ nguyên. MariaDB riêng của bản demo vẫn dừng cùng web.

Lần đầu dùng XAMPP, chương trình cần MySQL trên cổng 3306 với tài khoản `root` và mật khẩu trống theo mặc định. Nếu chưa tìm thấy XAMPP, chọn thư mục chứa `xampp-control.exe` theo lời nhắc rồi kiểm tra lại. Đường dẫn được lưu cho lần sau. Nếu thiếu môi trường, bạn có thể chọn cài tự động từ `tools/`.

## Tài khoản mẫu

| Vai trò | Đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị | `admin` | `123456` |
| Khách hàng | `demo@example.com` | `TramLuu123` |

Mỗi máy có dữ liệu riêng. Chỉ dùng cho demo cục bộ. Thanh toán QR là mô phỏng.

## Chỉnh sửa

Sửa trực tiếp trong `app/` và `public/`, sau đó tải lại trang. Thư mục `database/` chứa cấu trúc và dữ liệu khởi tạo. Không gửi thư mục `runtime/` vì có cấu hình, phiên đăng nhập và dữ liệu của máy.
