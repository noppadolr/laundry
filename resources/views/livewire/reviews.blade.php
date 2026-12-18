<div class="space-y-6">
    <x-page-heading title="รายการที่ต้องตรวจ" description="รายการด่วนอยู่บนสุด">
        <flux:select wire:model.live="show" label="แสดง" class="w-44!">
            <option value="open">รอตรวจ</option>
            <option value="done">ตรวจแล้ว</option>
        </flux:select>
    </x-page-heading>

    <x-review-flags-table :flags="$flags" actions />
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-md">
        <form wire:submit="resolve" class="space-y-5">
            <flux:heading size="xl">ยืนยันว่าตรวจแล้ว</flux:heading>
            <flux:textarea wire:model="note" label="บันทึกผลตรวจ (ถ้ามี)" rows="3" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">ตรวจแล้ว</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
    <livewire:correct-record />
</div>
