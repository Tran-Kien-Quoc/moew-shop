=== Meow Paw Quest - Trò Chơi Mèo Đổi Voucher ===
Contributors: Meow Paw Quest Studio
Requires at least: 5.8
Requires PHP: 7.4
Tested up to: 6.7
Stable tag: 1.2.2
License: GPLv2 or later

Trò chơi chibi chăm sóc mèo hằng ngày cho WordPress & WooCommerce: tương tác trực tiếp trong phòng mèo (kéo khay đồ ăn, đùa với Cat Wand / Cat Stick, bấm xô cát tự thay, kéo cây lược chải lông, bấm camera góc nhà chụp ảnh, kéo xẻng dọn chất thải), tự động đổi cảnh Ngày/Đêm theo giờ thực, tăng cấp mở khóa 3 danh hiệu, chuỗi Streak ngày truy cập, đổi mã giảm giá 15% / 20% / 30% lưu trữ riêng biệt bằng MySQL.

== Cài đặt nhanh ==
1. Tải file `meow-paw-quest.zip` lên tại **WordPress Admin → Plugins → Add New → Upload Plugin**.
2. Nhấn **Activate (Kích hoạt)** — plugin tự động tạo 7 bảng MySQL riêng biệt.
3. Gắn shortcode `[meow_paw_quest]` vào bất kỳ trang nào (ví dụ `/tro-choi-meo/`) HOẶC sử dụng trực tiếp tab **Trò chơi Mèo** trong trang Tài khoản WooCommerce.
4. Gắn shortcode `[meow_paw_auth]` vào trang **Đăng nhập / Đăng ký** riêng (ví dụ `/dang-nhap-meo/`) rồi dán URL vào **Meow Paw Quest → Cài đặt**.
5. Vào **WordPress Admin → Meow Paw Quest** để chỉnh giá điểm của 3 gói voucher (15%, 20%, 30%), xem tài khoản đã đăng ký, theo dõi khách hàng, điều chỉnh điểm và bật/tắt nút nổi.

== 6 Nhiệm vụ hằng ngày ==
1. Cho mèo ăn: +5 EXP, +5 Paw Points
2. Chơi với mèo: +10 EXP, +10 Paw Points
3. Thay cát cho mèo: +10 EXP, +10 Paw Points
4. Chải lông cho mèo: +5 EXP, +5 Paw Points
5. Chụp ảnh cho mèo: +10 EXP, +10 Paw Points
6. Dọn chất thải cho mèo: +15 EXP, +15 Paw Points

== Hệ thống 3 cấp độ & Danh hiệu ==
- Cấp 1: Người nuôi mèo (100 EXP để lên Cấp 2)
- Cấp 2: Con siêu sen (200 EXP để lên Cấp 3)
- Cấp 3: Hoàng thượng yêu con sen (300 EXP đỉnh cao)

== 8 Bảng MySQL riêng biệt ==
0. `{prefix}mpq_customer_profiles` — Thông tin đăng ký khách hàng (Họ tên, Username, Email, SĐT, Tên bé mèo, Ngày đăng ký, Đăng nhập gần nhất, Số lần đăng nhập — mật khẩu do WordPress mã hóa)
1. `{prefix}mpq_player_points` — Điểm Paw Points (số dư, tổng kiếm được, tổng đã đổi)
2. `{prefix}mpq_player_progress` — Cấp độ, EXP hiện tại, tổng EXP, danh hiệu
3. `{prefix}mpq_player_streaks` — Chuỗi ngày truy cập Streak hiện tại & kỷ lục
4. `{prefix}mpq_quest_logs` — Lịch sử hoàn thành nhiệm vụ theo ngày (chống gian lận UNIQUE key)
5. `{prefix}mpq_voucher_store` — Cấu hình 3 gói voucher 15%, 20%, 30%
6. `{prefix}mpq_user_vouchers` — Kho mã voucher khách đã đổi + liên kết WC_Coupon
7. `{prefix}mpq_activity_logs` — Nhật ký giao dịch cộng/trừ điểm để kiểm toán

== Đảm bảo không xung đột với 11 plugin ==
- Contact Form 7: Tiền tố độc lập `mpq-`, không ảnh hưởng CSS/JS/REST của CF7.
- Limit Login Attempts Reloaded: Dùng xác thực chuẩn WordPress, không hook login.
- Payoneer Checkout: Tự động không nạp CSS/JS trên trang Cart / Checkout / Order-pay.
- Rank Math SEO: Không can thiệp meta tags, title hay schema.
- Really Simple Security: Tuân thủ HTTPS URL động, CSRF nonce, `$wpdb->prepare()`, escape XSS.
- Tidio Chat: Nút mở nổi mặc định đặt góc trái dưới để tránh trùng khung chat góc phải.
- UpdraftPlus: Toàn bộ bảng dùng `$wpdb->prefix` chuẩn để tự động sao lưu & khôi phục.
- W3 Total Cache: HTML shortcode an toàn cho cache; dữ liệu người chơi & fresh nonce luôn tải qua AJAX kèm header `no-store`.
- WooCommerce: Khai báo HPOS compatibility, tự động tạo mã `WC_Coupon` 1 lần dùng giới hạn email khách hàng.
- WooCommerce PayPal Payments: Tách biệt hoàn toàn khỏi luồng & trang thanh toán.
- WPCode Lite: PHP bọc `class_exists`, JS bọc IIFE strict, CSS giới hạn tuyệt đối trong `.mpq-app-root`.
