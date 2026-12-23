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

@section('content')
  <div class="page-head">
    <div>
      <div class="lead" id="today">{{ DisplayTime::now()->format('l j F Y') }} · Asia/Kolkata</div>
      <span class="updated"><span class="live-dot"></span>Updated <b id="updAt">{{ DisplayTime::now()->format('H:i') }}</b></span>
    </div>
  </div>

  <section class="bento">
    {{-- Row 1 --}}
    @if ($employees)
    <div class="card mint c-2">
      <div class="tile-top"><span class="masked">•••• {{ $employees['active'] }} staff</span><span class="icon-circle dark"><span class="ms">groups</span></span></div>
      <div class="stat-label">On duty now</div>
      <div class="stat-value" data-count="{{ $employees['on_duty'] }}">{{ $employees['on_duty'] }}</div>
      <div class="stat-cap">of {{ $employees['active'] }} field employees</div>
    </div>
    @endif

    @if ($distance)
    <div class="card mint c-2">
      <div class="tile-top"><span class="icon-circle"><span class="ms">route</span></span><span class="faint" style="font-size:12px">updated every 5 min</span></div>
      <div class="stat-label">Team distance</div>
      <div class="stat-value"><span data-count="{{ $distance['today'] }}" data-dec="1">{{ number_format($distance['today'], 1) }}</span><span class="unit">km</span></div>
      <div class="stat-cap">today, all employees</div>
    </div>
    @endif

    @if ($visits)
    <div class="card c-4">
      <div class="row" style="align-items:flex-start;gap:18px">
        <div style="min-width:110px">
          <div class="card-head" style="margin:0"><div><div class="title" style="font-size:18px;line-height:1.15">Snapshot<br>at a Glance</div><div class="sub mt-1">Sales from visit reports, today.</div></div></div>
        </div>
        <div class="kv" style="flex:1">
          <div><span>Visits</span><b>{{ $visits['today'] }}</b></div>
          <div><span>Change from yesterday</span><b class="trend">{{ $visits['change'] === null ? '—' : ($visits['change'] >= 0 ? '+' : '−').abs($visits['change']).'%' }}</b></div>
          <div><span>Deal value</span><b>{{ Money::inr($visits['value']) }}</b></div>
          <div><span>Pending payment</span><b>{{ Money::inr($visits['pending']) }}</b></div>
        </div>
      </div>
    </div>
    @endif

    @if ($live)
    <div class="card lilac c-4 r-2 live-card">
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
      <div class="rows" id="attention">
        @forelse ($live['attention'] as $r)
          <div class="lrow">{!! $av($r) !!}<div><div class="t">{{ $r['name'] }}</div><div class="s">{{ $r['age_min'] !== null ? 'last point '.$r['age_min'].' min ago' : '' }}</div></div><div class="end">{!! $badge($r) !!}</div></div>
        @empty
          <div class="faint" style="font-size:13px;padding:8px 2px">Nobody needs attention right now.</div>
        @endforelse
      </div>
    </div>
    @endif

    {{-- Row 2 --}}
    @if ($attendance)
    <div class="card c-4">
      <div class="card-head">
        <div><div class="title">Attendance today</div>
          <div class="legend mt-1"><span><i></i>Checked in <b>{{ $attendance['pct'] }}%</b></span><span><i class="l2"></i>{{ $attendance['present'] }} of {{ $attendance['expected'] }} expected</span></div>
        </div>
        @if (Route::has('admin.attendance.daily'))<div class="right"><a class="pill" href="{{ route('admin.attendance.daily') }}">Daily page <span class="ms">chevron_right</span></a></div>@endif
      </div>
      <div id="gauge"></div>
    </div>
    @endif

    @if ($distance)
    <div class="card c-4">
      <div class="card-head" style="margin-bottom:4px">
        <div><div class="title">Distance overview</div><div class="sub">Team km, last 14 days</div></div>
        <div class="right"><a class="more-btn" href="{{ route('admin.reports.distance') }}" aria-label="Distance & time report"><span class="ms">open_in_new</span></a></div>
      </div>
      <div class="row" style="align-items:flex-end">
        <div>
          <div class="row" style="gap:6px;align-items:baseline"><span class="stat-value"><span data-count="{{ $distance['today'] }}" data-dec="1">{{ number_format($distance['today'], 1) }}</span></span>@if ($distance['change'] !== null)<span class="trend"><span class="ms">{{ $distance['change'] >= 0 ? 'arrow_upward' : 'arrow_downward' }}</span>{{ abs($distance['change']) }}%</span>@endif</div>
          <div class="stat-cap mt-2">vs. same day last week</div>
        </div>
        <div id="candles" style="flex:1;min-width:0;margin-left:8px"></div>
      </div>
    </div>
    @endif

    {{-- Row 3 --}}
    @if ($holiday)
    <div class="card sage c-2">
      <div class="tile-top"><span class="icon-circle"><span class="ms">beach_access</span></span><a class="more-btn" href="{{ route('admin.holidays.index') }}" aria-label="Holidays"><span class="ms">more_horiz</span></a></div>
      <div class="stat-label">Next holiday</div>
      <div class="stat-value" style="font-size:24px">{{ $holiday['reason'] }}</div>
      <div class="stat-cap">{{ $holiday['date']->format('D, j M') }} · {{ $holiday['in'] === 0 ? 'today' : $holiday['in'].' '.str('day')->plural($holiday['in']) }}</div>
    </div>
    @endif

    @if ($team !== null)
    <div class="card c-4 r-2">
      <div class="card-head">
        <div><div class="title">Field team</div><div class="sub">Employees currently on duty</div></div>
        @if ($user->can('viewAny', App\Models\Employee::class))<div class="right"><a class="more-btn" href="{{ route('admin.employees.index') }}" aria-label="All employees"><span class="ms">add_circle</span></a></div>@endif
      </div>
      <div class="rows" id="team">
        @forelse ($team as $r)
          <a class="lrow" href="{{ route('admin.employees.show', $r['id']) }}">
            <span class="icon-circle" style="border:0;background:var(--surface)">{!! $av($r) !!}</span>
            <div><div class="t">{{ $r['name'] }}</div><div class="s">{{ $r['alert'] ?: $r['label'] }}</div></div>
            <div class="end"><span class="dot-online {{ LiveBoard::kind($r) === 'offline' ? 'off' : '' }}">{{ LiveBoard::kind($r) === 'offline' ? 'Offline' : ($r['status'] === 'on_break' ? 'On break' : 'Online') }}</span></div>
          </a>
        @empty
          <div class="faint" style="font-size:13px;padding:8px 2px">Nobody is on duty right now.</div>
        @endforelse
      </div>
    </div>
    @endif

    <div class="duo c-3">
      <div class="card greet">
        @include('admin.partials.av', ['u' => $user, 'size' => ''])
        <div><div class="t" id="hello">{{ $greeting }}, {{ str($user->name)->before(' ') }}!</div><div class="faint" style="font-size:12.5px">{{ $note }}</div></div>
      </div>
      @if ($user->can('create', App\Models\Employee::class))
      <div class="card lilac cta">
        <span class="icon-circle" style="background:transparent"><span class="ms">person_add</span></span>
        <div><div class="t">Add an employee</div><div class="faint" style="font-size:12px">Temp password, app login</div></div>
        <a class="btn btn-ink btn-sm" style="margin-left:auto" href="{{ route('admin.employees.index') }}#new">Get Started</a>
      </div>
      @endif
    </div>

    @if ($visits)
    <div class="card c-3">
      <div class="card-head" style="margin-bottom:6px">
        <div><div class="title">Order value</div><div class="sub">12-month activity (₹ lakh)</div></div>
        <div class="right"><span class="stat-value" style="font-size:24px">{{ number_format($visits['year_value'] / 100000, 1) }}L</span></div>
      </div>
      <div id="orderLine"></div>
    </div>
    @endif

    {{-- Row 4 --}}
    @if ($attendance)
    <div class="card mint c-2">
      <div class="tile-top"><span class="icon-circle"><span class="ms">schedule</span></span>@if ($attendance['leave'])<span class="faint" style="font-size:12px">{{ $attendance['leave'] }} on leave</span>@endif</div>
      <div class="stat-label" style="color:var(--text);font-weight:600">Late check-ins</div>
      <div class="stat-cap" style="margin:0">More than {{ $attendance['grace'] }} min after duty start</div>
      <div class="stat-value mt-2" style="font-size:24px"><span data-count="{{ $attendance['late'] }}">{{ $attendance['late'] }}</span> {{ str('person')->plural($attendance['late']) }}</div>
    </div>
    @endif

    @if ($visits)
    <div class="card mint c-3">
      <div class="card-head" style="margin-bottom:0">
        <div><div class="title">Visits this week</div><div class="sub">All employees</div></div>
        <div class="right"><a class="pill" href="{{ route('admin.visits.index', ['period' => '7d']) }}">Visits <span class="ms">chevron_right</span></a></div>
      </div>
      <div class="row" style="align-items:flex-end;gap:14px">
        <div style="flex:none"><div class="stat-value" data-count="{{ $visits['week'] }}">{{ $visits['week'] }}</div><div class="stat-cap">visits since Monday @if ($visits['week_change'] !== null) · {{ $visits['week_change'] >= 0 ? '↑' : '↓' }} {{ abs($visits['week_change']) }}%@endif</div></div>
        <div id="visitBars" style="flex:1;min-width:0"></div>
      </div>
    </div>

    <div class="card lilac-r c-3">
      <div class="stat-label">Collected today</div>
      <div class="stat-value">{{ Money::inr($visits['paid']) }}</div>
      <div class="row mt-2" style="align-items:flex-end">
        <div class="legend"><span><i></i>Paid {{ $visits['paid_pct'] }}%</span><span><i class="l2"></i>Pending {{ $visits['value'] > 0 ? 100 - $visits['paid_pct'] : 0 }}%</span></div>
        <div id="donut" style="margin-left:auto"></div>
      </div>
    </div>
    @endif
  </section>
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
