@extends('admin.layouts.app', ['title' => 'Careers', 'crumb' => 'Content'])

@section('content')
<div class="page-head">
  <div class="lead">Job openings on the public career page. Closed roles stay hidden until you reopen them.</div>
  <div class="actions">
    @can('create', App\Models\JobOpening::class)
    <a class="btn btn-ink" href="{{ route('admin.jobs.create') }}"><span class="ms">add</span>New opening</a>
    @endcan
  </div>
</div>

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Openings</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $stats['open'] }} live on the site</div></div>
  <div class="card"><div class="stat-label">Closed</div><div class="stat-value" data-count="{{ $stats['closed'] }}">{{ $stats['closed'] }}</div><div class="stat-cap">not shown yet</div></div>
  <div class="card lilac"><div class="stat-label">Teams hiring</div><div class="stat-value" data-count="{{ $stats['teams'] }}">{{ $stats['teams'] }}</div><div class="stat-cap">departments open</div></div>
</div>

<x-admin.table id="tbl" :paginator="$openings" search="Search title, location…"
  :filters="[
    ['name' => 'department', 'label' => 'Department', 'options' => collect($departments)->mapWithKeys(fn ($d) => [$d => $d])->all()],
    ['name' => 'status', 'label' => 'Status', 'options' => ['open' => 'Open', 'closed' => 'Closed']],
  ]"
  :columns="[
    ['label' => 'Role', 'sort' => 'title'],
    ['label' => 'Department', 'sort' => 'department'],
    ['label' => 'Location', 'sort' => 'location'],
    ['label' => 'Type'],
    ['label' => 'Status'],
    ['label' => 'Order', 'align' => 'r', 'sort' => 'order'],
  ]"
  empty="No openings match these filters.">
  @foreach ($openings as $o)
    <tr class="clickable" data-href="{{ route('admin.jobs.edit', $o) }}">
      <td>
        <div class="cell-user">
          <span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms">work</span></span>
          <div><div class="n">{{ $o->title }}</div><div class="s">/{{ $o->slug }}</div></div>
        </div>
      </td>
      <td>{{ $o->department }}</td>
      <td>{{ $o->location }}</td>
      <td>{{ $o->type }}{{ $o->experience ? ' · '.$o->experience : '' }}</td>
      <td><span class="badge {{ $o->is_open ? 'success' : 'neutral' }}">{{ $o->is_open ? 'Open' : 'Closed' }}</span></td>
      <td class="r">{{ $o->sort_order }}</td>
    </tr>
  @endforeach
</x-admin.table>
@endsection
