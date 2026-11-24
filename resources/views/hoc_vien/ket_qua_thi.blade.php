@extends('layouts.khung')

@section('title', 'Kết Quả Bài Kiểm Tra - EduMind AI')
@section('container_class', 'container container-hv')

@push('styles')
<link href="{{ asset('css/hoc-vien-ket-qua.css') }}?v={{ filemtime(public_path('css/hoc-vien-ket-qua.css')) }}" rel="stylesheet">
@endpush

@section('content')
@php
    $laGiangVien = Auth::check() && (int) Auth::user()->id_phan_quyen === 2;
    $diemQuaMon = (float) (($deThi->diem_so_qua_mon ?? 0) ?: 5.0);
    $daDat = $diemSo >= $diemQuaMon;
    $xuatSac = $daDat && $diemSo >= 8.5;
    $nhanKetQua = $xuatSac ? 'Xuất sắc' : ($daDat ? 'Đạt' : 'Chưa đạt');
    $lopKetQua = $daDat ? 'is-pass' : 'is-fail';
    $iconKetQua = $daDat ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
    $diemChu = rtrim(rtrim(number_format((float) $diemSo, 1, '.', ''), '0'), '.');
    $diemChu = $diemChu === '' ? '0' : $diemChu;

    // Thời gian làm bài: từ lúc bắt đầu đến lúc nộp
    $thoiGianLam = null;
    $batDau = $luotLamBai->thoi_diem_bat_dau_carbon ?? null;
    $nop = $luotLamBai->thoi_diem_nop_bai ?? null;
    if ($batDau && !empty($nop) && $nop !== '0000-00-00 00:00:00') {
        $giay = max(0, \Carbon\Carbon::parse($nop)->diffInSeconds($batDau));
        $thoiGianLam = ($giay >= 60 ? intdiv($giay, 60) . ' phút ' : '') . ($giay % 60) . ' giây';
    }

    // Còn lượt làm lại? (chỉ áp dụng giới hạn cho học viên, giống ThiTracNghiemController)
    $gioiHan = (int) ($deThi->so_lan_lam_lai_toi_da ?? 0);
    $lanThi = (int) ($luotLamBai->lan_thi_thu ?? 1);
    $conLuotThi = $laGiangVien || $gioiHan <= 0 || $lanThi < $gioiHan;

    $choXemLoiGiai = (int) ($deThi->cho_phep_xem_loi_giai ?? 1) === 1;
    $baiHoc = $deThi->baiHoc ?? null;
@endphp

