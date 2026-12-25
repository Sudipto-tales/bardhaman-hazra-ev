@extends('admin.layouts.app', ['title' => 'Settings', 'crumb' => 'System'])

@php
    use App\Support\DisplayTime;
    use App\Support\Settings;
    $office = Settings::value('attendance.office');
    $officeOld = old('attendance.office', $office ?? ['lat' => null, 'lng' => null, 'radius_m' => 200]);
    $radius = (int) ($officeOld['radius_m'] ?? 200);
    $emailTo = implode(', ', Settings::value('alerts.email_to') ?? []);
    $totalBytes = array_sum($usage);
    $colors = ['Locations' => 'var(--brand)', 'Visit photos' => 'var(--warn)', 'APKs' => 'var(--text-3)'];
    $gb = fn (int $b) => $b >= 1073741824 ? number_format($b / 1073741824, 1).' GB' : number_format($b / 1048576, $b >= 10485760 ? 0 : 1).' MB';
    $mailer = config('mail.default');
    // text-like input: name, data-k, data-orig, old() value
    $text = function (string $key, string $type = 'text', ?string $current = null) {
        $current ??= (string) Settings::value($key);
        return ['name' => preg_replace('/\.([^.]+)/', '[$1]', $key), 'value' => old($key, $current), 'orig' => $current, 'type' => $type];
    };
@endphp

