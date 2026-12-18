@use('App\Support\Figure')
@use('App\Enums\LinenType')
@props(['trend', 'total'])

@php
    $points = $trend->points;
    $count = count($points);
    $ticks = \App\Support\ChartScale::ticks(max(0, ...array_column($points, 'general'), ...array_column($points, 'infectious')));
    $top = max($ticks);
    $x = fn (int $index) => $count === 1 ? 50 : round($index / ($count - 1) * 100, 3);
    $y = fn (float $value) => round(100 - $value / $top * 100, 3);
    $series = [
        ['key' => 'general', 'label' => LinenType::General->label(), 'stroke' => 'stroke-linen-general', 'fill' => 'bg-linen-general'],
        ['key' => 'infectious', 'label' => LinenType::Infectious->label(), 'stroke' => 'stroke-linen-infectious', 'fill' => 'bg-linen-infectious'],
    ];
    $labelEvery = max(1, (int) ceil($count / 6));
@endphp

<section {{ $attributes->class('space-y-4') }} data-test="linen-trend">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="lg">แนวโน้มผ้าเปื้อนแยกประเภท</flux:heading>
            <flux:text>กก. {{ $trend->intervalLabel() }}</flux:text>
        </div>
        <x-linen-legend line />
    </div>

    @if ($total->soiledKg <= 0 || $count === 0)
        <flux:text>ไม่มีการรับผ้าในช่วงนี้</flux:text>
    @else
        <div x-data="trendChart({{ $count }})" tabindex="0" role="group" aria-label="กราฟแนวโน้มผ้าเปื้อนแยกประเภท ใช้ปุ่มลูกศรซ้ายขวาเพื่ออ่านค่า"
            class="relative rounded-lg pt-3 pe-6 pb-8 ps-14 outline-offset-4"
            x-on:keydown.arrow-right.prevent="step(1)" x-on:keydown.arrow-left.prevent="step(-1)" x-on:keydown.escape="active = null" x-on:blur="active = null">
            <div x-ref="plot" class="relative h-64 touch-pan-y" x-on:pointermove="point($event)" x-on:pointerdown="point($event)" x-on:pointerleave="active = null">
                @foreach ($ticks as $tick)
                    <div class="absolute inset-x-0 border-t border-zinc-200 dark:border-zinc-700" style="top: {{ $y($tick) }}%">
                        <span class="absolute end-full -translate-y-1/2 pe-2 text-xs text-zinc-500 tabular-nums dark:text-zinc-400">{{ Figure::number($tick, $top < 10 ? 1 : 0) }}</span>
                    </div>
                @endforeach

                @if ($count > 1)
                    <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                        @foreach ($series as $line)
                            <polyline class="{{ $line['stroke'] }}" fill="none" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"
                                points="{{ collect($points)->map(fn ($point, $index) => $x($index).','.$y($point[$line['key']]))->join(' ') }}" />
                        @endforeach
                    </svg>
                @endif

                <div x-show="active !== null" x-cloak class="absolute inset-y-0 w-px bg-zinc-400" x-bind:style="{ left: position(active) + '%' }"></div>

                @foreach ($points as $index => $point)
                    @foreach ($series as $line)
                        <span class="{{ $line['fill'] }} pointer-events-none absolute size-2.5 -translate-1/2 rounded-full ring-2 ring-white dark:ring-zinc-800"
                            style="left: {{ $x($index) }}%; top: {{ $y($point[$line['key']]) }}%"
                            @unless ($index === $count - 1) x-show="active === {{ $index }}" x-cloak @endunless></span>
                    @endforeach

                    @if (($count - 1 - $index) % $labelEvery === 0)
                        <span class="absolute top-full -translate-x-1/2 pt-2 text-xs whitespace-nowrap text-zinc-500 dark:text-zinc-400" style="left: {{ $x($index) }}%">{{ $point['label'] }}</span>
                    @endif

                    <div x-show="active === {{ $index }}" x-cloak role="status"
                        @class(['pointer-events-none absolute top-0 z-10 w-max max-w-64 rounded-lg border border-zinc-200 bg-white p-3 text-sm text-zinc-600 shadow-lg dark:border-zinc-600 dark:bg-zinc-700 dark:text-zinc-300', 'ms-3' => $x($index) < 50, '-translate-x-full -ms-3' => $x($index) >= 50])
                        style="left: {{ $x($index) }}%">
                        <p class="mb-1">{{ $point['period'] }}</p>
                        @foreach ($series as $line)
                            <p class="flex items-center gap-2">
                                <span class="{{ $line['fill'] }} h-0.5 w-3" aria-hidden="true"></span>
                                <strong class="text-zinc-900 dark:text-white">{{ Figure::number($point[$line['key']]) }} กก.</strong>
                                {{ $line['label'] }}
                            </p>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <details>
            <summary class="cursor-pointer text-sm text-zinc-600 dark:text-zinc-300">ดูเป็นตาราง</summary>
            <flux:table class="mt-2">
                <flux:table.columns>
                    <flux:table.column>ช่วง</flux:table.column>
                    <flux:table.column align="end">ผ้าทั่วไป (กก.)</flux:table.column>
                    <flux:table.column align="end">ผ้าติดเชื้อ (กก.)</flux:table.column>
                    <flux:table.column align="end">รวม (กก.)</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($points as $point)
                        <flux:table.row>
                            <flux:table.cell>{{ $point['period'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($point['general']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($point['infectious']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ Figure::number($point['general'] + $point['infectious']) }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </details>
    @endif
</section>
