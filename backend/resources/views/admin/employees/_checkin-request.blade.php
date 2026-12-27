{{-- "Check in again" request (2026-12-27): banner on the employee page + a popup when the page opens.
     Needs $checkinRequest (pending, today) and $todayDay (AttendanceDay summary of today). --}}
@php
    use App\Support\DisplayTime;
    $canDecide = auth()->user()->can('Update:Attendance');
    $sessions = collect($todayDay['sessions'] ?? [])->map(fn ($s) => $s['in']->format('H:i').' – '.($s['out']?->format('H:i') ?? 'now'))->join(' · ');
    $worked = $todayDay['worked_min'] ?? null;
@endphp
<div class="card mt-3 ci-req" id="ciReq">
  <div class="row wrap" style="gap:12px;align-items:flex-start">
    <span class="ms ci-ic" aria-hidden="true">front_hand</span>
    <div style="flex:1;min-width:220px">
      <div class="row wrap" style="gap:8px"><strong>{{ $checkinRequest->employee->name }} asked to check in again</strong><span class="badge warn">Waiting</span></div>
      <div class="muted mt-1">“{{ $checkinRequest->reason }}” · asked at {{ DisplayTime::format($checkinRequest->created_at, 'H:i') }}</div>
      <div class="muted">Today: {{ $sessions ?: 'no sessions' }}@if ($worked !== null) · worked {{ intdiv($worked, 60) }} h {{ $worked % 60 }} m @endif</div>
    </div>
  </div>
  @if ($canDecide)
    <form method="POST" action="{{ route('admin.checkin-requests.decide', $checkinRequest) }}" class="ci-form mt-3">
      @csrf
      <div class="field"><label>Note for the employee (optional)</label><input class="input" name="note" maxlength="255" placeholder="e.g. OK, visit the Salt Lake dealer"></div>
      <div class="row mt-2" style="gap:8px;justify-content:flex-end">
        <button class="btn btn-danger" name="decision" value="rejected"><span class="ms">close</span>Reject · no check-in today</button>
        <button class="btn btn-ink" name="decision" value="approved"><span class="ms">check</span>Approve · start session {{ count($todayDay['sessions'] ?? []) + 1 }}</button>
      </div>
    </form>
  @else
    <div class="muted mt-2">An admin with attendance edit access decides.</div>
  @endif
</div>

@push('head')
<style>
  .ci-req { border: 1.5px solid var(--warn); background: var(--warn-c); }
  .ci-ic { font-size: 26px; color: var(--warn); }
  .modal .ci-req { border: 0; background: none; box-shadow: none; padding: 0; margin: 0; }
  .modal.ci-modal { width: min(560px, 100%); opacity: 1; }
</style>
@endpush

@push('scripts')
<script>
  // Popup on page open: the same card in a modal. Closing it leaves the banner.
  document.addEventListener("admin:ready", () => {
    const card = document.getElementById("ciReq");
    if (!card) return;
    const w = document.createElement("div");
    w.className = "modal-wrap";
    w.innerHTML = `<div class="modal ci-modal" role="alertdialog" aria-modal="true"><button class="btn btn-ghost" data-x style="float:right" aria-label="Close"><span class="ms">close</span></button></div>`;
    const m = w.firstElementChild;
    m.appendChild(card.cloneNode(true)).removeAttribute("id");
    let s = document.querySelector(".scrim");
    if (!s) { s = document.createElement("div"); s.className = "scrim"; document.body.appendChild(s); }
    const close = () => { s.classList.remove("show"); w.remove(); };
    s.onclick = close;
    m.querySelector("[data-x]").onclick = close;
    document.body.appendChild(w);
    requestAnimationFrame(() => s.classList.add("show"));
  });
</script>
@endpush