@push('head')
<style>
  .office-map { position: relative; height: 200px; border-radius: var(--r-md); overflow: hidden; background: #e6ece4; }
  [data-theme="dark"] .office-map { background: #1d2420; }
  .office-map svg { position: absolute; inset: 0; width: 100%; height: 100%; }
  .office-map .pin { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -100%); color: var(--alert-t); }
  .office-map .pin .ms { font-size: 34px; }
  .usage { display: flex; height: 12px; border-radius: 99px; overflow: hidden; background: var(--surface-3); }
  .usage i { display: block; height: 100%; }
  .legend-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
  .savebar { position: fixed; left: 0; right: 0; margin: 0 auto; bottom: 18px; width: min(720px, calc(100vw - 32px)); display: none; }
  .savebar.show { display: flex; }
  .lock { color: var(--text-3); font-size: 18px; }
  .set-row.bad .input { border-color: var(--alert); box-shadow: 0 0 0 4px var(--alert-c); }
</style>
@endpush
@include('admin.partials.form-errors-style')

@section('content')
  <div class="page-head">
    <div class="lead">Settings marked <span class="tag app"><span class="ms" style="font-size:13px">smartphone</span>app</span> are sent to phones; they get them on the next <span class="mono">/me</span> call (within a few minutes). Times are shown in Asia/Kolkata.</div>
    <div class="actions"><button class="btn btn-ghost" id="hist" type="button"><span class="ms">history</span>Change history</button></div>
  </div>
  @if ($errors->any())
    <div class="card mb-3" style="border-color:var(--alert)"><b>Not saved.</b> <span class="faint">Fix the {{ $errors->count() }} marked {{ Str::plural('field', $errors->count()) }} below.</span></div>
  @endif
  <div class="form-layout">
    <nav class="card snav" aria-label="Settings sections">
      <a href="#general" class="on"><span class="ms">tune</span>General</a>
      <a href="#website"><span class="ms">language</span>Website</a>
      <a href="#tracking"><span class="ms">my_location</span>Tracking</a>
      <a href="#attendance"><span class="ms">how_to_reg</span>Attendance & office</a>
      <a href="#alerts"><span class="ms">notifications_active</span>Alerts</a>
      <a href="#retention"><span class="ms">auto_delete</span>Data kept</a>
      <a href="#privacy"><span class="ms">policy</span>Privacy notice</a>
      <a href="#email"><span class="ms">mail</span>Email</a>
      <a href="#security"><span class="ms">shield_lock</span>Security</a>
    </nav>
    <form class="form-sections" id="form" method="POST" action="{{ route('admin.settings.update') }}">
      @csrf @method('PUT')
      <section class="card" id="general">
        <div class="sec-title">General</div><div class="sec-sub">Company details on the admin, app and printed reports.</div>
        <div class="row mt-3" style="gap:16px">
          <span class="icon-circle dark" style="width:64px;height:64px;border-radius:18px"><span class="ms" style="font-size:30px">explore</span></span>
          <div><b>Company logo</b><div class="faint" style="font-size:12.5px">PNG or SVG, square, shown on the login page and PDF reports</div><button type="button" class="btn btn-ghost btn-sm mt-1" disabled title="Not built yet"><span class="ms">upload</span>Change</button></div>
        </div>
        <div class="form-grid mt-3">
          @foreach (['company.name' => 'Company name', 'company.support_phone' => 'Support phone (shown in the app)'] as $k => $l)
            @php $f = $text($k); @endphp
            <div class="field {{ $errors->has($k) ? 'bad' : '' }}"><label>{{ $l }}</label><input class="input" name="{{ $f['name'] }}" data-k="{{ $k }}" data-orig="{{ $f['orig'] }}" value="{{ $f['value'] }}" @disabled(! $canEdit)>@error($k)<span class="err-msg">{{ $message }}</span>@enderror</div>
          @endforeach
          <div class="field"><label>Time zone</label><div class="row"><input class="input" value="Asia/Kolkata (IST, UTC+5:30)" disabled><span class="ms lock" title="Fixed: stored in UTC, shown in IST">lock</span></div></div>
          <div class="field"><label>Date format</label><div class="row"><select class="select" disabled><option>{{ DisplayTime::now()->format('d M Y') }}</option></select><span class="ms lock" title="Fixed for now">lock</span></div></div>
        </div>
      </section>

      <section class="card" id="website">
        <div class="sec-title">Website</div><div class="sec-sub">Contact details and social links shown in the public website footer and contact page. Blank social links keep the design placeholder.</div>
        <div class="form-grid mt-3">
          @foreach (['company.phone' => 'Phone', 'company.email' => 'Email', 'company.social.instagram' => 'Instagram URL', 'company.social.youtube' => 'YouTube URL', 'company.social.facebook' => 'Facebook URL'] as $k => $l)
            @php $f = $text($k); @endphp
            <div class="field {{ $errors->has($k) ? 'bad' : '' }}"><label>{{ $l }}</label><input class="input" name="{{ $f['name'] }}" data-k="{{ $k }}" data-orig="{{ $f['orig'] }}" value="{{ $f['value'] }}" @disabled(! $canEdit)>@error($k)<span class="err-msg">{{ $message }}</span>@enderror</div>
          @endforeach
        </div>
      </section>

      <section class="card" id="tracking">
        <div class="row"><div><div class="sec-title">Tracking <span class="tag app">app</span></div><div class="sec-sub">How often phones record and send location. Lower numbers = better map, more battery.</div></div><span class="spacer"></span>@if ($canEdit)<button type="button" class="btn btn-ghost btn-sm" data-reset="tracking"><span class="ms">restart_alt</span>Defaults</button>@endif</div>
        <div class="mt-2">@include('admin.partials.setting-rows', ['section' => 'tracking'])</div>
      </section>

      <section class="card" id="attendance">
        <div class="sec-title">Attendance & office <span class="tag app">app</span></div><div class="sec-sub">Check-in rules and the Daily page's late / half-day marks. Leave latitude and longitude empty for no office.</div>
        <div class="grid grid-2 mt-3" style="gap:16px;align-items:start">
          <div class="office-map"><svg viewBox="0 0 300 200" aria-hidden="true"><path d="M0 120 Q80 100 150 110 T300 90" stroke="#fff" stroke-width="10" fill="none" opacity=".9"/><path d="M120 0 L140 200" stroke="#fff" stroke-width="7" opacity=".9"/><rect x="20" y="20" width="70" height="60" rx="8" fill="#d5ddd2"/><rect x="180" y="130" width="90" height="50" rx="8" fill="#d5ddd2"/><circle cx="150" cy="100" r="{{ 20 + $radius * .2 }}" id="radC" fill="rgba(47,122,77,.15)" stroke="#2f7a4d" stroke-width="2" stroke-dasharray="5 4"/></svg><span class="pin"><span class="ms fill">location_on</span></span></div>
          <div class="form-grid">
            @foreach (['lat' => 'Office latitude', 'lng' => 'Office longitude'] as $p => $l)
              @php $k = "attendance.office.$p"; @endphp
              <div class="field {{ $errors->has($k) ? 'bad' : '' }}"><label>{{ $l }}</label><input class="input" inputmode="decimal" name="attendance[office][{{ $p }}]" data-k="{{ $k }}" data-orig="{{ $office[$p] ?? '' }}" value="{{ $officeOld[$p] ?? '' }}" @disabled(! $canEdit)>@error($k)<span class="err-msg">{{ $message }}</span>@enderror</div>
            @endforeach
            <div class="field full {{ $errors->has('attendance.office.radius_m') ? 'bad' : '' }}"><label>Check-in radius: <b id="radV">{{ $radius }}</b> m</label><input type="range" min="50" max="1000" step="50" name="attendance[office][radius_m]" data-k="attendance.office.radius_m" data-orig="{{ $office['radius_m'] ?? 200 }}" value="{{ $radius }}" id="rad" style="accent-color:var(--brand)" @disabled(! $canEdit)>@error('attendance.office.radius_m')<span class="err-msg">{{ $message }}</span>@enderror</div>
          </div>
        </div>
        <div class="mt-2">@include('admin.partials.setting-rows', ['section' => 'attendance'])</div>
      </section>

      <section class="card" id="alerts">
        <div class="sec-title">Alerts</div><div class="sec-sub">When the Alerts page and the bell raise an alert.</div>
        <div class="mt-2">@include('admin.partials.setting-rows', ['section' => 'alerts'])</div>
        <div class="field mt-2 {{ $errors->has('alerts.email_to') ? 'bad' : '' }}"><label>Email critical alerts to</label><input class="input" name="alerts[email_to]" data-k="alerts.email_to" data-orig="{{ $emailTo }}" value="{{ old('alerts.email_to', $emailTo) }}" placeholder="Every staff member who can see Alerts" @disabled(! $canEdit)>@error('alerts.email_to')<span class="err-msg">{{ $message }}</span>@enderror<span class="hint">Comma-separated. Critical = GPS off, fake GPS, location permission off, tracking stopped.</span></div>
      </section>

      <section class="card" id="retention">
        <div class="sec-title">Data kept</div><div class="sec-sub">Older data is deleted every night by the scheduler. Daily totals and reports stay.</div>
        <div class="usage mt-3">@foreach ($usage as $kind => $bytes)@if ($totalBytes > 0 && $bytes > 0)<i style="width:{{ round($bytes / $totalBytes * 100, 1) }}%;background:{{ $colors[$kind] }}"></i>@endif @endforeach</div>
        <div class="row wrap mt-2" style="gap:14px;font-size:12.5px">@foreach ($usage as $kind => $bytes)<span class="row" style="gap:6px"><i class="legend-dot" style="background:{{ $colors[$kind] }}"></i>{{ $kind }} {{ $gb($bytes) }}</span>@endforeach<span class="faint">{{ $gb($totalBytes) }} in all (checked hourly)</span></div>
        <div class="mt-2">@include('admin.partials.setting-rows', ['section' => 'retention'])</div>
      </section>

      <section class="card" id="privacy">
        <div class="sec-title">Privacy notice <span class="tag app">app</span></div><div class="sec-sub">Phones show the notice and ask for consent again when the version changes.</div>
        <div class="kv mt-3"><div><span>Current version</span><b id="pv">{{ config('tracker.privacy_version') }}</b></div><div><span>Employees who accepted it</span><b>{{ $consented }} of {{ $activeEmployees }}</b></div><div><span>Public page</span><b><a class="link" href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', route('privacy')) }}</a></b></div></div>
        @if ($canEdit)
        <div class="row mt-2"><button type="button" class="btn btn-ghost" id="bumpPv"><span class="ms">published_with_changes</span>Publish new version</button><span class="faint" style="font-size:12.5px">Do this after you change the notice text.</span></div>
        @endif
      </section>

      <section class="card" id="email">
        <div class="sec-title">Email</div><div class="sec-sub">Password reset links and alert emails.</div>
        <div class="form-grid mt-3">
          @foreach (['mail.from.name' => ['From name', 'text'], 'mail.from.address' => ['From address', 'email']] as $k => [$l, $t])
            @php $f = $text($k); @endphp
            <div class="field {{ $errors->has($k) ? 'bad' : '' }}"><label>{{ $l }}</label><input class="input" type="{{ $t }}" name="{{ $f['name'] }}" data-k="{{ $k }}" data-orig="{{ $f['orig'] }}" value="{{ $f['value'] }}" @disabled(! $canEdit)>@error($k)<span class="err-msg">{{ $message }}</span>@enderror</div>
          @endforeach
        </div>
        <div class="set-row"><div class="l"><b>Mail server</b><span>Set in the server's .env (MAIL_*). Not editable here, it holds a password.</span></div><div class="ctl">
          @if (in_array($mailer, ['log', 'array'], true))<span class="badge warn"><span class="ms">description</span>Log only, nothing is sent</span>
          @else<span class="badge success"><span class="ms">check</span>{{ strtoupper($mailer) }}</span>@endif
          @if ($canEdit)<button type="submit" form="testMailForm" class="btn btn-ghost btn-sm">Send test</button>@endif
        </div></div>
      </section>

      <section class="card" id="security">
        <div class="sec-title">Security</div><div class="sec-sub">Staff sign-in rules.</div>
        <div class="mt-2">@include('admin.partials.setting-rows', ['section' => 'security'])</div>
      </section>
    </form>
  </div>
  <form method="POST" action="{{ route('admin.settings.test-mail') }}" id="testMailForm" hidden>@csrf</form>
  <form method="POST" action="{{ route('admin.settings.privacy') }}" id="privacyForm" hidden>@csrf</form>

  <template id="histTpl"><div class="timeline">
    @forelse ($history as $c)
      <div class="tl-item"><div class="tl-time">{{ DisplayTime::format($c->created_at) }}</div><div class="tl-title">{{ Settings::describe($c) }}</div><div class="tl-sub">{{ $c->user?->name ?? 'System' }}</div></div>
    @empty
      <div class="faint">No changes yet. Every value is the default.</div>
    @endforelse
  </div></template>

  <div class="savebar" id="savebar"><span class="ms">edit_note</span><span><b id="nChg">0</b> unsaved changes</span><span class="faint" style="font-size:12px" id="appNote"></span><span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="discard">Discard</button><button type="submit" form="form" class="btn btn-brand btn-sm" id="save"><span class="ms">check</span>Save</button></div>
@endsection

@push('scripts')
<script>
  const { modal, drawer, animate, $, $$ } = Admin;
  const appSecs = ["tracking", "attendance", "privacy"];
  const cur = i => i.type === "checkbox" ? (i.checked ? "1" : "0") : i.value.trim();

  // change tracking → save bar (orig = saved value from the server)
  const bar = $("#savebar");
  function refresh() {
    let n = 0, app = false;
    $$("[data-k]").forEach(i => {
      const ch = cur(i) !== String(i.dataset.orig ?? "");
      (i.closest(".set-row") || i.closest(".field"))?.classList.toggle("changed", ch);
      if (ch) { n++; if (appSecs.includes(i.closest("section").id)) app = true; }
    });
    $("#nChg").textContent = n;
    $("#appNote").textContent = app ? "Phones get it within a few minutes" : "";
    const was = bar.classList.contains("show");
    bar.classList.toggle("show", n > 0);
    if (n && !was) animate(bar, { opacity: [0, 1], y: [30, 0] }, { spring: true, stiffness: 380, damping: 26 });
  }
  $("#form").addEventListener("input", refresh);
  $("#form").addEventListener("change", refresh);
  const setVal = (i, v) => { i.type === "checkbox" ? i.checked = v === "1" : i.value = v; };
  $("#discard").onclick = () => { $$("[data-k]").forEach(i => setVal(i, String(i.dataset.orig ?? ""))); syncRadius(); refresh(); };
  $$("[data-reset]").forEach(b => b.onclick = () => { $$(`#${b.dataset.reset} [data-default]`).forEach(i => setVal(i, i.dataset.default)); refresh(); });

  // office radius
  function syncRadius() { const v = $("#rad").value; $("#radV").textContent = v; $("#radC").setAttribute("r", 20 + v * .2); }
  $("#rad").addEventListener("input", syncRadius);

  $("#bumpPv")?.addEventListener("click", () => modal({ title: "Publish a new privacy notice version?", ok: "Publish", body: "Every employee sees the notice on their next app open and must accept it before tracking continues.", onOk: () => $("#privacyForm").submit() }));
  $("#hist").onclick = () => drawer({ title: "Change history", sub: "Who changed which setting (last 50)", body: $("#histTpl").innerHTML });

  // section nav
  const links = $$(".snav a");
  links.forEach(a => a.onclick = e => { e.preventDefault(); $(a.getAttribute("href")).scrollIntoView({ behavior: "smooth", block: "start" }); });
  const spy = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) links.forEach(a => a.classList.toggle("on", a.getAttribute("href") === "#" + en.target.id)); }), { rootMargin: "-30% 0px -60% 0px" });
  $$(".form-sections > [id]").forEach(s => spy.observe(s));

  refresh();   // after a failed save the old() values differ → bar shows
</script>
@endpush
