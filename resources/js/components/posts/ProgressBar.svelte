<script lang="ts">
    import { untrack } from 'svelte';

    interface Props {
        target: HTMLElement | undefined;
    }

    let { target }: Props = $props();

    let progress = $state(0);

    function updateProgress(): void {
        if (!target) {
            return;
        }

        const rect = target.getBoundingClientRect();
        if (rect.height <= 0) {
            return;
        }

        const scrollable = rect.height - document.documentElement.clientHeight;
        const raw = scrollable > 0 ? (-rect.top / scrollable) * 100 : 100;
        progress = Math.max(0, Math.min(100, Math.floor(raw) || 0));
    }

    $effect(() => {
        const section = target;
        if (!section) {
            return;
        }

        const observer = new ResizeObserver(updateProgress);
        observer.observe(section);
        untrack(updateProgress);

        return () => observer.disconnect();
    });
</script>

<svelte:window onscroll={updateProgress} onresize={updateProgress} />

<span
    class="fixed top-0 left-0 z-20 h-[3px] bg-linear-to-r from-green-500 via-emerald-500 to-teal-500 transition-all duration-300 ease-out dark:from-indigo-500 dark:via-violet-500 dark:to-purple-500"
    style={`width: ${progress}%`}
    role="progressbar"
    aria-valuenow={progress}
    aria-valuemin="0"
    aria-valuemax="100"
    aria-label="Reading progress"
></span>
