@extends('admin.layouts.app', ['title' => 'Products', 'crumb' => 'Sales'])

@section('content')
<div data-tabs-scope>
  <div class="page-head">
    <div class="lead">The product list the app uses in visit reports. Website fields come with Step 16. Hidden products stay in old reports.</div>
    <div class="actions">
      <div class="tabs"><button class="tab on" data-tab="p">Products</button><button class="tab" data-tab="c">Categories</button></div>
      @can('create', App\Models\Product::class)
      <a class="btn btn-ghost" href="{{ route('admin.products.import') }}"><span class="ms">upload_file</span>Bulk upload</a>
      <a class="btn btn-ink" href="{{ route('admin.products.create') }}"><span class="ms">add</span>New product</a>
      @endcan
    </div>
  </div>

  {{-- Products tab --}}
  <div data-panel="p">
    <div class="stat-strip" style="margin-bottom:18px">
      <div class="card mint"><div class="stat-label">Products</div><div class="stat-value" data-count="{{ $stats['total'] }}">{{ $stats['total'] }}</div><div class="stat-cap">{{ $stats['categories'] }} categories</div></div>
      <div class="card"><div class="stat-label">Shown in the app</div><div class="stat-value" data-count="{{ $stats['shown'] }}">{{ $stats['shown'] }}</div><div class="stat-cap">{{ $stats['hidden'] }} hidden</div></div>
      <div class="card lilac"><div class="stat-label">Missing photos or specs</div><div class="stat-value" data-count="{{ $stats['incomplete'] }}">{{ $stats['incomplete'] }}</div><div class="stat-cap">Field staff can't show these well</div></div>
      <div class="card"><div class="stat-label">Used in visits this month</div><div class="stat-value" data-count="{{ $stats['deal_lines'] }}">{{ $stats['deal_lines'] }}</div><div class="stat-cap">deal lines</div></div>
    </div>

    @php
      $canEdit = auth()->user()->can('update', App\Models\Product::class);
      $canDelete = auth()->user()->can('delete', App\Models\Product::class);
      $acts = fn ($p) => ['view' => route('admin.products.show', $p), 'edit' => $canEdit ? route('admin.products.edit', $p) : null,
        'delete' => $canDelete && ! $p->visit_items_count ? route('admin.products.destroy', $p) : null,
        'blocked' => $canDelete && $p->visit_items_count ? 'Used in visit reports — hide it instead' : null, 'name' => $p->name];
    @endphp
    <x-admin.table id="tbl" :paginator="$products" search="Search name or SKU…" gridable
      :filters="[
        ['name' => 'category', 'label' => 'Category', 'options' => $categories->pluck('name', 'id')->all()],
        ['name' => 'status', 'label' => 'Status', 'options' => ['shown' => 'Shown in app', 'hidden' => 'Hidden']],
      ]"
      :columns="array_filter([
        $canEdit ? ['label' => ''] : null,
        ['label' => 'Product', 'sort' => 'name'],
        ['label' => 'Category', 'sort' => 'category'],
        ['label' => 'Specs', 'align' => 'r'],
        ['label' => 'Photos', 'align' => 'r'],
        ['label' => 'Shown', 'sort' => 'order'],
        ['label' => 'In visits', 'align' => 'r', 'sort' => 'used'],
        ['label' => '', 'align' => 'r'],
      ])"
      empty="No products match these filters.">
      @foreach ($products as $p)
        <tr class="clickable" data-href="{{ route('admin.products.show', $p) }}">
          @if ($canEdit)<td><input type="checkbox" class="check" data-sel="{{ $p->id }}" aria-label="Select {{ $p->name }}"></td>@endif
          <td>
            <div class="cell-user">
              @php $cover = collect($p->images)->first(); @endphp
              <span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong);overflow:hidden">@if ($cover)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($cover) }}" alt="" style="width:100%;height:100%;object-fit:contain;padding:3px">@else<span class="ms">inventory_2</span>@endif</span>
              <div><div class="n">{{ $p->name }}</div><div class="s">{{ $p->sku ?: '—' }}</div></div>
            </div>
          </td>
          <td>{{ $p->category?->name ?: '—' }}</td>
          <td class="r">{{ count((array) $p->specs) ?: '—' }}</td>
          <td class="r">{{ count((array) $p->images) ?: '—' }}</td>
          <td>
            @if ($canEdit)
              <span class="toggle-cell {{ $p->is_active ? 'on' : '' }}" onclick="event.stopPropagation()">
                <label class="switch" title="Show in the app">
                  <input type="checkbox" class="row-shown" data-id="{{ $p->id }}" @checked($p->is_active) aria-label="Show {{ $p->name }} in the app"><i></i>
                </label>
                <span class="state">{{ $p->is_active ? 'Shown' : 'Hidden' }}</span>
              </span>
            @else
              <span class="badge {{ $p->is_active ? 'success' : 'neutral' }}">{{ $p->is_active ? 'Shown' : 'Hidden' }}</span>
            @endif
          </td>
          <td class="r" title="{{ $p->visit_items_count ? 'Used in '.$p->visit_items_count.' visit report line(s)' : 'Not in any visit report yet' }}">@if ($p->visit_items_count)<b>{{ $p->visit_items_count }}</b>@else<span class="faint">0</span>@endif</td>
          <td class="r"><x-admin.row-actions :view="$acts($p)['view']" :edit="$acts($p)['edit']" :delete="$acts($p)['delete']" :blocked="$acts($p)['blocked']" :name="$p->name" /></td>
        </tr>
      @endforeach
      <x-slot:cards>
        @foreach ($products as $p)
          @php $cover = collect($p->images)->first(); $a = $acts($p); @endphp
          <x-admin.grid-card :href="$a['view']" :img="$cover ? \Illuminate\Support\Facades\Storage::disk('public')->url($cover) : null" icon="inventory_2" fit="contain" :title="$p->name" :sub="($p->sku ?: 'No SKU').' · '.($p->category?->name ?: 'No category')">
            @if ($canEdit)<input type="checkbox" class="check" data-sel="{{ $p->id }}" aria-label="Select {{ $p->name }}">@endif
            <x-slot:badge>@if (count((array) $p->images))<span class="badge neutral"><span class="ms">photo_library</span>{{ count((array) $p->images) }}</span>@else<span class="badge warn"><span class="ms">hide_image</span>No photos</span>@endif</x-slot:badge>
            <x-slot:meta>
              @if ($canEdit)
                <span class="toggle-cell {{ $p->is_active ? 'on' : '' }}">
                  <label class="switch" title="Show in the app"><input type="checkbox" class="row-shown" data-id="{{ $p->id }}" @checked($p->is_active) aria-label="Show {{ $p->name }} in the app"><i></i></label>
                  <span class="state">{{ $p->is_active ? 'Shown' : 'Hidden' }}</span>
                </span>
              @else
                <span class="badge {{ $p->is_active ? 'success' : 'neutral' }}"><span class="ms">{{ $p->is_active ? 'visibility' : 'visibility_off' }}</span>{{ $p->is_active ? 'In app' : 'Hidden' }}</span>
              @endif
              <span>{{ count((array) $p->specs) }} specs</span>
            </x-slot:meta>
            <x-slot:foot>{{ $p->visit_items_count ? 'In '.$p->visit_items_count.' visit report line(s)' : 'Not in any visit report yet' }}</x-slot:foot>
            <x-slot:actions><x-admin.row-actions :view="$a['view']" :edit="$a['edit']" :delete="$a['delete']" :blocked="$a['blocked']" :name="$p->name" /></x-slot:actions>
          </x-admin.grid-card>
        @endforeach
      </x-slot:cards>
    </x-admin.table>
  </div>

  {{-- Categories tab --}}
  <div data-panel="c" hidden>
    @can('create', App\Models\ProductCategory::class)
    <div class="row" style="justify-content:flex-end;margin-bottom:14px"><button class="btn btn-ink" id="newCat" type="button"><span class="ms">add</span>New category</button></div>
    @endcan
    <div class="grid grid-4" id="cats">
      @forelse ($categories as $i => $c)
        <div class="card {{ ['mint','lilac','sage','lilac-r'][$i % 4] }} hover">
          <div class="card-head"><div><div class="title">{{ $c->name }}</div><div class="sub">{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }}</div></div>
            @can('update', $c)<button class="btn btn-icon btn-sm edit-cat" type="button" aria-label="Edit {{ $c->name }}"
              data-id="{{ $c->id }}" data-name="{{ $c->name }}" data-slug="{{ $c->slug }}" data-sort="{{ $c->sort_order }}" data-active="{{ $c->is_active ? 1 : 0 }}"><span class="ms">edit</span></button>@endcan
          </div>
          <div class="faint" style="font-size:12.5px">/{{ $c->slug }} · sort {{ $c->sort_order }}@unless ($c->is_active) · <b>hidden</b>@endunless</div>
        </div>
      @empty
        <div class="empty" style="grid-column:1/-1"><span class="ms">category</span>No categories yet.</div>
      @endforelse
    </div>
  </div>
