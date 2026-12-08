@props(['cols' => 3])

@php
    $gridColsClass = match ((int) $cols) {
        2 => 'grid-cols-2',
        4 => 'grid-cols-4',
        default => 'grid-cols-3',
    };
@endphp

<nav {{
    $attributes->merge([
        'class' => "relative z-0 inline-grid w-full select-none {$gridColsClass} items-center justify-center gap-1 rounded-xl bg-zinc-300/50 p-1 text-zinc-500 dark:bg-zinc-500/30 dark:text-zinc-50",
    ])
}}>
    {{ $slot }}
</nav>
