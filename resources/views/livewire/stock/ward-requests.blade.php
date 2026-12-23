<div class="mx-auto w-full max-w-3xl space-y-6" wire:poll.30s>
    <x-page-heading title="ขอเบิกผ้า" :description="$orgUnit?->name" />

    @if (! $orgUnit)
        <flux:callout variant="danger" icon="no-symbol" heading="บัญชีนี้ยังไม่ได้ผูกกับหอผู้ป่วย" text="กรุณาติดต่อผู้ดูแลระบบ" />
    @elseif (! $orgUnit->is_active)
        <flux:callout variant="danger" icon="no-symbol" heading="หอผู้ป่วยนี้ถูกปิดใช้งาน" text="ขอเบิกผ้าไม่ได้ กรุณาติดต่อผู้ดูแลระบบ" />
    @else
        <form wire:submit="save" class="space-y-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:input wire:model="kg" label="น้ำหนักผ้าที่ขอ (กก.)" :description="$orgUnit->par_kg ? 'par ของหอนี้ '.$orgUnit->par_kg.' กก./วัน' : null" type="number" inputmode="decimal" step="0.01" min="0" autocomplete="off" class:input="h-16! text-2xl!" />
            <flux:textarea wire:model="note" label="หมายเหตุ (ถ้ามี)" placeholder="เช่น ชนิดผ้าที่ต้องการ ห้ามใส่ชื่อหรือ HN ผู้ป่วย" rows="2" />
            <flux:button type="submit" variant="primary" class="h-14! w-full text-lg!">ส่งใบขอ</flux:button>
        </form>
    @endif

    <section class="space-y-4">
        <flux:heading size="lg">ใบขอของหอ</flux:heading>
        @forelse ($requests as $request)
            <div wire:key="request-{{ $request->id }}" class="space-y-3 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:text>{{ \App\Support\ThaiDate::dateTime($request->requested_at) }} โดย {{ $request->requester->name }}</flux:text>
                    <flux:badge :color="$request->status->color()">{{ $request->status->label() }}</flux:badge>
                </div>
                <p class="text-lg">ขอ <strong>{{ $request->requested_kg }}</strong> กก. @if ($request->issued_kg !== null) จ่าย <strong>{{ $request->issued_kg }}</strong> กก. @endif</p>
                @if ($request->note)
                    <flux:text>{{ $request->note }}</flux:text>
                @endif
                @if ($request->status === \App\Enums\LinenRequestStatus::Issued)
                    <flux:button wire:click="confirmReceipt({{ $request->id }})" variant="primary" class="h-12! w-full">ยืนยันว่าได้รับผ้าแล้ว</flux:button>
                @elseif ($request->status === \App\Enums\LinenRequestStatus::Pending)
                    <flux:button wire:click="confirmCancel({{ $request->id }})" class="h-12! w-full">ยกเลิกใบขอ</flux:button>
                @endif
            </div>
        @empty
            <flux:text>ยังไม่มีใบขอ</flux:text>
        @endforelse
        <flux:pagination :paginator="$requests" />
        <x-per-page />
    </section>

    <x-cancel-modal heading="ยกเลิกใบขอ" text="งานซักฟอกจะไม่เห็นใบขอนี้ในรายการรอจ่าย" />
    <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
</div>
