{{--
    Khung nội dung có tiêu đề. $flush: bỏ đệm để bảng chạy sát mép khung.
    $action + $tab: link "Xem tất cả →" chuyển tab (switchToTab).
--}}
@props(['title', 'icon' => null, 'action' => null, 'tab' => null, 'flush' => false])

<section {{ $attributes->class(['dash-panel']) }}>
    <div class="dash-panel-head">
        <h2 class="dash-panel-title">
            @if ($icon)<i class="{{ $icon }} dash-panel-icon" aria-hidden="true"></i>@endif
            {{ $title }}
        </h2>
        @if ($action && $tab)
            <button type="button" class="dash-link" onclick="switchToTab('{{ $tab }}')">{{ $action }} <span aria-hidden="true">→</span></button>
        @endif
    </div>
    <div class="{{ $flush ? '' : 'dash-panel-body' }}">
        {{ $slot }}
    </div>
</section>
