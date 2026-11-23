@extends('layouts.trang_chu')

@section('title', 'EduMind AI – Khóa học có trợ lý AI và đề luyện tập theo từng bài')

@section('content')
    @include('trang_chu._hero')
    @include('trang_chu._danh_muc')
    @include('trang_chu._khoa_hoc')
    @include('trang_chu._so_lieu')
    @include('trang_chu._ghi_danh')
    @include('trang_chu._giang_vien')
    @include('trang_chu._hoi_dap')
    @include('trang_chu._cta')
@endsection
