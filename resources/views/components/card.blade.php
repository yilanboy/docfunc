@blaze

@props([
    'as' => 'div',
    'danger' => false,
])

@php
    $cardAttributes = $attributes->class([
        'rounded-2xl border bg-zinc-50/95 dark:bg-zinc-800/95',
        'border-red-300 dark:border-red-900/60' => $danger,
        'border-zinc-300 dark:border-zinc-700/70' => ! $danger,
    ]);
@endphp

@if ($as === 'section')
    <section {{ $cardAttributes }}>
        {{ $slot }}
    </section>
@else
    <div {{ $cardAttributes }}>
        {{ $slot }}
    </div>
@endif
