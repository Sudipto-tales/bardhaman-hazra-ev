@extends('admin.layouts.app', ['title' => 'Monthly attendance sheet', 'crumb' => 'Attendance / Reports'])

@php
    use App\Reports\AttendanceSheet;
    use App\Support\DisplayTime;
    use Illuminate\Support\Carbon;
@endphp

@push('head')
<style>
  .sheet th.off, .sheet td.off { background: var(--surface-2); }
  .sheet th .w { font-weight: 500; }
  @media print { .sheet th.off, .sheet td.off { background: #eee !important; } .sheet thead { display: table-header-group; } .sheet tr { break-inside: avoid; } }
</style>
@endpush

@section('content')
  <div class="page-head no-print">
    <div class="lead">Same rules as the Daily page. Days before joining or after leaving are blank, not absent. Hover a cell for times.</div>
    <div class="actions">
      <form method="GET"><select class="select pillish" name="month" aria-label="Month" onchange="this.form.submit()">@foreach ($months as $value => $label)<option value="{{ $value }}" @selected($value === $month)>{{ $label }}</option>@endforeach</select></form>
      <a class="btn btn-ghost" href="{{ route('admin.export', ['report' => 'attendance', 'month' => $month]) }}"><span class="ms">download</span>Excel</a>
      <button class="btn btn-ink" type="button" onclick="window.print()"><span class="ms">print</span>Print / Save as PDF</button>
    </div>
  </div>

  <div class="card no-print" style="padding:14px 18px">
    <div class="row wrap" style="gap:16px;font-size:12.5px">
      @foreach (AttendanceSheet::LEGEND as $code => $label)
        <span class="row" style="gap:6px"><span class="ac {{ $code }}">{{ $code }}</span>{{ $label }}</span>
      @endforeach
    </div>
  </div>

  <div class="card table-card">
    <div class="print-head" style="padding:0 0 8px"><b style="font-size:14px">Attendance sheet — {{ $sheet['month']->format('F Y') }}</b> · {{ config('company.name') }} · printed {{ DisplayTime::now()->format('d/m/Y H:i') }}</div>
    <div class="table-wrap"><table class="sheet" id="sheet">
      <thead><tr><th class="name">Employee</th>
        @foreach ($sheet['days'] as $date => $off)
          @php $d = Carbon::parse($date); @endphp
          <th class="{{ $off ? 'off' : '' }} {{ $d->isSunday() ? 'wk' : '' }}" title="{{ $off }}">{{ $d->day }}<br><span class="w">{{ $d->format('D')[0] }}</span></th>
        @endforeach
        @foreach (['P', 'LT', 'H', 'A', 'O', 'L', 'Hrs'] as $t)<th class="tot">{{ $t }}</th>@endforeach
      </tr></thead>
      <tbody>
        @forelse ($sheet['rows'] as $row)
          <tr>
            <td class="name">{{ $row['employee']->name }}@if ($row['employee']->employee_code)<div class="faint" style="font-weight:500;font-size:11px">{{ $row['employee']->employee_code }}</div>@endif</td>
            @foreach ($row['cells'] as $date => $cell)
              <td class="{{ $sheet['days'][$date] ? 'off' : '' }}" title="{{ $cell['title'] }}">@if ($cell['code'])<span class="ac {{ $cell['code'] }}">{{ $cell['code'] }}</span>@endif</td>
            @endforeach
            @php $t = $row['totals']; @endphp
            <td class="tot">{{ $t['present'] }}</td><td class="tot">{{ $t['late'] }}</td><td class="tot">{{ $t['half_day'] }}</td><td class="tot">{{ $t['absent'] }}</td><td class="tot">{{ $t['off'] }}</td><td class="tot">{{ $t['leave'] }}</td><td class="tot">{{ number_format($t['worked_min'] / 60, 1) }}</td>
          </tr>
        @empty
          <tr><td class="name" colspan="{{ count($sheet['days']) + 8 }}"><div class="empty"><span class="ms">person_off</span>No employees this month.</div></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  <div class="sign-row"><div>Prepared by (HR)</div><div>Checked by (Manager)</div><div>Approved by</div></div>
@endsection
