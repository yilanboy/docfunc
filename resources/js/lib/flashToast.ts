import { toast } from 'svelte-sonner';
import type { ToastStatus } from '@/types';

export function showToast(status: ToastStatus, message: string): void {
    switch (status) {
        case 'success':
            toast.success(message);
            break;
        case 'info':
            toast.info(message);
            break;
        case 'warning':
            toast.warning(message);
            break;
        case 'danger':
            toast.error(message);
            break;
    }
}
