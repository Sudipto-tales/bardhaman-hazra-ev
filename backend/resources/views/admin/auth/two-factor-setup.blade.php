@extends('admin.layouts.auth', ['title' => 'Set up two-step sign-in'])

{{-- Not in the demo as a page: first-time 2FA setup, built from login.html step 2 + profile.html 2FA pieces. --}}
@section('form')
  @if ($step === 'start')
      <form class="auth-step" method="POST" action="{{ route('two-factor.enable') }}">
        @csrf
        <span class="icon-circle" style="width:56px;height:56px;background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms" style="font-size:28px">verified_user</span></span>
        <h1 class="mt-3">Set up two-step sign-in</h1>
        <p class="muted mt-1">Required for all staff. After your password you'll enter a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, 2FAS…).</p>
        <button class="btn btn-ink btn-block mt-4" style="height:46px" type="submit">Start <span class="ms">arrow_forward</span></button>
      </form>
  @elseif ($step === 'scan')
      <form class="auth-step" method="POST" action="{{ route('two-factor.confirm') }}">
        @csrf
        <span class="icon-circle" style="width:56px;height:56px;background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms" style="font-size:28px">qr_code_2</span></span>
        <h1 class="mt-3">Scan with your phone</h1>
        <p class="muted mt-1">1. Open the authenticator app and scan this code.<br>2. Enter the 6-digit code it shows.</p>
        <div class="card mt-3" style="display:flex;justify-content:center;padding:16px;background:#fff">{!! $user->twoFactorQrCodeSvg() !!}</div>
        <p class="faint mt-2" style="font-size:12px">Can't scan? Enter this key: <b class="mono">{{ decrypt($user->two_factor_secret) }}</b></p>
        @php $codeError = $errors->confirmTwoFactorAuthentication->first('code'); @endphp
        <div class="field {{ $codeError ? 'bad' : '' }}">
          <div class="otp mt-3"><input type="hidden" name="code">@for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="6" aria-label="Digit" autocomplete="off">@endfor</div>
          @if ($codeError)<span class="err-msg mt-2">{{ $codeError }}</span>@endif
        </div>
        <button class="btn btn-ink btn-block mt-4" style="height:46px" type="submit">Verify</button>
      </form>
  @else
      <div class="auth-step">
        <span class="icon-circle" style="width:56px;height:56px;background:var(--g-lilac);border:0"><span class="ms" style="font-size:28px">key</span></span>
        <h1 class="mt-3">Save your recovery codes</h1>
        <p class="muted mt-1">Two-step sign-in is on. If you lose your phone, each of these codes signs you in once.</p>
        <div class="mt-3">@include('admin.partials.recovery-codes', ['codes' => $user->recoveryCodes()])</div>
        <a class="btn btn-ink btn-block mt-4" style="height:46px" href="{{ route('admin.dashboard') }}">I saved them, continue <span class="ms">arrow_forward</span></a>
      </div>
  @endif
  <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="link" type="submit" style="background:none;border:0;padding:0;font:inherit;font-size:13px;cursor:pointer">Sign out</button></form>
@endsection
