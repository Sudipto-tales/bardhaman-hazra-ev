{{-- Staff row/card actions (18g): Edit (drawer, data-edit) · Delete (not self). --}}
@php $self = $s->is(auth()->user()); @endphp
<x-admin.row-actions :delete="! $self && auth()->user()->can('delete', $s) ? route('admin.staff.destroy', $s) : null" :name="$s->name"
  confirm="Their sign-ins end now. Records they made stay, without their name.">
  @can('update', $s)
    <button class="btn" type="button" title="Edit" aria-label="Edit {{ $s->name }}" data-edit="{{ json_encode(['id' => $s->id, 'name' => $s->name, 'email' => $s->email, 'role' => $role, 'is_active' => $s->is_active, 'self' => $self, 'update' => route('admin.staff.update', $s), 'reset' => route('admin.staff.reset', $s)]) }}"><span class="ms">edit</span></button>
  @endcan
</x-admin.row-actions>
