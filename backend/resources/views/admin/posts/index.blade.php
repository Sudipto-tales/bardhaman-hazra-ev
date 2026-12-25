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

<x-admin.table id="tbl" :paginator="$posts" search="Search title…"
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
  ]"
  empty="No posts match these filters.">
  @foreach ($posts as $p)
    @php $img = $p->image ? (str_starts_with($p->image, 'assets/') ? asset($p->image) : \Illuminate\Support\Facades\Storage::disk('public')->url($p->image)) : null; @endphp
    <tr class="clickable" data-href="{{ route('admin.posts.edit', $p) }}">
      <td>
        <div class="cell-user">
          <span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong);overflow:hidden">@if ($img)<img src="{{ $img }}" alt="" style="width:100%;height:100%;object-fit:cover">@else<span class="ms">article</span>@endif</span>
          <div><div class="n">{{ $p->title }} @if ($p->is_featured)<span class="ms" style="font-size:14px;color:var(--brand-strong);vertical-align:middle" title="Featured">star</span>@endif</div><div class="s">/{{ $p->slug }}</div></div>
        </div>
      </td>
      <td>{{ $p->category }}</td>
      <td>{{ $p->author?->name ?: '—' }}</td>
      <td><span class="badge {{ $p->status === 'published' ? 'success' : 'neutral' }}">{{ ucfirst($p->status) }}</span></td>
      <td class="r">{{ $p->published_at?->format('d M Y') ?: '—' }}</td>
    </tr>
  @endforeach
</x-admin.table>
@endsection
