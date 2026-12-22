@if (filled($message ?? null))
    <p id="{{ $id }}" class="mt-2 flex items-start gap-1.5 text-sm font-medium text-red-700">
        <flux:icon.exclamation-circle variant="mini" class="mt-px size-4 shrink-0" />
        <span>{{ $message }}</span>
    </p>
@endif
