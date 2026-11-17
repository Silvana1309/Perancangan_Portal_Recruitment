@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; font-weight: bold;">
{!! $slot !!}
</a>
</td>
</tr>
