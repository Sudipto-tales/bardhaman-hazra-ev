@extends('admin.layouts.app', ['title' => 'Roles & permissions', 'crumb' => 'People'])

@php
    $label = fn ($name) => config("admin.roles.$name.0") ?? str($name)->headline();
    $locked = $current?->name === 'super_admin' || ! auth()->user()->can('update', $current);
    // 18g: custom roles nobody holds can be deleted
    $canDeleteRole = $current && ! array_key_exists($current->name, config('admin.roles')) && ! $current->users_count && auth()->user()->can('delete', $current);
@endphp

@push('head')
<style>
  .role-card { cursor: pointer; }
  .role-card.on { box-shadow: 0 0 0 2px var(--brand), var(--sh-card); }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div class="lead">Super Admin can create custom roles. Each role is a set of permissions per page.</div>
    @can('create', Spatie\Permission\Models\Role::class)
    <div class="actions"><button class="btn btn-ink" type="button" id="newRole"><span class="ms">add</span>New role</button></div>
    @endcan
  </div>

  @if ($errors->any())
    <div class="callout mt-3" style="background:var(--alert-c)"><span class="ms">error</span><div>{{ $errors->first() }}</div></div>
  @endif

  <div class="grid grid-side">
    <form class="card table-card" method="POST" action="{{ $current ? route('admin.roles.update', $current) : '#' }}">
      @csrf @method('PUT')
      <div class="toolbar">
        <div><div style="font-family:var(--font-head);font-weight:700;font-size:16px" id="roleTitle">{{ $current ? $label($current->name) : '' }}</div><div class="faint" style="font-size:12px" id="roleDesc">{{ $current ? config("admin.roles.{$current->name}.1") : '' }}</div></div>
        <span class="spacer"></span>
        @if ($canDeleteRole)<button class="btn btn-ghost btn-sm" type="submit" form="delRoleForm"><span class="ms" style="color:var(--alert-t)">delete</span>Delete role</button>@endif
        @unless ($locked)<button class="btn btn-ink btn-sm" type="submit"><span class="ms">check</span>Save</button>@endunless
      </div>
      <div class="table-wrap"><table class="tbl perm"><thead><tr><th>Page</th><th class="c">View</th><th class="c">Create</th><th class="c">Edit</th><th class="c">Delete</th><th class="c">Export</th></tr></thead><tbody id="perm">
        @foreach ($matrix as $module => $row)
          <tr><td class="mod">{{ $row['label'] }}</td>
            @foreach ($row['cells'] as $column => $cell)
              <td class="c"><input type="checkbox" class="check" name="perms[{{ $module }}][{{ $column }}]" value="1" aria-label="{{ $row['label'] }} {{ $column }}" @checked($cell['checked']) @disabled($locked || $row['fixed'] || ! $cell['exists']) @unless ($cell['exists'] || $row['fixed']) title="Comes with a later step" @endunless></td>
            @endforeach
          </tr>
        @endforeach
      </tbody></table></div>
    </form>
    <div class="stack" id="roles">
      @foreach ($roles as $i => $r)
        @php $builtIn = array_key_exists($r->name, config('admin.roles')); @endphp
        <a class="card role-card {{ $r->is($current) ? 'on' : '' }} {{ ['mint', '', 'lilac', '', 'sage'][$i % 5] }}" href="{{ route('admin.roles.index', ['role' => $r->name]) }}" style="color:inherit;text-decoration:none">
          <div class="row"><span class="icon-circle {{ $r->name === 'super_admin' ? 'dark' : '' }}"><span class="ms">{{ $r->name === 'super_admin' ? 'key' : 'shield_person' }}</span></span>
            <div><div style="font-weight:700">{{ $label($r->name) }}</div><div class="faint" style="font-size:12px">{{ $r->users_count }} user{{ $r->users_count === 1 ? '' : 's' }}{{ $builtIn ? ' · built-in' : '' }}</div></div></div>
          @if ($builtIn)<div class="muted mt-2" style="font-size:13px">{{ config("admin.roles.{$r->name}.1") }}</div>@endif
        </a>
      @endforeach
    </div>
  </div>
  @if ($canDeleteRole)
    <form class="row-del" id="delRoleForm" method="POST" action="{{ route('admin.roles.destroy', $current) }}" data-name="the {{ $label($current->name) }} role" data-confirm="Its permissions go with it." hidden>@csrf @method('DELETE')</form>
  @endif
  <form method="POST" action="{{ route('admin.roles.store') }}" id="newRoleForm" hidden>@csrf<input type="hidden" name="name"></form>
@endsection

@push('scripts')
<script>
  const { $, $$, animate, modal } = Admin;
  document.addEventListener("admin:ready", () => animate($$("#perm tr"), { opacity: [0, 1], x: [-8, 0] }, { stagger: .025, duration: .3 }));
  const nr = $("#newRole");
  if (nr) nr.onclick = () => modal({ title: "New role", ok: "Create role", body: `<div class="field mt-2"><label for="nrName">Name</label><input class="input" id="nrName" placeholder="e.g. Area Manager"></div><p class="faint mt-2" style="font-size:12.5px">Starts with no permissions. Tick them on the left, then Save.</p>`,
    onOk: () => { const f = $("#newRoleForm"); f.elements.name.value = $("#nrName").value; f.submit(); } });
</script>
@endpush
