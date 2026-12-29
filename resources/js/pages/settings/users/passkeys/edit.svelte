<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import { Fingerprint, Info, Usb, X } from '@lucide/svelte';
    import {
        browserSupportsWebAuthn,
        startRegistration,
    } from '@simplewebauthn/browser';
    import UserPasskeyController from '@/actions/App/Http/Controllers/Settings/UserPasskeyController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import SettingsLayout from '@/layouts/SettingsLayout.svelte';
    import { showToast } from '@/lib/flashToast';
    import type { UserPasskeyItem } from '@/types';

    interface Props {
        userId: number;
        optionEndpoint: string;
        passkeys: UserPasskeyItem[];
    }

    const inputClass =
        'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';

    let { userId, optionEndpoint, passkeys }: Props = $props();

    let name = $state('');
    let processing = $state(false);
    let deletingId: number | null = $state(null);

    const errors = $derived(
        (page.props.errors ?? {}) as Record<string, string | undefined>,
    );

    async function handleRegister(event: SubmitEvent): Promise<void> {
        event.preventDefault();

        if (processing) {
            return;
        }

        if (!browserSupportsWebAuthn()) {
            showToast('danger', '不支援 WebAuthn');
            return;
        }

        if (name.trim() === '') {
            showToast('danger', '請輸入密碼金鑰名稱');
            return;
        }

        processing = true;

        let serializedCredential: string;

        try {
            const response = await fetch(optionEndpoint);
            const optionsJSON = await response.json();
            const credential = await startRegistration({ optionsJSON });
            serializedCredential = JSON.stringify(credential);
        } catch {
            processing = false;
            showToast('danger', '註冊失敗，請重新註冊');
            return;
        }

        router.post(
            UserPasskeyController.store.url(userId),
            {
                name,
                passkey: serializedCredential,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    name = '';
                },
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }

    function handleDelete(passkeyId: number): void {
        if (!window.confirm('你確定要刪除這個密碼金鑰嗎？')) {
            return;
        }

        deletingId = passkeyId;
        router.delete(
            UserPasskeyController.destroy.url({ user: userId, passkeyId }),
            {
                preserveScroll: true,
                onFinish: () => {
                    deletingId = null;
                },
            },
        );
    }
</script>

<SettingsLayout activeSection="passkeys">
    <div class="space-y-4">
        <!-- Add Passkey Card -->
        <Card as="section" class="p-6">
            <div>
                <h1
                    class="text-xl font-semibold text-zinc-900 dark:text-zinc-50"
                >
                    密碼金鑰
                </h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    使用裝置生物辨識或安全金鑰登入，免輸入密碼
                </p>
            </div>

            <div
                class="dark:border-lividus-600/60 dark:bg-lividus-900/30 mt-5 flex items-center gap-2.5 rounded-xl border border-emerald-200/80 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-800 dark:text-zinc-200"
            >
                <Info class="size-4 shrink-0" aria-hidden="true" />
                <span>註冊密碼金鑰後，將無法使用密碼進行登入。</span>
            </div>

            <form class="mt-5 space-y-2" id="passkey" onsubmit={handleRegister}>
                <label
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                    for="name"
                >
                    密碼金鑰名稱
                </label>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <input
                        id="name"
                        class={`${inputClass} flex-1`}
                        type="text"
                        placeholder="例如：MacBook Pro Touch ID"
                        bind:value={name}
                    />

                    <Button
                        type="submit"
                        disabled={processing}
                        class="shrink-0 gap-2 rounded-xl px-5 py-2.5 text-base font-medium tracking-normal normal-case"
                    >
                        <Fingerprint class="size-4" aria-hidden="true" />
                        <span>新增密碼金鑰</span>
                    </Button>
                </div>

                {#if errors.name}
                    <p
                        class="text-sm font-medium text-red-600 dark:text-red-400"
                    >
                        {errors.name}
                    </p>
                {/if}
                {#if errors.passkey}
                    <p
                        class="text-sm font-medium text-red-600 dark:text-red-400"
                    >
                        {errors.passkey}
                    </p>
                {/if}
            </form>
        </Card>

        <!-- Registered Passkeys List Card -->
        <Card as="section" class="p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">
                已註冊的金鑰
            </h2>

            {#if passkeys.length > 0}
                <ul class="mt-4 space-y-2.5" role="list">
                    {#each passkeys as passkey (passkey.id)}
                        <li
                            class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200/80 bg-white/80 px-4 py-3.5 dark:border-zinc-700/70 dark:bg-zinc-900/40"
                        >
                            <div class="flex min-w-0 items-center gap-3.5">
                                {#if passkey.is_usb}
                                    <Usb
                                        class="dark:text-lividus-400 size-8 shrink-0 text-emerald-600"
                                        aria-hidden="true"
                                    />
                                {:else}
                                    <Fingerprint
                                        class="dark:text-lividus-400 size-8 shrink-0 text-emerald-600"
                                        aria-hidden="true"
                                    />
                                {/if}

                                <div class="min-w-0">
                                    <p
                                        class="truncate text-base font-semibold text-zinc-900 dark:text-zinc-50"
                                    >
                                        {passkey.name}
                                    </p>
                                    <p
                                        class="mt-0.5 truncate text-sm text-zinc-500 dark:text-zinc-400"
                                    >
                                        建立於 {passkey.created_at_human} ·
                                        {#if passkey.last_used_at}
                                            上次使用於
                                            <time
                                                datetime={passkey.last_used_at}
                                            >
                                                {passkey.last_used_at_human}
                                            </time>
                                        {:else}
                                            尚未使用
                                        {/if}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-4">
                                {#if passkey.authenticator_name}
                                    <span
                                        class="hidden text-sm text-zinc-500 sm:inline dark:text-zinc-400"
                                    >
                                        {passkey.authenticator_name}
                                    </span>
                                {/if}

                                <button
                                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-red-100 hover:text-red-700 disabled:opacity-50 dark:text-zinc-400 dark:hover:bg-red-950/60 dark:hover:text-red-300"
                                    type="button"
                                    title="刪除密碼金鑰"
                                    aria-label="刪除密碼金鑰"
                                    disabled={deletingId === passkey.id}
                                    onclick={() => handleDelete(passkey.id)}
                                >
                                    <X class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </li>
                    {/each}
                </ul>
            {:else}
                <div
                    class="mt-4 py-6 text-center text-base text-zinc-500 dark:text-zinc-400"
                >
                    目前尚未註冊任何密碼金鑰
                </div>
            {/if}
        </Card>
    </div>
</SettingsLayout>
