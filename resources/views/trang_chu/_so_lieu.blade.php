@php
    // Chỉ hiện chỉ số khác 0; không có số học viên, lượt thi hay đánh giá
    $soLieu = array_filter([
        'khóa học đã xuất bản' => $thongKe['khoa_hoc'] ?? 0,
        'bài học'              => $thongKe['bai_hoc'] ?? 0,
        'giảng viên'           => $thongKe['giang_vien'] ?? 0,
        'câu hỏi đã duyệt'     => $thongKe['cau_hoi'] ?? 0,
    ]);
@endphp

@if (count($soLieu) > 0)
    <div class="lp-stats-band">
        <div class="lp-container">
            <dl class="lp-stats" aria-label="Số liệu hiện có trên hệ thống">
                @foreach ($soLieu as $nhan => $so)
                    <div class="lp-stat">
                        <dt>{{ $nhan }}</dt>
                        <dd>{{ number_format($so, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
@endif
