@extends('admin.layouts.app', ['title' => 'Blog', 'crumb' => 'Content'])

@section('content')
<div class="page-head">
  <div class="lead">Articles on the public blog. Drafts and future-dated posts stay hidden until their publish date.</div>
  <div class="actions">
    @can('create', App\Models\Post::class)
    <a class="btn btn-ink" href="{{ route('admin.posts.create') }}"><span class="ms">add</span>New post</a>
    @endcan
  </div>
</div>

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Posts</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $stats['published'] }} live on the site</div></div>
  <div class="card"><div class="stat-label">Drafts</div><div class="stat-value" data-count="{{ $stats['drafts'] }}">{{ $stats['drafts'] }}</div><div class="stat-cap">not shown yet</div></div>
  <div class="card lilac"><div class="stat-label">Featured</div><div class="stat-value" data-count="{{ $stats['featured'] }}">{{ $stats['featured'] }}</div><div class="stat-cap">top of the blog</div></div>
</div>

@php
  $canEdit = auth()->user()->can('update', App\Models\Post::class);
  $canDelete = auth()->user()->can('delete', App\Models\Post::class);
  $acts = fn ($x) => [
    'view' => $x->status === 'published' && $x->published_at?->isPast() ? route('site.blog-single').'?slug='.urlencode($x->slug) : null,
    'edit' => $canEdit ? route('admin.posts.edit', $x) : null,
    'delete' => $canDelete ? route('admin.posts.destroy', $x) : null,
  ];
  $img = fn ($x) => $x->image ? (str_starts_with($x->image, 'assets/') ? asset($x->image) : \Illuminate\Support\Facades\Storage::disk('public')->url($x->image)) : null;
@endphp
<x-admin.table id="tbl" :paginator="$posts" search="Search title…" gridable
  :filters="[
    ['name' => 'category', 'label' => 'Category', 'options' => $categories->pluck('name', 'name')->all()],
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
  empty="No posts match these filters.">
  @foreach ($posts as $p)
    <tr @if ($canEdit) class="clickable" data-href="{{ route('admin.posts.edit', $p) }}" @endif>
      <td>
        <div class="cell-user">
          <span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong);overflow:hidden">@if ($img($p))<img src="{{ $img($p) }}" alt="" style="width:100%;height:100%;object-fit:cover">@else<span class="ms">article</span>@endif</span>
          <div><div class="n">{{ $p->title }} @if ($p->is_featured)<span class="ms" style="font-size:14px;color:var(--brand-strong);vertical-align:middle" title="Featured">star</span>@endif</div><div class="s">/{{ $p->slug }}</div></div>
        </div>
      </td>
      <td>{{ $p->category }}</td>
      <td>{{ $p->author?->name ?: '—' }}</td>
      <td><span class="badge {{ $p->status === 'published' ? 'success' : 'neutral' }}">{{ ucfirst($p->status) }}</span></td>
      <td class="r">{{ $p->published_at?->format('d M Y') ?: '—' }}</td>
      <td class="r">@php $x = $acts($p); @endphp<x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$p->title" /></td>
    </tr>
  @endforeach
  <x-slot:cards>
    @foreach ($posts as $p)
      @php $x = $acts($p); @endphp
      <x-admin.grid-card :href="$x['edit']" :img="$img($p)" icon="article" :title="$p->title" :sub="$p->category.' · '.($p->author?->name ?: '—')">
        <x-slot:meta>
          <span class="badge {{ $p->status === 'published' ? 'success' : 'neutral' }}">{{ ucfirst($p->status) }}</span>
          @if ($p->is_featured)<span class="badge brand"><span class="ms">star</span>Featured</span>@endif
        </x-slot:meta>
        <x-slot:foot>{{ $p->published_at?->format('d M Y') ?: 'No date' }}</x-slot:foot>
        <x-slot:actions><x-admin.row-actions :view="$x['view']" view-new-tab :edit="$x['edit']" :delete="$x['delete']" :name="$p->title" /></x-slot:actions>
      </x-admin.grid-card>
    @endforeach
  </x-slot:cards>
</x-admin.table>
@endsection
