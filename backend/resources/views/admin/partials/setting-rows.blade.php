{{-- Settings rows for one section (demo settings.html S[...] rows, server-rendered). $section, $canEdit --}}
@php use App\Support\Settings; @endphp
@foreach (Settings::FIELDS[$section] as $key => [$label, $hint, $type, $unit])
  @continue(in_array($type, ['office', 'emails', 'string', 'email'], true))
  @php
    $name = preg_replace('/\.([^.]+)/', '[$1]', $key);
    $value = Settings::value($key);
    $default = Settings::default($key);
  @endphp
  <div class="set-row {{ $errors->has($key) ? 'bad' : '' }}" data-row="{{ $key }}" data-sec="{{ $section }}">
    <div class="l"><b>{{ $label }}</b>@if ($hint)<span>{{ $hint }}</span>@endif
      @error($key)<span class="err-msg">{{ $message }}</span>@enderror</div>
    <div class="ctl">
      @if ($type === 'bool')
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="switch"><input type="checkbox" name="{{ $name }}" value="1" data-k="{{ $key }}" data-orig="{{ $value ? 1 : 0 }}" data-default="{{ $default ? 1 : 0 }}" @checked(old($key, $value)) @disabled(! $canEdit)><i></i></label>
      @elseif ($type === 'lock')
        <span class="badge {{ $value ? 'success' : 'neutral' }}">{{ $value ? 'On' : 'Off' }}</span><span class="ms lock" title="Fixed by the plan">lock</span>
      @else
        @php [$min, $max] = Settings::range($key); @endphp
        <span class="with-unit"><input class="input" inputmode="numeric" name="{{ $name }}" data-k="{{ $key }}" data-orig="{{ $value }}" data-default="{{ $default }}" value="{{ old($key, $value) }}" min="{{ $min }}" max="{{ $max }}" title="{{ $min }}–{{ $max }}" @disabled(! $canEdit)><em>{{ $unit }}</em></span>
      @endif
    </div>
  </div>
@endforeach
