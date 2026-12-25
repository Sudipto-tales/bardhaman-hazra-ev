@extends('admin.layouts.app', ['title' => $opening->exists ? 'Edit opening' : 'New opening', 'crumb' => 'Content'])

@php
    $editing = $opening->exists;
    $val = fn ($k, $d = null) => old($k, data_get($opening, $k, $d));
    $lines = fn ($k) => old($k, implode("\n", (array) data_get($opening, $k, [])));
@endphp

@section('content')
<form method="POST" action="{{ $editing ? route('admin.jobs.update', $opening) : route('admin.jobs.store') }}">
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="page-head">
    <div class="lead">{{ $editing ? 'Edit this' : 'Add a' }} job opening. It appears on the public career page while its status is <b>Open</b>.</div>
    <div class="actions">
      <a class="btn btn-ghost" href="{{ route('admin.jobs.index') }}">Cancel</a>
      <a class="btn btn-ghost" href="{{ route('site.career') }}" target="_blank" rel="noopener"><span class="ms">open_in_new</span>Preview</a>
      <button class="btn btn-ink" type="submit"><span class="ms">save</span>{{ $editing ? 'Save' : 'Create' }}</button>
    </div>
  </div>

  @if ($errors->any())
  <div class="card mb-3" style="border-color:var(--alert)"><b>Not saved.</b> <span class="faint">Fix the {{ $errors->count() }} marked {{ Str::plural('field', $errors->count()) }} below.</span></div>
  @endif

  <div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(260px,1fr);gap:18px;align-items:start">
    {{-- Main --}}
    <section class="card" style="display:grid;gap:14px">
      <div class="field {{ $errors->has('title') ? 'bad' : '' }}"><label>Role title</label><input class="input" name="title" value="{{ $val('title') }}" required>@error('title')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('slug') ? 'bad' : '' }}"><label>Slug <span class="faint">(used in the apply link; leave blank to make one from the title)</span></label><input class="input" name="slug" value="{{ $val('slug') }}" placeholder="auto">@error('slug')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('summary') ? 'bad' : '' }}"><label>Summary <span class="faint">(the “The role” line)</span></label><textarea class="input" name="summary" rows="3" maxlength="1000">{{ $val('summary') }}</textarea>@error('summary')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('body') ? 'bad' : '' }}"><label>Description <span class="faint">(optional · shown under the bullet lists when the role is opened)</span></label><textarea class="input" name="body" rows="10" data-editor data-preview-css="{{ asset('styles/site.css') }}" aria-label="Description">{{ $val('body') }}</textarea>@error('body')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('responsibilities') ? 'bad' : '' }}"><label>You will <span class="faint">(one bullet per line)</span></label><textarea class="input" name="responsibilities" rows="5">{{ $lines('responsibilities') }}</textarea>@error('responsibilities')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('requirements') ? 'bad' : '' }}"><label>You have <span class="faint">(one bullet per line)</span></label><textarea class="input" name="requirements" rows="5">{{ $lines('requirements') }}</textarea>@error('requirements')<span class="err-msg">{{ $message }}</span>@enderror</div>
    </section>

    {{-- Side --}}
    <section class="card" style="display:grid;gap:14px">
      <div class="field"><label>Status</label>
        <input type="hidden" name="is_open" value="0">
        <label class="switch"><input type="checkbox" name="is_open" value="1" @checked($val('is_open', true))><i></i></label>
        <span class="hint">On = Open, listed on the career page.</span>
      </div>
      <div class="field {{ $errors->has('department') ? 'bad' : '' }}"><label>Department</label>
        <select class="select" name="department">
          @foreach ($departments as $d)<option value="{{ $d }}" @selected($val('department') === $d)>{{ $d }}</option>@endforeach
        </select>@error('department')<span class="err-msg">{{ $message }}</span>@enderror
      </div>
      <div class="field {{ $errors->has('location') ? 'bad' : '' }}"><label>Location</label><input class="input" name="location" value="{{ $val('location') }}" placeholder="Bardhaman" required>@error('location')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('type') ? 'bad' : '' }}"><label>Type</label><input class="input" name="type" value="{{ $val('type', 'Full-time') }}" placeholder="Full-time" required>@error('type')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('experience') ? 'bad' : '' }}"><label>Experience <span class="faint">(optional)</span></label><input class="input" name="experience" value="{{ $val('experience') }}" placeholder="1–3 yrs">@error('experience')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('sort_order') ? 'bad' : '' }}"><label>Sort order</label><input class="input" type="number" name="sort_order" value="{{ $val('sort_order', 0) }}" min="0"><span class="hint">Lower numbers show first.</span>@error('sort_order')<span class="err-msg">{{ $message }}</span>@enderror</div>
      @if ($editing)
      <div class="field">
        <button class="btn btn-ghost" type="submit" form="delForm" style="color:var(--alert)"><span class="ms">delete</span>Delete opening</button>
      </div>
      @endif
    </section>
  </div>
</form>

@if ($editing)
<form id="delForm" method="POST" action="{{ route('admin.jobs.destroy', $opening) }}" onsubmit="return confirm('Delete this opening? This cannot be undone.')">@csrf @method('DELETE')</form>
@endif
@endsection
