# Lược đồ hiện tại (khóa học, bài học, đề thi, lượt thi)

Lập ngày 2026-11-26, nhánh `main` (commit `15ba3d2`). Nguồn: `SHOW CREATE TABLE` trên MySQL cục bộ (`elearning_ai_db`, chỉ đọc),
model trong `app/Models` và mã controller.

**Quan trọng:** thư mục `database/migrations` **không tạo** các bảng nghiệp vụ. Chúng được tạo ngoài Laravel (phpMyAdmin).
Migration chỉ thêm: unique/index (2026_11_17), cột `de_thi_trac_nghiem.loai_de_thi` (2026_11_18), bảng `nhat_ky_quan_tri` (2026_11_24).
Máy mới không thể dựng CSDL chỉ bằng `php artisan migrate`. Test dùng lược đồ rút gọn trong `tests/Concerns/DungCsdlTam.php`
(và vài file test tự dựng bảng), nên **thêm cột mới phải thêm cả ở đó**.

## 1. Quan hệ tổng quát

```
tai_khoan_nguoi_dung (giảng viên) 1─n khoa_hoc n─1 danh_muc_khoa_hoc
khoa_hoc 1─n chuong_muc_bai_hoc 1─n chi_tiet_bai_hoc 1─n de_thi_trac_nghiem 1─n cau_hoi_kiem_tra 1─n phuong_an_lua_chon
tai_khoan_nguoi_dung (học viên) 1─n ghi_danh_khoa_hoc n─1 khoa_hoc
ghi_danh_khoa_hoc 1─n tien_do_bai_hoc n─1 chi_tiet_bai_hoc
tai_khoan_nguoi_dung (học viên) 1─n luot_lam_bai_thi n─1 de_thi_trac_nghiem
luot_lam_bai_thi 1─n chi_tiet_cau_tra_loi n─1 cau_hoi_kiem_tra / phuong_an_lua_chon
```

Tên thật của "câu hỏi / đáp án": **`cau_hoi_kiem_tra`** (câu hỏi), **`phuong_an_lua_chon`** (phương án, cờ đúng
`la_dap_an_chinh_xac`), **`chi_tiet_cau_tra_loi`** (câu trả lời của học viên).

Mọi bảng dưới đây: InnoDB, `utf8mb4_unicode_ci`, khóa chính `bigint(20)` tự tăng, model có `$timestamps = false`.
Mọi khóa ngoại đều **không có `ON DELETE CASCADE`**: muốn xóa cha phải xóa con trước.

## 2. Bảng

### `khoa_hoc` — model `KhoaHoc` (PK `id_khoa_hoc`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_giang_vien_phu_trach | bigint | NOT NULL | FK → `tai_khoan_nguoi_dung.id_nguoi_dung` |
| id_danh_muc | bigint | NOT NULL | FK → `danh_muc_khoa_hoc.id_danh_muc` |
| tieu_de_khoa_hoc | varchar(255) | NOT NULL | |
| duong_dan_than_thien_slug | varchar(255) | NOT NULL | UNIQUE |
| mo_ta_ngan_gon | varchar(500) | NULL | |
| noi_dung_gioi_thieu_chi_tiet | longtext | NULL | |
| duong_dan_anh_bia | varchar(255) | NULL | cột cũ |
| hinh_anh | varchar(255) | NULL | ảnh bìa đang dùng |
| cap_do_khoa_hoc | varchar(50) | `moi_bat_dau` | dữ liệu thật: `co_ban`, `trung_binh`, `chuyen_sau` |
| trang_thai_xuat_ban | varchar(50) | `ban_nhap` | `xuat_ban`, `cho_duyet`, `ban_nhap`, `tam_an`; mã tạo mới đặt `xuat_ban` |
| trang_thai_mo_dang_ky | tinyint | 1 | INDEX; 1 mở, 0 đóng |
| tong_thoi_luong_phut | int | 0 | |
| thoi_diem_tao | timestamp | CURRENT_TIMESTAMP | |
| thoi_diem_cap_nhat | timestamp | `0000-00-00 00:00:00` | |

Quan hệ: `danhMuc`, `giangVien` (belongsTo); `danhSachGhiDanh`, `danhSachChuongMuc` (theo `thu_tu_sap_xep`),
`danhSachBaiHoc` (hasManyThrough qua chương). Accessor `ten_khoa_hoc`, `hinh_anh`.

### `chuong_muc_bai_hoc` — `ChuongMucBaiHoc` (PK `id_chuong_muc`)
`id_khoa_hoc` (FK → `khoa_hoc`), `tieu_de_chuong_muc` varchar(255) NOT NULL, `mo_ta_chuong_muc` text, `thu_tu_sap_xep` int = 1.
Quan hệ: `khoaHoc`, `danhSachBaiHoc` (theo `thu_tu_sap_xep`).

