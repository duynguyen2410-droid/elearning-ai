{{-- Trợ lý học tập (chatbot nổi) — chỉ nạp cho Học viên (xem layouts/khung.blade.php).
     Giữ nguyên: route chatbot.ask, các trường message/image/lesson_id, header X-CSRF-TOKEN, giới hạn 1000 ký tự và ảnh ≤ 5MB. --}}
<link href="{{ asset('css/chatbot-widget.css') }}?v={{ filemtime(public_path('css/chatbot-widget.css')) }}" rel="stylesheet">

<div class="cb-root" id="chatbotRoot">
    <button type="button" class="cb-fab" id="chatbotToggleBtn" aria-label="Mở trợ lý học tập" aria-expanded="false" aria-controls="chatbotWindow">
        <i class="bi bi-chat-dots-fill" aria-hidden="true"></i>
    </button>

    <section class="cb-window" id="chatbotWindow" role="dialog" aria-labelledby="chatbotTitle" hidden>
        <header class="cb-head">
            <div class="cb-head-text">
                <h2 class="cb-title" id="chatbotTitle">Trợ lý học tập</h2>
                <p class="cb-context" id="chatbotContext" hidden></p>
            </div>
            <button type="button" class="cb-icon-btn" id="chatbotClearBtn" aria-label="Xóa cuộc trò chuyện" title="Xóa cuộc trò chuyện">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
            </button>
            <button type="button" class="cb-icon-btn" id="chatbotCloseBtn" aria-label="Đóng trợ lý học tập" title="Đóng (Esc)">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>

        <div class="cb-body" id="chatbotMessages" role="log" aria-live="polite" aria-relevant="additions" aria-label="Cuộc trò chuyện">
            <div class="cb-empty" id="chatbotEmpty">
                <p id="chatbotGreeting">Xin chào, mình có thể giải thích bài học, tóm tắt kiến thức hoặc ra câu hỏi ôn tập cho bạn.</p>
                <ul class="cb-suggest" id="chatbotSuggest"></ul>
            </div>
        </div>

        <div class="cb-foot">
            <p class="cb-alert" id="chatbotAlert" role="alert" hidden></p>

            <div class="cb-preview" id="chatbotPreview" hidden>
                <div class="cb-preview-img">
                    <img id="chatbotPreviewImg" src="" alt="Ảnh đính kèm sắp gửi">
                    <button type="button" class="cb-preview-remove" id="chatbotRemoveImage" aria-label="Gỡ ảnh đính kèm"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <span class="cb-preview-name" id="chatbotPreviewName"></span>
            </div>

            <input type="file" id="chatbotFile" accept="image/jpeg,image/png,image/webp" hidden>

            <form class="cb-form" id="chatbotForm" novalidate>
                <button type="button" class="cb-attach" id="chatbotAttachBtn" aria-label="Đính kèm ảnh" title="Đính kèm ảnh (JPG, PNG, WEBP, tối đa 5MB)">
                    <i class="bi bi-image" aria-hidden="true"></i>
                </button>
                <label class="cb-sr" for="chatbotInput">Nội dung câu hỏi</label>
                <textarea class="cb-input" id="chatbotInput" rows="1" maxlength="1000" placeholder="Nhập câu hỏi của bạn" autocomplete="off"></textarea>
                <button type="submit" class="cb-send" id="chatbotSendBtn" aria-label="Gửi" title="Gửi (Enter)">
                    <i class="bi bi-send-fill" aria-hidden="true"></i>
                </button>
            </form>
            <span class="cb-count" id="chatbotCount" aria-live="off" hidden></span>
            <p class="cb-note">Enter để gửi, Shift+Enter để xuống dòng. Trợ lý có thể sai, hãy đối chiếu với bài giảng.</p>
        </div>
    </section>
</div>

