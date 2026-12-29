<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import { Save } from '@lucide/svelte';
    import UserPasswordController from '@/actions/App/Http/Controllers/Settings/UserPasswordController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import SettingsLayout from '@/layouts/SettingsLayout.svelte';

    interface Props {
        userId: number;
    }

    const inputClass =
        'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';

    let { userId }: Props = $props();

    const form = useForm({
        current_password: '',
        new_password: '',
        new_password_confirmation: '',
    });

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.put(UserPasswordController.update.url(userId), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }
</script>

<SettingsLayout activeSection="password">
    <Card as="section" class="p-6">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">
                修改密碼
            </h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                新密碼須至少 8 個字元，並包含大小寫英文字母與數字
            </p>
        </div>

        <form class="mt-6 space-y-5" onsubmit={handleSubmit}>
            <div class="space-y-2">
                <label
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                    for="current_password"
                >
                    目前密碼
                </label>
                <input
                    id="current_password"
                    class={inputClass}
                    type="password"
                    autocomplete="current-password"
                    placeholder="輸入目前的密碼"
                    bind:value={form.current_password}
                    required
                />
                {#if form.errors.current_password}
                    <p
                        class="text-sm font-medium text-red-600 dark:text-red-400"
                    >
                        {form.errors.current_password}
                    </p>
                {/if}
            </div>

            <div class="space-y-2">
                <label
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                    for="new_password"
                >
                    新密碼
                </label>
                <input
                    id="new_password"
                    class={inputClass}
                    type="password"
                    autocomplete="new-password"
                    placeholder="輸入新密碼"
                    bind:value={form.new_password}
                    required
                />
                {#if form.errors.new_password}
                    <p
                        class="text-sm font-medium text-red-600 dark:text-red-400"
                    >
                        {form.errors.new_password}
                    </p>
                {/if}
            </div>

            <div class="space-y-2">
                <label
                    class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                    for="new_password_confirmation"
                >
                    確認新密碼
                </label>
                <input
                    id="new_password_confirmation"
                    class={inputClass}
                    type="password"
                    autocomplete="new-password"
                    placeholder="再次輸入新密碼"
                    bind:value={form.new_password_confirmation}
                    required
                />
            </div>

            <div class="flex items-center justify-end">
                <Button
                    type="submit"
                    disabled={form.processing}
                    class="gap-2 rounded-xl px-5 py-2.5 text-base font-medium tracking-normal normal-case"
                >
                    <Save class="size-4" aria-hidden="true" />
                    <span>更新密碼</span>
                </Button>
            </div>
        </form>
    </Card>
</SettingsLayout>
