@props(['heading', 'text'])

<flux:modal wire:model="showCancel" class="w-full max-w-md">
    <form wire:submit="cancel" class="space-y-6">
        <div class="space-y-2">
            <flux:heading size="xl">{{ $heading }}</flux:heading>
            <flux:text>{{ $text }}</flux:text>
        </div>
        <flux:textarea wire:model="reason" label="เหตุผล" rows="3" />
        <div class="grid grid-cols-2 gap-3">
            <flux:button wire:click="$set('showCancel', false)" class="h-14!">กลับ</flux:button>
            <flux:button type="submit" variant="danger" class="h-14!">ยืนยันยกเลิก</flux:button>
        </div>
    </form>
</flux:modal>
