@extends('admin.layouts.app', ['title' => 'Media', 'crumb' => 'Resources'])

@section('content')
@php $canEdit = auth()->user()->can('update', App\Models\Media::class); @endphp
@include('admin.media._head', ['tab' => 'site', 'lead' => 'The main images on the public website. Replace one and every page that shows it uses the new image. Reset brings back the original.'])

<div class="stat-strip" style="margin-bottom:18px">
  <div class="card mint"><div class="stat-label">Site images</div><div class="stat-value">{{ collect($groups)->flatten(1)->count() }}</div><div class="stat-cap">{{ $replaced }} replaced · {{ collect($groups)->flatten(1)->count() - $replaced }} original</div></div>
</div>

@foreach ($groups as $group => $slots)
  <section style="margin-bottom:22px">
    <div class="sec-title" style="margin:0 0 10px">{{ $group }}</div>
    <div class="card-grid" style="padding:0">
      @foreach ($slots as $s)
        <div class="card flat ent-card">
          <div class="ent-media"><img src="{{ $s['url'] }}" alt="" loading="lazy" style="object-fit:cover">
            <span class="badge {{ $s['media'] ? 'success' : 'neutral' }}">{{ $s['media'] ? 'Replaced' : 'Original' }}</span>
          </div>
          <div style="min-width:0"><div class="t">{{ $s['label'] }}</div><div class="s">{{ $s['hint'] }}</div></div>
          @if ($canEdit)
          <div class="ent-foot" style="gap:6px;flex-wrap:wrap;justify-content:flex-start">
            <form method="POST" action="{{ route('admin.media.slot', $s['key']) }}" enctype="multipart/form-data" class="row" style="gap:6px">
              @csrf @method('PUT')
              <input type="hidden" name="media_id">
              <button type="button" class="btn btn-soft btn-sm" data-pick-slot><span class="ms">photo_library</span>Choose</button>
              <label class="btn btn-ghost btn-sm" style="cursor:pointer"><span class="ms">upload</span>Upload<input type="file" name="file" accept="image/*" hidden data-autosubmit></label>
            </form>
            @if ($s['media'])
            <form method="POST" action="{{ route('admin.media.slot.reset', $s['key']) }}" data-confirm-title="Use the original image?" data-confirm="{{ $s['label'] }} goes back to the design image. Your uploaded image stays in the library." data-confirm-ok="Reset">
              @csrf @method('DELETE')
              <button class="btn btn-ghost btn-sm" type="submit"><span class="ms">restart_alt</span>Reset</button>
            </form>
            @endif
          </div>
          @endif
        </div>
      @endforeach
    </div>
  </section>
@endforeach
@error('file')<script>document.addEventListener("DOMContentLoaded", () => Admin.toast(@json($message), "error"));</script>@enderror
@error('media_id')<script>document.addEventListener("DOMContentLoaded", () => Admin.toast(@json($message), "error"));</script>@enderror
@endsection

@push('scripts')
@include('admin.partials.list-js')
<script>
(() => {
  document.addEventListener("change", ev => { if (ev.target.matches("[data-autosubmit]") && ev.target.files.length) ev.target.form.submit(); });
  document.addEventListener("click", ev => {
    const b = ev.target.closest("[data-pick-slot]");
    if (!b) return;
    const f = b.form;
    MediaPicker.open({ onPick: item => { f.querySelector('[name="media_id"]').value = item.id; f.submit(); } });
  });
})();
</script>
@endpush
