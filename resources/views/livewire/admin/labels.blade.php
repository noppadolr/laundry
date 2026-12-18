<div class="space-y-6">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
    </style>

    <div class="space-y-6 print:hidden">
        <x-page-heading title="พิมพ์ป้าย QR" description="กระดาษ A4 หน้าละ 6 ป้าย">
            <flux:select wire:model.live="show" label="แสดง" class="w-44!">
                <option value="machines">เครื่อง</option>
                <option value="units">หอผู้ป่วย</option>
            </flux:select>
            <flux:button x-on:click="window.print()" variant="primary" icon="printer">พิมพ์</flux:button>
        </x-page-heading>

        @if ($hasLocalUrl)
            <flux:callout variant="danger" icon="exclamation-triangle" heading="ยังไม่ควรพิมพ์ใช้จริง" :text="'QR ชี้ไปที่ '.config('app.url').' ซึ่งมือถือเปิดไม่ได้ กรุณาตั้ง APP_URL เป็นที่อยู่จริงของโรงพยาบาลก่อน'" />
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-2 print:gap-0">
        @forelse ($labels as $label)
            <div class="flex flex-col items-center gap-2 rounded-xl border border-zinc-300 bg-white p-4 text-center text-black print:h-[88mm] print:break-inside-avoid print:justify-center print:rounded-none" wire:key="label-{{ $label['type'] }}-{{ $label['id'] }}">
                <p class="text-3xl font-bold">{{ $label['code'] }}</p>
                <div class="[&_svg]:size-44">{!! $label['svg'] !!}</div>
                <p class="text-xl font-semibold">{{ $label['name'] }}</p>
                <flux:button wire:click="confirmRegenerate('{{ $label['type'] }}', {{ $label['id'] }})" size="sm" class="print:hidden">ป้ายหาย ออก QR ใหม่</flux:button>
            </div>
        @empty
            <flux:text>ยังไม่มีรายการ</flux:text>
        @endforelse
    </div>

    <flux:modal wire:model="showRegenerate" class="w-full max-w-md print:hidden">
        <div class="space-y-5">
            <flux:heading size="xl">ออก QR ใหม่</flux:heading>
            <flux:text>ป้ายเดิมจะใช้ไม่ได้ทันที ต้องพิมพ์ป้ายใหม่ไปติดแทน</flux:text>
            <flux:button wire:click="regenerate" variant="danger" class="h-12! w-full">ออก QR ใหม่</flux:button>
        </div>
    </flux:modal>

    <div class="print:hidden">
        <x-result-modal :success="$resultIsSuccess" :title="$resultTitle" :message="$resultMessage" />
    </div>
</div>
