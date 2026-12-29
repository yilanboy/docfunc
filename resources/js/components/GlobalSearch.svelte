<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { ChevronRight, LoaderCircle, Search } from '@lucide/svelte';
    import { tick } from 'svelte';
    import SearchPostsController from '@/actions/App/Http/Controllers/Api/SearchPostsController';
    import Card from '@/components/ui/Card.svelte';
    import type { SearchPostResult } from '@/types';

    let isOpen = $state(false);
    let query = $state('');
    let isLoading = $state(false);
    let posts = $state<SearchPostResult[]>([]);
    let selectedIndex = $state(-1);
    let listMaxHeight = $state<number | null>(null);

    let searchInputRef: HTMLInputElement | undefined = $state();
    let resultListRef: HTMLUListElement | undefined = $state();

    let debounceTimer: ReturnType<typeof setTimeout> | null = null;
    let activeAbortController: AbortController | null = null;

    function openSearchBox(): void {
        isOpen = true;
        selectedIndex = -1;
        void tick().then(() => {
            searchInputRef?.focus();
            searchInputRef?.select();
            updateListMaxHeight();
        });
    }

    function closeSearchBox(): void {
        isOpen = false;
        selectedIndex = -1;
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        activeAbortController?.abort();
        activeAbortController = null;
    }

    function updateListMaxHeight(): void {
        const measure = (): boolean => {
            if (!isOpen) {
                return true;
            }

            const items = resultListRef?.querySelectorAll('li');

            if (!items || items.length <= 5) {
                listMaxHeight = null;
                return true;
            }

            const first = items[0];
            const fifth = items[4];
            const height =
                fifth.offsetTop + fifth.offsetHeight - first.offsetTop;

            if (height > 0) {
                listMaxHeight = height;
                return true;
            }

            return false;
        };

        queueMicrotask(() => {
            requestAnimationFrame(() => {
                if (!measure()) {
                    void tick().then(() => requestAnimationFrame(measure));
                }
            });
        });
    }

    function handleWindowKeydown(event: KeyboardEvent): void {
        if (
            (event.metaKey || event.ctrlKey) &&
            event.key.toLowerCase() === 'k'
        ) {
            event.preventDefault();
            openSearchBox();
            return;
        }

        if (event.key === 'Escape' && isOpen) {
            closeSearchBox();
        }
    }

    function handleInput(): void {
        const trimmed = query.trim();

        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        activeAbortController?.abort();
        activeAbortController = null;

        if (trimmed.length < 2) {
            posts = [];
            isLoading = false;
            selectedIndex = -1;
            listMaxHeight = null;
            return;
        }

        isLoading = true;

        debounceTimer = setTimeout(async () => {
            const controller = new AbortController();
            activeAbortController = controller;

            try {
                const url = SearchPostsController.url({
                    query: { q: trimmed },
                });
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`Search failed with ${response.status}`);
                }

                const data = (await response.json()) as SearchPostResult[];

                if (query.trim() === trimmed) {
                    posts = data;
                    isLoading = false;
                    selectedIndex = -1;
                    updateListMaxHeight();
                    void tick().then(() => {
                        if (resultListRef) {
                            resultListRef.scrollTop = 0;
                        }
                    });
                }
            } catch (error) {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                ) {
                    return;
                }

                if (query.trim() === trimmed) {
                    posts = [];
                    isLoading = false;
                }
            } finally {
                if (activeAbortController === controller) {
                    activeAbortController = null;
                }
            }
        }, 300);
    }

    function selectNext(): void {
        if (posts.length === 0) {
            return;
        }

        selectedIndex = (selectedIndex + 1) % posts.length;
        scrollToSelected();
    }

    function selectPrev(): void {
        if (posts.length === 0) {
            return;
        }

        selectedIndex = (selectedIndex - 1 + posts.length) % posts.length;
        scrollToSelected();
    }

    function scrollToSelected(): void {
        void tick().then(() => {
            const items = resultListRef?.querySelectorAll('li');
            items?.[selectedIndex]?.scrollIntoView({ block: 'nearest' });
        });
    }

    function openSelected(): void {
        const targetIndex =
            selectedIndex >= 0 ? selectedIndex : posts.length > 0 ? 0 : -1;

        if (targetIndex >= 0 && posts[targetIndex]) {
            const link = posts[targetIndex].link_with_slug;
            closeSearchBox();
            router.visit(link);
        }
    }

    function handleResultClick(event: MouseEvent, link: string): void {
        event.preventDefault();
        closeSearchBox();
        router.visit(link);
    }

    function handleInputKeydown(event: KeyboardEvent): void {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            selectNext();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            selectPrev();
        } else if (event.key === 'Enter') {
            event.preventDefault();
            openSelected();
        } else if (event.key === 'Escape') {
            closeSearchBox();
        }
    }

    $effect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        if (!isOpen) {
            return;
        }

        const previousOverflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';

        return () => {
            document.documentElement.style.overflow = previousOverflow;
        };
    });

    $effect(() => {
        return () => {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }
            activeAbortController?.abort();
        };
    });
</script>

<svelte:window
    onkeydown={handleWindowKeydown}
    onresize={() => {
        if (isOpen) {
            updateListMaxHeight();
        }
    }}
/>

