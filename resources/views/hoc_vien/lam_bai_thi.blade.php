@extends('layouts.khung')

@section('title', 'Làm Bài Thi Trắc Nghiệm - EduMind AI')
@section('container_class', 'container container-hv')

@push('styles')
<link href="{{ asset('css/hoc-vien-lam-bai.css') }}?v={{ filemtime(public_path('css/hoc-vien-lam-bai.css')) }}" rel="stylesheet">
@endpush

@section('content')

@php
    $laGiangVien = Auth::check() && (int) Auth::user()->id_phan_quyen === 2;
    $tongCau = $deThi->danhSachCauHoi->count();
    $giayConLai = (int) ($thoiGianConLai ?? (($deThi->thoi_luong_lam_bai_phut ?? 15) * 60));
    $nhanMucDo = ['de' => 'Dễ', 'trung_binh' => 'Trung bình', 'kho' => 'Khó'];
@endphp

<div class="exam-page container container-hv">

    <header class="exam-head">
        <p class="exam-head-lesson">Thuộc bài: {{ $deThi->baiHoc->tieu_de_bai_hoc ?? 'Tổng quát' }}</p>
        <h1>{{ $deThi->tieu_de_de_thi }}</h1>
        <p class="exam-head-meta">{{ $tongCau }} câu hỏi · {{ $deThi->thoi_luong_lam_bai_phut ?? 15 }} phút</p>
        @if ($laGiangVien)
            <a href="{{ route('giang_vien.tong_quan', ['tab' => 'de-thi']) }}" class="btn btn-sm btn-outline-secondary exam-head-exit">
                <span aria-hidden="true">←</span>&nbsp;Thoát thi thử
            </a>
        @endif
    </header>

    <form id="examForm" action="{{ route('dethi.nopbai', $deThi->id_de_thi) }}" method="POST" novalidate>
        @csrf
        <input type="hidden" name="id_luot_lam_bai" value="{{ $luotLamBai->id_luot_lam_bai ?? '' }}">

        <div class="exam-grid">

            {{-- ═══ Cột trái: các câu hỏi ═══ --}}
            <div class="exam-questions">
                @foreach ($deThi->danhSachCauHoi as $index => $cauHoi)
                    <fieldset class="q-card" id="question-{{ $index }}" data-index="{{ $index }}" tabindex="-1">
                        <legend class="q-legend">
                            <span class="q-no">
                                Câu {{ $index + 1 }}
                                @if (isset($nhanMucDo[$cauHoi->muc_do_kho ?? '']))
                                    <span class="q-diff">· {{ $nhanMucDo[$cauHoi->muc_do_kho] }}</span>
                                @endif
                            </span>
                            {{ $cauHoi->noi_dung_cau_hoi }}
                        </legend>

                        <div class="q-options">
                            @foreach ($cauHoi->danhSachPhuongAn as $phuongAn)
                                <label class="opt">
                                    <input class="opt-input" type="radio" name="cau_hoi[{{ $cauHoi->id_cau_hoi }}]" value="{{ $phuongAn->id_phuong_an }}">
                                    <span class="opt-key" aria-hidden="true">{{ $phuongAn->ky_tu_phuong_an }}</span>
                                    <span class="opt-text"><span class="exam-sr">Phương án {{ $phuongAn->ky_tu_phuong_an }}: </span>{{ $phuongAn->noi_dung_phuong_an }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="q-foot">
                            <button type="button" class="q-flag" data-flag="{{ $index }}" aria-pressed="false">
                                <i class="bi bi-flag" aria-hidden="true"></i> Đánh dấu xem lại
                            </button>
                            <span class="q-state" data-state="{{ $index }}">Chưa trả lời</span>
                        </div>
                    </fieldset>
                @endforeach
            </div>

            {{-- ═══ Cột phải: đồng hồ, bảng câu, nộp bài ═══ --}}
            <aside class="exam-aside" id="examAside" aria-label="Điều khiển bài thi">
                <div class="exam-box exam-box--palette" id="examPalette">
                    <h2 class="exam-palette-title">Bảng câu hỏi</h2>
                    <ol class="exam-palette" id="paletteGrid">
                        @foreach ($deThi->danhSachCauHoi as $index => $cauHoi)
                            <li>
                                <button type="button" class="pal" data-target="question-{{ $index }}" data-index="{{ $index }}" aria-label="Đến câu {{ $index + 1 }}">{{ $index + 1 }}</button>
                            </li>
                        @endforeach
                    </ol>
                    <ul class="exam-legend" aria-hidden="true">
                        <li><i class="k-answered"></i>Đã trả lời</li>
                        <li><i></i>Chưa trả lời</li>
                        <li><i class="k-current"></i>Đang xem</li>
                        <li><i class="k-flag"></i>Xem lại</li>
                    </ul>
                </div>

                <div class="exam-bar">
                    <div class="exam-box exam-box--timer">
                        <p class="exam-timer-label" id="timerLabel">Thời gian còn lại</p>
                        <p class="exam-timer-value" id="timerDisplay" role="timer" aria-labelledby="timerLabel">{{ sprintf('%02d:%02d', intdiv($giayConLai, 60), $giayConLai % 60) }}</p>
                        <p class="exam-progress">Đã làm <strong id="answeredCount">0</strong>/{{ $tongCau }} câu</p>
                    </div>

                    <button type="button" class="btn btn-outline-secondary exam-bar-toggle" id="btnPaletteToggle" aria-expanded="false" aria-controls="examPalette">
                        <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Bảng câu
                    </button>

                    <div class="exam-box exam-box--submit">
                        <button type="button" class="btn btn-primary exam-submit" id="btnSubmitExam">Nộp bài</button>
                        <p class="exam-submit-hint">Bạn không thể sửa đáp án sau khi nộp.</p>
                    </div>
                </div>

                {{-- Thông báo cho trình đọc màn hình: chỉ ở mốc 5 phút và 1 phút --}}
                <p class="exam-sr" id="timerAnnounce" aria-live="polite" aria-atomic="true"></p>
            </aside>
        </div>
    </form>

    {{-- Hộp thoại xác nhận nộp bài --}}
    <div class="modal fade" id="modalNopBai" tabindex="-1" aria-labelledby="modalNopBaiTieuDe" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalNopBaiTieuDe">Xác nhận nộp bài</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Bạn đã trả lời <strong id="confirmAnswered">0</strong>/{{ $tongCau }} câu.</p>
                    <ul class="exam-confirm-list" id="confirmList" hidden>
                        <li id="confirmUnanswered" hidden>Còn <strong id="confirmUnansweredN">0</strong> câu chưa trả lời.</li>
                        <li id="confirmFlagged" hidden>Còn <strong id="confirmFlaggedN">0</strong> câu đánh dấu xem lại.</li>
                    </ul>
                    <p class="text-muted small mt-3 mb-0">Sau khi nộp, bạn không thể sửa đáp án.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Quay lại làm bài</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmYes">Nộp bài</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var form = document.getElementById('examForm');
    if (!form) { return; }

    var tongCau = {{ (int) $tongCau }};
    var remaining = {{ $giayConLai }};

    var timerEl = document.getElementById('timerDisplay');
    var announceEl = document.getElementById('timerAnnounce');
    var countEl = document.getElementById('answeredCount');
    var aside = document.getElementById('examAside');
    var toggleBtn = document.getElementById('btnPaletteToggle');
    var palBtns = Array.prototype.slice.call(document.querySelectorAll('.pal'));
    var cards = Array.prototype.slice.call(document.querySelectorAll('.q-card'));
    var submitting = false;
    var answered = {};
    var flagged = {};
    var announced = {};
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function countOf(o) { return Object.keys(o).length; }

    // ── Đồng hồ: chỉ hiển thị; máy chủ mới quyết định hết giờ ──
    function renderTimer() {
        timerEl.textContent = pad(Math.floor(remaining / 60)) + ':' + pad(remaining % 60);
        timerEl.classList.toggle('is-danger', remaining <= 60);
        timerEl.classList.toggle('is-warning', remaining > 60 && remaining <= 300);
        if (remaining <= 60 && !announced[60]) {
            announced[60] = announced[300] = true;
            announceEl.textContent = 'Còn 1 phút.';
        } else if (remaining <= 300 && !announced[300]) {
            announced[300] = true;
            announceEl.textContent = 'Còn 5 phút.';
        }
    }
    renderTimer();

    var tick = setInterval(function () {
        remaining--;
        if (remaining <= 0) {
            remaining = 0;
            clearInterval(tick);
            renderTimer();
            guiBai();
            return;
        }
        renderTimer();
    }, 1000);

    // ── Gửi bài (một lần duy nhất) ──
    function guiBai() {
        if (submitting) { return; }
        submitting = true;
        clearInterval(tick);
        document.querySelectorAll('#btnSubmitExam, #btnConfirmYes').forEach(function (b) { b.disabled = true; });
        form.submit();
    }

    // ── Chọn đáp án ──
    form.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.classList || !input.classList.contains('opt-input')) { return; }
        var card = input.closest('.q-card');
        var idx = card.getAttribute('data-index');
        card.querySelectorAll('.opt').forEach(function (o) { o.classList.remove('is-selected'); });
        input.closest('.opt').classList.add('is-selected');
        answered[idx] = true;
        capNhatTrangThai(idx);
    });

    function capNhatTrangThai(idx) {
        var pal = palBtns[idx];
        if (pal) {
            pal.classList.toggle('is-answered', !!answered[idx]);
            pal.classList.toggle('is-flagged', !!flagged[idx]);
            pal.setAttribute('aria-label', 'Đến câu ' + (+idx + 1) + (answered[idx] ? ', đã trả lời' : ', chưa trả lời') + (flagged[idx] ? ', đánh dấu xem lại' : ''));
        }
        var st = document.querySelector('[data-state="' + idx + '"]');
        if (st) { st.textContent = answered[idx] ? 'Đã trả lời' : 'Chưa trả lời'; }
        countEl.textContent = countOf(answered);
    }

    // ── Đánh dấu xem lại (chỉ lưu phía giao diện) ──
    document.querySelectorAll('.q-flag').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var idx = btn.getAttribute('data-flag');
            if (flagged[idx]) { delete flagged[idx]; } else { flagged[idx] = true; }
            var on = !!flagged[idx];
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.querySelector('i').className = on ? 'bi bi-flag-fill' : 'bi bi-flag';
            capNhatTrangThai(idx);
        });
    });

    // ── Bảng câu: bấm để cuộn tới câu ──
    palBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.getAttribute('data-target'));
            if (!target) { return; }
            target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
            target.focus({ preventScroll: true });
            danhDauHienTai(btn.getAttribute('data-index'));
            if (aside.classList.contains('is-open')) { dongBang(); }
        });
    });

    function danhDauHienTai(idx) {
        palBtns.forEach(function (b) { b.classList.toggle('is-current', b.getAttribute('data-index') === String(idx)); });
    }
    danhDauHienTai(0);

    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) { danhDauHienTai(en.target.getAttribute('data-index')); } });
        }, { threshold: 0.4, rootMargin: '-80px 0px -40% 0px' });
        cards.forEach(function (c) { obs.observe(c); });
    }
    cards.forEach(function (c) {
        c.addEventListener('focusin', function () { danhDauHienTai(c.getAttribute('data-index')); });
    });

    // ── Bảng câu trên mobile ──
    function dongBang() { aside.classList.remove('is-open'); toggleBtn.setAttribute('aria-expanded', 'false'); }
    toggleBtn.addEventListener('click', function () {
        var open = aside.classList.toggle('is-open');
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && aside.classList.contains('is-open')) { dongBang(); toggleBtn.focus(); }
    });

    // ── Hộp thoại xác nhận ──
    var modalEl = document.getElementById('modalNopBai');
    document.getElementById('btnSubmitExam').addEventListener('click', function () {
        var chuaTraLoi = tongCau - countOf(answered);
        var xemLai = countOf(flagged);
        document.getElementById('confirmAnswered').textContent = countOf(answered);
        document.getElementById('confirmUnansweredN').textContent = chuaTraLoi;
        document.getElementById('confirmFlaggedN').textContent = xemLai;
        document.getElementById('confirmUnanswered').hidden = chuaTraLoi === 0;
        document.getElementById('confirmFlagged').hidden = xemLai === 0;
        document.getElementById('confirmList').hidden = chuaTraLoi === 0 && xemLai === 0;
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
    document.getElementById('btnConfirmYes').addEventListener('click', guiBai);

    // ── Cảnh báo khi rời trang với đáp án chưa nộp ──
    window.addEventListener('beforeunload', function (e) {
        if (submitting || countOf(answered) === 0) { return; }
        e.preventDefault();
        e.returnValue = '';
    });
})();
</script>
@endpush

@endsection
