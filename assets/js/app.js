/* Access Page – UI behaviour (progressive enhancement: forms work without JS) */
(function () {
  'use strict';

  /* ---------- Tabs (Get access / Sign in) ---------- */
  document.querySelectorAll('[data-tabs]').forEach(function (root) {
    var tabs = root.querySelectorAll('.tab');
    var tabBar = root.querySelector('.tabs');
    function activate(name) {
      tabs.forEach(function (t) {
        var on = t.dataset.tab === name;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      root.querySelectorAll('[data-pane]').forEach(function (p) {
        p.classList.toggle('is-active', p.dataset.pane === name);
      });
      tabBar.classList.toggle('login-active', name === 'login');
      var url = new URL(window.location);
      url.searchParams.set('tab', name);
      history.replaceState(null, '', url);
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () { activate(t.dataset.tab); });
    });
    var current = root.querySelector('.tab.is-active');
    if (current) tabBar.classList.toggle('login-active', current.dataset.tab === 'login');
  });

  /* ---------- Sign-in method: OTP vs password ---------- */
  var loginForm = document.querySelector('[data-login-form]');
  if (loginForm) {
    var passField = loginForm.querySelector('[data-password-field]');
    var lblOtp = loginForm.querySelector('[data-label-otp]');
    var lblPass = loginForm.querySelector('[data-label-password]');
    loginForm.querySelectorAll('input[name="method"]').forEach(function (r) {
      r.addEventListener('change', function () {
        var isPass = r.value === 'password' && r.checked;
        passField.hidden = !isPass;
        lblOtp.hidden = isPass;
        lblPass.hidden = !isPass;
        if (isPass) passField.querySelector('input').focus();
      });
    });
  }

  /* ---------- Show / hide password ---------- */
  document.querySelectorAll('.toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  /* ---------- Password strength meter ---------- */
  document.querySelectorAll('[data-strength-input]').forEach(function (input) {
    var meter = input.closest('.field').querySelector('.strength');
    input.addEventListener('input', function () {
      var v = input.value, s = 0;
      if (v.length >= 8) s++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
      if (/\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
      meter.dataset.score = v ? Math.max(1, s) : 0;
    });
  });

  /* ---------- OTP boxes ---------- */
  var otpWrap = document.querySelector('[data-otp]');
  if (otpWrap) {
    var boxes = Array.prototype.slice.call(otpWrap.querySelectorAll('input'));
    var form = document.querySelector('[data-otp-form]');
    var hidden = form.querySelector('[data-otp-value]');

    function sync() {
      var code = boxes.map(function (b) { return b.value; }).join('');
      hidden.value = code;
      boxes.forEach(function (b) { b.classList.toggle('filled', !!b.value); });
      return code;
    }
    function fill(str, start) {
      var digits = str.replace(/\D/g, '').split('');
      for (var i = start; i < boxes.length && digits.length; i++) boxes[i].value = digits.shift();
      var next = boxes.find(function (b) { return !b.value; });
      (next || boxes[boxes.length - 1]).focus();
      if (sync().length === boxes.length) submit();
    }
    function submit() {
      var btn = form.querySelector('button[type="submit"]');
      if (btn.disabled) return;
      btn.disabled = true;
      btn.textContent = 'Verifying…';
      form.submit();
    }

    boxes.forEach(function (box, i) {
      box.addEventListener('input', function () {
        var v = box.value.replace(/\D/g, '');
        if (v.length > 1) { box.value = ''; fill(v, i); return; } // autofill on some phones
        box.value = v;
        if (v && i < boxes.length - 1) boxes[i + 1].focus();
        if (sync().length === boxes.length) submit();
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i - 1].focus(); boxes[i - 1].value = ''; sync(); }
        if (e.key === 'ArrowLeft' && i > 0) boxes[i - 1].focus();
        if (e.key === 'ArrowRight' && i < boxes.length - 1) boxes[i + 1].focus();
      });
      box.addEventListener('paste', function (e) {
        e.preventDefault();
        fill((e.clipboardData || window.clipboardData).getData('text'), i);
      });
      box.addEventListener('focus', function () { box.select(); });
    });

    form.addEventListener('submit', function (e) {
      if (sync().length !== boxes.length) {
        e.preventDefault();
        otpWrap.classList.remove('shake'); void otpWrap.offsetWidth; otpWrap.classList.add('shake');
        var empty = boxes.find(function (b) { return !b.value; });
        if (empty) empty.focus();
      }
    });

    if (document.querySelector('.alert-error')) {
      otpWrap.classList.add('shake');
    }
  }

  /* ---------- Resend countdown ---------- */
  var resend = document.querySelector('[data-resend]');
  if (resend) {
    var left = parseInt(resend.dataset.cooldown, 10) || 0;
    var label = resend.textContent;
    function tick() {
      if (left > 0) {
        resend.disabled = true;
        resend.textContent = label + ' in ' + left + 's';
        left--;
        setTimeout(tick, 1000);
      } else {
        resend.disabled = false;
        resend.textContent = label;
      }
    }
    tick();
  }

  /* ---------- Prevent double submit ---------- */
  document.querySelectorAll('form.form:not([data-otp-form])').forEach(function (f) {
    f.addEventListener('submit', function () {
      var btn = f.querySelector('button[type="submit"]');
      if (btn) setTimeout(function () { btn.disabled = true; }, 0);
    });
  });
})();
