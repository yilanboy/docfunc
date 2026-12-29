<script lang="ts">
    interface Props {
        element?: HTMLSpanElement;
    }

    let { element = $bindable() }: Props = $props();
</script>

<span
    bind:this={element}
    class="fixed top-0 left-0 z-20 h-[3px] w-0 bg-linear-to-r from-green-500 via-emerald-500 to-teal-500 transition-all duration-300 ease-out dark:from-indigo-500 dark:via-violet-500 dark:to-purple-500"
    role="progressbar"
    aria-valuenow="0"
    aria-valuemin="0"
    aria-valuemax="100"
    aria-label="Reading progress"
></span>
