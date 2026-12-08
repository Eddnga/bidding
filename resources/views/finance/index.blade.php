@extends('layouts.app')
@section('title', 'Finance · Icon Case System')
@section('heading')Finance@endsection
@section('content')
<p class="mut sm">Sale proceeds, charges and what is owed to each client. Proceeds go to the client with an itemised account within 15 days of sale.</p>
<div class="card scroll">
  <table class="stack">
    <thead><tr><th>Case</th><th>Client</th><th class="num">Sale price</th><th class="num">Charges</th><th class="num">Expenses</th><th class="num">Net to client</th><th>Remit by</th></tr></thead>
    <tbody>
      @forelse($sold as $i)
        @php($saleOn = $i->step('sale')?->done_on)
        <tr>
          <td><a href="{{ route('instructions.show', $i) }}">{{ $i->reg_no }}</a><br><span class="sm mut">{{ $i->debtor }}</span></td>
          <td>{{ $i->client }}</td>
          <td class="num">KSh {{ number_format($i->sale_price) }}</td>
          <td class="num">KSh {{ number_format($i->charges) }}</td>
          <td class="num">KSh {{ number_format($i->expensesTotal()) }}</td>
          <td class="num"><b>KSh {{ number_format($i->netToClient()) }}</b></td>
          <td>@if($saleOn)@include('partials.due', ['due' => $saleOn->addDays(15), 'done' => $i->step('remit')?->done_on])@endif</td>
        </tr>
      @empty
        <tr><td colspan="7" class="mut">No sales recorded yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<h3 style="margin:22px 0 10px">Receipts</h3>
<div class="card scroll">
  <table class="stack">
    <thead><tr><th>Receipt</th><th>Date</th><th>From</th><th>Method</th><th>Reference</th><th>Case</th><th class="num">Amount</th></tr></thead>
    <tbody>
      @forelse($receipts as $r)
        <tr>
          <td>{{ $r->number }}</td>
          <td style="white-space:nowrap">{{ $r->received_on->format('j M Y') }}</td>
          <td>{{ $r->received_from }}</td>
          <td>{{ $r->method }}</td>
          <td>{{ $r->reference }}</td>
          <td><a href="{{ route('instructions.show', $r->instruction_id) }}">{{ $r->instruction->reg_no }}</a></td>
          <td class="num">KSh {{ number_format($r->amount) }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="mut">No receipts yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="pager">{{ $receipts->links('pagination::default') }}</div>
@endsection
