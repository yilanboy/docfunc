<script lang="ts">
    import { Link, page, router, useForm } from '@inertiajs/svelte';
    import { ArrowLeft, DoorOpen, FingerprintPattern } from '@lucide/svelte';
    import {
        browserSupportsWebAuthn,
        startAuthentication,
    } from '@simplewebauthn/browser';
    import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
    import PasskeyAuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/PasskeyAuthenticatedSessionController';
    import PasswordResetLinkController from '@/actions/App/Http/Controllers/Auth/PasswordResetLinkController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import Checkbox from '@/components/ui/Checkbox.svelte';
    import FloatingLabelInput from '@/components/ui/FloatingLabelInput.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';
    import { showToast } from '@/lib/flashToast';
    import type { AppPageProps } from '@/types';

    interface Props {
        optionEndpoint: string;
        canResetPassword: boolean;
    }

    let { optionEndpoint, canResetPassword }: Props = $props();

    let passkeyProcessing = $state(false);

    const form = useForm({
        email: '',
        password: '',
        remember: false,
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

        form.post(AuthenticatedSessionController.store.url(), {
            onFinish: () => form.reset('password'),
        });
    }

    async function handlePasskeyLogin(): Promise<void> {
        if (!browserSupportsWebAuthn()) {
            showToast('danger', '不支援 WebAuthn');
            return;
        }

        passkeyProcessing = true;

        try {
            const response = await fetch(optionEndpoint);
            const optionsJSON = await response.json();
            const credential = await startAuthentication({ optionsJSON });

            router.post(
                PasskeyAuthenticatedSessionController.url(),
                {
                    answer: JSON.stringify(credential),
                },
                {
                    onFinish: () => {
                        passkeyProcessing = false;
                    },
                },
            );
        } catch {
            passkeyProcessing = false;
            showToast('danger', '登入失敗，請稍後再試');
        }
    }
</script>

<svelte:head>
    <title>登入</title>
</svelte:head>

<AuthLayout>
    <div class="fixed top-5 left-5">
        <Link
            class="flex items-center gap-2 text-base text-zinc-400 transition duration-150 ease-in hover:text-zinc-600 dark:text-zinc-400 dark:hover:text-zinc-50"
            href="/"
        >
            <ArrowLeft class="size-5" aria-hidden="true" />
            <span>返回文章列表</span>
        </Link>
    </div>

    <div class="container mx-auto">
        <div
            class="flex min-h-screen flex-col items-center justify-center px-4 py-16"
        >
            <!-- 頁面標題 -->
            <div
                class="flex items-center fill-current text-2xl text-zinc-700 dark:text-zinc-50"
            >
                <DoorOpen class="size-6" aria-hidden="true" />
                <span class="ml-4">登入</span>
            </div>

            <!-- 登入表單 -->
            <Card class="mt-6 w-full overflow-hidden p-8 sm:max-w-md">
                {#if flashStatus}
                    <Quote variant="success" class="mb-6">
                        {flashStatus}
                    </Quote>
                {/if}

                {#if firstError}
                    <Quote variant="danger" class="mb-6">
                        {firstError}
                    </Quote>
                {/if}

                <!-- Passkey login -->
                <div>
                    <button
                        class="flex w-full cursor-pointer items-center justify-center gap-3 rounded-xl bg-zinc-50 px-4 py-2.5 text-zinc-900 shadow-xs ring-1 ring-zinc-300 ring-inset hover:bg-zinc-100 focus-visible:ring-transparent active:bg-zinc-50 disabled:opacity-50 dark:bg-zinc-800 dark:text-zinc-50 dark:ring-zinc-700 dark:hover:bg-zinc-700 dark:active:bg-zinc-800"
                        type="button"
                        disabled={passkeyProcessing}
                        onclick={handlePasskeyLogin}
                    >
                        <FingerprintPattern class="size-5" aria-hidden="true" />
                        <span>使用密碼金鑰</span>
                    </button>
                </div>

                <div class="relative my-7">
                    <div
                        class="absolute inset-0 flex items-center"
                        aria-hidden="true"
                    >
                        <div
                            class="w-full border-t border-zinc-200 dark:border-zinc-500"
                        ></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span
                            class="bg-zinc-50 px-3 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400"
                        >
                            或
                        </span>
                    </div>
                </div>

                <form id="login" onsubmit={handleSubmit}>
                    <div class="space-y-5">
                        <FloatingLabelInput
                            id="email"
                            type="email"
                            autocomplete="username"
                            placeholder="電子信箱"
                            bind:value={form.email}
                            required
                        />

                        <FloatingLabelInput
                            id="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="密碼"
                            bind:value={form.password}
                            required
                        />
                    </div>

                    <div class="mt-6 flex items-center justify-between text-sm">
                        <Checkbox
                            id="remember"
                            name="remember"
                            bind:checked={form.remember}
                        >
                            記住我
                        </Checkbox>

                        {#if canResetPassword}
                            <Link
                                class="text-zinc-500 transition-colors hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-50"
                                href={PasswordResetLinkController.create.url()}
                            >
                                忘記密碼了嗎？
                            </Link>
                        {/if}
                    </div>

                    <Button
                        class="mt-7 w-full py-2.5 text-base font-medium tracking-normal normal-case"
                        disabled={form.processing}
                    >
                        登入
                    </Button>
                </form>
            </Card>
        </div>
    </div>
</AuthLayout>
