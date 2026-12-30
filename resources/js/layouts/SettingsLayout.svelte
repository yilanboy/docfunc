<script lang="ts">
    import { router, usePage } from '@inertiajs/svelte';
    import {
        FileLock,
        FingerprintPattern,
        LoaderCircle,
        UserPen,
        UserX,
    } from '@lucide/svelte';
    import { type Component, onMount, type Snippet } from 'svelte';
    import SettingsUserDestroyController from '@/actions/App/Http/Controllers/Settings/UserDestroyController';
    import UserPasskeyController from '@/actions/App/Http/Controllers/Settings/UserPasskeyController';
    import UserPasswordController from '@/actions/App/Http/Controllers/Settings/UserPasswordController';
    import UserProfileController from '@/actions/App/Http/Controllers/Settings/UserProfileController';
    import TabsLink from '@/components/ui/TabsLink.svelte';
    import TabsNav from '@/components/ui/TabsNav.svelte';
    import type { AppPageProps } from '@/types';

    type SettingsSection = 'profile' | 'password' | 'passkeys' | 'destroy';

    interface Props {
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
            path: (id) => UserProfileController.edit.url(id),
        },
        {
            key: 'password',
            label: '修改密碼',
            icon: FileLock,
            danger: false,
            path: (id) => UserPasswordController.edit.url(id),
        },
        {
            key: 'passkeys',
            label: '密碼金鑰',
            icon: FingerprintPattern,
            danger: false,
            path: (id) => UserPasskeyController.edit.url(id),
        },
        {
            key: 'destroy',
            label: '刪除帳號',
            icon: UserX,
            danger: true,
            path: (id) => SettingsUserDestroyController.edit.url(id),
        },
    ];

    let { children }: Props = $props();

    const page = usePage<AppPageProps>();
    const userId = $derived(page.props.auth?.user?.id ?? 0);

    const activeSection = $derived.by((): SettingsSection => {
        if (page.component === 'settings/users/password/Edit') {
            return 'password';
        }

        if (page.component === 'settings/users/passkeys/Edit') {
            return 'passkeys';
        }

        if (page.component === 'settings/users/Destroy') {
            return 'destroy';
        }

        return 'profile';
    });

    let pendingSection = $derived<SettingsSection | null>(
        (void activeSection, null),
    );
    const displaySection = $derived(pendingSection ?? activeSection);

    onMount(() => {
        return router.on('finish', () => {
            pendingSection = null;
        });
    });
</script>

<div class="container mx-auto grow">
    <div class="flex flex-col items-center justify-start px-4 pb-12">
        <div class="w-full max-w-3xl">
            <TabsNav
                cols={4}
                activeKey={displaySection}
                class="mb-6 md:w-fit"
                aria-label="會員設定"
            >
                {#each navItems as item (item.key)}
                    <TabsLink
                        href={item.path(userId)}
                        active={item.key === activeSection}
                        highlighted={item.key === displaySection}
                        danger={item.danger}
                        onclick={() => {
                            if (item.key !== activeSection) {
                                pendingSection = item.key;
                            }
                        }}
                    >
                        {#if pendingSection === item.key}
                            <LoaderCircle
                                class="hidden size-3.5 shrink-0 animate-spin sm:block"
                                aria-hidden="true"
                            />
                        {:else}
                            <item.icon
                                class="hidden size-3.5 shrink-0 sm:block"
                                aria-hidden="true"
                            />
                        {/if}
                        <span>{item.label}</span>
                    </TabsLink>
                {/each}
            </TabsNav>

            {@render children?.()}
        </div>
    </div>
</div>
