<div class="space-y-6">
    <x-page-heading title="ลงเวร" :description="'รวม '.$totalHours.' ชั่วโมงงาน'">
        <flux:input wire:model.live="date" type="date" label="วันที่" class="w-44!" />
        <flux:button wire:click="confirmCopy" icon="document-duplicate">คัดลอกจากวันก่อน</flux:button>
        <flux:button wire:click="add" variant="primary" icon="plus">เพิ่มคน</flux:button>
    </x-page-heading>

    <flux:table :paginate="$attendances">
        <flux:table.columns>
            <flux:table.column>ชื่อ</flux:table.column>
            <flux:table.column>เวร</flux:table.column>
            <flux:table.column>เขต</flux:table.column>
            <flux:table.column align="end">ชม.ปกติ</flux:table.column>
            <flux:table.column align="end">OT</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($attendances as $attendance)
                <flux:table.row wire:key="attendance-{{ $attendance->id }}">
                    <flux:table.cell>{{ $attendance->user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $attendance->shift->name }} {{ $attendance->shift->timeRange() }}</flux:table.cell>
                    <flux:table.cell><flux:badge :color="$attendance->zone === \App\Enums\Zone::Dirty ? 'amber' : 'sky'">{{ $attendance->zone->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end">{{ $attendance->regular_hours }}</flux:table.cell>
                    <flux:table.cell align="end">{{ $attendance->ot_hours }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button wire:click="edit({{ $attendance->id }})" size="sm" variant="ghost" icon="pencil-square" aria-label="แก้ไข" />
                        <flux:button wire:click="confirmDelete({{ $attendance->id }})" size="sm" variant="ghost" icon="trash" aria-label="นำออก" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="6">ยังไม่มีการลงเวรในวันนี้ ผลผลิตของวันนี้จะคำนวณไม่ครบ</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
    <x-per-page />

    <flux:modal wire:model="showForm" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ $attendanceId ? 'แก้ไขเวร' : 'เพิ่มคนเข้าเวร' }}</flux:heading>
            <flux:select wire:model="userId" label="ชื่อ">
                <option value="">เลือกคน</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" wire:key="user-{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model="shiftId" label="เวร">
                <option value="">เลือกเวร</option>
                @foreach ($shifts as $shift)
                    <option value="{{ $shift->id }}" wire:key="shift-{{ $shift->id }}">{{ $shift->name }} {{ $shift->timeRange() }}</option>
                @endforeach
            </flux:select>
            <flux:radio.group wire:model="zone" label="เขต" variant="cards">
                @foreach (\App\Enums\Zone::cases() as $option)
                    <flux:radio :value="$option->value" :label="$option->label()" />
                @endforeach
            </flux:radio.group>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="regularHours" label="ชั่วโมงปกติ" type="number" step="0.25" inputmode="decimal" />
                <flux:input wire:model="otHours" label="ชั่วโมง OT" type="number" step="0.25" inputmode="decimal" />
            </div>
            @if ($isPast)
                <flux:textarea wire:model="reason" label="เหตุผลที่แก้ย้อนหลัง" rows="2" />
            @endif
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    @foreach ([['showDelete', 'delete', 'นำออกจากเวร', 'รายการเวรนี้จะถูกนำออก โดยเก็บค่าเดิมไว้ในบันทึกการแก้ไข', 'danger'], ['showCopy', 'copy', 'คัดลอกจากวันก่อน', 'คัดลอกวันล่าสุดที่มีการลงเวร คนที่ลงเวรเดียวกันแล้วจะไม่ถูกเพิ่มซ้ำ', 'primary']] as [$model, $action, $heading, $text, $variant])
        <flux:modal wire:model="{{ $model }}" class="w-full max-w-md" wire:key="modal-{{ $model }}">
            <form wire:submit="{{ $action }}" class="space-y-5">
                <flux:heading size="xl">{{ $heading }}</flux:heading>
                <flux:text>{{ $text }}</flux:text>
                @if ($isPast)
                    <flux:textarea wire:model="reason" label="เหตุผลที่แก้ย้อนหลัง" rows="2" />
                @endif
                <flux:button type="submit" :variant="$variant" class="h-12! w-full">ยืนยัน</flux:button>
            </form>
        </flux:modal>
    @endforeach

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
