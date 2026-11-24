<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XacThucController;
use App\Http\Controllers\AiTaoDeThiController;
use App\Http\Controllers\HocVienController;
use App\Http\Controllers\ThiTracNghiemController;
use App\Http\Controllers\TroLyAiController;
use App\Http\Controllers\QuanTriController;
use App\Http\Controllers\QuanTriNguoiDungController;
use App\Http\Controllers\GiangVienController;
use App\Http\Controllers\TrangChuController;
use Illuminate\Support\Facades\Auth;
use App\Models\KhoaHoc;
use App\Models\DeThiTracNghiem;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| 1. Public Routes (Khách vãng lai, không cần đăng nhập)
|--------------------------------------------------------------------------
*/

// Trang chủ công khai (tìm kiếm qua tham số ?q=)
Route::get('/', [TrangChuController::class, 'index'])->name('home');

// ==========================================
// Nhóm Xác thực (Authentication - URL tiếng Việt kebab-case)
// ==========================================
Route::get('/dang-nhap', [XacThucController::class, 'showLoginForm'])->name('login');
Route::post('/dang-nhap', [XacThucController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/dang-xuat', [XacThucController::class, 'logout'])->name('logout');

Route::get('/dang-ky', [XacThucController::class, 'showRegisterForm'])->name('register');
Route::post('/dang-ky', [XacThucController::class, 'register'])->name('register.post');

// Chuyển hướng tương thích cho URL xác thực cũ
Route::redirect('/login', '/dang-nhap');
Route::redirect('/register', '/dang-ky');
Route::redirect('/logout', '/dang-nhap');


/*
|--------------------------------------------------------------------------
| 2. Authenticated Routes (Bắt buộc phải đăng nhập)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // Route điều hướng trung tâm sau khi đăng nhập
    Route::get('/tong-quan', function () {
        $user = Auth::user();
        if ($user) {
            if ((int)$user->id_phan_quyen === 1) {
                return redirect()->route('quan_tri.tong_quan');
            } elseif ((int)$user->id_phan_quyen === 2) {
                return redirect()->route('giang_vien.tong_quan');
            }
            return redirect()->route('hoc_vien.tong_quan');
        }
        return redirect()->route('login');
    })->name('dashboard');

    // Chuyển hướng tương thích các URL trung tâm cũ
    Route::redirect('/dashboard', '/tong-quan');
    Route::redirect('/home', '/tong-quan');

    // Đổi mật khẩu cá nhân (Dành cho cả 3 vai trò: Admin, Giảng viên, Học viên)
    Route::post('/doi-mat-khau', [XacThucController::class, 'doiMatKhauCaNhan'])->name('tai_khoan.doi_mat_khau');

    // ==========================================
    // 3. Nhóm Quản trị hệ thống (/quan-tri/...)
    // Bảo vệ chặt chẽ: Bắt buộc đăng nhập & id_phan_quyen = 1
    // ==========================================
    Route::middleware(['auth', 'quan_tri'])->prefix('quan-tri')->name('quan_tri.')->group(function () {
        // Tổng quan
        Route::get('/tong-quan', [QuanTriController::class, 'tongQuan'])->name('tong_quan');

        // Quản lý tài khoản
        Route::get('/tai-khoan', [QuanTriController::class, 'quanLyTaiKhoan'])->name('tai_khoan');
        Route::post('/tai-khoan/them', [QuanTriNguoiDungController::class, 'them'])->name('tai_khoan.them');
        // Tên route cũ được giữ làm alias; hai action này đã tách riêng và an toàn hơn
        Route::post('/tai-khoan/cap-nhat-quyen/{id}', [QuanTriNguoiDungController::class, 'doiVaiTro'])->name('tai_khoan.cap_nhat_quyen');
        Route::post('/tai-khoan/dat-lai-mat-khau/{id}', [QuanTriNguoiDungController::class, 'datLaiMatKhau'])->name('tai_khoan.dat_lai_mat_khau');
        Route::delete('/tai-khoan/xoa/{id}', [QuanTriNguoiDungController::class, 'xoa'])->name('tai_khoan.xoa');

        // Chi tiết và sửa thông tin cơ bản của người dùng
        Route::get('/nguoi-dung/{id}', [QuanTriNguoiDungController::class, 'chiTiet'])->whereNumber('id')->name('nguoi_dung.chi_tiet');
        Route::post('/nguoi-dung/{id}/cap-nhat', [QuanTriNguoiDungController::class, 'capNhat'])->whereNumber('id')->name('nguoi_dung.cap_nhat');
        Route::post('/nguoi-dung/{id}/doi-vai-tro', [QuanTriNguoiDungController::class, 'doiVaiTro'])->whereNumber('id')->name('nguoi_dung.doi_vai_tro');
        Route::post('/nguoi-dung/{id}/doi-trang-thai', [QuanTriNguoiDungController::class, 'doiTrangThai'])->whereNumber('id')->name('nguoi_dung.doi_trang_thai');
        Route::post('/nguoi-dung/{id}/dat-lai-mat-khau', [QuanTriNguoiDungController::class, 'datLaiMatKhau'])->whereNumber('id')->name('nguoi_dung.dat_lai_mat_khau');

        // Quản lý & Kiểm duyệt Khóa học, Danh mục
        Route::get('/khoa-hoc', [QuanTriController::class, 'quanLyKhoaHoc'])->name('khoa_hoc');
        Route::post('/danh-muc/them', [QuanTriController::class, 'themDanhMuc'])->name('danh_muc.them');
        Route::post('/danh-muc/cap-nhat/{id}', [QuanTriController::class, 'capNhatDanhMuc'])->name('danh_muc.cap_nhat');
        Route::match(['post', 'delete'], '/danh-muc/xoa/{id}', [QuanTriController::class, 'xoaDanhMuc'])->name('danh_muc.xoa');
        Route::post('/khoa-hoc/them', [QuanTriController::class, 'themKhoaHoc'])->name('khoa_hoc.them');
        Route::post('/khoa-hoc/cap-nhat/{id}', [QuanTriController::class, 'capNhatKhoaHoc'])->name('khoa_hoc.cap_nhat');
        Route::post('/khoa-hoc/duyet/{id}', [QuanTriController::class, 'duyetKhoaHoc'])->name('khoa_hoc.duyet');
        Route::post('/khoa-hoc/phan-cong/{id}', [QuanTriController::class, 'phanCongGiangVien'])->name('khoa_hoc.phan_cong');
        Route::delete('/khoa-hoc/xoa/{id}', [QuanTriController::class, 'xoaKhoaHoc'])->name('khoa_hoc.xoa');

        // Giám sát đề thi AI
        Route::get('/de-thi', [QuanTriController::class, 'giamSatDeThi'])->name('de_thi');
        Route::delete('/de-thi/xoa/{id}', [QuanTriController::class, 'xoaDeThi'])->name('de_thi.xoa');
    });

    // Chuyển hướng tương thích cho URL quản trị cũ
    Route::redirect('/admin/dashboard', '/quan-tri/tong-quan')->name('admin.dashboard');
    Route::redirect('/admin', '/quan-tri/tong-quan');

    // ==========================================
    // 4. Nhóm Giảng viên (/giang-vien/...)
    // Bảo vệ: Bắt buộc đăng nhập & id_phan_quyen = 2
    // ==========================================
    Route::middleware(['auth', 'giang_vien'])->prefix('giang-vien')->name('giang_vien.')->group(function () {
        // Tổng quan bàn làm việc
        Route::get('/tong-quan', [GiangVienController::class, 'tongQuan'])->name('tong_quan');

        // Quản lý Khóa học & Giáo trình bài giảng
        Route::post('/khoa-hoc/them', [GiangVienController::class, 'themKhoaHoc'])->name('khoa_hoc.them');
        Route::post('/khoa-hoc/cap-nhat/{id}', [GiangVienController::class, 'capNhatKhoaHoc'])->name('khoa_hoc.cap_nhat');
        Route::delete('/khoa-hoc/xoa/{id}', [GiangVienController::class, 'xoaKhoaHoc'])->name('khoa_hoc.xoa');
        Route::post('/khoa-hoc/{id}/them-chuong', [GiangVienController::class, 'themChuong'])->name('chuong.them');
        Route::post('/chuong/{id}/them-bai-hoc', [GiangVienController::class, 'themBaiHoc'])->name('bai_hoc.them');
        Route::post('/bai-hoc/cap-nhat/{id}', [GiangVienController::class, 'capNhatBaiHoc'])->name('bai_hoc.cap_nhat');
        Route::delete('/bai-hoc/xoa/{id}', [GiangVienController::class, 'xoaBaiHoc'])->name('bai_hoc.xoa');

        // Chuyên môn Đề thi AI (Tự soạn thủ công & AI sinh thông minh chống trùng)
        Route::post('/de-thi/tao-thu-cong', [GiangVienController::class, 'taoDeThiThuCong'])->name('de_thi.tao_thu_cong');
        Route::post('/de-thi/sinh-ai', [GiangVienController::class, 'sinhDeThiAi'])->middleware('throttle:5,1')->name('de_thi.sinh_ai_modal');
        Route::post('/bai-hoc/{id}/sinh-de-thi-ai', [GiangVienController::class, 'sinhDeThiAi'])->middleware('throttle:5,1')->name('de_thi.sinh_ai');
        Route::post('/cau-hoi/cap-nhat/{id}', [GiangVienController::class, 'capNhatCauHoi'])->name('cau_hoi.cap_nhat');
        Route::delete('/de-thi/xoa/{id}', [GiangVienController::class, 'xoaDeThi'])->name('de_thi.xoa');

        // Duyệt hoặc từ chối yêu cầu đăng ký học viên
        Route::post('/duyet-hoc-vien/{id}', [GiangVienController::class, 'duyetHocVien'])->name('duyet_hoc_vien');
        Route::post('/tu-choi-hoc-vien/{id}', [GiangVienController::class, 'tuChoiHocVien'])->name('tu_choi_hoc_vien');

        // Xem trước bài học và video bài giảng
        Route::get('/bai-hoc/{id}', [HocVienController::class, 'showLesson'])->name('bai_hoc.xem');
    });

    // ==========================================
    // 5. Nhóm Học viên (/hoc-vien/...)
    // Bảo vệ chặt chẽ: Bắt buộc đăng nhập & id_phan_quyen = 3
    // ==========================================
    Route::middleware(['auth', 'hoc_vien'])->prefix('hoc-vien')->group(function () {
        // Tổng quan bảng điều khiển học viên
        Route::get('/tong-quan', [HocVienController::class, 'dashboard'])->name('hoc_vien.tong_quan');

        // Gửi yêu cầu đăng ký khóa học
        Route::post('/dang-ky-khoa-hoc/{id}', [HocVienController::class, 'dangKyKhoaHoc'])->name('hoc_vien.dang_ky_khoa_hoc');

        // Chi tiết bài học
        Route::get('/bai-hoc/{id}', [HocVienController::class, 'showLesson'])->name('student.lesson.show');
        Route::get('/chi-tiet-bai-hoc/{id}', [HocVienController::class, 'showLesson'])->name('hoc_vien.chi_tiet_bai_hoc');
        Route::get('/bai-hoc/{id}/tai-lieu', [HocVienController::class, 'taiTaiLieuBaiHoc'])->name('bai_hoc.tai_tai_lieu');
        Route::post('/bai-hoc/{id}/hoan-thanh', [HocVienController::class, 'hoanThanhBaiHoc'])->name('hoc_vien.bai_hoc.hoan_thanh');

        // Làm bài thi trắc nghiệm
        Route::get('/thi/{id}', [ThiTracNghiemController::class, 'take'])->name('quiz.take');
        Route::get('/de-thi/{id}', [ThiTracNghiemController::class, 'take'])->name('dethi.show');
        Route::get('/lam-bai-thi/{id}', [ThiTracNghiemController::class, 'take'])->name('hoc_vien.lam_bai_thi');

        // Nộp bài thi
        Route::post('/nop-bai/{id}', [AiTaoDeThiController::class, 'nopBai'])->name('dethi.nopbai');
        Route::post('/nop-bai', [AiTaoDeThiController::class, 'nopBai']);
        Route::post('/de-thi/{id}/nop-bai', [AiTaoDeThiController::class, 'nopBai']);
        Route::post('/lam-bai-thi/{id}/nop-bai', [AiTaoDeThiController::class, 'nopBai'])->name('hoc_vien.nop_bai');

        // Xem kết quả làm bài thi
        Route::get('/ket-qua/{id}', [AiTaoDeThiController::class, 'xemKetQua'])->name('dethi.ketqua');
        Route::get('/ket-qua-thi/{id}', [AiTaoDeThiController::class, 'xemKetQua'])->name('hoc_vien.ket_qua_thi');

        // AI Tạo câu hỏi trắc nghiệm tự động (Throttle 5 requests / phút)
        Route::post('/bai-hoc/{id}/ai-tao-cau-hoi', [AiTaoDeThiController::class, 'generateQuiz'])->middleware('throttle:5,1')->name('baihoc.ai-tao-cau-hoi');
        Route::post('/hoc-vien/bai-hoc/{id}/sinh-de-thi-ai', [AiTaoDeThiController::class, 'generateQuiz'])->middleware('throttle:5,1')->name('hoc_vien.sinh_de_thi_ai');
        Route::post('/hoc-vien/sinh-de-thi-ai/{id}', [AiTaoDeThiController::class, 'generateQuiz'])->middleware('throttle:5,1');

        // Trợ lý học tập AI Gemini (Throttle 10 requests / phút)
        Route::post('/tro-ly-ai/hoi-dap', [TroLyAiController::class, 'ask'])->middleware('throttle:10,1');
    });

    // Chuyển hướng tương thích cho URL học viên cũ
    Route::redirect('/student/dashboard', '/hoc-vien/tong-quan')->name('student.dashboard');
    Route::get('/student/bai-hoc/{id}', function ($id) {
        return redirect()->route('student.lesson.show', $id);
    });
    Route::get('/quiz/{id}', function ($id) {
        return redirect()->route('quiz.take', $id);
    });
    Route::get('/de-thi/{id}', function ($id) {
        return redirect()->route('quiz.take', $id);
    });
    Route::post('/de-thi/{id}/nop-bai', [AiTaoDeThiController::class, 'nopBai']);
    Route::post('/bai-hoc/{id}/ai-tao-cau-hoi', [AiTaoDeThiController::class, 'generateQuiz'])->middleware('throttle:5,1');

    // ==========================================
    // 5. Trợ lý AI (Chatbot - Throttle 10 requests / phút)
    // ==========================================
    Route::post('/tro-ly-ai/hoi-dap', [TroLyAiController::class, 'ask'])->middleware('throttle:10,1')->name('chatbot.ask');
    Route::post('/chatbot/ask', [TroLyAiController::class, 'ask'])->middleware('throttle:10,1');
});