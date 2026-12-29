<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Card from '@/components/ui/Card.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';

    interface Props {
        userId: number;
        confirmUrl: string;
    }

    let { userId, confirmUrl }: Props = $props();

    let processing = $state(false);

    function handleDestroy(): void {
        if (!userId || processing) {
            return;
        }

        processing = true;
        router.delete(confirmUrl, {
            onFinish: () => {
                processing = false;
            },
        });
    }
</script>

<AppLayout>
    <div class="container mx-auto grow px-4">
        <Card
            class="mx-auto flex w-full max-w-md flex-col items-center gap-6 p-4 dark:text-zinc-50"
        >
            <h1 class="text-2xl">刪除帳號</h1>

            <p>按下按鈕後，帳號與所有文章將永久刪除，無法復原。</p>

            <button
                class="cursor-pointer rounded-lg bg-red-600 px-4 py-2 text-white transition-colors hover:bg-red-700 disabled:opacity-50"
                type="button"
                disabled={processing}
                onclick={handleDestroy}
            >
                確認刪除帳號
            </button>
        </Card>
    </div>
</AppLayout>
