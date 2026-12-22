@extends('admin.layouts.app', [
    'title' => 'Bulk upload products',
    'crumb' => 'Sales / Products',
    'navActive' => 'admin.products.index',
])

@push('head')
<style>
  .tmpl-cols { display: flex; flex-wrap: wrap; gap: 6px; }
  .opt { display: flex; gap: 12px; padding: 12px 14px; border-radius: var(--r-md); border: 1px solid var(--line); cursor: pointer; align-items: flex-start; }
  .opt:has(input:checked) { border-color: var(--ink); background: var(--surface-2); }
  .opt input { margin-top: 3px; accent-color: var(--brand); }
  .opt b { font-size: 14px; } .opt span { display: block; font-size: 12.5px; color: var(--text-2); }
</style>
@endpush

@section('content')
  <div class="page-head">
    <div class="row wrap" style="gap:10px"><a class="btn btn-ghost btn-sm" href="{{ route('admin.products.index') }}"><span class="ms">arrow_back</span>Products</a><span class="lead">Add or update many products from one CSV file. Rows match on SKU.</span></div>
    <div class="actions"><a class="btn btn-ghost" href="{{ route('admin.products.import.template') }}"><span class="ms">download</span>Download template</a></div>
  </div>

  <div class="wsteps" id="steps">
    <div class="{{ $step === 1 ? 'on' : '' }}"><span class="n">1</span><div>Upload<small>CSV file</small></div></div>
    <div class="{{ $step === 3 ? 'on' : '' }}"><span class="n">2</span><div>Check<small>Fix or skip errors</small></div></div>
    <div><span class="n">3</span><div>Import<small>Done</small></div></div>
  </div>

  @if ($step === 1)
  {{-- Step 1: upload --}}
  <div class="grid grid-side">
    <form class="card" method="POST" action="{{ route('admin.products.import.preview') }}" enctype="multipart/form-data">
      @csrf
      <div class="sec-title">1. Product file</div><div class="sec-sub">.csv, first row = column names, up to ~500 rows.</div>
      <label class="dropzone mt-3 @error('file') bad @enderror"><input type="file" accept=".csv,text/csv" name="file" required><span class="ms">table_view</span><b>Choose products.csv</b><span>CSV only (Excel + photos ZIP: later)</span></label>
      @error('file')<span class="err-msg">{{ $message }}</span>@enderror

      <div class="sec-title mt-4">2. What to do</div>
      <div class="stack mt-2" style="gap:8px">
        <label class="opt"><input type="radio" name="mode" value="both" checked><div><b>Add new and update existing</b><span>New SKU → new product. Known SKU → fields in the file overwrite.</span></div></label>
        <label class="opt"><input type="radio" name="mode" value="new"><div><b>Add new only</b><span>Rows with a known SKU are skipped.</span></div></label>
        <label class="opt"><input type="radio" name="mode" value="upd"><div><b>Update existing only</b><span>Good for a price or spec change. Unknown SKUs are skipped.</span></div></label>
      </div>
      <div class="row mt-2"><label class="row" style="gap:8px;font-size:13px"><input type="checkbox" class="check" name="new_hidden" value="1">New products start <b>&nbsp;hidden&nbsp;</b> in the app (show them after checking)</label></div>
      <div class="row mt-3" style="justify-content:flex-end"><button class="btn btn-ink" type="submit"><span class="ms">arrow_forward</span>Next: check rows</button></div>
    </form>

    <div class="stack">
      <div class="card lilac">
        <div class="card-head"><span class="icon-circle dark"><span class="ms">description</span></span><div><div class="title">Template columns</div><div class="sub">Download the template to get them in order</div></div></div>
        <div class="tmpl-cols">
          <span class="badge brand">sku *</span><span class="badge brand">name *</span><span class="badge brand">category *</span>
          <span class="badge neutral">short_description</span><span class="badge neutral">sort_order</span><span class="badge neutral">show_in_app (yes/no)</span>
          <span class="badge neutral">spec:Group: Label</span><span class="badge neutral">… one column per spec</span>
        </div>
        <div class="callout mt-3"><span class="ms">lightbulb</span><div>Spec columns start with <b>spec:</b> then the label. An empty cell leaves the old value as it is.</div></div>
      </div>
      <div class="card">
        <div class="card-head"><div><div class="title">Rules</div></div></div>
        <ul class="plan-list">
          <li>Category must already exist, or tick "create missing categories" on the next step.</li>
          <li>SKU is unique: the same SKU twice in the file is an error.</li>
          <li>Products are never deleted by an import. Hide them in the list instead.</li>
          <li>Photos/brochures: add per product (ZIP upload comes later).</li>
        </ul>
      </div>
    </div>
  </div>
  @endif

  @if ($step === 3)
  {{-- Step 2 (Check) --}}
  @php
    $counts = ['new' => 0, 'upd' => 0, 'same' => 0, 'err' => 0];
    foreach ($rows as $r) {
        $counts[match ($r['result']) { 'new' => 'new', 'update' => 'upd', 'skip' => 'same', default => 'err' }]++;
    }
  @endphp
  <div class="stat-strip" style="margin-bottom:18px">
    <div class="card mint"><div class="stat-label">New products</div><div class="stat-value" data-count="{{ $counts['new'] }}">{{ $counts['new'] }}</div></div>
    <div class="card"><div class="stat-label">Updates</div><div class="stat-value" data-count="{{ $counts['upd'] }}">{{ $counts['upd'] }}</div></div>
    <div class="card"><div class="stat-label">Skipped (mode)</div><div class="stat-value" data-count="{{ $counts['same'] }}">{{ $counts['same'] }}</div></div>
    <div class="card lilac-r"><div class="stat-label">Errors</div><div class="stat-value" data-count="{{ $counts['err'] }}">{{ $counts['err'] }}</div></div>
  </div>

  <div class="card table-card">
    <div class="toolbar">
      <div class="chips" data-single id="fil"><button class="chip on" data-v="all" type="button">All</button><button class="chip" data-v="new" type="button">New</button><button class="chip" data-v="update" type="button">Update</button><button class="chip" data-v="error" type="button">Errors</button></div>
    </div>
    <div class="table-wrap"><table class="tbl imp"><thead><tr><th>Row</th><th>Result</th><th>SKU</th><th>Name</th><th>Category</th><th>Short description</th><th class="r">Specs</th></tr></thead><tbody>
      @foreach ($rows as $r)
        <tr data-result="{{ $r['result'] }}">
          <td>{{ $r['line'] }}</td>
          <td>
            @switch($r['result'])
              @case('new')<span class="badge success">New</span>@break
              @case('update')<span class="badge brand">Update</span>@break
              @case('skip')<span class="badge neutral">Skipped</span>@break
              @default<span class="badge warn" title="{{ implode('; ', $r['errors']) }}">Error</span>
            @endswitch
          </td>
          <td>{{ $r['sku'] ?: '—' }}</td>
          <td>{{ $r['name'] ?: '—' }}</td>
          <td>{{ $r['category'] ?: '—' }}</td>
          <td class="muted">{{ \Illuminate\Support\Str::limit($r['short_description'], 40) ?: '—' }}</td>
          <td class="r">{{ count($r['specs']) ?: '—' }}</td>
        </tr>
        @if ($r['errors'])
        <tr data-result="error" class="err-detail"><td></td><td colspan="6"><span class="faint" style="color:var(--warn)">{{ implode('; ', $r['errors']) }}</span></td></tr>
        @endif
      @endforeach
    </tbody></table></div>
  </div>

  <form method="POST" action="{{ route('admin.products.import.commit') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="mode" value="{{ $mode }}">
    @if ($newHidden)<input type="hidden" name="new_hidden" value="1">@endif
    <div class="row mt-3">
      <a class="btn btn-ghost" href="{{ route('admin.products.import') }}"><span class="ms">arrow_back</span>Start over</a>
      <span class="spacer"></span>
      <label class="row" style="gap:8px;font-size:13px"><input type="checkbox" class="check" name="make_categories" value="1">Create missing categories</label>
      <button class="btn btn-ink" type="submit" @disabled($counts['new'] + $counts['upd'] === 0)><span class="ms">upload</span>Import {{ $counts['new'] + $counts['upd'] }} rows</button>
    </div>
  </form>
  @endif
@endsection

@push('scripts')
<script>
  // Filter rows by result chip
  const chips = document.getElementById("fil");
  chips?.addEventListener("click", ev => {
    const c = ev.target.closest(".chip"); if (!c) return;
    chips.querySelectorAll(".chip").forEach(x => x.classList.toggle("on", x === c));
    const v = c.dataset.v;
    document.querySelectorAll("tbody tr[data-result]").forEach(tr => {
      tr.hidden = v !== "all" && tr.dataset.result !== v;
    });
  });
</script>
@endpush
