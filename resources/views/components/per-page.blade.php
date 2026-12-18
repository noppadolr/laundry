<div class="flex items-center gap-2">
    <flux:text>แสดงหน้าละ</flux:text>
    <flux:select wire:model.live="perPage" size="sm" class="w-20!" aria-label="จำนวนต่อหน้า">
        @foreach ([10, 25, 50, 100] as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </flux:select>
    <flux:text>รายการ</flux:text>
</div>
