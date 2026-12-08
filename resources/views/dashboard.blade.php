@extends('layouts.app')
@section('title', 'Dashboard · Icon Case System')
@section('heading', 'Dashboard')
@section('content')
<div class="hello">
  <h2>{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</h2>
  <p class="mut">{{ now()->format('l, j F Y') }} · {{ $summary }}</p>
</div>

<div class="kpis">
  <a class="card kpi" href="{{ route('dashboard') }}">
    <span class="ki">@include('partials.icon', ['name' => 'cases'])</span>
    <span class="kt"><span class="mut sm">Active instructions</span><b>{{ $activeCount }}</b><span class="sm mut">{{ $closedCount }} closed</span></span>
  </a>
  <a class="card kpi bad" href="{{ route('dashboard', ['tab' => 'overdue']) }}">
    <span class="ki">@include('partials.icon', ['name' => 'alert'])</span>
    <span class="kt"><span class="mut sm">Overdue steps</span><b>{{ $counts['overdue'] }}</b><span class="sm mut">{{ $counts['overdue'] ? 'Needs action today' : 'All on time' }}</span></span>
  </a>
  <a class="card kpi warn" href="{{ route('dashboard', ['tab' => 'week']) }}">
    <span class="ki">@include('partials.icon', ['name' => 'clock'])</span>
    <span class="kt"><span class="mut sm">Redemption ending ≤7 days</span><b>{{ $ending->count() }}</b><span class="sm mut">Then removal or advert</span></span>
  </a>
  <a class="card kpi cashk" href="{{ route('finance.index') }}">
    <span class="ki">@include('partials.icon', ['name' => 'cash'])</span>
    <span class="kt"><span class="mut sm">Awaiting remittance</span><b>KSh {{ number_format($toRemit) }}</b><span class="sm mut">{{ $soldCount }} sold {{ $soldCount === 1 ? 'case' : 'cases' }}</span></span>
  </a>
</div>

<div class="g2">
  <section class="card">
    <div class="row between">
      <h2>Work queue</h2>
      <div class="tabs" role="tablist">
        @foreach(['all' => 'All', 'overdue' => 'Overdue', 'week' => 'Next 7 days'] as $k => $label)
          <a role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('dashboard', $k === 'all' ? [] : ['tab' => $k]) }}">{{ $label }} <span>{{ $counts[$k] }}</span></a>
        @endforeach
      </div>
    </div>
    <ul class="work">
      @forelse($queue as $r)
        <li class="{{ (! $r->auto && $r->days < 0) ? 'od' : ($r->days <= 3 ? 'soon' : '') }}">
          <a class="wl" href="{{ route('instructions.show', $r->i) }}">
            @include('partials.due', ['due' => $r->due])
            <div>
              <div class="b">{{ $r->step->label }}</div>
              <div class="mut sm">{{ $r->i->reg_no }} · {{ $r->i->debtor }} · {{ $r->i->client }}</div>
            </div>
            <span class="av2" title="{{ $r->i->agent?->name ?? 'Unassigned' }}">{{ $r->i->agent ? collect(explode(' ', $r->i->agent->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') : '—' }}</span>
            <span class="go">{{ $r->auto ? 'View' : 'Act' }} ›</span>
          </a>
        </li>
      @empty
        <li class="empty">Nothing here. Good work.</li>
      @endforelse
    </ul>
  </section>

  <div class="col">
    <section class="card">
      <h3>Quick actions</h3>
      <div class="qa">
        <a href="{{ route('instructions.create') }}">@include('partials.icon', ['name' => 'plus'])New instruction</a>
        <a href="{{ route('field.index') }}">@include('partials.icon', ['name' => 'field'])Field jobs</a>
        <a href="{{ route('register.index') }}">@include('partials.icon', ['name' => 'register'])Register</a>
        <a href="{{ route('finance.index') }}">@include('partials.icon', ['name' => 'finance'])Finance</a>
      </div>
    </section>

    @if($ending->isNotEmpty())
      <section class="card">
        <h3>Redemption countdowns</h3>
        @foreach($ending as $r)
          @php($left = max(0, $r->days))
          <a class="cd" href="{{ route('instructions.show', $r->i) }}">
            <div class="row between"><span class="b">{{ $r->i->debtor }}</span><span class="sm left">{{ $left ? $left.' '.($left === 1 ? 'day' : 'days').' left' : 'Ends today' }}</span></div>
            <span class="bar"><i style="width:{{ $r->total ? round(($r->total - $left) / $r->total * 100) : 100 }}%;background:var(--org)"></i></span>
            <div class="sm mut">{{ $r->total }}-day notice · ends {{ $r->due->format('j M Y') }}</div>
          </a>
        @endforeach
      </section>
    @endif

    <section class="card pipe">
      <h3>Pipeline</h3>
      @foreach($stages as $name => $n)
        <div><span>{{ $name }}</span><span class="bar"><i style="width:{{ round($n / $max * 100) }}%"></i></span><span class="num">{{ $n }}</span></div>
      @endforeach
    </section>

    <section class="card">
      <h3>Recent activity</h3>
      <ul class="feed tl">
        @foreach($feed as $l)
          <li><a href="{{ route('instructions.show', $l->instruction_id) }}">{{ $l->message }}</a><span class="mut sm">{{ $l->created_at->format('j M Y') }} · {{ $l->instruction?->reg_no }}@if($l->user) · {{ $l->user->name }}@endif</span></li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
@endsection
