@extends('admin.layouts.app', ['title' => 'Sales by product', 'crumb' => 'Reports'])

@php
    use App\Http\Controllers\Admin\ProductSalesController;
    use App\Support\Money;
    $maxQ = max(1, (float) ($top->max('qty') ?? 1));
@endphp

@section('content')
  <form class="page-head" method="GET">
    @foreach (request()->only(['q', 'employee', 'outcome', 'category', 'sort']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <div class="lead">Per product: visits, quantity, deal total, paid and pending — from visit reports. Outcome “Order” = sold; switch it to see what customers are interested in.</div>
    <div class="actions">
      <select class="select pillish" name="period" aria-label="Period" onchange="this.form.submit()">@foreach (ProductSalesController::PERIODS as $v => $l)<option value="{{ $v }}" @selected(ProductSalesController::period(request()) === $v)>{{ $l }}</option>@endforeach</select>
      <a class="btn btn-ink" href="{{ route('admin.export', ['report' => 'products'] + request()->query()) }}"><span class="ms">download</span>Excel</a>
    </div>
  </form>

  <div class="grid grid-2" style="margin-bottom:18px">
    <div class="card">
      <div class="card-head"><div><div class="title">Deal value by product</div><div class="sub">₹ lakh, {{ strtolower($periodLabel) }}</div></div><div class="right"><span class="stat-value" style="font-size:24px">{{ Money::inr($totals->deal) }}</span></div></div>
      <div id="bars">@if ($bars->isEmpty())<div class="empty"><span class="ms">bar_chart</span>No sales in this period.</div>@endif</div>
    </div>
    <div class="card sage">
      <div class="card-head"><div><div class="title">Top sellers</div><div class="sub">By quantity</div></div></div>
      <div class="rows">
        @forelse ($top as $p)
          <div class="lrow" style="background:rgba(255,255,255,.55)"><div style="flex:1"><div class="row" style="justify-content:space-between"><span class="t">{{ $p->product_name }}</span><b class="tnum">{{ (float) $p->qty + 0 }}</b></div><div class="progress thin mt-1"><i style="width:{{ round($p->qty / $maxQ * 100) }}%"></i></div></div></div>
        @empty
          <div class="faint" style="font-size:13px">Nothing sold yet.</div>
        @endforelse
      </div>
    </div>
  </div>

  <x-admin.table id="tbl" :paginator="$rows" search="Search product or SKU"
    :filters="[
      ['name' => 'category', 'label' => 'Category', 'options' => $categories->all()],
      ['name' => 'employee', 'label' => 'Employee', 'options' => $employees->all()],
      ['name' => 'outcome', 'label' => 'Outcome', 'options' => config('visits.outcomes'), 'default' => 'order'],
    ]"
    :columns="[['label' => 'Product', 'sort' => 'product'], ['label' => 'Category'], ['label' => 'Visits', 'align' => 'r', 'sort' => 'visits'], ['label' => 'Quantity', 'align' => 'r', 'sort' => 'qty'], ['label' => 'Deal total', 'align' => 'r', 'sort' => 'deal'], ['label' => 'Paid', 'align' => 'r', 'sort' => 'paid'], ['label' => 'Pending', 'align' => 'r', 'sort' => 'pending']]"
    empty="No products sold with these filters.">
    @foreach ($rows as $p)
      @php $pending = $p->deal - $p->paid; @endphp
      <tr>
        <td><b>{{ $p->product_name }}</b>@if ($p->sku)<div class="faint" style="font-size:12px">{{ $p->sku }}</div>@endif</td>
        <td>{{ $p->category ?? '—' }}</td>
        <td class="r">{{ $p->visit_count }}</td>
        <td class="r">{{ (float) $p->qty + 0 }}</td>
        <td class="r">{{ Money::inr($p->deal) }}</td>
        <td class="r">{{ Money::inr($p->paid) }}</td>
        <td class="r">@if ($pending > 0)<b style="color:var(--warn)">{{ Money::inr($pending) }}</b>@else — @endif</td>
      </tr>
    @endforeach
    <x-slot:footer><tr><td colspan="2">Total</td><td class="r">{{ $totals->visits }}</td><td class="r">{{ (float) $totals->qty + 0 }}</td><td class="r">{{ Money::inr($totals->deal) }}</td><td class="r">{{ Money::inr($totals->paid) }}</td><td class="r">{{ Money::inr($totals->deal - $totals->paid) }}</td></tr></x-slot:footer>
  </x-admin.table>
@endsection

@push('scripts')
<script>
  @if ($bars->isNotEmpty())
  Admin.charts.bars(Admin.$("#bars"), { data: @json($bars), max: {{ $bars->max('v') > 0 ? 'undefined' : 1 }}, height: 200, barWidth: 30, cap: true, fmt: v => "₹" + v + " L" });
  @endif
</script>
@endpush
