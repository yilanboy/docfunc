<script lang="ts">
    import { LoaderCircle, Save } from '@lucide/svelte';
    import { cn } from '@/lib/utils';

    interface Props {
        formId: string;
        characterCount: number;
        maxCharacters: number;
        processing?: boolean;
    }

    let {
        formId,
        characterCount,
        maxCharacters,
        processing = false,
    }: Props = $props();

    const counterClass = $derived(
        cn(
            'character-counter',
            characterCount > maxCharacters
                ? 'text-red-400'
                : characterCount > maxCharacters * 0.8 && 'text-yellow-500',
        ),
    );
</script>

<div class="hidden xl:block xl:w-1/5">
    <div class="sticky top-1/2 flex w-full -translate-y-1/2 flex-col">
        <div
            class="flex w-full items-center justify-start rounded-xl bg-linear-to-r from-white to-white/0 p-4 dark:from-zinc-700 dark:to-zinc-700/0 dark:text-zinc-50"
        >
            <span class={counterClass}>
                {characterCount} / {maxCharacters}
            </span>
        </div>

        <button
            class="group mt-4 inline-flex h-14 w-14 cursor-pointer items-center justify-center rounded-xl border border-transparent bg-blue-600 text-zinc-50 ring-blue-300 transition duration-150 ease-in-out focus:border-blue-700 focus:ring-3 focus:outline-hidden active:bg-blue-700 disabled:bg-slate-600"
            form={formId}
            type="submit"
            disabled={processing}
            aria-label="儲存文章"
        >
            {#if processing}
                <LoaderCircle class="size-8 animate-spin" aria-hidden="true" />
            {:else}
                <span
                    class="text-2xl transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                >
                    <Save class="size-6" aria-hidden="true" />
                </span>
            {/if}
        </button>
    </div>
</div>