</div>

@can('update', App\Models\Product::class)
{{-- Bulk bar --}}
<div class="bulkbar" id="bulk" role="toolbar" aria-label="Selected products" hidden>
  <span><b id="selN">0</b> selected</span>
  <button class="btn btn-sm" data-b="show"><span class="ms">visibility</span>Show in app</button>
  <button class="btn btn-sm" data-b="hide"><span class="ms">visibility_off</span>Hide</button>
  <button class="btn btn-sm" data-b="category"><span class="ms">category</span>Category</button>
  @can('delete', App\Models\Product::class)<button class="btn btn-sm del" data-b="delete"><span class="ms">delete</span>Delete</button>@endcan
  <button class="btn btn-sm btn-icon" data-b="clear" aria-label="Clear selection"><span class="ms">close</span></button>
</div>

{{-- Hidden forms the JS submits --}}
<form id="bulkForm" method="POST" action="{{ route('admin.products.bulk') }}" hidden>@csrf
  <input type="hidden" name="action" id="bulkAction">
  <input type="hidden" name="category_id" id="bulkCategory">
  <div id="bulkIds"></div>
</form>
@endcan

@can('create', App\Models\ProductCategory::class)
<template id="catForm">
  <form id="cf" method="POST" action="{{ route('admin.categories.store') }}">
    @csrf
    <input type="hidden" name="_method" id="cfMethod">
    <div class="form-grid">
      <div class="field full @error('name') bad @enderror"><label for="k1">Name</label><input class="input" id="k1" name="name" value="{{ old('name') }}" placeholder="e.g. Scooters" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field"><label for="k2">Slug</label><input class="input" id="k2" name="slug" value="{{ old('slug') }}" placeholder="auto from name"></div>
      <div class="field"><label for="k3">Sort order</label><input class="input" id="k3" name="sort_order" inputmode="numeric" value="{{ old('sort_order', 0) }}"></div>
      <div class="field"><label>Shown in the app</label><label class="switch"><input type="checkbox" name="is_active" value="1" checked><i></i></label></div>
    </div>
  </form>
