{{-- Luồng khớp HocVienController@dangKyKhoaHoc và GiangVienController@duyetHocVien / tuChoiHocVien --}}
<section class="lp-band lp-band--alt" id="ghi-danh" aria-labelledby="lp-flow-title">
    <div class="lp-container">
        <div class="lp-head">
            <div>
                <h2 class="lp-h2" id="lp-flow-title">Cách ghi danh</h2>
                <p class="lp-lead">Bài học và đề thi của một khóa chỉ mở sau khi giảng viên phụ trách duyệt yêu cầu của bạn.</p>
            </div>
        </div>

        <div class="lp-flow-card">
            <ol class="lp-flow" data-flow>
                <li class="lp-node" data-flow-step>
                    <p class="lp-node-step">Bước 1</p>
                    <p class="lp-node-title">Học viên gửi yêu cầu</p>
                    <p class="lp-node-text">Chọn khóa học đang mở đăng ký và gửi yêu cầu ghi danh.</p>
                </li>
                <li class="lp-arrow-h" aria-hidden="true"></li>
                <li class="lp-node" data-flow-step>
                    <p class="lp-node-step">Bước 2</p>
                    <p class="lp-node-title">Giảng viên xét duyệt</p>
                    <p class="lp-node-text">Trong lúc chờ duyệt, bài học và đề thi của khóa vẫn khóa.</p>
                </li>
                <li aria-hidden="true">
                    <svg class="lp-fork" viewBox="0 0 56 140" fill="none" stroke="currentColor" stroke-width="1">
                        <path d="M0 70 H16 V24 H50 M16 70 V116 H50"/>
                        <path d="M48 20 L55 24 L48 28 Z M48 112 L55 116 L48 120 Z" fill="currentColor"/>
                    </svg>
                </li>
                <li class="lp-branch">
                    <div class="lp-node" data-flow-step>
                        <p class="lp-node-step">Được duyệt</p>
                        <p class="lp-node-title">Vào học, làm đề, hỏi trợ lý AI</p>
                        <p class="lp-node-text">Mở toàn bộ bài học, đề thi của giảng viên và trợ lý AI trong từng bài.</p>
                    </div>
                    <div class="lp-node lp-node--warn" data-flow-step>
                        <p class="lp-node-step">Bị từ chối</p>
                        <p class="lp-node-title">Gửi lại yêu cầu</p>
                        <p class="lp-node-text">Khóa học hiện nút gửi lại; yêu cầu quay về bước 2.</p>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>
