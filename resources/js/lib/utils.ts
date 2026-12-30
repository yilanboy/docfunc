import type { Attachment } from 'svelte/attachments';

export interface DebouncedFunction<Args extends unknown[]> {
    (...args: Args): void;
    cancel: () => void;
}

export { cn } from 'cn';

export function debounce<Args extends unknown[]>(
    fn: (...args: Args) => void,
    wait: number,
): DebouncedFunction<Args> {
    let timer: ReturnType<typeof setTimeout> | null = null;

    const debounced = (...args: Args): void => {
        if (timer !== null) {
            clearTimeout(timer);
        }

        timer = setTimeout(() => {
            timer = null;
            fn(...args);
        }, wait);
    };

    debounced.cancel = (): void => {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    };

    return debounced;
}

export function createHighlightCodeAttachment(
    track: () => unknown,
): Attachment<HTMLElement> {
    return (el) => {
        track();

        if (!el.querySelector('pre')) {
            return;
        }

        let cancelled = false;

        void import('@/shiki').then(({ highlightAllInElement }) => {
            if (!cancelled) {
                void highlightAllInElement(el);
            }
        });

        return () => {
            cancelled = true;
        };
    };
}
