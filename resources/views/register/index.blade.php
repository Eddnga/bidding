@extends('layouts.app')
@section('title', 'Register · Icon Case System')
@section('heading')Register@endsection
@section('content')
<p class="mut sm">Every instruction and warrant is entered here automatically when it is recorded.</p>
<div class="card scroll">
  <table class="stack">
    <thead><tr><th>Reg. no.</th><th>Received</th><th>Authority</th><th>Instructing party</th><th>Debtor</th><th>Property</th><th class="num">Amount</th><th>Status</th></tr></thead>
    <tbody>
      @foreach($list as $i)
        <tr>
          <td><a href="{{ route('instructions.show', $i) }}">{{ $i->reg_no }}</a></td>
          <td style="white-space:nowrap">{{ $i->received_on->format('j M Y') }}</td>
          <td>{{ $i->source }}<br><span class="mut sm">{{ $i->client_ref }}</span></td>
          <td>{{ $i->client }}</td>
          <td>{{ $i->debtor }}</td>
          <td>{{ $i->description }}</td>
          <td class="num">KSh {{ number_format($i->amount) }}</td>
          <td>{{ $wf->stage($i) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="pager">{{ $list->links('pagination::default') }}</div>
@endsection
