<div class="space-y-6" wire:poll.30s>
    <x-page-heading title="จ่ายผ้า" :description="'ผ้าในคลังตามระบบ '.\App\Support\Figure::number($balance).' กก.'" />

    <x-zone-warning :issue="$zoneIssue" />

    <section class="space-y-4">
        <flux:heading size="lg">รอจ่าย ({{ $pending->count() }})</flux:heading>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($pending as $request)
                <div wire:key="pending-{{ $request->id }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">{{ $request->orgUnit->name }}</flux:heading>
                        <flux:text>{{ \App\Support\ThaiDate::dateTime($request->requested_at) }} โดย {{ $request->requester->name }}</flux:text>
                    </div>
                    <p class="text-3xl font-bold">{{ $request->requested_kg }} <span class="text-base font-normal">กก.</span></p>
                    @if ($request->orgUnit->par_kg)
                        <div class="flex items-center gap-2">
                            <flux:text>par {{ $request->orgUnit->par_kg }} กก./วัน</flux:text>
                            @if ($request->requested_kg > $request->orgUnit->par_kg)
                                <flux:badge color="amber">ขอเกิน par</flux:badge>
                            @endif
                        </div>
                    @endif
                    @if ($request->note)
                        <flux:text>{{ $request->note }}</flux:text>
                    @endif
                    <div class="mt-auto grid grid-cols-3 gap-3">
                        <flux:button wire:click="confirmCancel({{ $request->id }})" class="h-14!">ยกเลิก</flux:button>
                        <flux:button wire:click="open({{ $request->id }})" variant="primary" class="col-span-2 h-14! text-lg!">จ่ายผ้า</flux:button>
                    </div>
                </div>
            @empty
                <flux:text>ไม่มีใบขอรอจ่าย</flux:text>
            @endforelse
        </div>
    </section>

    <section class="space-y-4">
        <flux:heading size="lg">จ่ายแล้ว</flux:heading>
        <flux:table :paginate="$issued">
            <flux:table.columns>
                @foreach (['เวลาจ่าย', 'หอผู้ป่วย', 'ขอ (กก.)', 'จ่าย (กก.)', 'ผู้จ่าย', 'สถานะ', 'ผู้รับ'] as $column)
                    <flux:table.column>{{ $column }}</flux:table.column>
                @endforeach
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($issued as $request)
                    <flux:table.row wire:key="issued-{{ $request->id }}">
                        <flux:table.cell>{{ \App\Support\ThaiDate::dateTime($request->issued_at) }}</flux:table.cell>
                        <flux:table.cell>{{ $request->orgUnit->name }}</flux:table.cell>
                        <flux:table.cell>{{ $request->requested_kg }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $request->issued_kg }}</flux:table.cell>
                        <flux:table.cell>{{ $request->issuer?->name }}</flux:table.cell>
                        <flux:table.cell><flux:badge :color="$request->status->color()">{{ $request->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $request->receiver?->name ?? '-' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="7">ยังไม่มีการจ่ายผ้า</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
        <x-per-page />
    </section>

    <flux:modal wire:model="showIssue" class="w-full max-w-md">
        <form wire:submit="issue" class="space-y-6">
            <div>
                <flux:heading size="xl">จ่ายผ้าให้ {{ $selected?->orgUnit->name }}</flux:heading>
                <flux:text class="text-base">หอขอ {{ $selected?->requested_kg }} กก.</flux:text>
            </div>
            <flux:input wire:model="kg" label="น้ำหนักที่จ่ายจริง (กก.)" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" class:input="h-16! text-2xl!" />
            <flux:button type="submit" variant="primary" class="h-14! w-full text-lg!">ยืนยันจ่ายผ้า</flux:button>
        </form>
    </flux:modal>

    <x-cancel-modal :heading="'ยกเลิกใบขอของ '.$selected?->orgUnit->name" text="หอผู้ป่วยจะเห็นว่าใบขอถูกยกเลิก" />
    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
