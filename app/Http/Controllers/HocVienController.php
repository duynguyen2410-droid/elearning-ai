<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KhoaHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\GhiDanhKhoaHoc;
use App\Models\User;
use App\Traits\KiemTraTruyCapKhoaHoc;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HocVienController extends Controller
{
    use KiemTraTruyCapKhoaHoc;
    /**
     * Bảng điều khiển học viên
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $tuKhoa = trim($request->input('tu_khoa', ''));
        $danhMucId = $request->input('danh_muc');

        // Danh mục phục vụ bộ lọc tìm kiếm
        $danhSachDanhMuc = \App\Models\DanhMucKhoaHoc::orderBy('thu_tu_hien_thi', 'asc')->get();

        // Quan hệ eager load tối ưu
        $withRelations = [
            'giangVien',
            'danhMuc',
            'danhSachChuongMuc.danhSachBaiHoc.deThi' => function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('loai_de_thi', 'chinh_thuc')
                      ->orWhereNull('loai_de_thi')
                      ->orWhere('id_nguoi_tao', $user?->id_nguoi_dung ?? 0);
                });
            },
            'danhSachChuongMuc.danhSachBaiHoc.deThiChinhThuc',
            'danhSachChuongMuc.danhSachBaiHoc.danhSachDeThi' => function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('loai_de_thi', 'chinh_thuc')
                      ->orWhereNull('loai_de_thi')
                      ->orWhere('id_nguoi_tao', $user?->id_nguoi_dung ?? 0);
                });
            },
        ];

        // Lấy danh sách ghi danh của học viên
        $danhSachGhiDanh = collect();
        $idKhoaHocDaDangKy = [];
        $enrolledCourseIds = [];
        if ($user) {
            $danhSachGhiDanh = GhiDanhKhoaHoc::where('id_hoc_vien', $user->id_nguoi_dung)->get()->keyBy('id_khoa_hoc');
            $idKhoaHocDaDangKy = $danhSachGhiDanh->where('trang_thai_duyet', 1)->pluck('id_khoa_hoc')->toArray();
            $enrolledCourseIds = $danhSachGhiDanh->pluck('id_khoa_hoc')->toArray();
        }

        // 1. KHÓA HỌC CỦA TÔI: Tất cả khóa học học viên đã gửi yêu cầu hoặc đã được duyệt
        $khoaHocCuaToi = collect();
        if (!empty($enrolledCourseIds)) {
            $khoaHocCuaToi = KhoaHoc::whereIn('id_khoa_hoc', $enrolledCourseIds)
                ->with($withRelations)
                ->get();

            foreach ($khoaHocCuaToi as $kh) {
                $ghiDanh = $danhSachGhiDanh->get($kh->id_khoa_hoc);
                $trangThaiDuyet = $ghiDanh ? (int)$ghiDanh->trang_thai_duyet : null;
                $kh->da_dang_ky = true;
                $kh->trang_thai_duyet = $trangThaiDuyet;
                $kh->phan_tram_hoan_thanh = $ghiDanh ? (float)$ghiDanh->phan_tram_hoan_thanh : 0;
                $kh->bai_hoc_dau_tien = $kh->danhSachChuongMuc?->pluck('danhSachBaiHoc')->flatten()->first();
            }
        }

        // 2. KHÁM PHÁ KHÓA HỌC MỚI: Thỏa mãn ĐỒNG THỜI trang_thai_xuat_ban = 'xuat_ban' và trang_thai_mo_dang_ky = 1
        // Và học viên CHƯA đăng ký
        $khamPhaQuery = KhoaHoc::where('trang_thai_xuat_ban', 'xuat_ban')
            ->where('trang_thai_mo_dang_ky', 1);

        if (!empty($enrolledCourseIds)) {
            $khamPhaQuery->whereNotIn('id_khoa_hoc', $enrolledCourseIds);
        }

        if (!empty($tuKhoa)) {
            $khamPhaQuery->where(function ($q) use ($tuKhoa) {
                $q->where('tieu_de_khoa_hoc', 'like', "%{$tuKhoa}%")
                  ->orWhere('mo_ta_ngan_gon', 'like', "%{$tuKhoa}%");
            });
        }

        if (!empty($danhMucId)) {
            $khamPhaQuery->where('id_danh_muc', $danhMucId);
        }

        $khoaHocKhamPha = $khamPhaQuery->with($withRelations)->orderByDesc('id_khoa_hoc')->get();

        foreach ($khoaHocKhamPha as $kh) {
            $kh->da_dang_ky = false;
            $kh->trang_thai_duyet = null;
            $kh->phan_tram_hoan_thanh = 0;
            $kh->bai_hoc_dau_tien = $kh->danhSachChuongMuc?->pluck('danhSachBaiHoc')->flatten()->first();
        }

        // Danh sách tổng hợp giữ tính tương thích ngược
        $danhSachKhoaHoc = $khoaHocCuaToi->concat($khoaHocKhamPha);

        // Thống kê số lần học viên đã tạo đề thi AI cho từng bài học
        $soLanTaoDeTheoBaiHoc = [];
        if ($user) {
            $soLanTaoDeTheoBaiHoc = \App\Models\DeThiTracNghiem::where('id_nguoi_tao', $user->id_nguoi_dung)
                ->selectRaw('COALESCE(id_chi_tiet_bai_hoc, id_bai_hoc) as id_bai_hoc, count(*) as total')
                ->groupBy(\Illuminate\Support\Facades\DB::raw('COALESCE(id_chi_tiet_bai_hoc, id_bai_hoc)'))
                ->pluck('total', 'id_bai_hoc')
                ->toArray();
        }

        return view('hoc_vien.tong_quan', compact(
            'user',
            'khoaHocCuaToi',
            'khoaHocKhamPha',
            'danhSachKhoaHoc',
            'danhSachDanhMuc',
            'tuKhoa',
            'danhMucId',
            'idKhoaHocDaDangKy',
            'soLanTaoDeTheoBaiHoc'
        ));
    }

    /**
     * Xem chi tiết bài học
     */
    public function showLesson($id)
    {
        $baiHoc = ChiTietBaiHoc::with([
            'chuongMuc.khoaHoc.giangVien',
            'chuongMuc.khoaHoc.danhMuc',
            'deThi',
            'deThiTracNghiem',
        ])->findOrFail($id);

        $chuongMuc = $baiHoc->chuongMuc;
        $khoaHoc = $chuongMuc ? $chuongMuc->khoaHoc : null;

        // KIỂM TRA QUYỀN TRUY CẬP:
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$this->kiemTraQuyenBaiHoc($user, $baiHoc)) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Khóa học này đang chờ giảng viên phê duyệt, bạn chưa thể truy cập bài học!');
        }

        $isOwnerOrAdmin = ((int)$user->id_phan_quyen === 1) ||
                          ($khoaHoc && (
                              (int)$khoaHoc->id_giang_vien_phu_trach === (int)$user->id_nguoi_dung ||
                              (int)($khoaHoc->id_nguoi_tao ?? 0) === (int)$user->id_nguoi_dung
                          ));
        $daDangKy = true;

        if ($khoaHoc) {
            $khoaHoc->load([
                'danhSachChuongMuc.danhSachBaiHoc.deThi',
                'giangVien',
                'danhMuc',
            ]);
        }

        $danhSachBaiHoc = $chuongMuc ? $chuongMuc->danhSachBaiHoc : collect();

        return view('hoc_vien.chi_tiet_bai_hoc', compact('baiHoc', 'chuongMuc', 'khoaHoc', 'danhSachBaiHoc', 'daDangKy', 'isOwnerOrAdmin'));
    }

    /**
     * Alias tiếng Việt cho dashboard
     */
    public function tongQuan()
    {
        return $this->dashboard();
    }

    /**
     * Alias tiếng Việt cho showLesson
     */
    public function chiTietBaiHoc($id)
    {
        return $this->showLesson($id);
    }

    /**
     * Làm bài thi trắc nghiệm (cho cả Học viên và Giảng viên thi thử)
     */
    public function lamBaiThi($id)
    {
        return app(ThiTracNghiemController::class)->take($id);
    }

    /**
     * Nộp bài thi trắc nghiệm
     */
    public function nopBaiThi(Request $request, $id = null)
    {
        return app(AiTaoDeThiController::class)->nopBai($request, $id);
    }

    /**
     * Sinh đề thi trắc nghiệm bằng AI
     */
    public function sinhDeThiAi(Request $request, $id)
    {
        return app(AiTaoDeThiController::class)->generateQuiz($request, $id);
    }

    /**
     * Alias sinh đề thi cho học viên
     */
    /**
     * Gửi yêu cầu đăng ký khóa học
     */
    public function dangKyKhoaHoc(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $khoaHoc = KhoaHoc::findOrFail($id);

        if ($khoaHoc->trang_thai_xuat_ban !== 'xuat_ban' || (int)($khoaHoc->trang_thai_mo_dang_ky ?? 1) !== 1) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Khóa học này hiện chưa xuất bản hoặc đang đóng đăng ký.');
        }

        return DB::transaction(function () use ($user, $khoaHoc) {
            $ghiDanh = GhiDanhKhoaHoc::where('id_hoc_vien', $user->id_nguoi_dung)
                ->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)
                ->lockForUpdate()
                ->first();

            if ($ghiDanh) {
                if ((int)$ghiDanh->trang_thai_duyet === 1) {
                    return redirect()->route('hoc_vien.tong_quan')
                        ->with('info', 'Bạn đã được phê duyệt tham gia khóa học này từ trước.');
                }
                if ((int)$ghiDanh->trang_thai_duyet === 0) {
                    return redirect()->route('hoc_vien.tong_quan')
                        ->with('warning', 'Yêu cầu đăng ký của bạn đang chờ giảng viên xét duyệt.');
                }
                // Bị từ chối (trang_thai_duyet == 2): Cho phép gửi lại yêu cầu
                $ghiDanh->trang_thai_duyet = 0;
                $ghiDanh->ngay_ghi_danh = Carbon::now();
                $ghiDanh->save();

                return redirect()->route('hoc_vien.tong_quan')
                    ->with('success', 'Đã gửi lại yêu cầu đăng ký khóa học "' . ($khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc) . '"! Vui lòng chờ giảng viên xét duyệt.');
            }

            // Tạo mới yêu cầu đăng ký
            GhiDanhKhoaHoc::create([
                'id_hoc_vien' => $user->id_nguoi_dung,
                'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
                'trang_thai_duyet' => 0,
                'phan_tram_hoan_thanh' => 0,
                'trang_thai_khoa_hoc' => 'dang_hoc',
                'ngay_ghi_danh' => Carbon::now(),
            ]);

            return redirect()->route('hoc_vien.tong_quan')
                ->with('success', 'Đã gửi yêu cầu đăng ký khóa học "' . ($khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc) . '" thành công! Vui lòng chờ giảng viên phê duyệt.');
        });
    }

    /**
     * Tải tài liệu bài học an toàn (phân quyền nghiêm ngặt qua private disk)
     */
    public function taiTaiLieuBaiHoc($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $baiHoc = ChiTietBaiHoc::with('chuongMuc.khoaHoc')->findOrFail($id);

        if (!$this->kiemTraQuyenBaiHoc($user, $baiHoc)) {
            abort(403, 'Bạn không có quyền tải tài liệu của bài học này.');
        }

        if (empty($baiHoc->duong_dan_tai_lieu_dinh_kem)) {
            return back()->with('error', 'Bài học này không có tài liệu đính kèm.');
        }

        $path = $baiHoc->duong_dan_tai_lieu_dinh_kem;

        if (\Illuminate\Support\Facades\Storage::disk('private')->exists($path)) {
            return \Illuminate\Support\Facades\Storage::disk('private')->download($path);
        }

        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->download($path);
        }

        $publicOrAbsolute = public_path($path);
        if (file_exists($publicOrAbsolute) && is_file($publicOrAbsolute)) {
            return response()->download($publicOrAbsolute);
        }

        return back()->with('error', 'Tệp tin tài liệu không tồn tại trên hệ thống.');
    }

    /**
     * Học viên bấm nút Đánh dấu hoàn thành bài học
     */
    public function hoanThanhBaiHoc(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $baiHoc = ChiTietBaiHoc::with('chuongMuc.khoaHoc')->findOrFail($id);

        if (!$this->kiemTraQuyenBaiHoc($user, $baiHoc)) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Bạn chưa được duyệt tham gia khóa học này!');
        }

        $this->capNhatTienDoHocTap($user->id_nguoi_dung, $baiHoc);

        return back()->with('success', 'Đã đánh dấu hoàn thành bài học "' . $baiHoc->tieu_de_bai_hoc . '"!');
    }

    /**
     * Logic tính toán và cập nhật tiến độ hoàn thành khóa học (%)
     */
    public function capNhatTienDoHocTap($idHocVien, ChiTietBaiHoc $baiHoc): ?GhiDanhKhoaHoc
    {
        $khoaHoc = $baiHoc->chuongMuc?->khoaHoc;
        if (!$khoaHoc) {
            return null;
        }

        $ghiDanh = GhiDanhKhoaHoc::where('id_hoc_vien', $idHocVien)
            ->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)
            ->first();

        if (!$ghiDanh) {
            return null;
        }

        // Lưu bản ghi vào bảng tien_do_bai_hoc
        \App\Models\TienDoBaiHoc::updateOrCreate(
            [
                'id_ghi_danh' => $ghiDanh->id_ghi_danh,
                'id_bai_hoc'  => $baiHoc->id_bai_hoc,
            ],
            [
                'da_hoan_thanh'        => 1,
                'thoi_diem_hoan_thanh' => Carbon::now(),
            ]
        );

        // Đếm tổng số bài học của toàn bộ khóa học
        $tongSoBaiHoc = ChiTietBaiHoc::whereHas('chuongMuc', function ($q) use ($khoaHoc) {
            $q->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc);
        })->count();

        // Đếm số bài học đã hoàn thành của học viên trong khóa
        $soBaiDaXong = \App\Models\TienDoBaiHoc::where('id_ghi_danh', $ghiDanh->id_ghi_danh)
            ->where('da_hoan_thanh', 1)
            ->count();

        $phanTram = ($tongSoBaiHoc > 0) ? min(100, round(($soBaiDaXong / $tongSoBaiHoc) * 100, 1)) : 100;
        $ghiDanh->phan_tram_hoan_thanh = $phanTram;

        if ($phanTram >= 100) {
            $ghiDanh->trang_thai_khoa_hoc = 'hoan_thanh';
            if (!$ghiDanh->ngay_hoan_thanh) {
                $ghiDanh->ngay_hoan_thanh = Carbon::now();
            }
        }
        $ghiDanh->save();

        return $ghiDanh;
    }
}

