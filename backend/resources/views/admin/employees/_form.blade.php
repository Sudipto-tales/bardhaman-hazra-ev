{{-- Drawer form (employees.html newEmployee() + edit). $employee = null → create. --}}
@php
    $e = $employee;
    $v = fn (string $field, $default = null) => old($field, $e?->$field ?? $default);
    $time = fn ($t) => $t ? substr((string) $t, 0, 5) : null;
@endphp
<template id="empForm">
  <form id="ef" method="POST" action="{{ $e ? route('admin.employees.update', $e) : route('admin.employees.store') }}" enctype="multipart/form-data">
    @csrf @if ($e) @method('PUT') @endif
    <div class="form-grid">
      <div class="field full @error('name') bad @enderror"><label for="f1">Full name</label><input id="f1" class="input" name="name" value="{{ $v('name') }}" placeholder="e.g. Ritesh Kadam" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field @error('phone') bad @enderror"><label for="f2">Phone (login)</label><input id="f2" class="input" name="phone" value="{{ $v('phone') }}" placeholder="98xxx xxxxx" inputmode="tel" required>@error('phone')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field @error('employee_code') bad @enderror"><label for="f3">Employee code</label><input id="f3" class="input" name="employee_code" value="{{ $v('employee_code') }}">@error('employee_code')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field @error('duty_start') bad @enderror"><label for="f5">Duty starts</label><input id="f5" class="input" type="time" name="duty_start" value="{{ old('duty_start', $time($e?->duty_start) ?? '09:00') }}" required>@error('duty_start')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field @error('duty_end') bad @enderror"><label for="f6">Duty ends</label><input id="f6" class="input" type="time" name="duty_end" value="{{ old('duty_end', $time($e?->duty_end) ?? '19:00') }}" required>@error('duty_end')<span class="err-msg">{{ $message }}</span>@enderror</div>
      @if ($e)
        <div class="field full @error('email') bad @enderror"><label for="f7">Email</label><input id="f7" class="input" type="email" name="email" value="{{ $v('email') }}">@error('email')<span class="err-msg">{{ $message }}</span>@enderror</div>
        <div class="field @error('color') bad @enderror"><label for="f8">Colour</label><select id="f8" class="select" name="color">@foreach (App\Models\Employee::COLORS as $c)<option value="{{ $c }}" @selected($v('color') === $c)>● {{ $c }}</option>@endforeach</select><span class="hint">Avatar and route on the map</span></div>
        <div class="field @error('photo') bad @enderror"><label for="f9">Photo</label><input id="f9" class="input" type="file" name="photo" accept="image/*" @if ($e?->photo_path) data-current="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($e->photo_path) }}" @endif>@error('photo')<span class="err-msg">{{ $message }}</span>@enderror<span class="hint">JPG/PNG, max 2 MB</span></div>
      @else
        <div class="field full @error('password') bad @enderror">
          <label>Temporary password</label>
          <div class="row"><input class="input" name="password" id="tmpPw" style="flex:1;font-weight:700;letter-spacing:.08em" value="{{ old('password', $tempPassword) }}" readonly><button class="btn btn-soft" type="button" onclick="navigator.clipboard.writeText(document.getElementById('tmpPw').value).then(() => Admin.toast('Copied'))"><span class="ms">content_copy</span>Copy</button></div>
          <span class="hint">They must change it at first login.</span>@error('password')<span class="err-msg">{{ $message }}</span>@enderror
        </div>
      @endif
      <div class="field full"><div class="row"><label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $e?->is_active ?? true))><i></i></label><div><b style="font-size:13px">Active</b><div class="hint">Inactive employees can't sign in. Their data is purged 12 months after deactivation.</div></div></div></div>
    </div>
  </form>
</template>
@push('head')
<style>
  .field.bad .input, .field.bad .select { border-color: var(--alert); box-shadow: 0 0 0 4px var(--alert-c); }
  .err-msg { font-size: 12px; color: var(--alert-t); }
</style>
@endpush
