# Kiểm toán khu vực Quản trị viên (Admin)

Ngày kiểm toán: 2026-11-24. Phạm vi: `QuanTriController`, nhóm route `quan-tri`, `resources/views/quan_tri/*`, model `User`,
middleware `KiemTraQuanTri` / `KiemTraTaiKhoanKichHoat`, schema MySQL thật (chỉ đọc `SHOW CREATE TABLE`, không sửa dữ liệu).

## 1. Hiện trạng theo chức năng

| Chức năng | Trạng thái | Ghi chú |
|---|---|---|
| Danh sách người dùng | CÒN THIẾU | Tab "Quản lý tài khoản" nạp **toàn bộ** người dùng một lần; lọc/tìm chỉ ở JS phía trình duyệt, không phân trang, không lọc theo trạng thái, không có cột "đăng nhập cuối". |
| Trang chi tiết người dùng | CÒN THIẾU | Không có route/view. Không xem được khóa đã ghi danh, lượt thi, số lượt sinh đề AI, khóa phụ trách. |
| Sửa họ tên, email, số điện thoại, giới thiệu | CÒN THIẾU | Chỉ có sửa vai trò/trạng thái. |
| Đổi vai trò | ĐANG LỖI | `capNhatQuyen` gộp vai trò và trạng thái trong một form; không kiểm tra "admin cuối cùng". |
| Đổi trạng thái | ĐANG LỖI | `trang_thai_tai_khoan` chỉ validate `nullable\|string` (ghi được giá trị tùy ý); không bắt buộc lý do khi khóa; Admin tự khóa được chính mình (chỉ chặn tự hạ vai trò). |
| Reset mật khẩu | ĐANG LỖI | Admin tự gõ mật khẩu mới (không có mật khẩu tạm sinh ngẫu nhiên, không hiển thị một lần); không chặn tự reset. |
| Tạo tài khoản | ĐANG LỖI | Validate inline, cho tạo cả Quản trị viên, trạng thái nhận chuỗi tùy ý, mật khẩu do Admin gõ. |
| Xóa tài khoản | ĐANG LỖI | Học viên bị **xóa cứng kèm toàn bộ** lượt thi, câu trả lời, ghi danh, lịch sử AI (mất dữ liệu không thể phục hồi); giảng viên chỉ bị chặn khi có khóa học, bỏ sót `de_thi_trac_nghiem.id_nguoi_tao` (cột này không có khóa ngoại nên để lại bản ghi mồ côi). Cảnh báo bằng `confirm()` của trình duyệt. |
| Nhật ký quản trị | CÒN THIẾU | Chưa có bảng `nhat_ky_quan_tri`. |
| Giảng viên/Học viên gọi route quan-tri | ĐANG LỖI | Middleware `quan_tri` **chuyển hướng** (302) thay vì trả 403 cho người đã đăng nhập không phải Admin. |
| Tài khoản bị khóa không đăng nhập được | ĐÃ CÓ | `XacThucController::login` và `KiemTraTaiKhoanKichHoat` (nằm trong nhóm `web`) đăng xuất mọi trạng thái khác `kich_hoat`, kể cả phiên đang mở. |

## 2. Các kiểm tra bắt buộc

| Mục kiểm tra | Kết quả |
|---|---|
| Mọi route `quan-tri` có middleware `quan_tri` | ĐẠT. Cả nhóm `Route::middleware(['auth','quan_tri'])->prefix('quan-tri')`. `Route::redirect('/admin…')` chỉ chuyển hướng tới route đã được bảo vệ. |
| Mass-assignment `id_phan_quyen` / `trang_thai_tai_khoan` | RỦI RO TIỀM ẨN. Hai cột nằm trong `User::$fillable`. Hiện không có chỗ nào gọi `fill($request->all())`; đăng ký công khai dựng mảng tường minh. Form sửa thông tin mới sẽ chỉ `only()` bốn trường cho phép và dùng action riêng để đổi vai trò/trạng thái. |
| Xóa tài khoản có vỡ khóa ngoại không | CÓ NGUY CƠ. Bốn FK trỏ vào `tai_khoan_nguoi_dung`: `ghi_danh_khoa_hoc.id_hoc_vien`, `khoa_hoc.id_giang_vien_phu_trach`, `lich_su_tro_giang_ai.id_hoc_vien`, `luot_lam_bai_thi.id_hoc_vien`. Mã cũ xóa tay trước khi xóa nên không vỡ FK, nhưng phá dữ liệu (xem trên). `de_thi_trac_nghiem.id_nguoi_tao` không có FK nên bị bỏ sót. |
| Cột `thoi_diem_dang_nhap_cuoi` | SAI NGỮ NGHĨA. Cột MySQL có `ON UPDATE current_timestamp()` nên **mọi** lần cập nhật dòng (đổi quyền, sửa tên…) làm thay đổi giá trị; đồng thời đăng nhập không hề ghi cột này. Cần ghi khi đăng nhập và bảo toàn giá trị khi Admin sửa tài khoản. |
| Giảng viên/Học viên vào route quan-tri | 302 thay vì 403 (xem trên). |
| So sánh id người dùng | `$targetUser->id_nguoi_dung === Auth::id()` so sánh nghiêm ngặt kiểu; sửa bằng ép kiểu `(int)`. |

## 3. Lộ trình sửa

- Giai đoạn 1: tab người dùng có tìm kiếm, lọc, phân trang 15; trang chi tiết; sửa thông tin cơ bản; ghi `thoi_diem_dang_nhap_cuoi` khi đăng nhập.
- Giai đoạn 2: action riêng đổi vai trò và trạng thái (lý do khi khóa), reset mật khẩu tạm hiển thị một lần, các ràng buộc phía server, middleware trả 403.
- Giai đoạn 3: tạo tài khoản bằng FormRequest, xóa an toàn, bảng và tab nhật ký quản trị.
