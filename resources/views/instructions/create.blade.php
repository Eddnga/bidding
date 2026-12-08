@extends('layouts.app')
@section('title', 'New instruction · Icon Case System')
@section('heading')New instruction@endsection
@section('content')
<form method="post" action="{{ route('instructions.store') }}" class="card" style="max-width:820px">
  @csrf
  <h2>New instruction</h2>
  <p class="mut sm">Saving enters it in the register, generates the register entry and starts the statutory timeline.</p>

  <div class="f2">
    <div><label for="source">Authority</label>
      <select id="source" name="source">
        @foreach(['Letter of instruction', 'Court warrant'] as $s)<option @selected(old('source') === $s)>{{ $s }}</option>@endforeach
      </select></div>
    <div><label for="received_on">Received on</label><input id="received_on" type="date" name="received_on" value="{{ old('received_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
  </div>
  <div class="f2">
    <div><label for="client">Instructing party (bank, SACCO, court)</label><input id="client" name="client" value="{{ old('client') }}" required></div>
    <div><label for="client_ref">Their reference / case no.</label><input id="client_ref" name="client_ref" value="{{ old('client_ref') }}" required></div>
  </div>
  <div class="f2">
    <div><label for="debtor">Debtor / owner</label><input id="debtor" name="debtor" value="{{ old('debtor') }}" required></div>
    <div><label for="debtor_phone">Debtor phone</label><input id="debtor_phone" name="debtor_phone" value="{{ old('debtor_phone') }}"></div>
  </div>
  <label for="property_type">Property type</label>
  <select id="property_type" name="property_type">
    <option value="movable" @selected(old('property_type') === 'movable')>Movable — vehicles, goods, equipment (7-day notice)</option>
    <option value="immovable" @selected(old('property_type') === 'immovable')>Immovable — land, buildings (45-day notice)</option>
  </select>
  <label for="description">Property description</label>
  <textarea id="description" name="description" rows="2" required>{{ old('description') }}</textarea>
  <div class="f3">
    <div><label for="location">Location</label><input id="location" name="location" value="{{ old('location') }}" required></div>
    <div><label for="amount">Amount to recover (KSh)</label><input id="amount" type="number" step="0.01" min="0" name="amount" value="{{ old('amount') }}" required></div>
    <div><label for="reserve">Reserve price (KSh, if known)</label><input id="reserve" type="number" step="0.01" min="0" name="reserve" value="{{ old('reserve') }}"></div>
  </div>
  <label for="agent_id">Assign to field agent</label>
  <select id="agent_id" name="agent_id">
    <option value="">Not yet assigned</option>
    @foreach($agents as $a)<option value="{{ $a->id }}" @selected((string) old('agent_id') === (string) $a->id)>{{ $a->name }}</option>@endforeach
  </select>
  <div class="row" style="margin-top:16px;justify-content:flex-end">
    <a class="btn" href="{{ route('instructions.index') }}">Cancel</a>
    <button class="pri">Record instruction</button>
  </div>
</form>
@endsection
