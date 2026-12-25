@extends('admin.layouts.app', [
    'title' => $product->name,
    'crumb' => 'Sales / Products',
    'navActive' => 'admin.products.index',
])

@php
    use App\Support\Money;
    use Illuminate\Support\Facades\Storage;
    $images = (array) $product->images;
    $cover = $images[0] ?? null;
    $checks = [
        'A photo' => (bool) $cover,
        'A short description' => filled($product->short_description),
        'At least one spec' => count((array) $product->specs) > 0,
        'A category' => (bool) $product->category,
        'An SKU' => filled($product->sku),
    ];
    $done = count(array_filter($checks));
    $pct = (int) round($done / count($checks) * 100);
@endphp

@push('head')
<style>
  .check-list { display: flex; flex-direction: column; gap: 6px; }
  .check-list div { display: flex; gap: 8px; align-items: center; font-size: 13px; }
  .check-list .ms { font-size: 18px; }
  .media-tile { aspect-ratio: 1; }
</style>
@endpush

@section('content')
<div data-tabs-scope>
  <div class="page-head">
    <div class="row wrap" style="gap:10px">
      <a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}"><span class="ms">arrow_back</span>Products</a>
      <span class="row" style="gap:6px">
        <span class="badge {{ $product->is_active ? 'success' : 'neutral' }}">{{ $product->is_active ? 'Shown in app' : 'Hidden' }}</span>
        @if ($product->category)<span class="badge brand">{{ $product->category->name }}</span>@endif
      </span>
    </div>
    <div class="actions">
      @can('create', App\Models\Product::class)
      <form method="POST" action="{{ route('admin.products.duplicate', $product) }}">@csrf<button class="btn btn-ghost" type="submit"><span class="ms">content_copy</span>Duplicate</button></form>
      @endcan
      @can('delete', $product)
      <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product? If it is used in reports it will be kept.')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit"><span class="ms">delete</span>Delete</button></form>
      @endcan
      @can('update', $product)<a class="btn btn-ink" href="{{ route('admin.products.edit', $product) }}"><span class="ms">edit</span>Edit</a>@endcan
    </div>
  </div>

  <div class="grid grid-side">
    <div class="stack">
      <div class="card">
        <div class="grid grid-2" style="gap:20px;align-items:start">
          <div>
            <div class="pimg hero-img" style="aspect-ratio:4/3;border-radius:12px;background:var(--g-mint);display:flex;align-items:center;justify-content:center;overflow:hidden">
              @if ($cover)<img src="{{ Storage::disk('public')->url($cover) }}" alt="{{ $product->name }}" style="width:100%;height:100%;object-fit:contain;padding:10px">@else<span class="ms" style="font-size:48px;color:var(--brand-strong)">inventory_2</span>@endif
            </div>
            @if (count($images) > 1)
            <div class="thumbs" style="display:flex;gap:8px;margin-top:8px">@foreach ($images as $img)<img src="{{ Storage::disk('public')->url($img) }}" alt="" style="width:56px;height:56px;object-fit:contain;padding:4px;background:var(--surface);border:1px solid var(--line);border-radius:8px">@endforeach</div>
            @endif
          </div>
          <div>
            <div class="faint" style="font-size:12.5px">{{ $product->sku ?: 'No SKU' }}</div>
            <h2 style="font-size:28px;letter-spacing:-.02em;margin-top:4px">{{ $product->name }}</h2>
            <p class="muted mt-1">{{ $product->short_description ?: '—' }}</p>
            <div class="kv mt-3">
              <div><span>Category</span><b>{{ $product->category?->name ?: '—' }}</b></div>
              <div><span>Sort order</span><b>{{ $product->sort_order }}</b></div>
              <div><span>Specs</span><b>{{ count((array) $product->specs) }}</b></div>
              <div><span>Photos</span><b>{{ count($images) }}</b></div>
            </div>
            @if (count((array) $product->colors))
            <div class="mt-3">
              <div class="faint" style="font-size:12.5px;margin-bottom:6px">Colours</div>
              <div class="row wrap" style="gap:10px">
                @foreach ((array) $product->colors as $c)
                  <span class="row" style="gap:6px;font-size:13px"><span style="width:18px;height:18px;border-radius:50%;background:{{ $c['hex'] ?? '#888' }};border:1px solid var(--line);display:inline-block"></span>{{ $c['name'] ?? '' }}</span>
                @endforeach
              </div>
            </div>
            @endif
          </div>
        </div>
      </div>

      <div class="card">
        <div class="tabs">
          <button class="tab on" data-tab="specs">Specs</button>
          <button class="tab" data-tab="media">Photos &amp; brochure</button>
          <button class="tab" data-tab="visits">Visits</button>
        </div>

        <div class="mt-3" data-panel="specs">
          @if (count((array) $product->specs))
            <div class="kv">@foreach ((array) $product->specs as $label => $value)<div><span>{{ $label }}</span><b>{{ $value }}</b></div>@endforeach</div>
          @else
            <div class="empty"><span class="ms">list_alt</span>No specs yet.</div>
          @endif
        </div>

        <div class="mt-3" data-panel="media" hidden>
          @if (count($images))
            <div class="media-grid">@foreach ($images as $img)<div class="media-tile" style="background:var(--surface);border:1px solid var(--line);border-radius:10px;overflow:hidden"><img src="{{ Storage::disk('public')->url($img) }}" alt="" style="width:100%;height:100%;object-fit:contain;padding:8px"></div>@endforeach</div>
          @else
            <div class="empty"><span class="ms">photo_library</span>No photos yet.</div>
          @endif
          <div class="file-row mt-3">
            @if ($product->brochure_path)
              <a class="btn btn-ghost btn-sm" href="{{ Storage::disk('public')->url($product->brochure_path) }}" target="_blank"><span class="ms">picture_as_pdf</span>Brochure PDF</a>
            @else
              <span class="faint">No brochure.</span>
            @endif
          </div>
        </div>

        <div class="mt-3" data-panel="visits" hidden>
          <div class="table-wrap"><table class="tbl"><thead><tr><th>Visit</th><th>Employee</th><th>Store</th><th class="r">Qty</th><th class="r">Deal</th></tr></thead><tbody>
            @forelse ($lines as $line)
              <tr @if ($line->visit)class="clickable" data-href="{{ route('admin.visits.show', $line->visit) }}"@endif>
                <td>{{ \App\Support\DisplayTime::format($line->visit?->submitted_at, 'd M Y') }}</td>
                <td>{{ $line->visit?->employee?->name ?: '—' }}</td>
                <td>{{ $line->visit?->customer?->name ?: '—' }}</td>
                <td class="r">{{ $line->quantity ? rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') : '—' }}</td>
                <td class="r">{{ $line->deal_amount !== null ? Money::inr($line->deal_amount) : '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="5"><div class="empty"><span class="ms">storefront</span>Not used in visits this month.</div></td></tr>
            @endforelse
          </tbody></table></div>
          @if ($lines->hasPages())<div class="mt-2">{{ $lines->withQueryString()->links() }}</div>@endif
        </div>
      </div>
    </div>

    <div class="stack">
      <div class="card mint">
        <div class="card-head"><div><div class="title">In the app</div><div class="sub">Visit report product list</div></div>
          @can('update', $product)
          <div class="right">
            <form method="POST" action="{{ route('admin.products.bulk') }}" id="activeForm">@csrf
              <input type="hidden" name="action" value="{{ $product->is_active ? 'hide' : 'show' }}">
              <input type="hidden" name="ids[]" value="{{ $product->id }}">
              <label class="switch" title="Show in the app"><input type="checkbox" @checked($product->is_active) onchange="document.getElementById('activeForm').submit()"><i></i></label>
            </form>
          </div>
          @endcan
        </div>
        <div class="kv"><div><span>Sort order</span><b>{{ $product->sort_order }}</b></div><div><span>Catalogue sync</span><b>On next app open</b></div></div>
      </div>

      <div class="card">
        <div class="card-head"><div><div class="title">This month</div><div class="sub">From visit reports</div></div></div>
        <div class="kv">
          <div><span>Deal lines</span><b>{{ $product->visit_items_count }}</b></div>
          <div><span>Quantity</span><b>{{ $month['qty'] ? rtrim(rtrim(number_format($month['qty'], 2), '0'), '.') : '0' }}</b></div>
          <div><span>Deal value</span><b>{{ Money::inr($month['value']) }}</b></div>
        </div>
      </div>

      <div class="card lilac">
        <div class="card-head"><div><div class="title">Complete?</div><div class="sub">What staff need on the phone</div></div><div class="right"><b>{{ $pct }}%</b></div></div>
        <div class="check-list">
          @foreach ($checks as $label => $ok)
            <div class="row" style="gap:8px"><span class="ms" style="color:var({{ $ok ? '--brand' : '--text-3' }})">{{ $ok ? 'check_circle' : 'radio_button_unchecked' }}</span><span class="{{ $ok ? '' : 'faint' }}">{{ $label }}</span></div>
          @endforeach
        </div>
      </div>

      <div class="card">
        <div class="kv">
          <div><span>Created</span><b>{{ \App\Support\DisplayTime::format($product->created_at, 'd M Y') }}</b></div>
          <div><span>Updated</span><b>{{ \App\Support\DisplayTime::format($product->updated_at, 'd M Y') }}</b></div>
          <div><span>Slug</span><b>{{ $product->slug }}</b></div>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  document.addEventListener("click", ev => {
    const tr = ev.target.closest("tr[data-href]");
    if (tr && !ev.target.closest("a,button,input,label")) location.href = tr.dataset.href;
  });
</script>
@endpush
@endsection
