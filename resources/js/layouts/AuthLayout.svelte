<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { Toaster } from 'svelte-sonner';
    import Background from '@/layouts/Background.svelte';
    import { showToast } from '@/lib/flashToast';
    import { getTheme } from '@/lib/theme.svelte';
    import type { AppPageProps } from '@/types';

    interface Props {
        children?: Snippet;
    }

    let { children }: Props = $props();

    const flashToast = $derived(
        (page.props as unknown as AppPageProps).flash?.toast ?? null,
    );

    $effect(() => {
        if (flashToast) {
            showToast(flashToast.status, flashToast.message);
        }
    });
</script>

<Background />

<main
    class="min-h-screen selection:bg-emerald-300 selection:text-emerald-900 dark:selection:bg-indigo-300 dark:selection:text-indigo-900"
>
    {@render children?.()}
</main>

<Toaster richColors position="bottom-left" theme={getTheme()} />
