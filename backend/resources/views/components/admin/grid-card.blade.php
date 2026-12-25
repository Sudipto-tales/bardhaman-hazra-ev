{{--
  One card in a list's grid view (x-admin.table grid slot).
  Media layout: img (url) or icon on a tinted 4:3 block. Person layout: pass the `avatar` slot instead.
  Slots: avatar, badge (on the media), meta (badges/chips row), actions (bottom right, usually x-admin.row-actions), foot (bottom left).
--}}
@props(['href' => null, 'img' => null, 'icon' => 'image', 'fit' => 'cover', 'title', 'sub' => null])
<div {{ $attributes->merge(['class' => 'card flat ent-card hover']) }} @if ($href) data-href="{{ $href }}" @endif>
  {{ $slot }}
  @isset($avatar)
    <div class="ent-head">{{ $avatar }}<div style="min-width:0"><div class="t" title="{{ $title }}">{{ $title }}</div>@if ($sub)<div class="s">{{ $sub }}</div>@endif</div></div>
  @else
    <div class="ent-media">
      @if ($img)<img src="{{ $img }}" alt="" loading="lazy" style="object-fit:{{ $fit }};{{ $fit === 'contain' ? 'padding:10px' : '' }}">@else<span class="ms" aria-hidden="true">{{ $icon }}</span>@endif
      {{ $badge ?? '' }}
    </div>
    <div style="min-width:0"><div class="t" title="{{ $title }}">{{ $title }}</div>@if ($sub)<div class="s">{{ $sub }}</div>@endif</div>
  @endisset
  @isset($meta)<div class="ent-meta">{{ $meta }}</div>@endisset
  @if (isset($actions) || isset($foot))
    <div class="ent-foot"><span class="faint">{{ $foot ?? '' }}</span>{{ $actions ?? '' }}</div>
  @endif
</div>
