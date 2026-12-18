<div class="space-y-10">
    <x-page-heading title="งานควบคุมการติดเชื้อ" />

    @if ($urgentFlags->isNotEmpty())
        <section class="space-y-4">
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="'มีรายการด่วน '.$urgentFlags->total().' รายการ'" text="หัวหน้างานซักฟอกเห็นรายการเดียวกันนี้และเป็นผู้บันทึกผลตรวจ" />
            <x-review-flags-table :flags="$urgentFlags" />
        </section>
    @endif

    <section class="space-y-4">
        <flux:heading size="lg">โปรแกรมซัก</flux:heading>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($programs as $program)
                <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="program-{{ $program->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <flux:heading size="lg">{{ $program->name }}</flux:heading>
                        <flux:badge :color="$program->isApproved() ? 'green' : 'amber'">{{ $program->isApproved() ? 'อนุมัติแล้ว' : 'รออนุมัติ' }}</flux:badge>
                    </div>
                    <p class="text-xl font-semibold">ไม่ต่ำกว่า {{ $program->min_temp_c }}°C นาน {{ $program->min_hold_minutes }} นาที</p>
                    <flux:text>{{ $program->allow_infectious ? 'ใช้กับผ้าติดเชื้อได้' : 'ห้ามใช้กับผ้าติดเชื้อ' }}</flux:text>
                    @if ($program->isApproved())
                        <flux:text>โดย {{ $program->approver?->name }} {{ \App\Support\ThaiDate::dateTime($program->approved_at) }}</flux:text>
                        <flux:button wire:click="confirmRevoke({{ $program->id }})">ยกเลิกอนุมัติ</flux:button>
                    @else
                        <flux:button wire:click="confirmApprove({{ $program->id }})" variant="primary">ตรวจและอนุมัติ</flux:button>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">รอบที่ไม่ผ่าน</flux:heading>
        <flux:table :paginate="$failedLoads">
            <flux:table.columns>
                @foreach (['จบรอบ', 'เครื่อง', 'ประเภทผ้า', 'โปรแกรม', 'วัดได้', 'เกณฑ์', 'สถานะ'] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($failedLoads as $load)
                    <flux:table.row wire:key="failed-{{ $load->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($load->ended_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $load->machine->code }}</flux:table.cell>
                        <flux:table.cell>{{ $load->linen_type->label() }}</flux:table.cell>
                        <flux:table.cell>{{ $load->program->name }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $load->hold_temp_c }}°C {{ $load->hold_minutes }} นาที</flux:table.cell>
                        <flux:table.cell>{{ $load->required_temp_c }}°C {{ $load->required_minutes }} นาที</flux:table.cell>
                        <flux:table.cell><flux:badge :color="$load->status->color()">{{ $load->status->label() }}</flux:badge></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7">ไม่มีรอบที่ไม่ผ่าน</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
        <x-per-page />
    </section>

    <flux:modal wire:model="showApprove" class="w-full max-w-md">
        <div class="space-y-5">
            <flux:heading size="xl">อนุมัติโปรแกรม</flux:heading>
            @if ($seenCriteria)
                <p class="text-xl font-semibold">ไม่ต่ำกว่า {{ $seenCriteria['min_temp_c'] }}°C นาน {{ $seenCriteria['min_hold_minutes'] }} นาที {{ $seenCriteria['allow_infectious'] ? 'ใช้กับผ้าติดเชื้อได้' : 'ห้ามใช้กับผ้าติดเชื้อ' }}</p>
            @endif
            <flux:text>เมื่ออนุมัติ พนักงานจะเริ่มซักด้วยโปรแกรมนี้ได้ทันที</flux:text>
            <flux:button wire:click="approve" variant="primary" class="h-12! w-full">อนุมัติ</flux:button>
        </div>
    </flux:modal>

    <flux:modal wire:model="showRevoke" class="w-full max-w-md">
        <form wire:submit="revoke" class="space-y-5">
            <flux:heading size="xl">ยกเลิกการอนุมัติ</flux:heading>
            <flux:textarea wire:model="reason" label="เหตุผล" rows="3" />
            <flux:button type="submit" variant="danger" class="h-12! w-full">ยกเลิกอนุมัติ</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
