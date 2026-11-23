@extends('layouts.xac_thuc')

@section('title', 'Đăng ký | EduMind AI')
@section('description', 'Tạo tài khoản học viên EduMind AI.')

@section('side_title', 'Tạo tài khoản học viên.')
@section('side_lead', 'Đăng ký miễn phí, sau đó gửi yêu cầu ghi danh vào khóa học bạn quan tâm.')
@section('side_points')
    <li>Xem bài học sau khi giảng viên duyệt yêu cầu ghi danh.</li>
    <li>Luyện đề trắc nghiệm theo từng bài học.</li>
    <li>Hỏi trợ lý AI ngay trên bài học.</li>
@endsection

@section('content')
    @php
        $truongLoiDau = collect(['ho_ten', 'email', 'password'])->first(fn ($k) => $errors->has($k)) ?? 'ho_ten';
    @endphp
    <h1 class="xt-card-title d-lg-none">Đăng ký</h1>
    <h2 class="xt-card-title d-none d-lg-block">Đăng ký</h2>
    <p class="xt-card-sub">Điền thông tin để tạo tài khoản học viên.</p>

    <div class="xt-alerts" aria-live="polite">
        @include('partials.flash', ['showErrors' => false])
    </div>

    <form method="POST" action="{{ route('register.post') }}" novalidate data-submit-once>
        @csrf

        <div class="xt-field">
            <label class="form-label" for="ho_ten">Họ và tên</label>
            <input type="text" id="ho_ten" name="ho_ten" value="{{ old('ho_ten') }}" maxlength="150"
                   class="form-control @error('ho_ten') is-invalid @enderror"
                   autocomplete="name" required @if ($truongLoiDau === 'ho_ten') autofocus @endif
                   @error('ho_ten') aria-invalid="true" aria-describedby="ho_ten-loi" @enderror>
            @error('ho_ten')
                <div class="invalid-feedback" id="ho_ten-loi">{{ $message }}</div>
            @enderror
        </div>

        <div class="xt-field">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="email" inputmode="email" required @if ($truongLoiDau === 'email') autofocus @endif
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
                       autocomplete="new-password" required @if ($truongLoiDau === 'password') autofocus @endif
                       aria-describedby="{{ $errors->has('password') ? 'password-loi ' : '' }}password-goi-y"
                       @error('password') aria-invalid="true" @enderror>
                <button type="button" class="xt-pw-toggle" data-toggle-password="password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button>
            </div>
            @error('password')
                <div class="invalid-feedback" id="password-loi">{{ $message }}</div>
            @enderror
            <div class="xt-hint" id="password-goi-y">Tối thiểu 6 ký tự.</div>
        </div>

        <div class="xt-field">
            <label class="form-label" for="password_confirmation">Nhập lại mật khẩu</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="form-control" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary xt-submit">Tạo tài khoản</button>
    </form>

    <p class="xt-switch">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
@endsection
