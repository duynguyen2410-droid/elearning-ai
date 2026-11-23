@extends('layouts.xac_thuc')

@section('title', 'Thao tác quá nhanh | EduMind AI')

@section('side_title', 'Vui lòng thử lại sau.')
@section('side_lead', 'Hệ thống giới hạn số lần thao tác trong một khoảng thời gian ngắn để bảo vệ tài khoản của bạn.')
@section('side_points')
    <li>Đợi khoảng một phút rồi thử lại.</li>
    <li>Kiểm tra kỹ email và mật khẩu trước khi gửi.</li>
@endsection

@section('content')
    <h1 class="xt-card-title d-lg-none">Thao tác quá nhanh</h1>
    <h2 class="xt-card-title d-none d-lg-block">Thao tác quá nhanh</h2>
    <p class="xt-card-sub">Bạn đã thử quá nhiều lần trong thời gian ngắn. Vui lòng đợi khoảng một phút rồi thử lại.</p>
    <div class="alert alert-warning" role="alert">Yêu cầu của bạn tạm thời bị giới hạn (lỗi 429).</div>
    <a class="btn btn-primary xt-submit d-inline-flex align-items-center justify-content-center" href="{{ route('login') }}">Quay lại đăng nhập</a>
@endsection
