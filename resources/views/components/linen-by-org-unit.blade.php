@use('App\Support\Figure')
@props(['orgUnits'])

@php($highest = $orgUnits === [] ? 1 : max(array_column($orgUnits, 'total')))

<section {{ $attributes->class('space-y-4') }} data-test="linen-by-org-unit">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="lg">ผ้าเปื้อนแยกหอผู้ป่วย</flux:heading>
            <flux:text>กก. รวมทั้งช่วงที่เลือก เฉพาะหอผู้ป่วยที่มีการส่งผ้า</flux:text>
        </div>
        <x-linen-legend />
    </div>

    @if ($orgUnits === [])
        <flux:text>ไม่มีการรับผ้าในช่วงนี้</flux:text>
    @else
        <ul class="space-y-1">
            @foreach ($orgUnits as $unit)
                <li tabindex="0" class="group relative grid grid-cols-[minmax(0,7rem)_minmax(0,1fr)] items-center gap-3 rounded-md py-1.5 hover:bg-zinc-50 sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)] dark:hover:bg-zinc-700/50" wire:key="org-unit-{{ $unit['code'] }}">
                    <span class="truncate text-sm">{{ $unit['name'] }}</span>
                    <div class="flex items-center gap-2 pe-20">
                        <div class="flex h-5 shrink-0 gap-0.5" style="width: {{ round($unit['total'] / $highest * 100, 2) }}%">
                            @if ($unit['general'] > 0)
                                <span @class(['bg-linen-general min-w-px', 'rounded-e' => $unit['infectious'] <= 0]) style="flex: {{ $unit['general'] }} 1 0"></span>
                            @endif
                            @if ($unit['infectious'] > 0)
                                <span class="min-w-px rounded-e bg-linen-infectious" style="flex: {{ $unit['infectious'] }} 1 0"></span>
                            @endif
                        </div>
                        <span class="text-sm font-semibold tabular-nums">{{ Figure::number($unit['total']) }}</span>
                    </div>
                    <div class="pointer-events-none absolute start-28 top-full z-10 hidden w-max max-w-64 rounded-lg border border-zinc-200 bg-white p-3 text-sm text-zinc-600 shadow-lg group-hover:block group-focus:block sm:start-56 dark:border-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                        <p class="mb-1">{{ $unit['name'] }} · {{ Figure::percent($unit['share']) }} ของทั้งหมด</p>
                        <p class="flex items-center gap-2"><span class="h-0.5 w-3 bg-linen-general" aria-hidden="true"></span><strong class="text-zinc-900 dark:text-white">{{ Figure::number($unit['general']) }} กก.</strong> ผ้าทั่วไป</p>
                        <p class="flex items-center gap-2"><span class="h-0.5 w-3 bg-linen-infectious" aria-hidden="true"></span><strong class="text-zinc-900 dark:text-white">{{ Figure::number($unit['infectious']) }} กก.</strong> ผ้าติดเชื้อ</p>
                    </div>
                </li>
            @endforeach
        </ul>

        <details>
            <summary class="cursor-pointer text-sm text-zinc-600 dark:text-zinc-300">ดูเป็นตาราง</summary>
            <flux:table class="mt-2">
                <flux:table.columns>
                    <flux:table.column>หอผู้ป่วย</flux:table.column>
                    <flux:table.column align="end">ผ้าทั่วไป (กก.)</flux:table.column>
                    <flux:table.column align="end">ผ้าติดเชื้อ (กก.)</flux:table.column>
                    <flux:table.column align="end">รวม (กก.)</flux:table.column>
                    <flux:table.column align="end">สัดส่วน</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($orgUnits as $unit)
                        <flux:table.row>
                            <flux:table.cell>{{ $unit['code'] }} {{ $unit['name'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($unit['general']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($unit['infectious']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($unit['total']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::percent($unit['share']) }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </details>
    @endif
</section>
