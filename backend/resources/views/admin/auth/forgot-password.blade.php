@extends('admin.layouts.auth', ['title' => 'Reset password', 'art' => 'admin.auth.art-reset'])

@section('form')
  @if (session('status') === __('passwords.sent'))
      @php $em = (string) session('reset_email', old('email')); $at = strpos($em, '@'); @endphp
      <!-- 2 sent -->
      <form class="auth-step" data-step="2" method="POST" action="{{ route('password.email') }}">
        @csrf
        <input type="hidden" name="email" value="{{ $em }}">
        <span class="icon-circle big-ic" style="background:var(--g-lilac)"><span class="ms">mark_email_read</span></span>
        <h1 class="mt-3">Check your email</h1>
        <p class="muted mt-1">If <b id="emShow">{{ $at ? mb_substr($em, 0, 1).'••••'.substr($em, $at) : 'this address' }}</b> belongs to a staff account, a reset link is on its way. It works for 60 minutes.</p>
        <div class="row mt-3"><button type="submit" class="btn btn-ghost" id="resend" disabled>Resend in <span id="cd">60</span> s</button><span class="spacer"></span><a class="link" style="font-size:13px" href="{{ route('login') }}">Back to sign in</a></div>
        <p class="faint mt-2" style="font-size:12px">Not there? Check spam.</p>
      </form>
  @else
      <!-- 1 request -->
      <form class="auth-step" data-step="1" method="POST" action="{{ route('password.email') }}">
        @csrf
        <span class="icon-circle big-ic" style="background:var(--g-mint);color:var(--brand-strong)"><span class="ms">lock_reset</span></span>
        <h1 class="mt-3">Forgot your password?</h1>
        <p class="muted mt-1">Enter your staff email. We'll send a link to set a new one.</p>
        <div class="stack mt-4" style="gap:14px">
          <div class="field @error('email') bad @enderror" id="emF"><label for="em">Email</label><input id="em" name="email" class="input" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus><span class="err-msg">{{ $errors->first('email') ?: 'Enter a valid email.' }}</span></div>
          <button class="btn btn-ink btn-block" style="height:46px" type="submit">Send reset link <span class="ms">send</span></button>
          <div class="callout"><span class="ms">smartphone</span><div><b>Field employees</b> (Android app) can't reset here. Ask your manager or HR to set a temporary password from the admin.</div></div>
          <a class="link" style="font-size:13px" href="{{ route('login') }}"><span class="ms" style="font-size:16px;vertical-align:-3px">arrow_back</span> Back to sign in</a>
        </div>
      </form>
  @endif
@endsection

@push('scripts')
<script>
  const resend = $("#resend");
  if (resend) {
    let s = 60;
    const timer = setInterval(() => { s--; if (s <= 0) { clearInterval(timer); resend.disabled = false; resend.textContent = "Resend email"; } else $("#cd").textContent = s; }, 1000);
  }
</script>
@endpush
