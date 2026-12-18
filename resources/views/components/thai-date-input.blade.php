@props(['label'])

@php($model = $attributes->wire('model'))

<flux:field :attributes="$attributes->only('class')">
    <flux:label>{{ $label }}</flux:label>

    <div wire:ignore x-data="thaiDateInput(@entangle($model))" data-flux-control data-test="thai-date-{{ $model->value() }}">
        <flux:button type="button" x-on:click="open" icon:trailing="calendar-days" class="w-full justify-between!" :aria-label="$label" aria-haspopup="dialog">
            <span x-text="text"></span>
        </flux:button>

        <div popover x-ref="panel" role="dialog" aria-label="{{ $label }}" class="m-auto w-80 rounded-xl border border-zinc-200 bg-white p-4 text-zinc-800 shadow-lg dark:border-zinc-600 dark:bg-zinc-800 dark:text-white">
            <div class="mb-3 flex items-center gap-2">
                <flux:button type="button" x-on:click="move(-1)" icon="chevron-left" variant="ghost" aria-label="เดือนก่อน" />
                <span class="grow text-center font-semibold" x-text="months[month - 1]" aria-live="polite"></span>
                <select x-model.number="year" class="rounded-lg border border-zinc-200 bg-white px-2 py-2 dark:border-zinc-600 dark:bg-zinc-700" aria-label="ปี พ.ศ.">
                    <template x-for="option in years" :key="option">
                        <option :value="option" x-text="option + 543" :selected="option === year"></option>
                    </template>
                </select>
                <flux:button type="button" x-on:click="move(1)" icon="chevron-right" variant="ghost" aria-label="เดือนถัดไป" />
            </div>

            <div class="grid grid-cols-7 text-center">
                @foreach (['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'] as $weekday)
                    <span class="py-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $weekday }}</span>
                @endforeach
                <template x-for="blank in blanks" :key="'blank-' + blank"><span></span></template>
                <template x-for="day in days" :key="day">
                    <button type="button" x-on:click="pick(day)" x-text="day" :aria-pressed="iso(day) === value"
                        class="h-10 rounded-lg hover:bg-zinc-100 aria-pressed:bg-zinc-800 aria-pressed:text-white dark:hover:bg-zinc-700 dark:aria-pressed:bg-white dark:aria-pressed:text-zinc-800"></button>
                </template>
            </div>
        </div>
    </div>

    <flux:error :name="$model->value()" />
</flux:field>
