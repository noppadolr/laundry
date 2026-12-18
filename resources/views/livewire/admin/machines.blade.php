<div class="space-y-6">
    <x-page-heading title="เครื่อง" description="เปลี่ยนสถานะพร้อมใช้หรือเสียได้ที่กระดานเครื่อง">
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มเครื่อง</flux:button>
    </x-page-heading>

    <flux:table :paginate="$machines">
        <flux:table.columns>
            @foreach (['รหัส', 'ชื่อ', 'พิกัด', 'บรรจุเริ่มต้น', 'ป้ายเครื่อง', 'เลขครุภัณฑ์', 'สถานะ', ''] as $column)
                <flux:table.column>{{ $column }}</flux:table.column>
            @endforeach
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($machines as $machine)
                <flux:table.row wire:key="machine-{{ $machine->id }}">
                    <flux:table.cell variant="strong">{{ $machine->code }}</flux:table.cell>
                    <flux:table.cell>{{ $machine->name }}</flux:table.cell>
                    <flux:table.cell>{{ $machine->capacity_lb }} ปอนด์ / {{ $machine->capacity_kg }} กก.</flux:table.cell>
                    <flux:table.cell>{{ $machine->default_load_pct }}% ({{ $machine->defaultLoadKg() }} กก.)</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$machine->capacity_verified ? 'green' : 'amber'">{{ $machine->capacity_verified ? 'ตรวจแล้ว' : 'รอตรวจ' }}</flux:badge></flux:table.cell>
                    <flux:table.cell>{{ $machine->asset_no ?? '-' }}</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$machine->status->color()">{{ $machine->status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end"><flux:button wire:click="edit({{ $machine->id }})" size="sm">แก้ไข</flux:button></flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $machineId ? 'แก้ไขเครื่อง' : 'เพิ่มเครื่อง' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="code" label="รหัส" />
                <flux:select wire:model="type" label="ประเภท" :disabled="$machineId !== null">
                    <option value="">เลือกประเภท</option>
                    @foreach (\App\Enums\MachineType::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </flux:select>
            </div>
            <flux:input wire:model="name" label="ชื่อ" />
            <div class="grid grid-cols-3 gap-4">
                <flux:input wire:model="capacityLb" label="พิกัด (ปอนด์)" type="number" step="0.1" />
                <flux:input wire:model="capacityKg" label="พิกัด (กก.)" type="number" step="0.1" />
                <flux:input wire:model="defaultLoadPct" label="บรรจุ (%)" type="number" />
            </div>
            <flux:input wire:model="assetNo" label="เลขครุภัณฑ์ (ถ้ามี)" />
            <flux:checkbox wire:model="capacityVerified" label="ตรวจพิกัดกับป้ายเครื่องแล้ว" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
