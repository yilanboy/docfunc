<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import ProfileNav from '@/components/users/ProfileNav.svelte';

    type ProfileSection = 'info' | 'posts' | 'comments';

    interface Props {
        children?: Snippet;
    }

    let { children }: Props = $props();

    const profileUserId = $derived.by(() => {
        const profileUser = (page.props as Record<string, unknown>).profileUser;
        if (
            profileUser &&
            typeof profileUser === 'object' &&
            'id' in profileUser &&
            typeof profileUser.id === 'number'
        ) {
            return profileUser.id;
        }

        const match = /^\/users\/(\d+)/.exec(page.url);
        return match ? Number(match[1]) : 0;
    });

    const activeSection = $derived.by((): ProfileSection => {
        if (page.component === 'users/Posts') {
            return 'posts';
        }

        if (page.component === 'users/Comments') {
            return 'comments';
        }

        return 'info';
    });
</script>

<div class="container mx-auto grow">
    <div class="flex flex-col items-center justify-start px-4 pb-12">
        <div class="w-full max-w-3xl">
            <ProfileNav userId={profileUserId} {activeSection} />

            {@render children?.()}
        </div>
    </div>
</div>
