<div class="space-y-6">
    <x-page-heading title="ประวัติ">
        <x-date-range />
    </x-page-heading>

    <flux:radio.group wire:model.live="tab" variant="segmented">
        @foreach ($tabs as $value => $label)
            <flux:radio :value="$value" :label="$label" wire:key="tab-{{ $value }}" />
        @endforeach
    </flux:radio.group>

    <flux:table :paginate="$records" wire:key="table-{{ $tab }}">
        @if ($tab === 'receipts')
            <flux:table.columns>
                @foreach (['เวลารับ', 'หอ', 'ประเภทผ้า', 'รถ', 'รวม (กก.)', 'หักรถ', 'สุทธิ', 'ผู้บันทึก', ''] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="receipt-{{ $record->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($record->received_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $record->orgUnit->name }}</flux:table.cell>
                        <flux:table.cell>{{ $record->linen_type->label() }}</flux:table.cell>
                        <flux:table.cell>{{ $record->cart->name }}</flux:table.cell>
                        <flux:table.cell>{{ $record->gross_kg }}</flux:table.cell>
                        <flux:table.cell>{{ $record->tare_kg }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $record->net_kg }}</flux:table.cell>
                        <flux:table.cell>{{ $record->recorder->name }}</flux:table.cell>
                        <flux:table.cell><x-record-actions :record="$record" type="soiled_receipt" :can-correct="$canCorrect" /></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="9">ไม่มีข้อมูลในช่วงนี้</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        @elseif ($tab === 'dry')
            <flux:table.columns>
                @foreach (['เริ่มอบ', 'เครื่อง', 'จากรอบซัก', 'เวลาอบ', 'ผ้าแห้ง (กก.)', 'สถานะ', 'ผู้เริ่ม / ผู้จบ', ''] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="dry-{{ $record->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($record->started_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $record->machine->code }}</flux:table.cell>
                        <flux:table.cell>{{ $record->washLoads->map(fn ($load) => $load->machine->code.' '.$load->started_at->format('H:i'))->join(', ') }}</flux:table.cell>
                        <flux:table.cell>{{ $record->ended_at ? \App\Support\Duration::format($record->started_at->diffInMinutes($record->ended_at)) : '-' }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $record->dry_kg ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $record->statusLabel() }}</flux:table.cell>
                        <flux:table.cell>{{ $record->starter->name }} / {{ $record->finisher?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell><x-record-actions :record="$record" type="dry_load" :can-correct="$canCorrect && $record->ended_at" /></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="8">ไม่มีข้อมูลในช่วงนี้</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        @elseif ($tab === 'changes')
            <flux:table.columns>
                @foreach (['เวลา', 'ผู้แก้ไข', 'รายการ', 'ค่าเดิม', 'ค่าใหม่', 'เหตุผล'] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="change-{{ $record->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($record->created_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $record->user?->name ?? 'ระบบ' }}</flux:table.cell>
                        <flux:table.cell>{{ $record->action }} #{{ $record->auditable_id }}</flux:table.cell>
                        @foreach ([$record->old_values, $record->new_values] as $values)
                            <flux:table.cell class="whitespace-normal">{{ collect($values)->map(fn ($value, $key) => $key.': '.\App\Support\ThaiDate::auditValue($value))->join(', ') ?: '-' }}</flux:table.cell>
                        @endforeach
                        <flux:table.cell class="whitespace-normal">{{ $record->reason ?? '-' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="6">ไม่มีข้อมูลในช่วงนี้</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        @else
            <flux:table.columns>
                @foreach (['เริ่มซัก', 'เครื่อง', 'ประเภทผ้า', 'น้ำหนัก (กก.)', 'วัดได้ / เกณฑ์', 'เวลาซัก', 'ผล', 'ผู้เริ่ม / ผู้จบ', ''] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($records as $record)
                    <flux:table.row wire:key="wash-{{ $record->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($record->started_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $record->machine->code }}{{ $record->rewash_of_id ? ' (ซักซ้ำ)' : '' }}</flux:table.cell>
                        <flux:table.cell>{{ $record->linen_type->label() }}</flux:table.cell>
                        <flux:table.cell>{{ $record->load_kg }}{{ $record->load_is_default ? ' (ค่าเริ่มต้น)' : '' }}</flux:table.cell>
                        <flux:table.cell>{{ $record->hold_temp_c ?? '-' }}°C {{ $record->hold_minutes ?? '-' }} นาที / {{ $record->required_temp_c }}°C {{ $record->required_minutes }} นาที</flux:table.cell>
                        <flux:table.cell>{{ $record->ended_at ? \App\Support\Duration::format($record->started_at->diffInMinutes($record->ended_at)) : '-' }}</flux:table.cell>
                        <flux:table.cell><flux:badge :color="$record->status->color()">{{ $record->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $record->starter->name }} / {{ $record->finisher?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell><x-record-actions :record="$record" type="wash_load" :can-correct="$canCorrect && $record->hold_temp_c !== null" /></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="9">ไม่มีข้อมูลในช่วงนี้</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        @endif
    </flux:table>
    <x-per-page />

    @if ($canCorrect)
        <livewire:correct-record />
    @endif
</div>
