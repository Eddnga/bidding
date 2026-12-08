@extends('layouts.app')
@section('title', $i->debtor.' · Field')
@section('heading'){{ $i->reg_no }}@endsection
@section('content')
<div class="narrow">
  <p><a href="{{ route('field.index') }}">← My jobs</a></p>
  <h2>{{ $i->debtor }}</h2>
  <p class="sm mut" style="margin:4px 0">{{ $i->location }}@if($i->debtor_phone) · <a href="tel:{{ preg_replace('/\s+/', '', $i->debtor_phone) }}">{{ $i->debtor_phone }}</a>@endif · {{ $i->reg_no }}</p>
  <p class="sm">{{ $i->description }} · KSh {{ number_format($i->amount) }} to recover</p>

  @if($step)
    <div class="card" style="margin:12px 0">
      <div class="sm mut">Current step</div>
      <div class="row between"><span class="b">{{ $step->label }}</span>@include('partials.due', ['due' => $due])</div>
      @if($canConfirm)
        <form method="post" action="{{ route('steps.complete', [$i, $step]) }}">
          @csrf
          <label for="note">Served on / details</label>
          <input id="note" name="note" placeholder="e.g. served on debtor in person; goods at shop premises" maxlength="200">
          <button class="acc" style="width:100%;margin-top:10px">Confirm: {{ $step->label }}</button>
        </form>
        <p class="sm mut">List every item below before confirming a proclamation. The proclamation is generated from this inventory.</p>
      @else
        <p class="sm mut">No field action is due on this job right now.</p>
      @endif
    </div>
  @else
    <p class="chip">Case {{ $i->status }}</p>
  @endif

  <section class="card">
    <h3>Inventory ({{ $i->items->count() }})</h3>
    @foreach($i->items as $it)
      <div class="row" style="padding:8px 0;border-top:1px solid var(--line)">
        @if($it->photo_path)<img class="thumb" src="{{ asset('storage/'.$it->photo_path) }}" alt="">@endif
        <div><div>{{ $it->description }}</div><div class="sm mut">{{ $it->condition }}@if($it->value !== null) · KSh {{ number_format($it->value) }}@endif</div></div>
      </div>
    @endforeach
    @if($i->isActive())
      <form method="post" action="{{ route('items.store', $i) }}" enctype="multipart/form-data" style="border-top:1px solid var(--line);margin-top:6px">
        @csrf
        <label for="d">Item description</label><input id="d" name="description" required placeholder="e.g. Toyota Probox KDA 552Q, white">
        <div class="f2">
          <div><label for="c">Condition</label><input id="c" name="condition" placeholder="Good"></div>
          <div><label for="v">Est. value (KSh)</label><input id="v" name="value" type="number" min="0" step="0.01" inputmode="numeric"></div>
        </div>
        <label for="p">Photo</label><input id="p" name="photo" type="file" accept="image/*" capture="environment">
        <button class="pri" style="width:100%;margin-top:10px">Add to inventory</button>
      </form>
    @endif
  </section>
</div>
@endsection
