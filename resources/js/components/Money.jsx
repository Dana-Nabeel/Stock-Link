import { cn } from '@/lib/utils';

/**
 * An amount in shekels (owner's decision, 2026-12-26): the number as the API sends it (two decimals), then ₪. The pair
 * is kept left to right in both languages, so "46.50 ₪" never turns around in Arabic.
 */
export function Money({ value, className }) {
    return (
        <span dir="ltr" className={cn('whitespace-nowrap tabular-nums', className)}>
            {value} ₪
        </span>
    );
}
