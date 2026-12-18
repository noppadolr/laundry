<div class="mx-auto w-full max-w-xl">
    @if ($isWasher)
        <livewire:scan.wash-station :machine-id="$machineId" />
    @else
        <livewire:scan.dry-station :machine-id="$machineId" />
    @endif
</div>
