@props(['title', 'description' => null])

<div class="flex flex-wrap items-end justify-between gap-4">
    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text>{{ $description }}</flux:text>
        @endif
    </div>
    <div class="flex flex-wrap items-end gap-3">{{ $slot }}</div>
</div>
