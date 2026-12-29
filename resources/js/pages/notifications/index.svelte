<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { Bell, Clock } from '@lucide/svelte';
    import Card from '@/components/ui/Card.svelte';
    import Pagination from '@/components/ui/Pagination.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import type { PaginatedNotifications } from '@/types';

    interface Props {
        notifications: PaginatedNotifications;
    }

    let { notifications }: Props = $props();
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div class="flex items-start justify-center px-4 xl:px-0">
            <div
                class="flex w-full flex-col items-center justify-center space-y-6 md:w-[700px]"
            >
                <!-- Page heading -->
                <div
                    class="flex items-center justify-center text-2xl text-zinc-700 dark:text-zinc-50"
                >
                    <Bell class="size-6" aria-hidden="true" />
                    <span class="ml-4">我的通知</span>
                </div>

                <!-- Notifications list -->
                {#each notifications.data as notification (notification.id)}
                    <Card
                        class="flex w-full flex-col justify-between p-4 md:flex-row"
                    >
                        <div class="flex w-full flex-col justify-between">
                            <div class="mt-2 space-x-2 md:mt-0">
                                <span class="dark:text-zinc-50"
                                    >在你的文章中</span
                                >
                                <Link
                                    class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-50"
                                    href={notification.post_link}
                                >
                                    {notification.post_title}
                                </Link>
                                <span class="dark:text-zinc-50"
                                    >有了新的留言</span
                                >
                            </div>

                            <div
                                class="mt-4 flex items-center text-sm text-zinc-400"
                            >
                                <Clock class="size-4" aria-hidden="true" />
                                <span
                                    class="ml-2"
                                    title={notification.created_at}
                                >
                                    {notification.created_at_human}
                                </span>
                            </div>
                        </div>
                    </Card>
                {:else}
                    <Card
                        class="flex h-24 w-full items-center justify-center dark:text-zinc-50"
                    >
                        <span>沒有消息通知！</span>
                    </Card>
                {/each}

                <Pagination
                    links={notifications.links}
                    lastPage={notifications.last_page}
                />
            </div>
        </div>
    </div>
</AppLayout>
