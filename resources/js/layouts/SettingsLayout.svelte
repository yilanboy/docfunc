<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { FileLock2, Fingerprint, UserPen, UserX } from '@lucide/svelte';
    import type { Component, Snippet } from 'svelte';
    import TabsLink from '@/components/ui/TabsLink.svelte';
    import TabsNav from '@/components/ui/TabsNav.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import type { AppPageProps } from '@/types';

    type SettingsSection = 'profile' | 'password' | 'passkeys' | 'destroy';

    interface Props {
        activeSection: SettingsSection;
        children?: Snippet;
    }

    interface NavItem {
        key: SettingsSection;
        label: string;
        icon: Component;
        danger: boolean;
        path: (userId: number) => string;
    }

    const navItems: NavItem[] = [
        {
            key: 'profile',
            label: '個人資料',
            icon: UserPen,
            danger: false,
            path: (id) => `/settings/users/${id}/edit`,
        },
        {
            key: 'password',
            label: '修改密碼',
            icon: FileLock2,
            danger: false,
            path: (id) => `/settings/users/${id}/password/edit`,
        },
        {
            key: 'passkeys',
            label: '密碼金鑰',
            icon: Fingerprint,
            danger: false,
            path: (id) => `/settings/users/${id}/passkeys/edit`,
        },
        {
            key: 'destroy',
            label: '刪除帳號',
            icon: UserX,
            danger: true,
            path: (id) => `/settings/users/${id}/destroy`,
        },
    ];

    let { activeSection, children }: Props = $props();

    const userId = $derived(
        (page.props as unknown as AppPageProps).auth?.user?.id ?? 0,
    );
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <TabsNav cols={4} class="mb-6 md:w-fit" aria-label="會員設定">
                    {#each navItems as item (item.key)}
                        <TabsLink
                            href={item.path(userId)}
                            active={item.key === activeSection}
                            danger={item.danger}
                        >
                            <item.icon
                                class="hidden size-3.5 shrink-0 sm:block"
                                aria-hidden="true"
                            />
                            <span>{item.label}</span>
                        </TabsLink>
                    {/each}
                </TabsNav>

                {@render children?.()}
            </div>
        </div>
    </div>
</AppLayout>
