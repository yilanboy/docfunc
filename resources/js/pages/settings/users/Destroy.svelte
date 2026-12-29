<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { AlertTriangle, UserX } from '@lucide/svelte';
    import SettingsUserDestroyController from '@/actions/App/Http/Controllers/Settings/UserDestroyController';
    import Card from '@/components/ui/Card.svelte';
    import SettingsLayout from '@/layouts/SettingsLayout.svelte';

    interface Props {
        userId: number;
    }

    let { userId }: Props = $props();

    let processing = $state(false);

    function handleSendEmail(): void {
        if (processing) {
            return;
        }

        if (!window.confirm('您確定要寄出刪除帳號信件嗎？')) {
            return;
        }

        processing = true;
        router.post(
            SettingsUserDestroyController.store.url(userId),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }
</script>

<SettingsLayout activeSection="destroy">
    <Card as="section" danger class="p-6">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">
                刪除帳號
            </h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                永久移除你的帳號與所有個人資料
            </p>
        </div>

        <div
            class="mt-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50/80 p-4 text-base text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300"
        >
            <AlertTriangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <span>請注意！您撰寫的文章與留言都會一起刪除，而且無法恢復！</span>
        </div>

        <p
            class="mt-5 text-base leading-relaxed text-zinc-700 dark:text-zinc-300"
        >
            很遺憾您要離開。如果您確定要刪除帳號，請點擊下方按鈕，系統將寄出一封
            5 分鐘內有效的確認信件至您的信箱。
        </p>

        <div class="mt-6 flex justify-end">
            <button
                class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-base font-medium text-white transition-colors hover:bg-red-700 focus:ring-2 focus:ring-red-500/30 focus:outline-hidden disabled:opacity-50"
                type="button"
                disabled={processing}
                onclick={handleSendEmail}
            >
                <UserX class="size-4" aria-hidden="true" />
                <span>寄出刪除帳號信件</span>
            </button>
        </div>
    </Card>
</SettingsLayout>
