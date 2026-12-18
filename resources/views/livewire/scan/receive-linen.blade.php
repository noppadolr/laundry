<div class="mx-auto w-full max-w-xl space-y-6">
    <div>
        <flux:text>รับผ้าเปื้อน</flux:text>
        <flux:heading size="xl" level="1">{{ $orgUnit?->name ?? 'เลือกหอผู้ป่วย' }}</flux:heading>
    </div>

    @if ($isScanned && ! $orgUnit?->is_active)
        <flux:callout variant="danger" icon="no-symbol" heading="หอผู้ป่วยนี้ถูกปิดใช้งาน" text="รับผ้าจากหอผู้ป่วยนี้ไม่ได้ กรุณาติดต่อผู้ดูแลระบบ" />
    @else
        <x-zone-warning :issue="$zoneIssue" />

        <form wire:submit="confirm" class="space-y-6">
            @unless ($isScanned)
                <flux:select wire:model.live="orgUnitId" label="หอผู้ป่วย" class="h-14! text-lg!">
                    <option value="">เลือกหอผู้ป่วย</option>
                    @foreach ($orgUnits as $unit)
                        <option value="{{ $unit->id }}" wire:key="unit-{{ $unit->id }}">{{ $unit->code }} {{ $unit->name }}</option>
                    @endforeach
                </flux:select>
            @endunless

            <x-linen-type-field />

            <flux:input wire:model="netKg" label="น้ำหนักผ้า (กก.)" description="ชั่งเฉพาะผ้า ไม่รวมน้ำหนักภาชนะ" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" class:input="h-16! text-2xl!" />

            <flux:button type="submit" variant="primary" class="h-16! w-full text-xl!">บันทึกรับผ้า</flux:button>
        </form>
    @endif

    <flux:modal wire:model="showConfirm" class="w-full max-w-md">
        <div class="space-y-6">
            <flux:heading size="xl">ยืนยันรับผ้า</flux:heading>
            <dl class="grid grid-cols-2 gap-3 text-lg">
                <dt>หอผู้ป่วย</dt><dd class="text-end font-semibold">{{ $orgUnit?->name }}</dd>
                <dt>ประเภทผ้า</dt><dd class="text-end font-semibold">{{ \App\Enums\LinenType::tryFrom($linenType)?->label() }}</dd>
                <dt>น้ำหนักผ้า</dt><dd class="text-end text-2xl font-bold">{{ $netKg }} กก.</dd>
            </dl>
            <div class="grid grid-cols-2 gap-3">
                <flux:button wire:click="$set('showConfirm', false)" class="h-14! text-lg!">แก้ไข</flux:button>
                <flux:button wire:click="save" variant="primary" class="h-14! text-lg!">ยืนยัน</flux:button>
            </div>
        </div>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
