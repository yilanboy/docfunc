<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import {
        Bell,
        House,
        Info,
        LogOut,
        Menu,
        Moon,
        Pencil,
        Settings,
        Sun,
        X,
    } from '@lucide/svelte';
    import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import GlobalSearch from '@/components/GlobalSearch.svelte';
    import DropdownButton from '@/components/ui/DropdownButton.svelte';
    import DropdownLink from '@/components/ui/DropdownLink.svelte';
    import DropdownMenu from '@/components/ui/DropdownMenu.svelte';
    import SkewUnderlineLink from '@/components/ui/SkewUnderlineLink.svelte';
    import { toggleTheme } from '@/lib/theme.svelte';
    import { cn } from '@/lib/utils';
    import type { AppPageProps } from '@/types';

    const props = $derived(page.props as unknown as AppPageProps);
    const currentUser = $derived(props.auth?.user ?? null);
    const categories = $derived(props.categories ?? []);
    const hasUnreadNotifications = $derived(
        props.hasUnreadNotifications ?? false,
    );
    const allowRegister = $derived(props.allowRegister ?? false);
    const appName = $derived(props.name ?? 'DocFunc');

    let mobileMenuOpen = $state(false);
    let profileMenuOpen = $state(false);
    let profileMenuContainer: HTMLDivElement | undefined = $state();

    function normalizePath(url: string): string {
        try {
            const parsed = new URL(url, window.location.origin);
            return decodeURI(parsed.pathname).replace(/\/+$/, '') || '/';
        } catch {
            return (
                decodeURI(url.split('?')[0] ?? '/').replace(/\/+$/, '') || '/'
            );
        }
    }

    const currentPath = $derived(
        typeof window === 'undefined'
            ? decodeURI(page.url.split('?')[0] ?? '/').replace(/\/+$/, '') ||
                  '/'
            : normalizePath(page.url),
    );

    function isSelected(linkUrl: string): boolean {
        return currentPath === normalizePath(linkUrl);
    }

    function handleWindowClick(event: MouseEvent): void {
        if (
            profileMenuOpen &&
            profileMenuContainer &&
            event.target instanceof Node &&
            !profileMenuContainer.contains(event.target)
        ) {
            profileMenuOpen = false;
        }
    }

    function handleWindowKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape') {
            profileMenuOpen = false;
            mobileMenuOpen = false;
        }
    }

    function handleLogout(): void {
        if (!window.confirm('你確定要登出嗎？')) {
            return;
        }

        profileMenuOpen = false;
        router.post(AuthenticatedSessionController.destroy.url());
    }
</script>

<svelte:window onclick={handleWindowClick} onkeydown={handleWindowKeydown} />

<header
    class="relative z-20 mb-6 border-b border-zinc-300/80 bg-zinc-50/95 transition-colors duration-200 dark:border-zinc-700/60 dark:bg-zinc-800/95"
    id="header"
