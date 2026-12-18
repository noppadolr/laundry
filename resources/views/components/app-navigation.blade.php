<flux:sidebar.nav>
    @foreach (\App\Support\Navigation::for(auth()->user()) as $heading => $items)
        <flux:sidebar.group :heading="$heading" class="grid">
            @foreach ($items as $item)
                <flux:sidebar.item :icon="$item['icon']" :href="route($item['route'])" :current="request()->routeIs($item['route'])" wire:navigate>
                    {{ $item['label'] }}
                </flux:sidebar.item>
            @endforeach
        </flux:sidebar.group>
    @endforeach
</flux:sidebar.nav>
