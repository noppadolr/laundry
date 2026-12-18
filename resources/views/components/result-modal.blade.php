@props(['success' => true, 'title' => '', 'message' => ''])

<flux:modal wire:model="showResult" class="w-full max-w-md">
    <div class="space-y-6 text-center" data-test="result-modal" role="{{ $success ? 'status' : 'alert' }}">
        @if ($success)
            <flux:icon.check-circle class="mx-auto size-20 text-green-600" />
        @else
            <flux:icon.x-circle class="mx-auto size-20 text-red-600" />
        @endif

        <div class="space-y-2">
            <flux:heading size="xl">{{ $title }}</flux:heading>
            <flux:text class="text-base">{{ $message }}</flux:text>
        </div>

        <flux:modal.close>
            <flux:button variant="primary" class="h-14! w-full text-lg!">ตกลง</flux:button>
        </flux:modal.close>
    </div>
</flux:modal>
