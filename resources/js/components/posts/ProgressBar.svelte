<script lang="ts">
    interface Props {
        target: HTMLElement | undefined;
    }

    let { target }: Props = $props();

    let progress = $state(0);

    $effect(() => {
        const section = target;
        if (!section) {
            return;
        }

        let scrollAttached = false;

        const update = (): void => {
            const rect = section.getBoundingClientRect();
            const scrollable =
                rect.height - document.documentElement.clientHeight;
            const raw = scrollable > 0 ? (-rect.top / scrollable) * 100 : 100;
            progress = Math.max(0, Math.min(100, Math.floor(raw) || 0));
        };

        const sync = (): void => {
            const sectionHeight = section.getBoundingClientRect().height;
            if (sectionHeight <= 0) {
                return;
            }

            if (document.documentElement.clientHeight >= sectionHeight) {
                progress = 100;
                if (scrollAttached) {
                    document.removeEventListener('scroll', update);
                    scrollAttached = false;
                }
                return;
            }

            if (!scrollAttached) {
                document.addEventListener('scroll', update, { passive: true });
                scrollAttached = true;
            }
            update();
        };

        const observer = new ResizeObserver(sync);
        observer.observe(section);
        window.addEventListener('resize', sync);
        sync();

        return () => {
            observer.disconnect();
            window.removeEventListener('resize', sync);
            if (scrollAttached) {
                document.removeEventListener('scroll', update);
            }
        };
    });
</script>

<span
    class="fixed top-0 left-0 z-20 h-[3px] bg-linear-to-r from-green-500 via-emerald-500 to-teal-500 transition-all duration-300 ease-out dark:from-indigo-500 dark:via-violet-500 dark:to-purple-500"
    style={`width: ${progress}%`}
    role="progressbar"
    aria-valuenow={progress}
    aria-valuemin="0"
    aria-valuemax="100"
    aria-label="Reading progress"
></span>
