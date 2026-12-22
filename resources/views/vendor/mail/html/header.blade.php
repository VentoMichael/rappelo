@props(['url', 'tone' => 'brand', 'brand' => config('app.name')])
@php($color = ['success' => '#166534', 'warning' => '#92400e', 'danger' => '#b91c1c'][$tone] ?? '#1b3a5c')
<tr>
<td class="header" align="center">
<table class="header-band" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation" bgcolor="{{ $color }}" style="background-color: {{ $color }};">
<tr>
<td class="header-cell">
<table cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="brand-mark" width="36" height="36" align="center" valign="middle">{{ Str::upper(Str::substr($brand, 0, 1)) }}</td>
<td class="brand-name" valign="middle">{{ $brand }}</td>
</tr>
</table>
<div class="headline">{!! trim($slot) !!}</div>
</td>
</tr>
</table>
</td>
</tr>
