<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => 'ภาพรวมงานซักฟอก'])
        <meta name="robots" content="noindex" />
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-800 dark:text-white">
        <header class="sticky top-0 z-20 border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
                        <x-app-logo-icon class="size-5" />
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="font-semibold">งานซักฟอก</p>
                        <p class="text-sm text-zinc-600 dark:text-zinc-300">โรงพยาบาลสันทราย</p>
                    </div>
                </div>
                <flux:button variant="primary" :href="route('login')" icon="arrow-right-end-on-rectangle" class="h-11! shrink-0">เข้าสู่ระบบ</flux:button>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-10 px-4 py-8 sm:px-6 sm:py-10">
            {!! $summary !!}
        </main>

        @livewireScripts
        @fluxScripts
    </body>
</html>
