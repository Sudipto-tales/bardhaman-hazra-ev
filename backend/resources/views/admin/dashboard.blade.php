@extends('admin.layouts.app', ['title' => 'Dashboard', 'crumb' => 'Overview'])

{{-- index.html. Every card shows only when the role can see its data. Numbers count up via admin.js data-count. --}}
@php
    use App\Support\DisplayTime;
    use App\Support\Money;
    use App\Tracking\LiveBoard;
    $statusIcon = ['moving' => 'navigation', 'stopped' => 'pause_circle', 'offline' => 'cloud_off', 'alert' => 'error', 'offduty' => 'bedtime'];
    $badge = fn (array $r) => '<span class="badge '.LiveBoard::kind($r).'"><span class="ms" aria-hidden="true">'.$statusIcon[LiveBoard::kind($r)].'</span>'.e($r['alert'] ?: $r['label']).'</span>';
    $av = fn (array $r, string $size = 'sm') => '<span class="av '.$size.'" style="background:'.e($r['color']).'" aria-hidden="true">'.e($r['initials']).'</span>';
@endphp

@push('head')
<style>
  /* Dashboard (index.html page styles, 18h §6 layout) */
  .dash { display: flex; flex-direction: column; gap: 18px; }
  .dash-row { display: flex; flex-wrap: wrap; gap: 18px; align-items: stretch; }
  .dash-row:empty { display: none; }
  .dash-row > * { flex: 1 1 var(--b, 320px); min-width: 0; }
  .w-xs { --b: 190px; } .w-s { --b: 270px; } .w-m { --b: 340px; } .w-l { --b: 440px; }
  .dash .card { display: flex; flex-direction: column; container-type: inline-size; overflow: hidden; }
  .dash .push-end { margin-top: auto; }
  .dash .card:hover { box-shadow: var(--sh-hover); transform: translateY(-3px); }
  .dash .stat-value { overflow-wrap: anywhere; }
  .dash .stat-value.money, .dash .stat-value.text { font-size: clamp(20px, 11cqi, 28px); line-height: 1.15; }
  .dash .stat-value.text { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .tile { padding: 18px 20px; }
  .tile .stat-label { margin-top: auto; }
  .tile-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 14px; }
  .tile-top .masked, .tile-top .faint { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .lrow-txt { min-width: 0; }
  .lrow-txt .t, .lrow-txt .s { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .scroll-list { max-height: 252px; overflow-y: auto; overscroll-behavior: contain; padding-right: 2px; }
  .team-list { max-height: 312px; }
  .kv > div b { white-space: nowrap; }
  .kv > div span:first-child { min-width: 0; }
  .snap { display: flex; gap: 18px; align-items: flex-start; }
  .snap-h { flex: 0 0 120px; }
  .snap-h .title { font-size: 18px; line-height: 1.15; }
  .snap .kv { flex: 1; min-width: 0; }
  @container (max-width: 420px) { .snap { flex-direction: column; gap: 12px; } .snap-h { flex: none; } }
  .stat-chart { display: flex; align-items: flex-end; gap: 14px; }
  .stat-chart .sc-num { flex: none; }
  .stat-chart .sc-chart { flex: 1; min-width: 0; }
  @container (max-width: 360px) { .stat-chart { flex-direction: column; align-items: stretch; } }
  .greet { border-radius: 999px; padding: 14px 18px 14px 14px; display: flex; flex-direction: row !important; align-items: center; gap: 14px; }
  .greet .t { font-family: var(--font-head); font-weight: 700; font-size: 16px; }
  .cta { border-radius: 999px; padding: 12px 12px 12px 18px; display: flex; flex-direction: row !important; align-items: center; gap: 12px; }
  .cta .t { font-weight: 700; }
  @container (max-width: 300px) { .cta { flex-wrap: wrap; border-radius: var(--r-lg); } .cta .btn { margin-left: 0 !important; } }
  .duo { display: flex; flex-direction: column; gap: 18px; container-type: inline-size; }
  .duo > .card { flex: 1; }
  .live-card .big { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; margin: 18px 0 14px; }
  .live-card .lrow { background: rgba(255,255,255,.55); }
  [data-theme="dark"] .live-card .lrow { background: rgba(255,255,255,.04); }
  .status-split { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-bottom: 14px; }
  @container (max-width: 340px) { .status-split { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  .status-split > div { background: rgba(255,255,255,.6); border-radius: 14px; padding: 10px; min-width: 0; }
  [data-theme="dark"] .status-split > div { background: rgba(255,255,255,.04); }
  .status-split b { display: block; font-size: 20px; font-variant-numeric: tabular-nums; }
  .status-split span { font-size: 11.5px; display: inline-flex; gap: 4px; align-items: center; font-weight: 600; }
  .status-split .ms { font-size: 14px; }
  .dash .card-head { gap: 10px; }
  .dash .card-head > div:first-child { min-width: 0; }
  @media (max-width: 720px) {
    .dash, .dash-row { gap: 12px; }
    .w-xs { --b: 150px; } .w-s, .w-m, .w-l { --b: 100%; }
    .tile { padding: 16px; }
  }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div>
      <div class="lead" id="today">{{ DisplayTime::now()->format('l j F Y') }} · Asia/Kolkata</div>
      <span class="updated"><span class="live-dot"></span>Updated <b id="updAt">{{ DisplayTime::now()->format('H:i') }}</b></span>
    </div>
  </div>

  {{--
    Layout (18h §6): wrapping rows instead of a fixed 12-column bento. Each card has a basis width (w-xs … w-l)
    and grows to fill its line, so cards a role can't see leave no holes. Cards are size containers, so their
    insides reflow by the card's own width (container queries below), not the screen's.
  --}}
  <div class="dash">
    {{-- KPI tiles --}}
    <div class="dash-row">
      @if ($employees)
      <div class="card mint w-xs tile">
        <div class="tile-top"><span class="masked">•••• {{ $employees['active'] }} staff</span><span class="icon-circle dark"><span class="ms">groups</span></span></div>
        <div class="stat-label">On duty now</div>
        <div class="stat-value" data-count="{{ $employees['on_duty'] }}">{{ $employees['on_duty'] }}</div>
        <div class="stat-cap">of {{ $employees['active'] }} field employees</div>
      </div>
      @endif

      @if ($distance)
      <div class="card mint w-xs tile">
        <div class="tile-top"><span class="icon-circle"><span class="ms">route</span></span><span class="faint" style="font-size:12px">every 5 min</span></div>
        <div class="stat-label">Team distance</div>
        <div class="stat-value"><span data-count="{{ $distance['today'] }}" data-dec="1">{{ number_format($distance['today'], 1) }}</span><span class="unit">km</span></div>
        <div class="stat-cap">today, all employees</div>
      </div>
      @endif

      @if ($attendance)
      <div class="card mint w-xs tile">
        <div class="tile-top"><span class="icon-circle"><span class="ms">schedule</span></span>@if ($attendance['leave'])<span class="faint" style="font-size:12px">{{ $attendance['leave'] }} on leave</span>@endif</div>
        <div class="stat-label">Late check-ins</div>
        <div class="stat-value"><span data-count="{{ $attendance['late'] }}">{{ $attendance['late'] }}</span> <span class="unit">{{ str('person')->plural($attendance['late']) }}</span></div>
        <div class="stat-cap">more than {{ $attendance['grace'] }} min after duty start</div>
      </div>
      @endif

      @if ($holiday)
      <div class="card sage w-xs tile">
        <div class="tile-top"><span class="icon-circle"><span class="ms">beach_access</span></span><a class="more-btn" href="{{ route('admin.holidays.index') }}" aria-label="Holidays"><span class="ms">more_horiz</span></a></div>
        <div class="stat-label">Next holiday</div>
        <div class="stat-value text" title="{{ $holiday['reason'] }}">{{ $holiday['reason'] }}</div>
        <div class="stat-cap">{{ $holiday['date']->format('D, j M') }} · {{ $holiday['in'] === 0 ? 'today' : $holiday['in'].' '.str('day')->plural($holiday['in']) }}</div>
      </div>
      @endif

      @if ($visits)
      <div class="card lilac-r w-s tile">
        <div class="tile-top"><span class="stat-label" style="margin:0">Collected today</span><div id="donut"></div></div>
        <div class="stat-value money" title="{{ Money::inr($visits['paid']) }}">{{ Money::inr($visits['paid']) }}</div>
        <div class="legend mt-1" style="flex-direction:row;flex-wrap:wrap;gap:4px 14px"><span><i></i>Paid {{ $visits['paid_pct'] }}%</span><span><i class="l2"></i>Pending {{ $visits['value'] > 0 ? 100 - $visits['paid_pct'] : 0 }}%</span></div>
      </div>
      @endif
    </div>

    {{-- Today --}}
    <div class="dash-row">
      @if ($visits)
      <div class="card w-m">
        <div class="snap">
          <div class="snap-h"><div class="title">Snapshot at a glance</div><div class="sub mt-1">Sales from visit reports, today.</div></div>
          <div class="kv">
            <div><span>Visits</span><b>{{ $visits['today'] }}</b></div>
            <div><span>Change from yesterday</span><b class="trend">{{ $visits['change'] === null ? '—' : ($visits['change'] >= 0 ? '+' : '−').abs($visits['change']).'%' }}</b></div>
            <div><span>Deal value</span><b>{{ Money::inr($visits['value']) }}</b></div>
            <div><span>Pending payment</span><b>{{ Money::inr($visits['pending']) }}</b></div>
          </div>
        </div>
      </div>
      @endif

      @if ($live)
      <div class="card lilac w-m live-card">
        <div class="card-head" style="margin:0">
          <div><div class="title">Live status</div><div class="sub">Needs attention first</div></div>
          @if (Route::has('admin.live-map') && $user->can('ViewAny:LiveMap'))<div class="right"><a class="icon-circle dark" href="{{ route('admin.live-map') }}" aria-label="Open live map"><span class="ms">near_me</span></a></div>@endif
        </div>
        <div class="big">
          <div>
            <div class="stat-label">Alerts open now</div>
            <div class="stat-value xl" data-count="{{ $live['open'] }}">{{ $live['open'] }}</div>
          </div>
          @if ($live['diff'] !== 0)<span class="pill pill-dark" style="margin-left:auto"><span class="ms">{{ $live['diff'] < 0 ? 'trending_down' : 'trending_up' }}</span>{{ $live['diff'] < 0 ? '−' : '+' }}{{ abs($live['diff']) }} vs yesterday</span>@endif
        </div>
        <div class="status-split" id="split">
          @foreach (['moving' => 'Moving', 'stopped' => 'Stopped', 'offline' => 'Offline', 'alert' => 'Alert'] as $k => $l)
            <div><b data-count="{{ $live['split'][$k] }}">{{ $live['split'][$k] }}</b><span style="color:var(--{{ $k }}-t)"><span class="ms fill">{{ $statusIcon[$k] }}</span>{{ $l }}</span></div>
          @endforeach
        </div>
        <div class="rows scroll-list" id="attention">
          @forelse ($live['attention'] as $r)
            <div class="lrow">{!! $av($r) !!}<div class="lrow-txt"><div class="t">{{ $r['name'] }}</div><div class="s">{{ $r['age_min'] !== null ? 'last point '.$r['age_min'].' min ago' : '' }}</div></div><div class="end">{!! $badge($r) !!}</div></div>
          @empty
            <div class="faint" style="font-size:13px;padding:8px 2px">Nobody needs attention right now.</div>
          @endforelse
        </div>
      </div>
      @endif

      @if ($attendance)
      <div class="card w-s">
        <div class="card-head">
          <div><div class="title">Attendance today</div>
            <div class="legend mt-1"><span><i></i>Checked in <b>{{ $attendance['pct'] }}%</b></span><span><i class="l2"></i>{{ $attendance['present'] }} of {{ $attendance['expected'] }} expected</span></div>
          </div>
          @if (Route::has('admin.attendance.daily'))<div class="right"><a class="pill" href="{{ route('admin.attendance.daily') }}">Daily <span class="ms">chevron_right</span></a></div>@endif
        </div>
        <div id="gauge" class="push-end"></div>
      </div>
      @endif
    </div>

    {{-- Trends --}}
    <div class="dash-row">
      @if ($distance)
      <div class="card w-m">
        <div class="card-head" style="margin-bottom:4px">
          <div><div class="title">Distance overview</div><div class="sub">Team km, last 14 days</div></div>
          <div class="right"><a class="more-btn" href="{{ route('admin.reports.distance') }}" aria-label="Distance & time report"><span class="ms">open_in_new</span></a></div>
        </div>
        <div class="stat-chart push-end">
          <div class="sc-num">
            <div class="row" style="gap:6px;align-items:baseline;flex-wrap:wrap"><span class="stat-value"><span data-count="{{ $distance['today'] }}" data-dec="1">{{ number_format($distance['today'], 1) }}</span><span class="unit">km</span></span>@if ($distance['change'] !== null)<span class="trend"><span class="ms">{{ $distance['change'] >= 0 ? 'arrow_upward' : 'arrow_downward' }}</span>{{ abs($distance['change']) }}%</span>@endif</div>
            <div class="stat-cap mt-1">vs. same day last week</div>
          </div>
          <div id="candles" class="sc-chart"></div>
        </div>
      </div>
      @endif

      @if ($visits)
      <div class="card mint w-m">
        <div class="card-head" style="margin-bottom:0">
          <div><div class="title">Visits this week</div><div class="sub">All employees</div></div>
          <div class="right"><a class="pill" href="{{ route('admin.visits.index', ['period' => '7d']) }}">Visits <span class="ms">chevron_right</span></a></div>
        </div>
        <div class="stat-chart push-end">
          <div class="sc-num"><div class="stat-value" data-count="{{ $visits['week'] }}">{{ $visits['week'] }}</div><div class="stat-cap">since Monday @if ($visits['week_change'] !== null) · {{ $visits['week_change'] >= 0 ? '↑' : '↓' }} {{ abs($visits['week_change']) }}%@endif</div></div>
          <div id="visitBars" class="sc-chart"></div>
        </div>
      </div>

      <div class="card w-l">
        <div class="card-head" style="margin-bottom:6px">
          <div><div class="title">Order value</div><div class="sub">12-month activity (₹ lakh)</div></div>
          <div class="right"><span class="stat-value" style="font-size:22px">{{ number_format($visits['year_value'] / 100000, 1) }}L</span></div>
        </div>
        <div id="orderLine" class="push-end"></div>
      </div>
      @endif
    </div>

    {{-- People --}}
    <div class="dash-row">
      @if ($team !== null)
      <div class="card w-l">
        <div class="card-head">
          <div><div class="title">Field team</div><div class="sub">Employees currently on duty</div></div>
          @if ($user->can('viewAny', App\Models\Employee::class))<div class="right"><a class="more-btn" href="{{ route('admin.employees.index') }}" aria-label="All employees"><span class="ms">add_circle</span></a></div>@endif
        </div>
        <div class="rows scroll-list team-list" id="team">
          @forelse ($team as $r)
            <a class="lrow" href="{{ route('admin.employees.show', $r['id']) }}">
              <span class="icon-circle" style="border:0;background:var(--surface)">{!! $av($r) !!}</span>
              <div class="lrow-txt"><div class="t">{{ $r['name'] }}</div><div class="s">{{ $r['alert'] ?: $r['label'] }}</div></div>
              <div class="end"><span class="dot-online {{ LiveBoard::kind($r) === 'offline' ? 'off' : '' }}">{{ LiveBoard::kind($r) === 'offline' ? 'Offline' : ($r['status'] === 'on_break' ? 'On break' : 'Online') }}</span></div>
            </a>
          @empty
            <div class="faint" style="font-size:13px;padding:8px 2px">Nobody is on duty right now.</div>
          @endforelse
        </div>
      </div>
      @endif

      <div class="duo w-s">
        <div class="card greet">
          @include('admin.partials.av', ['u' => $user, 'size' => ''])
          <div class="lrow-txt"><div class="t" id="hello">{{ $greeting }}, {{ str($user->name)->before(' ') }}!</div><div class="faint" style="font-size:12.5px">{{ $note }}</div></div>
        </div>
        @if ($user->can('create', App\Models\Employee::class))
        <div class="card lilac cta">
          <span class="icon-circle" style="background:transparent"><span class="ms">person_add</span></span>
          <div class="lrow-txt"><div class="t">Add an employee</div><div class="faint" style="font-size:12px">Temp password, app login</div></div>
          <a class="btn btn-ink btn-sm" style="margin-left:auto" href="{{ route('admin.employees.index') }}#new">Get started</a>
        </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  const { charts, $ } = Admin;
  const zeroMax = vals => Math.max(...vals) > 0 ? undefined : 1;   // all-zero data: avoid dividing by 0
  @if ($attendance)
  charts.gauge($("#gauge"), {{ $attendance['pct'] }});
  @endif
  @if ($distance)
  charts.candles($("#candles"), @json($distance['candles']));
  @endif
  @if ($visits)
  charts.line($("#orderLine"), { labels: @json($visits['months']), values: @json($visits['order_value']), max: zeroMax(@json($visits['order_value'])), height: 200, ticks: 3, labelEvery: 3, fmt: v => "₹" + v + " L", tickFmt: v => v + "L" });
  charts.bars($("#visitBars"), { data: @json($visits['week_bars']), max: zeroMax(@json(array_column($visits['week_bars'], 'v'))), height: 150, barWidth: 26, cap: true, fmt: v => v + " visits" });
  charts.donut($("#donut"), {{ $visits['paid_pct'] }}, { size: 78, stroke: 13 });
  @endif
</script>
@endpush
