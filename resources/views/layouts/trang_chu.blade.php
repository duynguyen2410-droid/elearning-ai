<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EduMind AI')</title>
    <meta name="description" content="@yield('description', 'Khóa học do giảng viên biên soạn, có trợ lý AI giải đáp và đề luyện tập tự sinh theo từng bài học.')">
    {{-- Đặt cờ js sớm để trạng thái ẩn ban đầu của hiệu ứng chỉ áp dụng khi JS chạy được --}}
    <script>document.documentElement.classList.add('js')</script>
    <link rel="preload" href="{{ asset('fonts/be-vietnam-pro-400-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/source-serif-4-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    {{-- Bootstrap chỉ dùng cho dropdown, offcanvas và lớp tiện ích; giao diện nằm trong trang-chu.css --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/edumind-ui.css') }}?v={{ filemtime(public_path('css/edumind-ui.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/trang-chu.css') }}?v={{ filemtime(public_path('css/trang-chu.css')) }}" rel="stylesheet">
    <script src="{{ asset('js/trang-chu.js') }}?v={{ filemtime(public_path('js/trang-chu.js')) }}" defer></script>
</head>
<body class="lp-body landing">
    <a class="lp-skip" href="#noi-dung">Bỏ qua đến nội dung</a>

    @include('trang_chu._header')

    <main id="noi-dung">
        @yield('content')
    </main>

    @include('trang_chu._footer')

    <button class="lp-top" type="button" data-top aria-label="Lên đầu trang">
        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 13V3M3.5 7.5L8 3l4.5 4.5"/></svg>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
