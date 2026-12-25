@extends('admin.layouts.app', [
    'title' => $product->exists ? 'Edit product' : 'New product',
    'crumb' => 'Sales / Products',
    'navActive' => 'admin.products.index',
])

@php
    use Illuminate\Support\Facades\Storage;
    $action = $product->exists ? route('admin.products.update', $product) : route('admin.products.store');
    $specs = old('specs') ? array_map(null, old('specs.label', []), old('specs.value', [])) : collect($product->specs)->map(fn ($v, $k) => [$k, $v])->values()->all();
    $colorRows = old('colors') ?: collect($product->colors ?? [])->map(fn ($c) => [
        'name' => $c['name'] ?? '', 'hex' => $c['hex'] ?? '', 'existing_image' => $c['image'] ?? '', 'existing_cut' => $c['cut'] ?? '',
    ])->values()->all();
@endphp

@push('head')
<style>
  .req::after { content: " *"; color: var(--alert-t); }
  .web-card { border: 1px dashed var(--line-strong); }
  .web-card > summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: 12px; }
  .web-card > summary::-webkit-details-marker { display: none; }
  .web-card[open] > summary .chev { transform: rotate(180deg); }
  .chev { transition: transform .25s; margin-left: auto; }
  .media-tile { aspect-ratio: 1; }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div class="row wrap" style="gap:10px"><a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}"><span class="ms">arrow_back</span>Products</a><span class="lead">Fields marked * are needed for the app.</span></div>
  </div>

  <div class="form-layout">
    <nav class="card snav" aria-label="Form sections">
      <div class="snav-label">App (now)</div>
      <a href="#basic" class="on"><span class="ms">info</span>Basic</a>
      <a href="#photos"><span class="ms">photo_library</span>Photos</a>
      <a href="#colors"><span class="ms">palette</span>Colours</a>
      <a href="#specs"><span class="ms">list_alt</span>Specs</a>
      <a href="#brochure"><span class="ms">picture_as_pdf</span>Brochure</a>
      <div class="snav-label">Website (Step 16)</div>
      <a href="#web"><span class="ms">language</span>Product page</a>
      <a href="#seo"><span class="ms">travel_explore</span>SEO</a>
    </nav>

    <form class="form-sections" id="form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
      @csrf
      @if ($product->exists)@method('PUT')@endif

      <section class="card" id="basic">
        <div class="sec-title">Basic</div><div class="sec-sub">What staff see in the visit form product picker.</div>
        <div class="form-grid mt-3">
          <div class="field full @error('name') bad @enderror"><label class="req" for="fName">Name</label><input class="input" id="fName" name="name" value="{{ old('name', $product->name) }}" placeholder="e.g. Volt X1" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="field @error('sku') bad @enderror"><label for="fSku">SKU / model code</label><input class="input" id="fSku" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="e.g. SC-X1" style="text-transform:uppercase">@error('sku')<span class="err-msg">{{ $message }}</span>@enderror<span class="hint">Unique. Used to match rows in bulk upload.</span></div>
          <div class="field @error('product_category_id') bad @enderror"><label class="req" for="fCat">Category</label><select class="select" id="fCat" name="product_category_id" required><option value="">Choose…</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('product_category_id', $product->product_category_id) === $c->id)>{{ $c->name }}</option>@endforeach</select>@error('product_category_id')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="field full"><label for="fShort">Short description</label><textarea class="textarea" id="fShort" name="short_description" maxlength="500" rows="2" placeholder="One line, shown under the name in the app">{{ old('short_description', $product->short_description) }}</textarea></div>
          <div class="field"><label for="fSort">Sort order</label><input class="input" id="fSort" name="sort_order" inputmode="numeric" value="{{ old('sort_order', $product->sort_order ?? 0) }}"><span class="hint">Lower shows first in the app.</span></div>
          <div class="field"><label>Shown in the app</label><div class="row"><label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))><i></i></label><span class="faint" style="font-size:12.5px">Off = hidden on next sync, old reports keep it</span></div></div>
        </div>
      </section>

      <section class="card" id="photos">
        <div class="sec-title">Photos</div><div class="sec-sub">JPG, PNG or WebP, up to 5 MB each. The first one is the cover.</div>
        @if ($product->exists && count((array) $product->images))
        <div class="media-grid mt-3">
          @foreach ((array) $product->images as $path)
            <div class="media-tile" style="position:relative;background:var(--surface);border:1px solid var(--line);border-radius:10px;overflow:hidden">
              <img src="{{ Storage::disk('public')->url($path) }}" alt="" style="width:100%;height:100%;object-fit:contain;padding:6px">
              <label class="row" style="gap:6px;font-size:12px;margin-top:4px"><input type="checkbox" class="check" name="remove_images[]" value="{{ $path }}">Remove</label>
            </div>
          @endforeach
        </div>
        @endif
        <label class="dropzone mt-3" id="dz"><input type="file" accept="image/*" multiple name="images[]" id="fPhotos"><span class="ms">add_photo_alternate</span><b>Drop photos here or click to choose</b><span>Added when you save</span></label>
        @error('images.*')<span class="err-msg">{{ $message }}</span>@enderror
        <div class="row mt-4" style="gap:12px;align-items:flex-start">
          <div style="width:88px;height:88px;flex:0 0 auto;border:1px solid var(--line);border-radius:10px;display:flex;align-items:center;justify-content:center;overflow:hidden;background:repeating-conic-gradient(var(--surface) 0 25%,transparent 0 50%) 0 0/14px 14px">
            @if ($product->cutout)<img src="{{ Storage::disk('public')->url($product->cutout) }}" alt="" style="width:100%;height:100%;object-fit:contain;padding:6px">@else<span class="ms faint">image</span>@endif
          </div>
          <div class="field" style="flex:1"><label>Cut-out (no background)</label><input type="file" accept="image/png,image/webp" name="cutout">
            <span class="hint">Optional. Transparent PNG/WebP of the cover photo, shown only on the website's Scooters page. Other pages keep the cover.</span>
            @if ($product->cutout)<label class="row" style="gap:6px;font-size:13px;margin-top:6px"><input type="checkbox" class="check" name="remove_cutout" value="1">Remove cut-out</label>@endif
            @error('cutout')<span class="err-msg">{{ $message }}</span>@enderror
          </div>
        </div>
      </section>

      <section class="card" id="colors">
        <div class="row"><div><div class="sec-title">Colours</div><div class="sec-sub">One photo per colour. In the app, swatches let staff swap the photo. Leave empty for products with no colour variants.</div></div><span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="addColor"><span class="ms">add</span>Add colour</button></div>
        <div class="stack mt-3" id="colorRows" style="gap:12px">
          @foreach ($colorRows as $i => $row)
            @include('admin.products._color-row', ['i' => $i, 'row' => $row])
          @endforeach
        </div>
        @error('colors.*.photo')<span class="err-msg">{{ $message }}</span>@enderror
        @error('colors.*.name')<span class="err-msg">{{ $message }}</span>@enderror
      </section>

      <section class="card" id="specs">
        <div class="row"><div><div class="sec-title">Specs</div><div class="sec-sub">Label → value. The app shows them as a list ("Voltage: 60 V").</div></div><span class="spacer"></span><button type="button" class="btn btn-ghost btn-sm" id="addSpec"><span class="ms">add</span>Add row</button></div>
        <div class="stack mt-3" id="specRows" style="gap:8px">
          @forelse ($specs as [$label, $value])
            <div class="row spec-row" style="gap:8px"><input class="input" name="specs[label][]" value="{{ $label }}" placeholder="Label, e.g. Voltage"><input class="input" name="specs[value][]" value="{{ $value }}" placeholder="Value, e.g. 60 V"><button type="button" class="btn btn-icon btn-sm rm-spec" aria-label="Remove row"><span class="ms">close</span></button></div>
          @empty
            <div class="row spec-row" style="gap:8px"><input class="input" name="specs[label][]" placeholder="Label, e.g. Voltage"><input class="input" name="specs[value][]" placeholder="Value, e.g. 60 V"><button type="button" class="btn btn-icon btn-sm rm-spec" aria-label="Remove row"><span class="ms">close</span></button></div>
          @endforelse
        </div>
      </section>

      <section class="card" id="brochure">
        <div class="row"><div><div class="sec-title">Brochures</div><div class="sec-sub">PDFs for this scooter. Published ones show on its website page; the app shares the first one.</div></div><span class="spacer"></span>
          @if ($product->exists)@can('viewAny', App\Models\Brochure::class)<a class="btn btn-ghost btn-sm" href="{{ route('admin.brochures.index', ['product' => $product->id, 'new' => 1]) }}"><span class="ms">add</span>Add / manage</a>@endcan @endif
        </div>
        @if ($product->exists)
          <div class="stack mt-3" style="gap:8px">
            @forelse ($product->brochures as $b)
              <a class="up-chip" href="{{ $b->fileUrl() }}" target="_blank" rel="noopener"><span class="ms">picture_as_pdf</span><span class="n">{{ $b->title }}</span><small>{{ $b->sizeLabel() }} · {{ $b->is_published ? 'Published' : 'Hidden' }}</small></a>
            @empty
              <div class="faint" style="font-size:13px">No brochures yet.</div>
            @endforelse
          </div>
        @else
          <div class="faint mt-3" style="font-size:13px">Save the product first, then add brochures under Resources › Brochures.</div>
        @endif
      </section>

      <details class="card web-card" id="web">
        <summary><span class="icon-circle" style="background:var(--g-lilac);border:0"><span class="ms">language</span></span><div><div class="sec-title">Website product page <span class="tag web">Step 16</span></div><div class="sec-sub">Saved now; the public site is built in Step 16.</div></div><span class="ms chev">expand_more</span></summary>
        <div class="form-grid mt-3">
          <div class="field full"><label for="fDesc">Long description</label><textarea class="textarea" id="fDesc" name="description" rows="4">{{ old('description', $product->description) }}</textarea></div>
          <div class="field"><label for="fPrice">Starting price (₹)</label><input class="input" id="fPrice" name="price" inputmode="numeric" value="{{ old('price', $product->price) }}"><span class="hint">Never shown in the app.</span></div>
          <div class="field"><label>Show price on website</label><div class="row"><label class="switch"><input type="checkbox" name="show_price" value="1" @checked(old('show_price', $product->show_price))><i></i></label><span class="faint" style="font-size:12.5px">Off = "Price on request"</span></div></div>
          <div class="field"><label>Featured on home page</label><label class="switch"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))><i></i></label></div>
        </div>
        <div class="callout mt-3"><span class="ms">info</span><div>More website fields (tagline, hero stats, colours, riding modes, gallery, related products) come with Step 16. See <span class="faint">docs/implementation/16</span>.</div></div>
      </details>

      <details class="card web-card" id="seo">
        <summary><span class="icon-circle" style="background:var(--g-mint);border:0"><span class="ms">travel_explore</span></span><div><div class="sec-title">SEO <span class="tag web">Step 16</span></div><div class="sec-sub">How the product looks in Google.</div></div><span class="ms chev">expand_more</span></summary>
        <div class="form-grid mt-3">
          <div class="field full"><label for="mT">Meta title</label><input class="input" id="mT" name="meta_title" maxlength="255" value="{{ old('meta_title', $product->meta_title) }}"></div>
          <div class="field full"><label for="mD">Meta description</label><textarea class="textarea" id="mD" name="meta_description" maxlength="300" rows="2">{{ old('meta_description', $product->meta_description) }}</textarea></div>
        </div>
      </details>

      <div class="savebar">
        <span class="ms">save</span><span>{{ $product->exists ? 'Edit product' : 'New product' }}</span>
        <span class="spacer"></span>
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}">Cancel</a>
        <button type="submit" class="btn btn-brand btn-sm"><span class="ms">check</span>Save</button>
      </div>
    </form>
  </div>

  {{-- spec row template --}}
  <template id="specTpl">
    <div class="row spec-row" style="gap:8px"><input class="input" name="specs[label][]" placeholder="Label, e.g. Voltage"><input class="input" name="specs[value][]" placeholder="Value, e.g. 60 V"><button type="button" class="btn btn-icon btn-sm rm-spec" aria-label="Remove row"><span class="ms">close</span></button></div>
  </template>

  {{-- colour row template (__I__ → a fresh index in JS) --}}
  <template id="colorTpl">@include('admin.products._color-row', ['i' => '__I__', 'row' => []])</template>

  @include('admin.partials.form-errors-style')
@endsection

@push('scripts')
<script>
  const { $, $$ } = Admin;
  $("#addSpec")?.addEventListener("click", () => $("#specRows").appendChild($("#specTpl").content.cloneNode(true)));
  document.addEventListener("click", ev => { if (ev.target.closest(".rm-spec")) ev.target.closest(".spec-row").remove(); });

  // Colours: each new row gets a unique index so name/hex/photo stay grouped server-side.
  let colorIdx = {{ count($colorRows) }};
  $("#addColor")?.addEventListener("click", () => {
    const html = $("#colorTpl").innerHTML.replaceAll("__I__", "new" + (colorIdx++));
    $("#colorRows").insertAdjacentHTML("beforeend", html);
  });
  document.addEventListener("click", ev => { if (ev.target.closest(".rm-color")) ev.target.closest(".color-row").remove(); });
  // Open the Website / SEO details if they hold a validation error
  @if ($errors->hasAny(['description','price','meta_title','meta_description']))
    document.getElementById("web").open = document.getElementById("seo").open = true;
  @endif
</script>
@endpush
