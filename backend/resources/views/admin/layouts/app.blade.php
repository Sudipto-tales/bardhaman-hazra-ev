{{-- Panel shell: the markup html/admin/assets/admin.js buildShell() makes, rendered here (admin.js then only wires it up). --}}
@php
    $me = auth()->user();
    $current = request()->route()?->getName();
    $nav = collect(config('admin.nav'))->map(function (array $group) use ($me) {
        $group['items'] = collect($group['items'])->filter(function (array $item) use ($me) {
            if (! Route::has($item['route'])) return false;
            $can = $item['can'] ?? null;
            return $can === null || (is_array($can) ? $me->can(...$can) : $me->can($can));
        })->all();
        return $group;
    })->filter(fn ($group) => $group['items']);
    $active = $navActive ?? $current;
    // Step 12: nav badge = active (unresolved) state alerts; bell = this staff member's unread notifications.
    $canAlerts = $me->can('viewAny', \App\Models\Alert::class);
    $openAlerts = $canAlerts
        ? \App\Models\Alert::whereNull('resolved_at')
            ->whereIn('type', collect(config('alerts.types'))->filter(fn ($t) => $t[2])->keys())->count()
        : 0;
    // 2026-12-27: waiting "check in again" requests today → badge on Field employees
    $openRequests = $me->can('viewAny', \App\Models\Employee::class) ? \App\Models\CheckinRequest::pendingToday()->count() : 0;
    $bell = $me->unreadNotifications()->latest()->take(8)->get();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@can('viewAny', App\Models\Media::class)<meta name="media-picker" content="{{ route('admin.media.picker') }}" @can('create', App\Models\Media::class) data-upload="{{ route('admin.media.store') }}" @endcan>@endcan
<title>{{ $title }} · Tracker Admin</title>
<meta name="theme-color" content="#2f7a4d">
<script>document.documentElement.dataset.theme = localStorage.getItem("tracker-theme") || "light";</script>
<link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}">
@stack('head')
</head>
<body data-title="{{ $title }}" data-crumb="{{ $crumb ?? 'Tracker' }}">
<div class="shell">
  <aside class="sidebar" aria-label="Main navigation">
    <div class="brand">
      <div class="brand-mark"><span class="ms fill" aria-hidden="true">explore</span></div>
      <div><div class="brand-name">Tracker</div><div class="brand-sub">Field team admin</div></div>
    </div>
    <nav class="nav"><span class="nav-pill"></span>
      @foreach ($nav as $group)
        <div class="nav-group"><div class="nav-label">{{ $group['label'] }}</div>
          @foreach ($group['items'] as $item)
            @php $on = $item['route'] === $active || str_starts_with((string) $active, str($item['route'])->beforeLast('.').'.') && str_ends_with($item['route'], '.index'); @endphp
            <a class="nav-item {{ $on ? 'active' : '' }}" href="{{ route($item['route']) }}" @if ($on) aria-current="page" @endif><span class="ms " aria-hidden="true">{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>@if (($item['count'] ?? null) === 'alerts' && $openAlerts)<span class="count">{{ $openAlerts }}</span>@elseif (($item['count'] ?? null) === 'requests' && $openRequests)<span class="count" title="Waiting re-check-in requests">{{ $openRequests }}</span>@endif</a>
          @endforeach
        </div>
      @endforeach
    </nav>
    <div class="sidebar-foot">
      <div class="icon-circle dark"><span class="ms " aria-hidden="true">install_mobile</span></div>
      <div><div class="t">Install the admin app</div><div class="s">Add to home screen (PWA)</div></div>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" aria-label="Open menu"><span class="ms " aria-hidden="true">menu</span></button>
      <div class="crumbs">
        <div class="c">{{ $crumb ?? 'Tracker' }}</div>
        <h1>{{ $title }}</h1>
      </div>
      <div class="top-actions">
        <label class="search"><span class="ms " aria-hidden="true">search</span><input type="search" placeholder="Search employees, stores…" aria-label="Search"><kbd>Ctrl K</kbd></label>
        <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode"><span class="ms " aria-hidden="true">dark_mode</span></button>
        <div style="position:relative">
          <button class="icon-btn" id="bellBtn" aria-label="Alerts" aria-haspopup="true"><span class="ms " aria-hidden="true">notifications</span>@if ($bell->isNotEmpty())<span class="dot"></span>@endif</button>
          <div class="dropdown" id="bellDd" role="menu">
            <div class="dd-head"><b>New alerts</b></div>
            @forelse ($bell as $n)
              <a class="dd-item" href="{{ $n->data['url'] ?? route('admin.alerts.index') }}"><span class="ms {{ ($n->data['color'] ?? '') === 'alert' ? 'fill' : '' }}" aria-hidden="true">{{ $n->data['icon'] ?? 'notifications' }}</span><div><div class="t">{{ $n->data['title'] ?? 'Alert' }}</div><div class="s">{{ $n->data['body'] ?? '' }}</div></div></a>
            @empty
              <div class="dd-item"><span class="ms " aria-hidden="true">notifications_off</span><div><div class="t">No new alerts</div></div></div>
            @endforelse
            @if ($canAlerts)<a class="dd-item" href="{{ route('admin.alerts.index') }}"><span class="ms " aria-hidden="true">list</span><div><div class="t">See all alerts</div></div></a>@endif
          </div>
        </div>
        <div style="position:relative">
          <button class="me" id="meBtn" aria-haspopup="true">@include('admin.partials.av', ['u' => $me, 'size' => 'sm'])<div class="txt"><div class="n">{{ $me->name }}</div><div class="r">{{ $me->roleLabel() }}</div></div><span class="ms " aria-hidden="true">expand_more</span></button>
          <div class="dropdown me-dd" id="meDd" role="menu">
            <div class="dd-head">@include('admin.partials.av', ['u' => $me, 'size' => ''])<div style="margin-left:10px"><b>{{ $me->name }}</b><div class="faint" style="font-size:12px">{{ $me->roleLabel() }}</div></div></div>
            <a class="dd-item" href="{{ route('admin.profile') }}"><span class="ms " aria-hidden="true">account_circle</span><div><div class="t">My profile</div><div class="s">Name, password, 2FA, sessions</div></div></a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="dd-item" type="submit"><span class="ms " aria-hidden="true">logout</span><div><div class="t">Sign out</div></div></button></form>
          </div>
        </div>
      </div>
    </header>
    <main class="content">
      @yield('content')
    </main>
  </div>
</div>
<script src="{{ asset('admin-assets/admin.js') }}"></script>
<script src="{{ asset('admin-assets/uploads.js') }}" defer></script>
<script src="{{ asset('admin-assets/media-picker.js') }}" defer></script>
<script src="{{ asset('admin-assets/editor.js') }}" defer></script>
<script>
  // theme icon (admin.js sets it when it builds the shell itself)
  if (document.documentElement.dataset.theme === "dark") document.querySelector("#themeBtn .ms").textContent = "light_mode";
</script>
@include('admin.partials.flash')
@include('admin.partials.list-js')
@stack('scripts')
</body>
</html>
