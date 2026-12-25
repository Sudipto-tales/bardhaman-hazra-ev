@extends('admin.layouts.app', ['title' => 'Customers', 'crumb' => 'Sales'])

@php use App\Support\Money; @endphp

@section('content')
  <div class="page-head">
    <div class="lead">Stores created by employees in the app (name + phone required). Duplicates are avoided by the nearby search.</div>
    @can('create', App\Models\Customer::class)
    <div class="actions"><button class="btn btn-ink" id="newBtn" type="button"><span class="ms">add_business</span>New customer</button></div>
    @endcan
  </div>

  @php
    $acts = fn ($c) => [
      'view' => route('admin.customers.show', $c),
      'edit' => auth()->user()->can('update', $c) ? route('admin.customers.show', [$c, 'edit' => 1]) : null,
      'delete' => auth()->user()->can('delete', $c) && ! $c->visits_count ? route('admin.customers.destroy', $c) : null,
      'blocked' => auth()->user()->can('delete', $c) && $c->visits_count ? 'Has visit reports — can’t be deleted' : null,
    ];
  @endphp
  <x-admin.table id="tbl" :paginator="$customers" search="Search…" gridable
    :filters="[['name' => 'area', 'label' => 'Area', 'options' => $areas->mapWithKeys(fn ($a) => [$a => $a])->all()], ['name' => 'type', 'label' => 'Type', 'options' => config('visits.store_types')]]"
    :columns="[['label' => 'Store', 'sort' => 'name'], ['label' => 'Owner', 'sort' => 'owner'], ['label' => 'Phone'], ['label' => 'Visits', 'align' => 'r', 'sort' => 'visits'], ['label' => 'Deal value', 'align' => 'r', 'sort' => 'deal'], ['label' => 'Pending', 'align' => 'r'], ['label' => 'Rating', 'sort' => 'rating'], ['label' => 'Last visit', 'sort' => 'last'], ['label' => '', 'align' => 'r']]">
    @foreach ($customers as $c)
      @php $pending = (float) $c->visits_sum_total_amount - (float) $c->visits_sum_paid_amount; @endphp
      <tr class="clickable" data-href="{{ route('admin.customers.show', $c) }}">
        <td><div class="cell-user"><span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms">storefront</span></span><div><div class="n">{{ $c->name }}</div><div class="s">{{ collect([$c->area, $c->city])->filter()->implode(', ') ?: '—' }}</div></div></div></td>
        <td>{{ $c->owner_name ?: '—' }}</td>
        <td>{{ $c->phone }}</td>
        <td class="r">{{ $c->visits_count }}</td>
        <td class="r">{{ Money::inr($c->visits_sum_total_amount) }}</td>
        <td class="r">@if ($pending > 0)<b style="color:var(--warn)">{{ Money::inr($pending) }}</b>@else<span class="badge success"><span class="ms">done_all</span>Clear</span>@endif</td>
        <td>@include('admin.partials.stars', ['n' => $c->visits_avg_rating ? (int) round($c->visits_avg_rating) : null])</td>
        <td><span class="faint">{{ $c->visits_max_submitted_at ? \Illuminate\Support\Carbon::parse($c->visits_max_submitted_at)->diffForHumans() : 'Never' }}</span></td>
        <td class="r">@php $x = $acts($c); @endphp<x-admin.row-actions :view="$x['view']" :edit="$x['edit']" :delete="$x['delete']" :blocked="$x['blocked']" :name="$c->name" confirm="Its contacts are deleted too." /></td>
      </tr>
    @endforeach
    <x-slot:cards>
      @foreach ($customers as $c)
        @php $x = $acts($c); $pending = (float) $c->visits_sum_total_amount - (float) $c->visits_sum_paid_amount; @endphp
        <x-admin.grid-card :href="$x['view']" :title="$c->name" :sub="collect([$c->area, $c->city])->filter()->implode(', ') ?: ($c->owner_name ?: '—')">
          <x-slot:avatar><span class="icon-circle" style="background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms">storefront</span></span></x-slot:avatar>
          <x-slot:meta>
            <span><span class="ms" style="font-size:15px;vertical-align:-3px">call</span> {{ $c->phone }}</span>
            <span class="badge neutral">{{ $c->visits_count }} visits</span>
            @if ($pending > 0)<span class="badge warn">{{ Money::inr($pending) }} pending</span>@endif
          </x-slot:meta>
          <x-slot:foot>{{ Money::inr($c->visits_sum_total_amount) }} deals</x-slot:foot>
          <x-slot:actions><x-admin.row-actions :view="$x['view']" :edit="$x['edit']" :delete="$x['delete']" :blocked="$x['blocked']" :name="$c->name" confirm="Its contacts are deleted too." /></x-slot:actions>
        </x-admin.grid-card>
      @endforeach
    </x-slot:cards>
  </x-admin.table>

  @can('create', App\Models\Customer::class)
  <template id="custForm">
    <form id="cf" method="POST" action="{{ route('admin.customers.store') }}">
      @csrf
      <div class="form-grid">
        <div class="field full @error('name') bad @enderror"><label for="c1">Store name</label><input class="input" id="c1" name="name" value="{{ old('name') }}" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field @error('owner_name') bad @enderror"><label for="c2">Owner name</label><input class="input" id="c2" name="owner_name" value="{{ old('owner_name') }}"></div>
        <div class="field @error('phone') bad @enderror"><label for="c3">Phone</label><input class="input" id="c3" name="phone" value="{{ old('phone') }}" inputmode="tel" required>@error('phone')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="c4">Area</label><input class="input" id="c4" name="area" value="{{ old('area') }}"></div>
        <div class="field"><label for="c5">City</label><input class="input" id="c5" name="city" value="{{ old('city') }}"></div>
        <div class="field full"><label for="c6">Address</label><textarea class="textarea" id="c6" name="address">{{ old('address') }}</textarea></div>
      </div>
    </form>
  </template>
  @endcan
  @include('admin.partials.form-errors-style')
@endsection

@push('scripts')
<script>
  const { drawer, $ } = Admin;
  const nb = $("#newBtn");
  if (nb) {
    const open = () => drawer({ title: "New customer", body: $("#custForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="cf">Create</button>` });
    nb.onclick = open;
    if (@json($errors->any())) document.addEventListener("admin:ready", () => setTimeout(open, 400));
  }
</script>
@endpush
