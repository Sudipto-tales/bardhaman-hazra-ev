{{-- Employee row/card actions (18g): View · Edit · Activate/Deactivate. No delete (data purge = artisan PurgeEmployee). --}}
<x-admin.row-actions :view="route('admin.employees.show', $e)" :edit="$canEdit ? route('admin.employees.show', [$e, 'edit' => 1]) : null" :name="$e->name">
  @if ($canEdit)
    <form method="POST" action="{{ route('admin.employees.active', $e) }}"
      @if ($e->is_active) data-confirm-title="Deactivate {{ $e->name }}?" data-confirm="They can't sign in any more. Tracking history stays for 12 months, then it's purged." data-confirm-ok="Deactivate" data-confirm-danger @endif>
      @csrf @method('PUT')
      <input type="hidden" name="is_active" value="{{ $e->is_active ? 0 : 1 }}">
      @if ($e->is_active)
        <button class="btn del" type="submit" title="Deactivate" aria-label="Deactivate {{ $e->name }}"><span class="ms">person_off</span></button>
      @else
        <button class="btn" type="submit" title="Activate" aria-label="Activate {{ $e->name }}"><span class="ms">person_check</span></button>
      @endif
    </form>
  @endif
</x-admin.row-actions>
