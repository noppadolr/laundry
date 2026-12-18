<div class="space-y-6">
    <x-page-heading title="หอผู้ป่วย">
        <flux:button wire:click="$set('showImport', true)" icon="arrow-up-tray">นำเข้า CSV</flux:button>
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มหอ</flux:button>
    </x-page-heading>

    <flux:table :paginate="$orgUnits">
        <flux:table.columns>
            @foreach (['รหัส', 'ชื่อ', 'รถประจำหอ', 'สถานะ', ''] as $column)
                <flux:table.column>{{ $column }}</flux:table.column>
            @endforeach
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($orgUnits as $unit)
                <flux:table.row wire:key="unit-{{ $unit->id }}">
                    <flux:table.cell variant="strong">{{ $unit->code }}</flux:table.cell>
                    <flux:table.cell>{{ $unit->name }}</flux:table.cell>
                    <flux:table.cell>{{ $unit->defaultCart?->name ?? '-' }}</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$unit->is_active ? 'green' : 'zinc'">{{ $unit->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end"><flux:button wire:click="edit({{ $unit->id }})" size="sm">แก้ไข</flux:button></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="5">ยังไม่มีหอ นำเข้าจากไฟล์ CSV หรือเพิ่มเองได้</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $orgUnitId ? 'แก้ไขหอ' : 'เพิ่มหอ' }}</flux:heading>
            <flux:input wire:model="code" label="รหัส" />
            <flux:input wire:model="name" label="ชื่อ" />
            <flux:select wire:model="defaultCartId" label="รถประจำหอ">
                <option value="">ไม่กำหนด</option>
                @foreach ($carts as $cart)
                    <option value="{{ $cart->id }}" wire:key="cart-{{ $cart->id }}">{{ $cart->name }} ({{ $cart->tare_kg }} กก.)</option>
                @endforeach
            </flux:select>
            <flux:checkbox wire:model="isActive" label="ใช้งาน" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <flux:modal wire:model="showImport" class="w-full max-w-lg">
        <form wire:submit="import" class="space-y-5">
            <flux:heading size="xl">นำเข้าหอจาก CSV</flux:heading>
            <flux:text>บรรทัดแรกต้องเป็น <code>code,name</code> รหัสที่มีอยู่แล้วจะไม่ถูกแก้ไข ถ้ามีบรรทัดผิด ระบบจะไม่นำเข้าทั้งไฟล์</flux:text>
            <flux:input wire:model="file" type="file" label="ไฟล์ CSV" accept=".csv,.txt" />
            <flux:button type="submit" variant="primary" class="h-12! w-full" wire:loading.attr="disabled" wire:target="file">นำเข้า</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
