@extends('admin.layouts.auth', ['title' => "Confirm it's you"])

@section('form')
      <form class="auth-step" method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <span class="icon-circle big-ic" style="background:var(--g-mint);color:var(--brand-strong)"><span class="ms">shield_lock</span></span>
        <h1 class="mt-3">Confirm it's you</h1>
        <p class="muted mt-1">Enter your password to change two-step sign-in or see recovery codes.</p>
        <div class="stack mt-4" style="gap:14px">
          <div class="field @error('password') bad @enderror"><label for="pw">Password</label><div class="pw-wrap"><input id="pw" name="password" class="input" type="password" autocomplete="current-password" required autofocus><button type="button" class="btn btn-sm btn-icon" aria-label="Show password" data-eye="pw"><span class="ms">visibility</span></button></div>@error('password')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <button class="btn btn-ink btn-block" style="height:46px" type="submit">Continue <span class="ms">arrow_forward</span></button>
          <a class="link" style="font-size:13px" href="{{ route('admin.profile') }}"><span class="ms" style="font-size:16px;vertical-align:-3px">arrow_back</span> Back to my profile</a>
        </div>
      </form>
@endsection
