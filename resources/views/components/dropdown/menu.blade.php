<div {{ $attributes->merge(['class' => 'mt-2 w-48 rounded-xl border border-zinc-200/80 bg-zinc-50/95 p-2 shadow-lg dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-50', 'role' => 'menu']) }}>
    {{ $slot }}
</div>
