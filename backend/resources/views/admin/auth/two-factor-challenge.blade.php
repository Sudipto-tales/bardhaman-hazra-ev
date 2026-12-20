@extends('admin.layouts.auth', ['title' => 'Two-step check'])

@section('form')
  @php $recovery = request()->boolean('recovery') || $errors->has('recovery_code'); @endphp
      <!-- Step 2: 2FA -->
      <form class="auth-step" data-step="2" method="POST" action="{{ route('two-factor.login') }}">
        @csrf
        <span class="icon-circle" style="width:56px;height:56px;background:var(--g-mint);border:0;color:var(--brand-strong)"><span class="ms" style="font-size:28px">verified_user</span></span>
        <h1 class="mt-3">Two-step check</h1>
        @if ($recovery)
          <p class="muted mt-1">Enter one of your recovery codes. Each code works once.</p>
          <div class="field mt-4 @error('recovery_code') bad @enderror"><label for="rc">Recovery code</label><input id="rc" name="recovery_code" class="input mono" autocomplete="one-time-code" required autofocus>@error('recovery_code')<span class="err-msg">{{ $message }}</span>@enderror</div>
          <button class="btn btn-ink btn-block mt-4" style="height:46px" type="submit">Verify</button>
          <a class="link mt-2" style="display:inline-block;font-size:13px" href="{{ route('two-factor.login') }}">Use the authenticator app</a>
        @else
          <p class="muted mt-1">Enter the 6-digit code from your authenticator app.</p>
          <div class="field @error('code') bad @enderror">
            <div class="otp mt-4"><input type="hidden" name="code">@for ($i = 0; $i < 6; $i++)<input inputmode="numeric" maxlength="6" aria-label="Digit" autocomplete="{{ $i ? 'off' : 'one-time-code' }}">@endfor</div>
            @error('code')<span class="err-msg mt-2">{{ $message }}</span>@enderror
          </div>
          <button class="btn btn-ink btn-block mt-4" style="height:46px" type="submit">Verify</button>
          <a class="link mt-2" style="display:inline-block;font-size:13px" href="{{ route('two-factor.login', ['recovery' => 1]) }}">Use a recovery code</a>
        @endif
      </form>
@endsection
