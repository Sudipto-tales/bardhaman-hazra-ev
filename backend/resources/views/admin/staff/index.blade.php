@extends('admin.layouts.app', ['title' => 'Staff', 'crumb' => 'People'])

@php $label = fn ($name) => config("admin.roles.$name.0") ?? str($name)->headline(); @endphp

@section('content')
  <div class="page-head">
    <div class="lead">Office users of this web panel. Separate from field employees. Two-factor sign-in is required.</div>
    @can('create', App\Models\User::class)
    <div class="actions"><button class="btn btn-ink" id="newBtn" type="button"><span class="ms">person_add</span>Invite staff</button></div>
    @endcan
  </div>

  @include('admin.partials.temp-password')

  <div class="stat-strip">
    <div class="stat-mini"><span class="icon-circle"><span class="ms">manage_accounts</span></span><div><div class="v" data-count="{{ $stats['active'] }}">{{ $stats['active'] }}</div><div class="l">Active staff</div></div></div>
    <div class="stat-mini"><span class="icon-circle"><span class="ms">shield_person</span></span><div><div class="v" data-count="{{ $stats['roles'] }}">{{ $stats['roles'] }}</div><div class="l">Roles</div></div></div>
    <div class="stat-mini"><span class="icon-circle" style="background:var(--warn-c);color:var(--warn)"><span class="ms">password</span></span><div><div class="v" data-count="{{ $stats['mustChange'] }}">{{ $stats['mustChange'] }}</div><div class="l">Must change password</div></div></div>
  </div>

  <x-admin.table id="tbl" :paginator="$staff" search="Search…" gridable
    :filters="[['name' => 'role', 'label' => 'Role', 'options' => $roles->mapWithKeys(fn ($r) => [$r->name => $label($r->name)])->all()]]"
    :columns="[['label' => 'Name', 'sort' => 'name'], ['label' => 'Role'], ['label' => '2FA'], ['label' => 'Last active', 'sort' => 'last'], ['label' => 'Status'], ['label' => '', 'align' => 'r']]">
    @foreach ($staff as $s)
      @php $role = $s->getRoleNames()->first(); @endphp
      <tr>
        <td><div class="cell-user">@include('admin.partials.av', ['u' => $s, 'size' => 'sm'])<div><div class="n">{{ $s->name }}</div><div class="s">{{ $s->email }}</div></div></div></td>
        <td><span class="badge {{ $role === 'super_admin' ? 'brand' : 'neutral' }}"><span class="ms">shield_person</span>{{ $role ? $label($role) : 'No role' }}</span></td>
        <td>@if ($s->hasTwoFactorSetUp())<span class="badge success"><span class="ms">verified_user</span>On</span>@else<span class="badge warn"><span class="ms">gpp_maybe</span>Setup pending</span>@endif</td>
        <td>{{ $s->last_login_at?->diffForHumans() ?? 'Never' }}</td>
        <td>@if ($s->is_active)<span class="badge success"><span class="ms">check_circle</span>Active</span>@else<span class="badge neutral"><span class="ms">block</span>Inactive</span>@endif</td>
        <td class="r">@include('admin.staff._row-actions')</td>
      </tr>
    @endforeach
    <x-slot:cards>
      @foreach ($staff as $s)
        @php $role = $s->getRoleNames()->first(); @endphp
        <x-admin.grid-card :title="$s->name" :sub="$s->email">
          <x-slot:avatar>@include('admin.partials.av', ['u' => $s])</x-slot:avatar>
          <x-slot:meta>
            <span class="badge {{ $role === 'super_admin' ? 'brand' : 'neutral' }}"><span class="ms">shield_person</span>{{ $role ? $label($role) : 'No role' }}</span>
            @if ($s->hasTwoFactorSetUp())<span class="badge success"><span class="ms">verified_user</span>2FA</span>@else<span class="badge warn"><span class="ms">gpp_maybe</span>2FA pending</span>@endif
            @unless ($s->is_active)<span class="badge neutral"><span class="ms">block</span>Inactive</span>@endunless
          </x-slot:meta>
          <x-slot:foot>{{ $s->last_login_at ? 'Active '.$s->last_login_at->diffForHumans() : 'Never signed in' }}</x-slot:foot>
          <x-slot:actions>@include('admin.staff._row-actions')</x-slot:actions>
        </x-admin.grid-card>
      @endforeach
    </x-slot:cards>
  </x-admin.table>

  {{-- drawer form (demo builds it in JS; here a real form) --}}
  <template id="staffForm">
    <form id="sf" method="POST" action="{{ route('admin.staff.store') }}">
      @csrf
      <input type="hidden" name="_method" value="POST">
      <input type="hidden" name="_edit" value="{{ old('_edit') }}">
      <div class="form-grid">
        <div class="field full @error('name') bad @enderror"><label for="sfName">Name</label><input class="input" id="sfName" name="name" value="{{ old('name') }}" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full @error('email') bad @enderror"><label for="sfEmail">Email</label><input class="input" id="sfEmail" type="email" name="email" value="{{ old('email') }}" required>@error('email')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full @error('role') bad @enderror"><label for="sfRole">Role</label><select class="select" id="sfRole" name="role">@foreach ($assignable as $r)<option value="{{ $r->name }}" @selected(old('role') === $r->name)>{{ $label($r->name) }}</option>@endforeach</select>
          <span class="hint">Managers see all field employees (no team scoping).</span>@error('role')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field full"><div class="row"><label class="switch"><input type="checkbox" id="sfActive" name="is_active" value="1" @checked(old('is_active', true))><i></i></label><b style="font-size:13px">Active</b></div></div>
        <div class="field full" id="sfReset" hidden><button class="btn btn-ghost" type="button" id="rp"><span class="ms">lock_reset</span>Reset password & 2FA</button></div>
      </div>
    </form>
  </template>
  <form method="POST" id="resetForm" hidden>@csrf</form>
