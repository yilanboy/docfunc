<script lang="ts">
    import { FileText, Info, MessageSquareText } from '@lucide/svelte';
    import type { Component } from 'svelte';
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
            href: (id) => `/users/${id}`,
        },
        {
            key: 'posts',
            label: '發布文章',
            icon: FileText,
            href: (id) => `/users/${id}/posts`,
        },
        {
            key: 'comments',
            label: '留言紀錄',
            icon: MessageSquareText,
            href: (id) => `/users/${id}/comments`,
        },
    ];

    let { userId, activeSection }: Props = $props();
</script>

<TabsNav cols={3} class="mb-6 md:w-fit" aria-label="個人頁面">
    {#each navItems as item (item.key)}
        <TabsLink href={item.href(userId)} active={item.key === activeSection}>
            <item.icon class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{item.label}</span>
        </TabsLink>
    {/each}
</TabsNav>
