/* Trang xác thực: hiện/ẩn mật khẩu và chặn bấm đúp khi gửi form. Không có JS thì form vẫn gửi bình thường. */
(function () {
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-toggle-password'));
    if (!input) { return; }
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.textContent = show ? 'Ẩn' : 'Hiện';
      btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
  });

  document.querySelectorAll('form[data-submit-once]').forEach(function (form) {
    var submit = form.querySelector('[type="submit"]');
    if (!submit) { return; }
    var label = submit.textContent;
    form.addEventListener('submit', function (e) {
      if (form.dataset.sending === '1') { e.preventDefault(); return; }
      form.dataset.sending = '1';
      submit.disabled = true;
      submit.textContent = 'Đang xử lý…';
    });
    // Quay lại bằng nút Back (bfcache) thì trả nút về trạng thái ban đầu
    window.addEventListener('pageshow', function () {
      form.dataset.sending = '0';
      submit.disabled = false;
      submit.textContent = label;
    });
  });
})();
