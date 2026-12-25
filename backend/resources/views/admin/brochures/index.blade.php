@extends('admin.layouts.app', ['title' => 'Brochures', 'crumb' => 'Resources'])

@section('content')
@php
  $canCreate = auth()->user()->can('create', App\Models\Brochure::class);
  $canEdit = auth()->user()->can('update', App\Models\Brochure::class);
  $canDelete = auth()->user()->can('delete', App\Models\Brochure::class);
  $thumb = fn ($b) => ($b->product && collect($b->product->images)->first()) ? \Illuminate\Support\Facades\Storage::disk('public')->url(collect($b->product->images)->first()) : null;
@endphp
<div class="page-head">
  <div class="lead">PDF brochures for the scooters: spec sheets, catalogues, offers. Published ones show on the scooter's website page; the app shares the first one.</div>
  <div class="actions">@if ($canCreate)<button class="btn btn-ink" type="button" data-brochure="new"><span class="ms">add</span>New brochure</button>@endif</div>
</div>

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Brochures</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $stats['published'] }} published</div></div>
  <div class="card"><div class="stat-label">Scooters covered</div><div class="stat-value" data-count="{{ $stats['products'] }}">{{ $stats['products'] }}</div><div class="stat-cap">of {{ $products->count() }} products</div></div>
  <div class="card lilac"><div class="stat-label">Website downloads</div><div class="stat-value" data-count="{{ $stats['downloads'] }}">{{ $stats['downloads'] }}</div><div class="stat-cap">all time</div></div>
</div>

<x-admin.table id="tbl" :paginator="$brochures" search="Search title…" gridable
  :filters="[
    ['name' => 'product', 'label' => 'Scooter', 'options' => ['general' => 'General catalogue'] + $products->pluck('name', 'id')->all()],
    ['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'hidden' => 'Hidden']],
  ]"
  :columns="[
    ['label' => 'Brochure', 'sort' => 'title'],
    ['label' => 'Scooter'],
    ['label' => 'Size', 'align' => 'r'],
    ['label' => 'Status'],
    ['label' => 'Downloads', 'align' => 'r', 'sort' => 'downloads'],
    ['label' => '', 'align' => 'r'],
  ]"
  empty="No brochures yet.">
  @foreach ($brochures as $b)
    <tr @if ($canEdit) class="clickable" data-brochure="{{ $b->id }}" @endif>
      <td><div class="cell-user"><span class="icon-circle" style="background:var(--g-lilac);border:0;color:var(--brand-strong)"><span class="ms">picture_as_pdf</span></span><div style="min-width:0"><div class="n">{{ $b->title }}</div><div class="s">Order {{ $b->sort_order }}</div></div></div></td>
      <td>{{ $b->product?->name ?: 'General catalogue' }}</td>
      <td class="r">{{ $b->sizeLabel() }}</td>
      <td><span class="badge {{ $b->is_published ? 'success' : 'neutral' }}">{{ $b->is_published ? 'Published' : 'Hidden' }}</span></td>
      <td class="r">{{ $b->downloads }}</td>
      <td class="r"><x-admin.row-actions :view="$b->fileUrl()" view-new-tab :edit="null" :delete="$canDelete ? route('admin.brochures.destroy', $b) : null" :name="$b->title" /></td>
    </tr>
  @endforeach
  <x-slot:cards>
    @foreach ($brochures as $b)
      <x-admin.grid-card :img="$thumb($b)" icon="picture_as_pdf" fit="contain" :title="$b->title" :sub="($b->product?->name ?: 'General catalogue').' · '.$b->sizeLabel()" data-brochure="{{ $canEdit ? $b->id : '' }}" style="{{ $canEdit ? 'cursor:pointer' : '' }}">
        <x-slot:badge><span class="badge neutral"><span class="ms">picture_as_pdf</span>PDF</span></x-slot:badge>
        <x-slot:meta><span class="badge {{ $b->is_published ? 'success' : 'neutral' }}">{{ $b->is_published ? 'Published' : 'Hidden' }}</span></x-slot:meta>
        <x-slot:foot>{{ $b->downloads }} download{{ $b->downloads === 1 ? '' : 's' }}</x-slot:foot>
        <x-slot:actions><x-admin.row-actions :view="$b->fileUrl()" view-new-tab :edit="null" :delete="$canDelete ? route('admin.brochures.destroy', $b) : null" :name="$b->title" /></x-slot:actions>
      </x-admin.grid-card>
    @endforeach
  </x-slot:cards>
</x-admin.table>

@if ($canCreate)<template id="brochure-new">@include('admin.brochures._form', ['b' => new App\Models\Brochure(['product_id' => ctype_digit((string) request('product')) ? (int) request('product') : null, 'is_published' => true])])</template>@endif
@if ($canEdit)
  @foreach ($brochures as $b)<template id="brochure-{{ $b->id }}">@include('admin.brochures._form', ['b' => $b])</template>@endforeach
@endif
@endsection

@push('scripts')
@include('admin.partials.list-js')
<script>
(() => {
  const { $, drawer } = Admin;
  const open = id => {
    const tpl = $("#brochure-" + id);
    if (tpl) drawer({ title: id === "new" ? "New brochure" : "Edit brochure", body: tpl.innerHTML, width: 480 });
  };
  document.addEventListener("click", ev => {
    const el = ev.target.closest("[data-brochure]");
    if (!el || !el.dataset.brochure || ev.target.closest(".drawer, .row-acts, a, input, label, select")) return;
    open(el.dataset.brochure);
  });
  // Reopen the form that failed validation, or "Add" from a product page (?new=1).
  const failed = @json($errors->brochure->any() ? (string) old('_brochure') : null);
  if (failed) document.addEventListener("DOMContentLoaded", () => open(failed));
  else if (new URLSearchParams(location.search).get("new") === "1") document.addEventListener("DOMContentLoaded", () => open("new"));
})();
</script>
@endpush