<div class="result-page container container-hv">

    <nav class="lesson-crumbs" aria-label="Đường dẫn">
        <ol>
            @if ($laGiangVien)
                <li><a href="{{ route('giang_vien.tong_quan', ['tab' => 'de-thi']) }}">Bàn làm việc Giảng viên</a></li>
            @else
                <li><a href="{{ route('hoc_vien.tong_quan') }}">Khóa học của tôi</a></li>
            @endif
            @if ($baiHoc)
                <li><a href="{{ route('student.lesson.show', $deThi->id_bai_hoc) }}">{{ $baiHoc->tieu_de_bai_hoc }}</a></li>
            @endif
            <li><span aria-current="page">Kết quả kiểm tra</span></li>
        </ol>
    </nav>

    {{-- Đầu trang: điểm, nhãn kết quả, 3 chỉ số --}}
    <section class="result-hero" aria-labelledby="tieuDeKetQua">
        <p class="result-hero-lesson">{{ $deThi->tieu_de_de_thi ?? 'Bài kiểm tra' }}</p>
        <h1 class="visually-hidden" id="tieuDeKetQua">Kết quả: {{ $diemChu }}/10 điểm, {{ $nhanKetQua }}</h1>

        <div class="result-score-row">
            <p class="result-score" aria-hidden="true">{{ $diemChu }}<span>/10</span></p>
            <span class="result-tag {{ $lopKetQua }}"><i class="bi {{ $iconKetQua }}" aria-hidden="true"></i> {{ $nhanKetQua }}</span>
        </div>

        <dl class="result-stats">
            <div>
                <dt>Số câu đúng</dt>
                <dd>{{ $soCauDung }}/{{ $tongSoCau }}</dd>
            </div>
            <div>
                <dt>Thời gian làm bài</dt>
                <dd>{{ $thoiGianLam ?? 'Không có dữ liệu' }}</dd>
            </div>
            <div>
                <dt>Lần thi</dt>
                <dd>Lần {{ $lanThi }}@if ($gioiHan > 0 && !$laGiangVien)<span class="result-stats-sub"> / {{ $gioiHan }}</span>@endif</dd>
            </div>
        </dl>

        <div class="result-actions">
            @if ($conLuotThi && isset($deThi))
                <a href="{{ route('quiz.take', $deThi->id_de_thi) }}" class="btn btn-primary"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Làm lại</a>
            @elseif (!$conLuotThi)
                <span class="result-note">Bạn đã dùng hết {{ $gioiHan }} lượt làm bài của đề này.</span>
            @endif

            @if ($laGiangVien)
                <a href="{{ route('giang_vien.tong_quan', ['tab' => 'de-thi']) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về bàn làm việc</a>
            @elseif (isset($deThi) && $deThi->id_bai_hoc)
                <a href="{{ route('student.lesson.show', $deThi->id_bai_hoc) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về bài học</a>
            @else
                <a href="{{ route('hoc_vien.tong_quan') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Về khóa học của tôi</a>
            @endif
        </div>
    </section>

    {{-- Xem lại từng câu --}}
    <section class="result-review" aria-labelledby="tieuDeXemLai">
        <div class="result-review-head">
            <h2 id="tieuDeXemLai">Xem lại từng câu</h2>
            @if ($choXemLoiGiai)
                <span class="result-review-count">{{ count($chiTietKetQua) }} câu</span>
            @endif
        </div>

        @if (!$choXemLoiGiai)
            <div class="result-locked" role="note">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <div>
                    <strong>Đề thi này không công khai lời giải.</strong>
                    <p class="mb-0">Bạn chỉ xem được điểm và số câu đúng. Hãy hỏi giảng viên nếu muốn biết thêm về các câu làm sai.</p>
                </div>
            </div>
        @else
            @forelse ($chiTietKetQua as $index => $item)
                @php
                    $dung = (bool) ($item['ket_qua'] ?? false);
                    $cauHoi = trim(str_replace('[AI Tạo]', '', $item['cau_hoi'] ?? ''));
                    $laCauAi = \Illuminate\Support\Str::startsWith($item['cau_hoi'] ?? '', '[AI Tạo]');

                    $chon = $item['phuong_an_chon'] ?? null;
                    $chonKy = $chon->ky_tu_phuong_an ?? $chon->ky_tu ?? '';
                    $chonNd = $chon->noi_dung_phuong_an ?? $chon->noi_dung ?? '';

                    $dungPa = $item['phuong_an_dung'] ?? null;
                    $dungKy = $dungPa->ky_tu_phuong_an ?? $dungPa->ky_tu ?? '';
                    $dungNd = $dungPa->noi_dung_phuong_an ?? $dungPa->noi_dung ?? '';
                @endphp
                <article class="rq {{ $dung ? 'is-correct' : 'is-wrong' }}" aria-label="Câu {{ $index + 1 }}">
                    <header class="rq-head">
                        <h3 class="rq-no">Câu {{ $index + 1 }}@if ($laCauAi) <span class="rq-ai">· do AI sinh</span>@endif</h3>
                        <span class="rq-verdict {{ $dung ? 'is-pass' : 'is-fail' }}">
                            <i class="bi {{ $dung ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-hidden="true"></i>
                            {{ $dung ? 'Đúng' : 'Chưa đúng' }}
                        </span>
                    </header>

                    <p class="rq-text">{{ $cauHoi }}</p>

                    <ul class="rq-choices">
                        <li class="rq-choice {{ $dung ? 'is-right' : 'is-chosen-wrong' }}">
                            <span class="rq-key">{{ $chonKy ?: '–' }}</span>
                            <div class="rq-choice-body">
                                <span class="rq-label">
                                    <i class="bi {{ $dung ? 'bi-check-lg' : 'bi-x-lg' }}" aria-hidden="true"></i>
                                    Bạn chọn
                                </span>
                                <span>{{ $chonNd !== '' ? $chonNd : 'Bạn chưa chọn phương án nào' }}</span>
                            </div>
                        </li>
                        @if (!$dung && $dungNd !== '')
                            <li class="rq-choice is-right">
                                <span class="rq-key">{{ $dungKy ?: '–' }}</span>
                                <div class="rq-choice-body">
                                    <span class="rq-label"><i class="bi bi-check-lg" aria-hidden="true"></i> Đáp án đúng</span>
                                    <span>{{ $dungNd }}</span>
                                </div>
                            </li>
                        @endif
                    </ul>

                    @if (!empty($item['giai_thich']))
                        <div class="rq-explain">
                            <strong>Giải thích</strong>
                            <p class="mb-0">{{ $item['giai_thich'] }}</p>
                        </div>
                    @endif
                </article>
            @empty
                <div class="result-locked" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div>
                        <strong>Chưa có dữ liệu câu trả lời chi tiết.</strong>
                        <p class="mb-0">Hãy làm lại bài kiểm tra để xem phần này.</p>
                    </div>
                </div>
            @endforelse
        @endif
    </section>
</div>
@endsection
