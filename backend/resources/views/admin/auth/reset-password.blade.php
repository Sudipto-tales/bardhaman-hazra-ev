@extends('admin.layouts.auth', ['title' => 'Set a new password', 'art' => 'admin.auth.art-reset'])

@section('form')
  @if ($errors->first('email') === __('passwords.token'))
      <!-- 5 expired -->
      <div class="auth-step" data-step="5">
        <span class="icon-circle big-ic" style="background:var(--warn-c);color:var(--warn)"><span class="ms">link_off</span></span>
        <h1 class="mt-3">This link has expired</h1>
        <p class="muted mt-1">Reset links work once and for 60 minutes. Ask for a new one.</p>
        <a class="btn btn-ink btn-block mt-4" style="height:46px" href="{{ route('password.request') }}">Send a new link</a>
      </div>
  @else
      <!-- 3 new password -->
      <form class="auth-step" data-step="3" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="hidden" name="email" value="{{ old('email', $request->email) }}">
        <span class="icon-circle big-ic" style="background:var(--g-mint);color:var(--brand-strong)"><span class="ms">password</span></span>
        <h1 class="mt-3">Set a new password</h1>
        <p class="muted mt-1">For <b>{{ old('email', $request->email) }}</b></p>
        @error('email')<div class="field bad mt-2"><span class="err-msg">{{ $message }}</span></div>@enderror
        <div class="stack mt-4" style="gap:14px">
          <div class="field @error('password') bad @enderror"><label for="np">New password</label><div class="pw-wrap"><input id="np" name="password" class="input" type="password" autocomplete="new-password" style="width:100%" required autofocus><button type="button" class="btn btn-sm btn-icon" aria-label="Show password" data-eye="np"><span class="ms">visibility</span></button></div>@error('password')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="meter" id="meter" data-s="0"><i></i><i></i><i></i><i></i></div>
          <div class="stack" style="gap:4px">
            <span class="rule" data-r="len"><span class="ms">radio_button_unchecked</span>At least 10 characters</span>
            <span class="rule" data-r="num"><span class="ms">radio_button_unchecked</span>Has a number</span>
            <span class="rule" data-r="case"><span class="ms">radio_button_unchecked</span>Upper and lower case</span>
          </div>
          <div class="field" id="np2F"><label for="np2">Repeat password</label><input id="np2" name="password_confirmation" class="input" type="password" autocomplete="new-password" required><span class="err-msg">The two passwords don't match.</span></div>
          <button class="btn btn-ink btn-block" style="height:46px" type="submit" id="saveBtn" disabled>Save new password</button>
        </div>
      </form>
  @endif
@endsection
