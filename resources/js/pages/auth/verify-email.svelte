<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import { ArrowLeft, UserCheck } from '@lucide/svelte';
    import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
    import EmailVerificationNotificationController from '@/actions/App/Http/Controllers/Auth/EmailVerificationNotificationController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import type { AppPageProps } from '@/types';

    let sending = $state(false);

    const flashStatus = $derived(
        (page.props as unknown as AppPageProps).flash?.status ?? null,
    );

    function resendVerification(): void {
        sending = true;
        router.post(
            EmailVerificationNotificationController.store.url(),
            {},
            {
                onFinish: () => {
                    sending = false;
                },
            },
        );
    }

    function logout(): void {
        router.post(AuthenticatedSessionController.destroy.url());
    }
</script>

<svelte:head>
    <title>驗證電子郵件</title>
</svelte:head>

<AuthLayout>
    <div class="fixed top-5 left-5">
        <Link
            class="flex items-center text-2xl text-zinc-400 transition duration-150 ease-in hover:text-zinc-600 dark:text-zinc-400 dark:hover:text-zinc-50"
            href="/"
        >
            <ArrowLeft class="size-6" aria-hidden="true" />
            <span class="ml-2">返回文章列表</span>
        </Link>
    </div>

    <div class="container mx-auto">
        <div
            class="flex min-h-screen flex-col items-center justify-center px-4"
        >
            <!-- 頁面標題 -->
            <div
                class="flex items-center fill-current text-2xl text-zinc-700 dark:text-zinc-50"
            >
                <UserCheck class="size-6" aria-hidden="true" />
                <span class="ml-4">驗證 Email</span>
            </div>

            <Card class="mt-4 w-full overflow-hidden p-4 sm:max-w-md">
                <div class="mb-4 text-zinc-600 dark:text-zinc-50">
                    感謝您的註冊！在開始之前，您可以點擊我們剛剛寄給您的連結來驗證您的電子郵件地址，如果您沒有收到那封電子郵件，我們將很樂意再傳送一封給您。
                </div>

                {#if flashStatus === 'verification-link-sent'}
                    <div class="mb-4 font-medium text-emerald-600">
                        新的驗證連結已傳送到您註冊時提供的電子郵件地址。
                    </div>
                {/if}

                <div class="mt-4 flex items-center justify-between">
                    <Button
                        type="button"
                        disabled={sending}
                        onclick={resendVerification}
                    >
                        重新傳送驗證電子郵件
                    </Button>

                    <button
                        class="cursor-pointer text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-50"
                        type="button"
                        onclick={logout}
                    >
                        登出
                    </button>
                </div>
            </Card>
        </div>
    </div>
</AuthLayout>
