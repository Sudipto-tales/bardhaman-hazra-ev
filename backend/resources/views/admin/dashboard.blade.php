@extends('admin.layouts.app', ['title' => 'Dashboard', 'crumb' => 'Overview'])

{{-- index.html. Placeholder until Steps 14/15: only the cards with real data now (live status, attendance,
     distance, charts arrive with those steps). Numbers count up via admin.js data-count. --}}
@php
    use App\Support\DisplayTime;
    use App\Support\Money;
@endphp

@section('content')
  <div class="page-head">
    <div>
      <div class="lead" id="today">{{ DisplayTime::now()->format('l j F Y') }} · Asia/Kolkata</div>
      <span class="updated"><span class="live-dot"></span>Updated <b id="updAt">{{ DisplayTime::now()->format('H:i') }}</b></span>
    </div>
  </div>

  <section class="bento">
    @if ($employees)
    <div class="card mint c-2">
      <div class="tile-top"><span class="masked">•••• team</span><span class="icon-circle dark"><span class="ms">groups</span></span></div>
      <div class="stat-label">Field employees</div>
      <div class="stat-value" data-count="{{ $employees['active'] }}">{{ $employees['active'] }}</div>
      <div class="stat-cap">active app accounts</div>
    </div>
    @endif

    @if ($visits)
    <div class="card c-4">
      <div class="row" style="align-items:flex-start;gap:18px">
        <div style="min-width:110px">
          <div class="card-head" style="margin:0"><div><div class="title" style="font-size:18px;line-height:1.15">Snapshot<br>at a Glance</div><div class="sub mt-1">Sales from visit reports, today.</div></div></div>
        </div>
        <div class="kv" style="flex:1">
          <div><span>Visits</span><b>{{ $visits['today'] }}</b></div>
          <div><span>Change from yesterday</span><b class="trend">{{ $visits['change'] === null ? '—' : ($visits['change'] >= 0 ? '+' : '−').abs($visits['change']).'%' }}</b></div>
          <div><span>Deal value</span><b>{{ Money::inr($visits['value']) }}</b></div>
          <div><span>Pending payment</span><b>{{ Money::inr($visits['pending']) }}</b></div>
        </div>
      </div>
    </div>

    <div class="card mint c-3">
      <div class="card-head" style="margin-bottom:0">
        <div><div class="title">Visits this week</div><div class="sub">All employees</div></div>
      </div>
      <div class="row" style="align-items:flex-end;gap:14px">
        <div style="flex:none"><div class="stat-value" data-count="{{ $visits['week'] }}">{{ $visits['week'] }}</div><div class="stat-cap">visits since Monday</div></div>
      </div>
    </div>
    @endif

    <div class="duo c-3">
      <div class="card greet">
        @include('admin.partials.av', ['u' => $user, 'size' => ''])
        <div><div class="t" id="hello">{{ $greeting }}, {{ str($user->name)->before(' ') }}!</div><div class="faint" style="font-size:12.5px">{{ $user->roleLabel() }}</div></div>
      </div>
      @if (Route::has('admin.employees.create') && $user->can('create', App\Models\Employee::class))
      <div class="card lilac cta">
        <span class="icon-circle" style="background:transparent"><span class="ms">person_add</span></span>
        <div><div class="t">Add an employee</div><div class="faint" style="font-size:12px">Temp password, app login</div></div>
        <a class="btn btn-ink btn-sm" style="margin-left:auto" href="{{ route('admin.employees.create') }}">Get Started</a>
      </div>
      @endif
    </div>
  </section>
@endsection
