{{--
    Thông báo flash dùng chung. Các key session đang dùng trong controller: success, error, info, warning.
    Tham số tùy chọn: $showErrors (mặc định true) — hiện tóm tắt $errors; trang xác thực tắt vì đã có lỗi theo từng trường.
--}}
@php($showErrors = $showErrors ?? true)
@foreach (['success' => 'alert-success', 'error' => 'alert-danger', 'warning' => 'alert-warning', 'info' => 'alert-info'] as $key => $cls)
    @if (session($key))
        <div class="alert {{ $cls }} alert-dismissible fade show" role="{{ in_array($key, ['error', 'warning']) ? 'alert' : 'status' }}">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng thông báo"></button>
        </div>
    @endif
@endforeach

@if ($showErrors && isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong class="d-block mb-1">Vui lòng kiểm tra lại thông tin:</strong>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng thông báo"></button>
    </div>
@endif
