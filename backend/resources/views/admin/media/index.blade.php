@extends('admin.layouts.app', ['title' => 'Media', 'crumb' => 'Resources'])

@section('content')
@php
  $canCreate = auth()->user()->can('create', App\Models\Media::class);
  $canEdit = auth()->user()->can('update', App\Models\Media::class);
  $canDelete = auth()->user()->can('delete', App\Models\Media::class);
  $mb = fn ($b) => $b < 1048576 ? max(0, (int) round($b / 1024)).' KB' : number_format($b / 1048576, 1).' MB';
@endphp
@include('admin.media._head', ['tab' => 'library', 'lead' => 'Images for the website and articles. Use them in the Blog / News / Careers editor, or swap a website image under Site images.'])

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Images</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $mb($stats['size']) }} in total</div></div>
  <div class="card lilac"><div class="stat-label">On the website</div><div class="stat-value" data-count="{{ $stats['site'] }}">{{ $stats['site'] }}</div><div class="stat-cap">of {{ count(config('site_images.slots')) }} site images replaced</div></div>
</div>

@if ($canCreate)
<form class="card" method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" style="margin-bottom:18px">
  @csrf
  <div class="row" style="gap:14px;align-items:flex-end;flex-wrap:wrap">
    <label class="dropzone @error('files') bad @enderror @error('files.*') bad @enderror" style="flex:1 1 320px;padding:18px">
      <input type="file" name="files[]" accept="image/*" multiple required>
      <span class="ms">add_photo_alternate</span><b>Drop images here or click to choose</b><span>JPG, PNG, WebP, GIF or SVG · up to 8 MB each · 20 at a time</span>
    </label>
    <div class="field" style="flex:0 0 180px"><label for="upFolder">Folder</label>
      <select class="select" id="upFolder" name="folder"><option value="">— None —</option>@foreach ($folders as $f)<option @selected(old('folder') === $f)>{{ $f }}</option>@endforeach</select>
    </div>
    <button class="btn btn-ink" type="submit"><span class="ms">upload</span>Upload</button>
  </div>
  @error('files')<span class="err-msg">{{ $message }}</span>@enderror
  @error('files.*')<span class="err-msg">{{ $message }}</span>@enderror
</form>
@endif

<x-admin.table id="tbl" :paginator="$media" search="Search name or alt text…" gridable
  :filters="[['name' => 'folder', 'label' => 'Folder', 'options' => collect($folders)->mapWithKeys(fn ($f) => [$f => $f])->all()]]"
  :columns="[
    ['label' => 'Image', 'sort' => 'name'],
    ['label' => 'Folder'],
    ['label' => 'Size', 'align' => 'r', 'sort' => 'size'],
    ['label' => 'Used in'],
    ['label' => 'Uploaded', 'align' => 'r', 'sort' => 'date'],
    ['label' => '', 'align' => 'r'],
  ]"
  empty="No images yet. Upload some above.">
  @foreach ($media as $m)
    @php $used = $usage[$m->id]; @endphp
    <tr class="clickable" data-media="{{ $m->id }}">
      <td>
        <div class="cell-user">
          <span class="icon-circle" style="overflow:hidden;border-radius:10px;background:var(--surface-2)"><img src="{{ $m->url() }}" alt="" style="width:100%;height:100%;object-fit:cover"></span>
          <div style="min-width:0"><div class="n" style="overflow:hidden;text-overflow:ellipsis">{{ $m->name }}</div><div class="s">{{ $m->width && $m->height ? $m->width.'×'.$m->height : '—' }}</div></div>
        </div>
      </td>
      <td>{{ $m->folder ?: '—' }}</td>
      <td class="r">{{ $m->sizeLabel() }}</td>
      <td>@if ($used)<span class="badge success" title="{{ collect($used)->pluck('label')->implode("\n") }}">{{ count($used) }} place{{ count($used) === 1 ? '' : 's' }}</span>@else<span class="faint">Not used</span>@endif</td>
      <td class="r">{{ \App\Support\DisplayTime::format($m->created_at, 'd M Y') }}</td>
      <td class="r"><button type="button" class="btn btn-icon btn-sm" data-media="{{ $m->id }}" aria-label="Details for {{ $m->name }}"><span class="ms">more_horiz</span></button></td>
    </tr>
  @endforeach
  <x-slot:cards>
    @foreach ($media as $m)
      @php $used = $usage[$m->id]; @endphp
      <x-admin.grid-card :img="$m->url()" :title="$m->name" :sub="($m->width && $m->height ? $m->width.'×'.$m->height.' · ' : '').$m->sizeLabel()" data-media="{{ $m->id }}" style="cursor:pointer">
        <x-slot:badge>@if ($used)<span class="badge success"><span class="ms">public</span>In use</span>@endif</x-slot:badge>
        <x-slot:meta>@if ($m->folder)<span class="badge neutral"><span class="ms">folder</span>{{ $m->folder }}</span>@endif</x-slot:meta>
        <x-slot:foot>{{ $used ? count($used).' place'.(count($used) === 1 ? '' : 's') : 'Not used' }}</x-slot:foot>
      </x-admin.grid-card>
    @endforeach
  </x-slot:cards>
