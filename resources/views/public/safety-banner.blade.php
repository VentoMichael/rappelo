<div class="flex gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="note">
    <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 shrink-0 text-red-600" />
    <p class="leading-relaxed">
        <strong class="font-semibold">{!! __('Danger immédiat : :number.', ['number' => '<a href="tel:112" class="underline underline-offset-2">112</a>']) !!}</strong>
        {!! __('Odeur de gaz : :wallonia (Wallonie), :brussels (Bruxelles), :flanders (Flandre).', [
            'wallonia' => '<a href="tel:080087087" class="whitespace-nowrap underline underline-offset-2">0800 87 087</a>',
            'brussels' => '<a href="tel:080019400" class="whitespace-nowrap underline underline-offset-2">0800 19 400</a>',
            'flanders' => '<a href="tel:080065065" class="whitespace-nowrap underline underline-offset-2">0800 65 065</a>',
        ]) !!}
    </p>
</div>
