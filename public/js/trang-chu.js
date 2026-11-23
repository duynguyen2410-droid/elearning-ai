/* Trang chủ EduMind AI. Mỗi initXxx tự thoát nếu không thấy phần tử của nó. */
(function () {
  'use strict';

  var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var hasIO = 'IntersectionObserver' in window;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function once(node, fn, threshold) {
    if (!hasIO) { fn(); return; }
    var io = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) { io.disconnect(); fn(); }
    }, { threshold: threshold || 0.3 });
    io.observe(node);
  }

  /* ---------- Hiện dần khi cuộn ---------- */
  function initReveal() {
    var items = $$('.rv');
    if (!items.length) { return; }
    if (reduceMotion || !hasIO) { items.forEach(function (n) { n.classList.remove('rv'); }); return; }

    function show(node) {
      var delay = parseInt(node.getAttribute('data-i') || '0', 10) * 60;
      node.style.transitionDelay = delay + 'ms';
      node.classList.add('in');
      // Gỡ lớp rv để hover của thẻ không bị ghi đè transition và không dính độ trễ
      window.setTimeout(function () {
        node.classList.remove('rv', 'in');
        node.style.transitionDelay = '';
      }, 700 + delay);
    }

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { io.unobserve(e.target); show(e.target); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (n) { io.observe(n); });
  }

  /* ---------- Dải khóa học cuộn ngang ---------- */
  function initScrollers() {
    $$('[data-scroller]').forEach(function (row) {
      var track = $('[data-track]', row);
      var prev = $('[data-prev]', row);
      var next = $('[data-next]', row);
      if (!track || !prev || !next) { return; }

      function update() {
        var max = track.scrollWidth - track.clientWidth;
        var canScroll = max > 1;
        prev.hidden = !canScroll;
        next.hidden = !canScroll;
        prev.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollLeft >= max - 1;
      }

      function go(dir) {
        track.scrollBy({ left: dir * track.clientWidth * 0.85, behavior: reduceMotion ? 'auto' : 'smooth' });
      }

      prev.addEventListener('click', function () { go(-1); });
      next.addEventListener('click', function () { go(1); });
      track.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      update();
    });
  }

  /* ---------- Lưu đồ ghi danh sáng lần lượt ---------- */
  function initFlow() {
    var flow = $('[data-flow]');
    if (!flow) { return; }
    var steps = $$('[data-flow-step]', flow);
    if (reduceMotion || !hasIO) { steps.forEach(function (s) { s.classList.add('is-lit'); }); return; }

    once(flow, function () {
      steps.forEach(function (s, i) {
        window.setTimeout(function () { s.classList.add('is-lit'); }, i * 250);
      });
    }, 0.4);
  }

  /* ---------- Nút lên đầu trang ---------- */
  function initBackToTop() {
    var btn = $('[data-top]');
    if (!btn) { return; }
    var queued = false;
    function update() {
      queued = false;
      btn.classList.toggle('is-visible', window.scrollY > 600);
    }
    window.addEventListener('scroll', function () {
      if (!queued) { queued = true; window.requestAnimationFrame(update); }
    }, { passive: true });
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });
    update();
  }

  /* ---------- Menu mobile: đóng ngăn trượt rồi mới cuộn tới mục ---------- */
  function initMenu() {
    var menu = $('#lp-menu');
    if (!menu) { return; }
    // Bootstrap khóa cuộn trang khi ngăn trượt mở, nên phải đợi đóng xong mới cuộn
    $$('a[href^="#"]', menu).forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!menu.classList.contains('show') || !window.bootstrap) { return; }
        var target = document.querySelector(a.getAttribute('href'));
        if (!target) { return; }
        e.preventDefault();
        menu.addEventListener('hidden.bs.offcanvas', function () {
          history.pushState(null, '', a.getAttribute('href'));
          target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
        }, { once: true });
        window.bootstrap.Offcanvas.getOrCreateInstance(menu).hide();
      });
    });
  }

  function init() {
    initMenu();
    initReveal();
    initScrollers();
    initFlow();
    initBackToTop();
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); }
  else { init(); }
})();
