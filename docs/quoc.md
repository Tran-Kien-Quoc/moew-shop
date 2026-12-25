# Nhật ký dùng AI - Quốc

Người ghi: Trần Kiến Quốc
Công cụ: Claude (chat)

## Lần 1: Đổi nameserver tên miền

- AI gợi ý vào "Cài đặt DNS" trong Tenten để đổi máy chủ tên miền.
- Sai: menu đúng là "Cài đặt NS" trong Quản lý dịch vụ tên miền.
- Cách sửa: đổi NS1 và NS2 thành ns1.infinityfree.com và ns2.infinityfree.com, để trống NS3.

## Lần 2: Tạo tài khoản hosting

- AI ban đầu gợi ý thêm tên miền vào tài khoản hosting cũ.
- Sai: bản InfinityFree mới cần tạo tài khoản riêng cho mỗi website.
- Khi đặt tên tài khoản dài, hệ thống báo lỗi "A DNS error occurred". Sửa bằng cách đặt tên ngắn hơn rồi tạo lại.

## Lần 3: Phân quyền WordPress

- AI gợi ý để Lâm làm Biên tập viên.
- Sai: Biên tập viên không cài được theme và menu, nên Lâm không làm được phần giao diện.
- Cách sửa: nâng Lâm lên Quản lý, cùng với các thành viên còn lại.

## Lần 4: Chứng chỉ SSL

- Lần đầu cấp SSL báo lỗi "No TXT record found", AI chưa nhận ra là do DNS chưa cập nhật xong.
- Cách sửa: chờ DNS cập nhật, rồi tạo order SSL mới. Lần này CNAME tự cài và chứng chỉ được cấp thành công.