<script>
(function () {
    var URL_HOI = "{{ route('chatbot.ask') }}";
    var MAX_CHARS = 1000;
    var MAX_BYTES = 5 * 1024 * 1024;
    var TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_LINES = 4;

    var root = document.getElementById('chatbotRoot');
    var fab = document.getElementById('chatbotToggleBtn');
    var win = document.getElementById('chatbotWindow');
    var body = document.getElementById('chatbotMessages');
    var empty = document.getElementById('chatbotEmpty');
    var suggestEl = document.getElementById('chatbotSuggest');
    var greeting = document.getElementById('chatbotGreeting');
    var ctxEl = document.getElementById('chatbotContext');
    var form = document.getElementById('chatbotForm');
    var input = document.getElementById('chatbotInput');
    var sendBtn = document.getElementById('chatbotSendBtn');
    var countEl = document.getElementById('chatbotCount');
    var alertEl = document.getElementById('chatbotAlert');
    var fileEl = document.getElementById('chatbotFile');
    var previewBox = document.getElementById('chatbotPreview');
    var previewImg = document.getElementById('chatbotPreviewImg');
    var previewName = document.getElementById('chatbotPreviewName');
    var waiting = false;

    // ── Ngữ cảnh bài học (id do trang đặt trong <meta>; tiêu đề chỉ để hiển thị) ──
    function lessonId() {
        var m = document.querySelector('meta[name="lesson-id"]');
        if (m && m.content) { return m.content; }
        var u = window.location.pathname.match(/\/bai-hoc\/(\d+)/);
        return u ? u[1] : null;
    }
    function lessonTitle() {
        var m = document.querySelector('meta[name="lesson-title"]');
        return m && m.content ? m.content.trim() : '';
    }

    // ── Gợi ý trong trạng thái rỗng, bám theo bài đang xem ──
    function dungGoiY() {
        var tieuDe = lessonTitle();
        var ds;
        if (tieuDe) {
            ctxEl.textContent = 'Đang xem: ' + tieuDe;
            ctxEl.title = tieuDe;
            ctxEl.hidden = false;
            greeting.textContent = 'Mình có thể giúp bạn với bài này. Bạn muốn bắt đầu từ đâu?';
            ds = [
                'Tóm tắt ngắn gọn bài học này giúp mình',
                'Giải thích các khái niệm chính của bài',
                'Cho mình 2 câu hỏi trắc nghiệm ôn tập về bài này'
            ];
        } else {
            ctxEl.hidden = true;
            greeting.textContent = 'Xin chào, mình có thể giải đáp thắc mắc khi học và hướng dẫn cách ôn tập.';
            ds = [
                'Làm sao để ôn thi trắc nghiệm hiệu quả?',
                'Mình nên chia thời gian học mỗi ngày thế nào?'
            ];
        }
        suggestEl.textContent = '';
        ds.forEach(function (text) {
            var li = document.createElement('li');
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = text;
            b.addEventListener('click', function () { guiTin(text); });
            li.appendChild(b);
            suggestEl.appendChild(li);
        });
    }
    dungGoiY();

    // ── Mở / đóng ──
    function moKhung(mo) {
        win.hidden = !mo;
        root.classList.toggle('is-open', mo);
        fab.setAttribute('aria-expanded', mo ? 'true' : 'false');
        fab.setAttribute('aria-label', mo ? 'Đóng trợ lý học tập' : 'Mở trợ lý học tập');
        if (mo) {
            input.focus();
            cuonXuong();
        } else {
            fab.focus();
        }
    }
    fab.addEventListener('click', function () { moKhung(win.hidden); });
    document.getElementById('chatbotCloseBtn').addEventListener('click', function () { moKhung(false); });
    root.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !win.hidden) {
            e.stopPropagation();
            moKhung(false);
        }
    });

    function cuonXuong() { body.scrollTop = body.scrollHeight; }

    // ── Xóa cuộc trò chuyện ──
    document.getElementById('chatbotClearBtn').addEventListener('click', function () {
        Array.prototype.slice.call(body.children).forEach(function (n) { if (n !== empty) { n.remove(); } });
        empty.hidden = false;
        goiAnh();
        baoLoi('');
    });

    // ── Định dạng Markdown an toàn: thoát HTML trước, chỉ dựng lại vài thẻ đơn giản ──
    function formatMarkdown(text) {
        if (!text) { return ''; }
        var escaped = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        escaped = escaped.replace(/`([^`]+)`/g, '<code>$1</code>');
        escaped = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        escaped = escaped.replace(/\*([^*]+)\*/g, '<em>$1</em>');

        var lines = escaped.split('\n');
        var inList = false;
        var out = '';
        lines.forEach(function (line) {
            var t = line.trim();
            if (t.indexOf('* ') === 0 || t.indexOf('- ') === 0) {
                if (!inList) { out += '<ul>'; inList = true; }
                out += '<li>' + t.substring(2) + '</li>';
            } else {
                if (inList) { out += '</ul>'; inList = false; }
                if (t) { out += (out ? '<br>' : '') + line; }
            }
        });
        if (inList) { out += '</ul>'; }
        return out || escaped.replace(/\n/g, '<br>');
    }

    // ── Thêm tin nhắn ──
    function themTinNguoiDung(text, anhSrc) {
        empty.hidden = true;
        var d = document.createElement('div');
        d.className = 'cb-msg cb-msg--user';
        if (anhSrc) {
            var im = document.createElement('img');
            im.src = anhSrc;
            im.alt = 'Ảnh bạn đã gửi';
            d.appendChild(im);
        }
        if (text) { d.appendChild(document.createTextNode(text)); }
        body.appendChild(d);
        cuonXuong();
    }
    function themTinTroLy(html) {
        var d = document.createElement('div');
        d.className = 'cb-msg cb-msg--bot';
        d.innerHTML = html; // đã được thoát HTML trong formatMarkdown
        body.appendChild(d);
        cuonXuong();
    }
    function themTinLoi(text) {
        var d = document.createElement('div');
        d.className = 'cb-msg cb-msg--error';
        d.textContent = text;
        body.appendChild(d);
        cuonXuong();
    }
    var typingEl = null;
    function hienDangTraLoi() {
        typingEl = document.createElement('div');
        typingEl.className = 'cb-typing';
        typingEl.setAttribute('role', 'status');
        typingEl.innerHTML = '<span class="cb-sr">Trợ lý đang trả lời</span><i></i><i></i><i></i>';
        body.appendChild(typingEl);
        cuonXuong();
    }
    function anDangTraLoi() { if (typingEl) { typingEl.remove(); typingEl = null; } }

    function baoLoi(text) {
        alertEl.textContent = text;
        alertEl.hidden = !text;
    }

    // ── Ô nhập: tự giãn tối đa 4 dòng, đếm ký tự khi > 800 ──
    function giaiNhap() {
        input.style.height = 'auto';
        var lh = parseFloat(getComputedStyle(input).lineHeight) || 22;
        var pad = input.offsetHeight - input.clientHeight;
        var toiDa = lh * MAX_LINES + 16 + pad;
        input.style.height = Math.min(input.scrollHeight + pad, toiDa) + 'px';
        input.style.overflowY = input.scrollHeight > toiDa ? 'auto' : 'hidden';

        var n = input.value.length;
        countEl.hidden = n <= 800;
        countEl.textContent = n + '/' + MAX_CHARS;
        countEl.classList.toggle('is-limit', n >= MAX_CHARS);
    }
    input.addEventListener('input', giaiNhap);
    input.addEventListener('keydown', function (e) {
        // Không gửi khi đang gõ dấu tiếng Việt bằng bộ gõ (IME)
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && e.keyCode !== 229) {
            e.preventDefault();
            guiTin();
        }
    });
    giaiNhap();

    // ── Ảnh đính kèm ──
    document.getElementById('chatbotAttachBtn').addEventListener('click', function () { fileEl.click(); });
    fileEl.addEventListener('change', function () {
        var f = fileEl.files && fileEl.files[0];
        if (!f) { return; }
        if (TYPES.indexOf(f.type) === -1) {
            goiAnh();
            baoLoi('Chỉ nhận ảnh JPG, PNG hoặc WEBP.');
            return;
        }
        if (f.size > MAX_BYTES) {
            goiAnh();
            baoLoi('Ảnh lớn hơn 5MB. Hãy chọn ảnh nhỏ hơn.');
            return;
        }
        baoLoi('');
        var rd = new FileReader();
        rd.onload = function (ev) {
            previewImg.src = ev.target.result;
            previewName.textContent = f.name;
            previewBox.hidden = false;
        };
        rd.readAsDataURL(f);
        input.focus();
    });
    function goiAnh() {
        fileEl.value = '';
        previewImg.removeAttribute('src');
        previewName.textContent = '';
        previewBox.hidden = true;
    }
    document.getElementById('chatbotRemoveImage').addEventListener('click', function () { goiAnh(); input.focus(); });

    // ── Gửi tin (FormData: message, image, lesson_id — giữ nguyên với máy chủ) ──
    async function guiTin(vanBan) {
        var message = (typeof vanBan === 'string' ? vanBan : input.value).trim();
        var file = fileEl.files && fileEl.files[0] ? fileEl.files[0] : null;
        if ((!message && !file) || waiting) { return; }
        if (message.length > MAX_CHARS) { baoLoi('Câu hỏi dài quá ' + MAX_CHARS + ' ký tự. Hãy rút gọn lại.'); return; }

        baoLoi('');
        themTinNguoiDung(message, file ? previewImg.src : null);
        if (typeof vanBan !== 'string') { input.value = ''; giaiNhap(); }

        waiting = true;
        sendBtn.disabled = true;
        hienDangTraLoi();

        var csrf = document.querySelector('meta[name="csrf-token"]');
        var lid = lessonId();
        var fd = new FormData();
        if (message) { fd.append('message', message); }
        if (file) { fd.append('image', file); }
        if (lid) { fd.append('lesson_id', lid); }
        goiAnh();

        try {
            var res = await fetch(URL_HOI, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : '' },
                body: fd
            });
            anDangTraLoi();

            if (res.ok) {
                var data = await res.json();
                if (data.success && data.reply) { themTinTroLy(formatMarkdown(data.reply)); }
                else { themTinLoi(data.reply || 'Chưa nhận được câu trả lời. Hãy thử lại.'); }
            } else if (res.status === 429) {
                themTinLoi('Bạn gửi hơi nhanh, hãy thử lại sau ít giây.');
            } else if (res.status === 419) {
                themTinLoi('Phiên làm việc đã hết hạn. Hãy tải lại trang rồi thử lại.');
            } else if (res.status === 422 || res.status === 403) {
                var er = await res.json().catch(function () { return {}; });
                themTinLoi(er.reply || 'Yêu cầu không hợp lệ.');
            } else {
                themTinLoi('Chưa kết nối được trợ lý. Hãy thử lại.');
            }
        } catch (err) {
            anDangTraLoi();
            themTinLoi('Chưa kết nối được trợ lý. Hãy thử lại.');
        } finally {
            waiting = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); guiTin(); });
})();
</script>
