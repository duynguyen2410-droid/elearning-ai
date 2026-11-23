# 📘 EDU MIND AI – CONTEXT & SYSTEM ARCHITECTURE DOCUMENTATION
> **Tài liệu toàn diện về bối cảnh kỹ thuật, kiến trúc mã nguồn, cơ sở dữ liệu, hệ thống routing và quy tắc nghiệp vụ hệ thống EduMind AI.**  
> *Dành cho các AI Assistant & Kỹ sư phần mềm tiếp nhận dự án mà không cần quét lại toàn bộ mã nguồn.*

---

## 1. TỔNG QUAN HỆ THỐNG (PROJECT OVERVIEW)

- **Tên dự án:** **EduMind AI** – Nền tảng Quản lý Học tập Trực tuyến (E-Learning) tích hợp Trợ lý Trí tuệ Nhân tạo Thông minh.
- **Mục tiêu cốt lõi:**
  1. Cung cấp nền tảng quản trị và giảng dạy trực tuyến linh hoạt, hiện đại cho Quản trị viên và Giảng viên.
  2. Ứng dụng **Google Gemini API** (hệ thống Service tập trung hỗ trợ đa tầng fallback: `gemini-1.5-flash` $\rightarrow$ `gemini-2.0-flash` $\rightarrow$ `gemini-1.5-pro`) tự động sinh đề thi trắc nghiệm khách quan theo bài học, chống trùng lặp câu hỏi thông minh.
  3. Cung cấp **Trợ lý học tập AI (Chatbot Widget)** có khả năng hiểu ngữ cảnh bài học, phân tích văn bản và hình ảnh bài tập (Multimodal), có cơ chế lọc prompt injection và chống XSS bằng CommonMark an toàn.
  4. Quản lý chặt chẽ quy trình ghi danh học tập: Khép kín luồng Đăng ký $\rightarrow$ Giảng viên phê duyệt mới được mở khóa bài học và bài thi (đã loại bỏ hoàn toàn chế độ học thử tự do).
  5. Chống gian lận thi trắc nghiệm (Anti-Cheat): Ẩn đáp án đúng và giải thích trước khi nộp, chấm điểm 100% tại máy chủ, timer kiểm soát hạn giờ ở server (+15 giây dung sai), chống nộp bài trùng lặp bằng transaction và `lockForUpdate()`.
  6. Bảo mật tài khoản, phiên làm việc (Session Invalidation khi tài khoản bị khóa), giới hạn tần suất gọi API (Rate Limiting/Throttle) và bảo vệ tài liệu bài học qua disk `private`.
- **Stack công nghệ chính:**
  - **Backend:** PHP 8.1+, Laravel Framework 9.x / 10.x.
  - **Database:** MySQL / MariaDB (chạy qua XAMPP).
  - **Frontend:** Laravel Blade Templates, Bootstrap 5.3, Bootstrap Icons, Font Awesome 6.
  - **Client Scripting:** JavaScript ES6 thuần, Axios / Fetch API (gửi kèm CSRF token).
  - **AI Engine:** Google Gemini Generative AI API (quản lý qua `App\Services\GeminiService`).
  - **Markdown & HTML Sanitization:** `League\CommonMark\CommonMarkConverter` (cấu hình `html_input => 'strip'`, `allow_unsafe_links => false`).
  - **Lưu trữ tệp:**
    - Ảnh đại diện Thumbnail Khóa học & Danh mục: `public/uploads/khoa_hoc/`.
    - Tài liệu bài học bảo mật: Private Storage `storage/app/private/` (truy cập qua route có thẩm quyền).
    - Symbolic link: `public/storage/` trỏ tới `storage/app/public/`.

---

## 2. CẤU TRÚC THƯ MỤC CHÍNH (DIRECTORY MAP)

