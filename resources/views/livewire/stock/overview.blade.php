@use('App\Support\Figure')
@use('App\Support\ThaiDate')

<div class="space-y-8">
    <x-page-heading title="คลังผ้า" description="ผ้าสะอาด หน่วยกิโลกรัม ผ้าที่อบเสร็จเข้าคลังอัตโนมัติ">
        @if ($canRecord)
            <flux:button wire:click="openPurchase" icon="plus">รับผ้าใหม่</flux:button>
            <flux:button wire:click="openDisposal" icon="archive-box-x-mark">จำหน่ายออก</flux:button>
        @endif
        @if ($canManage)
            <flux:button wire:click="openCount" variant="primary" icon="clipboard-document-check">ตรวจนับ</flux:button>
        @endif
    </x-page-heading>

    @if ($balance < 0)
        <flux:callout variant="warning" icon="exclamation-triangle" heading="ยอดคงเหลือติดลบ" text="จ่ายออกมากกว่าที่บันทึกรับเข้า หัวหน้างานควรตรวจนับคลังเพื่อปรับยอด" />
    @endif

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="คงเหลือในคลัง" :value="Figure::number($balance)" unit="กก." :warning="$balance < 0" />
        <x-stat label="คงเหลือเทียบ par รวมทุกหอ" :value="Figure::number($totalPar > 0 ? $balance / $totalPar : null)" unit="เท่า" :note="'par รวม '.Figure::number($totalPar).' กก./วัน'" :warning="$totalPar > 0 && $balance < $totalPar" />
        <x-stat label="มูลค่าคงคลัง" :value="Figure::number($value, 0)" unit="บาท" :note="$value === null ? 'ยังไม่กำหนดต้นทุนต่อ กก.' : null" />
        <x-stat label="ใบขอรอจ่าย" :value="$pendingCount" unit="ใบ" />
    </section>

    <section class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <flux:heading size="lg">สรุปช่วงวันที่</flux:heading>
            <x-date-range />
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-stat label="รับจากการอบ" :value="Figure::number($summary->driedKg)" unit="กก." />
            <x-stat label="รับผ้าใหม่" :value="Figure::number($summary->purchasedKg)" unit="กก." :note="'ราคาที่บันทึก '.Figure::number($summary->purchaseCost, 0).' บาท'" />
            <x-stat label="จ่ายให้หอ" :value="Figure::number($summary->issuedKg)" unit="กก." />
            <x-stat label="จำหน่ายออก" :value="Figure::number($summary->disposedKg)" unit="กก." :note="'มูลค่า '.Figure::number($summary->disposalCost, 0).' บาท'" />
            <x-stat label="ส่วนต่างจากตรวจนับ" :value="Figure::number($summary->countDifferenceKg)" unit="กก." />
        </div>
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">การจ่ายเทียบ par ของแต่ละหอ</flux:heading>
        <flux:table>
            <flux:table.columns>
                @foreach (['หอผู้ป่วย', 'par (กก./วัน)', 'จ่ายในช่วงนี้ (กก.)', 'เฉลี่ยต่อวัน (กก.)', 'เทียบ par', ''] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($summary->orgUnits as $unit)
                    <flux:table.row wire:key="unit-{{ $unit['id'] }}">
                        <flux:table.cell>{{ $unit['code'] }} {{ $unit['name'] }}</flux:table.cell>
                        <flux:table.cell>{{ Figure::number($unit['par']) }}</flux:table.cell>
                        <flux:table.cell>{{ Figure::number($unit['issued']) }}</flux:table.cell>
                        <flux:table.cell>{{ Figure::number($unit['dailyAverage']) }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($unit['ofPar'] > 1)
                                <flux:badge color="amber">{{ Figure::percent($unit['ofPar']) }}</flux:badge>
                            @else
                                {{ Figure::percent($unit['ofPar']) }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            @if ($canManage)
                                <flux:button wire:click="editPar({{ $unit['id'] }})" size="sm">กำหนด par</flux:button>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6">ยังไม่มีหอผู้ป่วย</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">ความเคลื่อนไหว</flux:heading>
        <flux:table :paginate="$movements">
            <flux:table.columns>
                @foreach (['เวลา', 'รายการ', 'รายละเอียด', 'เข้า/ออก (กก.)', 'คงเหลือ (กก.)', 'ผู้บันทึก'] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($movements as $movement)
                    <flux:table.row wire:key="movement-{{ $movement->id }}">
                        <flux:table.cell>{{ ThaiDate::dateTime($movement->recorded_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $movement->type->label() }}</flux:table.cell>
                        <flux:table.cell class="whitespace-normal">{{ collect([$movement->dryLoad?->machine->name, $movement->linenRequest?->orgUnit->name, $movement->disposal_reason?->label(), $movement->note])->filter()->join(' · ') ?: '-' }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $movement->kg > 0 ? '+' : '' }}{{ Figure::number($movement->kg, 2) }}</flux:table.cell>
                        <flux:table.cell>{{ Figure::number($movement->balance_kg, 2) }}</flux:table.cell>
                        <flux:table.cell>{{ $movement->recorder->name }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6">ไม่มีข้อมูลในช่วงนี้</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
        <x-per-page />
    </section>

    @if ($canRecord)
        <flux:modal wire:model="showPurchase" class="w-full max-w-md">
            <form wire:submit="purchase" class="space-y-5">
                <flux:heading size="xl">รับผ้าใหม่จากจัดซื้อ</flux:heading>
                <flux:input wire:model="kg" label="น้ำหนักผ้า (กก.)" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" />
                <flux:input wire:model="totalCost" label="ราคารวม (บาท) ถ้าทราบ" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" />
                <flux:textarea wire:model="note" label="หมายเหตุ เช่น เลขที่ใบส่งของ" rows="2" />
                <flux:button type="submit" variant="primary" class="h-12! w-full">รับเข้าคลัง</flux:button>
            </form>
        </flux:modal>

        <flux:modal wire:model="showDisposal" class="w-full max-w-md">
            <form wire:submit="dispose" class="space-y-5">
                <flux:heading size="xl">จำหน่ายผ้าออก</flux:heading>
                <flux:input wire:model="kg" label="น้ำหนักผ้า (กก.)" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" />
                <flux:select wire:model="disposalReason" label="สาเหตุ">
                    <option value="">เลือกสาเหตุ</option>
                    @foreach (\App\Enums\DisposalReason::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="note" label="รายละเอียด" rows="2" />
                <flux:button type="submit" variant="danger" class="h-12! w-full">ยืนยันจำหน่ายออก</flux:button>
            </form>
        </flux:modal>
    @endif

    @if ($canManage)
        <flux:modal wire:model="showCount" class="w-full max-w-md">
            <form wire:submit="count" class="space-y-5">
                <div>
                    <flux:heading size="xl">ตรวจนับคลัง</flux:heading>
                    <flux:text>ยอดในระบบ {{ Figure::number($balance, 2) }} กก. ระบบจะปรับยอดให้เท่ากับที่นับได้</flux:text>
                </div>
                <flux:input wire:model="kg" label="น้ำหนักที่นับได้ (กก.)" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" />
                <flux:textarea wire:model="note" label="เหตุผล (ต้องใส่เมื่อยอดไม่ตรง)" rows="2" />
                <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึกตรวจนับ</flux:button>
            </form>
        </flux:modal>

        <flux:modal wire:model="showPar" class="w-full max-w-md">
            <form wire:submit="savePar" class="space-y-5">
                <flux:heading size="xl">par ของ {{ $selectedUnit?->name }}</flux:heading>
                <flux:input wire:model="parKg" label="par (กก./วัน) เว้นว่างถ้ายังไม่กำหนด" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" />
                <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
            </form>
        </flux:modal>
    @endif

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
