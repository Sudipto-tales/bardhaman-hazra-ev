@extends('admin.layouts.app', ['title' => 'Alerts', 'crumb' => 'Monitoring'])

@php
    use App\Support\DisplayTime;
    $sev = [
        'critical' => ['Critical', 'alert', 'error'],
        'warning' => ['Warning', 'warn', 'warning'],
        'info' => ['Info', 'info', 'info'],
    ];
@endphp

@section('content')
  <div class="page-head">
    <div class="lead">Raised by the server from uploads, heartbeats and time checks (cron). Most resolve themselves when the problem stops.</div>
  </div>

  <div class="stat-strip">
    <div class="stat-mini"><span class="icon-circle" style="background:var(--alert-c);color:var(--alert-t)"><span class="ms">error</span></span><div><div class="v" data-count="{{ (int) $counts->critical }}">{{ (int) $counts->critical }}</div><div class="l">Critical</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--warn-c);color:var(--warn)"><span class="ms">warning</span></span><div><div class="v" data-count="{{ (int) $counts->warning }}">{{ (int) $counts->warning }}</div><div class="l">Warning</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--info-c);color:var(--info)"><span class="ms">info</span></span><div><div class="v" data-count="{{ (int) $counts->info }}">{{ (int) $counts->info }}</div><div class="l">Info</div></div></div>
    <div class="stat-mini"><span class="icon-circle"><span class="ms">notifications_active</span></span><div><div class="v" data-count="{{ (int) $counts->active }}">{{ (int) $counts->active }}</div><div class="l">Active now</div></div></div>
  </div>

  <x-admin.table id="tbl" :paginator="$alerts" empty="No alerts here. All quiet."
    :filters="[
        ['name' => 'severity', 'label' => 'Severity', 'options' => ['critical' => 'Critical', 'warning' => 'Warning', 'info' => 'Info']],
        ['name' => 'type', 'label' => 'Alert', 'options' => $types],
        ['name' => 'employee', 'label' => 'Employee', 'options' => $employees->all()],
        ['name' => 'active', 'label' => 'Status', 'options' => ['1' => 'Active only']],
    ]"
    :columns="[['label' => 'Time', 'sort' => 'when'], ['label' => 'Severity'], ['label' => 'Alert'], ['label' => 'Employee'], ['label' => 'Message'], ['label' => 'Status']]">
    @foreach ($alerts as $a)
      @php [$sevLabel, $sevKind, $sevIcon] = $sev[$a->severity] ?? [$a->severity, 'neutral', 'info']; @endphp
      <tr>
        <td><span class="faint" title="{{ DisplayTime::of($a->occurred_at)?->diffForHumans() }}">{{ DisplayTime::format($a->occurred_at, 'j M, H:i') }}</span></td>
        <td><span class="badge {{ $sevKind }}"><span class="ms">{{ $sevIcon }}</span>{{ $sevLabel }}</span></td>
        <td>{{ $a->label() }}</td>
        <td><a href="{{ route('admin.employees.show', $a->employee_id) }}" class="cell-user">@include('admin.partials.av', ['u' => $a->employee, 'size' => 'sm'])<div><div class="n">{{ $a->employee->name }}</div></div></a></td>
        <td class="wrap">{{ $a->message }}</td>
        <td>
          @if (! $a->isState())
            <span class="faint">—</span>
          @elseif ($a->resolved_at)
            <span class="badge success"><span class="ms">check_circle</span>Resolved {{ DisplayTime::format($a->resolved_at, 'H:i') }}</span>
          @else
            <span class="badge alert"><span class="ms">radio_button_checked</span>Active</span>
          @endif
        </td>
      </tr>
    @endforeach
  </x-admin.table>
@endsection
