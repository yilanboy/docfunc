<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import {
        FileText,
        Info,
        LoaderCircle,
        MessageSquareText,
    } from '@lucide/svelte';
    import { type Component, onMount } from 'svelte';
    import UserCommentController from '@/actions/App/Http/Controllers/UserCommentController';
    import UserController from '@/actions/App/Http/Controllers/UserController';
    import UserPostController from '@/actions/App/Http/Controllers/UserPostController';
    import TabsLink from '@/components/ui/TabsLink.svelte';
    import TabsNav from '@/components/ui/TabsNav.svelte';

    type ProfileSection = 'info' | 'posts' | 'comments';

    interface Props {
        userId: number;
        activeSection: ProfileSection;
    }

    interface NavItem {
        key: ProfileSection;
        label: string;
        icon: Component;
        href: (id: number) => string;
    }

    const navItems: NavItem[] = [
        {
            key: 'info',
            label: '個人資訊',
            icon: Info,
            href: (id) => UserController.show.url(id),
        },
        {
            key: 'posts',
            label: '發布文章',
            icon: FileText,
            href: (id) => UserPostController.index.url(id),
        },
        {
            key: 'comments',
            label: '留言紀錄',
            icon: MessageSquareText,
            href: (id) => UserCommentController.index.url(id),
        },
    ];

    let { userId, activeSection }: Props = $props();

    let pendingSection = $derived<ProfileSection | null>(
        (void activeSection, null),
    );
    const displaySection = $derived(pendingSection ?? activeSection);

    onMount(() => {
        return router.on('finish', () => {
            pendingSection = null;
        });
    });
</script>

<TabsNav
    cols={3}
    activeKey={displaySection}
    class="mb-6 md:w-fit"
    aria-label="個人頁面"
>
    {#each navItems as item (item.key)}
        <TabsLink
            href={item.href(userId)}
            active={item.key === activeSection}
            highlighted={item.key === displaySection}
            onclick={() => {
                if (item.key !== activeSection) {
                    pendingSection = item.key;
                }
            }}
        >
            {#if pendingSection === item.key}
                <LoaderCircle
                    class="size-3.5 shrink-0 animate-spin"
                    aria-hidden="true"
                />
            {:else}
                <item.icon class="size-3.5 shrink-0" aria-hidden="true" />
            {/if}
            <span>{item.label}</span>
        </TabsLink>
    {/each}
</TabsNav>
