@extends('layouts.xac_thuc')

@section('title', 'Không có quyền truy cập | EduMind AI')

@section('side_title', 'Bạn không có quyền vào trang này.')
@section('side_lead', 'Mỗi vai trò chỉ truy cập được khu vực dành cho mình.')
@section('side_points')
    <li>Quản trị viên: quản lý tài khoản, khóa học, đề thi.</li>
    <li>Giảng viên và học viên: dùng bàn làm việc riêng của mình.</li>
@endsection

@section('content')
    <h1 class="xt-card-title d-lg-none">Không có quyền truy cập</h1>
    <h2 class="xt-card-title d-none d-lg-block">Không có quyền truy cập</h2>
    <p class="xt-card-sub">Tài khoản của bạn không được phép mở trang này.</p>
    <div class="alert alert-danger" role="alert">{{ $exception->getMessage() ?: 'Truy cập bị từ chối (lỗi 403).' }}</div>
    <a class="btn btn-primary xt-submit d-inline-flex align-items-center justify-content-center" href="{{ url('/tong-quan') }}">Về trang của tôi</a>
@endsection
