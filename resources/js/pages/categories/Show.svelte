<script lang="ts">
    import HomeSidebar from '@/components/posts/HomeSidebar.svelte';
    import PostList from '@/components/posts/PostList.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import type { PaginatedPosts, PostOrder, SidebarData } from '@/types';

    interface Props {
        category: {
            id: number;
            name: string;
            icon: string | null;
            description: string | null;
        };
        posts: PaginatedPosts;
        order: PostOrder;
        badge: string;
        sidebar: SidebarData;
    }

    let { posts, order, badge, sidebar }: Props = $props();
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div
            class="mx-auto grid max-w-3xl grid-cols-3 gap-6 px-2 lg:px-0 xl:max-w-5xl"
        >
            <div class="col-span-3 xl:col-span-2">
                <PostList {posts} {order} {badge} />
            </div>

            <div class="hidden xl:col-span-1 xl:block">
                <HomeSidebar {sidebar} />
            </div>
        </div>
    </div>
</AppLayout>