```
c:\xampp\htdocs\elearning-ai\
├── app/
│   ├── Http/
│   │   ├── Controllers/             # Bộ điều khiển trung tâm (Controller)
│   │   │   ├── AiTaoDeThiController.php     # Sinh đề trắc nghiệm AI Gemini, nộp bài, chấm điểm & xem kết quả
│   │   │   ├── GiangVienController.php      # Bàn làm việc Giảng viên (Khóa học, Chương, Bài học, Đề thi, Duyệt học viên)
│   │   │   ├── HocVienController.php        # Bảng điều khiển Học viên (Đăng ký học, Xem bài học, Làm bài thi, Tải tài liệu)
│   │   │   ├── QuanTriController.php        # Bàn làm việc Quản trị viên (KPI, Danh mục, Khóa học, Phân công GV, Đề thi, Tài khoản)
│   │   │   ├── ThiTracNghiemController.php  # Hiển thị giao diện làm bài thi trắc nghiệm (Ẩn đáp án đúng & giải thích)
│   │   │   ├── TroLyAiController.php        # API Chatbot AI Gemini (Multimodal: Nhận văn bản & ảnh bài tập)
│   │   │   └── XacThucController.php        # Đăng nhập, Đăng ký, Đăng xuất, Đổi mật khẩu cá nhân
│   │   ├── Middleware/              # Lớp lọc trung gian phân quyền & bảo mật
│   │   │   ├── Authenticate.php             # Xác thực người dùng đã đăng nhập
│   │   │   ├── KiemTraGiangVien.php         # Phân quyền Giảng viên (id_phan_quyen = 2)
│   │   │   ├── KiemTraHocVien.php           # Phân quyền Học viên (id_phan_quyen = 3) & hỗ trợ GV/Admin test đề
│   │   │   ├── KiemTraQuanTri.php           # Phân quyền Quản trị viên (id_phan_quyen = 1)
│   │   │   └── KiemTraTaiKhoanKichHoat.php  # Kiểm tra trạng thái tài khoản, đá văng tài khoản bị khóa/ngưng hoạt động
│   │   └── Requests/                # Form Requests xác thực dữ liệu đầu vào
│   │       └── ChatbotRequest.php           # Validate & lọc chuỗi Prompt Injection cho Chatbot AI
│   ├── Models/                      # Eloquent Models & Quan hệ dữ liệu
│   │   ├── CauHoiKiemTra.php        # Câu hỏi trắc nghiệm (ẩn giai_thich_chi_tiet_dap_an khi làm bài)
│   │   ├── ChiTietBaiHoc.php        # Chi tiết bài học (Video, thời lượng giây, tóm tắt AI, tài liệu private)
│   │   ├── ChiTietCauTraLoi.php     # Đáp án học viên chọn (UNIQUE id_luot_lam_bai + id_cau_hoi)
│   │   ├── ChuongMucBaiHoc.php      # Chương mục (thuộc Khóa học, chứa nhiều Bài học)
│   │   ├── DanhMucKhoaHoc.php       # Danh mục đào tạo (chứa nhiều Khóa học, có Thumbnail)
│   │   ├── DeThiTracNghiem.php      # Đề thi trắc nghiệm (AI sinh hoặc soạn thủ công)
│   │   ├── GhiDanhKhoaHoc.php       # Đăng ký khóa học (UNIQUE id_hoc_vien + id_khoa_hoc, trạng thái duyệt 0, 1, 2)
│   │   ├── KhoaHoc.php              # Khóa học (thuộc Giảng viên, Danh mục, có switch mở đăng ký, Thumbnail)
│   │   ├── LuotLamBaiThi.php        # Lịch sử thi, số điểm, kết quả xếp loại, accessor da_nop_bai
│   │   ├── PhanQuyen.php            # Bảng phân quyền (Admin, Giảng viên, Học viên)
│   │   ├── PhuongAnLuaChon.php      # 4 phương án A, B, C, D (ẩn la_dap_an_chinh_xac khi thi)
│   │   ├── TienDoBaiHoc.php         # Tiến độ từng bài học (id_ghi_danh, id_bai_hoc, da_hoan_thanh)
│   │   └── User.php                 # Tài khoản người dùng (tai_khoan_nguoi_dung)
│   ├── Services/                    # Dịch vụ tầng logic nghiệp vụ chuyên biệt
│   │   └── GeminiService.php        # Dịch vụ Gemini AI tập trung: Fallback model, validate JSON đề, CommonMark XSS filter
│   └── Traits/                      # Trait tái sử dụng mã nguồn
│       └── KiemTraTruyCapKhoaHoc.php# Kiểm tra quyền truy cập Khóa học, Bài học, Đề thi, Lượt thi dùng chung
├── config/
│   ├── filesystems.php              # Khai báo disk 'private' cho tài liệu bài học, 'public', 'local'
│   └── services.php                 # Cấu hình gemini.api_key, gemini.model, gemini.fallback_models
├── database/
│   └── migrations/                  # Toàn bộ migration CSDL & Migration đánh Unique Index chống race condition
├── public/
│   ├── uploads/khoa_hoc/            # Lưu ảnh đại diện (Thumbnail) Khóa học & Danh mục (tên file sinh ngẫu nhiên an toàn)
│   └── storage/                     # Symbolic link trỏ tới storage/app/public/
├── resources/
│   └── views/                       # Giao diện Blade Templates
│       ├── components/
│       │   └── chatbot-widget.blade.php     # Floating Widget Trợ lý ảo AI Gemini (kèm upload ảnh & CSRF)
│       ├── giang_vien/
│       │   └── tong_quan.blade.php          # Tabs Hub Giảng viên: Full-width container-fluid, duyệt học viên, bài giảng, đề thi
│       ├── hoc_vien/
│       │   ├── chi_tiet_bai_hoc.blade.php   # Giao diện học bài (Video, Tóm tắt AI, Playlist bài học)
│       │   ├── ket_qua_thi.blade.php        # Giao diện xem điểm số và giải thích đáp án
│       │   ├── lam_bai_thi.blade.php        # Giao diện thi trắc nghiệm (Timer server, xáo trộn A-D, ẩn đáp án đúng)
│       │   ├── partials/
│       │   │   └── chatbot-widget.blade.php # Partial widget chatbot kèm token bảo mật
│       │   └── tong_quan.blade.php          # Dashboard Học viên (Khóa học mở đăng ký, Gửi duyệt, AI Tạo Đề)
│       ├── layouts/
│       │   └── khung.blade.php              # Master Layout chung (Navbar, Footer, Bootstrap 5.3, CSRF Meta)
│       ├── quan_tri/
│       │   ├── tong_quan.blade.php          # Dashboard Admin Full-width (Tabs Hub: KPI, Khóa học/DM, Đề thi, Tài khoản)
│       │   ├── khoa_hoc.blade.php           # Template quản lý Khóa học & Danh mục
│       │   ├── de_thi.blade.php             # Template giám sát Đề thi AI
│       │   └── tai_khoan.blade.php          # Template quản lý Người dùng & Phân quyền
│       ├── xac_thuc/
│       │   ├── dang_nhap.blade.php          # Trang đăng nhập (Rate limit 5 lần/phút)
│       │   └── dang_ky.blade.php            # Trang đăng ký học viên mới
│       └── trang_chu.blade.php              # Trang chủ Landing Page giới thiệu nền tảng
├── tests/
│   └── Feature/                     # Bộ kiểm thử tự động (22 test cases toàn diện)
│       ├── Phase1GeminiTest.php             # Test cấu hình Gemini, fallback 429, prompt injection, throttle
│       ├── Phase2AuthorizationTest.php      # Test IDOR bài học, đề thi, kết quả thi, chatbot context
│       ├── Phase3AntiCheatTest.php          # Test ẩn đáp án, timer server, scoring server, chống double submit
│       ├── Phase4AiOutputXssTest.php        # Test cấu trúc JSON câu hỏi, CommonMark filter XSS
│       ├── Phase5DatabaseIntegrityTest.php  # Test Unique Index ghi danh, giới hạn 3 đề AI/bài học
│       └── Phase6AccountSecurityAndUploadsTest.php # Test khóa tài khoản, throttle login, đổi pass, tải file private
└── routes/
    └── web.php                      # Định tuyến toàn bộ hệ thống chuẩn RESTful tiếng Việt & Rate limiting
```

---

## 3. LƯỢC ĐỒ CƠ SỞ DỮ LIỆU CHI TIẾT (DATABASE SCHEMA)

Cơ sở dữ liệu sử dụng bảng mã `utf8mb4_unicode_ci`. Bảng dưới đây mô tả chính xác 100% cấu trúc thực tế trong database:

### 3.1. Bảng `phan_quyen` (Vai trò người dùng)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Giá trị mẫu |
| :--- | :--- | :---: | :--- |
| `id_phan_quyen` | `bigint(20)` | PK | Khóa chính tự tăng |
| `ma_dinh_danh_quyen` | `varchar(50)` | UNIQUE | `quan_tri` (1), `giang_vien` (2), `hoc_vien` (3) |
| `ten_hien_thi_quyen`| `varchar(100)`| | Quản trị viên, Giảng viên, Học viên |
| `mo_ta_quyen_han` | `varchar(255)`| | Mô tả quyền hạn trong hệ thống |

### 3.2. Bảng `tai_khoan_nguoi_dung` (Tài khoản người dùng - Model `User`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_nguoi_dung` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_phan_quyen` | `bigint(20)` | FK | 1: Quản trị viên, 2: Giảng viên, 3: Học viên |
| `ho_va_ten` | `varchar(150)`| | Họ và tên hiển thị |
| `dia_chi_email` | `varchar(150)`| UNIQUE | Email dùng để đăng nhập |
| `mat_khau_ma_hoa` | `varchar(255)`| | Mật khẩu băm (Bcrypt Hash) |
| `so_dien_thoai` | `varchar(20)` | | Số điện thoại liên lạc |
| `duong_dan_anh_dai_dien`| `varchar(255)`| | Đường dẫn avatar người dùng |
| `gioi_thieu_ban_than` | `text` | | Tiểu sử / Bio |
| `trang_thai_tai_khoan` | `varchar(50)` | | `kich_hoat` (hoạt động), `tam_khoa`, `khoa` (bị middleware đăng xuất lập tức) |
| `thoi_diem_dang_nhap_cuoi` | `timestamp` | | Lần đăng nhập gần nhất |
| `thoi_diem_tao` | `timestamp` | | Thời điểm tạo tài khoản |
| `thoi_diem_cap_nhat` | `timestamp` | | Thời điểm cập nhật cuối |

### 3.3. Bảng `danh_muc_khoa_hoc` (Danh mục đào tạo - Model `DanhMucKhoaHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_danh_muc` | `bigint(20)` | PK | Khóa chính tự tăng |
| `ten_danh_muc` | `varchar(150)`| | Tên danh mục (ví dụ: Lập trình Web, Trí tuệ nhân tạo) |
| `duong_dan_than_thien_slug` | `varchar(180)`| UNIQUE | Slug định danh URL |
| `mo_ta_danh_muc` | `text` | | Tóm tắt mô tả nhóm khóa học |
| `thu_tu_hien_thi` | `int(11)` | | Thứ tự ưu tiên sắp xếp |
| `hinh_anh` | `varchar(255)`| | Ảnh đại diện Thumbnail (`uploads/khoa_hoc/...`) |

