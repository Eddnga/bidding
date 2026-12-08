@extends('layouts.app')
@section('title', 'My jobs · Icon Case System')
@section('heading'){{ auth()->user()->isAgent() ? 'My jobs' : 'Field jobs' }}@endsection
@section('content')
<div class="narrow">
  <p class="mut sm">Jobs that need you on site come first.</p>
  <div class="cl">
    @forelse($jobs as $j)
      <a class="card" href="{{ route('field.show', $j->i) }}" style="text-decoration:none;color:inherit;display:block">
        <div class="row between"><span class="b">{{ $j->i->debtor }}</span>@include('partials.due', ['due' => $j->due])</div>
        <div class="sm">{{ $j->step->label }}@if($j->field) <span class="chip soon">Field action</span>@endif</div>
        <div class="sm mut">{{ $j->i->location }} · {{ $j->i->reg_no }}@unless(auth()->user()->isAgent()) · {{ $j->i->agent?->name ?? 'Unassigned' }}@endunless</div>
      </a>
    @empty
      <p class="mut">No open jobs assigned to you.</p>
    @endforelse
  </div>
</div>
@endsection
