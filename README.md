# 📘 Library OS - Hệ Thống Quản Lý Thư Viện Hiện Đại

![Banner](https://img.shields.io/badge/Design-Modern_Library_Blue-2563EB?style=for-the-badge)
![Version](https://img.shields.io/badge/Version-2.5_Premium-emerald?style=for-the-badge)
![Platform](https://img.shields.io/badge/Platform-XAMPP_/_PHP_8.2-orange?style=for-the-badge)

## 🌟 Giới Thiệu
**Library OS** là một giải pháp quản lý thư viện số toàn diện, được xây dựng trên nền tảng triết lý thiết kế **Modern Library Blue**. Hệ thống không chỉ đơn thuần là một công cụ quản lý, mà còn là một trải nghiệm số tinh tế, tập trung vào sự tối giản, hiệu năng và tính chuyên nghiệp cao, giúp kết nối tri thức với độc giả một cách thông minh nhất.

---

## ✨ Tính Năng Nổi Bật

### 🧑‍💻 Trải Nghiệm Độc Giả (Public Interface)
- **Trang chủ năng động**: Tự động hiển thị **Sách mượn nhiều nhất** dựa trên dữ liệu giao dịch thực tế, giúp độc giả dễ dàng tiếp cận các tựa sách phổ biến.
- **Hệ thống đặt sách Online**: Quy trình đặt giữ chỗ (Reservation) thông minh với cơ chế tự động hủy sau 30 phút để đảm bảo luân chuyển sách tối ưu.
- **Tìm kiếm đa năng**: Bộ lọc sách nâng cao theo danh mục, tác giả và ISBN với giao diện trực quan.
- **Trung tâm thông báo**: Hệ thống nhắc nhở tự động về hạn trả sách, gia hạn thẻ thư viện và cập nhật trạng thái yêu cầu cá nhân.

### 🛡️ Quản Trị Hệ Thống (Admin Panel)
- **Dashboard hiện đại**: Giao diện thống kê tinh gọn, loại bỏ các chi tiết thừa, tập trung vào các chỉ số vận hành quan trọng (Doanh thu, Mượn trong ngày, Sách quá hạn). Biểu đồ xu hướng hoạt động được tối ưu hiển thị mượt mà.
- **Tìm kiếm toàn cục (Global Search)**: Thanh tìm kiếm thông minh tại Topbar cho phép truy xuất nhanh thông tin Sách, Độc giả và Mã thẻ từ bất kỳ trang nào.
- **Quản lý Danh mục & Phân loại**: Hệ thống phân loại sách linh hoạt với bộ lọc và sắp xếp theo số lượng đầu sách thực tế.
- **Báo cáo động & Xuất dữ liệu**: Tích hợp bộ lọc thời gian (theo tháng) ngay trên Dashboard báo cáo. Hỗ trợ xuất dữ liệu giao dịch, tài chính ra tệp **Excel** và **PDF** theo đúng tháng được chọn.
- **Tối ưu UI/UX toàn diện**: Khắc phục triệt để tình trạng đè lấp giao diện (overlap) trên các trang quản lý phụ (Thêm sách, Xem hồ sơ độc giả), mang lại trải nghiệm nhất quán 100% với sidebar.
- **Tự động hóa tác vụ**: Chạy các script tự động để nhắc nhở hết hạn thẻ và dọn dẹp các yêu cầu đặt chỗ quá hạn.

---

## 🛠️ Công Nghệ & Kiến Trúc

- **Backend Core**: PHP 8.2+ với kiến trúc hướng Module, sử dụng **PDO** để tương tác cơ sở dữ liệu an toàn.
- **Frontend Framework**: **Tailwind CSS v4** với hệ thống Design Tokens tùy chỉnh, mang lại giao diện đồng nhất và hiệu năng tải trang vượt trội.
- **Dependency Management**: Tích hợp **Composer** cho các thư viện PHPMailer, SimpleXLSXGen, đảm bảo tính mở rộng dễ dàng qua `vendor/autoload.php`.
- **Thiết kế**: Ngôn ngữ thiết kế tối giản sử dụng Inter Font và Material Symbols, tập trung vào UX sạch sẽ và tính dễ dùng.

---

## 📂 Cấu Trúc File & Chức Năng

```text
qltv/
├── admin/              # Hệ thống quản lý dành cho Thủ thư/Admin
│   ├── activities/     # Nhật ký hoạt động của quản trị viên và hệ thống
│   ├── books/          # Module quản lý đầu sách và bản sao
│   ├── categories/     # Quản lý danh mục phân loại sách
│   ├── includes/       # Các thành phần giao diện dùng chung (Sidebar, Topbar)
│   ├── publishers/     # Quản lý thông tin nhà xuất bản
│   ├── reports/        # Trung tâm phân tích và xuất dữ liệu báo cáo
│   ├── transactions/   # Điều hành mượn/trả và yêu cầu gia hạn
│   ├── users/          # Quản lý hồ sơ độc giả và thẻ thành viên
│   ├── index.php       # Dashboard điều hành tổng quan
│   ├── search.php      # Công cụ tìm kiếm toàn cục dành cho Admin
│   └── test_session.php # Script kiểm tra phiên làm việc (Session)
├── api/                # Các API Endpoint xử lý AJAX (Giỏ hàng, Thông báo, Đặt chỗ)
├── assets/             # Lưu trữ tài nguyên tĩnh (Static Assets)
│   ├── css/            # Các tệp stylesheet CSS (bao gồm index.css)
│   ├── img/            # Hình ảnh tĩnh sử dụng trên giao diện
│   └── js/             # Script xử lý tương tác phía client (Javascript)
├── auth/               # Module bảo mật và xác thực người dùng
│   ├── forgot_password.php # Khôi phục mật khẩu (Gửi mã qua Email bằng PHPMailer)
│   ├── login.php       # Giao diện Đăng nhập hệ thống
│   ├── logout.php      # Đăng xuất và dọn dẹp dữ liệu phiên làm việc
│   └── register.php    # Form Đăng ký tài khoản độc giả mới
├── config/             # Thông số cấu hình kết nối Database & Hệ thống
├── includes/           # Thư viện dùng chung cho toàn bộ hệ thống
│   ├── public_navbar.php # Thanh điều hướng tập trung cho trang Public
│   ├── public_footer.php # Chân trang chuẩn hóa
│   ├── functions.php     # Thư viện logic nghiệp vụ tập trung
│   └── header_meta.php   # Cấu hình Design Tokens & Tailwind
├── node_modules/       # Thư viện và dependencies cài đặt qua npm
├── public/             # Các trang tương tác công cộng hiển thị cho Độc giả
├── reader/             # Khu vực dành riêng cho độc giả đã đăng nhập (Quản lý hồ sơ, thẻ)
├── scratch/            # Không gian lưu trữ tạm thời các file test, nháp
├── src/                # Mã nguồn gốc hoặc thành phần chưa qua build
├── tools/              # Các công cụ và script hỗ trợ quá trình phát triển
├── uploads/            # Lưu trữ dữ liệu tải lên của hệ thống (Bìa sách, Avatar)
├── vendor/             # Thư viện PHP bên thứ 3 quản lý bằng Composer (PHPMailer...)
├── composer.json       # Tệp cấu hình thư viện và dependencies của PHP
├── composer.lock       # Khóa phiên bản cụ thể cho các thư viện Composer
├── package.json        # Cấu hình dự án npm và các script Node.js (DevDependencies)
├── package-lock.json   # Khóa phiên bản cụ thể cho các thư viện npm
├── tailwind.config.js  # Tệp định nghĩa cấu hình, custom theme cho Tailwind CSS
├── debug_redirect.log  # File log ghi nhận lịch sử lỗi và debug hệ thống
├── diag.php            # Công cụ chẩn đoán trạng thái môi trường và kết nối DB
├── README.md           # Tài liệu hướng dẫn (Tệp này)
└── index.php           # Cổng vào trang chủ (Landing Page)
```

---

## 🚀 Cài Đặt Nhanh

1.  **Môi trường**: XAMPP/WAMP với PHP >= 8.1.
2.  **Database**: Import tệp SQL vào MySQL (Tên DB: `library_management_system`).
3.  **Cấu hình**:
    - Cập nhật thông tin kết nối trong `config/database.php`.
    - Điều chỉnh đường dẫn gốc trong `includes/functions.php` (hàm `getBaseUrl()`).
4.  **Tự động hóa**: Thiết lập Cron Job gọi đến `admin/users/cron_card_expiry_reminder.php` hàng ngày để tự động gửi thông báo nhắc nhở độc giả.

---

## 📝 Liên Hệ & Hỗ Trợ

- **Phát triển**: Trần Đăng Khôi (kou-d)
- **Email**: tdkhoii.018@gmail.com
- **Số điện thoại**: +84 0918646030
- **Địa chỉ**: 64 Trần Chiên, Cái Răng, Cần Thơ (Đại học Tây Đô)
- **GitHub**: [https://github.com/kou-d/LMS](https://github.com/kou-d/LMS)

---
*© 2026 Library OS. Giải pháp công nghệ hiện đại cho tri thức tương lai.*
