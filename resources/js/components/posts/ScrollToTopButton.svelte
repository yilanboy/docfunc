<script lang="ts">
    import { ArrowUp } from '@lucide/svelte';

    interface Props {
        element?: HTMLButtonElement;
    }

    let { element = $bindable() }: Props = $props();
</script>

<button
    bind:this={element}
    class="dark:bg-lividus-600 fixed right-7 bottom-7 z-10 hidden h-16 w-16 cursor-pointer rounded-full bg-emerald-500 text-zinc-50 transition duration-150 ease-in hover:scale-110"
    id="scroll-to-top-btn"
    type="button"
    title="Go to top"
    aria-label="Go to top"
>
    <span class="m-auto text-3xl font-bold">
        <ArrowUp class="size-8" aria-hidden="true" />
    </span>
</button>
