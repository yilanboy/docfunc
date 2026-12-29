<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import { ArrowLeft, LoaderCircle, UserPlus } from '@lucide/svelte';
    import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
    import RegisteredUserController from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import FloatingLabelInput from '@/components/ui/FloatingLabelInput.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import Turnstile from '@/components/ui/Turnstile.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import type { AppPageProps } from '@/types';

    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        captchaToken: '',
    });

    let turnstileRef: Turnstile | undefined = $state();

    const captchaSiteKey = $derived(
        (page.props as unknown as AppPageProps).captchaSiteKey ?? null,
    );

    const firstError = $derived(
        Object.values(form.errors)[0] ??
            Object.values(
                (page.props.errors ?? {}) as Record<string, string>,
            )[0] ??
            null,
    );

    const canSubmit = $derived(form.captchaToken !== '' && !form.processing);

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.post(RegisteredUserController.store.url(), {
            onError: () => {
                form.captchaToken = '';
                turnstileRef?.reset();
            },
        });
    }
</script>

<svelte:head>
    <title>註冊</title>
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
                <UserPlus class="size-6" aria-hidden="true" />
                <span class="ml-4">註冊</span>
            </div>

            <Card class="mt-4 w-full space-y-6 overflow-hidden p-8 sm:max-w-md">
                {#if firstError}
                    <Quote variant="danger">
                        {firstError}
                    </Quote>
                {/if}

                <form id="register" onsubmit={handleSubmit}>
                    <FloatingLabelInput
                        id="name"
                        type="text"
                        placeholder="會員名稱 (只能使用英文、數字、_ 或是 -)"
                        bind:value={form.name}
                        required
                        autofocus
                    />

                    <FloatingLabelInput
                        class="mt-6"
                        id="email"
                        type="email"
                        placeholder="電子信箱"
                        bind:value={form.email}
                        required
                    />

                    <FloatingLabelInput
                        class="mt-6"
                        id="password"
                        type="password"
                        placeholder="密碼"
                        bind:value={form.password}
                        required
                    />

                    <FloatingLabelInput
                        class="mt-6"
                        id="password_confirmation"
                        type="password"
                        placeholder="確認密碼"
                        bind:value={form.password_confirmation}
                        required
                    />

                    <Turnstile
                        bind:this={turnstileRef}
                        siteKey={captchaSiteKey}
                        onVerify={(token) => (form.captchaToken = token)}
                        onExpire={() => (form.captchaToken = '')}
                        onError={() => (form.captchaToken = '')}
                    />

                    <div class="mt-6 flex items-center justify-end">
                        <Link
                            class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-50"
                            href={AuthenticatedSessionController.create.url()}
                        >
                            已註冊？
                        </Link>

                        <Button class="ml-4" disabled={!canSubmit}>
                            {#if form.captchaToken === ''}
                                <LoaderCircle
                                    class="mr-2 size-5 animate-spin text-zinc-50"
                                    aria-hidden="true"
                                />
                                <span>驗證中</span>
                            {:else}
                                <span>註冊</span>
                            {/if}
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
    </div>
</AuthLayout>
