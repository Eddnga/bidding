@extends('layouts.app')
@section('title', 'Instructions · Icon Case System')
@section('heading')Instructions@endsection
@section('content')

<form method="get" class="row">
  <input name="q" value="{{ $q }}" placeholder="Search debtor, client, reference or register no." style="max-width:380px" aria-label="Search">
  <select name="f" style="max-width:180px" aria-label="Filter">
    @foreach(['active' => 'Active', 'movable' => 'Active · movable', 'immovable' => 'Active · immovable', 'closed' => 'Closed', 'all' => 'All'] as $k => $label)
      <option value="{{ $k }}" @selected($f === $k)>{{ $label }}</option>
    @endforeach
  </select>
  <button>Search</button>
</form>

<div class="cl">
  @forelse($list as $i)
    @php($cur = $wf->current($i))
    @php($done = $i->steps->whereNotNull('done_on')->count())
    <a class="card ci" href="{{ route('instructions.show', $i) }}">
      <div>
        <div class="b">{{ $i->debtor }}</div>
        <div class="mut sm">{{ $i->reg_no }} · {{ $i->client }} · {{ $i->property_type }}</div>
      </div>
      <div>
        <div class="sm">{{ $cur ? $cur->label : ucfirst($i->status) }}</div>
        <span class="bar" style="margin-top:6px"><i style="width:{{ $i->steps->count() ? round($done / $i->steps->count() * 100) : 0 }}%"></i></span>
      </div>
      <div style="text-align:right">
        @if($cur)
          @include('partials.due', ['due' => $wf->dueOn($i, $cur)])
        @else
          <span class="chip">{{ ucfirst($i->status) }}</span>
        @endif
        <div class="num sm mut" style="margin-top:4px">KSh {{ number_format($i->amount) }}</div>
      </div>
    </a>
  @empty
    <p class="mut">No instructions match.</p>
  @endforelse
</div>
<div class="pager">{{ $list->links('pagination::default') }}</div>
@endsection
