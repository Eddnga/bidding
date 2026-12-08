@php
  $done = $done ?? null;
  $n = $due ? (int) round(\Carbon\CarbonImmutable::today()->diffInDays($due, false)) : 0;
@endphp
@if($done)
  <span class="chip">Done {{ $done->format('j M Y') }}</span>
@elseif($n < 0)
  <span class="chip od">Overdue {{ -$n }}d</span>
@elseif($n === 0)
  <span class="chip soon">Due today</span>
@elseif($n <= 3)
  <span class="chip soon">In {{ $n }}d</span>
@else
  <span class="chip">{{ $due->format('j M Y') }}</span>
@endif
