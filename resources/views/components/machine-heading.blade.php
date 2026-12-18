@props(['machine'])

<div class="flex items-start justify-between gap-4">
    <div>
        <flux:text>{{ $machine->type->label() }} พิกัด {{ $machine->capacity_kg }} กก.{{ $machine->capacity_verified ? '' : ' (รอตรวจป้ายเครื่อง)' }}</flux:text>
        <flux:heading size="xl" level="1">{{ $machine->name }}</flux:heading>
    </div>
    <flux:badge :color="$machine->status->color()" size="lg">{{ $machine->status->label() }}</flux:badge>
</div>

@unless ($machine->isActive())
    <flux:callout variant="danger" icon="no-symbol" heading="เริ่มงานใหม่ที่เครื่องนี้ไม่ได้" :text="'เหตุผล: '.($machine->status_reason ?? '-')" />
@endunless
