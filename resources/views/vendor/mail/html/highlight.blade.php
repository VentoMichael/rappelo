@props(['tone' => 'brand'])
<table class="highlight highlight-{{ $tone }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="highlight-content">
{{ Illuminate\Mail\Markdown::parse($slot) }}
</td>
</tr>
</table>

