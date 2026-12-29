<script lang="ts">
    interface TurnstileApi {
        ready: (callback: () => void) => void;
        render: (
            container: HTMLElement,
            options: {
                sitekey: string;
                callback?: (token: string) => void;
                'expired-callback'?: () => void;
                'error-callback'?: () => void;
            },
        ) => string;
        reset: (widgetId?: string) => void;
        remove: (widgetId?: string) => void;
    }

    interface Props {
        siteKey: string | null;
        class?: string;
        onVerify?: (token: string) => void;
        onExpire?: () => void;
        onError?: () => void;
    }

    let {
        siteKey,
        class: className = 'hidden',
        onVerify,
        onExpire,
        onError,
    }: Props = $props();

    let container: HTMLDivElement | undefined = $state();
    let widgetId: string | undefined = $state();

    function getTurnstile(): TurnstileApi | undefined {
        return (window as unknown as { turnstile?: TurnstileApi }).turnstile;
    }

    export function reset(): void {
        const turnstile = getTurnstile();

        if (turnstile && widgetId) {
            turnstile.reset(widgetId);
        }
    }

    $effect(() => {
        const el = container;
        const key = siteKey;

        if (!el || !key) {
            return;
        }

        const turnstile = getTurnstile();

        if (!turnstile) {
            return;
        }

        let disposed = false;

        turnstile.ready(() => {
            if (disposed || !el) {
                return;
            }

            widgetId = turnstile.render(el, {
                sitekey: key,
                callback: (token: string) => onVerify?.(token),
                'expired-callback': () => onExpire?.(),
                'error-callback': () => onError?.(),
            });
        });

        return () => {
            disposed = true;

            if (widgetId) {
                turnstile.remove(widgetId);
                widgetId = undefined;
            }
        };
    });
</script>

<div bind:this={container} class={className}></div>
