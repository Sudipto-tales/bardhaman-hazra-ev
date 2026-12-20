@extends('admin.layouts.auth', ['title' => 'Set a new password'])

@section('form')
      <!-- Step 3: forced password change -->
      <form class="auth-step" data-step="3" method="POST" action="{{ route('admin.password.new.save') }}">
        @csrf @method('PUT')
        <span class="icon-circle" style="width:56px;height:56px;background:var(--g-lilac);border:0"><span class="ms" style="font-size:28px">password</span></span>
        <h1 class="mt-3">Set a new password</h1>
        <p class="muted mt-1">You signed in with a temporary password. Choose your own to continue.</p>
        <div class="stack mt-4" style="gap:14px">
          <div class="field @error('password') bad @enderror"><label for="np">New password</label><input id="np" name="password" class="input" type="password" autocomplete="new-password" required autofocus>@error('password')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="stack" style="gap:4px">
            <span class="rule" data-r="len"><span class="ms">radio_button_unchecked</span>At least 10 characters</span>
            <span class="rule" data-r="num"><span class="ms">radio_button_unchecked</span>Has a number</span>
            <span class="rule" data-r="case"><span class="ms">radio_button_unchecked</span>Upper and lower case</span>
          </div>
          <div class="field"><label for="np2">Repeat password</label><input id="np2" name="password_confirmation" class="input" type="password" autocomplete="new-password" required></div>
          <button class="btn btn-ink btn-block" style="height:46px" type="submit">Save and continue</button>
        </div>
      </form>
      <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="link" type="submit" style="background:none;border:0;padding:0;font:inherit;font-size:13px;cursor:pointer">Sign out</button></form>
@endsection
