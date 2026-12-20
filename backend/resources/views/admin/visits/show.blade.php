@extends('admin.layouts.app', ['title' => 'Visit #'.$visit->id, 'crumb' => 'Sales / Visit reports', 'navActive' => 'admin.visits.index'])

@php
    use App\Models\Visit;
    use App\Support\DisplayTime;
    use App\Support\Money;
    $v = $visit;
    $c = $v->customer;
    $flags = $v->flags();
    $pending = $v->pendingAmount();
    $pct = $v->total_amount > 0 ? (int) round($v->paid_amount / $v->total_amount * 100) : 0;
    $osm = fn ($lat, $lng) => "https://www.openstreetmap.org/?mlat=$lat&mlon=$lng#map=18/$lat/$lng";
    $point = fn ($lat, $lng) => round((float) $lat, 6).', '.round((float) $lng, 6);
    $qty = fn ($q) => $q === null ? '—' : rtrim(rtrim((string) $q, '0'), '.');
@endphp

@section('content')
  <div class="page-head">
    <div id="headInfo"><div class="row wrap">@include('admin.partials.outcome', ['outcome' => $v->outcome])<span class="muted">{{ DisplayTime::format($v->submitted_at, 'd M Y, H:i') }} · by <b>{{ $v->employee->name }}</b></span>
      @foreach ($flags as $f)
        @if ($f === 'far')<span class="badge info"><span class="ms">wrong_location</span>Sent {{ $v->distance_from_store_m }} m from the store</span>
        @else<span class="badge alert"><span class="ms">flag</span>{{ Visit::FLAGS[$f] }}</span>@endif
      @endforeach
    </div></div>
    <div class="actions">
      <a class="btn btn-ghost" href="{{ route('admin.visits.index') }}"><span class="ms">arrow_back</span>All visits</a>
      <button class="btn btn-ink" type="button" onclick="window.print()"><span class="ms">print</span>Print</button>
    </div>
  </div>

  <div class="steps" style="margin-bottom:18px">
    <div><span class="n">1</span><div><b>Store</b><div class="faint" style="font-size:12px">Who was visited</div></div></div>
    <div><span class="n">2</span><div><b>Deal</b><div class="faint" style="font-size:12px">Outcome, products, payment</div></div></div>
    <div><span class="n">3</span><div><b>Proof</b><div class="faint" style="font-size:12px">Photos, notes, rating</div></div></div>
  </div>

  <div class="grid grid-side">
    <div class="stack">
      <div class="card" id="deal">
        <div class="card-head"><div><div class="title">Deal</div><div class="sub">Amounts typed by the employee (no price list shown in the app)</div></div><div class="right">@include('admin.partials.outcome', ['outcome' => $v->outcome])</div></div>
        @if ($v->outcome === 'not_interested' && $v->not_interested_reason)
          <div class="kv mb-2"><div><span>Reason</span><b>{{ config("visits.not_interested_reasons.{$v->not_interested_reason}", $v->not_interested_reason) }}</b></div></div>
        @endif
        @if ($v->outcome === 'follow_up' && $v->follow_up_on)
          <div class="kv mb-2"><div><span>Follow up on</span><b>{{ $v->follow_up_on->format('d M Y') }}</b></div></div>
        @endif
        @if ($v->items->isNotEmpty())
          <div class="table-wrap"><table class="tbl"><thead><tr><th>{{ $v->outcome === 'order' ? 'Product' : 'Products of interest' }}</th><th class="r">Qty</th><th class="r">Deal amount</th><th class="r">Paid</th></tr></thead><tbody>
            @foreach ($v->items as $i)
              <tr><td><b>{{ $i->product_name }}</b>@if ($i->product?->sku)<div class="faint" style="font-size:12px">{{ $i->product->sku }}</div>@endif</td><td class="r">{{ $qty($i->quantity) }}</td><td class="r">{{ $i->deal_amount !== null ? Money::inr($i->deal_amount) : '—' }}</td><td class="r">{{ $i->paid_amount > 0 ? Money::inr($i->paid_amount) : '—' }}</td></tr>
            @endforeach
          </tbody>@if ($v->outcome === 'order')<tfoot><tr><td>Total</td><td></td><td class="r">{{ Money::inr($v->total_amount) }}</td><td class="r">{{ Money::inr($v->paid_amount) }}</td></tr></tfoot>@endif</table></div>
          @if ($v->outcome === 'order')
          <div class="grid grid-3 mt-3">
            <div class="kv"><div><span>Paid</span><b>{{ Money::inr($v->paid_amount) }}</b></div></div>
            <div class="kv"><div><span>Pending</span><b style="color:var(--warn)">{{ Money::inr($pending) }}</b></div></div>
            <div class="kv"><div><span>Mode</span><b>{{ config("visits.payment_modes.{$v->payment_mode}") ?? '—' }}</b></div></div>
          </div>
          <div class="mt-3"><div class="row" style="justify-content:space-between;font-size:12px"><span>Paid {{ $pct }}%</span><span class="faint">of deal value</span></div><div class="progress mt-1"><i style="width:{{ $pct }}%"></i></div></div>
          @endif
        @else
          <div class="empty"><span class="ms">remove_shopping_cart</span>No products on this visit.</div>
        @endif
      </div>

      <div class="card" id="proof">
        <div class="card-head"><div><div class="title">Proof</div><div class="sub">Camera photos only (no gallery)</div></div><div class="right">@include('admin.partials.stars', ['n' => $v->rating])</div></div>
        @if ($v->photos->isNotEmpty())
          <div class="photos">
            @foreach ($v->photos as $p)
              @php $url = Storage::disk('public')->url($p->path); @endphp
              <a class="photo" href="{{ $url }}" target="_blank" rel="noopener" style="background:#121614 url('{{ $url }}') center/cover"><small>{{ $p->source === 'camera' ? 'Camera' : 'Gallery' }}{{ $p->taken_at ? ' · '.DisplayTime::format($p->taken_at, 'H:i') : '' }}</small></a>
            @endforeach
          </div>
        @else
          <div class="empty"><span class="ms">no_photography</span>No photos.</div>
        @endif
        <div class="mt-3"><div class="stat-label">Notes</div><p style="margin:4px 0 0">{{ $v->notes ?: '—' }}</p></div>
        @if ($v->store_remarks)<div class="mt-3"><div class="stat-label">Remarks about the store</div><p style="margin:4px 0 0">{{ $v->store_remarks }}</p></div>@endif
      </div>

      @if ($v->review)
      <div class="card">
        <div class="card-head"><div><div class="title">Store review</div><div class="sub">Left by the store from the QR link</div></div><div class="right">@include('admin.partials.stars', ['n' => $v->review->rating])</div></div>
        <div class="kv"><div><span>By</span><b>{{ $v->review->reviewer_name ?: '—' }}</b></div><div><span>Comment</span><b>{{ $v->review->comment ?: '—' }}</b></div></div>
      </div>
      @endif
    </div>

    <div class="stack">
      <div class="card sage" id="store">
        <div class="card-head"><span class="icon-circle dark"><span class="ms">storefront</span></span><div><div class="title">{{ $c->name }}</div><div class="sub">{{ collect([$c->area, $c->city])->filter()->implode(', ') ?: '—' }}</div></div></div>
        <div class="kv">
          <div><span>Owner</span><b>{{ $c->owner_name ?: '—' }}</b></div>
          <div><span>Phone</span><b>{{ $c->phone }}</b></div>
          <div><span>Contact person</span><b>{{ $v->contact ? collect([$v->contact->name, config("visits.designations.{$v->contact->designation}")])->filter()->implode(' · ') : '—' }}</b></div>
          <div><span>Visits so far</span><b>{{ $c->visits_count }}</b></div>
        </div>
        @can('view', $c)<a class="btn btn-ghost btn-block mt-2" href="{{ route('admin.customers.show', $c) }}">Open customer</a>@endcan
      </div>

      <div class="card" id="where">
        <div class="card-head"><div><div class="title">Where &amp; when</div><div class="sub">GPS + time at form open and at submit · links open OpenStreetMap</div></div></div>
        <div class="timeline">
          <div class="tl-item moving"><span class="tl-ic"><span class="ms">edit_note</span></span><div class="tl-time">{{ DisplayTime::format($v->started_at, 'H:i') }}</div><div class="tl-title">Form opened</div>
            <div class="tl-sub">@if ($v->start_lat !== null)<a class="link" target="_blank" rel="noopener" href="{{ $osm($v->start_lat, $v->start_lng) }}">{{ $point($v->start_lat, $v->start_lng) }}</a>{{ $v->start_accuracy ? ' · ±'.round($v->start_accuracy).' m' : '' }}@else No GPS fix @endif</div></div>
          <div class="tl-item {{ in_array('far', $flags) ? 'alert' : 'visit' }}"><span class="tl-ic"><span class="ms">send</span></span><div class="tl-time">{{ DisplayTime::format($v->submitted_at, 'H:i') }}</div><div class="tl-title">Submitted</div>
            <div class="tl-sub"><a class="link" target="_blank" rel="noopener" href="{{ $osm($v->lat, $v->lng) }}">{{ $point($v->lat, $v->lng) }}</a>{{ $v->accuracy ? ' · ±'.round($v->accuracy).' m' : '' }}
              · {{ $v->distance_from_store_m === null ? 'new store (pin set from this visit)' : $v->distance_from_store_m.' m from the store'.(in_array('far', $flags) ? ' — flagged' : '') }}</div></div>
          <div class="tl-item"><span class="tl-ic"><span class="ms">cloud_done</span></span><div class="tl-time">{{ DisplayTime::format($v->created_at, 'H:i') }}</div><div class="tl-title">Received by server</div><div class="tl-sub">{{ in_array('late', $flags) ? 'Uploaded late from the offline queue' : 'Uploaded from the app' }}</div></div>
        </div>
        @if ($c->lat !== null)<a class="btn btn-ghost btn-block mt-2" target="_blank" rel="noopener" href="{{ $osm($c->lat, $c->lng) }}"><span class="ms">location_on</span>Store pin on the map</a>@endif
      </div>
    </div>
  </div>
@endsection
