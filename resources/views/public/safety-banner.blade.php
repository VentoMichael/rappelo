<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="note">
    <strong>{!! __('Danger immédiat : :number.', ['number' => '<a href="tel:112" class="underline">112</a>']) !!}</strong>
    {!! __('Odeur de gaz : :wallonia (Wallonie), :brussels (Bruxelles), :flanders (Flandre).', [
        'wallonia' => '<a href="tel:080087087" class="underline">0800 87 087</a>',
        'brussels' => '<a href="tel:080019400" class="underline">0800 19 400</a>',
        'flanders' => '<a href="tel:080065065" class="underline">0800 65 065</a>',
    ]) !!}
</div>