<search>
    <button
        id="search-button"
        class="group dark:focus-visible:ring-lividus-400/60 hidden h-8 cursor-pointer items-center gap-2 rounded-lg border border-zinc-300/80 bg-transparent px-2.5 text-zinc-500 transition-colors hover:border-zinc-300 hover:bg-zinc-200/35 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden xl:flex dark:border-zinc-700 dark:text-zinc-400 dark:hover:border-zinc-600/80 dark:hover:bg-zinc-700/35 dark:hover:text-zinc-50"
        type="button"
        aria-label="Search"
        onclick={openSearchBox}
    >
        <Search class="size-4 shrink-0" aria-hidden="true" />

        <kbd
            class="font-jetbrains-mono os-search-shortcut text-xs font-medium text-zinc-400 transition-colors group-hover:text-zinc-600 dark:text-zinc-400 dark:group-hover:text-zinc-200"
        ></kbd>
    </button>

    {#if isOpen}
        <div
            class="fixed inset-0 z-30 overflow-y-auto"
            role="dialog"
            aria-labelledby="search-box"
            aria-modal="true"
        >
            <div
                class="fixed inset-0 bg-zinc-500/75 backdrop-blur-sm transition-opacity"
                aria-hidden="true"
            ></div>

            <!-- svelte-ignore a11y_click_events_have_key_events -->
            <!-- svelte-ignore a11y_no_static_element_interactions -->
            <div
                class="fixed inset-0 z-10 overflow-y-auto"
                onclick={closeSearchBox}
            >
                <div
                    class="flex min-h-full items-end justify-center p-4 text-center sm:items-start sm:p-0"
                >
                    <div
                        class="mt-16 inline-block w-full max-w-lg transition-all"
                        onclick={(event) => event.stopPropagation()}
                    >
                        <div class="relative">
                            <label class="hidden" for="search-box">搜尋</label>

                            <input
                                bind:this={searchInputRef}
                                class="dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20 w-full rounded-xl border border-zinc-300 bg-zinc-50/95 px-10 py-2 text-xl placeholder-zinc-400 outline-hidden focus:border-emerald-500 focus:ring-3 focus:ring-emerald-500/20 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-50 dark:placeholder-zinc-400"
                                id="search-box"
                                type="text"
                                bind:value={query}
                                oninput={handleInput}
                                onkeydown={handleInputKeydown}
                                autocomplete="off"
                                placeholder="搜尋文章"
                            />

                            <div
                                class="pointer-events-none absolute top-3.5 left-3 text-lg text-zinc-400 dark:text-zinc-50"
                            >
                                <Search class="size-5" aria-hidden="true" />
                            </div>

                            {#if isLoading}
                                <LoaderCircle
                                    class="absolute top-3 right-3 size-5 animate-spin text-zinc-700 dark:text-zinc-50"
                                    aria-hidden="true"
                                />
                            {/if}
                        </div>

                        {#if query.trim().length >= 2 && !isLoading}
                            <Card
                                id="search-result"
                                class="mt-4 w-full p-2 dark:text-zinc-50"
                            >
                                {#if posts.length > 0}
                                    <div>
                                        <div
                                            class="flex items-center justify-center font-medium"
                                        >
                                            搜尋結果
                                        </div>

                                        <hr
                                            class="mx-4 my-2 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700"
                                        />

                                        <ul
                                            bind:this={resultListRef}
                                            class="relative flex max-h-[calc(100vh-18rem)] flex-col gap-2 overflow-y-auto scroll-smooth"
                                            style={listMaxHeight
                                                ? `max-height: min(${listMaxHeight}px, calc(100vh - 18rem))`
                                                : undefined}
                                        >
                                            {#each posts as post, index (post.id)}
                                                <li class="shrink-0">
                                                    <a
                                                        class={`flex items-start rounded-md p-2 text-left transition duration-150 ${
                                                            selectedIndex ===
                                                            index
                                                                ? 'bg-zinc-200 dark:bg-zinc-600'
                                                                : 'hover:bg-zinc-200 dark:text-zinc-50 dark:hover:bg-zinc-600'
                                                        }`}
                                                        href={post.link_with_slug}
                                                        onclick={(event) =>
                                                            handleResultClick(
                                                                event,
                                                                post.link_with_slug,
                                                            )}
                                                    >
                                                        <span
                                                            class="mr-2 flex h-lh items-center"
                                                        >
                                                            <ChevronRight
                                                                class="size-4"
                                                                aria-hidden="true"
                                                            />
                                                        </span>
                                                        <div
                                                            class="flex flex-col gap-1"
                                                        >
                                                            <span
                                                                class="text-base font-semibold"
                                                            >
                                                                {post.title}
                                                            </span>
                                                            {#if post.excerpt}
                                                                <span
                                                                    class="line-clamp-2 text-sm text-zinc-500 dark:text-zinc-400"
                                                                >
                                                                    {post.excerpt}
                                                                </span>
                                                            {/if}
                                                        </div>
                                                    </a>
                                                </li>
                                            {/each}
                                        </ul>
                                    </div>
                                {:else}
                                    <div
                                        class="flex h-16 items-center justify-center"
                                    >
                                        <span>抱歉... 找不到 "</span>
                                        <span class="font-semibold">
                                            {query.trim()}
                                        </span>
                                        <span>" 的相關文章</span>
                                    </div>
                                {/if}

                                <hr
                                    class="mx-4 my-2 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700"
                                />

                                <div
                                    class="flex w-full items-center justify-center"
                                >
                                    <a
                                        href="https://www.algolia.com"
                                        target="_blank"
                                        rel="nofollow noopener noreferrer"
                                    >
                                        <img
                                            class="inline-block dark:hidden"
                                            src="/images/icon/search-by-algolia-light-background.png"
                                            alt="Search by Algolia"
                                        />
                                        <img
                                            class="hidden dark:inline-block"
                                            src="/images/icon/search-by-algolia-dark-background.png"
                                            alt="Search by Algolia"
                                        />
                                    </a>
                                </div>
                            </Card>
                        {/if}
                    </div>
                </div>
            </div>
        </div>
    {/if}
</search>
