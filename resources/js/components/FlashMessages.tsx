import { usePage } from '@inertiajs/react';
import { Alert } from '@/components/ui/Alert';
import type { SharedProps } from '@/types';

export function FlashMessages() {
    const { flash, status } = usePage<SharedProps>().props;

    if (!flash.success && !flash.error && !flash.info && !status) {
        return null;
    }

    return (
        <div className="mb-5 space-y-2.5" aria-live="polite">
            {flash.success && <Alert tone="success">{flash.success}</Alert>}
            {flash.error && <Alert tone="error">{flash.error}</Alert>}
            {flash.info && <Alert tone="info">{flash.info}</Alert>}
            {status && <Alert tone="success">{status}</Alert>}
        </div>
    );
}
