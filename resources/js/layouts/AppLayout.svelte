<script lang="ts">
    import { usePage } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { Toaster } from 'svelte-sonner';
    import Background from '@/layouts/Background.svelte';
    import Footer from '@/layouts/Footer.svelte';
    import Header from '@/layouts/Header.svelte';
    import { showToast } from '@/lib/flashToast';
    import { getTheme } from '@/lib/theme.svelte';
    import type { AppPageProps } from '@/types';

    interface Props {
        children?: Snippet;
    }

    let { children }: Props = $props();

    const page = usePage<AppPageProps>();
    const flashToast = $derived(page.props.flash?.toast ?? null);

    $effect(() => {
        if (flashToast) {
            showToast(flashToast.status, flashToast.message);
        }
    });
</script>

<Background />

<div
    class="selection:bg-emerald-300 selection:text-emerald-900 dark:selection:bg-indigo-300 dark:selection:text-indigo-900"
>
    <div class="flex min-h-screen flex-col">
        <Header />

        <main class="flex grow flex-col">{@render children?.()}</main>
    </div>

    <Footer />
</div>

<Toaster richColors position="bottom-left" theme={getTheme()} />