</x-admin.table>

{{-- One details template per image; the drawer clones it. --}}
@foreach ($media as $m)
<template id="media-{{ $m->id }}">
  <div class="stack" style="gap:14px">
    <div style="border:1px solid var(--line);border-radius:14px;overflow:hidden;background:repeating-conic-gradient(var(--surface-2) 0 25%,transparent 0 50%) 0 0/16px 16px"><img src="{{ $m->url() }}" alt="" style="display:block;width:100%;max-height:320px;object-fit:contain"></div>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <span class="badge neutral">{{ $m->width && $m->height ? $m->width.'×'.$m->height : 'Size unknown' }}</span>
      <span class="badge neutral">{{ $m->sizeLabel() }}</span>
      <span class="badge neutral">{{ $m->mime }}</span>
    </div>
    <div class="field"><label>Link</label>
      <div class="row" style="gap:8px"><input class="input" value="{{ $m->url() }}" readonly style="flex:1"><button type="button" class="btn btn-soft" data-copy="{{ $m->url() }}"><span class="ms">content_copy</span>Copy</button></div>
    </div>
    @if ($canEdit)
    <form method="POST" action="{{ route('admin.media.update', $m) }}" class="stack" style="gap:12px">
      @csrf @method('PUT')
      <div class="field"><label>Alt text <span class="faint">(describes the image for screen readers + Google)</span></label><input class="input" name="alt" value="{{ $m->alt }}" maxlength="255"></div>
      <div class="field"><label>Folder</label><select class="select" name="folder"><option value="">— None —</option>@foreach ($folders as $f)<option @selected($m->folder === $f)>{{ $f }}</option>@endforeach</select></div>
      <div><button class="btn btn-ink" type="submit"><span class="ms">save</span>Save details</button></div>
    </form>
    @endif
    <div>
      <div class="sec-title" style="font-size:14px">Used in</div>
      @forelse ($usage[$m->id] as $u)
        <a class="row" href="{{ $u['url'] }}" style="gap:8px;padding:6px 0;font-size:13px"><span class="ms" style="font-size:18px">link</span>{{ $u['label'] }}</a>
      @empty
        <div class="faint" style="font-size:13px">Not used anywhere yet.</div>
      @endforelse
    </div>
    @if ($canDelete)
    <form method="POST" action="{{ route('admin.media.destroy', $m) }}" data-confirm-title="Delete this image?" data-confirm="It is removed from the library for good." data-confirm-ok="Delete" data-confirm-danger>
      @csrf @method('DELETE')
      <button class="btn btn-danger" type="submit" @disabled($usage[$m->id]) @if ($usage[$m->id]) title="In use — replace it there first" @endif><span class="ms">delete</span>Delete image</button>
    </form>
    @endif
  </div>
</template>
@endforeach
@endsection

@push('scripts')
@include('admin.partials.list-js')
<script>
(() => {
  const { $, drawer } = Admin;
  document.addEventListener("click", ev => {
    const copy = ev.target.closest("[data-copy]");
    if (copy) { navigator.clipboard.writeText(copy.dataset.copy).then(() => Admin.toast("Link copied")); return; }
    const el = ev.target.closest("[data-media]");
    if (!el || ev.target.closest(".drawer, a, input, select")) return;
    const tpl = $("#media-" + el.dataset.media);
    if (!tpl) return;
    drawer({ title: "Image details", body: tpl.innerHTML, width: 460 });
  });
})();
</script>
@endpush
