@props(['url'])
{{-- Brand name only, no link: a link to the temporary site address makes Gmail more likely to mark mail as spam. --}}
<tr>
<td class="header">
<span style="display: inline-block; font-weight: bold; color: #3d4852; font-size: 19px;">
{!! $slot !!}
</span>
</td>
</tr>
