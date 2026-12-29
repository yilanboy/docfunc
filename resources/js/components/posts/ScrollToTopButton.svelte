<script lang="ts">
    import { ArrowUp } from '@lucide/svelte';
    import { onMount } from 'svelte';
    import { cn } from '@/lib/utils';

    let visible = $state(false);
    let dockedToFooter = $state(false);

    onMount(() => {
        const header = document.getElementById('header');
        const footer = document.getElementById('footer');

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.target === header) {
                        visible = !entry.isIntersecting;
                    } else if (entry.target === footer) {
                        dockedToFooter = entry.isIntersecting;
                    }
                }
            },
            { threshold: [0] },
        );

        if (header) {
            observer.observe(header);
        }
        if (footer) {
            observer.observe(footer);
        }

        return () => observer.disconnect();
    });

    function scrollToTop(): void {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
</script>

<button
    class={cn(
        'dark:bg-lividus-600 right-7 z-10 hidden h-16 w-16 cursor-pointer rounded-full bg-emerald-500 text-zinc-50 transition duration-150 ease-in hover:scale-110',
        dockedToFooter ? 'absolute bottom-1' : 'fixed bottom-7',
        visible && 'xl:flex',
    )}
    id="scroll-to-top-btn"
    type="button"
    title="Go to top"
    aria-label="Go to top"
    onclick={scrollToTop}
>
    <span class="m-auto text-3xl font-bold">
        <ArrowUp class="size-8" aria-hidden="true" />
    </span>
</button>