@endsection

@push('head')
<style>
  .field.bad .input, .field.bad .select { border-color: var(--alert); box-shadow: 0 0 0 4px var(--alert-c); }
  .err-msg { font-size: 12px; color: var(--alert-t); }
</style>
@endpush

@push('scripts')
<script>
  const { drawer, modal, $ } = Admin;
  function form(s, keepOld) {
    drawer({
      title: s ? "Edit " + Admin.esc(s.name) : "Invite staff", sub: s ? Admin.esc(s.email) : "They get a temporary password and set up 2FA at first login",
      body: $("#staffForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button><button class="btn btn-ink" type="submit" form="sf">${s ? "Save" : "Send invite"}</button>`,
    });
    const f = $("#sf");
    if (s) {
      f.action = s.update; f.elements._method.value = "PUT"; f.elements._edit.value = JSON.stringify(s);
      if (!keepOld) { $("#sfName").value = s.name; $("#sfEmail").value = s.email; if (s.role) $("#sfRole").value = s.role; $("#sfActive").checked = s.is_active; }
      if (s.self) { $("#sfRole").disabled = true; $("#sfActive").disabled = true; f.insertAdjacentHTML("beforeend", `<input type="hidden" name="role" value="${Admin.esc(s.role)}"><input type="hidden" name="is_active" value="1">`); }
      else {
        $("#sfReset").hidden = false;
        $("#rp").onclick = () => modal({ title: "Reset password and 2FA?", body: "They'll set both up again at next sign-in.", ok: "Reset", onOk: () => { const r = $("#resetForm"); r.action = s.reset; r.submit(); } });
      }
    }
  }
  document.addEventListener("click", ev => { const b = ev.target.closest("[data-edit]"); if (b) form(JSON.parse(b.dataset.edit)); });
  const nb = $("#newBtn"); if (nb) nb.onclick = () => form(null);
  @if ($errors->any())
    document.addEventListener("admin:ready", () => form({!! old('_edit') ? json_encode(json_decode(old('_edit'), true)) : 'null' !!}, true));
  @endif
</script>
@endpush
