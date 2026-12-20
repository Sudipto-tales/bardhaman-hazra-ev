{{-- admin.js ui.battery() --}}
@if ($b === null)<span class="faint">—</span>@else
@php [$ic, $cls] = $b < 15 ? ['battery_alert', 'alert'] : ($b < 40 ? ['battery_3_bar', 'warn'] : ($b < 80 ? ['battery_5_bar', 'neutral'] : ['battery_full', 'neutral'])); @endphp
<span class="badge {{ $cls }}"><span class="ms " aria-hidden="true">{{ $ic }}</span>{{ $b }}%</span>
@endif
