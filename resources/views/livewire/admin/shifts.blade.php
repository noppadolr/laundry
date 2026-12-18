<div class="space-y-6">
    <x-page-heading title="เวร">
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มเวร</flux:button>
    </x-page-heading>

    <flux:table :paginate="$shifts">
        <flux:table.columns>
            <flux:table.column>ชื่อ</flux:table.column>
            <flux:table.column>เวลา</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($shifts as $shift)
                <flux:table.row wire:key="shift-{{ $shift->id }}">
                    <flux:table.cell variant="strong">{{ $shift->name }}</flux:table.cell>
                    <flux:table.cell>{{ $shift->timeRange() }}</flux:table.cell>
                    <flux:table.cell align="end"><flux:button wire:click="edit({{ $shift->id }})" size="sm">แก้ไข</flux:button></flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $shiftId ? 'แก้ไขเวร' : 'เพิ่มเวร' }}</flux:heading>
            <flux:input wire:model="name" label="ชื่อ" />
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="startTime" label="เริ่ม" type="time" />
                <flux:input wire:model="endTime" label="เลิก" type="time" />
            </div>
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
