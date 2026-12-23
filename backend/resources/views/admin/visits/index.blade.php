@extends('admin.layouts.app', ['title' => 'Visit reports', 'crumb' => 'Sales'])

@php
    use App\Http\Controllers\Admin\VisitController;
    use App\Support\DisplayTime;
    use App\Support\Money;
    $outcomes = collect(config('admin.outcomes'))->map(fn ($o) => $o[0])->all();
    $lastGroup = null;
@endphp

@section('content')
<div data-tabs-scope>
  <div class="page-head">
    <div class="lead">Store → Deal → Proof reports sent from the app. Group by employee for "sales by employee".</div>
    <div class="actions">
      <div class="tabs" id="groupTabs">
        @foreach (['' => 'List', 'emp' => 'By employee', 'outcome' => 'By outcome'] as $g => $l)
          <button class="tab {{ (string) $group === $g ? 'on' : '' }}" type="button" data-href="{{ request()->fullUrlWithQuery(['group' => $g ?: null, 'page' => null]) }}">{{ $l }}</button>
        @endforeach
      </div>
    </div>
  </div>

  <div class="stat-strip">
    <div class="stat-mini"><span class="icon-circle"><span class="ms">storefront</span></span><div><div class="v" data-count="{{ $stats->visits }}">{{ $stats->visits }}</div><div class="l">Visits (period)</div></div></div>
    <div class="stat-mini"><span class="icon-circle"><span class="ms">shopping_bag</span></span><div><div class="v" data-count="{{ (int) $stats->orders }}">{{ (int) $stats->orders }}</div><div class="l">Orders</div></div></div>
    <div class="stat-mini"><span class="icon-circle"><span class="ms">currency_rupee</span></span><div><div class="v" id="dealV">{{ Money::inr($stats->deal) }}</div><div class="l">Deal value</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--warn-c);color:var(--warn)"><span class="ms">pending</span></span><div><div class="v" id="pendV">{{ Money::inr($stats->deal - $stats->paid) }}</div><div class="l">Pending payment</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--info-c);color:var(--info)"><span class="ms">wrong_location</span></span><div><div class="v" data-count="{{ $stats->far }}">{{ $stats->far }}</div><div class="l">Sent &gt; {{ config('visits.far_from_store_m') }} m from store</div></div></div>
  </div>

  <x-admin.table id="tbl" :paginator="$visits" search="Search store, employee, #id…"
    :filters="[
        ['name' => 'employee', 'label' => 'Employee', 'options' => $employees->all()],
        ['name' => 'outcome', 'label' => 'Outcome', 'options' => $outcomes],
        ['name' => 'period', 'label' => 'Date', 'options' => VisitController::PERIODS],
        ['name' => 'flag', 'label' => 'Flags', 'options' => ['1' => 'Flagged only']],
    ]"
    :columns="[['label' => '#', 'sort' => 'id'], ['label' => 'Store'], ['label' => 'Employee'], ['label' => 'Outcome'], ['label' => 'Deal', 'align' => 'r', 'sort' => 'deal'], ['label' => 'Paid', 'align' => 'r', 'sort' => 'paid'], ['label' => 'Pending', 'align' => 'r'], ['label' => 'Rating', 'sort' => 'rating'], ['label' => 'When', 'sort' => 'when']]">
    <x-slot:toolbar><a class="btn btn-ghost btn-sm" href="{{ route('admin.export', ['report' => 'visits'] + request()->query()) }}"><span class="ms">download</span>Excel</a></x-slot:toolbar>
    @foreach ($visits as $v)
      @php
          $g = $group === 'emp' ? $v->employee->name : ($group === 'outcome' ? ($outcomes[$v->outcome] ?? $v->outcome) : null);
          $pending = $v->pendingAmount();
          $flags = $v->flags();
      @endphp
      @if ($group && $g !== $lastGroup)
        <tr class="group"><td colspan="9">{{ $g }}</td></tr>
        @php $lastGroup = $g; @endphp
      @endif
      <tr class="clickable" data-href="{{ route('admin.visits.show', $v) }}">
        <td><span class="faint">#{{ $v->id }}</span></td>
        <td><div><b>{{ $v->customer->name }}</b><div class="faint" style="font-size:12px">{{ $v->customer->area }}</div></div></td>
        <td><div class="cell-user">@include('admin.partials.av', ['u' => $v->employee, 'size' => 'sm'])<div><div class="n">{{ $v->employee->name }}</div></div></div></td>
        <td>@include('admin.partials.outcome', ['outcome' => $v->outcome])
          @foreach ($flags as $f)
            @if ($f === 'far')<span class="badge info" title="Sent more than {{ config('visits.far_from_store_m') }} m from the store"><span class="ms">wrong_location</span>Far</span>
            @else<span class="badge alert"><span class="ms">flag</span>{{ App\Models\Visit::FLAGS[$f] }}</span>@endif
          @endforeach
        </td>
        <td class="r">{{ $v->total_amount > 0 ? Money::inr($v->total_amount) : '—' }}</td>
        <td class="r">{{ $v->paid_amount > 0 ? Money::inr($v->paid_amount) : '—' }}</td>
        <td class="r">@if ($pending > 0)<b style="color:var(--warn)">{{ Money::inr($pending) }}</b>@else — @endif</td>
        <td>@include('admin.partials.stars', ['n' => $v->rating])</td>
        <td><span class="faint">{{ DisplayTime::format($v->submitted_at, 'd M, H:i') }}</span></td>
      </tr>
    @endforeach
    <x-slot:footer><tr><td colspan="4">Total · {{ $stats->visits }} visits</td><td class="r">{{ Money::inr($stats->deal) }}</td><td class="r">{{ Money::inr($stats->paid) }}</td><td class="r">{{ Money::inr($stats->deal - $stats->paid) }}</td><td colspan="2">{{ $stats->rating ? 'avg ★ '.number_format($stats->rating, 1) : '' }}</td></tr></x-slot:footer>
  </x-admin.table>
</div>
@endsection

@push('scripts')
<script>
  const { $ } = Admin;
  document.addEventListener("click", ev => { const tr = ev.target.closest("tr[data-href]"); if (tr && !ev.target.closest("button,a,input")) location.href = tr.dataset.href; });
  $("#groupTabs").addEventListener("tabchange", () => { location.href = $("#groupTabs .tab.on").dataset.href; });
</script>
@endpush
