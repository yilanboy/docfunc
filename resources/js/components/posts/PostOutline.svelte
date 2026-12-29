<script lang="ts">
    import { cn } from '@/lib/utils';

    interface Props {
        bodyEl: HTMLElement | undefined;
        postId: number;
    }

    interface OutlineItem {
        id: string;
        label: string;
        level: 2 | 3;
    }

    let { bodyEl, postId }: Props = $props();

    let items = $state<OutlineItem[]>([]);
    let activeId = $state<string | null>(null);
    let listContainerRef = $state<HTMLDivElement | undefined>();

    function scrollActiveLinkIntoView(id: string): void {
        const container = listContainerRef;
        if (
            !container ||
            container.scrollHeight <= container.clientHeight ||
            container.matches(':hover')
        ) {
            return;
        }

        const activeLink = document.getElementById(`${id}-link`);
        if (!activeLink) {
            return;
        }

        const top = activeLink.offsetTop;
        const bottom = top + activeLink.offsetHeight;
        const visibleTop = container.scrollTop;
        const visibleBottom = visibleTop + container.clientHeight;

        if (top >= visibleTop && bottom <= visibleBottom) {
            return;
        }

        container.scrollTo({
            top: Math.max(
                0,
                top - container.clientHeight / 2 + activeLink.offsetHeight / 2,
            ),
            behavior: 'smooth',
        });
    }

    function handleLinkClick(event: MouseEvent, id: string): void {
        const target = document.getElementById(id);
        if (!target) {
            return;
        }

        event.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        history.replaceState(null, '', `#${id}`);
    }

    $effect(() => {
        const body = bodyEl;
        void postId;

        if (!body) {
            items = [];
            activeId = null;
            return;
        }

        const headings = Array.from(
            body.querySelectorAll<HTMLHeadingElement>('h2, h3'),
        );

        if (headings.length === 0) {
            items = [];
            activeId = null;
            return;
        }

        items = headings.map((heading, index) => {
            heading.id = heading.id || `heading-${index}`;
            heading.setAttribute('tabindex', '-1');

            return {
                id: heading.id,
                label: heading.textContent?.trim() ?? '',
                level: heading.tagName === 'H3' ? 3 : 2,
            };
        });

        let timer: ReturnType<typeof setTimeout> | null = null;

        const updateActive = (): void => {
            const postRect = body.getBoundingClientRect();

            if (
                postRect.top > window.innerHeight * 0.5 ||
                postRect.bottom < 50
            ) {
                activeId = null;
                return;
            }

            const isAtBottom =
                window.innerHeight + window.scrollY >=
                document.documentElement.scrollHeight - 50;

            let activeHeading: HTMLHeadingElement | null = null;

            if (isAtBottom) {
                activeHeading = headings[headings.length - 1];
            } else {
                const activationOffset = 120;
                for (let i = headings.length - 1; i >= 0; i--) {
                    if (
                        headings[i].getBoundingClientRect().top <=
                        activationOffset
                    ) {
                        activeHeading = headings[i];
                        break;
                    }
                }
                if (!activeHeading) {
                    activeHeading = headings[0];
                }
            }

            const nextId = activeHeading?.id ?? null;
            if (nextId === activeId) {
                return;
            }

            activeId = nextId;
            if (nextId) {
                requestAnimationFrame(() => scrollActiveLinkIntoView(nextId));
            }
        };

        const debouncedUpdate = (): void => {
            if (timer !== null) {
                clearTimeout(timer);
            }
            timer = setTimeout(updateActive, 50);
        };

        const resizeObserver = new ResizeObserver(updateActive);
        resizeObserver.observe(body);
        window.addEventListener('scroll', debouncedUpdate, { passive: true });
        window.addEventListener('resize', debouncedUpdate, { passive: true });
        updateActive();

        return () => {
            if (timer !== null) {
                clearTimeout(timer);
            }
            resizeObserver.disconnect();
            window.removeEventListener('scroll', debouncedUpdate);
            window.removeEventListener('resize', debouncedUpdate);
        };
    });
</script>

<div
    data-test-id="post-outline"
    class="flex max-h-full w-full min-w-0 flex-col"
    role={items.length > 0 ? 'navigation' : undefined}
    aria-label={items.length > 0 ? 'Table of contents' : undefined}
>
    {#if items.length > 0}
        <div
            class="mb-3 shrink-0 text-xs font-semibold tracking-wider text-zinc-500 dark:text-zinc-400"
            role="heading"
            aria-level="2"
        >
            目錄
        </div>

        <div
            bind:this={listContainerRef}
            class="post-outline-list relative min-h-0 flex-1 overflow-y-auto overscroll-contain pr-2"
        >
            <div
                class="flex flex-col border-l border-zinc-300/80 dark:border-zinc-700"
            >
                {#each items as item (item.id)}
                    <a
                        href={`#${item.id}`}
                        id={`${item.id}-link`}
                        title={item.label}
                        aria-current={activeId === item.id
                            ? 'location'
                            : undefined}
                        onclick={(event) => handleLinkClick(event, item.id)}
                        class={cn(
                            '-ml-px block truncate border-l-2 py-1.5 leading-snug transition-colors duration-150',
                            item.level === 3
                                ? 'pl-6 text-[0.8125rem]'
                                : 'pl-3 text-sm',
                            activeId === item.id
                                ? 'dark:border-lividus-400 dark:text-lividus-300 border-emerald-500 font-medium text-emerald-700'
                                : 'border-transparent text-zinc-500 hover:border-zinc-400 hover:text-zinc-900 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-100',
                        )}
                    >
                        {item.label}
                    </a>
                {/each}
            </div>
        </div>
    {/if}
</div>
