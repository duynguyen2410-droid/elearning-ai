@extends('layouts.xac_thuc')

@section('title', 'Đăng nhập | EduMind AI')
@section('description', 'Đăng nhập vào EduMind AI để tiếp tục học và làm bài luyện tập.')

@section('side_title', 'Chào mừng trở lại.')
@section('side_lead', 'Đăng nhập để tiếp tục các khóa học đã được giảng viên duyệt cho bạn.')
@section('side_points')
    <li>Xem bài học sau khi giảng viên duyệt yêu cầu ghi danh.</li>
    <li>Luyện đề trắc nghiệm theo từng bài học.</li>
    <li>Hỏi trợ lý AI ngay trên bài học.</li>
@endsection

@section('content')
    <h1 class="xt-card-title d-lg-none">Đăng nhập</h1>
    <h2 class="xt-card-title d-none d-lg-block">Đăng nhập</h2>
    <p class="xt-card-sub">Nhập email và mật khẩu của bạn.</p>

    <div class="xt-alerts" aria-live="polite">
        @include('partials.flash', ['showErrors' => false])
    </div>

    <form method="POST" action="{{ route('login') }}" novalidate data-submit-once>
        @csrf

        <div class="xt-field">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="email" inputmode="email" required
                   @if (! $errors->has('password') || $errors->has('email')) autofocus @endif
                   @error('email') aria-invalid="true" aria-describedby="email-loi" @enderror>
            @error('email')
                <div class="invalid-feedback" id="email-loi">{{ $message }}</div>
            @enderror
        </div>

        <div class="xt-field">
            <label class="form-label" for="password">Mật khẩu</label>
            <div class="xt-pw">
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="current-password" required
                       @if ($errors->has('password') && ! $errors->has('email')) autofocus @endif
                       @error('password') aria-invalid="true" aria-describedby="password-loi" @enderror>
                <button type="button" class="xt-pw-toggle" data-toggle-password="password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button>
            </div>
            @error('password')
                <div class="invalid-feedback" id="password-loi">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
        </div>

        <button type="submit" class="btn btn-primary xt-submit">Đăng nhập</button>
    </form>

    <p class="xt-switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
@endsection