### 3.4. Bảng `khoa_hoc` (Khóa học - Model `KhoaHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_khoa_hoc` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_giang_vien_phu_trach` | `bigint(20)`| FK | ID Giảng viên phụ trách (`tai_khoan_nguoi_dung`) |
| `id_danh_muc` | `bigint(20)` | FK | ID Danh mục đào tạo (`danh_muc_khoa_hoc`) |
| `tieu_de_khoa_hoc` | `varchar(255)`| | Tên/Tiêu đề khóa học |
| `duong_dan_than_thien_slug`| `varchar(255)`| UNIQUE | Đường dẫn thân thiện slug |
| `mo_ta_ngan_gon` | `varchar(500)`| | Tóm tắt nội dung khóa học |
| `noi_dung_gioi_thieu_chi_tiet`| `longtext` | | Bài viết giới thiệu chi tiết |
| `duong_dan_anh_bia` | `varchar(255)`| | Đường dẫn ảnh bìa (alias tương thích) |
| `hinh_anh` | `varchar(255)`| | Ảnh Thumbnail (`uploads/khoa_hoc/...`) |
| `cap_do_khoa_hoc` | `varchar(50)` | | `co_ban`, `trung_binh`, `chuyen_sau` |
| `trang_thai_xuat_ban` | `varchar(50)` | | `xuat_ban` (Công khai), `cho_duyet`, `ban_nhap`, `tam_an` |
| `trang_thai_mo_dang_ky` | `tinyint(4)` | INDEX | **1: Mở đăng ký** (Học viên thấy và gửi yêu cầu), **0: Đóng đăng ký** (Ẩn khỏi học viên) |
| `tong_thoi_luong_phut` | `int(11)` | | Tổng thời lượng ước tính (phút) |
| `thoi_diem_tao` | `timestamp` | | Ngày tạo |
| `thoi_diem_cap_nhat` | `timestamp` | | Ngày cập nhật |

### 3.5. Bảng `chuong_muc_bai_hoc` (Chương mục - Model `ChuongMucBaiHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_chuong_muc` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_khoa_hoc` | `bigint(20)` | FK | Khóa học chứa chương mục này |
| `tieu_de_chuong_muc` | `varchar(255)`| | Tên chương mục |
| `mo_ta_chuong_muc` | `text` | | Mô tả chương mục |
| `thu_tu_sap_xep` | `int(11)` | | Thứ tự sắp xếp chương trong khóa học |

### 3.6. Bảng `chi_tiet_bai_hoc` (Bài học - Model `ChiTietBaiHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_bai_hoc` | `bigint(20)` | PK | Khóa chính tự tăng (alias: `id_chi_tiet_bai_hoc`) |
| `id_chuong_muc` | `bigint(20)` | FK | Thuộc chương mục nào |
| `tieu_de_bai_hoc` | `varchar(255)`| | Tiêu đề bài học |
| `loai_bai_hoc` | `varchar(50)` | | `video`, `van_ban`, `tai_lieu` |
| `duong_dan_video_bai_giang` | `varchar(255)`| | Link YouTube (Embed/Watch) hoặc file video MP4 |
| `thoi_luong_video_giay` | `int(11)` | | **Lưu tổng số giây** (`phút * 60 + giây`) |
| `noi_dung_bai_hoc_chi_tiet` | `longtext` | | Nội dung văn bản chi tiết của bài học |
| `tom_tat_kien_thuc_cho_ai` | `text` | | Tóm tắt kiến thức trọng tâm dùng làm context cho Gemini AI |
| `duong_dan_tai_lieu_dinh_kem` | `varchar(255)`| | File đính kèm lưu trên private disk (`storage/app/private/...`) |
| `cho_phep_hoc_thu` | `tinyint(1)` | | *(Cũ - Đã bãi bỏ logic học thử)* |
| `thu_tu_sap_xep` | `int(11)` | | Thứ tự bài học trong chương |

### 3.7. Bảng `ghi_danh_khoa_hoc` (Đăng ký học - Model `GhiDanhKhoaHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_ghi_danh` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_hoc_vien` | `bigint(20)` | FK / UNIQUE | ID Học viên (`tai_khoan_nguoi_dung`) |
| `id_khoa_hoc` | `bigint(20)` | FK / UNIQUE | ID Khóa học (`khoa_hoc`). Cặp `(id_hoc_vien, id_khoa_hoc)` là **UNIQUE** |
| `phan_tram_hoan_thanh` | `float` | | Tiến độ hoàn thành khóa học (0 - 100%) |
| `trang_thai_khoa_hoc` | `varchar(50)` | | `dang_hoc`, `hoan_thanh`, `tam_dung` |
| `trang_thai_duyet` | `tinyint(4)` | INDEX | **0: Chờ duyệt**, **1: Đã duyệt (Được học)**, **2: Từ chối (Cho gửi lại)** |
| `ngay_ghi_danh` | `timestamp` | | Thời điểm gửi yêu cầu đăng ký |
| `ngay_hoan_thanh` | `timestamp` | | Thời điểm hoàn thành khóa học |

### 3.8. Bảng `de_thi_trac_nghiem` (Đề thi - Model `DeThiTracNghiem`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_de_thi` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_bai_hoc` | `bigint(20)` | FK | Khóa ngoại trỏ tới `chi_tiet_bai_hoc` |
| `id_chi_tiet_bai_hoc` | `bigint(20)` | INDEX | Khóa ngoại phụ tương thích (có Index tối ưu query) |
| `id_nguoi_tao` | `bigint(20)` | FK | ID Người tạo (Giảng viên, Admin, hoặc Học viên tự sinh đề) |
| `loai_de_thi` | `varchar(30)` | INDEX | **`chinh_thuc`**: Đề thi chính thức của bài học (GV/Admin soạn/sinh); **`on_tap_ca_nhan`**: Đề ôn tập cá nhân do Học viên tự phát sinh |
| `tieu_de_de_thi` | `varchar(255)`| | Tiêu đề đề thi (hiển thị đầy đủ không cắt chuỗi) |
| `mo_ta_yeu_cau` | `text` | | Mô tả đề thi / yêu cầu đạt điểm |
| `thoi_luong_lam_bai_phut`| `int(11)` | | Thời gian làm bài tính bằng phút (`max(5, số_câu * 2)`) |
| `diem_so_toi_da` | `float` | | Thang điểm tối đa (mặc định 10.0) |
| `diem_so_qua_mon` | `float` | | Điểm đạt (mặc định 5.0) |
| `so_lan_lam_lai_toi_da` | `int(11)` | | Số lần được phép thi lại |
| `cho_phep_xem_loi_giai` | `tinyint(1)` | | 1: Cho phép xem giải thích chi tiết sau khi nộp bài |
| `trang_thai_mo_de` | `tinyint(1)` | | 1: Mở đề cho học viên làm, 0: Đóng đề |

### 3.9. Bảng `cau_hoi_kiem_tra` (Câu hỏi - Model `CauHoiKiemTra`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_cau_hoi` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_de_thi` | `bigint(20)` | FK | Đề thi chứa câu hỏi này |
| `noi_dung_cau_hoi` | `text` | | Nội dung câu hỏi trắc nghiệm |
| `giai_thich_chi_tiet_dap_an` | `text` | | Lời giải thích cặn kẽ đáp án (ẩn trong quá trình thi) |
| `nguon_goc_cau_hoi` | `varchar(50)` | | `ai_sinh`, `giang_vien_soan`, `he_thong` |
| `trang_thai_kiem_duyet` | `varchar(50)` | | `da_duyet`, `cho_duyet` |
| `muc_do_kho` | `varchar(50)` | | `de`, `trung_binh`, `kho` |
| `diem_so_cau_hoi` | `float` | | Điểm số tính tự động: `10 / tổng_số_câu` |
| `thu_tu_hien_thi` | `int(11)` | | Thứ tự câu hỏi trong đề |

