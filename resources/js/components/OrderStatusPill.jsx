import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const tones = {
    pending: 'bg-warning-subtle text-warning',
    confirmed: 'bg-navy-2-subtle text-navy-2',
    ready: 'bg-navy-2-subtle text-navy-2',
    completed: 'bg-success-subtle text-success',
    rejected: 'bg-danger-subtle text-danger',
    cancelled: 'bg-danger-subtle text-danger',
};

/**
 * An order's status in words, tinted by what it means (design-system.md, status colours). A pending order waits for the
 * supplier, so the store (`forStore`) reads that in its own words.
 */
export function OrderStatusPill({ status, forStore = false, className }) {
    const { t } = useLanguage();

    return (
        <span
            className={cn('w-fit shrink-0 rounded-full px-3 py-0.5 text-caption font-medium', tones[status], className)}
        >
            {t(forStore && status === 'pending' ? 'checkout.pending' : `orders.status_${status}`)}
        </span>
    );
}
