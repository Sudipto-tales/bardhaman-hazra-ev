@extends('admin.layouts.app', ['title' => 'Daily attendance', 'crumb' => 'Attendance', 'navActive' => 'admin.attendance.daily'])

@php
    use App\Http\Controllers\Admin\AttendanceController;
    use App\Support\DisplayTime;
    use Illuminate\Support\Carbon;
    $dateObj = Carbon::parse($date);
    $prev = $dateObj->copy()->subDay()->toDateString();
    $next = $dateObj->copy()->addDay()->toDateString();
    $mark = function (array $d): string {
        if ($d['late_min'] !== null) return 'LT';
        return match ($d['status']) {
            'present' => 'P', 'half_day' => 'H', 'auto_checkout' => 'AC',
            'absent' => 'A', 'leave' => 'L', 'off' => 'O', default => 'O',
        };
    };
@endphp

@section('content')
  <div class="page-head">
    <div class="lead">Who checked in on {{ $dateObj->format('D, j M Y') }}@if ($companyOff) · <b>Off day: {{ $companyOff }}</b>@endif. Duty times and late grace come from each employee's profile.</div>
    <div class="actions">
      <a class="btn btn-ghost btn-icon" aria-label="Previous day" href="{{ route('admin.attendance.daily', ['date' => $prev]) }}"><span class="ms">chevron_left</span></a>
      <form method="GET" style="display:contents"><input type="date" class="input" name="date" value="{{ $date }}" max="{{ $today }}" onchange="this.form.submit()" aria-label="Day"></form>
      @if ($date < $today)<a class="btn btn-ghost btn-icon" aria-label="Next day" href="{{ route('admin.attendance.daily', ['date' => $next]) }}"><span class="ms">chevron_right</span></a>@else<button class="btn btn-ghost btn-icon" aria-label="Next day" disabled><span class="ms">chevron_right</span></button>@endif
      @if (Route::has('admin.attendance.sheet'))<a class="btn btn-ghost btn-sm" href="{{ route('admin.attendance.sheet', ['month' => substr($date, 0, 7)]) }}"><span class="ms">calendar_month</span>Monthly sheet</a>@endif
    </div>
  </div>

  <div class="stat-strip">
    <div class="stat-mini"><span class="ac P">P</span><div><div class="v" data-count="{{ $stats['present'] }}">{{ $stats['present'] }}</div><div class="l">Present</div></div></div>
    <div class="stat-mini"><span class="ac LT">LT</span><div><div class="v" data-count="{{ $stats['late'] }}">{{ $stats['late'] }}</div><div class="l">Late</div></div></div>
    <div class="stat-mini"><span class="ac A">A</span><div><div class="v" data-count="{{ $stats['absent'] }}">{{ $stats['absent'] }}</div><div class="l">Absent</div></div></div>
    <div class="stat-mini"><span class="ac AC">AC</span><div><div class="v" data-count="{{ $stats['auto'] }}">{{ $stats['auto'] }}</div><div class="l">Auto check-out</div></div></div>
  </div>

  <div class="card table-card">
    <div class="table-wrap"><table class="tbl">
      <thead><tr><th>Employee</th><th>Status</th><th>Check-in</th><th>Check-out</th><th>Breaks</th><th class="r">Worked</th><th class="r"></th></tr></thead>
      <tbody>
        @forelse ($rows as $i => $row)
          @php
            $e = $row['employee']; $d = $row['day'];
            [$label, $badge] = AttendanceController::STATUS[$d['status']];
            $code = $mark($d);
            $worked = $d['worked_min'] !== null ? intdiv($d['worked_min'], 60).'h '.str_pad($d['worked_min'] % 60, 2, '0', STR_PAD_LEFT).'m' : null;
            $flags = array_merge(
              $d['off_reason'] && $d['in'] ? ['Worked on off day'] : [],
              collect($d['breaks'])->contains('ended', 'auto') ? ['Break not ended'] : [],
              AttendanceController::flags($d['records']),
            );
          @endphp
          <tr>
            <td><div class="cell-user">@include('admin.partials.av', ['u' => $e, 'size' => 'sm'])<div><div class="n">{{ $e->name }}</div></div></div></td>
            <td>
              <div class="row" style="gap:8px;flex-wrap:wrap">
                <span class="ac {{ $code }}">{{ $code }}</span>
                <span class="badge {{ $badge }}">{{ in_array($d['status'], ['off', 'leave']) ? $label.' · '.$d['off_reason'] : $label }}</span>
                @if ($d['late_min'])<span class="badge warn">Late {{ $d['late_min'] }} min</span>@endif
                @if ($d['early_min'])<span class="badge warn">Early {{ $d['early_min'] }} min</span>@endif
                @if (count($d['sessions'] ?? []) > 1)<span class="badge info" title="Checked in again after a check-out (approved)"><span class="ms">repeat</span>{{ count($d['sessions']) }} sessions</span>@endif
                @if (in_array($e->id, $pendingRequests))<a class="badge warn" href="{{ route('admin.employees.show', $e) }}" title="Asked to check in again — open to decide"><span class="ms">front_hand</span>Re-check-in request</a>@endif
                @foreach ($flags as $f)<span class="badge alert"><span class="ms">flag</span>{{ $f }}</span>@endforeach
              </div>
            </td>
            <td>{{ $d['in'] ? '' : '—' }}@if ($d['in'])<b class="tnum">{{ $d['in']->format('H:i') }}</b>@endif</td>
            <td>
              @if ($d['out'])<b class="tnum">{{ $d['out']->format('H:i') }}</b>
              @elseif (in_array($d['status'], ['working', 'on_break']))<span class="badge moving"><span class="ms">work</span>{{ $d['status'] === 'on_break' ? 'On break' : 'On duty' }}</span>
              @else —@endif
            </td>
            <td>{{ count($d['breaks']) ? count($d['breaks']).' · '.$d['break_min'].' min' : '—' }}</td>
            <td class="r">{{ $worked ?? '—' }}</td>
            <td class="r"><button class="btn btn-ghost btn-sm" type="button" data-details="{{ $i }}"><span class="ms">visibility</span>Details</button></td>
          </tr>
          <template data-details-body="{{ $i }}">@include('admin.attendance._details', ['day' => $d, 'employee' => $e])</template>
        @empty
          <tr><td colspan="7"><div class="empty"><span class="ms">search_off</span>No employees for this day.</div></td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>

  @if ($canAdd)
  <template id="addForm">
    <form id="af" method="POST" action="{{ route('admin.attendance.add') }}">
      @csrf
      <input type="hidden" name="date" value="{{ $date }}">
      <input type="hidden" name="employee_id" id="afEmp">
      <div class="form-grid">
        <div class="field full"><label for="afType">Record</label>
          <select class="select" id="afType" name="type"><option value="in">Check-in</option><option value="out">Check-out</option></select></div>
        <div class="field full"><label for="afTime">Time ({{ $dateObj->format('j M Y') }})</label><input class="input" id="afTime" type="time" name="time" required></div>
        <div class="field full"><label for="afNote">Note</label><input class="input" id="afNote" name="note" placeholder='Why, e.g. "Phone broken, confirmed on call"' required>
          <span class="hint">Added records are kept for the audit trail and flagged "Added by admin".</span></div>
      </div>
    </form>
  </template>
  @endif
