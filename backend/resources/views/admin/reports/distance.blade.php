@extends('admin.layouts.app', ['title' => 'Distance & time', 'crumb' => 'Reports'])

@php
    use App\Support\DisplayTime;
    $km = fn ($m) => number_format($m / 1000, 1);
    $hm = fn ($s) => intdiv((int) $s, 3600).' h '.str_pad(intdiv((int) $s % 3600, 60), 2, '0', STR_PAD_LEFT).' m';
    $kmh = fn ($ms) => round($ms * 3.6).' km/h';
    $moveTotal = $totals->moving_sec + $totals->stopped_sec;
    $movingPct = $moveTotal ? (int) round($totals->moving_sec / $moveTotal * 100) : 0;
@endphp

@section('content')
  <form class="page-head" method="GET" id="rangeForm">
    @foreach (request()->only(['q', 'employee', 'sort']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <div class="lead">One row per employee per day, from the nightly summary. Week and month = the date filter.</div>
    <div class="actions">
      <input type="date" class="input" name="from" value="{{ $from }}" max="{{ DisplayTime::now()->toDateString() }}" aria-label="From" onchange="this.form.submit()"><span class="faint">to</span><input type="date" class="input" name="to" value="{{ $to }}" max="{{ DisplayTime::now()->toDateString() }}" aria-label="To" onchange="this.form.submit()">
      <label class="row" style="gap:8px;font-size:13px;font-weight:600"><label class="switch"><input type="checkbox" name="group" value="1" id="grp" @checked($group) onchange="this.form.submit()"><i></i></label>Group by employee</label>
    </div>
  </form>

  <div class="grid grid-3" style="margin-bottom:18px">
    <div class="card mint"><div class="stat-label">Team distance</div><div class="stat-value lg"><span>{{ number_format($totals->distance_m / 1000) }}</span><span class="unit">km</span></div><div class="stat-cap">{{ $days }} {{ Str::plural('day', $days) }}@if ($change !== null) · {{ $change >= 0 ? '↑' : '↓' }} {{ abs($change) }}%@endif</div></div>
    <div class="card lilac"><div class="stat-label">Moving vs stopped</div><div class="row mt-2" style="gap:14px"><div id="mvDonut"></div><div class="legend"><span><i></i>Moving <b>{{ $movingPct }}%</b></span><span><i class="l2"></i>Stopped {{ $moveTotal ? 100 - $movingPct : 0 }}%</span></div></div></div>
    <div class="card"><div class="card-head" style="margin-bottom:0"><div><div class="title">Km per {{ $days > 31 ? 'month' : 'day' }}</div></div></div><div id="kmBars"></div></div>
  </div>

  <x-admin.table id="tbl" :paginator="$rows" search="Search employee"
    :filters="[['name' => 'employee', 'label' => 'Employee', 'options' => $employees->all()]]"
    :columns="[['label' => 'Date', 'sort' => 'date'], ['label' => 'Employee', 'sort' => 'employee'], ['label' => 'Distance', 'align' => 'r', 'sort' => 'distance'], ['label' => 'Moving', 'align' => 'r', 'sort' => 'moving'], ['label' => 'Stopped', 'align' => 'r', 'sort' => 'stopped'], ['label' => 'Stops', 'align' => 'r', 'sort' => 'stops'], ['label' => 'Longest stop', 'align' => 'r'], ['label' => 'Top speed', 'align' => 'r'], ['label' => 'First'], ['label' => 'Last'], ['label' => 'Fake GPS pts', 'align' => 'r']]"
    empty="No daily summaries in this range.">
    <x-slot:toolbar><a class="btn btn-ink btn-sm" href="{{ route('admin.export', ['report' => 'distance'] + request()->query()) }}"><span class="ms">download</span>Excel</a></x-slot:toolbar>
    @php $lastEmp = null; @endphp
    @foreach ($rows as $r)
      @if ($group && $r->employee_id !== $lastEmp)
        @php $lastEmp = $r->employee_id; $g = $perEmployee[$r->employee_id]; @endphp
        <tr class="group"><td colspan="2">{{ $r->employee->name }} · {{ $g->days }} {{ Str::plural('day', $g->days) }}</td><td class="r">{{ $km($g->distance_m) }} km</td><td class="r">{{ $hm($g->moving_sec) }}</td><td class="r">{{ $hm($g->stopped_sec) }}</td><td class="r">{{ $g->stop_count }}</td><td class="r">{{ intdiv($g->longest_stop_sec, 60) }} min</td><td class="r">{{ $kmh($g->max_speed) }}</td><td colspan="2"></td><td class="r">{{ $g->mock_points }}</td></tr>
      @endif
      <tr>
        <td>{{ Carbon\Carbon::parse($r->date)->format('d M') }}<div class="faint" style="font-size:11.5px">{{ Carbon\Carbon::parse($r->date)->format('D') }}</div></td>
        <td><div class="cell-user">@include('admin.partials.av', ['u' => $r->employee, 'size' => 'sm'])<div><div class="n">{{ $r->employee->name }}</div></div></div></td>
        <td class="r"><b>{{ $km($r->distance_m) }}</b> km</td>
        <td class="r">{{ $hm($r->moving_sec) }}</td>
        <td class="r">{{ $hm($r->stopped_sec) }}</td>
        <td class="r">{{ $r->stop_count }}</td>
        <td class="r">{{ intdiv($r->longest_stop_sec, 60) }} min</td>
        <td class="r">{{ $kmh($r->max_speed) }}</td>
        <td>{{ DisplayTime::format($r->first_at, 'H:i') }}</td>
        <td>{{ DisplayTime::format($r->last_at, 'H:i') }}</td>
        <td class="r">@if ($r->mock_points)<span class="badge alert"><span class="ms">wrong_location</span>{{ $r->mock_points }}</span>@else 0 @endif</td>
      </tr>
    @endforeach
    <x-slot:footer><tr><td colspan="2">Total · {{ $totals->days }} {{ Str::plural('day', $totals->days) }}</td><td class="r">{{ $km($totals->distance_m) }} km</td><td class="r">{{ $hm($totals->moving_sec) }}</td><td class="r">{{ $hm($totals->stopped_sec) }}</td><td class="r">{{ $totals->stop_count }}</td><td class="r">{{ intdiv($totals->longest_stop_sec, 60) }} min</td><td class="r">{{ $kmh($totals->max_speed) }}</td><td colspan="2"></td><td class="r">{{ $totals->mock_points }}</td></tr></x-slot:footer>
  </x-admin.table>
@endsection

@push('scripts')
<script>
  const { charts, $ } = Admin;
  charts.donut($("#mvDonut"), {{ $movingPct }}, { size: 70, stroke: 12 });
  charts.bars($("#kmBars"), { data: @json($bars), max: {{ $bars->max('v') > 0 ? 'undefined' : 1 }}, height: 120, barWidth: {{ count($bars) > 14 ? 8 : 22 }}, fmt: v => v + " km" });
</script>
@endpush
