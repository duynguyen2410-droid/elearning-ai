{{--
    Thanh điều hướng dọc cho các dashboard dùng tab (Admin, Giảng viên).
    Mỗi mục: ['id' => 'khoa-hoc', 'label' => '...', 'icon' => 'fa-solid fa-book-open', 'count' => 3 (tùy chọn), 'alert' => true (tùy chọn)]
    id khớp với #btn-tab-{id} và #pane-tab-{id} mà script switchToTab/updateTabUrl của từng trang đang dùng.
--}}
@props(['items', 'active', 'role' => '', 'label' => 'Bảng điều khiển', 'menuId' => 'dashMenuTab'])

@php
    $nguoiDung = Auth::user();
    $ten = $nguoiDung->ho_va_ten ?? '';
@endphp

<aside class="dash-side" aria-label="{{ $label }}">
    <div class="dash-side-user">
        <span class="dash-avatar dash-avatar--lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($ten !== '' ? $ten : '?', 0, 1)) }}</span>
        <div class="dash-side-who">
            <p class="dash-side-name" title="{{ $ten }}">{{ $ten }}</p>
            <p class="dash-side-role">{{ $role }}</p>
        </div>
    </div>

    <p class="dash-side-label" id="{{ $menuId }}-label">{{ $label }}</p>

    <div class="nav dash-nav" id="{{ $menuId }}" role="tablist" aria-orientation="vertical" aria-labelledby="{{ $menuId }}-label">
        @foreach ($items as $item)
            @php $dangChon = $active === $item['id']; @endphp
            <button class="dash-nav-link {{ $dangChon ? 'active' : '' }}"
                    id="btn-tab-{{ $item['id'] }}"
                    data-bs-toggle="pill"
                    data-bs-target="#pane-tab-{{ $item['id'] }}"
                    type="button"
                    role="tab"
                    aria-controls="pane-tab-{{ $item['id'] }}"
                    aria-selected="{{ $dangChon ? 'true' : 'false' }}"
                    onclick="updateTabUrl('{{ $item['id'] }}')">
                <i class="{{ $item['icon'] }} dash-nav-icon" aria-hidden="true"></i>
                <span class="dash-nav-text">{{ $item['label'] }}</span>
                @isset($item['count'])
                    <span class="dash-nav-count {{ !empty($item['alert']) ? 'is-alert' : '' }}">{{ $item['count'] }}</span>
                @endisset
            </button>
        @endforeach
    </div>

    <a class="dash-side-link" href="{{ url('/') }}">
        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
        <span>Ra trang chủ công khai</span>
    </a>
</aside>

@once
    <script>
        // Dưới lg thanh tab cuộn ngang: đưa mục đang chọn vào vùng nhìn thấy
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.dash-nav').forEach(function (nav) {
                var cur = nav.querySelector('.dash-nav-link.active');
                if (cur && nav.scrollWidth > nav.clientWidth) { nav.scrollLeft = Math.max(0, cur.offsetLeft - 12); }
            });
        });
    </script>
@endonce