</template>
@endcan

@include('admin.partials.form-errors-style')
@endsection

@push('scripts')
<script>
  const { drawer, $, $$, modal } = Admin;
  const catStoreUrl = @json(route('admin.categories.store'));

  // Open the categories tab if asked (after a redirect)
  if (new URLSearchParams(location.search).get("tab") === "c") {
    document.addEventListener("admin:ready", () => $$('.tabs .tab').forEach(b => { if (b.dataset.tab === "c") b.click(); }));
  }

  @can('update', App\Models\Product::class)
  // Per-row "show in app" toggle → bulk show/hide with one id
  $$(".row-shown").forEach(cb => cb.addEventListener("change", () => {
    const cell = cb.closest(".toggle-cell");
    if (cell) { cell.classList.toggle("on", cb.checked); cell.querySelector(".state").textContent = cb.checked ? "Shown" : "Hidden"; }
    submitBulk(cb.checked ? "show" : "hide", [cb.dataset.id]);
  }));

  // Selection + bulk bar
  const sel = new Set();
  const bar = $("#bulk"), selN = $("#selN");
  function paint() {
    selN.textContent = sel.size;
    bar.hidden = sel.size === 0;
  }
  $$("[data-sel]").forEach(cb => cb.addEventListener("change", () => {
    cb.checked ? sel.add(cb.dataset.sel) : sel.delete(cb.dataset.sel);
    paint();
  }));
  function submitBulk(action, ids, categoryId = "") {
    const f = $("#bulkForm");
    $("#bulkAction").value = action;
    $("#bulkCategory").value = categoryId;
    $("#bulkIds").innerHTML = ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join("");
    f.submit();
  }
  bar?.addEventListener("click", ev => {
    const b = ev.target.closest("[data-b]"); if (!b) return;
    const action = b.dataset.b, ids = [...sel];
    if (action === "clear") { sel.clear(); $$("[data-sel]").forEach(c => c.checked = false); return paint(); }
    if (!ids.length) return;
    if (action === "delete" && !confirm(`Delete ${ids.length} product(s)? Products used in reports are kept.`)) return;
    if (action === "category") {
      const opts = @json($categories->pluck('name', 'id'));
      modal({ title: `Move ${ids.length} products`, body:
        `<div class="field mt-2"><label>New category</label><select class="select" id="mvCat">` +
        Object.entries(opts).map(([id, n]) => `<option value="${id}">${n}</option>`).join("") + `</select></div>`,
        foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" id="mvGo" type="button">Move</button>` });
      setTimeout(() => { const go = $("#mvGo"); if (go) go.onclick = () => submitBulk("category", ids, $("#mvCat").value); }, 50);
      return;
    }
    submitBulk(action, ids);
  });
  @endcan

  @can('create', App\Models\ProductCategory::class)
  // Category drawer (new + edit)
  function openCat(data) {
    const html = $("#catForm").innerHTML;
    drawer({ title: data ? "Edit category" : "New category", body: html,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="cf">Save</button>` });
    setTimeout(() => {
      const f = $("#cf");
      if (!f) return;
      if (data) {
        f.action = catStoreUrl + "/" + data.id;
        $("#cfMethod").value = "PUT";
        f.querySelector('[name=name]').value = data.name;
        f.querySelector('[name=slug]').value = data.slug;
        f.querySelector('[name=sort_order]').value = data.sort;
        f.querySelector('[name=is_active]').checked = data.active === "1";
      } else {
        f.action = catStoreUrl;
        $("#cfMethod").value = "";
      }
    }, 40);
  }
  $("#newCat")?.addEventListener("click", () => openCat(null));
  $$(".edit-cat").forEach(b => b.addEventListener("click", () => openCat(b.dataset)));
  @endcan
</script>
@endpush
