import { Money } from '@/components/Money';
import { useLanguage } from '@/lib/i18n';

/** The lines of an order and its total, as they were when it was sent (Stories 8 and 15). */
export function OrderLines({ order }) {
    const { t } = useLanguage();

    return (
        <div>
            <ul aria-label={t('orders.lines')} className="divide-y divide-border border-b border-border">
                {order.lines.map((line, index) => (
                    // Lines have no id of their own and never change or move.
                    <li key={index} className="flex items-start justify-between gap-4 py-3">
                        <div className="min-w-0">
                            <p className="text-body font-bold break-words text-ink">
                                <bdi>{line.product_name}</bdi>
                            </p>
                            <p className="text-label text-graphite">
                                <span className="tabular-nums">{line.quantity}</span> <bdi>{line.unit}</bdi> ×{' '}
                                <Money value={line.unit_price} />
                            </p>
                        </div>
                        <Money value={line.subtotal} className="text-body font-bold text-ink" />
                    </li>
                ))}
            </ul>
            <p className="flex justify-between gap-4 pt-4 text-lead font-bold text-ink">
                {t('orders.total')}
                <Money value={order.total} />
            </p>
        </div>
    );
}

/** The store's note as plain text with its line breaks; nothing when it wrote none. */
export function OrderNote({ note, title }) {
    if (note === null) {
        return null;
    }

    return (
        <section aria-labelledby="order-note-title" className="rounded-2xl bg-surface-subtle p-4">
            <h3 id="order-note-title" className="text-label font-bold text-ink">
                {title}
            </h3>
            <p dir="auto" className="mt-1 text-body break-words whitespace-pre-line text-graphite">
                {note}
            </p>
        </section>
    );
}
