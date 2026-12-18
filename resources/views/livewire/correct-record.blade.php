<div>
    <flux:modal wire:model="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">แก้ไขข้อมูลย้อนหลัง</flux:heading>

            @if ($type === 'soiled_receipt')
                <flux:select wire:model="orgUnitId" label="หอ">
                    @foreach ($orgUnits as $unit)
                        <option value="{{ $unit->id }}" wire:key="unit-{{ $unit->id }}">{{ $unit->code }} {{ $unit->name }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="cartId" label="รถ">
                    @foreach ($carts as $cart)
                        <option value="{{ $cart->id }}" wire:key="cart-{{ $cart->id }}">{{ $cart->name }}</option>
                    @endforeach
                </flux:select>
            @endif

            @if ($type === 'soiled_receipt' || $type === 'wash_load')
                <flux:select wire:model="linenType" label="ประเภทผ้า">
                    @foreach (\App\Enums\LinenType::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </flux:select>
            @endif

            @if ($type === 'soiled_receipt')
                <flux:input wire:model="grossKg" label="น้ำหนักรวมรถ (กก.)" type="number" step="0.01" inputmode="decimal" />
            @elseif ($type === 'wash_load')
                <flux:input wire:model="loadKg" label="น้ำหนักผ้า (กก.)" type="number" step="0.1" inputmode="decimal" />
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="holdTempC" label="อุณหภูมิที่วัดได้ (°C)" type="number" step="0.1" inputmode="decimal" />
                    <flux:input wire:model="holdMinutes" label="เวลาคงอุณหภูมิ (นาที)" type="number" inputmode="numeric" />
                </div>
                <flux:text>ผลผ่านหรือไม่ผ่านจะคำนวณจากค่าที่วัดโดยอัตโนมัติ</flux:text>
            @elseif ($type === 'dry_load')
                <flux:input wire:model="dryKg" label="น้ำหนักผ้าแห้ง (กก.)" type="number" step="0.01" inputmode="decimal" />
            @endif

            <flux:textarea wire:model="reason" label="เหตุผลที่แก้ไข" rows="3" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึกการแก้ไข</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
