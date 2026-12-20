@extends('admin.layouts.app', ['title' => $employee->name, 'crumb' => 'People / Field employees', 'navActive' => 'admin.employees.index'])

@php
    use App\Http\Controllers\Admin\EmployeeController as EC;
    use App\Support\DisplayTime;
    use App\Support\Money;
    $e = $employee;
    $tab = in_array(request('tab'), ['today', 'visits', 'phone']) ? request('tab') : (request()->has('vpage') ? 'visits' : 'today');
    $canEdit = auth()->user()->can('update', $e);
@endphp

@push('head')
<style>
  .hero { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
  .hero h2 { font-size: 24px; }
  .hero .meta { display: flex; gap: 18px; flex-wrap: wrap; color: var(--text-2); font-size: 13px; margin-top: 6px; }
  .hero .meta span { display: inline-flex; align-items: center; gap: 5px; }
  .hero .meta .ms { font-size: 17px; }
  .kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
  .kpi { background: var(--surface-2); border-radius: 16px; padding: 14px 16px; }
  .kpi .v { font-size: 22px; font-weight: 700; font-variant-numeric: tabular-nums; }
  .kpi .l { font-size: 12px; color: var(--text-2); }
  @media (max-width: 720px) { .kpis { grid-template-columns: repeat(2, 1fr); } }
</style>
@endpush

@section('content')
<div data-tabs-scope>
  @include('admin.partials.temp-password')

  <div class="card sage mt-3" id="hero"><div class="hero">
    @include('admin.partials.av', ['u' => $e, 'size' => 'xl'])
    <div>
      <div class="row wrap" style="gap:10px"><h2>{{ $e->name }}</h2>@if ($e->is_active)<span class="badge success"><span class="ms">check_circle</span>Active</span>@else<span class="badge neutral"><span class="ms">block</span>Inactive</span>@endif</div>
      <div class="meta">
        @if ($e->employee_code)<span><span class="ms">badge</span>{{ $e->employee_code }}</span>@endif
        <span><span class="ms">call</span>{{ $e->phone }}</span>
        <span><span class="ms">schedule</span>Duty {{ substr($e->duty_start, 0, 5) }} – {{ substr($e->duty_end, 0, 5) }}</span>
        <span><span class="ms">event</span>Joined {{ DisplayTime::format($e->created_at, 'd M Y') }}</span>
      </div>
    </div>
    <div class="row" style="margin-left:auto">
      @if (Route::has('admin.live-map'))<a class="btn btn-ghost" href="{{ route('admin.live-map') }}"><span class="ms">map</span>On map</a>@endif
      @if ($canEdit)<button class="btn btn-ink" type="button" id="editBtn"><span class="ms">edit</span>Edit</button>@endif
    </div>
  </div></div>

  <div class="row" style="margin:22px 0 16px">
    <div class="tabs">
      <button class="tab {{ $tab === 'today' ? 'on' : '' }}" data-tab="today">Today</button>
      <button class="tab {{ $tab === 'visits' ? 'on' : '' }}" data-tab="visits">Visits</button>
      <button class="tab {{ $tab === 'phone' ? 'on' : '' }}" data-tab="phone">Phone</button>
    </div>
    <span class="spacer"></span>
    <form method="GET"><input type="date" class="input" name="date" value="{{ $day->toDateString() }}" max="{{ DisplayTime::now()->toDateString() }}" aria-label="Day" onchange="this.form.submit()"></form>
  </div>

  <div data-panel="today" @if ($tab !== 'today') hidden @endif>
    <div class="grid grid-side">
      <div class="stack">
        <div class="card">
          <div class="card-head"><div><div class="title">Day summary</div><div class="sub">From GPS points after filtering · updates every 30 min</div></div></div>
          <div class="kpis" id="kpis">
            @foreach ([
                ['Distance', $summary ? number_format($summary->distance_m / 1000, 1).' km' : '—'],
                ['Moving', $summary ? EC::duration($summary->moving_sec) : '—'],
                ['Stopped', $summary ? EC::duration($summary->stopped_sec) : '—'],
                ['Stops', $summary?->stop_count ?? '—'],
                ['Longest stop', $summary ? EC::duration($summary->longest_stop_sec) : '—'],
                ['Visits', $visitsToday],
            ] as [$l, $v])
              <div class="kpi"><div class="v">{{ $v }}</div><div class="l">{{ $l }}</div></div>
            @endforeach
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><div><div class="title">Activity timeline</div><div class="sub">Stops are named by visit reports</div></div></div>
        <div class="timeline" id="tl">
          @forelse ($timeline as $t)
            <div class="tl-item {{ $t['class'] }}"><span class="tl-ic"><span class="ms">{{ $t['icon'] }}</span></span><div class="tl-time">{{ $t['time'] }}</div><div class="tl-title">{{ $t['title'] }}</div><div class="tl-sub">{{ $t['sub'] }}</div></div>
          @empty
            <div class="empty"><span class="ms">event_busy</span>Nothing recorded on {{ $day->format('d M Y') }}.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  <div data-panel="visits" @if ($tab !== 'visits') hidden @endif>
    <x-admin.table id="vt" :paginator="$visits" empty="No visit reports yet."
      :columns="[['label' => '#'], ['label' => 'Store'], ['label' => 'When'], ['label' => 'Outcome'], ['label' => 'Deal', 'align' => 'r'], ['label' => 'Rating']]">
      @foreach ($visits as $v)
        @php $o = config("admin.outcomes.{$v->outcome}", [$v->outcome, 'neutral', 'circle']); @endphp
        <tr @if (Route::has('admin.visits.show')) class="clickable" data-href="{{ route('admin.visits.show', $v) }}" @endif>
          <td><span class="faint">#{{ $v->id }}</span></td>
          <td><b>{{ $v->customer?->name }}</b></td>
          <td>{{ DisplayTime::format($v->submitted_at, 'd M, H:i') }}</td>
          <td><span class="badge {{ $o[1] }}"><span class="ms">{{ $o[2] }}</span>{{ $o[0] }}</span></td>
          <td class="r">{{ $v->total_amount > 0 ? Money::inr($v->total_amount) : '—' }}</td>
          <td>@if ($v->rating)<span class="stars" aria-label="{{ $v->rating }} of 5 stars">{{ str_repeat('★', $v->rating) }}<span class="off">{{ str_repeat('★', 5 - $v->rating) }}</span></span>@else<span class="faint">—</span>@endif</td>
        </tr>
      @endforeach
    </x-admin.table>
  </div>

  <div data-panel="phone" @if ($tab !== 'phone') hidden @endif>
    <div class="grid grid-2">
      <div class="card"><div class="card-head"><div><div class="title">Device</div><div class="sub">From the last heartbeat</div></div></div>
        <div class="kv" id="device">
          <div><span>Battery</span><b>@include('admin.partials.battery', ['b' => $e->last_battery])</b></div>
          <div><span>Last heartbeat</span><b>{{ $e->last_seen_at?->diffForHumans() ?? 'Never' }}</b></div>
          <div><span>Last position</span><b>@if ($e->last_lat)<a class="link" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $e->last_lat }}&mlon={{ $e->last_lng }}#map=17/{{ $e->last_lat }}/{{ $e->last_lng }}">Open map</a>@else — @endif</b></div>
          <div><span>Signed in on the app</span><b>{{ $tokens ? 'Yes' : 'No' }}</b></div>
          <div><span>Consent</span><b>{{ $e->consent_version ? 'v'.$e->consent_version.' · '.DisplayTime::format($e->consented_at, 'd M Y') : 'Not yet' }}</b></div>
        </div>
      </div>
      <div class="card"><div class="card-head"><div><div class="title">Account</div></div></div>
        <div class="rows">
          @if ($canEdit)
          <div class="lrow"><span class="icon-circle"><span class="ms">lock_reset</span></span><div><div class="t">Reset password</div><div class="s">Gives a new temporary password</div></div><div class="end"><button class="btn btn-ghost btn-sm" type="button" id="resetPw">Reset</button></div></div>
          <div class="lrow"><span class="icon-circle"><span class="ms">logout</span></span><div><div class="t">Sign out of the app</div><div class="s">Revokes the app's token</div></div><div class="end"><form method="POST" action="{{ route('admin.employees.sign-out', $e) }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Sign out</button></form></div></div>
          @if ($e->is_active)
          <div class="lrow"><span class="icon-circle" style="color:var(--alert-t)"><span class="ms">person_off</span></span><div><div class="t">Deactivate</div><div class="s">Stops login; data purged after 12 months</div></div><div class="end"><button class="btn btn-danger btn-sm" type="button" id="deact">Deactivate</button></div></div>
          @else
          <div class="lrow"><span class="icon-circle"><span class="ms">person_check</span></span><div><div class="t">Activate</div><div class="s">They can sign in again</div></div><div class="end"><form method="POST" action="{{ route('admin.employees.active', $e) }}">@csrf @method('PUT')<input type="hidden" name="is_active" value="1"><button class="btn btn-ghost btn-sm" type="submit">Activate</button></form></div></div>
          @endif
          @else
          <div class="lrow"><span class="icon-circle"><span class="ms">lock</span></span><div><div class="t">View only</div><div class="s">Your role can't change employees</div></div></div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

