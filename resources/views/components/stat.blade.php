@props(['label', 'value', 'unit' => null, 'note' => null, 'warning' => false])

<div {{ $attributes->class(['space-y-1 rounded-xl border p-5', 'border-amber-400 bg-amber-50 dark:bg-amber-950/30' => $warning, 'border-zinc-200 dark:border-zinc-700' => ! $warning]) }}>
    <flux:text>{{ $label }}</flux:text>
    <p class="text-3xl font-bold">{{ $value }} @if ($unit)<span class="text-base font-normal">{{ $unit }}</span>@endif</p>
    @if ($note)
        <flux:text>{{ $note }}</flux:text>
    @endif
</div>
