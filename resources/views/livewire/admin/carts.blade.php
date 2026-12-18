<div class="space-y-6">
    <x-page-heading title="รถ" description="การแก้น้ำหนักรถเปล่ามีผลกับการรับผ้าครั้งต่อไป ไม่เปลี่ยนรายการเดิม">
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มรถ</flux:button>
    </x-page-heading>

    <flux:table :paginate="$carts">
        <flux:table.columns>
            @foreach (['ชื่อ', 'น้ำหนักรถเปล่า (กก.)', 'สถานะ', ''] as $column)
                <flux:table.column>{{ $column }}</flux:table.column>
            @endforeach
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($carts as $cart)
                <flux:table.row wire:key="cart-{{ $cart->id }}">
                    <flux:table.cell variant="strong">{{ $cart->name }}</flux:table.cell>
                    <flux:table.cell>{{ $cart->tare_kg }}</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$cart->is_active ? 'green' : 'zinc'">{{ $cart->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end"><flux:button wire:click="edit({{ $cart->id }})" size="sm">แก้ไข</flux:button></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4">ยังไม่มีรถ ต้องเพิ่มรถอย่างน้อย 1 คันก่อนรับผ้า</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $cartId ? 'แก้ไขรถ' : 'เพิ่มรถ' }}</flux:heading>
            <flux:input wire:model="name" label="ชื่อ" />
            <flux:input wire:model="tareKg" label="น้ำหนักรถเปล่า (กก.)" type="number" step="0.01" />
            <flux:checkbox wire:model="isActive" label="ใช้งาน" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
