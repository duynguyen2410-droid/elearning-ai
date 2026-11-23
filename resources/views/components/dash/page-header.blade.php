{{-- Tiêu đề trang không khung: tiêu đề + một dòng mô tả; slot là các nút hành động bên phải. --}}
@props(['title', 'text' => null, 'tag' => 'h1'])

<header {{ $attributes->class(['dash-head']) }}>
    <div class="dash-head-main">
        <{{ $tag }} class="dash-title {{ $tag === 'h1' ? 'dash-title--page' : '' }}">{{ $title }}</{{ $tag }}>
        @if ($text)
            <p class="dash-head-text">{{ $text }}</p>
        @endif
    </div>
    @if (!$slot->isEmpty())
        <div class="dash-head-actions">{{ $slot }}</div>
    @endif
</header>
