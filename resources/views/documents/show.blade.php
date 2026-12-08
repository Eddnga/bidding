<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title }} · {{ $i->reg_no }}</title>
<style>
  body{margin:0;background:#e9edf1;font:15px/1.6 Georgia,"Times New Roman",serif;color:#111}
  .bar{display:flex;gap:10px;justify-content:center;padding:12px;font-family:system-ui,sans-serif}
  .bar button{font:inherit;padding:10px 18px;border-radius:8px;border:1px solid #10223a;background:#10223a;color:#fff;cursor:pointer;min-height:44px}
  .bar .draft{align-self:center;font-size:13px;color:#7a5a00}
  .page{background:#fff;max-width:210mm;min-height:270mm;margin:0 auto 30px;padding:18mm 18mm 22mm;box-shadow:0 2px 12px #0002}
  .lh{text-align:center;border-bottom:2px solid #111;padding-bottom:8px;font:13px/1.4 system-ui,sans-serif}
  .lh b{display:block;font:700 22px/1.2 system-ui,sans-serif;letter-spacing:.04em}
  h1{font:700 18px/1.25 system-ui,sans-serif;text-align:center;margin:18px 0 16px}
  table{width:100%;border-collapse:collapse;margin:10px 0}th,td{border:1px solid #888;padding:6px 8px;text-align:left;vertical-align:top}
  .num{text-align:right;white-space:nowrap}
  .meta{font:12px system-ui,sans-serif;color:#555;margin-top:30px;border-top:1px solid #ccc;padding-top:6px}
  .sign{margin-top:40px}
  @media print{body{background:#fff}.bar{display:none}.page{box-shadow:none;margin:0;max-width:none;min-height:0;padding:0}}
</style>
</head>
<body>
@php
  $ksh = fn ($n) => 'KSh '.number_format((float) $n, 2);
  $ref = '<p><b>Our ref:</b> '.e($i->reg_no).' &nbsp; <b>Your ref:</b> '.e($i->client_ref).'</p>';
@endphp
<div class="bar">
  <button onclick="window.print()">Print / save as PDF</button>
  @unless($doc)<span class="draft">Preview with today's figures. Not yet a filed document.</span>@endunless
</div>

<div class="page">
  <div class="lh"><b>{{ strtoupper($firm['name']) }}</b>{{ $firm['tagline'] }}<br>{{ $firm['email'] }} · {{ $firm['phone'] }}</div>

  @switch($kind)
    @case('register')
      <h1>REGISTER OF INSTRUCTIONS — ENTRY</h1>
      <table>
        <tr><th>Register no.</th><td>{{ $i->reg_no }}</td></tr>
        <tr><th>Date received</th><td>{{ $i->received_on->format('j F Y') }}</td></tr>
        <tr><th>Authority</th><td>{{ $i->source }} — {{ $i->client_ref }}</td></tr>
        <tr><th>Instructing party</th><td>{{ $i->client }}</td></tr>
        <tr><th>Debtor / owner</th><td>{{ $i->debtor }}</td></tr>
        <tr><th>Property</th><td>{{ $i->description }} ({{ $i->property_type }})</td></tr>
        <tr><th>Location</th><td>{{ $i->location }}</td></tr>
        <tr><th>Amount to recover</th><td>{{ $ksh($i->amount) }}</td></tr>
        <tr><th>Assigned to</th><td>{{ $i->agent?->name ?? '—' }}</td></tr>
      </table>
      @break

    @case('proclamation')
      <h1>PROCLAMATION OF ATTACHMENT (SALE FORM 2)</h1>
      {!! $ref !!}
      <p>TAKE NOTICE that by virtue of the {{ strtolower($i->source) }} from <b>{{ $i->client }}</b>, I have this day proclaimed the goods listed below, the property of <b>{{ $i->debtor }}</b> of {{ $i->location }}, for the recovery of <b>{{ $ksh($i->amount) }}</b> together with the auctioneer's charges.</p>
      @include('documents.partials.items')
      <p>None of the goods listed may be removed, interfered with or disposed of while this proclamation is in force.</p>
      @break

    @case('notice7')
      <h1>NOTIFICATION OF SALE (SALE FORM 3)</h1>
      {!! $ref !!}
      <p>To: <b>{{ $i->debtor }}</b>, {{ $i->location }}</p>
      <p>TAKE NOTICE that unless you pay <b>{{ $ksh($i->amount) }}</b> plus the auctioneer's charges within SEVEN (7) days from the date of service, that is on or before <b>{{ $expiry->format('j F Y') }}</b>, the goods proclaimed will be removed and sold by public auction without further reference to you.</p>
      @break

    @case('notification')
      <h1>NOTIFICATION OF SALE OF IMMOVABLE PROPERTY</h1>
      {!! $ref !!}
      <table>
        <tr><th>Property</th><td>{{ $i->description }}</td></tr>
        <tr><th>Location</th><td>{{ $i->location }}</td></tr>
        <tr><th>Registered owner</th><td>{{ $i->debtor }}</td></tr>
        <tr><th>Reserve / forced sale value</th><td>{{ $i->reserve !== null ? $ksh($i->reserve) : 'To be confirmed by valuation' }}</td></tr>
        <tr><th>Amount to be recovered</th><td>{{ $ksh($i->amount) }}</td></tr>
        <tr><th>Instructing party</th><td>{{ $i->client }}</td></tr>
      </table>
      @break

    @case('notice45')
      <h1>REDEMPTION NOTICE — 45 DAYS</h1>
      {!! $ref !!}
      <p>To: <b>{{ $i->debtor }}</b></p>
      <p>TAKE NOTICE that on the instructions of <b>{{ $i->client }}</b> we shall sell the property described as {{ $i->description }} by public auction unless you redeem it by paying <b>{{ $ksh($i->amount) }}</b> plus charges within FORTY-FIVE (45) days of service, that is on or before <b>{{ $expiry->format('j F Y') }}</b>.</p>
      @break

    @case('advert')
      <h1>PUBLIC AUCTION</h1>
      <p>Instructed by <b>{{ $i->client }}</b>, {{ $firm['name'] }} will sell by public auction on <b>{{ $saleDate->format('l, j F Y') }}</b> at 11.00 am{{ $i->property_type === 'movable' ? ' at our yard' : ' on site at '.$i->location }}:</p>
      <p><b>{{ $i->description }}</b>@if($i->reserve !== null)<br>Reserve price: {{ $ksh($i->reserve) }}@endif</p>
      @if($i->property_type === 'movable')@include('documents.partials.items')@endif
      <p>Bidders register free on iconauctions.africa and receive a bidder number. Conditions of sale are available at our offices.</p>
      @break

    @case('salereport')
      <h1>REPORT OF SALE</h1>
      {!! $ref !!}
      <p>To: {{ $i->client }}</p>
      <p>The property described as <b>{{ $i->description }}</b> was offered for sale by public auction on <b>{{ $saleDone?->format('j F Y') ?? '—' }}</b> and was sold to <b>{{ $i->buyer ?? '—' }}</b>, the highest bidder, at <b>{{ $ksh($i->sale_price) }}</b>{{ $i->reserve !== null ? ' against a reserve of '.$ksh($i->reserve) : '' }}.</p>
      @break

    @case('cert')
      <h1>CERTIFICATE OF SALE</h1>
      <p>This is to certify that <b>{{ $i->buyer ?? '—' }}</b> was declared the purchaser of <b>{{ $i->description }}</b> at a public auction held on <b>{{ $saleDone?->format('j F Y') ?? '—' }}</b> for the sum of <b>{{ $ksh($i->sale_price) }}</b>, on the instructions of {{ $i->client }} (ref. {{ $i->client_ref }}).</p>
      @break

    @case('account')
      <h1>ITEMISED ACCOUNT OF SALE PROCEEDS</h1>
      {!! $ref !!}
      <p>To: {{ $i->client }}</p>
      <table>
        <tr><td>Gross sale proceeds</td><td class="num">{{ $ksh($i->sale_price) }}</td></tr>
        <tr><td>Less auctioneer's charges</td><td class="num">({{ $ksh($i->charges) }})</td></tr>
        @foreach($i->expenses as $e)
          <tr><td>Less {{ $e->label }}</td><td class="num">({{ $ksh($e->amount) }})</td></tr>
        @endforeach
        <tr><th>Net payable to {{ $i->client }}</th><th class="num">{{ $ksh($i->netToClient()) }}</th></tr>
      </table>
      @if($remitBy)<p>Remittance due by <b>{{ $remitBy->format('j F Y') }}</b>.</p>@endif
      @break

    @case('receipt')
      <h1>OFFICIAL RECEIPT{{ $receipt ? ' No. '.$receipt->number : '' }}</h1>
      @if($receipt)
        <p>Received from <b>{{ $receipt->received_from }}</b> the sum of <b>{{ $ksh($receipt->amount) }}</b> by {{ $receipt->method }}{{ $receipt->reference ? ' (ref. '.$receipt->reference.')' : '' }} on {{ $receipt->received_on->format('j F Y') }}, in respect of {{ $i->reg_no }} — {{ $i->description }}.</p>
      @else
        <p>No receipt has been issued on this case yet.</p>
      @endif
      @break

    @case('feenote')
      <h1>FEE NOTE</h1>
      {!! $ref !!}
      <p>To: {{ $i->client }}</p>
      <p>Auctioneer's charges in respect of {{ $i->debtor }}, {{ $i->description }}, under the Auctioneers Rules scale of fees:</p>
      <table><tr><td>Charges</td><td class="num">{{ $ksh($i->charges) }}</td></tr></table>
      @break
  @endswitch

  <div class="sign">_____________________________<br>{{ $i->agent?->name ?? 'Authorised auctioneer' }}, for {{ $firm['name'] }}<br>Date: {{ $date->format('j F Y') }}</div>
  <div class="meta">{{ $doc ? $doc->number() : 'PREVIEW' }} · {{ $title }} · {{ $i->reg_no }}</div>
</div>
</body>
</html>
