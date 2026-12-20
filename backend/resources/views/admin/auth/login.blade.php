@extends('admin.layouts.auth', ['title' => 'Sign in'])

@section('form')
  @if (session('status') === __('passwords.reset'))
      {{-- password-reset.html step 4: done --}}
      <div class="auth-step" data-step="4">
        <span class="icon-circle big-ic dark" id="doneIc"><span class="ms">check</span></span>
        <h1 class="mt-3">Password changed</h1>
        <p class="muted mt-1">Other devices were signed out. Sign in with your new password; we'll ask for your 2FA code.</p>
        <a class="btn btn-ink btn-block mt-4" style="height:46px" href="{{ route('login') }}">Sign in <span class="ms">arrow_forward</span></a>
      </div>
  @else
      <!-- Step 1: sign in -->
      <form class="auth-step" data-step="1" method="POST" action="{{ route('login') }}">
        @csrf
        <h1>Welcome back</h1>
        <p class="muted mt-1">Sign in to the admin panel. Field employees use the Android app instead.</p>
        <div class="stack mt-4" style="gap:14px">
          <div class="field @error('email') bad @enderror"><label for="em">Email</label><input id="em" name="email" class="input" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>@error('email')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="field @error('password') bad @enderror"><label for="pw">Password</label><div class="pw-wrap"><input id="pw" name="password" class="input" type="password" autocomplete="current-password" required><button type="button" class="btn btn-sm btn-icon" style="background:transparent" aria-label="Show password" data-eye="pw"><span class="ms">visibility</span></button></div>@error('password')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <div class="row"><label class="row" style="gap:8px;font-size:13px"><input type="checkbox" class="check" name="remember" value="1" @checked(old('remember', true))>Remember me</label><span class="spacer"></span><a class="link" style="font-size:13px" href="{{ route('password.request') }}">Forgot password?</a></div>
          <button class="btn btn-ink btn-block" style="height:46px" type="submit">Sign in <span class="ms">arrow_forward</span></button>
        </div>
      </form>
  @endif
@endsection

@push('scripts')
<script>
  const done = $("#doneIc");
  if (done) document.addEventListener("admin:ready", () => animate(done, { scale: [.3, 1], rotate: [-60, 0] }, { spring: true, stiffness: 420, damping: 13, delay: .15 }));
</script>
@endpush
