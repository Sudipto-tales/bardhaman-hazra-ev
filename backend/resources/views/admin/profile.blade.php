@extends('admin.layouts.app', ['title' => 'My profile', 'crumb' => 'Account'])

@php
    use App\Support\DisplayTime;
    $pe = $errors->updateProfileInformation;
    $pw = $errors->updatePassword;
    $role = $user->getRoleNames()->first();
@endphp

@push('head')
<style>
  .hero-prof { display: flex; align-items: center; gap: 20px; }
  .hero-prof h2 { font-size: 26px; letter-spacing: -.02em; }
  .pw-wrap { position: relative; }
  .pw-wrap .input { width: 100%; }
  .pw-wrap button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: transparent; }
  .rule { display: flex; align-items: center; gap: 6px; font-size: 12.5px; color: var(--text-3); }
  .rule.ok { color: var(--moving-t); }
  .rule .ms { font-size: 16px; }
  .seg3 { display: inline-flex; background: var(--surface-2); border-radius: 999px; padding: 3px; }
  .seg3 button { border: 0; background: none; padding: 7px 14px; border-radius: 999px; font: inherit; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
  .seg3 button .ms { font-size: 17px; }
  .seg3 button.on { background: var(--surface); color: var(--text); box-shadow: var(--sh-card); }
  .acc { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px; }
  .acc div { display: flex; justify-content: space-between; gap: 8px; padding: 9px 12px; border-radius: 10px; background: var(--surface-2); font-size: 13px; }
  .acc div.no { opacity: .45; }
  /* server validation (same look as password-reset.html) */
  .field.bad .input { border-color: var(--alert); box-shadow: 0 0 0 4px var(--alert-c); }
  .err-msg { font-size: 12px; color: var(--alert-t); }
</style>
@endpush

@section('content')
  <div class="card sage">
    <div class="hero-prof">
      <div class="avatar-xl" id="av" style="background:{{ $user->avatarColor() }}"><span id="avTxt">{{ $user->initials() }}</span></div>
      <div>
        <h2 id="nm">{{ $user->name }}</h2>
        <div class="row wrap mt-1" style="gap:8px"><span class="badge brand" id="roleB"><span class="ms">shield_person</span>{{ $user->roleLabel() }}</span><span class="badge success"><span class="ms">verified_user</span>2FA on</span><span class="faint" style="font-size:12.5px">Member since {{ DisplayTime::format($user->created_at, 'd M Y') }} · last sign-in {{ DisplayTime::format($user->last_login_at, 'd M Y, H:i') }}</span></div>
      </div>
    </div>
  </div>

  <div class="form-layout mt-3">
    <nav class="card snav" aria-label="Profile sections">
      <a href="#details" class="on"><span class="ms">person</span>Details</a>
      <a href="#password"><span class="ms">password</span>Password</a>
      <a href="#twofa"><span class="ms">verified_user</span>Two-step sign-in</a>
      <a href="#sessions"><span class="ms">devices</span>Signed-in devices</a>
      <a href="#prefs"><span class="ms">palette</span>Preferences</a>
      <a href="#access"><span class="ms">shield_person</span>My access</a>
    </nav>

    <div class="form-sections">
      <form class="card" id="details" method="POST" action="{{ route('user-profile-information.update') }}">
        @csrf @method('PUT')
        <div class="sec-title">Details</div><div class="sec-sub">Shown to other staff in the admin.</div>
        <div class="form-grid mt-3">
          <div class="field {{ $pe->has('name') ? 'bad' : '' }}"><label for="fn">Full name</label><input class="input" id="fn" name="name" value="{{ old('name', $user->name) }}" required>@if ($pe->has('name'))<span class="err-msg">{{ $pe->first('name') }}</span>@endif</div>
          <div class="field {{ $pe->has('phone') ? 'bad' : '' }}"><label for="ph">Mobile</label><input class="input" id="ph" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="tel">@if ($pe->has('phone'))<span class="err-msg">{{ $pe->first('phone') }}</span>@endif</div>
          <div class="field full {{ $pe->has('email') ? 'bad' : '' }}"><label for="fe">Email (sign-in)</label><input class="input" id="fe" name="email" type="email" value="{{ old('email', $user->email) }}" required>@if ($pe->has('email'))<span class="err-msg">{{ $pe->first('email') }}</span>@endif</div>
        </div>
        <div class="row mt-3" style="justify-content:flex-end"><button class="btn btn-ink" type="submit"><span class="ms">check</span>Save details</button></div>
      </form>

      <form class="card" id="password" method="POST" action="{{ route('user-password.update') }}">
        @csrf @method('PUT')
        <div class="sec-title">Password</div><div class="sec-sub">Used with your 2FA code to sign in.</div>
        <div class="form-grid mt-3">
          <div class="field full {{ $pw->has('current_password') ? 'bad' : '' }}"><label for="cp">Current password</label><div class="pw-wrap"><input class="input" id="cp" name="current_password" type="password" autocomplete="current-password"><button class="btn btn-sm btn-icon" type="button" data-eye="cp" aria-label="Show"><span class="ms">visibility</span></button></div>@if ($pw->has('current_password'))<span class="err-msg">{{ $pw->first('current_password') }}</span>@endif</div>
          <div class="field {{ $pw->has('password') ? 'bad' : '' }}"><label for="np">New password</label><div class="pw-wrap"><input class="input" id="np" name="password" type="password" autocomplete="new-password"><button class="btn btn-sm btn-icon" type="button" data-eye="np" aria-label="Show"><span class="ms">visibility</span></button></div><div class="meter mt-1" id="meter" data-s="0"><i></i><i></i><i></i><i></i></div>@if ($pw->has('password'))<span class="err-msg">{{ $pw->first('password') }}</span>@endif</div>
          <div class="field"><label for="np2">Repeat new password</label><input class="input" id="np2" name="password_confirmation" type="password" autocomplete="new-password"></div>
          <div class="field full"><div class="row wrap" style="gap:14px">
            <span class="rule" data-r="len"><span class="ms">radio_button_unchecked</span>10+ characters</span>
            <span class="rule" data-r="num"><span class="ms">radio_button_unchecked</span>A number</span>
            <span class="rule" data-r="case"><span class="ms">radio_button_unchecked</span>Upper + lower case</span>
            <span class="rule" data-r="match"><span class="ms">radio_button_unchecked</span>Both match</span>
          </div></div>
        </div>
        <div class="row mt-3"><label class="row" style="gap:8px;font-size:13px"><input type="checkbox" class="check" name="logout_other_devices" value="1" checked>Sign out my other devices</label><span class="spacer"></span><button class="btn btn-ink" id="pwSave" type="submit" disabled><span class="ms">lock</span>Change password</button></div>
      </form>

      <section class="card" id="twofa">
        <div class="row"><div><div class="sec-title">Two-step sign-in</div><div class="sec-sub">Required for all staff. A 6-digit code from an authenticator app after your password.</div></div><span class="spacer"></span><span class="badge success"><span class="ms">verified_user</span>On</span></div>
        <div class="file-row mt-3"><span class="ic"><span class="ms" style="color:var(--brand)">phonelink_lock</span></span><div class="grow"><div class="n">Authenticator app</div><div class="s">Added {{ DisplayTime::format($user->two_factor_confirmed_at, 'd M Y') }}</div></div>
          @if ($passwordConfirmed)<button class="btn btn-ghost btn-sm" type="button" id="chgApp">Move to a new phone</button>@else<a class="btn btn-ghost btn-sm" href="{{ route('admin.profile.recovery-codes') }}">Move to a new phone</a>@endif</div>
        <div class="file-row mt-2"><span class="ic"><span class="ms" style="color:var(--warn)">key</span></span><div class="grow"><div class="n">Recovery codes</div><div class="s"><b id="codesLeft">{{ count($recoveryCodes) }}</b> codes. Each works once if you lose your phone.</div></div>
          @if ($passwordConfirmed)
            <button class="btn btn-ghost btn-sm" type="button" id="showCodes">Show</button><button class="btn btn-ghost btn-sm" type="button" id="newCodes">New codes</button>
          @else
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.profile.recovery-codes') }}">Show</a><a class="btn btn-ghost btn-sm" href="{{ route('admin.profile.recovery-codes') }}">New codes</a>
          @endif
        </div>
        @if ($passwordConfirmed)
          <div id="codesBox" class="mt-2" @unless ($codesVisible) hidden @endunless>@include('admin.partials.recovery-codes', ['codes' => $recoveryCodes])</div>
          <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" id="newCodesForm">@csrf</form>
          <form method="POST" action="{{ route('two-factor.disable') }}" id="chgAppForm">@csrf @method('DELETE')</form>
        @endif
        <div class="callout mt-3"><span class="ms">info</span><div>You can't turn two-step sign-in off. If you lose both your phone and the codes, a Super Admin can reset it for you from <b>Staff</b>.</div></div>
      </section>

      <section class="card" id="sessions">
        <div class="row"><div><div class="sec-title">Signed-in devices</div><div class="sec-sub">Browsers and the installed admin app (PWA).</div></div><span class="spacer"></span>
          <form method="POST" action="{{ route('admin.profile.sessions.others') }}" id="outAllForm">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="button" id="outAll"><span class="ms">logout</span>Sign out all others</button></form></div>
        <div class="rows mt-3" id="sess">
          @foreach ($sessions as $s)
            <div class="lrow"><span class="icon-circle" style="border:0"><span class="ms">{{ $s['icon'] }}</span></span><div><div class="t">{{ $s['name'] }}</div><div class="s">{{ $s['where'] }} · {{ $s['when'] }}</div></div><div class="end">
              @if ($s['current'])<span class="badge success"><span class="ms">radio_button_checked</span>This device</span>
              @else<form method="POST" action="{{ route('admin.profile.sessions.destroy', $s['id']) }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit">Sign out</button></form>@endif
            </div></div>
          @endforeach
        </div>
      </section>

      <section class="card" id="prefs">
        <div class="sec-title">Preferences</div><div class="sec-sub">Only for you, saved in this browser.</div>
        <div class="set-row"><div class="l"><b>Theme</b><span>Matches the moon/sun button in the top bar</span></div><div class="ctl"><div class="seg3" id="theme"><button type="button" data-t="light"><span class="ms">light_mode</span>Light</button><button type="button" data-t="dark"><span class="ms">dark_mode</span>Dark</button><button type="button" data-t="system"><span class="ms">contrast</span>System</button></div></div></div>
      </section>

      <section class="card" id="access">
        <div class="row"><div><div class="sec-title">My access</div><div class="sec-sub" id="accSub">{{ $role ? config("admin.roles.$role.1") : '' }}</div></div><span class="spacer"></span><span class="badge brand" id="roleB2"><span class="ms">shield_person</span>{{ $user->roleLabel() }}</span></div>
        <div class="acc mt-3" id="acc">
          @foreach ($access as $m)
            <div class="{{ $m['letters'] ? '' : 'no' }}"><span>{{ $m['label'] }}</span><b class="mono">{{ $m['letters'] ? implode(' ', $m['letters']) : '—' }}</b></div>
          @endforeach
        </div>
        <div class="faint mt-2" style="font-size:12.5px">V view · C create · E edit · D delete · X export. You can't change your own role; ask a Super Admin.</div>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  const { toast, modal, animate, $, $$ } = Admin;

  // password rules
  function pw() {
    const v = $("#np").value, ok = { len: v.length >= 10, num: /\d/.test(v), case: /[a-z]/.test(v) && /[A-Z]/.test(v), match: !!v && v === $("#np2").value };
    $$(".rule").forEach(r => { const on = ok[r.dataset.r], ic = $(".ms", r), was = r.classList.contains("ok"); r.classList.toggle("ok", on); ic.textContent = on ? "check_circle" : "radio_button_unchecked"; if (on && !was) animate(ic, { scale: [.3, 1] }, { spring: true, stiffness: 500, damping: 14 }); });
    const n = [ok.len, ok.num, ok.case, v.length >= 14].filter(Boolean).length;
    $("#meter").dataset.s = v ? Math.max(1, n) : 0;
    $("#pwSave").disabled = !(Object.values(ok).every(Boolean) && $("#cp").value);
  }
  ["#cp", "#np", "#np2"].forEach(s => $(s).addEventListener("input", pw));
  $$("[data-eye]").forEach(b => b.onclick = () => { const i = $("#" + b.dataset.eye); i.type = i.type === "password" ? "text" : "password"; $(".ms", b).textContent = i.type === "password" ? "visibility" : "visibility_off"; });

  // 2FA (buttons exist only after a recent password confirmation)
  const showCodes = $("#showCodes");
  if (showCodes) {
    showCodes.onclick = () => { const box = $("#codesBox"); box.hidden = !box.hidden; if (!box.hidden) animate($$("#codes span"), { opacity: [0, 1], y: [6, 0] }, { stagger: .03, duration: .25 }); };
    $("#newCodes").onclick = () => modal({ title: "Make new recovery codes?", danger: true, ok: "Make new codes", body: "Your old codes stop working right away.", onOk: () => $("#newCodesForm").submit() });
    $("#chgApp").onclick = () => modal({ title: "Move to a new phone", ok: "Continue", body: `<p>Your current app stops working now. Next, scan a new QR code with the new phone and enter its code.</p>`, onOk: () => $("#chgAppForm").submit() });
    if (!$("#codesBox").hidden) setTimeout(() => $("#twofa").scrollIntoView({ block: "start" }), 50);
  }

  // sessions
  $("#outAll").onclick = () => modal({ title: "Sign out all other devices?", ok: "Sign out", body: "You stay signed in here.", onOk: () => $("#outAllForm").submit() });

  // preferences
  const cur = localStorage.getItem("tracker-theme") || "light";
  $$("#theme button").forEach(b => { b.classList.toggle("on", b.dataset.t === cur); b.onclick = () => {
    $$("#theme button").forEach(x => x.classList.toggle("on", x === b));
    const t = b.dataset.t === "system" ? (matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light") : b.dataset.t;
    document.documentElement.dataset.theme = t; localStorage.setItem("tracker-theme", t);
    const ic = $("#themeBtn .ms"); if (ic) ic.textContent = t === "dark" ? "light_mode" : "dark_mode";
    animate(b, { scale: [.9, 1] }, { spring: true, stiffness: 500, damping: 18 });
  }; });

  // section nav
  const links = $$(".snav a");
  links.forEach(a => a.onclick = e => { e.preventDefault(); $(a.getAttribute("href")).scrollIntoView({ behavior: "smooth", block: "start" }); });
  const spy = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) links.forEach(a => a.classList.toggle("on", a.getAttribute("href") === "#" + en.target.id)); }), { rootMargin: "-30% 0px -60% 0px" });
  $$(".form-sections > [id]").forEach(s => spy.observe(s));
</script>
@endpush
