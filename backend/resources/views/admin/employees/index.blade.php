@extends('admin.layouts.app', ['title' => 'Field employees', 'crumb' => 'People'])

@section('content')
  <div class="page-head">
    <div class="lead">People who use the Android app. Phone status comes from the app's heartbeat.</div>
    @can('create', App\Models\Employee::class)
    <div class="actions">
      <button class="btn btn-ink" id="newBtn" type="button"><span class="ms">person_add</span>New employee</button>
    </div>
    @endcan
  </div>

  <div class="stat-strip">
    <div class="stat-mini"><span class="icon-circle"><span class="ms">badge</span></span><div><div class="v" data-count="{{ $stats['active'] }}">{{ $stats['active'] }}</div><div class="l">Active employees</div></div></div>
    <div class="stat-mini"><span class="icon-circle"><span class="ms">how_to_reg</span></span><div><div class="v" data-count="{{ $stats['seenToday'] }}">{{ $stats['seenToday'] }}</div><div class="l">Sent data today</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--surface-2)"><span class="ms">person_off</span></span><div><div class="v" data-count="{{ $stats['inactive'] }}">{{ $stats['inactive'] }}</div><div class="l">Inactive</div></div></div>
  </div>

  @php $canEdit = auth()->user()->can('update', App\Models\Employee::class); @endphp
  <x-admin.table id="tbl" :paginator="$employees" search="Search name, code, phone…" gridable
    :filters="[['name' => 'active', 'label' => 'Status', 'options' => ['1' => 'Active', '0' => 'Inactive']], ['name' => 'request', 'label' => 'Requests', 'options' => ['pending' => 'Re-check-in request']]]"
    :columns="[['label' => 'Employee', 'sort' => 'name'], ['label' => 'Phone'], ['label' => 'Status'], ['label' => 'Battery', 'align' => 'r', 'sort' => 'battery'], ['label' => 'Last contact', 'sort' => 'seen'], ['label' => 'Km today', 'align' => 'r'], ['label' => '', 'align' => 'r']]">
    @foreach ($employees as $e)
      <tr class="clickable" data-href="{{ route('admin.employees.show', $e) }}">
        <td><div class="cell-user">@include('admin.partials.av', ['u' => $e, 'size' => 'sm'])<div><div class="n">{{ $e->name }}</div>@if ($e->employee_code)<div class="s">{{ $e->employee_code }}</div>@endif</div></div></td>
        <td>{{ $e->phone }}</td>
        <td>@if (! $e->is_active)<span class="badge neutral"><span class="ms">block</span>Inactive</span>@elseif ($e->must_change_password)<span class="badge warn"><span class="ms">password</span>First login pending</span>@else<span class="badge success"><span class="ms">check_circle</span>Active</span>@endif @if ($e->pending_request)<span class="badge warn" title="Asked to check in again today"><span class="ms">front_hand</span>Re-check-in request</span>@endif</td>
        <td class="r">@include('admin.partials.battery', ['b' => $e->last_battery])</td>
        <td><span class="faint">{{ $e->last_seen_at?->diffForHumans() ?? 'Never' }}</span>@if ($summary = $e->phoneSummary())<div class="s" style="font-size:11px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $summary }}">{{ $summary }}</div>@endif</td>
        <td class="r">{{ $e->km_today !== null ? number_format($e->km_today / 1000, 1) : '—' }}</td>
        <td class="r">@include('admin.employees._row-actions')</td>
      </tr>
    @endforeach
    <x-slot:cards>
      @foreach ($employees as $e)
        <x-admin.grid-card :href="route('admin.employees.show', $e)" :title="$e->name" :sub="$e->employee_code ? $e->employee_code.' · '.$e->phone : $e->phone">
          <x-slot:avatar>@include('admin.partials.av', ['u' => $e])</x-slot:avatar>
          <x-slot:meta>
            @if (! $e->is_active)<span class="badge neutral"><span class="ms">block</span>Inactive</span>@elseif ($e->must_change_password)<span class="badge warn"><span class="ms">password</span>First login pending</span>@else<span class="badge success"><span class="ms">check_circle</span>Active</span>@endif
            @if ($e->pending_request)<span class="badge warn" title="Asked to check in again today"><span class="ms">front_hand</span>Re-check-in request</span>@endif
            @include('admin.partials.battery', ['b' => $e->last_battery])
            <span>{{ $e->km_today !== null ? number_format($e->km_today / 1000, 1).' km today' : '' }}</span>
          </x-slot:meta>
          <x-slot:foot>{{ $e->last_seen_at ? 'Seen '.$e->last_seen_at->diffForHumans() : 'Never seen' }}</x-slot:foot>
          <x-slot:actions>@include('admin.employees._row-actions')</x-slot:actions>
        </x-admin.grid-card>
      @endforeach
    </x-slot:cards>
  </x-admin.table>

  @can('create', App\Models\Employee::class)
    @include('admin.employees._form', ['employee' => null])
  @endcan
@endsection

@push('scripts')
<script>
  const { drawer, $ } = Admin;
  function newEmployee() {
    drawer({
      title: "New field employee", sub: "They sign in to the app with their phone number",
      body: $("#empForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="ef"><span class="ms">check</span>Create employee</button>`,
    });
  }
  const nb = $("#newBtn");
  if (nb) {
    nb.onclick = newEmployee;
    if (location.hash === "#new" || @json($errors->any())) document.addEventListener("admin:ready", () => setTimeout(newEmployee, 400));
  }
</script>
@endpush
