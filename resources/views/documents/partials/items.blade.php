@if($i->items->isNotEmpty())
<table>
  <tr><th>#</th><th>Item</th><th>Condition</th><th class="num">Est. value</th></tr>
  @foreach($i->items as $n => $it)
    <tr><td>{{ $n + 1 }}</td><td>{{ $it->description }}</td><td>{{ $it->condition }}</td><td class="num">{{ $it->value !== null ? 'KSh '.number_format((float) $it->value, 2) : '' }}</td></tr>
  @endforeach
</table>
@else
<p><i>No inventory captured yet.</i></p>
@endif
