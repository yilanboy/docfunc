import type { Attachment } from 'svelte/attachments';

export { cn } from 'cn';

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