### `chi_tiet_bai_hoc` — `ChiTietBaiHoc` (PK `id_bai_hoc`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_chuong_muc | bigint | NOT NULL | FK → `chuong_muc_bai_hoc` |
| tieu_de_bai_hoc | varchar(255) | NOT NULL | |
| loai_bai_hoc | varchar(50) | `video` | dữ liệu thật: `van_ban`, `video` |
| duong_dan_video_bai_giang | varchar(255) | NULL | |
| thoi_luong_video_giay | int | 0 | đơn vị giây |
| noi_dung_bai_hoc_chi_tiet | longtext | **NOT NULL** | |
| tom_tat_kien_thuc_cho_ai | text | NULL | ngữ cảnh cho chatbot và sinh đề |
| duong_dan_tai_lieu_dinh_kem | varchar(255) | NULL | tệp trên disk `private` |
| cho_phep_hoc_thu | tinyint(1) | 0 | còn được ghi khi lưu bài, học thử đã bỏ khỏi giao diện |
| thu_tu_sap_xep | int | 1 | |

Quan hệ: `chuongMuc`; `danhSachDeThi`, `deThiChinhThuc`, `danhSachDeOnTap`, `deThi`/`deThiTracNghiem` (đề mới nhất, **kể cả đề
ôn tập của học viên**), `danhSachTienDo`. Accessor `id_chi_tiet_bai_hoc` là bí danh của `id_bai_hoc`.

### `ghi_danh_khoa_hoc` — `GhiDanhKhoaHoc` (PK `id_ghi_danh`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_hoc_vien | bigint | NOT NULL | FK → `tai_khoan_nguoi_dung` |
| id_khoa_hoc | bigint | NOT NULL | FK → `khoa_hoc` |
| phan_tram_hoan_thanh | float | 0 | |
| trang_thai_khoa_hoc | varchar(50) | `dang_hoc` | `dang_hoc`, `hoan_thanh` |
| trang_thai_duyet | tinyint | 0 | INDEX; **0 chờ, 1 duyệt, 2 từ chối** |
| ngay_ghi_danh | timestamp | CURRENT_TIMESTAMP | gửi lại yêu cầu sẽ ghi đè |
| ngay_hoan_thanh | timestamp | `0000-00-00 00:00:00` | |

UNIQUE (`id_hoc_vien`, `id_khoa_hoc`). Quan hệ: `hocVien`, `khoaHoc`, `danhSachTienDo`.

### `tien_do_bai_hoc` — `TienDoBaiHoc` (PK `id_tien_do`)
`id_ghi_danh` (FK), `id_bai_hoc` (FK), `da_hoan_thanh` tinyint(1) = 0,
`thoi_diem_hoan_thanh` timestamp CURRENT_TIMESTAMP **ON UPDATE CURRENT_TIMESTAMP** (đổi mỗi lần cập nhật dòng).
Không có UNIQUE (`id_ghi_danh`, `id_bai_hoc`).

### `de_thi_trac_nghiem` — `DeThiTracNghiem` (PK `id_de_thi`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_bai_hoc | bigint | NOT NULL | FK → `chi_tiet_bai_hoc` |
| id_chi_tiet_bai_hoc | bigint | NULL | INDEX, **không FK**; bản sao của `id_bai_hoc` |
| id_nguoi_tao | bigint | NULL | **không FK** |
| loai_de_thi | varchar(30) | `chinh_thuc` | INDEX; `chinh_thuc`, `on_tap_ca_nhan` |
| tieu_de_de_thi | varchar(255) | NOT NULL | |
| mo_ta_yeu_cau | text | NULL | |
| thoi_luong_lam_bai_phut | int | 15 | |
| diem_so_toi_da | float | 10 | mã chấm điểm luôn tính thang 10 |
| diem_so_qua_mon | float | 5 | |
| so_lan_lam_lai_toi_da | int | 3 | 0 = không giới hạn; chỉ áp dụng cho học viên |
| cho_phep_xem_loi_giai | tinyint(1) | 1 | chỉ trang kết quả (view) kiểm tra |
| trang_thai_mo_de | tinyint(1) | 1 | |

Không có cột thời điểm tạo, thời điểm mở/đóng đề.
Quan hệ: `nguoiTao`, `baiHoc`, `danhSachCauHoi` (theo `thu_tu_hien_thi`), `danhSachLuotLamBai`. Scope `chinhThuc`, `onTapCaNhan`.

