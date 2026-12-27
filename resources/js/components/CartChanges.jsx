import { TriangleAlert } from 'lucide-react';
import { Money } from '@/components/Money';
import { useLanguage } from '@/lib/i18n';

/** The confirmation dialog moves the focus here when it closes. */
export const CHANGES_ID = 'cart-changes';

/** What changed in one line (AC 6.9–6.11); the prices keep their own direction inside the sentence. */
function Change({ change }) {
    const { t } = useLanguage();

    return (
        <li>
            <bdi className="font-bold">{change.name}</bdi>
            {': '}
            {change.change === 'price_changed' && (
                <>
                    {t('checkout.price_from')} <Money value={change.old_price} /> {t('checkout.price_to')}{' '}
                    <Money value={change.new_price} />
                </>
            )}
            {change.change === 'unavailable' && t('checkout.unavailable')}
            {change.change === 'insufficient_stock' &&
                t('checkout.insufficient_stock', { stock: change.stock, quantity: change.quantity })}
        </li>
    );
}

/** The differences found at submission, in one notice: no order was sent. */
export function CartChanges({ changes }) {
    const { t } = useLanguage();

    return (
        <div
            id={CHANGES_ID}
            role="alert"
            tabIndex={-1}
            className="flex gap-3 rounded-2xl bg-warning-subtle p-5 text-warning outline-none"
        >
            <TriangleAlert className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <div className="text-label">
                <p className="text-body font-bold">{t('checkout.changed_title')}</p>
                <p>{t('checkout.changed_body')}</p>
                <ul className="mt-2 list-disc space-y-1 ps-5">
                    {changes.map((change) => (
                        <Change key={`${change.line_id}-${change.change}`} change={change} />
                    ))}
                </ul>
            </div>
        </div>
    );
}
