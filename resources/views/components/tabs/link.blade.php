@blaze

@props([
    'active' => false,
    'danger' => false,
])

<a
    @if ($active) aria-current="page" @endif
    {{
        $attributes->class([
            'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-[calc(var(--radius-xl)-(--spacing(1)))] px-2 py-1.5 text-sm font-medium transition-colors sm:px-3',
            'bg-zinc-50 text-red-600 dark:bg-zinc-800 dark:text-red-400' => $active && $danger,
            'bg-zinc-50 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50' => $active && ! $danger,
            'text-zinc-600 hover:text-red-600 dark:text-zinc-300 dark:hover:text-red-400' => ! $active && $danger,
            'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-50' => ! $active && ! $danger,
        ])
    }}
>
    {{ $slot }}
</a>
