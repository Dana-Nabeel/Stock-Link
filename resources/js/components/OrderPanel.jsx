import { useRef, useState } from 'react';
import { FailureNotice } from '@/components/FailureNotice';
import { Notice } from '@/components/Notice';
import { OrderLines, OrderNote } from '@/components/OrderLines';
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
            <OrderNote note={order.note} title={t('orders.note')} />
            <OrderLines order={order} />
        </>
    );
}

/**
 * Stories 7 and 15: one incoming order in the side panel (owner's choice, 2026-12-27) with the store's note, its lines
 * and the next step. After a step, and when a notification says an order
 * changed, the panel and the list behind it load again.
 */
export function OrderPanel({ id, news, onChanged }) {
    const { language, t } = useLanguage();
    const [version, setVersion] = useState(0);
    const answer = useAnswer(`/supplier/orders/${id}`, `${language}:${id}:${version}`, language, news);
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
