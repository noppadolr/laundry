@props(['record', 'type', 'canCorrect' => false])

<div class="flex items-center justify-end gap-2">
    @if ($record->needs_review)
        <flux:badge color="amber">รอตรวจ</flux:badge>
    @endif
    @if ($canCorrect)
        <flux:button wire:click="$dispatch('correct-record', { type: '{{ $type }}', id: {{ $record->id }} })" size="sm" variant="ghost" icon="pencil-square" aria-label="แก้ไขข้อมูล" />
    @endif
</div>
