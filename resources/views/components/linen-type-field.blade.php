@props(['model' => 'linenType'])

<flux:radio.group :wire:model.live="$model" label="ประเภทผ้า" variant="cards">
    @foreach (\App\Enums\LinenType::cases() as $type)
        <flux:radio :value="$type->value" :label="$type->label()" class="py-5! text-lg!" wire:key="linen-{{ $type->value }}" />
    @endforeach
</flux:radio.group>
