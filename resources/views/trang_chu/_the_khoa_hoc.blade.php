{{-- Thẻ khóa học dùng chung cho hàng theo danh mục và kết quả tìm kiếm. Tham số: $khoaHoc, $the (h3|h4). --}}
@php
    $capDo = [
        'co_ban'      => 'Cơ bản',
        'trung_binh'  => 'Trung bình',
        'chuyen_sau'  => 'Chuyên sâu',
        'moi_bat_dau' => 'Mới bắt đầu',
    ];
    $tieuDe = $khoaHoc->tieu_de_khoa_hoc;
    $coAnh = !empty($khoaHoc->hinh_anh) && file_exists(public_path($khoaHoc->hinh_anh));
    $phut = (int) $khoaHoc->tong_thoi_luong_phut;
    $thoiLuong = trim((intdiv($phut, 60) ? intdiv($phut, 60) . ' giờ ' : '') . ($phut % 60 ? ($phut % 60) . ' phút' : ''));
    $the = $the ?? 'h4';
@endphp
<article class="lp-course">
    <div class="lp-course-media">
        @if ($coAnh)
            <img src="{{ asset($khoaHoc->hinh_anh) }}" width="640" height="360" alt="Ảnh bìa khóa học {{ $tieuDe }}" loading="lazy">
        @else
            <div class="lp-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($tieuDe, 0, 1)) }}</div>
        @endif
    </div>
    <div class="lp-course-body">
        @isset($capDo[$khoaHoc->cap_do_khoa_hoc])
            <p class="lp-level">{{ $capDo[$khoaHoc->cap_do_khoa_hoc] }}</p>
        @endisset
        <{{ $the }} class="lp-course-title">{{ $tieuDe }}</{{ $the }}>
        @if ($khoaHoc->giangVien)
            <p class="lp-course-by">{{ $khoaHoc->giangVien->ho_va_ten }}</p>
        @endif
        <p class="lp-course-meta">{{ $khoaHoc->danh_sach_bai_hoc_count }} bài học{{ $thoiLuong !== '' ? ' · ' . $thoiLuong : '' }}</p>
        {{-- Chưa có trang chi tiết khóa học công khai: khách được dẫn tới đăng nhập, người đã đăng nhập tới bảng điều khiển --}}
        <p class="lp-course-more">
            <a class="lp-link" href="{{ auth()->check() ? route('dashboard') : route('login') }}" aria-label="Xem khóa học {{ $tieuDe }}">Xem khóa học <span class="lp-arrow" aria-hidden="true">→</span></a>
        </p>
    </div>
</article>
