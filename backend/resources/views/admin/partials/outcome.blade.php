@php $o = config("admin.outcomes.$outcome", [$outcome, 'neutral', 'circle']); @endphp
<span class="badge {{ $o[1] }}"><span class="ms " aria-hidden="true">{{ $o[2] }}</span>{{ $o[0] }}</span>
