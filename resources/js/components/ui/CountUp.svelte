<script lang="ts">
    import { cubicOut } from 'svelte/easing';
    import { prefersReducedMotion, Tween } from 'svelte/motion';

    interface Props {
        value: number;
    }

    let { value }: Props = $props();

    const tween = new Tween(0, {
        easing: cubicOut,
    });

    $effect(() => {
        void tween.set(value, {
            duration: prefersReducedMotion.current ? 0 : 800,
        });
    });

    const formatted = $derived.by(() => {
        const current = Math.round(tween.current);
        if (current >= 1000) {
            return `${(current / 1000).toFixed(1).replace(/\.0$/, '')}k`;
        }

        return String(current);
    });
</script>

<span
    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
>
    {formatted}
</span>
