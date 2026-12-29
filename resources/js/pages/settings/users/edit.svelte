<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import { Save } from '@lucide/svelte';
    import UserProfileController from '@/actions/App/Http/Controllers/Settings/UserProfileController';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import SettingsLayout from '@/layouts/SettingsLayout.svelte';

    interface Props {
        profile: {
            id: number;
            name: string;
            introduction: string;
            gravatar_url: string;
            masked_email: string;
        };
    }

    const inputClass =
        'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';

    let { profile }: Props = $props();

    // eslint-disable-next-line svelte/no-unused-svelte-ignore
    // svelte-ignore state_referenced_locally
    const form = useForm({
        name: profile.name,
        introduction: profile.introduction,
    });

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.patch(UserProfileController.update.url(profile.id), {
            preserveScroll: true,
        });
    }
</script>

<SettingsLayout activeSection="profile">
    <div class="space-y-4">
        <!-- Avatar & Account Identity -->
        <Card as="section" class="p-6">
            <div
                class="flex flex-col items-start gap-4 sm:flex-row sm:items-center"
            >
                <img
                    class="dark:ring-lividus-400/30 size-20 shrink-0 rounded-full object-cover ring-2 ring-emerald-500/20"
                    src={profile.gravatar_url}
                    alt={form.name}
                />

                <div class="min-w-0 space-y-1">
                    <p
                        class="truncate text-xl font-semibold text-zinc-900 dark:text-zinc-50"
                    >
                        {form.name}
                    </p>
                    <p
                        class="font-jetbrains-mono truncate text-sm text-zinc-600 dark:text-zinc-400"
                    >
                        {profile.masked_email}
                    </p>
                    <a
                        class="dark:text-lividus-400 inline-flex items-center gap-1 text-sm font-medium text-emerald-600 hover:underline"
                        href="https://zh-tw.gravatar.com/"
                        target="_blank"
                        rel="nofollow noopener noreferrer"
                    >
                        <span>透過 Gravatar 更換頭像</span>
                    </a>
                </div>
            </div>
        </Card>

        <!-- Profile Form -->
        <Card as="section" class="p-6">
            <div>
                <h1
                    class="text-xl font-semibold text-zinc-900 dark:text-zinc-50"
                >
                    編輯個人資料
                </h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    更新你的顯示名稱與個人簡介
                </p>
            </div>

            <form class="mt-6 space-y-5" onsubmit={handleSubmit}>
                <div class="space-y-2">
                    <label
                        class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                        for="name"
                    >
                        會員名稱
                    </label>
                    <input
                        id="name"
                        class={inputClass}
                        type="text"
                        bind:value={form.name}
                        placeholder="輸入會員名稱"
                        required
                    />
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        只能使用英文、數字、底線 (_) 或橫槓 (-)，長度 3 至 25
                        字元
                    </p>
                    {#if form.errors.name}
                        <p
                            class="text-sm font-medium text-red-600 dark:text-red-400"
                        >
                            {form.errors.name}
                        </p>
                    {/if}
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label
                            class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                            for="introduction"
                        >
                            個人簡介
                        </label>
                        <span
                            class="font-jetbrains-mono text-sm text-zinc-500 tabular-nums dark:text-zinc-400"
                        >
                            {form.introduction.length} / 120
                        </span>
                    </div>

                    <textarea
                        id="introduction"
                        name="introduction"
                        class={inputClass}
                        bind:value={form.introduction}
                        placeholder="介紹一下你自己吧！（最多 120 個字）"
                        rows="4"
                        maxlength="120"></textarea>

                    {#if form.errors.introduction}
                        <p
                            class="text-sm font-medium text-red-600 dark:text-red-400"
                        >
                            {form.errors.introduction}
                        </p>
                    {/if}
                </div>

                <div class="flex items-center justify-end">
                    <Button
                        type="submit"
                        disabled={form.processing}
                        class="gap-2 rounded-xl px-5 py-2.5 text-base font-medium tracking-normal normal-case"
                    >
                        <Save class="size-4" aria-hidden="true" />
                        <span>儲存變更</span>
                    </Button>
                </div>
            </form>
        </Card>
    </div>
</SettingsLayout>
