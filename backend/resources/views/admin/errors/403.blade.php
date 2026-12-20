@extends('admin.layouts.app', ['title' => 'No access', 'crumb' => 'Tracker'])

{{-- admin.js applyPerms() "no access" card --}}
@section('content')
  <div class="card sage no-access" style="max-width:560px;margin:40px auto;text-align:center;padding:40px 32px">
    <span class="icon-circle dark" style="width:64px;height:64px;margin:0 auto"><span class="ms" style="font-size:30px">lock</span></span>
    <h2 class="mt-3" style="font-size:22px">{{ auth()->user()->roleLabel() }} can't open this page</h2>
    <p class="muted mt-1">Your role doesn't include this page. A Super Admin can grant it in <b>Roles</b>.</p>
    <div class="row mt-3" style="justify-content:center"><a class="btn btn-ink" href="{{ route('admin.dashboard') }}"><span class="ms">space_dashboard</span>Back to dashboard</a></div>
  </div>
@endsection
