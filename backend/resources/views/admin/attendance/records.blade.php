@extends('admin.layouts.app', ['title' => 'Attendance records', 'crumb' => 'Attendance', 'navActive' => 'admin.attendance.index'])

@php
    use App\Http\Controllers\Admin\VisitController;
    use App\Support\DisplayTime;
    $typeLabels = ['in' => 'Check-in', 'out' => 'Check-out', 'break_start' => 'Break start', 'break_end' => 'Break end'];
    $breakTypes = config('attendance.break_types');
@endphp

@section('content')
  <div class="page-head">
    <div class="lead">Every check-in and check-out event, newest first. Auto check-outs happen at 12 midnight IST (source <b>auto</b>); by-hand entries show source <b>admin</b>.</div>
  </div>

  <x-admin.table id="tbl" :paginator="$records"
    :filters="[
        ['name' => 'employee', 'label' => 'Employee', 'options' => $employees->all()],
        ['name' => 'type', 'label' => 'Type', 'options' => $typeLabels],
        ['name' => 'source', 'label' => 'Source', 'options' => ['app' => 'App', 'admin' => 'Admin', 'auto' => 'Auto']],
        ['name' => 'period', 'label' => 'Date', 'options' => VisitController::PERIODS],
    ]"
    :columns="[['label' => 'When', 'sort' => 'when'], ['label' => 'Employee'], ['label' => 'Event'], ['label' => 'Source'], ['label' => 'Selfie'], ['label' => 'From office', 'align' => 'r'], ['label' => 'Flags']]"
    empty="No attendance records match these filters.">
    @foreach ($records as $a)
      <tr>
        <td><b class="tnum">{{ DisplayTime::format($a->at, 'j M Y, H:i') }}</b></td>
        <td><div class="cell-user">@include('admin.partials.av', ['u' => $a->employee, 'size' => 'sm'])<div><div class="n">{{ $a->employee->name }}</div></div></div></td>
        <td>
          @if ($a->type === 'in')<span class="badge brand"><span class="ms">login</span>Check-in</span>
          @elseif ($a->type === 'out')<span class="badge neutral"><span class="ms">logout</span>Check-out</span>
          @else<span class="badge info"><span class="ms">{{ $a->type === 'break_start' ? 'pause' : 'play_arrow' }}</span>{{ $typeLabels[$a->type] }}@if ($a->break_type) · {{ $breakTypes[$a->break_type] ?? $a->break_type }}@endif</span>@endif
        </td>
        <td><span class="badge {{ $a->source === 'auto' ? 'warn' : ($a->source === 'admin' ? 'info' : 'neutral') }}">{{ ucfirst($a->source) }}</span></td>
        <td>@if ($a->selfie_path)<a href="{{ route('admin.attendance.selfie', $a) }}" target="_blank" rel="noopener"><img src="{{ route('admin.attendance.selfie', $a) }}" alt="Selfie" style="width:36px;height:36px;border-radius:10px;object-fit:cover"></a>@else —@endif</td>
        <td class="r">{{ $a->distance_from_office_m !== null ? number_format($a->distance_from_office_m).' m' : '—' }}</td>
        <td>
          @if ($a->is_mock)<span class="ac A" title="Fake GPS">A</span>@endif
          @if ($a->clock_suspect)<span class="badge alert"><span class="ms">schedule</span>Clock</span>@endif
          @if ($office && $a->distance_from_office_m > $office['radius_m'])<span class="badge warn"><span class="ms">wrong_location</span>Far</span>@endif
          @if ($a->note)<span class="faint" title="{{ $a->note }}"><span class="ms">sticky_note_2</span></span>@endif
        </td>
      </tr>
    @endforeach
  </x-admin.table>
@endsection
