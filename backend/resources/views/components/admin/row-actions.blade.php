{{--
  Row / card action icons: View · Edit · (slot: extra buttons) · Delete.
  Callers pass a url only when the user may do it (@can) — no policy checks here.
  delete: posts DELETE to the url after a confirm modal (layout script, form.row-del).
  blocked: delete is shown greyed out with this reason as tooltip (e.g. "Used in visit reports").
--}}
@props(['view' => null, 'edit' => null, 'delete' => null, 'name' => 'this item', 'confirm' => null, 'blocked' => null, 'viewNewTab' => false])
<span {{ $attributes->merge(['class' => 'row-acts']) }}>
  @if ($view)
    <a class="btn" href="{{ $view }}" title="View" aria-label="View {{ $name }}" @if ($viewNewTab) target="_blank" rel="noopener" @endif><span class="ms">{{ $viewNewTab ? 'open_in_new' : 'visibility' }}</span></a>
  @endif
  @if ($edit)
    <a class="btn" href="{{ $edit }}" title="Edit" aria-label="Edit {{ $name }}"><span class="ms">edit</span></a>
  @endif
  {{ $slot }}
  @if ($delete)
    <form class="row-del" method="POST" action="{{ $delete }}" data-name="{{ $name }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif>
      @csrf @method('DELETE')
      <button class="btn del" type="submit" title="Delete" aria-label="Delete {{ $name }}"><span class="ms">delete</span></button>
    </form>
  @elseif ($blocked)
    <span class="btn del" aria-disabled="true" title="{{ $blocked }}" role="img" aria-label="Can't delete: {{ $blocked }}"><span class="ms">delete</span></span>
  @endif
</span>
