{{--
    Thẻ thống kê: nhãn, số, dòng phụ và một hành động chuyển tab.
    Bấm vào thẻ hoặc nút hành động đều gọi switchToTab (hàm có sẵn trong @push('scripts') của từng trang).
--}}
@props(['label', 'value', 'hint' => null, 'action' => null, 'tab' => null])

<article class="dash-stat" @if ($tab) onclick="switchToTab('{{ $tab }}')" @endif>
    <p class="dash-stat-label">{{ $label }}</p>
    <p class="dash-stat-value">{{ $value }}</p>
    @if ($hint)
        <p class="dash-stat-hint">{{ $hint }}</p>
    @endif
    @if ($action && $tab)
        <button type="button" class="dash-link dash-stat-action">{{ $action }} <span aria-hidden="true">→</span></button>
    @endif
</article>
