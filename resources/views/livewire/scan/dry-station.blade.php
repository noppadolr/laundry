<div class="space-y-6">
    <x-machine-heading :machine="$machine" />

    @if ($load)
        <flux:callout variant="secondary" icon="clock" heading="กำลังอบ">
            <flux:callout.text>
                จาก {{ $load->washLoads->map(fn ($washLoad) => $washLoad->machine->code.' '.$washLoad->linen_type->label().' '.$washLoad->load_kg.' กก.')->join(', ') }}<br>
                <strong>น้ำหนักผ้าที่กำลังอบ {{ $load->hasDividedWashLoad() ? 'ไม่เกิน ' : '' }}{{ \App\Support\Figure::number($load->washLoads->sum('load_kg')) }} กก.</strong> (น้ำหนักตอนซัก)<br>
                เริ่ม {{ $load->started_at->format('H:i') }} น. โดย {{ $load->starter->name }} ผ่านไป {{ \App\Support\Duration::since($load->started_at) }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($machine->isActive())
        <flux:text class="text-lg">เครื่องว่าง มีงานรออบ {{ $waiting->count() }} รอบ</flux:text>
    @endif

    @if ($canRecord && $load)
        <x-zone-warning :issue="$zoneIssue" />

        <form wire:submit="confirmFinish" class="space-y-6" wire:key="finish-{{ $load->id }}">
            <flux:input wire:model="dryKg" label="น้ำหนักผ้าแห้ง (กก.)" type="number" inputmode="decimal" step="0.01" autocomplete="off" class:input="h-16! text-2xl!" />
            <flux:button type="submit" variant="primary" class="h-16! w-full text-xl!">จบรอบอบ</flux:button>
        </form>
    @elseif ($canRecord && $machine->isActive() && $waiting->isNotEmpty())
        <x-zone-warning :issue="$zoneIssue" />

        <form wire:submit="confirmStart" class="space-y-6" wire:key="start">
            <flux:checkbox.group wire:model.live="washLoadIds" label="เลือกรอบซักที่จะอบ" class="space-y-3">
                @foreach ($waiting as $washLoad)
                    <div class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700" wire:key="waiting-{{ $washLoad->id }}">
                        <flux:checkbox :value="(string) $washLoad->id" :label="$washLoad->machine->code.' '.$washLoad->linen_type->label().' '.$washLoad->load_kg.' กก.'" :description="'รออบ '.\App\Support\Duration::since($washLoad->ended_at)" />

                        @if (in_array((string) $washLoad->id, $washLoadIds, false))
                            <flux:radio.group wire:model="moved.{{ $washLoad->id }}" label="ย้ายผ้าออกจากเครื่องซักหมดหรือยัง" variant="cards">
                                <flux:radio value="all" label="หมดแล้ว" />
                                <flux:radio value="part" label="ยังเหลือ" />
                            </flux:radio.group>
                        @endif
                    </div>
                @endforeach
            </flux:checkbox.group>

            <flux:button type="submit" variant="primary" class="h-16! w-full text-xl!">เริ่มอบ</flux:button>
        </form>
    @elseif (! $canRecord)
        <flux:text>บทบาทของคุณดูสถานะได้อย่างเดียว</flux:text>
    @endif

    @if ($canSupervise && $load)
        <flux:button wire:click="$set('showCancel', true)" variant="ghost" class="w-full">ยกเลิกรอบนี้</flux:button>
    @endif

    <flux:modal wire:model="showConfirm" class="w-full max-w-md">
        <div class="space-y-6">
            <flux:heading size="xl">{{ $load ? 'ยืนยันจบรอบอบ' : 'ยืนยันเริ่มอบ' }}</flux:heading>
            @if ($load)
                <p class="text-center text-3xl font-bold">{{ $dryKg }} กก.</p>
                @if ((float) $dryKg > $machine->capacity_kg)
                    <flux:callout variant="warning" icon="scale" heading="น้ำหนักเกินพิกัดเครื่อง" text="บันทึกได้ แต่จะถูกส่งให้หัวหน้างานตรวจ" />
                @endif
            @else
                <ul class="space-y-2 text-lg">
                    @foreach ($waiting->whereIn('id', $washLoadIds) as $washLoad)
                        <li wire:key="confirm-{{ $washLoad->id }}">{{ $washLoad->machine->code }} {{ $washLoad->linen_type->label() }}: <strong>{{ ($moved[$washLoad->id] ?? '') === 'all' ? 'ย้ายออกหมดแล้ว' : 'ยังเหลือผ้า' }}</strong></li>
                    @endforeach
                </ul>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <flux:button wire:click="$set('showConfirm', false)" class="h-14! text-lg!">แก้ไข</flux:button>
                <flux:button wire:click="{{ $load ? 'finish' : 'start' }}" variant="primary" class="h-14! text-lg!">ยืนยัน</flux:button>
            </div>
        </div>
    </flux:modal>

    <x-cancel-modal heading="ยกเลิกรอบอบ" text="ผ้าจะกลับไปรออบ ประวัติและเหตุผลจะถูกเก็บไว้" />
    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
