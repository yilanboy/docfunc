<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import { ArrowLeft, CircleQuestionMark } from '@lucide/svelte';
    import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
    import PasswordResetLinkController from '@/actions/App/Http/Controllers/Auth/PasswordResetLinkController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import FloatingLabelInput from '@/components/ui/FloatingLabelInput.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import type { AppPageProps } from '@/types';

    const form = useForm({
        email: '',
    });

    const flashStatus = $derived(
        (page.props as unknown as AppPageProps).flash?.status ?? null,
    );

    const firstError = $derived(
        Object.values(form.errors)[0] ??
            Object.values(
                (page.props.errors ?? {}) as Record<string, string>,
            )[0] ??
            null,
    );

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.post(PasswordResetLinkController.store.url());
    }
</script>

<svelte:head>
    <title>忘記密碼</title>
</svelte:head>

<AuthLayout>
    <div class="fixed top-5 left-5">
        <Link
            class="flex items-center text-2xl text-zinc-400 transition duration-150 ease-in hover:text-zinc-600 dark:text-zinc-400 dark:hover:text-zinc-50"
            href={AuthenticatedSessionController.create.url()}
        >
            <ArrowLeft class="size-6" aria-hidden="true" />
            <span class="ml-2">返回登入</span>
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
                <CircleQuestionMark class="size-6" aria-hidden="true" />
                <span class="ml-4">忘記密碼</span>
            </div>

            <Card class="mt-4 w-full space-y-6 overflow-hidden p-8 sm:max-w-md">
                <div class="text-zinc-600 dark:text-zinc-50">
                    忘記密碼？沒關係。請輸入您的電子郵件地址，我們將透過電子郵件傳送重設密碼連結給您，讓您重新設定一個新的密碼。
                </div>

                {#if flashStatus}
                    <Quote variant="success">
                        {flashStatus}
                    </Quote>
                {/if}

                {#if firstError}
                    <Quote variant="danger">
                        {firstError}
                    </Quote>
                {/if}

                <form onsubmit={handleSubmit}>
                    <FloatingLabelInput
                        id="email"
                        name="email"
                        type="email"
                        placeholder="電子信箱"
                        bind:value={form.email}
                        required
                        autofocus
                    />

                    <div class="mt-6 flex items-center justify-end">
                        <Button disabled={form.processing}>
                            寄出重設密碼連結
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    </div>
</AuthLayout>
