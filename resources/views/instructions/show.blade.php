@extends('layouts.app')
@section('title', $i->reg_no.' · Icon Case System')
@section('heading'){{ $i->reg_no }}@endsection
@section('content')
@php($methods = config('icon.payment_methods'))
<p><a href="{{ route('instructions.index') }}">← All instructions</a></p>

<div class="row between" style="align-items:flex-start">
  <div>
    <h2>{{ $i->debtor }}</h2>
    <div class="mut">{{ $i->reg_no }} · {{ $i->source }} from {{ $i->client }} ({{ $i->client_ref }})</div>
    <div class="row sm" style="margin-top:6px">
      <span class="chip">{{ $i->property_type }}</span>
      <span class="chip">KSh {{ number_format($i->amount) }} to recover</span>
      <span class="chip">{{ $i->agent?->name ?? 'No agent assigned' }}</span>
      @if($i->debtor_phone)<span class="chip">{{ $i->debtor_phone }}</span>@endif
      @unless($i->isActive())<span class="chip soon">{{ ucfirst($i->status) }}</span>@endunless
    </div>
    <p class="sm" style="margin:8px 0 0">{{ $i->description }} · {{ $i->location }}</p>
  </div>
</div>

<div class="g2" style="margin-top:16px">
  <section class="card">
    <h3>Statutory steps</h3>
    <ol class="steps">
      @foreach($steps as $st)
        <li class="{{ $st->s->done_on ? 'done' : ($st->current ? 'cur' : 'later') }}">
          <div class="lab">{{ $st->s->label }}</div>
          <div class="row sm" style="margin:4px 0">
            @include('partials.due', ['due' => $st->due, 'done' => $st->s->done_on])
            @if(!empty($st->def['docs']))<span class="mut">Generates: {{ collect($st->def['docs'])->map(fn ($d) => config('icon.documents.'.$d))->join(', ') }}</span>@endif
          </div>
          @if($st->s->note)<div class="sm mut">{{ $st->s->note }}@if($st->s->doneBy) · {{ $st->s->doneBy->name }}@endif</div>@endif

          @if($st->current)
            @if(!empty($st->def['auto']))
              <div class="sm mut">Countdown running. The system closes this on {{ $st->due->format('j M Y') }} and unlocks the next step.</div>
            @elseif($st->earliest && $st->earliest->isFuture())
              <div class="sm" style="color:var(--org)">Earliest lawful date: {{ $st->earliest->format('j M Y') }}</div>
            @else
              <form method="post" action="{{ route('steps.complete', [$i, $st->s]) }}">
                @csrf
                @if(!empty($st->def['sale']))
                  <div class="f2">
                    <div><label for="buyer">Buyer (highest bidder)</label><input id="buyer" name="buyer" required></div>
                    <div><label for="sale_price">Hammer price (KSh)</label><input id="sale_price" name="sale_price" type="number" min="1" step="0.01" required></div>
                  </div>
                  <button class="pri" style="margin-top:8px">Record sale</button>
                @else
                  <div class="row"><input name="note" placeholder="Note (optional), e.g. served on debtor in person" style="flex:1 1 220px"><button class="pri">Mark done</button></div>
                @endif
              </form>
            @endif
          @endif
        </li>
      @endforeach
    </ol>
  </section>

  <div class="col">
    <section class="card">
      <h3>Documents ({{ $i->documents->count() }})</h3>
      @if($i->documents->isNotEmpty())
        <table><tbody>
          @foreach($i->documents as $d)
            <tr><td><a href="{{ route('documents.show', $d) }}" target="_blank" rel="noopener">{{ $d->title() }}</a></td><td class="num mut sm">{{ $d->created_at->format('j M Y') }}</td></tr>
          @endforeach
        </tbody></table>
      @else
        <p class="mut sm">Documents appear here as steps are completed.</p>
      @endif
      <form method="get" action="{{ route('documents.preview', $i) }}" target="_blank" class="row" style="margin-top:10px">
        <select name="kind" style="max-width:260px" aria-label="Document to preview">
          @foreach(config('icon.documents') as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
        </select>
        <button>Preview</button>
      </form>
    </section>

    <section class="card">
      <h3>Inventory ({{ $i->items->count() }})</h3>
      @if($i->items->isNotEmpty())
        <table class="stack"><thead><tr><th>Item</th><th>Condition</th><th class="num">Value</th></tr></thead><tbody>
          @foreach($i->items as $it)
            <tr>
              <td>@if($it->photo_path)<a href="{{ asset('storage/'.$it->photo_path) }}" target="_blank"><img class="thumb" src="{{ asset('storage/'.$it->photo_path) }}" alt=""></a>@endif{{ $it->description }}</td>
              <td>{{ $it->condition }}</td>
              <td class="num">{{ $it->value !== null ? 'KSh '.number_format($it->value) : '' }}</td>
            </tr>
          @endforeach
        </tbody></table>
      @endif
      <details>
        <summary>+ Add item</summary>
        <form method="post" action="{{ route('items.store', $i) }}" enctype="multipart/form-data">
          @csrf
          <label for="it_d">Description</label><input id="it_d" name="description" required>
          <div class="f2">
            <div><label for="it_c">Condition</label><input id="it_c" name="condition"></div>
            <div><label for="it_v">Est. value (KSh)</label><input id="it_v" name="value" type="number" min="0" step="0.01"></div>
          </div>
          <label for="it_p">Photo</label><input id="it_p" name="photo" type="file" accept="image/*">
          <button class="pri" style="margin-top:10px">Add item</button>
        </form>
      </details>
    </section>

    <section class="card">
      <h3>Finance</h3>
      <table>
        <tr><td>Reserve price</td><td class="num">{{ $i->reserve !== null ? 'KSh '.number_format($i->reserve) : '—' }}</td></tr>
        <tr><td>Sale price{{ $i->buyer ? ' ('.$i->buyer.')' : '' }}</td><td class="num">KSh {{ number_format((float) $i->sale_price) }}</td></tr>
        <tr><td>Auctioneer's charges</td><td class="num">KSh {{ number_format($i->charges) }}</td></tr>
        @foreach($i->expenses as $e)
          <tr><td class="sm">{{ $e->label }}</td><td class="num">KSh {{ number_format($e->amount) }}</td></tr>
        @endforeach
        <tr><td><b>Net to client</b></td><td class="num"><b>KSh {{ number_format($i->netToClient()) }}</b></td></tr>
      </table>
      @if($i->receipts->isNotEmpty())
        <p class="sm mut">Receipts: @foreach($i->receipts as $r){{ $r->number }} KSh {{ number_format($r->amount) }} ({{ $r->method }})@if(!$loop->last) · @endif @endforeach</p>
      @endif

      <details>
        <summary>Set reserve price or charges</summary>
        <form method="post" action="{{ route('instructions.reserve', $i) }}" class="row" style="margin-top:6px">@csrf
          <input name="reserve" type="number" min="0" step="0.01" value="{{ $i->reserve }}" placeholder="Reserve price" style="flex:1 1 160px" aria-label="Reserve price"><button>Save reserve</button></form>
        <form method="post" action="{{ route('finance.charges', $i) }}" class="row" style="margin-top:8px">@csrf
          <input name="charges" type="number" min="0" step="0.01" value="{{ $i->charges }}" style="flex:1 1 160px" aria-label="Auctioneer's charges"><button>Save charges</button></form>
        <p class="sm mut">Charges per the Auctioneers Rules scale of fees.</p>
      </details>
      <details>
        <summary>+ Add expense</summary>
        <form method="post" action="{{ route('finance.expense', $i) }}">@csrf
          <div class="f3">
            <div><label for="ex_l">Description</label><input id="ex_l" name="label" required placeholder="e.g. Towing to yard"></div>
            <div><label for="ex_a">Amount (KSh)</label><input id="ex_a" name="amount" type="number" min="0" step="0.01" required></div>
            <div><label for="ex_d">Date</label><input id="ex_d" name="spent_on" type="date" value="{{ now()->toDateString() }}"></div>
          </div>
          <button class="pri" style="margin-top:10px">Add expense</button>
        </form>
      </details>
      <details>
        <summary>+ Issue receipt</summary>
        <form method="post" action="{{ route('finance.receipt', $i) }}">@csrf
          <div class="f2">
            <div><label for="rc_f">Received from</label><input id="rc_f" name="received_from" value="{{ $i->buyer }}" required></div>
            <div><label for="rc_a">Amount (KSh)</label><input id="rc_a" name="amount" type="number" min="1" step="0.01" required></div>
            <div><label for="rc_m">Method</label><select id="rc_m" name="method">@foreach($methods as $m)<option>{{ $m }}</option>@endforeach</select></div>
            <div><label for="rc_r">Reference (M-Pesa code, bank ref)</label><input id="rc_r" name="reference"></div>
          </div>
          <button class="pri" style="margin-top:10px">Issue receipt</button>
        </form>
      </details>
      @if($canRedeem)
        <details>
          <summary>Debtor paid / redeemed</summary>
          <p class="sm mut">Closes the case, issues a receipt and a fee note, and stops all countdowns.</p>
          <form method="post" action="{{ route('finance.redeem', $i) }}">@csrf
            <div class="f2">
              <div><label for="rd_a">Amount paid incl. charges (KSh)</label><input id="rd_a" name="amount" type="number" min="1" step="0.01" required></div>
              <div><label for="rd_c">Auctioneer's charges in that (KSh)</label><input id="rd_c" name="charges" type="number" min="0" step="0.01" value="{{ $i->charges }}" required></div>
              <div><label for="rd_m">Method</label><select id="rd_m" name="method">@foreach($methods as $m)<option>{{ $m }}</option>@endforeach</select></div>
              <div><label for="rd_r">Reference</label><input id="rd_r" name="reference"></div>
            </div>
            <button class="acc" style="margin-top:10px">Close case as redeemed</button>
          </form>
        </details>
      @endif
    </section>

    <section class="card">
      <h3>Activity log</h3>
      <ul class="feed">
        @foreach($i->logs as $l)
          <li><span class="mut sm">{{ $l->created_at->format('j M Y, H:i') }}@if($l->user) · {{ $l->user->name }}@endif</span><br>{{ $l->message }}</li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
@endsection
