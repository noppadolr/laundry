<div class="space-y-6">
    <x-page-heading title="โปรแกรมซัก" description="เมื่อแก้เกณฑ์ การอนุมัติเดิมจะถูกล้าง และใช้ไม่ได้จนกว่าพยาบาล IC จะอนุมัติใหม่">
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มโปรแกรม</flux:button>
    </x-page-heading>

    <flux:table :paginate="$programs">
        <flux:table.columns>
            @foreach (['ชื่อ', 'อุณหภูมิต่ำสุด', 'เวลาคงอุณหภูมิ', 'ผ้าติดเชื้อ', 'การอนุมัติ', ''] as $column)
                <flux:table.column>{{ $column }}</flux:table.column>
            @endforeach
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($programs as $program)
                <flux:table.row wire:key="program-{{ $program->id }}">
                    <flux:table.cell variant="strong">{{ $program->name }}</flux:table.cell>
                    <flux:table.cell>{{ $program->min_temp_c }}°C</flux:table.cell>
                    <flux:table.cell>{{ $program->min_hold_minutes }} นาที</flux:table.cell>
                    <flux:table.cell>{{ $program->allow_infectious ? 'ใช้ได้' : 'ห้ามใช้' }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge :color="$program->isApproved() ? 'green' : 'amber'">{{ $program->isApproved() ? 'อนุมัติโดย '.$program->approver?->name : 'รออนุมัติ' }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end"><flux:button wire:click="edit({{ $program->id }})" size="sm">แก้ไข</flux:button></flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $programId ? 'แก้ไขโปรแกรม' : 'เพิ่มโปรแกรม' }}</flux:heading>
            <flux:input wire:model="name" label="ชื่อ" />
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="minTempC" label="อุณหภูมิต่ำสุด (°C)" type="number" step="0.1" />
                <flux:input wire:model="minHoldMinutes" label="คงอุณหภูมิ (นาที)" type="number" />
            </div>
            <flux:checkbox wire:model="allowInfectious" label="ใช้กับผ้าติดเชื้อได้" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
