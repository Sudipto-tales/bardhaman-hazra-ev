@extends('admin.layouts.app', ['title' => $post->exists ? 'Edit post' : 'New post', 'crumb' => 'Content'])

@php
    $editing = $post->exists;
    $img = $post->image ? (str_starts_with($post->image, 'assets/') ? asset($post->image) : \Illuminate\Support\Facades\Storage::disk('public')->url($post->image)) : null;
    $val = fn ($k, $d = null) => old($k, data_get($post, $k, $d));
@endphp

@section('content')
<form method="POST" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data">
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="page-head">
    <div class="lead">{{ $editing ? 'Edit this' : 'Write a' }} blog article. It appears on the public blog once its status is <b>Published</b> and the date has passed.</div>
    <div class="actions">
      <a class="btn btn-ghost" href="{{ route('admin.posts.index') }}">Cancel</a>
      @if ($editing)
      <a class="btn btn-ghost" href="{{ route('site.blog-single') }}?slug={{ $post->slug }}" target="_blank" rel="noopener"><span class="ms">open_in_new</span>Preview</a>
      @endif
      <button class="btn btn-ink" type="submit"><span class="ms">save</span>{{ $editing ? 'Save' : 'Create' }}</button>
    </div>
  </div>

  @if ($errors->any())
  <div class="card mb-3" style="border-color:var(--alert)"><b>Not saved.</b> <span class="faint">Fix the {{ $errors->count() }} marked {{ Str::plural('field', $errors->count()) }} below.</span></div>
  @endif

  <div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(260px,1fr);gap:18px;align-items:start">
    {{-- Main --}}
    <section class="card" style="display:grid;gap:14px">
      <div class="field {{ $errors->has('title') ? 'bad' : '' }}"><label>Title</label><input class="input" name="title" value="{{ $val('title') }}" required>@error('title')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('slug') ? 'bad' : '' }}"><label>Slug <span class="faint">(the URL; leave blank to make one from the title)</span></label><input class="input" name="slug" value="{{ $val('slug') }}" placeholder="auto">@error('slug')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('excerpt') ? 'bad' : '' }}"><label>Excerpt <span class="faint">(the summary in listings and share cards)</span></label><textarea class="input" name="excerpt" rows="2" maxlength="500">{{ $val('excerpt') }}</textarea>@error('excerpt')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('body') ? 'bad' : '' }}"><label>Body <span class="faint">(headings, lists, quotes, images from Media · Preview shows the website look)</span></label><textarea class="input" name="body" rows="16" data-editor data-preview-css="{{ asset('styles/site.css') }} {{ asset('styles/pages/blog-single.css') }}" aria-label="Body">{{ $val('body') }}</textarea>@error('body')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('pending') ? 'bad' : '' }}"><label>Pending note <span class="faint">(optional “content to be supplied” banner for stub posts)</span></label><input class="input" name="pending" value="{{ $val('pending') }}">@error('pending')<span class="err-msg">{{ $message }}</span>@enderror</div>
    </section>

    {{-- Side --}}
    <section class="card" style="display:grid;gap:14px">
      <div class="field {{ $errors->has('status') ? 'bad' : '' }}"><label>Status</label>
        <select class="select" name="status">
          <option value="draft" @selected($val('status', 'draft') === 'draft')>Draft</option>
          <option value="published" @selected($val('status') === 'published')>Published</option>
        </select>@error('status')<span class="err-msg">{{ $message }}</span>@enderror
      </div>
      <div class="field {{ $errors->has('published_at') ? 'bad' : '' }}"><label>Publish date</label><input class="input" type="date" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d')) }}"><span class="hint">Blank + Published = today. A future date hides it until then.</span>@error('published_at')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('category') ? 'bad' : '' }}"><label>Category</label>
        <select class="select" name="category">
          @foreach ($categories as $c)<option value="{{ $c->name }}" @selected($val('category') === $c->name)>{{ $c->name }}</option>@endforeach
        </select>@error('category')<span class="err-msg">{{ $message }}</span>@enderror
      </div>
      <div class="field {{ $errors->has('author_id') ? 'bad' : '' }}"><label>Author</label>
        <select class="select" name="author_id">
          <option value="">— None —</option>
          @foreach ($authors as $a)<option value="{{ $a->id }}" @selected((string) $val('author_id') === (string) $a->id)>{{ $a->name }}</option>@endforeach
        </select>@error('author_id')<span class="err-msg">{{ $message }}</span>@enderror
      </div>
      <div class="field {{ $errors->has('read_minutes') ? 'bad' : '' }}"><label>Read time (min)</label><input class="input" type="number" name="read_minutes" min="0" max="120" value="{{ $val('read_minutes') }}">@error('read_minutes')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field"><label>Featured</label>
        <input type="hidden" name="is_featured" value="0">
        <label class="switch"><input type="checkbox" name="is_featured" value="1" @checked($val('is_featured'))><i></i></label>
        <span class="hint">Shown large at the top of the blog.</span>
      </div>
      <div class="field {{ $errors->has('image') ? 'bad' : '' }}"><label>Cover image</label>
        @if ($img)<div style="margin-bottom:8px"><img src="{{ $img }}" alt="" style="max-width:100%;border-radius:var(--r-md)"></div>
          <label style="display:inline-flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>@endif
        <div class="row" style="gap:8px;flex-wrap:wrap"><input class="input" type="file" name="image" accept="image/*" style="flex:1 1 220px">@can('viewAny', App\Models\Media::class)<button type="button" class="btn btn-soft" data-pick-media><span class="ms">photo_library</span>Choose from Media</button>@endcan</div><input type="hidden" name="image_media_id" data-media-id value="{{ old('image_media_id') }}">@error('image')<span class="err-msg">{{ $message }}</span>@enderror
      </div>
      <div class="field {{ $errors->has('image_pos') ? 'bad' : '' }}"><label>Image focus <span class="faint">(CSS object-position)</span></label><input class="input" name="image_pos" value="{{ $val('image_pos', '50% 50%') }}" placeholder="50% 50%">@error('image_pos')<span class="err-msg">{{ $message }}</span>@enderror</div>
      <div class="field {{ $errors->has('link') ? 'bad' : '' }}"><label>Related link <span class="faint">(optional)</span></label><input class="input" name="link" value="{{ $val('link') }}" placeholder="models.html">@error('link')<span class="err-msg">{{ $message }}</span>@enderror</div>
    </section>
  </div>
</form>
@endsection
