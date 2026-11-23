<?php

namespace App\Http\Controllers;

use App\Models\CauHoiKiemTra;
use App\Models\DanhMucKhoaHoc;
use App\Models\KhoaHoc;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class TrangChuController extends Controller
{
    public const KHOA_CACHE = 'trang_chu.du_lieu';
    private const GIAY_CACHE = 600;
    private const DO_DAI_TU_KHOA = 80;

    // Chỉ lấy các cột hiển thị; không đọc email hay số điện thoại của giảng viên
    private const COT_KHOA_HOC = [
        'id_khoa_hoc', 'id_danh_muc', 'id_giang_vien_phu_trach', 'tieu_de_khoa_hoc',
        'mo_ta_ngan_gon', 'hinh_anh', 'duong_dan_anh_bia', 'cap_do_khoa_hoc', 'tong_thoi_luong_phut',
    ];

    public function index(Request $request)
    {
        $tuKhoa = $this->layTuKhoa($request);
        $duLieu = Cache::remember(self::KHOA_CACHE, self::GIAY_CACHE, fn () => $this->taiDuLieuTrangChu());

        // Kết quả tìm kiếm phụ thuộc từ khóa nên không cache
        $ketQuaTimKiem = $tuKhoa !== '' ? $this->timKhoaHoc($tuKhoa) : null;

        return view('trang_chu', $duLieu + [
            'tuKhoa'        => $tuKhoa,
            'ketQuaTimKiem' => $ketQuaTimKiem,
        ]);
    }

    private function layTuKhoa(Request $request): string
    {
        $q = $request->query('q');
        if (!is_string($q)) {
            return '';
        }
        return trim(mb_substr(trim($q), 0, self::DO_DAI_TU_KHOA));
    }

    private function taiDuLieuTrangChu(): array
    {
        $khoaHoc = $this->truyVanKhoaHoc()->orderByDesc('id_khoa_hoc')->get();
        $theoDanhMuc = $khoaHoc->groupBy('id_danh_muc');

        // Danh mục chỉ hiện khi có ít nhất một khóa đã xuất bản
        $danhMuc = DanhMucKhoaHoc::orderBy('thu_tu_hien_thi')->orderBy('id_danh_muc')->get()
            ->filter(fn ($dm) => $theoDanhMuc->has($dm->id_danh_muc))
            ->each(function ($dm) use ($theoDanhMuc) {
                $dm->setRelation('khoaHocXuatBan', $theoDanhMuc->get($dm->id_danh_muc));
            })
            ->values();

        $soKhoaTheoGiangVien = $khoaHoc->countBy('id_giang_vien_phu_trach');
        $giangVien = User::query()
            ->select(['id_nguoi_dung', 'ho_va_ten', 'duong_dan_anh_dai_dien', 'gioi_thieu_ban_than'])
            ->where('id_phan_quyen', 2)
            ->whereIn('id_nguoi_dung', $soKhoaTheoGiangVien->keys())
            ->orderBy('ho_va_ten')
            ->get()
            ->each(function ($gv) use ($soKhoaTheoGiangVien) {
                $gv->so_khoa_hoc = $soKhoaTheoGiangVien->get($gv->id_nguoi_dung, 0);
            });

        // Câu hỏi chỉ tính đề chính thức: đề ôn tập AI của học viên chưa ai kiểm duyệt
        $soCauHoi = CauHoiKiemTra::whereIn('trang_thai_kiem_duyet', ['da_duyet', '1'])
            ->whereHas('deThi', fn ($q) => $q->chinhThuc())
            ->count();

        return [
            'danhMuc'   => $danhMuc,
            'khoaHocMoi' => $khoaHoc->take(3)->values(),
            'giangVien' => $giangVien,
            'thongKe'   => [
                'khoa_hoc'   => $khoaHoc->count(),
                'bai_hoc'    => (int) $khoaHoc->sum('danh_sach_bai_hoc_count'),
                'giang_vien' => $giangVien->count(),
                'cau_hoi'    => $soCauHoi,
            ],
        ];
    }

    private function timKhoaHoc(string $tuKhoa): Collection
    {
        // Thoát ký tự đại diện để "%" hay "_" người dùng gõ vào chỉ khớp đúng ký tự đó
        $mau = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $tuKhoa) . '%';
        $like = "LIKE ? ESCAPE '!'";

        return $this->truyVanKhoaHoc()
            ->where(function ($q) use ($mau, $like) {
                $q->whereRaw("tieu_de_khoa_hoc {$like}", [$mau])
                    ->orWhereRaw("mo_ta_ngan_gon {$like}", [$mau])
                    ->orWhereHas('danhMuc', fn ($d) => $d->whereRaw("ten_danh_muc {$like}", [$mau]));
            })
            ->orderByDesc('id_khoa_hoc')
            ->get();
    }

    private function truyVanKhoaHoc()
    {
        return KhoaHoc::query()
            ->select(self::COT_KHOA_HOC)
            ->where('trang_thai_xuat_ban', 'xuat_ban')
            ->with([
                'giangVien:id_nguoi_dung,ho_va_ten',
                'danhMuc:id_danh_muc,ten_danh_muc,duong_dan_than_thien_slug',
            ])
            ->withCount('danhSachBaiHoc');
    }
}