@if ($canEdit)
  @include('admin.employees._form', ['employee' => $e])
  <form method="POST" action="{{ route('admin.employees.reset-password', $e) }}" id="resetForm" hidden>@csrf</form>
  <form method="POST" action="{{ route('admin.employees.active', $e) }}" id="deactForm" hidden>@csrf @method('PUT')<input type="hidden" name="is_active" value="0"></form>
@endif
@endsection

@push('scripts')
<script>
  const { drawer, modal, $ } = Admin;
  document.addEventListener("click", ev => { const tr = ev.target.closest("tr[data-href]"); if (tr && !ev.target.closest("button,a,input")) location.href = tr.dataset.href; });
  const name = @json($e->name);
  const edit = () => drawer({ title: "Edit " + Admin.esc(name), sub: @json($e->phone), body: $("#empForm").innerHTML,
    foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="ef"><span class="ms">check</span>Save</button>` });
  const eb = $("#editBtn");
  if (eb) {
    eb.onclick = edit;
    if (@json($errors->any())) document.addEventListener("admin:ready", () => setTimeout(edit, 400));
    $("#resetPw").onclick = () => modal({ title: "Reset password?", body: `${Admin.esc(name)} will be signed out and must use a new temporary password.`, ok: "Reset", onOk: () => $("#resetForm").submit() });
    const d = $("#deact");
    if (d) d.onclick = () => modal({ title: "Deactivate employee?", body: "They can't sign in any more. Tracking history stays for 12 months, then it's purged.", ok: "Deactivate", danger: true, onOk: () => $("#deactForm").submit() });
  }
</script>
@endpush
