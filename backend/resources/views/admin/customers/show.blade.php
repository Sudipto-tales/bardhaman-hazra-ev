@extends('admin.layouts.app', ['title' => $customer->name, 'crumb' => 'Sales / Customers', 'navActive' => 'admin.customers.index'])

{{-- customers.html row drawer (deal value, contacts, recent visits) as a page, plus the store details and edit forms. --}}
@php
    use App\Support\DisplayTime;
    use App\Support\Money;
    $c = $customer;
    $deal = (float) $c->visits_sum_total_amount;
    $paid = (float) $c->visits_sum_paid_amount;
    $pct = $deal > 0 ? (int) round($paid / $deal * 100) : 0;
    $canEdit = auth()->user()->can('update', $c);
    $contactErrors = $errors->contact;
    $mine = fn (string $field, $value) => $contactErrors->any() ? $value : old($field, $value);   // old() belongs to the form that failed
    $osm = fn ($lat, $lng) => "https://www.openstreetmap.org/?mlat=$lat&mlon=$lng#map=18/$lat/$lng";
@endphp

@section('content')
  <div class="page-head">
    <div class="lead">{{ collect([$c->area, $c->city])->filter()->implode(', ') ?: 'No area set' }} @unless ($c->is_active)<span class="badge neutral"><span class="ms">block</span>Inactive</span>@endunless</div>
    <div class="actions">
      <a class="btn btn-ghost" href="{{ route('admin.customers.index') }}"><span class="ms">arrow_back</span>All customers</a>
      @if (auth()->user()->can('delete', $c) && ! $c->visits()->exists())
        <form class="row-del" method="POST" action="{{ route('admin.customers.destroy', $c) }}" data-name="{{ $c->name }}" data-confirm="Its contacts are deleted too.">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit"><span class="ms" style="color:var(--alert-t)">delete</span>Delete</button></form>
      @endif
      @if ($canEdit)<button class="btn btn-ink" type="button" id="editBtn"><span class="ms">edit</span>Edit</button>@endif
    </div>
  </div>

  <div class="grid grid-side">
    <div class="stack">
      <div class="card mint flat">
        <div class="row"><div><div class="stat-label">Deal value (all time)</div><div class="stat-value">{{ Money::inr($deal) }}</div></div><div style="margin-left:auto" id="cDonut"></div></div>
        <div class="progress mt-2"><i style="width:{{ $pct }}%"></i></div><div class="stat-cap mt-1">{{ Money::inr($paid) }} paid · {{ Money::inr($deal - $paid) }} pending · {{ $c->visits_count }} visits</div>
      </div>

      <x-admin.table id="vt" :paginator="$visits" empty="No visits yet."
        :columns="[['label' => '#'], ['label' => 'Employee'], ['label' => 'When'], ['label' => 'Outcome'], ['label' => 'Deal', 'align' => 'r'], ['label' => 'Rating']]">
        @foreach ($visits as $v)
          <tr class="clickable" data-href="{{ route('admin.visits.show', $v) }}">
            <td><span class="faint">#{{ $v->id }}</span></td>
            <td><div class="cell-user">@include('admin.partials.av', ['u' => $v->employee, 'size' => 'sm'])<div><div class="n">{{ $v->employee->name }}</div></div></div></td>
            <td>{{ DisplayTime::format($v->submitted_at, 'd M, H:i') }}</td>
            <td>@include('admin.partials.outcome', ['outcome' => $v->outcome])</td>
            <td class="r">{{ $v->total_amount > 0 ? Money::inr($v->total_amount) : '—' }}</td>
            <td>@include('admin.partials.stars', ['n' => $v->rating])</td>
          </tr>
        @endforeach
      </x-admin.table>
    </div>

    <div class="stack">
      <div class="card sage">
        <div class="card-head"><span class="icon-circle dark"><span class="ms">storefront</span></span><div><div class="title">{{ $c->name }}</div><div class="sub">{{ config("visits.store_types.{$c->store_type}") ?? 'Store' }}</div></div></div>
        @if ($c->photo_path)<img src="{{ Storage::disk('public')->url($c->photo_path) }}" alt="Storefront" style="width:100%;border-radius:14px;margin-bottom:12px">@endif
        <div class="kv">
          <div><span>Owner</span><b>{{ $c->owner_name ?: '—' }}</b></div>
          <div><span>Phone</span><b>{{ $c->phone }}</b></div>
          <div><span>Email</span><b>{{ $c->email ?: '—' }}</b></div>
          <div><span>GST number</span><b>{{ $c->gst_number ?: '—' }}</b></div>
          <div><span>Address</span><b>{{ collect([$c->address, $c->pincode])->filter()->implode(' · ') ?: '—' }}</b></div>
          <div><span>Map pin</span><b>@if ($c->lat !== null)<a class="link" target="_blank" rel="noopener" href="{{ $osm($c->lat, $c->lng) }}">{{ round((float) $c->lat, 6) }}, {{ round((float) $c->lng, 6) }}</a>@else Not set yet (first visit sets it) @endif</b></div>
          <div><span>Visit radius</span><b>{{ $c->radius_m }} m</b></div>
          <div><span>Added by</span><b>{{ $c->createdBy?->name ?? 'Admin' }}</b></div>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><div><div class="title">Contacts</div></div>@if ($canEdit)<div class="right"><button class="btn btn-ghost btn-sm" type="button" id="addContact"><span class="ms">person_add</span>Add</button></div>@endif</div>
        <div class="rows">
          @forelse ($c->contacts as $p)
            <div class="lrow"><span class="icon-circle"><span class="ms">person</span></span><div><div class="t">{{ $p->name }}</div><div class="s">{{ collect([config("visits.designations.{$p->designation}"), $p->phone, $p->email])->filter()->implode(' · ') }}</div></div>
              @if ($canEdit)<div class="end"><button class="btn btn-ghost btn-sm btn-icon" type="button" aria-label="Edit" data-contact="{{ json_encode(['name' => $p->name, 'phone' => $p->phone, 'email' => $p->email, 'designation' => $p->designation, 'action' => route('admin.customers.contacts.update', [$c, $p]), 'delete' => route('admin.customers.contacts.destroy', [$c, $p])]) }}"><span class="ms">edit</span></button></div>@endif
            </div>
          @empty
            <div class="faint">No contacts yet.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  @if ($canEdit)
  <template id="custForm">
    <form id="cf" method="POST" action="{{ route('admin.customers.update', $c) }}" enctype="multipart/form-data">
      @csrf @method('PUT')
      <div class="form-grid">
        <div class="field full @error('name') bad @enderror"><label for="c1">Store name</label><input class="input" id="c1" name="name" value="{{ $mine('name', $c->name) }}" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="c2">Owner name</label><input class="input" id="c2" name="owner_name" value="{{ $mine('owner_name', $c->owner_name) }}"></div>
        <div class="field @error('phone') bad @enderror"><label for="c3">Phone</label><input class="input" id="c3" name="phone" value="{{ $mine('phone', $c->phone) }}" inputmode="tel" required>@error('phone')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field @error('email') bad @enderror"><label for="c7">Email</label><input class="input" id="c7" type="email" name="email" value="{{ $mine('email', $c->email) }}">@error('email')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="c8">Type</label><select class="select" id="c8" name="store_type"><option value="">—</option>@foreach (config('visits.store_types') as $k => $l)<option value="{{ $k }}" @selected($mine('store_type', $c->store_type) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field @error('gst_number') bad @enderror"><label for="c9">GST number</label><input class="input" id="c9" name="gst_number" value="{{ $mine('gst_number', $c->gst_number) }}" maxlength="15">@error('gst_number')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="c4">Area</label><input class="input" id="c4" name="area" value="{{ $mine('area', $c->area) }}"></div>
        <div class="field"><label for="c5">City</label><input class="input" id="c5" name="city" value="{{ $mine('city', $c->city) }}"></div>
        <div class="field"><label for="c10">Pincode</label><input class="input" id="c10" name="pincode" value="{{ $mine('pincode', $c->pincode) }}"></div>
        <div class="field full"><label for="c6">Address</label><textarea class="textarea" id="c6" name="address">{{ $mine('address', $c->address) }}</textarea></div>
        <div class="field @error('lat') bad @enderror"><label for="c11">Latitude</label><input class="input" id="c11" name="lat" value="{{ $mine('lat', $c->lat) }}" inputmode="decimal">@error('lat')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field @error('lng') bad @enderror"><label for="c12">Longitude</label><input class="input" id="c12" name="lng" value="{{ $mine('lng', $c->lng) }}" inputmode="decimal">@error('lng')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full @error('radius_m') bad @enderror"><label for="c13">Visit radius (m)</label><input class="input" id="c13" type="number" name="radius_m" min="20" max="5000" value="{{ $mine('radius_m', $c->radius_m) }}" required><span class="hint">Set from the first visit. Fix the pin here if it is wrong.</span>@error('radius_m')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full @error('photo') bad @enderror"><label for="c14">Storefront photo</label><input class="input" id="c14" type="file" name="photo" accept="image/*" @if ($c->photo_path) data-current="{{ Storage::disk('public')->url($c->photo_path) }}" @endif>@error('photo')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full"><div class="row"><label class="switch"><input type="checkbox" name="is_active" value="1" @checked($contactErrors->any() ? $c->is_active : old('is_active', $c->is_active))><i></i></label><div><b style="font-size:13px">Active</b><div class="hint">Inactive stores are hidden from the app (old reports still upload).</div></div></div></div>
      </div>
    </form>
  </template>

  <template id="contactForm">
    <form id="ctf" method="POST" action="{{ route('admin.customers.contacts.store', $c) }}">
      @csrf <input type="hidden" name="_method" value="POST">
      <div class="form-grid">
        <div class="field full {{ $contactErrors->has('name') ? 'bad' : '' }}"><label for="p1">Name</label><input class="input" id="p1" name="name" value="{{ $contactErrors->any() ? old('name') : '' }}" required>@if ($contactErrors->has('name'))<span class="err-msg">{{ $contactErrors->first('name') }}</span>@endif</div>
        <div class="field {{ $contactErrors->has('phone') ? 'bad' : '' }}"><label for="p2">Phone</label><input class="input" id="p2" name="phone" value="{{ $contactErrors->any() ? old('phone') : '' }}" inputmode="tel" required>@if ($contactErrors->has('phone'))<span class="err-msg">{{ $contactErrors->first('phone') }}</span>@endif</div>
        <div class="field"><label for="p4">Designation</label><select class="select" id="p4" name="designation"><option value="">—</option>@foreach (config('visits.designations') as $k => $l)<option value="{{ $k }}" @selected($contactErrors->any() && old('designation') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field full {{ $contactErrors->has('email') ? 'bad' : '' }}"><label for="p3">Email</label><input class="input" id="p3" type="email" name="email" value="{{ $contactErrors->any() ? old('email') : '' }}">@if ($contactErrors->has('email'))<span class="err-msg">{{ $contactErrors->first('email') }}</span>@endif</div>
      </div>
    </form>
  </template>
  <form method="POST" id="delContact" hidden>@csrf @method('DELETE')</form>
  @endif
  @include('admin.partials.form-errors-style')
@endsection

@push('scripts')
<script>
  const { drawer, modal, charts, playChart, $ } = Admin;
  charts.donut($("#cDonut"), {{ $pct }}, { size: 64, stroke: 10 });
  document.addEventListener("admin:ready", () => playChart($("#cDonut")));

  const eb = $("#editBtn");
  if (eb) {
    const edit = () => drawer({ title: "Edit " + Admin.esc(@json($c->name)), body: $("#custForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="cf"><span class="ms">check</span>Save</button>` });
    const contact = p => {
      drawer({ title: p ? "Edit contact" : "Add contact", body: $("#contactForm").innerHTML,
        foot: `${p ? `<button class="btn btn-danger" type="button" id="delBtn" style="margin-right:auto"><span class="ms">delete</span>Remove</button>` : ""}<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="ctf"><span class="ms">check</span>Save</button>` });
      if (!p) return;
      const f = $("#ctf");
      f.action = p.action; f.elements._method.value = "PUT";
      $("#p1").value = p.name; $("#p2").value = p.phone; $("#p3").value = p.email || ""; $("#p4").value = p.designation || "";
      $("#delBtn").onclick = () => modal({ title: "Remove this contact?", body: "Old visit reports keep working.", ok: "Remove", danger: true, onOk: () => { const d = $("#delContact"); d.action = p.delete; d.submit(); } });
    };
    eb.onclick = edit;
    $("#addContact").onclick = () => contact(null);
    document.addEventListener("click", ev => { const b = ev.target.closest("[data-contact]"); if (b) contact(JSON.parse(b.dataset.contact)); });
    @if ($contactErrors->any())
      document.addEventListener("admin:ready", () => setTimeout(() => contact(null), 400));
    @elseif ($errors->any() || request('edit'))
      document.addEventListener("admin:ready", () => setTimeout(edit, 400));
    @endif
  }
</script>
@endpush
