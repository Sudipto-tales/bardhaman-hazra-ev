{{-- Resources › Media header: Library / Site images tabs (server-side, ?tab=site). --}}
<div class="page-head">
  <div class="lead">{{ $lead }}</div>
  <div class="actions">
    <div class="tabs">
      <a class="tab {{ $tab === 'library' ? 'on' : '' }}" href="{{ route('admin.media.index') }}" style="display:inline-flex;align-items:center">Library</a>
      <a class="tab {{ $tab === 'site' ? 'on' : '' }}" href="{{ route('admin.media.index', ['tab' => 'site']) }}" style="display:inline-flex;align-items:center">Site images</a>
    </div>
    {{ $actions ?? '' }}
  </div>
</div>
