{{--
  Server version of admin.js table(): same markup (card table-card, toolbar, tbl, table-foot, pager).
  Search / filters / sort / page are query-string params; rows come from the slot.
  columns: [['label' => 'Name', 'sort' => 'name', 'align' => 'r'], …]  filters: [['name' => 'role', 'label' => 'Role', 'options' => [value => label]], …]
  gridable + `cards` slot (18g): List/Grid toggle; grid is the default, ?view=table shows rows (18h). Grid mode renders the slot as cards, shows a
  Sort select (column headers are gone) and pages by ListQuery::perPage() (24 in grid). The last choice per
  page is kept in localStorage (layout script, [data-view-key]).
--}}
@props(['paginator', 'columns' => [], 'search' => null, 'filters' => [], 'empty' => 'Nothing matches these filters.', 'gridable' => false])
@php
    $sort = (string) request('sort', '');
    $key = ltrim($sort, '-');
    $pageName = $paginator->getPageName();
    $grid = $gridable && request('view') !== 'table';   // grid is the default where offered (18h)
    $keep = fn (array $except) => collect(request()->query())->except($except)->filter(fn ($v) => $v !== null && $v !== '');
    $sortable = collect($columns)->filter(fn ($c) => ! empty($c['sort']));
    $viewUrl = fn (string $v) => request()->fullUrlWithQuery(['view' => $v, $pageName => null]);
@endphp
<div {{ $attributes->merge(['class' => 'card table-card']) }}>
  @if ($search || $filters || isset($toolbar) || $gridable)
  <form class="toolbar" method="GET">
    @foreach ($keep(['q', $pageName, ...array_column($filters, 'name'), ...($grid ? ['sort'] : [])]) as $name => $value)
      <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    @if ($search)
      <label class="search"><span class="ms " aria-hidden="true">search</span><input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" aria-label="Search"></label>
    @endif
    @foreach ($filters as $f)
      <select class="select pillish" name="{{ $f['name'] }}" aria-label="{{ $f['label'] }}" onchange="this.form.submit()"><option value="">{{ $f['label'] }}: All</option>@foreach ($f['options'] as $value => $label)<option value="{{ $value }}" @selected((string) request($f['name'], $f['default'] ?? '') === (string) $value)>{{ $label }}</option>@endforeach</select>
    @endforeach
    @if ($grid && $sortable->isNotEmpty())
      <select class="select pillish" name="sort" aria-label="Sort" onchange="this.form.submit()">
        <option value="">Sort: Default</option>
        @foreach ($sortable as $c)
          <option value="{{ $c['sort'] }}" @selected($sort === $c['sort'])>{{ $c['label'] }} ↑</option>
          <option value="-{{ $c['sort'] }}" @selected($sort === '-'.$c['sort'])>{{ $c['label'] }} ↓</option>
        @endforeach
      </select>
    @endif
    <span class="spacer"></span>
    {{ $toolbar ?? '' }}
    @if ($gridable)
      <div class="seg" role="group" aria-label="View" data-view-key="{{ request()->path() }}" data-view="{{ $grid ? 'grid' : 'table' }}">
        <a href="{{ $viewUrl('table') }}" class="{{ $grid ? '' : 'on' }}" data-set-view="table" title="List view" aria-label="List view" @if (! $grid) aria-current="true" @endif><span class="ms">table_rows</span></a>
        <a href="{{ $viewUrl('grid') }}" class="{{ $grid ? 'on' : '' }}" data-set-view="grid" title="Grid view" aria-label="Grid view" @if ($grid) aria-current="true" @endif><span class="ms">grid_view</span></a>
      </div>
    @endif
  </form>
  @endif
  @if ($grid)
    <div class="card-grid">
      @if ($paginator->isEmpty())
        <div class="empty"><span class="ms " aria-hidden="true">search_off</span>{{ $empty }}</div>
      @else
        {{ $cards ?? '' }}
      @endif
    </div>
  @else
  <div class="table-wrap"><table class="tbl"><thead><tr>
    @foreach ($columns as $c)
      @php $s = $c['sort'] ?? null; @endphp
      <th class="{{ $c['align'] ?? '' }} {{ $s ? 'sortable' : '' }}">@if ($s)<a href="{{ request()->fullUrlWithQuery(['sort' => $key === $s && ! str_starts_with($sort, '-') ? "-$s" : $s, $pageName => null]) }}" style="color:inherit">{{ $c['label'] }} <span class="ms">{{ $key === $s ? (str_starts_with($sort, '-') ? 'arrow_downward' : 'arrow_upward') : 'unfold_more' }}</span></a>@else{{ $c['label'] }}@endif</th>
    @endforeach
  </tr></thead><tbody>
    @if ($paginator->isEmpty())
      <tr><td colspan="{{ count($columns) }}"><div class="empty"><span class="ms " aria-hidden="true">search_off</span>{{ $empty }}</div></td></tr>
    @else
      {{ $slot }}
    @endif
  </tbody>@if (isset($footer) && $paginator->total())<tfoot>{{ $footer }}</tfoot>@endif</table></div>
  @endif
  <form class="table-foot" method="GET">
    @foreach ($keep([$pageName]) as $name => $value)
      <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <span class="info">{{ $paginator->total() ? 'Showing '.$paginator->firstItem().'–'.$paginator->lastItem().' of '.$paginator->total() : '0 results' }}</span>
    <div class="pager">@if ($paginator->lastPage() > 1)@foreach (range(1, $paginator->lastPage()) as $p)<button type="submit" name="{{ $pageName }}" value="{{ $p }}" class="{{ $p === $paginator->currentPage() ? 'on' : '' }}">{{ $p }}</button>@endforeach @endif</div>
  </form>
</div>