@endsection

@push('head')
<style>.err-msg { font-size: 12px; color: var(--alert-t); }</style>
@endpush

@push('scripts')
<script>
  const { drawer, $ } = Admin;
  const names = @json($rows->mapWithKeys(fn ($r, $i) => [$i => $r['employee']->name])->all());
  const empIds = @json($rows->mapWithKeys(fn ($r, $i) => [$i => $r['employee']->id])->all());

  document.addEventListener("click", ev => {
    const b = ev.target.closest("[data-details]"); if (!b) return;
    const i = b.dataset.details, tpl = $(`[data-details-body="${i}"]`);
    const foot = @json($canAdd) ? `<button class="btn btn-ghost" type="button" data-close>Close</button><button class="btn btn-ink" type="button" id="addBtn"><span class="ms">add</span>Add record</button>` : `<button class="btn btn-ghost" type="button" data-close>Close</button>`;
    drawer({ title: Admin.esc(names[i]), sub: @json($dateObj->format('j M Y')), body: tpl.innerHTML, foot });
    const add = $("#addBtn");
    if (add) add.onclick = () => addRecord(i);
  });

  function addRecord(i) {
    drawer({ title: "Add record · " + Admin.esc(names[i]), sub: "By-hand check-in or check-out",
      body: $("#addForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="af">Save</button>` });
    $("#afEmp").value = empIds[i];
  }
</script>
@endpush
