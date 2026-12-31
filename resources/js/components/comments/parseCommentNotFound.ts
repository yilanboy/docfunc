import type { ToastPayload } from '@/types';

interface CommentNotFound {
    toast: ToastPayload;
    redirect?: string;
}

export function parseCommentNotFound(
    data: string,
): CommentNotFound | undefined {
    try {
        const { toast, redirect } = JSON.parse(data) as CommentNotFound;
        if (
            toast?.status !== 'danger' ||
            typeof toast.message !== 'string' ||
            !toast.message.trim()
        ) {
            return;
        }

        if (
            redirect !== undefined &&
            (typeof redirect !== 'string' ||
                !redirect.trim() ||
                new URL(redirect, location.href).origin !== location.origin)
        ) {
            return;
        }

        return { toast, redirect };
    } catch {
        return;
    }
}
