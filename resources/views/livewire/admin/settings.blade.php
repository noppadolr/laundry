<div class="space-y-8">
    <x-page-heading title="ค่าตั้ง" description="ทุกค่ามีวันที่เริ่มใช้ รายงานย้อนหลังจึงใช้ค่าของช่วงนั้น" />

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($current as $setting)
            <div class="flex items-end justify-between gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="setting-{{ $setting['key']->value }}">
                <div>
                    <flux:text>{{ $setting['key']->label() }}</flux:text>
                    <p class="text-3xl font-bold">{{ $setting['value'] }}</p>
                </div>
                <flux:button wire:click="edit('{{ $setting['key']->value }}')" size="sm">แก้ไข</flux:button>
            </div>
        @endforeach
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">ประวัติค่าตั้ง</flux:heading>
        <flux:table :paginate="$history">
            <flux:table.columns>
                <flux:table.column>เริ่มใช้</flux:table.column>
                <flux:table.column>รายการ</flux:table.column>
                <flux:table.column align="end">ค่า</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($history as $row)
                    <flux:table.row wire:key="history-{{ $row->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::date($row->effective_from) }}</flux:table.cell>
                        <flux:table.cell>{{ $row->key->label() }}</flux:table.cell>
                        <flux:table.cell align="end">{{ $row->value }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        <x-per-page />
    </section>

    <flux:modal wire:model="showForm" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="xl">{{ \App\Enums\SettingKey::tryFrom($key)?->label() }}</flux:heading>
            <flux:input wire:model="value" label="ค่า" type="number" step="0.01" />
            <x-thai-date-input wire:model="effectiveFrom" label="วันที่เริ่มใช้" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
