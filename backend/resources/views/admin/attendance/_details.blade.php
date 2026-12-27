@php
    use App\Support\DisplayTime;
    $tz = DisplayTime::zone();
    $typeLabels = ['in' => 'Check-in', 'out' => 'Check-out', 'break_start' => 'Break start', 'break_end' => 'Break end'];
    $breakTypes = config('attendance.break_types');
@endphp
<div class="att-details">
  @if (count($day['sessions'] ?? []) > 1)
    <div style="font-size:13px;margin-bottom:12px">
      @foreach ($day['sessions'] as $s)
        <div><b>Session {{ $s['no'] }}</b> · {{ $s['in']->format('H:i') }} – {{ $s['out']?->format('H:i') ?? 'open' }}@if ($s['worked_min'] !== null) · {{ intdiv($s['worked_min'], 60) }}h {{ str_pad($s['worked_min'] % 60, 2, '0', STR_PAD_LEFT) }}m @endif</div>
      @endforeach
      <div class="faint">Time between sessions is not worked time.</div>
    </div>
  @endif
  @if ($day['breaks'])
    <p class="faint" style="font-size:13px;font-weight:600;margin-bottom:12px">
      {{ count($day['breaks']) }} {{ \Illuminate\Support\Str::plural('break', count($day['breaks'])) }} · {{ $day['break_min'] }} min
      (tracking paused; worked time excludes breaks)
    </p>
  @endif
  @forelse ($day['records'] as $a)
    <div class="row" style="gap:14px;align-items:flex-start;margin-bottom:14px">
      <div style="font-size:13px">
        <div style="font-weight:600">
          {{ $typeLabels[$a->type] ?? $a->type }}@if ($a->break_type) ({{ $breakTypes[$a->break_type] ?? $a->break_type }})@endif
          · {{ DisplayTime::of($a->at)->format('H:i') }}
          @if ($a->source === 'admin') · added by {{ $a->createdBy?->name ?? 'admin' }}
          @elseif ($a->source === 'auto') · automatic (no check-out by 12 midnight)@endif
        </div>
        @if ($a->note)<div class="faint">{{ $a->note }}</div>@endif
        @if ($a->lat !== null)
          <a class="link" target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $a->lat }},{{ $a->lng }}">
            Open location (±{{ (int) $a->accuracy }} m)</a>
          @if ($a->distance_from_office_m !== null) · {{ number_format($a->distance_from_office_m / 1000, 1) }} km from office @endif
        @endif
      </div>
    </div>
  @empty
    <p style="font-size:13px">No check-in or check-out on this day.</p>
  @endforelse
</div>