### 3.10. Bảng `phuong_an_lua_chon` (Phương án - Model `PhuongAnLuaChon`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_phuong_an` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_cau_hoi` | `bigint(20)` | FK | Câu hỏi chứa phương án này |
| `ky_tu_phuong_an` | `char(1)` | | Ký tự phương án: `A`, `B`, `C`, `D` |
| `noi_dung_phuong_an` | `text` | | Nội dung text của đáp án |
| `la_dap_an_chinh_xac` | `tinyint(1)` | | **1: Đáp án đúng**, **0: Đáp án sai** (ẩn trong quá trình thi) |

### 3.11. Bảng `luot_lam_bai_thi` (Lượt thi - Model `LuotLamBaiThi`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_luot_lam_bai` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_de_thi` | `bigint(20)` | FK | ID Đề thi đã làm |
| `id_hoc_vien` | `bigint(20)` | FK | ID Người làm bài (Học viên hoặc Giảng viên thi thử) |
| `lan_thi_thu` | `int(11)` | | Lần thi thứ mấy |
| `thoi_diem_bat_dau_lam`| `timestamp` | | Thời điểm bắt đầu tính giờ làm bài |
| `thoi_diem_nop_bai` | `timestamp` | | Thời điểm bấm nộp bài (NOT NULL default 0) |
| `tong_so_cau_hoi` | `int(11)` | | Tổng số câu hỏi của đề |
| `so_cau_tra_loi_dung` | `int(11)` | | Số câu trả lời đúng |
| `tong_diem_dat_duoc` | `float` | | Điểm số đạt được (thang 10.0, tính tại server) |
| `ket_qua_xep_loai` | `varchar(50)` | | `dat` (>= 5.0), `khong_dat`, `xuat_sac`, `chua_xong` |

### 3.12. Bảng `chi_tiet_cau_tra_loi` (Chi tiết câu trả lời - Model `ChiTietCauTraLoi`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_chi_tiet_tra_loi`| `bigint(20)` | PK | Khóa chính tự tăng |
| `id_luot_lam_bai` | `bigint(20)` | FK / UNIQUE | Thuộc lượt làm bài nào |
| `id_cau_hoi` | `bigint(20)` | FK / UNIQUE | Câu hỏi tương ứng. Cặp `(id_luot_lam_bai, id_cau_hoi)` là **UNIQUE** |
| `id_phuong_an_da_chon`| `bigint(20)` | FK | Phương án học viên đã chọn |
| `danh_gia_dung_sai` | `tinyint(1)` | | 1: Trả lời đúng, 0: Trả lời sai |

### 3.13. Bảng `lich_su_tro_giang_ai` (Nhật ký Chatbot AI)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_hoi_dap` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_hoc_vien` | `bigint(20)` | FK | Học viên đặt câu hỏi |
| `id_bai_hoc` | `bigint(20)` | FK | Ngữ cảnh bài học (đã kiểm tra quyền truy cập) |
| `noi_dung_cau_hoi_hoc_vien` | `text` | | Câu hỏi đã lọc prompt injection |
| `ngu_canh_bai_hoc_gui_ai` | `text` | | Tóm tắt bài học nạp vào context |
| `cau_tra_loi_tu_ai` | `longtext` | | Phản hồi Markdown đã được lọc XSS |
| `ten_mo_hinh_ai_su_dung` | `varchar(50)` | | Model đã phản hồi (`gemini-1.5-flash`,...) |
| `thoi_diem_hoi_dap` | `timestamp` | | Thời gian tương tác |

### 3.14. Bảng `tien_do_bai_hoc` (Tiến độ bài học - Model `TienDoBaiHoc`)
| Tên cột | Kiểu dữ liệu | Khóa | Ý nghĩa / Mô tả |
| :--- | :--- | :---: | :--- |
| `id_tien_do` | `bigint(20)` | PK | Khóa chính tự tăng |
| `id_ghi_danh` | `bigint(20)` | FK | Khóa ngoại liên kết bảng `ghi_danh_khoa_hoc` |
| `id_bai_hoc` | `bigint(20)` | FK | Khóa ngoại liên kết bài học `chi_tiet_bai_hoc` |
| `da_hoan_thanh` | `tinyint(1)` | | **1: Đã hoàn thành**, **0: Chưa hoàn thành** |
| `thoi_diem_hoan_thanh` | `timestamp` | | Thời điểm bấm xác nhận hoàn thành hoặc nộp bài thi đạt điểm |

---

## 4. HỆ THỐNG ĐỊNH TUYẾN & BỘ ĐIỀU KHIỂN (ROUTING & CONTROLLERS MAP)

