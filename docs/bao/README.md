Minh chứng TV5 - Nguyễn Trần Gia Bảo (126000679)
Nhật ký AI - Nguyễn Trần Gia Bảo (126000679)

Lần 1: Cài Google Analytics bằng Site Kit by Google

- AI gợi ý cài plugin Site Kit by Google để kết nối Google Analytics nhanh hơn.
- Sai: Site Kit quá nặng với hosting miễn phí, từng gây lỗi sập trang (PHP Fatal Error) trên bản thử nghiệm trước đó.
- Cách sửa: bỏ Site Kit, gắn mã `GTM-WJGGCZ7X` thẳng vào Header bằng plugin nhẹ WPCode. Google Analytics vẫn nhận thẻ xanh, còn PageSpeed đạt Mobile 93 / Desktop 96.

Lần 2: Xử lý lỗi sitemap "Không thể tìm nạp" trên Google Search Console

- Khi mới gửi `/sitemap_index.xml`, Search Console báo đỏ "Không thể tìm nạp", dễ nghĩ nhầm là Rank Math cấu hình sai.
- Sai: kiểm tra trên trình duyệt vẫn mở ra file XML hợp lệ đủ 4 mục; nguyên nhân thật là do hosting chặn kết nối từ bên ngoài (HTTP 503).
- Cách sửa: không xóa hay cài lại Rank Math, theo dõi và gửi lại sau khi hosting ổn định. Kết quả chuyển sang xanh "Thành công".

Lần 3: Lỗi hai dòng trống thừa trước thẻ `<?xml` của sitemap

- Trên bản thử nghiệm, file sitemap XML báo lỗi hiển thị dù đã bật Rank Math.
- Sai: nếu chỉ nhìn giao diện trình duyệt rất khó nhận ra; kiểm tra nội dung thô thì thấy dư 2 dòng trống trước thẻ `<?xml`.
- Cách sửa: xóa khoảng trắng thừa để thẻ `<?xml` nằm ngay đầu file, nhờ đó khi qua tên miền `moewdauroi.id.vn` sitemap chạy chuẩn từ đầu.

Lần 4: Dán thủ công file `robots.txt`

- Tài liệu AI gợi ý ban đầu soạn sẵn một mẫu `robots.txt` để dán thủ công vào WordPress.
- Sai: Rank Math SEO đã tự động sinh sẵn `robots.txt` kèm dòng `Sitemap: https://moewdauroi.id.vn/sitemap_index.xml`, nếu dán đè sẽ bị trùng dòng.
- Cách sửa: kiểm tra mục chỉnh sửa `robots.txt` trong Rank Math trước khi làm và giữ nguyên cấu hình tự động.
