<div class="space-y-6">
    <x-machine-heading :machine="$machine" />

    @php($isRunning = $load?->status === \App\Enums\WashLoadStatus::Running)

    @if ($load)
        <flux:callout :variant="$isRunning ? 'secondary' : 'danger'" :icon="$isRunning ? 'clock' : 'arrow-path'" :heading="$load->status->label()">
            <flux:callout.text>
                {{ $load->linen_type->label() }} {{ $load->load_kg }} กก. โปรแกรม{{ $load->program->name }}<br>
                เริ่ม {{ $load->started_at->format('H:i') }} น. โดย {{ $load->starter->name }}
                @if ($isRunning)
                    ผ่านไป {{ \App\Support\Duration::since($load->started_at) }}
                @else
                    <br>วัดได้ {{ $load->hold_temp_c }}°C {{ $load->hold_minutes }} นาที (เกณฑ์ {{ $load->required_temp_c }}°C {{ $load->required_minutes }} นาที)
                @endif
            </flux:callout.text>
        </flux:callout>
    @elseif ($machine->isActive())
        <flux:text class="text-lg">เครื่องว่าง</flux:text>
    @endif

    @if ($canRecord && $isRunning)
        <x-zone-warning :issue="$zoneIssue" />

        <form wire:submit="confirmFinish" class="space-y-6" wire:key="finish-{{ $load->id }}">
            <flux:input wire:model="holdTempC" label="อุณหภูมิที่วัดได้ (°C)" :description="'เกณฑ์ไม่ต่ำกว่า '.$load->required_temp_c.'°C'" type="number" inputmode="decimal" step="0.1" autocomplete="off" class:input="h-16! text-2xl!" />
            <flux:input wire:model="holdMinutes" label="เวลาคงอุณหภูมิ (นาที)" :description="'เกณฑ์ไม่น้อยกว่า '.$load->required_minutes.' นาที'" type="number" inputmode="numeric" step="1" autocomplete="off" class:input="h-16! text-2xl!" />
            <flux:button type="submit" variant="primary" class="h-16! w-full text-xl!">จบรอบซัก</flux:button>
        </form>
    @elseif ($canRecord && $machine->isActive())
        <x-zone-warning :issue="$zoneIssue" />

        <form wire:submit="confirmStart" class="space-y-6" wire:key="start-{{ $load?->id ?? 'new' }}">
            @unless ($load)
                <x-linen-type-field />
            @endunless

            @if ($linenType !== '' && $programs->isEmpty())
                <flux:callout variant="warning" icon="exclamation-triangle" heading="ยังไม่มีโปรแกรมที่ใช้ได้" text="โปรแกรมสำหรับผ้าประเภทนี้ยังไม่ได้รับอนุมัติจากพยาบาล IC" />
                <flux:error name="programId" />
            @else
                <flux:select wire:model="programId" label="โปรแกรมซัก" class="h-14! text-lg!">
                    <option value="">{{ $linenType === '' ? 'เลือกประเภทผ้าก่อน' : 'เลือกโปรแกรม' }}</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}" wire:key="program-{{ $program->id }}">{{ $program->name }} ({{ $program->min_temp_c }}°C {{ $program->min_hold_minutes }} นาที)</option>
                    @endforeach
                </flux:select>
            @endif

            @unless ($load)
                <flux:input wire:model="loadKg" label="น้ำหนักผ้า (กก.)" :description="'ค่าเริ่มต้น '.$machine->default_load_pct.'% ของพิกัด แก้ได้ถ้าชั่งจริง'" type="number" inputmode="decimal" step="0.1" autocomplete="off" class:input="h-16! text-2xl!" />
            @endunless

            <flux:button type="submit" variant="primary" class="h-16! w-full text-xl!">{{ $load ? 'เริ่มซักซ้ำ' : 'เริ่มซัก' }}</flux:button>
        </form>
    @elseif (! $canRecord)
        <flux:text>บทบาทของคุณดูสถานะได้อย่างเดียว</flux:text>
    @endif

    @if ($canSupervise && $isRunning)
        <flux:button wire:click="$set('showCancel', true)" variant="ghost" class="w-full">ยกเลิกรอบนี้</flux:button>
    @endif

    @if ($canSupervise && $otherWashers->isNotEmpty())
        <form wire:submit="rewashElsewhere" class="space-y-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading size="lg">ย้ายผ้าไปซักซ้ำเครื่องอื่น</flux:heading>
            <flux:select wire:model="targetMachineId" label="เครื่องปลายทาง">
                <option value="">เลือกเครื่อง</option>
                @foreach ($otherWashers as $washer)
                    <option value="{{ $washer->id }}" wire:key="washer-{{ $washer->id }}">{{ $washer->name }} ({{ $washer->capacity_kg }} กก.)</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="programId" label="โปรแกรมซัก">
                <option value="">เลือกโปรแกรม</option>
                @foreach ($programs as $program)
                    <option value="{{ $program->id }}" wire:key="move-program-{{ $program->id }}">{{ $program->name }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="reason" label="เหตุผล" />
            <flux:button type="submit" variant="primary" class="h-14! w-full">เริ่มซักซ้ำที่เครื่องปลายทาง</flux:button>
        </form>
    @endif

    <flux:modal wire:model="showConfirm" class="w-full max-w-md">
        <div class="space-y-6">
            <flux:heading size="xl">{{ $isRunning ? 'ยืนยันจบรอบซัก' : 'ยืนยันเริ่มซัก' }}</flux:heading>
            <dl class="grid grid-cols-2 gap-3 text-lg">
                @if ($isRunning)
                    <dt>อุณหภูมิ</dt><dd class="text-end text-2xl font-bold">{{ $holdTempC }}°C</dd>
                    <dt>เวลาคงอุณหภูมิ</dt><dd class="text-end text-2xl font-bold">{{ $holdMinutes }} นาที</dd>
                @else
                    <dt>ประเภทผ้า</dt><dd class="text-end font-semibold">{{ \App\Enums\LinenType::tryFrom($linenType)?->label() }}</dd>
                    <dt>โปรแกรม</dt><dd class="text-end font-semibold">{{ $programs->firstWhere('id', (int) $programId)?->name }}</dd>
                    <dt>น้ำหนัก</dt><dd class="text-end text-2xl font-bold">{{ $loadKg }} กก.</dd>
                @endif
            </dl>
            @if (! $isRunning && (float) $loadKg > $machine->capacity_kg)
                <flux:callout variant="warning" icon="scale" heading="น้ำหนักเกินพิกัดเครื่อง" text="บันทึกได้ แต่จะถูกส่งให้หัวหน้างานตรวจ" />
            @endif
            <div class="grid grid-cols-2 gap-3">
                <flux:button wire:click="$set('showConfirm', false)" class="h-14! text-lg!">แก้ไข</flux:button>
                <flux:button wire:click="{{ $isRunning ? 'finish' : 'start' }}" variant="primary" class="h-14! text-lg!">ยืนยัน</flux:button>
            </div>
        </div>
    </flux:modal>

    <x-cancel-modal heading="ยกเลิกรอบซัก" text="ใช้เมื่อกดเริ่มผิดหรือเครื่องเสียกลางรอบ ประวัติและเหตุผลจะถูกเก็บไว้" />
    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
