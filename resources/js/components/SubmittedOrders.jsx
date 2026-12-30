import { CircleCheck } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { Link } from 'react-router';
import { Money } from '@/components/Money';
import { Button } from '@/components/ui/button';
import { useLanguage } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';

/** AC 6.1: the orders a submission created, one per supplier with its reference, and the note as plain text. */
export function SubmittedOrders({ orders, note }) {
    const { t } = useLanguage();
    const content = useRef(null);
    const heading = useRef(null);
    useReveal(content, []);
    useEffect(() => heading.current?.focus(), []);

    return (
        <div ref={content} className="mx-auto max-w-3xl">
            <span className="flex size-12 items-center justify-center rounded-2xl bg-success-subtle text-success">
                <CircleCheck className="size-6" aria-hidden="true" />
            </span>
            <h1 ref={heading} tabIndex={-1} className="mt-5 text-title font-bold text-ink outline-none">
                {t('checkout.sent_title')}
            </h1>
            <p className="mt-2 text-lead text-graphite">{t('checkout.sent_body')}</p>

            <ul aria-label={t('checkout.sent_orders')} className="mt-6 space-y-3">
                {orders.map((order) => (
                    <li
                        key={order.reference}
                        data-reveal
                        className="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-2xl border border-border shadow-box p-5"
                    >
                        <div className="min-w-0">
                            <p className="text-body font-bold break-words text-ink">
                                <bdi>{order.business_name}</bdi>
                            </p>
                            <p className="text-label text-graphite">
                                {t('checkout.reference')}{' '}
                                <span dir="ltr" className="inline-block tabular-nums">
                                    {order.reference}
                                </span>
                            </p>
                        </div>
                        <div className="flex items-center gap-4">
                            <span className="rounded-full bg-warning-subtle px-3 py-0.5 text-caption font-medium text-warning">
                                {t('checkout.pending')}
                            </span>
                            <Money value={order.total} className="text-body font-bold text-ink" />
                        </div>
                    </li>
                ))}
            </ul>

            {note.trim() !== '' && (
                <div className="mt-3 rounded-2xl bg-surface-subtle p-5">
                    <h2 className="text-label font-bold text-ink">{t('checkout.your_note')}</h2>
                    <p dir="auto" className="mt-1 text-body break-words whitespace-pre-line text-graphite">
                        {note.trim()}
                    </p>
                </div>
            )}

            <Button asChild className="mt-6">
                <Link to="/store/suppliers">{t('checkout.continue')}</Link>
            </Button>
        </div>
    );
}
