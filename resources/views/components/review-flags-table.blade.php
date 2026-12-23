@props(['flags', 'actions' => false])

<flux:table :paginate="$flags">
    <flux:table.columns>
        <flux:table.column>รายการ</flux:table.column>
        <flux:table.column>เหตุผล</flux:table.column>
        <flux:table.column>รายละเอียด</flux:table.column>
        <flux:table.column>พบเมื่อ</flux:table.column>
        <flux:table.column></flux:table.column>
    </flux:table.columns>
    <flux:table.rows>
        @forelse ($flags as $flag)
            <flux:table.row wire:key="flag-{{ $flag->id }}">
                <flux:table.cell>{{ \App\Support\RecordSummary::describe($flag->reviewable) }}</flux:table.cell>
                <flux:table.cell>
                    <flux:badge :color="$flag->is_urgent ? 'red' : 'amber'">{{ $flag->is_urgent ? 'ด่วน: ' : '' }}{{ $flag->reason->label() }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell class="whitespace-normal">{{ $flag->detail }}</flux:table.cell>
                <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($flag->created_at) }}</flux:table.cell>
                <flux:table.cell align="end">
                    @if ($flag->reviewed_at)
                        <flux:text>{{ $flag->reviewer?->name }} {{ \App\Support\ThaiDate::dateTime($flag->reviewed_at) }}</flux:text>
                        <flux:text>{{ $flag->review_note }}</flux:text>
                    @elseif ($actions)
                        @if ($flag->reviewable_type !== 'linen_request')
                            <flux:button wire:click="$dispatch('correct-record', { type: '{{ $flag->reviewable_type }}', id: {{ $flag->reviewable_id }} })" size="sm">แก้ไขข้อมูล</flux:button>
                        @endif
                        <flux:button wire:click="review({{ $flag->id }})" size="sm" variant="primary">ตรวจแล้ว</flux:button>
                    @endif
                </flux:table.cell>
            </flux:table.row>
        @empty
            <flux:table.row><flux:table.cell colspan="5">ไม่มีรายการ</flux:table.cell></flux:table.row>
        @endforelse
    </flux:table.rows>
</flux:table>