Toàn bộ hệ thống routing được cấu hình tại [routes/web.php](file:///c:/xampp/htdocs/elearning-ai/routes/web.php).

### 4.1. Xác Thực & Điều Hướng Chung (Public & Base Authenticated)
| Phương thức | URI Route | Tên Route | Controller & Action | Middleware | Mục đích / Nghiệp vụ |
|:---:|---|---|---|---|---|
| `GET` | `/` | `home` | Closure | None | Trang chủ công khai (Landing Page) |
| `GET` | `/dang-nhap` | `login` | `XacThucController@showLoginForm` | None | Hiển thị form đăng nhập |
| `POST`| `/dang-nhap` | `login.post` | `XacThucController@login` | `throttle:5,1` | Đăng nhập hệ thống, chống brute-force, chặn tài khoản bị khóa |
| `POST`| `/dang-xuat` | `logout` | `XacThucController@logout` | `auth` | Đăng xuất, hủy session & thu hồi CSRF token |
| `GET` | `/dang-ky` | `register` | `XacThucController@showRegisterForm` | None | Form đăng ký học viên mới |
| `POST`| `/dang-ky` | `register.post` | `XacThucController@register` | None | Xử lý đăng ký tài khoản học viên |
| `GET` | `/tong-quan` | `dashboard` | Closure | `auth` | Điều hướng trung tâm theo 3 vai trò (1, 2, 3) |
| `POST`| `/doi-mat-khau`| `tai_khoan.doi_mat_khau` | `XacThucController@doiMatKhauCaNhan` | `auth` | Tự đổi mật khẩu (xác minh mật khẩu cũ qua `Hash::check`) |

### 4.2. Nhóm Quản Trị Viên (`/quan-tri/...`) – Middleware: `['auth', 'quan_tri']`
| Phương thức | URI Route | Tên Route | Controller & Action | Mục đích / Nghiệp vụ |
|:---:|---|---|---|---|
| `GET` | `/quan-tri/tong-quan` | `quan_tri.tong_quan` | `QuanTriController@tongQuan` | Bàn làm việc Admin Full-width (Tabs Hub: KPI, Khóa học, Đề thi, User) |
| `GET` | `/quan-tri/tai-khoan` | `quan_tri.tai_khoan` | `QuanTriController@quanLyTaiKhoan` | Xem danh sách toàn bộ tài khoản |
| `POST`| `/quan-tri/tai-khoan/them` | `quan_tri.tai_khoan.them` | `QuanTriController@themTaiKhoan` | Tạo tài khoản người dùng mới |
| `POST`| `/quan-tri/tai-khoan/cap-nhat-quyen/{id}` | `quan_tri.tai_khoan.cap_nhat_quyen` | `QuanTriController@capNhatQuyen` | Thay đổi quyền hạn (Admin, GV, HV) |
| `POST`| `/quan-tri/tai-khoan/dat-lai-mat-khau/{id}`| `quan_tri.tai_khoan.dat_lai_mat_khau` | `QuanTriController@datLaiMatKhau` | Reset mật khẩu về mặc định (`123456`) |
| `DELETE`| `/quan-tri/tai-khoan/xoa/{id}` | `quan_tri.tai_khoan.xoa` | `QuanTriController@xoaTaiKhoan` | Xóa vĩnh viễn tài khoản |
| `GET` | `/quan-tri/khoa-hoc` | `quan_tri.khoa_hoc` | `QuanTriController@quanLyKhoaHoc` | Quản lý danh mục & khóa học |
| `POST`| `/quan-tri/danh-muc/them` | `quan_tri.danh_muc.them` | `QuanTriController@themDanhMuc` | Thêm danh mục mới (kèm upload hình ảnh Thumbnail) |
| `POST`| `/quan-tri/danh-muc/cap-nhat/{id}` | `quan_tri.danh_muc.cap_nhat` | `QuanTriController@capNhatDanhMuc` | Sửa danh mục (tên, mô tả, upload ảnh mới, xóa ảnh cũ) |
| `POST/DELETE`| `/quan-tri/danh-muc/xoa/{id}` | `quan_tri.danh_muc.xoa` | `QuanTriController@xoaDanhMuc` | Xóa danh mục và ảnh đính kèm |
| `POST`| `/quan-tri/khoa-hoc/them` | `quan_tri.khoa_hoc.them` | `QuanTriController@themKhoaHoc` | Tạo khóa học mới (kèm Thumbnail, phân công GV) |
| `POST`| `/quan-tri/khoa-hoc/cap-nhat/{id}` | `quan_tri.khoa_hoc.cap_nhat` | `QuanTriController@capNhatKhoaHoc` | Cập nhật thông tin khóa học & thay đổi Thumbnail |
| `POST`| `/quan-tri/khoa-hoc/duyet/{id}` | `quan_tri.khoa_hoc.duyet` | `QuanTriController@duyetKhoaHoc` | Duyệt xuất bản khóa học |
| `POST`| `/quan-tri/khoa-hoc/phan-cong/{id}` | `quan_tri.khoa_hoc.phan_cong` | `QuanTriController@phanCongGiangVien` | Phân công Giảng viên phụ trách khóa học |
| `DELETE`| `/quan-tri/khoa-hoc/xoa/{id}` | `quan_tri.khoa_hoc.xoa` | `QuanTriController@xoaKhoaHoc` | Xóa khóa học |
| `GET` | `/quan-tri/de-thi` | `quan_tri.de_thi` | `QuanTriController@giamSatDeThi` | Giám sát toàn bộ đề thi AI trong hệ thống |
| `DELETE`| `/quan-tri/de-thi/xoa/{id}` | `quan_tri.de_thi.xoa` | `QuanTriController@xoaDeThi` | Xóa đề thi |

### 4.3. Nhóm Giảng Viên (`/giang-vien/...`) – Middleware: `['auth', 'giang_vien']`
| Phương thức | URI Route | Tên Route | Controller & Action | Mục đích / Nghiệp vụ |
|:---:|---|---|---|---|
| `GET` | `/giang-vien/tong-quan` | `giang_vien.tong_quan` | `GiangVienController@tongQuan` | Bàn làm việc Giảng viên Full-width (Khóa học, Đề thi, Duyệt học viên) |
| `POST`| `/giang-vien/khoa-hoc/them` | `giang_vien.khoa_hoc.them` | `GiangVienController@themKhoaHoc` | Tạo khóa học (upload Thumbnail, switch mở đăng ký) |
| `POST`| `/giang-vien/khoa-hoc/cap-nhat/{id}` | `giang_vien.khoa_hoc.cap_nhat` | `GiangVienController@capNhatKhoaHoc` | Cập nhật khóa học (switch mở đăng ký, upload ảnh mới) |
| `DELETE`| `/giang-vien/khoa-hoc/xoa/{id}` | `giang_vien.khoa_hoc.xoa` | `GiangVienController@xoaKhoaHoc` | Xóa khóa học của giảng viên (chặn xóa nếu đã có học viên đăng ký) |
| `POST`| `/giang-vien/khoa-hoc/{id}/them-chuong` | `giang_vien.chuong.them` | `GiangVienController@themChuong` | Thêm chương mục mới cho khóa học |
| `POST`| `/giang-vien/chuong/{id}/them-bai-hoc` | `giang_vien.bai_hoc.them` | `GiangVienController@themBaiHoc` | Thêm bài học (phút, giây, video, tóm tắt AI) |
| `POST`| `/giang-vien/bai-hoc/cap-nhat/{id}` | `giang_vien.bai_hoc.cap_nhat` | `GiangVienController@capNhatBaiHoc` | Cập nhật bài học (phút, giây, video, tóm tắt AI) |
| `DELETE`| `/giang-vien/bai-hoc/xoa/{id}` | `giang_vien.bai_hoc.xoa` | `GiangVienController@xoaBaiHoc` | Xóa bài học |
| `POST`| `/giang-vien/de-thi/tao-thu-cong` | `giang_vien.de_thi.tao_thu_cong` | `GiangVienController@taoDeThiThuCong` | Tự soạn đề thi trắc nghiệm thủ công |
| `POST`| `/giang-vien/de-thi/sinh-ai` | `giang_vien.de_thi.sinh_ai_modal` | `GiangVienController@sinhDeThiAi` | Sinh đề thi AI qua modal (`throttle:5,1`) |
| `POST`| `/giang-vien/bai-hoc/{id}/sinh-de-thi-ai` | `giang_vien.de_thi.sinh_ai` | `GiangVienController@sinhDeThiAi` | Sinh đề thi AI gắn trực tiếp bài học (`throttle:5,1`) |
| `POST`| `/giang-vien/cau-hoi/cap-nhat/{id}` | `giang_vien.cau_hoi.cap_nhat` | `GiangVienController@capNhatCauHoi` | Chỉnh sửa nội dung câu hỏi và các phương án |
| `DELETE`| `/giang-vien/de-thi/xoa/{id}` | `giang_vien.de_thi.xoa` | `GiangVienController@xoaDeThi` | Xóa đề thi |
| `POST`| `/giang-vien/duyet-hoc-vien/{id}` | `giang_vien.duyet_hoc_vien` | `GiangVienController@duyetHocVien` | Phê duyệt học viên (`trang_thai_duyet = 1`) |
| `POST`| `/giang-vien/tu-choi-hoc-vien/{id}` | `giang_vien.tu_choi_hoc_vien` | `GiangVienController@tuChoiHocVien` | Từ chối học viên (`trang_thai_duyet = 2`) |
| `GET` | `/giang-vien/bai-hoc/{id}` | `giang_vien.bai_hoc.xem` | `HocVienController@showLesson` | Xem trước bài giảng video & tài liệu |

### 4.4. Nhóm Học Viên (`/hoc-vien/...`) – Middleware: `['auth', 'hoc_vien']`
| Phương thức | URI Route | Tên Route | Controller & Action | Mục đích / Nghiệp vụ |
|:---:|---|---|---|---|
| `GET` | `/hoc-vien/tong-quan` | `hoc_vien.tong_quan` | `HocVienController@dashboard` | Dashboard học viên 2 tab: Khóa học của tôi (tiến độ %) & Khám phá khóa học (tìm kiếm, lọc danh mục) |
| `POST`| `/hoc-vien/dang-ky-khoa-hoc/{id}` | `hoc_vien.dang_ky_khoa_hoc` | `HocVienController@dangKyKhoaHoc` | Gửi yêu cầu đăng ký (`trang_thai_duyet = 0`, cho phép gửi lại) |
| `GET` | `/hoc-vien/bai-hoc/{id}` | `student.lesson.show` | `HocVienController@showLesson` | Xem chi tiết bài học (bắt buộc `trang_thai_duyet = 1`) |
| `GET` | `/hoc-vien/chi-tiet-bai-hoc/{id}` | `hoc_vien.chi_tiet_bai_hoc` | `HocVienController@showLesson` | Alias xem bài học |
| `POST`| `/hoc-vien/bai-hoc/{id}/hoan-thanh` | `hoc_vien.bai_hoc.hoan_thanh` | `HocVienController@hoanThanhBaiHoc` | Học viên xác nhận hoàn thành bài học & tính lại tiến độ % |
| `GET` | `/hoc-vien/bai-hoc/{id}/tai-lieu` | `bai_hoc.tai_tai_lieu` | `HocVienController@taiTaiLieuBaiHoc`| Tải tài liệu bài học an toàn qua private disk |
| `GET` | `/hoc-vien/thi/{id}` | `quiz.take` | `ThiTracNghiemController@take` | Làm bài thi (ẩn đáp án đúng, kiểm tra số lần thi lại, timer) |
| `GET` | `/hoc-vien/lam-bai-thi/{id}` | `hoc_vien.lam_bai_thi` | `ThiTracNghiemController@take` | Alias làm bài thi |
| `POST`| `/hoc-vien/nop-bai/{id}` | `dethi.nopbai` | `AiTaoDeThiController@nopBai` | Nộp bài thi (chấm điểm máy chủ, timer + 15s dung sai, transaction lock) |
| `POST`| `/hoc-vien/lam-bai-thi/{id}/nop-bai` | `hoc_vien.nop_bai` | `AiTaoDeThiController@nopBai` | Alias nộp bài thi |
| `GET` | `/hoc-vien/ket-qua/{id}` | `dethi.ketqua` | `AiTaoDeThiController@xemKetQua` | Xem kết quả thi (chống IDOR, chỉ học viên làm bài hoặc GV/Admin) |
| `GET` | `/hoc-vien/ket-qua-thi/{id}` | `hoc_vien.ket_qua_thi` | `AiTaoDeThiController@xemKetQua` | Alias xem kết quả thi |
| `POST`| `/hoc-vien/hoc-vien/bai-hoc/{id}/sinh-de-thi-ai` | `hoc_vien.sinh_de_thi_ai` | `AiTaoDeThiController@generateQuiz` | Học viên tạo đề AI (`throttle:5,1`, chọn 3/5/10 câu, max 3 lần/bài) |
| `POST`| `/hoc-vien/bai-hoc/{id}/ai-tao-cau-hoi` | `baihoc.ai-tao-cau-hoi` | `AiTaoDeThiController@generateQuiz` | Alias sinh đề thi AI |
| `POST`| `/hoc-vien/tro-ly-ai/hoi-dap` | `chatbot.ask` | `TroLyAiController@ask` | Hỏi đáp Chatbot AI (`throttle:10,1`, lọc injection & XSS) |

---

## 5. CÁC LUỒNG NGHIỆP VỤ CỐT LÕI (CORE BUSINESS LOGIC)

### 5.1. Luồng 1: Quy Trình Khép Kín Đăng Ký & Kiểm Duyệt Khóa Học
```mermaid
flowchart TD
    GV["Giảng viên tạo/sửa khóa học"] --> Switch{"Bật switch Mở đăng ký?<br>(trang_thai_mo_dang_ky)"}
    Switch -- "0 (Đóng/Chưa mở)" --> Hide["Ẩn hoàn toàn khỏi Dashboard Học viên"]
    Switch -- "1 (Mở đăng ký)" --> Show["Hiển thị trên Card Khóa học của Học viên"]
    Show --> Action{"Học viên bấm gửi yêu cầu"}
    Action --> Enroll["Tạo bản ghi ghi_danh_khoa_hoc<br>trang_thai_duyet = 0 (Chờ duyệt)"]
    Enroll --> LockUI["Toàn bộ bài học hiển thị 🔒 Ổ khóa xám<br>Tiêu đề disabled không click được<br>Nút thi/AI bị vô hiệu hóa"]
    LockUI --> LecturerAction{"Giảng viên xét duyệt tại Bàn làm việc"}
    LecturerAction -- "Từ chối (trang_thai_duyet = 2)" --> RejectUI["Hiện nút '🔄 Gửi lại yêu cầu'"]
    RejectUI --> Action
    LecturerAction -- "Phê duyệt (trang_thai_duyet = 1)" --> Unlock["Mở khóa toàn bộ bài học 🔓<br>Hiện nút 'Vào học ngay' ✅<br>Cho phép xem video, tải file & thi trắc nghiệm"]
```

- **Quy tắc bảo mật cấp Controller & Trait (`KiemTraTruyCapKhoaHoc`):**
  - Quản trị viên (`id_phan_quyen == 1`) và Giảng viên sở hữu khóa học luôn có quyền truy cập.
  - Mọi Học viên (`id_phan_quyen == 3`) bắt buộc phải có bản ghi `GhiDanhKhoaHoc` với `trang_thai_duyet == 1`.
  - Nếu học viên chưa đăng ký hoặc đang chờ duyệt mà cố tình nhập trực tiếp URL bài học (`/hoc-vien/bai-hoc/{id}`) hoặc link thi (`/hoc-vien/thi/{id}`), hệ thống lập tức chặn và redirect về trang tổng quan:
    > *"Khóa học này đang chờ giảng viên phê duyệt, bạn chưa thể truy cập bài học!"*
  - **Đã loại bỏ hoàn toàn chế độ "Học thử ngay"** khỏi giao diện và backend nhằm siết chặt bảo vệ bản quyền nội dung đào tạo.

### 5.2. Luồng 2: AI Sinh Đề Thi Trắc Nghiệm Thông Minh & Chống Gian Lận (Anti-Cheat)
- **Quyền hạn & Giới hạn:**
  - **Giảng viên:** Không bị giới hạn số lần tạo đề AI.
  - **Học viên:** Được tự chọn số lượng câu hỏi (**3 câu, 5 câu, 10 câu**). Giới hạn tối đa **3 đề AI** cho mỗi bài học. Kiểm tra số lượng nguyên tử bằng transaction với `lockForUpdate()`.
- **Cơ chế chống trùng lặp câu hỏi (Deduplication):**
  - Lấy 15 câu hỏi gần nhất của bài học đưa vào prompt gửi Gemini API kèm chỉ thị cấm tạo trùng lặp.
- **Quy chuẩn thời gian làm bài & Đánh số đáp án:**
  - `thoi_luong_lam_bai_phut = max(5, so_luong_cau_hoi * 2)`.
  - Khi phát đề thi cho học viên: Xáo trộn ngẫu nhiên danh sách câu hỏi và danh sách phương án, gán lại nhãn trực quan `A`, `B`, `C`, `D`.
- **Chống gian lận thi trắc nghiệm (Anti-Cheat):**
  - **Ẩn đáp án đúng:** Model `PhuongAnLuaChon` khai báo `$hidden = ['la_dap_an_chinh_xac']`, model `CauHoiKiemTra` khai báo `$hidden = ['giai_thich_chi_tiet_dap_an']`. Payload JSON và thẻ input trên client tuyệt đối không chứa thông tin đáp án đúng.
  - **Chấm điểm tại máy chủ (Server-side scoring):** Máy chủ tự duyệt qua từng câu hỏi trong đề (`$tatCaCauHoi->count()`), xác minh ID phương án thuộc đúng ID câu hỏi, tính điểm chuẩn xác trên thang 10.
  - **Kiểm soát hạn giờ làm bài tại máy chủ:** Máy chủ tính `thoi_gian_het_han = thoi_diem_bat_dau + thoi_luong_phut * 60 + 15 giây` (15 giây dung sai mạng). Nộp bài quá hạn sẽ bị từ chối.
  - **Chống nộp lặp (Double Submission):** Bọc toàn bộ quá trình nộp bài trong `DB::transaction()` với `lockForUpdate()`, kiểm tra accessor `da_nop_bai` của `LuotLamBaiThi`.
  - **Tách biệt dữ liệu kiểm thử:** Các lượt thi thử của Giảng viên và Admin tự động bị loại khỏi thống kê điểm sàn và xếp loại học viên.

### 5.3. Luồng 3: Quản Lý Thời Lượng Video Chuẩn Xác (Phút & Giây)
- **Giao diện nhập liệu:**
  - Form thêm/sửa bài học cung cấp 2 ô riêng biệt: **Phút** (`thoi_luong_phut`) và **Giây** (`thoi_luong_giay`, giới hạn 0 - 59).
- **Lưu trữ CSDL:**
  - Quy đổi thành tổng số giây lưu vào cột `thoi_luong_video_giay` trong bảng `chi_tiet_bai_hoc`:
    $$\text{thoi\_luong\_video\_giay} = (\text{phút} \times 60) + \text{giây}$$
- **Model Accessors (`ChiTietBaiHoc.php`):**
  - `$baiHoc->thoi_luong_hien_thi`: Định dạng thân thiện: `10p 30s` hoặc `15 phút` hoặc `45 giây`.
  - `$baiHoc->thoi_luong_phut`: Tự động tách phần phút nguyên để điền vào modal sửa.
  - `$baiHoc->thoi_luong_giay`: Tự động tách phần giây dư để điền vào modal sửa.

### 5.4. Luồng 4: Trợ Lý Học Tập AI Gemini (Multimodal & Safe Chatbot)
- **Đặc điểm & Khả năng:**
  - Widget nổi ở góc màn hình, tự động gắn CSRF token trên mọi fetch request.
  - Hỗ trợ **Multimodal**: Cho phép tải kèm ảnh bài tập, sơ đồ (JPG, PNG, WEBP tối đa 5MB).
  - Thu thập ngữ cảnh bài học hiện tại (`lesson_id`) sau khi đã xác thực quyền truy cập qua `KiemTraTruyCapKhoaHoc`.
  - Lớp bảo vệ `ChatbotRequest`: Lọc sạch chuỗi prompt injection (`system:`, `jailbreak`, `ignore previous instructions`).
  - Lớp render CommonMark: Chuyển đổi Markdown sang HTML an toàn với cấu hình `html_input => 'strip'`, `allow_unsafe_links => false`, triệt tiêu hoàn toàn nguy cơ XSS.
  - Rate limiting: `throttle:10,1` (tối đa 10 câu hỏi / phút / IP).

### 5.5. Luồng 5: Bảo Mật Tài Khoản, Phiên Làm Việc & Upload File
- **Middleware `KiemTraTaiKhoanKichHoat`:** Chạy trên toàn bộ route `web`, nếu phát hiện `Auth::user()->trang_thai_tai_khoan !== 'kich_hoat'`, lập tức gọi `Auth::logout()`, `session()->invalidate()`, `session()->regenerateToken()` và đẩy về trang đăng nhập.
- **Bảo vệ đăng nhập:** Gắn `throttle:5,1` trên `POST /dang-nhap`, tự động tái tạo session ID (`session()->regenerate()`) chống Session Fixation.
- **Đổi mật khẩu cá nhân:** Bắt buộc nhập mật khẩu cũ, kiểm tra qua `Hash::check()`, mật khẩu mới tối thiểu 6 ký tự.
- **Upload Thumbnail Khóa học & Danh mục:** Validate `image|mimes:jpeg,png,jpg,webp|max:2048`, sinh tên file ngẫu nhiên bằng `uniqid() . '.' . $file->extension()` chống Path Traversal, xóa file ảnh cũ bằng `@unlink(public_path(...))` khi cập nhật.
- **Tài liệu bài học an toàn:** Lưu trữ tại disk `private` (`storage/app/private/`), cung cấp route tải `GET /hoc-vien/bai-hoc/{id}/tai-lieu` có kiểm tra quyền sở hữu và duyệt ghi danh.

### 5.6. Luồng 6: Phân Loại Đề Thi Chính Thức & Đề Ôn Tập Cá Nhân AI
- **Cột phân loại:** `loai_de_thi` trong bảng `de_thi_trac_nghiem`.
- **Đề chính thức (`loai_de_thi = 'chinh_thuc'`):**
  - Do Giảng viên biên soạn thủ công hoặc sinh AI làm bài kiểm tra cốt lõi của bài học (hoặc Admin tạo).
  - Xuất hiện trên bảng Giảng viên, theo dõi trong trang Admin, hiển thị rõ ràng trên giao diện Học viên dưới nhãn "Bài kiểm tra chính thức: [Tên đề]".
- **Đề ôn tập cá nhân (`loai_de_thi = 'on_tap_ca_nhan'`):**
  - Do Học viên tự phát sinh bằng Gemini AI để ôn luyện riêng.
  - **Phân quyền tuyệt đối:** Chỉ hiển thị với chính học viên tạo đề (`id_nguoi_tao = Auth::id()`). Bất kỳ học viên nào khác cố tình truy cập vào URL đề thi cá nhân này đều bị `KiemTraTruyCapKhoaHoc` chặn lập tức và chuyển hướng với thông báo lỗi.
  - Trên bảng Giảng viên: Không bị trộn lẫn các đề AI của học viên, giúp danh sách đề thi của giảng viên luôn tinh gọn, tập trung.
  - Trên bảng Admin: Hiển thị kèm badge màu sắc phân biệt rõ ràng giữa `Đề chính thức` và `Đề học viên tự ôn`.

### 5.7. Luồng 7: Bảo Vệ Tính Toàn Vẹn Dữ Liệu Khi Xóa (Chặn Xóa Cứng)
- **Khóa học:** Cả Admin và Giảng viên khi gọi action xóa khóa học đều kiểm tra `GhiDanhKhoaHoc::where('id_khoa_hoc', $id)->exists()`. Nếu đã có học viên đăng ký, hệ thống từ chối xóa và hiển thị cảnh báo: *"Không thể xóa khóa học đã có học viên ghi danh! Vui lòng chuyển sang trạng thái Tạm ẩn / Đóng đăng ký."*
- **Đề thi:** Khi xóa đề thi, kiểm tra `LuotLamBaiThi::where('id_de_thi', $id)->exists()`. Nếu đã có lượt làm bài thi của học viên, hệ thống từ chối xóa và cảnh báo: *"Không thể xóa đề thi đã có học viên nộp bài! Hãy chuyển đề sang trạng thái Đóng đề (trang_thai_mo_de = 0)."*
- **Bài học:** Khi xóa bài học, kiểm tra toàn bộ đề thi gắn với bài học đó xem đã có học viên làm bài (`LuotLamBaiThi`) hay chưa. Nếu có, từ chối xóa để bảo toàn lịch sử học tập.

### 5.8. Luồng 8: Theo Dõi Tiến Độ Học Tập Tự Động & Bảng Điều Khiển 2 Tab Học Viên
- **Giao diện 2 Tab tách biệt trên Dashboard Học viên:**
  - **Tab 1: Khóa học của tôi (`#pills-my-courses`):** Danh sách các khóa học học viên đã gửi yêu cầu hoặc đã được duyệt. Hiển thị thanh tiến độ học tập `% hoàn thành`, badge `Đã tham gia`, accordion danh sách bài học kèm bài kiểm tra chính thức và dropdown các đề ôn tập cá nhân. Nếu khóa học bị tạm đóng xuất bản nhưng học viên đã được duyệt từ trước, hiển thị badge cảnh báo tạm đóng bảo trì nhưng vẫn bảo lưu quyền học đầy đủ.
  - **Tab 2: Khám phá khóa học mới (`#pills-explore`):** Chỉ hiển thị các khóa học thỏa mãn ĐỒNG THỜI: `trang_thai_xuat_ban === 'xuat_ban'` VÀ `trang_thai_mo_dang_ky == 1` mà học viên chưa đăng ký. Tích hợp thanh tìm kiếm theo từ khóa và lọc theo danh mục khóa học, kèm nút gửi yêu cầu đăng ký một chạm.
- **Cập nhật tiến độ học tập tự động:**
  - Mỗi khi học viên bấm *"Hoàn thành bài học"* (`POST /hoc-vien/bai-hoc/{id}/hoan-thanh`) hoặc nộp bài thi chính thức đạt điểm qua môn (`diem >= diem_so_qua_mon`), hệ thống lưu bản ghi vào `tien_do_bai_hoc`.
  - Tự động tính toán lại:
    $$\text{phan\_tram\_hoan\_thanh} = \min\left(100, \text{round}\left(\frac{\text{số\_bài\_đã\_hoàn\_thành}}{\text{tổng\_số\_bài\_học\_của\_khóa}} \times 100, 1\right)\right)$$
  - Cập nhật vào cột `phan_tram_hoan_thanh` của bảng `ghi_danh_khoa_hoc`. Khi đạt 100%, tự động chuyển `trang_thai_khoa_hoc = 'hoan_thanh'`.

---

## 6. BẢNG PHÂN QUYỀN HỆ THỐNG

| ID | Mã quyền | Tên quyền | Trang tổng quan chính | Middleware | Quyền hạn tiêu biểu |
| :---: | :--- | :--- | :--- | :--- | :--- |
| **1** | `quan_tri` | Quản trị viên (Admin) | `/quan-tri/tong-quan` | `auth`, `quan_tri`, `tai_khoan_kich_hoat` | Toàn quyền hệ thống: Quản lý danh mục, khóa học, duyệt xuất bản, phân công GV, xóa tài khoản, reset mật khẩu, giám sát toàn bộ đề thi AI. |
| **2** | `giang_vien` | Giảng viên (Lecturer) | `/giang-vien/tong-quan` | `auth`, `giang_vien`, `tai_khoan_kich_hoat` | Tạo & quản lý khóa học, chương mục, bài giảng video, soạn đề thủ công, sinh đề AI không giới hạn, duyệt/từ chối học viên đăng ký, thi thử bài thi. |
| **3** | `hoc_vien` | Học viên (Student) | `/hoc-vien/tong-quan` | `auth`, `hoc_vien`, `tai_khoan_kich_hoat` | Xem khóa học mở đăng ký, gửi yêu cầu đăng ký, học bài giảng (khi đã được duyệt), thi trắc nghiệm, tạo đề thi AI (tối đa 3 lần/bài), chat với Trợ lý AI. |

---

## 7. QUY CHUẨN GIAO DIỆN & UI/UX (UI/UX CONVENTIONS)

1. **Layout Full-Width Cho Admin & Giảng Viên:**
   - Thẻ bọc ngoài cùng của bàn làm việc Quản trị viên (`resources/views/quan_tri/tong_quan.blade.php`) và Giảng viên (`resources/views/giang_vien/tong_quan.blade.php`) luôn sử dụng class:
     `<div class="container-fluid px-4">`
   - Phân chia tỷ lệ cột: Sidebar menu bên trái chiếm `col-lg-2` và khu vực nội dung bên phải chiếm `col-lg-10` giúp bảng dữ liệu rộng rãi, hiển thị tràn viền đẹp mắt.
2. **Cột Thao Tác Trong Bảng Dữ Liệu:**
   - Các nút thao tác (Sửa, Xóa, Phân công, Thi thử) trong bảng luôn bọc trong container Flexbox căn giữa có khoảng cách đệm rõ ràng:
     ```html
     <div class="d-flex align-items-center justify-content-center gap-2">
         <button class="btn btn-sm btn-outline-warning rounded-2 px-2 py-1" ...>...</button>
         <button class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" ...>...</button>
     </div>
     ```
   - Tuyệt đối không dùng class `btn-group` làm dính mép các nút thao tác.
   - Đồng bộ icon Bootstrap Icons (`bi-pencil-square`, `bi-trash3`, `bi-person-check`, `bi-play-circle`,...).
3. **Hiển Thị Tên Đề Thi & Bài Học Không Cắt Chuỗi:**
   - Tại tất cả các bảng dữ liệu của Admin và Giảng viên, không sử dụng các hàm cắt chuỗi giới hạn ký tự (`Str::limit(...)`) và không dùng class `text-truncate` hoặc style `max-width` cố định trên thẻ hiển thị tên.
   - Cho phép in đầy đủ toàn bộ chuỗi: `{{ $deThi->tieu_de_de_thi }}` và `{{ $deThi->chiTietBaiHoc->tieu_de_bai_hoc ?? '...' }}` để chữ tự động xuống dòng tự nhiên.
4. **Quy Chuẩn Hình Ảnh & Fallback Icon:**
   - Thẻ `<img>` luôn bọc kiểm tra `file_exists(public_path(...))` và có fallback icon mặc định:
     ```html
     @if(!empty($khoaHoc->hinh_anh) && file_exists(public_path($khoaHoc->hinh_anh)))
         <img src="{{ asset($khoaHoc->hinh_anh) }}" class="rounded-3 object-fit-cover" ...>
     @else
         <div class="bg-light d-flex align-items-center justify-content-center rounded-3 ...">
             <i class="bi bi-book fs-1 text-muted"></i>
         </div>
     @endif
     ```

---

## 8. BẢO MẬT & QUY TẮC PHÁT TRIỂN CODE (SECURITY & AI CODING RULES)

Khi làm việc trên dự án **EduMind AI**, mọi AI Assistant và lập trình viên **BẮT BUỘC** tuân thủ các nguyên tắc sau:

1. **Nguyên tắc Thay đổi Tối thiểu (Minimal Change):**
   - Chỉ chỉnh sửa đúng các file, method và dòng mã được yêu cầu trong tác vụ.
   - Tuyệt đối **KHÔNG** tự ý refactor mã nguồn ngoài phạm vi, không đổi tên các bảng cơ sở dữ liệu hiện có (`khoa_hoc`, `chi_tiet_bai_hoc`, `de_thi_trac_nghiem`, `ghi_danh_khoa_hoc`,...).
2. **Bảo toàn Tính Tương thích (Backward Compatibility):**
   - Hệ thống có nhiều alias tương thích cho cả tên tiếng Việt và URL cũ:
     - `tieu_de_khoa_hoc` $\leftrightarrow$ `ten_khoa_hoc`.
     - `id_bai_hoc` $\leftrightarrow$ `id_chi_tiet_bai_hoc`.
     - `thoi_luong_lam_bai_phut` $\leftrightarrow$ `thoi_gian_lam_bai`.
     - Route: `/dang-nhap` $\leftrightarrow$ `/login`, `/tong-quan` $\leftrightarrow$ `/dashboard`.
   - Giữ nguyên các alias này trong Model và Route để tránh gãy các liên kết cũ.
3. **Quy Tắc Bảo Mật Bắt Buộc:**
   - Mọi truy vấn liên quan đến lượt làm bài thi hoặc kết quả thi của học viên phải luôn kèm điều kiện: `where('id_hoc_vien', Auth::id())` (ngoại trừ Admin hoặc Giảng viên phụ trách khóa học).
   - Không bao giờ gửi đáp án đúng (`la_dap_an_chinh_xac`) và giải thích chi tiết xuống client trước khi học viên nộp bài.
   - Tất cả các thao tác ghi danh hoặc nộp bài thi phải bọc trong `DB::transaction()` và sử dụng `lockForUpdate()`.
   - Khi gọi Gemini API trong môi trường kiểm thử (Testing), bắt buộc mock `GeminiService`, không gọi API trực tiếp.
4. **Kiểm Tra Sau Khi Chỉnh Sửa:**
   - Luôn chạy kiểm tra cú pháp PHP: `php -l <file_path>`.
   - Chạy toàn bộ bộ test kiểm thử: `php artisan test`.
   - Chạy lệnh dọn dẹp cache view và route sau khi thay đổi Blade/Route:
     ```powershell
     php artisan view:clear
     php artisan route:clear
     php artisan config:clear
     ```