>
    <div
        class="mx-auto flex h-16 w-full items-center justify-between gap-4 px-4 sm:px-6 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-8"
    >
        <!-- Left: Mobile menu button + Brand logo -->
        <div class="flex items-center gap-2 lg:justify-self-start">
            <button
                class="dark:focus-visible:ring-lividus-400/60 inline-flex size-10 cursor-pointer items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden lg:hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                type="button"
                aria-controls="mobile-menu"
                aria-expanded={mobileMenuOpen}
                onclick={() => (mobileMenuOpen = !mobileMenuOpen)}
            >
                <span class="sr-only">Open main menu</span>
                {#if mobileMenuOpen}
                    <X class="size-6" aria-hidden="true" />
                {:else}
                    <Menu class="size-6" aria-hidden="true" />
                {/if}
            </button>

            <Link
                class="dark:focus-visible:ring-lividus-400/60 flex items-center gap-2.5 rounded-lg py-1 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden"
                href="/"
            >
                <img
                    class="block size-7 dark:hidden"
                    src="/images/icon/logo.svg"
                    alt="logo"
                />
                <img
                    class="hidden size-7 dark:block"
                    src="/images/icon/dark-logo.svg"
                    alt="logo"
                />
                <span
                    class="font-jetbrains-mono text-lg font-bold tracking-tight text-zinc-900 sm:text-xl dark:text-zinc-50"
                >
                    {appName}
                </span>
            </Link>
        </div>

        <!-- Center: Desktop category navigation -->
        <nav
            class="hidden items-center space-x-6 lg:flex lg:justify-self-center"
        >
            <SkewUnderlineLink href="/posts" selected={isSelected('/posts')}>
                全部文章
            </SkewUnderlineLink>

            {#each categories as category (category.id)}
                <SkewUnderlineLink
                    href={category.link_with_name}
                    selected={isSelected(category.link_with_name)}
                    icon={category.icon}
                >
                    {category.name}
                </SkewUnderlineLink>
            {/each}
        </nav>

        <!-- Right: Search + Theme toggle + User actions -->
        <div class="flex items-center gap-2.5 sm:gap-3 lg:justify-self-end">
            <GlobalSearch />

            <button
                class="dark:focus-visible:ring-lividus-400/60 relative flex size-9 cursor-pointer items-center justify-center overflow-hidden rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60"
                type="button"
                aria-label="Toggle Dark Mode"
                onclick={toggleTheme}
            >
                <Sun
                    class="absolute size-5 translate-y-0 text-amber-400 transition-transform duration-500 dark:translate-y-9"
                    aria-hidden="true"
                />
                <Moon
                    class="absolute size-5 -translate-y-9 text-[#f6f1d5] transition-transform duration-500 dark:translate-y-0"
                    aria-hidden="true"
                />
            </button>

            {#if currentUser === null}
                <span
                    class="hidden h-4 w-px bg-zinc-300/80 sm:block dark:bg-zinc-700"
                    aria-hidden="true"
                ></span>

                <div class="flex items-center gap-2">
                    {#if allowRegister}
                        <Link
                            class="dark:focus-visible:ring-lividus-400/60 inline-flex h-8 items-center justify-center rounded-lg px-2.5 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-300 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                            href="/register"
                        >
                            註冊
                        </Link>
                    {/if}

                    <Link
                        class="dark:border-lividus-400/35 dark:bg-lividus-900/50 dark:text-lividus-200 dark:hover:border-lividus-400/55 dark:hover:bg-lividus-800/60 dark:focus-visible:ring-lividus-400/60 inline-flex h-8 items-center justify-center rounded-lg border border-emerald-600/35 bg-emerald-50/80 px-3 text-sm font-medium text-emerald-700 transition-colors hover:border-emerald-600/50 hover:bg-emerald-100/80 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden"
                        href="/login"
                    >
                        登入
                    </Link>
                </div>
            {:else}
                <Link
                    class="dark:focus-visible:ring-lividus-400/60 relative inline-flex size-9 items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                    href="/notifications"
                    aria-label="Notifications"
                >
                    <Bell class="size-5" aria-hidden="true" />

                    {#if hasUnreadNotifications}
                        <span
                            class="absolute top-2 right-2 size-2 rounded-full bg-red-500 ring-2 ring-zinc-50 dark:ring-zinc-800"
                        ></span>
                    {/if}
                </Link>

                <span
                    class="hidden h-4 w-px bg-zinc-300/80 sm:block dark:bg-zinc-700"
                    aria-hidden="true"
                ></span>

                <div class="relative" bind:this={profileMenuContainer}>
                    <button
                        class="dark:focus-visible:ring-lividus-400 dark:hover:ring-lividus-400/60 flex size-8 cursor-pointer items-center justify-center rounded-full ring-1 ring-zinc-300/80 transition hover:ring-emerald-500/60 focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-50 focus-visible:outline-hidden dark:ring-zinc-600/80 dark:focus-visible:ring-offset-zinc-800"
                        id="user-menu-button"
                        type="button"
                        aria-haspopup="menu"
                        aria-expanded={profileMenuOpen}
                        onclick={() => (profileMenuOpen = !profileMenuOpen)}
                    >
                        <span class="sr-only">Open user menu</span>
                        <img
                            class="size-8 rounded-full object-cover"
                            src={currentUser.gravatar_url}
                            alt={currentUser.name}
                        />
                    </button>

                    {#if profileMenuOpen}
                        <DropdownMenu class="absolute top-10 right-0 text-sm">
                            <DropdownLink
                                href="/posts/create"
                                onclick={() => (profileMenuOpen = false)}
                            >
                                <Pencil
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="ml-2.5">新增文章</span>
                            </DropdownLink>

                            <DropdownLink
                                href={`/users/${currentUser.id}`}
                                onclick={() => (profileMenuOpen = false)}
                            >
                                <Info
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="ml-2.5">個人資訊</span>
                            </DropdownLink>

                            <DropdownLink
                                href={`/settings/users/${currentUser.id}/edit`}
                                onclick={() => (profileMenuOpen = false)}
                            >
                                <Settings
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="ml-2.5">設定</span>
                            </DropdownLink>

                            <hr
                                class="my-1.5 border-zinc-200 dark:border-zinc-700/70"
                            />

                            <DropdownButton
                                class="text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40"
                                onclick={handleLogout}
                            >
                                <LogOut
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="ml-2.5">登出</span>
                            </DropdownButton>
                        </DropdownMenu>
                    {/if}
                </div>
            {/if}
        </div>
    </div>

    {#if mobileMenuOpen}
        <nav
            class="space-y-1 border-t border-zinc-200/80 px-2 pt-2 pb-3 lg:hidden dark:border-zinc-700/60"
            id="mobile-menu"
        >
            <Link
                href="/posts"
                aria-current={isSelected('/posts') ? 'page' : undefined}
                onclick={() => (mobileMenuOpen = false)}
                class={cn(
                    'flex items-center rounded-md px-3 py-2 font-medium',
                    isSelected('/posts')
                        ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-zinc-50'
                        : 'text-zinc-500 hover:bg-zinc-200 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-700 dark:hover:text-zinc-50',
                )}
            >
                <House class="size-4" aria-hidden="true" />
                <span class="ml-2">全部文章</span>
            </Link>

            {#each categories as category (category.id)}
                <Link
                    href={category.link_with_name}
                    aria-current={isSelected(category.link_with_name)
                        ? 'page'
                        : undefined}
                    onclick={() => (mobileMenuOpen = false)}
                    class={cn(
                        'flex items-center rounded-md px-3 py-2 font-medium',
                        isSelected(category.link_with_name)
                            ? 'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-zinc-50'
                            : 'text-zinc-500 hover:bg-zinc-200 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-700 dark:hover:text-zinc-50',
                    )}
                >
                    <CategoryIcon name={category.icon} class="size-4" />
                    <span class="ml-2">{category.name}</span>
                </Link>
            {/each}
        </nav>
    {/if}
</header>
