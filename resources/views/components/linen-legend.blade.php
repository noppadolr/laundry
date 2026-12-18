@props(['line' => false])

<ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm text-zinc-600 dark:text-zinc-300">
    @foreach ([[\App\Enums\LinenType::General, 'bg-linen-general'], [\App\Enums\LinenType::Infectious, 'bg-linen-infectious']] as [$type, $color])
        <li class="flex items-center gap-2">
            <span @class([$color, 'h-0.5 w-4' => $line, 'size-3 rounded-sm' => ! $line]) aria-hidden="true"></span>
            {{ $type->label() }}
        </li>
    @endforeach
</ul>
