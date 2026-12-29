<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    interface Props extends HTMLButtonAttributes {
        children?: Snippet;
    }

    let {
        type = 'button',
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<button
    {type}
    class={`relative z-20 inline-flex cursor-pointer items-center justify-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap ${className}`}
    {...rest}
>
    {@render children?.()}
</button>
