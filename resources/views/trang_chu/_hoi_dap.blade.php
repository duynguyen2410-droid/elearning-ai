{{-- Mỗi câu trả lời đã đối chiếu với mã nguồn; ghi chú bên cạnh là nơi kiểm tra --}}
<section class="lp-band lp-band--alt" id="hoi-dap" aria-labelledby="lp-faq-title">
    <div class="lp-container">
        <div class="lp-head">
            <h2 class="lp-h2" id="lp-faq-title">Hỏi đáp</h2>
        </div>

        <div class="lp-faq">
            {{-- HocVienController@dangKyKhoaHoc, Trait KiemTraTruyCapKhoaHoc --}}
            <details>
                <summary>Vì sao đăng ký xong chưa vào học được ngay?</summary>
                <p>Mỗi yêu cầu ghi danh cần giảng viên phụ trách khóa học duyệt. Trong lúc chờ, bài học và đề thi của khóa vẫn bị khóa. Khi được duyệt, khóa học mở ngay trong mục Khóa học của tôi.</p>
            </details>
            {{-- HocVienController@dangKyKhoaHoc: trạng thái 2 được gửi lại về 0 --}}
            <details>
                <summary>Bị từ chối thì làm gì?</summary>
                <p>Bạn có thể gửi lại yêu cầu ghi danh để giảng viên xét lần nữa, miễn là khóa học vẫn đang xuất bản và mở đăng ký.</p>
            </details>
            {{-- TroLyAiController@ask, ChatbotRequest, routes/web.php throttle:10,1 --}}
            <details>
                <summary>Trợ lý AI trả lời dựa trên nội dung nào, có gửi được ảnh bài tập không?</summary>
                <p>Trợ lý dùng tiêu đề và phần tóm tắt kiến thức của bài học bạn đang mở, sau khi kiểm tra bạn có quyền xem bài đó. Bạn gửi được ảnh JPG, PNG hoặc WEBP tối đa 5MB, tối đa 10 câu hỏi mỗi phút. Tính năng này dành cho tài khoản học viên.</p>
            </details>
            {{-- AiTaoDeThiController@generateQuiz, routes/web.php throttle:5,1 --}}
            <details>
                <summary>Đề luyện tập do AI sinh có giới hạn gì?</summary>
                <p>Mỗi học viên tạo tối đa 3 đề AI cho một bài học, mỗi đề chọn 3, 5 hoặc 10 câu, và gửi tối đa 5 yêu cầu sinh đề mỗi phút. Đề này là đề ôn tập riêng: chỉ người tạo nhìn thấy và không tính vào tiến độ khóa học.</p>
            </details>
            {{-- GeminiService@generateQuizQuestions và bộ câu hỏi dự phòng trong AiTaoDeThiController --}}
            <details>
                <summary>Đề do AI sinh có chính xác tuyệt đối không?</summary>
                <p>Không. Câu hỏi do Gemini viết từ phần tóm tắt bài học nên có thể chưa chính xác. Khi không gọi được Gemini, hệ thống dùng bộ câu hỏi ôn tập chung soạn sẵn. Hãy đối chiếu với nội dung bài học và đề kiểm tra của giảng viên.</p>
            </details>
            {{-- AiTaoDeThiController@nopBai, model PhuongAnLuaChon/CauHoiKiemTra ($hidden) --}}
            <details>
                <summary>Điểm được tính như thế nào, khi nào xem được giải thích?</summary>
                <p>Máy chủ chấm bài theo thang 10: số câu đúng chia tổng số câu, làm tròn một chữ số thập phân. Đáp án đúng và lời giải thích không gửi xuống trình duyệt khi đang làm bài; giải thích hiện ở trang kết quả sau khi bạn nộp bài.</p>
            </details>
        </div>
    </div>
</section>
