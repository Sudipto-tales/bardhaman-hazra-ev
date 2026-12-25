{{-- Brochure drawer form. $b = Brochure (exists → edit). Errors live in the 'brochure' bag; old() only for the form that failed. --}}
@php
  $err = $errors->brochure;
  $mine = (string) old('_brochure') === (string) ($b->id ?? 'new');
  $v = fn ($k, $d = null) => $mine ? old($k, $d) : $d;
@endphp
<form method="POST" action="{{ $b->exists ? route('admin.brochures.update', $b) : route('admin.brochures.store') }}" enctype="multipart/form-data" class="stack" style="gap:14px">
  @csrf @if ($b->exists) @method('PUT') @endif
  <input type="hidden" name="_brochure" value="{{ $b->id ?? 'new' }}">
  <div class="field @if ($mine && $err->has('title')) bad @endif"><label>Title</label><input class="input" name="title" value="{{ $v('title', $b->title) }}" placeholder="e.g. Storm spec sheet" maxlength="160" required>@if ($mine && $err->has('title'))<span class="err-msg">{{ $err->first('title') }}</span>@endif</div>
  <div class="field"><label>Scooter</label>
    <select class="select" name="product_id">
      <option value="">General catalogue (no scooter)</option>
      @foreach ($products as $p)<option value="{{ $p->id }}" @selected((string) $v('product_id', $b->product_id) === (string) $p->id)>{{ $p->name }}</option>@endforeach
    </select>
  </div>
  <div class="field @if ($mine && $err->has('file')) bad @endif"><label>PDF file <span class="faint">(up to 20 MB)</span></label>
    @if ($b->exists)<a class="up-chip" href="{{ $b->fileUrl() }}" target="_blank" rel="noopener" style="margin-bottom:8px"><span class="ms">picture_as_pdf</span><span class="n">Current file</span><small>{{ $b->sizeLabel() }}</small></a>@endif
    <label class="dropzone" style="padding:16px"><input type="file" name="file" accept="application/pdf" @unless ($b->exists) required @endunless><span class="ms">upload_file</span><b>{{ $b->exists ? 'Replace the PDF' : 'Choose a PDF' }}</b><span>Drop it here or click</span></label>
    @if ($mine && $err->has('file'))<span class="err-msg">{{ $err->first('file') }}</span>@endif
  </div>
  <div class="row" style="gap:18px;flex-wrap:wrap">
    <div class="field"><label>Published</label>
      <input type="hidden" name="is_published" value="0">
      <span class="toggle-cell"><label class="switch"><input type="checkbox" name="is_published" value="1" @checked($v('is_published', $b->exists ? $b->is_published : true))><i></i></label><span class="state">Shown on the website + app</span></span>
    </div>
    <div class="field" style="width:120px"><label>Order</label><input class="input" type="number" name="sort_order" min="0" max="9999" value="{{ $v('sort_order', $b->sort_order ?? 0) }}"></div>
  </div>
  <div class="row" style="gap:8px"><button class="btn btn-ink" type="submit"><span class="ms">save</span>{{ $b->exists ? 'Save' : 'Add brochure' }}</button></div>
</form>
