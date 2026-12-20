{{-- Sign-in pages: html/admin/login.html + password-reset.html (one step per page, no demo step switcher). --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · Tracker Admin</title>
<meta name="theme-color" content="#2f7a4d">
<script>document.documentElement.dataset.theme = localStorage.getItem("tracker-theme") || "light";</script>
<link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}">
<style>
  .auth-art h2 { font-size: 40px; line-height: 1.1; letter-spacing: -.03em; max-width: 440px; }
  .auth-art .lead { color: var(--text-2); margin-top: 12px; max-width: 400px; }
  .art-stage { position: relative; flex: 1; margin-top: 30px; }
  .auth-card h1 { font-size: 28px; }
  .pw-wrap { position: relative; }
  .pw-wrap button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: transparent; }
  .rule { display: flex; align-items: center; gap: 6px; font-size: 12.5px; color: var(--text-3); transition: color .2s; }
  .rule.ok { color: var(--moving-t); }
  .rule .ms { font-size: 16px; }
  .big-ic { width: 64px; height: 64px; border: 0; }
  .big-ic .ms { font-size: 30px; }
  .mail-card { border-radius: var(--r-lg); background: var(--surface-2); padding: 16px; font-size: 13px; }
  .mail-card .from { display: flex; gap: 10px; align-items: center; }
  .field.bad .input { border-color: var(--alert); box-shadow: 0 0 0 4px var(--alert-c); }
  .err-msg { font-size: 12px; color: var(--alert-t); display: none; }
  .field.bad .err-msg { display: block; }
</style>
@stack('head')
</head>
<body class="ready">
<div class="auth">
  @include($art ?? 'admin.auth.art-login')

  <section class="auth-form">
    <div class="auth-card">
      @yield('form')
    </div>
  </section>
</div>

<script src="{{ asset('admin-assets/admin.js') }}"></script>
<script>
  const { animate, toast, $, $$ } = Admin;

  // 6-digit code boxes → one hidden "code" field
  $$(".otp").forEach(box => {
    const cells = $$("input:not([type=hidden])", box), out = $("input[type=hidden]", box);
    const sync = () => { if (out) out.value = cells.map(i => i.value).join(""); };
    cells.forEach((i, k) => {
      i.addEventListener("input", () => {
        const digits = i.value.replace(/\D/g, "");
        if (digits.length > 1) { digits.split("").slice(0, cells.length - k).forEach((d, j) => cells[k + j].value = d); }   // pasted code
        else i.value = digits;
        sync();
        if (i.value && cells[k + 1]) cells[Math.min(k + digits.length, cells.length - 1)].focus();
        animate(i, { scale: [1.15, 1] }, { spring: true, stiffness: 500, damping: 15 });
      });
      i.addEventListener("keydown", e => { if (e.key === "Backspace" && !i.value && cells[k - 1]) cells[k - 1].focus(); });
    });
  });

  // show / hide password
  $$("[data-eye]").forEach(b => b.onclick = () => { const i = $("#" + b.dataset.eye); i.type = i.type === "password" ? "text" : "password"; $(".ms", b).textContent = i.type === "password" ? "visibility" : "visibility_off"; });

  // new password rules (+ strength meter / repeat check / save button when present)
  const np = $("#np");
  if (np) {
    const np2 = $("#np2"), save = $("#saveBtn"), meter = $("#meter");
    const check = () => {
      const v = np.value, ok = { len: v.length >= 10, num: /\d/.test(v), case: /[a-z]/.test(v) && /[A-Z]/.test(v) };
      $$(".rule").forEach(r => {
        const on = ok[r.dataset.r], ic = $(".ms", r), was = r.classList.contains("ok");
        r.classList.toggle("ok", on);
        ic.textContent = on ? "check_circle" : "radio_button_unchecked";
        if (on && !was) animate(ic, { scale: [0.3, 1], rotate: [-45, 0] }, { spring: true, stiffness: 500, damping: 14 });
      });
      if (meter) {
        const score = v ? Math.min(4, Object.values(ok).filter(Boolean).length + (v.length >= 14 && /[^a-zA-Z0-9]/.test(v) ? 1 : 0) - (v.length < 6 ? 1 : 0)) : 0;
        meter.dataset.s = Math.max(score, v ? 1 : 0);
      }
      const match = !np2 || np2.value === v;
      if (np2 && np2.closest("#np2F")) np2.closest("#np2F").classList.toggle("bad", !!np2.value && !match);
      if (save) save.disabled = !(Object.values(ok).every(Boolean) && match);
    };
    np.addEventListener("input", check); if (np2) np2.addEventListener("input", check);
  }

  // entrance (from the demo pages)
  document.addEventListener("admin:ready", () => {
    animate($$("[data-in]"), { opacity: [0, 1], y: [20, 0] }, { stagger: .08, duration: .6 });
    animate($$("[data-float]"), { opacity: [0, 1], y: [40, 0], scale: [.9, 1] }, { spring: true, stiffness: 160, damping: 18, stagger: .12, delay: .25 });
    animate($$(".auth-step:not([hidden]) > *, .auth-step:not([hidden]) .stack > *"), { opacity: [0, 1], y: [14, 0] }, { stagger: .04, duration: .45, delay: .1 });
    $$("[data-float]").forEach((c, i) => setTimeout(() => c.animate([{ translate: "0 0" }, { translate: "0 -8px" }, { translate: "0 0" }], { duration: 5000 + i * 700, iterations: Infinity, easing: "ease-in-out" }), 1500));
    const first = $(".auth-step .otp input:not([type=hidden])") || $(".auth-step [autofocus]");
    if (first) setTimeout(() => first.focus(), 300);
  });
</script>
@stack('scripts')
</body>
</html>
