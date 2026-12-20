@if ($n)<span class="stars" aria-label="{{ $n }} of 5 stars">{{ str_repeat('★', $n) }}<span class="off">{{ str_repeat('★', 5 - $n) }}</span></span>@else<span class="faint">—</span>@endif