### `cau_hoi_kiem_tra` — `CauHoiKiemTra` (PK `id_cau_hoi`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_de_thi | bigint | NOT NULL | FK → `de_thi_trac_nghiem` |
| noi_dung_cau_hoi | text | NOT NULL | |
| giai_thich_chi_tiet_dap_an | text | NULL | `$hidden` |
| nguon_goc_cau_hoi | varchar(50) | `ai_tao` | `ai_tao` (giảng viên sinh bằng AI), `ai_sinh` (từ luồng `AiTaoDeThiController`), `giang_vien_soan` |
| trang_thai_kiem_duyet | varchar(50) | `da_duyet` | **dữ liệu lẫn hai dạng:** `da_duyet` và `1` |
| muc_do_kho | varchar(50) | `trung_binh` | `de`, `trung_binh`, `kho` |
| diem_so_cau_hoi | float | 1 | |
| thu_tu_hien_thi | int | 1 | |

Không gắn trực tiếp với bài học hay ngân hàng câu hỏi: mỗi câu thuộc đúng một đề.
Quan hệ: `deThi`, `danhSachPhuongAn`.

### `phuong_an_lua_chon` — `PhuongAnLuaChon` (PK `id_phuong_an`)
`id_cau_hoi` (FK), `ky_tu_phuong_an` char(1) NOT NULL, `noi_dung_phuong_an` text NOT NULL,
`la_dap_an_chinh_xac` tinyint(1) = 0 (`$hidden`). Mỗi câu 4 phương án (A–D); trang thi xáo trộn và gán lại ký tự.
**Không bao giờ đưa `la_dap_an_chinh_xac` xuống trình duyệt khi đang thi.**

### `luot_lam_bai_thi` — `LuotLamBaiThi` (PK `id_luot_lam_bai`)
| Cột | Kiểu | Null / mặc định | Ghi chú |
|---|---|---|---|
| id_de_thi | bigint | NOT NULL | FK |
| id_hoc_vien | bigint | NOT NULL | FK → `tai_khoan_nguoi_dung` (giảng viên thi thử cũng ghi vào đây) |
| lan_thi_thu | int | 1 | |
| thoi_diem_bat_dau_lam | timestamp | CURRENT_TIMESTAMP | máy chủ tính hạn giờ từ đây |
| thoi_diem_nop_bai | timestamp | `0000-00-00 00:00:00` | **giá trị zero = chưa nộp** |
| tong_so_cau_hoi | int | NOT NULL | |
| so_cau_tra_loi_dung | int | 0 | |
| tong_diem_dat_duoc | float | 0 | thang 10 |
| ket_qua_xep_loai | varchar(50) | `chua_xong` | thực tế: `Chua_nop`, `Dat`, `Khong_dat` |

Không có UNIQUE chống trùng lượt (chống trùng bằng transaction + `lockForUpdate`).
Quan hệ: `deThi`, `hocVien`. Accessor **`da_nop_bai`** — dùng khi thống kê/xuất báo cáo để loại lượt đang làm dở.

### `chi_tiet_cau_tra_loi` — `ChiTietCauTraLoi` (PK `id_chi_tiet_tra_loi`)
`id_luot_lam_bai` (FK), `id_cau_hoi` (FK), `id_phuong_an_da_chon` bigint NULL (FK → `phuong_an_lua_chon`),
`danh_gia_dung_sai` tinyint(1) = 0. UNIQUE (`id_luot_lam_bai`, `id_cau_hoi`).

## 3. Điểm cần nhớ khi làm tính năng mới

1. Thống kê/xuất điểm phải lọc lượt chưa nộp (`ket_qua_xep_loai <> 'Chua_nop'` và ngày nộp khác zero). Dashboard Giảng viên
   hiện chưa lọc.
2. `sql_mode` cục bộ là `NO_ENGINE_SUBSTITUTION` nên chấp nhận ngày zero; MySQL cấu hình strict sẽ báo lỗi.
3. `Carbon::parse('0000-00-00 00:00:00')` cho ra năm âm: kiểm tra zero trước khi định dạng.
4. `trang_thai_kiem_duyet` phải coi cả `da_duyet` lẫn `1` là đã duyệt.
5. Xóa đề, câu hỏi, bài học phải xóa con theo thứ tự (không cascade).
6. Bảng khác trong CSDL: `danh_muc_khoa_hoc`, `phan_quyen`, `tai_khoan_nguoi_dung`, `lich_su_tro_giang_ai`, `nhat_ky_quan_tri`,
   và các bảng mặc định của Laravel (`users`, `password_resets`, `failed_jobs`, `personal_access_tokens`, `migrations`).
7. `PROJECT_CONTEXT.md` đã lỗi thời ở một số chỗ: ghi Laravel 9/10 và PHP 8.1+ (thực tế Laravel 8.83.29, PHP 8.0.30);
   bảng route quản trị còn mô tả method cũ và reset mật khẩu `123456`.
