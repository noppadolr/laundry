<div class="space-y-8" wire:poll.15s>
    <x-page-heading title="กระดานเครื่อง" :description="'อัปเดตอัตโนมัติ ล่าสุด '.now()->format('H:i:s').' น.'" />

    @foreach ($groups as $type => $machines)
        <section class="space-y-4" wire:key="group-{{ $type }}">
            <flux:heading size="lg">{{ $types::from($type)->label() }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($machines as $machine)
                    @php($load = $machine->runningWashLoad ?? $machine->runningDryLoad)
                    <div @class([
                        'flex flex-col gap-3 rounded-xl border-2 p-4',
                        'border-red-400 bg-red-50 dark:bg-red-950/30' => ! $load && ($machine->heldWashLoad || $machine->status === \App\Enums\MachineStatus::Down),
                        'border-blue-400 bg-blue-50 dark:bg-blue-950/30' => $load,
                        'border-zinc-200 dark:border-zinc-700' => ! $load && ! $machine->heldWashLoad && $machine->status !== \App\Enums\MachineStatus::Down,
                    ]) wire:key="machine-{{ $machine->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('scan.machine', $machine->qr_token) }}" wire:navigate class="text-2xl font-bold hover:underline">{{ $machine->code }}</a>
                            @if ($canChangeStatus)
                                <flux:button wire:click="editStatus({{ $machine->id }})" size="sm" variant="ghost" icon="wrench-screwdriver" :aria-label="'เปลี่ยนสถานะ '.$machine->code" />
                            @endif
                        </div>

                        <div class="grow space-y-1">
                            @if ($load)
                                <p class="text-lg font-semibold">{{ $machine->runningWashLoad ? 'กำลังซัก' : 'กำลังอบ' }}</p>
                                <flux:text>ผ่านไป {{ \App\Support\Duration::since($load->started_at) }}</flux:text>
                            @elseif ($machine->heldWashLoad)
                                <p class="text-lg font-semibold text-red-700 dark:text-red-300">ไม่ผ่าน ต้องซักซ้ำ</p>
                                <flux:text>รอมา {{ \App\Support\Duration::since($machine->heldWashLoad->ended_at) }}</flux:text>
                            @elseif ($machine->isActive())
                                <p class="text-lg font-semibold">ว่าง</p>
                                <flux:text>พิกัด {{ $machine->capacity_kg }} กก.</flux:text>
                            @endif

                            @unless ($machine->isActive())
                                <p class="font-semibold">{{ $machine->status->label() }}</p>
                                <flux:text>{{ $machine->status_reason }}</flux:text>
                            @endunless
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="space-y-4">
        <flux:heading size="lg">งานรออบ ({{ $waiting->count() }})</flux:heading>
        @forelse ($waiting as $washLoad)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 py-3 dark:border-zinc-700" wire:key="waiting-{{ $washLoad->id }}">
                <span class="font-semibold">{{ $washLoad->machine->code }} {{ $washLoad->linen_type->label() }} {{ $washLoad->load_kg }} กก.</span>
                <flux:text>รอมา {{ \App\Support\Duration::since($washLoad->ended_at) }}</flux:text>
            </div>
        @empty
            <flux:text>ไม่มีผ้ารออบ</flux:text>
        @endforelse
    </section>

    <flux:modal wire:model="showStatusForm" class="w-full max-w-md">
        <form wire:submit="saveStatus" class="space-y-6">
            <flux:heading size="xl">เปลี่ยนสถานะเครื่อง</flux:heading>
            <flux:select wire:model="status" label="สถานะ">
                @foreach (\App\Enums\MachineStatus::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="reason" label="เหตุผล" description="ต้องใส่เมื่อหยุดใช้เครื่อง" />
            <flux:button type="submit" variant="primary" class="h-12! w-full">บันทึก</flux:button>
        </form>
    </flux:modal>

    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
