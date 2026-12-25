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

@php
  $canEdit = auth()->user()->can('update', App\Models\JobOpening::class);
  $canDelete = auth()->user()->can('delete', App\Models\JobOpening::class);
  $acts = fn ($o) => [
    'view' => $o->is_open ? route('site.career') : null,
    'edit' => $canEdit ? route('admin.jobs.edit', $o) : null,
    'delete' => $canDelete ? route('admin.jobs.destroy', $o) : null,
  ];
@endphp
<x-admin.table id="tbl" :paginator="$openings" search="Search title, location…" gridable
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
    ['label' => '', 'align' => 'r'],
  ]"
  empty="No openings match these filters.">
  @foreach ($openings as $o)
    <tr @if ($canEdit) class="clickable" data-href="{{ route('admin.jobs.edit', $o) }}" @endif>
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
      <td class="r">@php $x = $acts($o); @endphp<x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$o->title" confirm="Applications already received stay in the inbox." /></td>
    </tr>
  @endforeach
  <x-slot:cards>
    @foreach ($openings as $o)
      @php $x = $acts($o); @endphp
      <x-admin.grid-card :href="$x['edit']" :title="$o->title" :sub="$o->location.' · '.$o->type">
        <x-slot:avatar><span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms">work</span></span></x-slot:avatar>
        <x-slot:meta>
          <span class="badge neutral">{{ $o->department }}</span>
          <span class="badge {{ $o->is_open ? 'success' : 'neutral' }}">{{ $o->is_open ? 'Open' : 'Closed' }}</span>
          @if ($o->experience)<span>{{ $o->experience }}</span>@endif
        </x-slot:meta>
        <x-slot:foot>Order {{ $o->sort_order }}</x-slot:foot>
        <x-slot:actions><x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$o->title" confirm="Applications already received stay in the inbox." /></x-slot:actions>
      </x-admin.grid-card>
    @endforeach
  </x-slot:cards>
</x-admin.table>
@endsection
