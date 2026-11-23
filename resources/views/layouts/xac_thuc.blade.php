<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EduMind AI')</title>
    <meta name="description" content="@yield('description', 'Đăng nhập hoặc đăng ký tài khoản học viên EduMind AI.')">
    <link rel="preload" href="{{ asset('fonts/be-vietnam-pro-400-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/source-serif-4-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/edumind-ui.css') }}?v={{ filemtime(public_path('css/edumind-ui.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/xac-thuc.css') }}?v={{ filemtime(public_path('css/xac-thuc.css')) }}" rel="stylesheet">
    <script src="{{ asset('js/xac-thuc.js') }}?v={{ filemtime(public_path('js/xac-thuc.js')) }}" defer></script>
</head>
<body class="xt-body">
    <a class="em-skip" href="#noi-dung">Bỏ qua đến nội dung</a>

    <header class="xt-top">
        <div class="xt-top-inner">
            <a class="em-logo" href="{{ url('/') }}" aria-label="EduMind AI, về trang chủ">EduMind <span class="em-logo-tag">AI</span></a>
            <a class="xt-back" href="{{ url('/') }}">&larr; Về trang chủ</a>
        </div>
    </header>

    <div class="xt-grid">
        <aside class="xt-side" aria-label="Giới thiệu">
            <div class="xt-side-inner">
                <h1 class="xt-side-title">@yield('side_title')</h1>
                <p class="xt-side-lead">@yield('side_lead')</p>
                <ul class="xt-points">
                    @yield('side_points')
                </ul>
            </div>
        </aside>

        <main class="xt-main" id="noi-dung">
            <div class="xt-card">
                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
