@extends('admin.layouts.app', ['title' => 'News', 'crumb' => 'Content'])

@section('content')
<div class="page-head">
  <div class="lead">Stories in the public newsroom. Drafts and future-dated stories stay hidden until their publish date.</div>
  <div class="actions">
    @can('create', App\Models\NewsArticle::class)
    <a class="btn btn-ink" href="{{ route('admin.news.create') }}"><span class="ms">add</span>New story</a>
    @endcan
  </div>
</div>

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Stories</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $stats['published'] }} live on the site</div></div>
  <div class="card"><div class="stat-label">Drafts</div><div class="stat-value" data-count="{{ $stats['drafts'] }}">{{ $stats['drafts'] }}</div><div class="stat-cap">not shown yet</div></div>
  <div class="card lilac"><div class="stat-label">Featured</div><div class="stat-value" data-count="{{ $stats['featured'] }}">{{ $stats['featured'] }}</div><div class="stat-cap">top of the newsroom</div></div>
</div>

@php
  $canEdit = auth()->user()->can('update', App\Models\NewsArticle::class);
  $canDelete = auth()->user()->can('delete', App\Models\NewsArticle::class);
  $acts = fn ($x) => [
    'view' => $x->status === 'published' && $x->published_at?->isPast() ? route('site.news-single').'?slug='.urlencode($x->slug) : null,
    'edit' => $canEdit ? route('admin.news.edit', $x) : null,
    'delete' => $canDelete ? route('admin.news.destroy', $x) : null,
  ];
  $img = fn ($x) => $x->image ? (str_starts_with($x->image, 'assets/') ? asset($x->image) : \Illuminate\Support\Facades\Storage::disk('public')->url($x->image)) : null;
@endphp
<x-admin.table id="tbl" :paginator="$articles" search="Search title…" gridable
  :filters="[
    ['name' => 'category', 'label' => 'Category', 'options' => collect($categories)->mapWithKeys(fn ($c) => [$c => $c])->all()],
    ['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
  ]"
  :columns="[
    ['label' => 'Title', 'sort' => 'title'],
    ['label' => 'Category', 'sort' => 'category'],
    ['label' => 'Author'],
    ['label' => 'Status', 'sort' => 'status'],
    ['label' => 'Date', 'align' => 'r', 'sort' => 'date'],
    ['label' => '', 'align' => 'r'],
  ]"
  empty="No stories match these filters.">
  @foreach ($articles as $a)
    <tr @if ($canEdit) class="clickable" data-href="{{ route('admin.news.edit', $a) }}" @endif>
      <td>
        <div class="cell-user">
          <span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong);overflow:hidden">@if ($img($a))<img src="{{ $img($a) }}" alt="" style="width:100%;height:100%;object-fit:cover">@else<span class="ms">newspaper</span>@endif</span>
          <div><div class="n">{{ $a->title }} @if ($a->is_featured)<span class="ms" style="font-size:14px;color:var(--brand-strong);vertical-align:middle" title="Featured">star</span>@endif</div><div class="s">/{{ $a->slug }}</div></div>
        </div>
      </td>
      <td>{{ $a->category }}</td>
      <td>{{ $a->author ?: '—' }}</td>
      <td><span class="badge {{ $a->status === 'published' ? 'success' : 'neutral' }}">{{ ucfirst($a->status) }}</span></td>
      <td class="r">{{ $a->published_at?->format('d M Y') ?: '—' }}</td>
      <td class="r">@php $x = $acts($a); @endphp<x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$a->title" /></td>
    </tr>
  @endforeach
  <x-slot:cards>
    @foreach ($articles as $a)
      @php $x = $acts($a); @endphp
      <x-admin.grid-card :href="$x['edit']" :img="$img($a)" icon="newspaper" :title="$a->title" :sub="$a->category.' · '.($a->author ?: '—')">
        <x-slot:meta>
          <span class="badge {{ $a->status === 'published' ? 'success' : 'neutral' }}">{{ ucfirst($a->status) }}</span>
          @if ($a->is_featured)<span class="badge brand"><span class="ms">star</span>Featured</span>@endif
        </x-slot:meta>
        <x-slot:foot>{{ $a->published_at?->format('d M Y') ?: 'No date' }}</x-slot:foot>
        <x-slot:actions><x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$a->title" /></x-slot:actions>
      </x-admin.grid-card>
    @endforeach
  </x-slot:cards>
</x-admin.table>
@endsection
