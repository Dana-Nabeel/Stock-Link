import { useRef, useState } from 'react';
import { FailureNotice } from '@/components/FailureNotice';
import { Money } from '@/components/Money';
import { Notice } from '@/components/Notice';
import { OrderStatusPill } from '@/components/OrderStatusPill';
import { OrderStepDialog } from '@/components/OrderStepDialog';
import { OrderDetailsSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useLanguage } from '@/lib/i18n';
import { useAnswer } from '@/lib/useAnswer';

/** What the supplier can do next in each status (domain model, section 4); the other statuses are final. */
const STEPS = {
    pending: ['confirmation', 'rejection'],
    confirmed: ['readiness'],
    ready: ['completion'],
};

/** The answer of the last step; a shortage names each product that is short (AC 7.10). */
function Outcome({ outcome }) {
    const { t } = useLanguage();
    const lines = outcome.data.details?.lines ?? [];

    return (
        <Notice tone={outcome.status === 200 ? 'success' : 'danger'}>
            {outcome.message}
            {lines.length > 0 && (
                <ul className="mt-2 list-disc space-y-1 ps-5">
                    {lines.map((line) => (
                        <li key={line.product_id}>
                            <bdi className="font-bold">{line.name}</bdi>
                            {': '}
                            {t('orders.shortage', { stock: line.stock, quantity: line.quantity })}
                        </li>
                    ))}
                </ul>
            )}
        </Notice>
    );
}

function Details({ order }) {
    const { language, t } = useLanguage();
    const sent = new Intl.DateTimeFormat(language === 'ar' ? 'ar-u-nu-latn' : 'en-GB', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(new Date(order.created_at));

    return (
        <>
            <p className="text-label text-graphite">{t('orders.sent_at', { date: sent })}</p>
            {order.note !== null && (
                <section aria-labelledby="order-note-title" className="rounded-2xl bg-surface-subtle p-4">
                    <h3 id="order-note-title" className="text-label font-bold text-ink">
                        {t('orders.note')}
                    </h3>
                    <p dir="auto" className="mt-1 text-body break-words whitespace-pre-line text-graphite">
                        {order.note}
                    </p>
                </section>
            )}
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
        </>
    );
}

/**
 * Stories 7 and 15: one incoming order in the side panel (owner's choice, 2026-12-27) with the store's note, its lines
 * and the next step. After a step the panel and the list behind it load again.
 */
export function OrderPanel({ id, onChanged }) {
    const { language, t } = useLanguage();
    const [version, setVersion] = useState(0);
    const answer = useAnswer(`/supplier/orders/${id}`, `${language}:${id}:${version}`, language);
    const [outcome, setOutcome] = useState(null);
    const [asked, setAsked] = useState({ step: null, open: false });
    const result = useRef(null);
    const opener = useRef(null);
    const answered = useRef(false);

    const order = answer?.status === 200 ? answer.data : null;
    const steps = order ? (STEPS[order.status] ?? []) : [];

    const ask = (step) => (event) => {
        opener.current = event.currentTarget;
        answered.current = false;
        setAsked({ step, open: true });
    };
    const settle = (answerOfStep) => {
        answered.current = true;
        setOutcome(answerOfStep);
        setAsked((current) => ({ ...current, open: false }));
        // A shortage changes nothing; every other answer means the order is not what the panel shows.
        if (answerOfStep.code !== 'InsufficientStock') {
            setVersion((count) => count + 1);
            onChanged();
        }
    };
    // After an answer the focus goes to it; after going back, to the button that asked.
    const settleFocus = (event) => {
        event.preventDefault();
        (answered.current ? result.current : opener.current)?.focus();
    };

    return (
        <>
            <SheetHeader>
                {order && <OrderStatusPill status={order.status} />}
                <SheetTitle className="text-title break-words">
                    {order ? <bdi>{order.business_name}</bdi> : t('orders.details')}
                </SheetTitle>
                <SheetDescription>
                    {order ? (
                        <span dir="ltr" className="inline-block tabular-nums">
                            {order.reference}
                        </span>
                    ) : (
                        t('orders.details_lead')
                    )}
                </SheetDescription>
            </SheetHeader>
            <div className="flex-1 space-y-5 overflow-y-auto px-6 pb-6">
                <div ref={result} tabIndex={-1} className="outline-none empty:hidden">
                    {outcome && <Outcome outcome={outcome} />}
                </div>
                {answer === null && <OrderDetailsSkeleton />}
                {answer !== null && order === null && (
                    <div className="space-y-4">
                        <FailureNotice outcome={answer} />
                        {answer.status !== 404 && (
                            <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                                {t('status.retry')}
                            </Button>
                        )}
                    </div>
                )}
                {order && <Details order={order} />}
            </div>
            {steps.length > 0 && (
                <SheetFooter className="border-t border-border sm:flex-row">
                    {steps.map((step) => (
                        <Button
                            key={step}
                            variant={step === 'rejection' ? 'outline' : 'default'}
                            className="sm:flex-1"
                            onClick={ask(step)}
                        >
                            {t(`orders.${step}`)}
                        </Button>
                    ))}
                </SheetFooter>
            )}
            <OrderStepDialog
                orderId={id}
                step={asked.step}
                open={asked.open}
                onOpenChange={(open) => setAsked((current) => ({ ...current, open }))}
                onAnswer={settle}
                onCloseAutoFocus={settleFocus}
            />
        </>
    );
}
