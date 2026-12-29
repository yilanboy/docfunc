<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import { CircleHelp } from '@lucide/svelte';
    import NewPasswordController from '@/actions/App/Http/Controllers/Auth/NewPasswordController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import FloatingLabelInput from '@/components/ui/FloatingLabelInput.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import AuthLayout from '@/layouts/AuthLayout.svelte';

    interface Props {
        token: string;
        email: string;
    }

    let { token, email }: Props = $props();

    const form = useForm({
        token: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    $effect(() => {
        form.token = token;
        form.email = email;
    });

    const firstError = $derived(
        Object.values(form.errors)[0] ??
            Object.values(
                (page.props.errors ?? {}) as Record<string, string>,
            )[0] ??
            null,
    );

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.post(NewPasswordController.store.url(), {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    }
</script>

<svelte:head>
    <title>重設密碼</title>
</svelte:head>

<AuthLayout>
    <div class="container mx-auto">
        <div
            class="flex min-h-screen flex-col items-center justify-center px-4"
        >
            <!-- 頁面標題 -->
            <div
                class="flex items-center fill-current text-2xl text-zinc-700 dark:text-zinc-50"
            >
                <CircleHelp class="size-6" aria-hidden="true" />
                <span class="ml-4">重設密碼</span>
            </div>

            <Card class="mt-4 w-full space-y-6 overflow-hidden p-4 sm:max-w-md">
                {#if firstError}
                    <Quote variant="danger">
                        {firstError}
                    </Quote>
                {/if}

                <form onsubmit={handleSubmit}>
                    <FloatingLabelInput
                        id="email"
                        type="email"
                        placeholder="電子信箱"
                        bind:value={form.email}
                        required
                        readonly
                    />

                    <FloatingLabelInput
                        class="mt-6"
                        id="password"
                        type="password"
                        placeholder="新密碼"
                        bind:value={form.password}
                        required
                        autofocus
                    />

                    <FloatingLabelInput
                        class="mt-6"
                        id="password_confirmation"
                        type="password"
                        placeholder="確認新密碼"
                        bind:value={form.password_confirmation}
                        required
                    />

                    <div class="mt-6 flex items-center justify-end">
                        <Button disabled={form.processing}>重設密碼</Button>
                    </div>
                </form>
            </Card>
        </div>
    </div>
</AuthLayout>
