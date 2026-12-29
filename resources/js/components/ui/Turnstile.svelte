<script lang="ts">
    import type { Attachment } from 'svelte/attachments';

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

    let widgetId: string | undefined;

    function getTurnstile(): TurnstileApi | undefined {
        return (window as unknown as { turnstile?: TurnstileApi }).turnstile;
    }

    export function reset(): void {
        const turnstile = getTurnstile();

        if (turnstile && widgetId) {
            turnstile.reset(widgetId);
        }
    }

    const attachTurnstile: Attachment<HTMLDivElement> = (el) => {
        const key = siteKey;

        if (!key) {
            return;
        }

        const turnstile = getTurnstile();

        if (!turnstile) {
            return;
        }

        let disposed = false;

        turnstile.ready(() => {
            if (disposed) {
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
    };
</script>

<div {@attach attachTurnstile} class={className}></div>
