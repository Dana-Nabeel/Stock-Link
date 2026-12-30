import { ArrowRight, ReceiptText } from 'lucide-react';
import { useRef, useState } from 'react';
import { Link, Navigate, useParams, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Money } from '@/components/Money';
import { OrderLines, OrderNote } from '@/components/OrderLines';
import { OrderStatusPill } from '@/components/OrderStatusPill';
import { OrderTimeline } from '@/components/OrderTimeline';
import { HistoryOrderSkeleton, HistorySkeleton } from '@/components/PageSkeleton';
import { Pager } from '@/components/Pager';
import { Button } from '@/components/ui/button';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useNews } from '@/lib/notifications';
import { useAnswer } from '@/lib/useAnswer';
import { cn } from '@/lib/utils';

const PER_PAGE = 50;
const API = '/orders';
const BASE = '/store/orders';

function OrderRow({ order, to, open }) {
    return (
        <Link
            to={to}
            aria-current={open ? 'true' : undefined}
            className={cn(
                'block rounded-2xl border border-border shadow-box px-4 py-3 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring',
                open && 'border-accent bg-surface-subtle',
            )}
        >
            <span className="flex items-start justify-between gap-3">
                <span className="min-w-0 text-body font-bold break-words text-ink">
                    <bdi>{order.business_name}</bdi>
                </span>
                <OrderStatusPill status={order.status} forStore />
            </span>
            <span className="mt-1 flex items-center justify-between gap-3">
                <span dir="ltr" className="text-label text-graphite tabular-nums">
                    {order.reference}
                </span>
                <Money value={order.total} className="text-body font-bold text-ink" />
            </span>
        </Link>
    );
}

/** One order: where it stands, its timeline, the store's own note and the lines with the total. */
function Details({ id, back, news }) {
    const { language, t } = useLanguage();
    const [attempt, setAttempt] = useState(0);
    const answer = useAnswer(`${API}/${id}`, `${id}:${attempt}`, language, news);
    const order = answer?.status === 200 ? answer.data : null;

    return (
        <div>
            <Link
                to={back}
                className="mb-4 inline-flex items-center gap-1.5 text-label font-medium text-accent-ink lg:hidden"
            >
                <ArrowRight className="size-4 ltr:rotate-180" aria-hidden="true" />
                {t('history.back')}
            </Link>
            {answer === null && <HistoryOrderSkeleton />}
            {answer !== null && order === null && (
                <div className="space-y-4">
                    <FailureNotice outcome={answer} />
                    {answer.status !== 404 && (
                        <Button variant="outline" onClick={() => setAttempt((count) => count + 1)}>
                            {t('status.retry')}
                        </Button>
                    )}
                </div>
            )}
            {order && (
                <div className="space-y-6 rounded-2xl border border-border shadow-box p-5 sm:p-6">
                    <div>
                        <OrderStatusPill status={order.status} forStore className="block" />
                        <h2 className="mt-2 text-title font-bold break-words text-ink">
                            <bdi>{order.business_name}</bdi>
                        </h2>
                        <p>
                            <span dir="ltr" className="inline-block text-label text-graphite tabular-nums">
                                {order.reference}
                            </span>
                        </p>
                    </div>
                    <div>
                        <h3 className="mb-3 text-label font-bold text-ink">{t('history.timeline')}</h3>
                        <OrderTimeline timeline={order.timeline} />
                    </div>
                    <OrderNote note={order.note} title={t('checkout.your_note')} />
                    <div>
                        <h3 className="text-label font-bold text-ink">{t('orders.lines')}</h3>
                        <OrderLines order={order} />
                    </div>
                </div>
            )}
        </div>
    );
}

/**
 * Story 8: the store's orders, newest first, with the chosen order beside them (owner's choice, 2026-12-28); below
 * 1024px the order takes the whole width. Each order has its own address, so it can be reopened or linked to.
 */
export default function StoreOrdersPage() {
    const { language, t } = useLanguage();
    useTitle('history.title');
    const { id } = useParams();
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const news = useNews('order.status_changed', 'order.cancelled_account_deactivated');
    const answer = useAnswer(`${API}?page=${page}`, `${language}:${page}:${version}`, language, news);
    const list = useRef(null);
    useReveal(list, [answer !== null]);

    if (answer?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (answer?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const items = answer?.status === 200 ? answer.data.items : [];
    const total = answer?.status === 200 ? answer.data.total : 0;
    const to = (path) => ({ pathname: path, search: search.toString() });

    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-8">
            <section aria-labelledby="history-title" className={cn(id && 'hidden lg:block')}>
                <h1 id="history-title" className="text-title font-bold text-ink">
                    {t('history.title')}
                </h1>
                <p className="mt-1 text-body text-graphite">
                    {answer?.status === 200 ? t('history.count', { count: total }) : t('history.lead')}
                </p>

                <div ref={list} className="mt-5">
                    {answer === null && <HistorySkeleton />}
                    {answer !== null && answer.status !== 200 && (
                        <div className="space-y-4">
                            <FailureNotice outcome={answer} />
                            <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                                {t('status.retry')}
                            </Button>
                        </div>
                    )}
                    {answer?.status === 200 && total === 0 && (
                        <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-10 text-center">
                            <ReceiptText className="size-6 text-graphite" aria-hidden="true" />
                            <p className="mt-3 text-lead font-medium text-ink">{t('history.empty_title')}</p>
                            <p className="mt-1 text-body text-graphite">{t('history.empty_body')}</p>
                            <Button asChild className="mt-5">
                                <Link to="/store/suppliers">{t('home.open_suppliers')}</Link>
                            </Button>
                        </div>
                    )}
                    {items.length > 0 && (
                        <ul aria-label={t('history.title')} className="space-y-2">
                            {items.map((order) => (
                                <li key={order.id} data-reveal>
                                    <OrderRow
                                        order={order}
                                        to={to(`${BASE}/${order.id}`)}
                                        open={String(order.id) === id}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                    <Pager
                        page={page}
                        pages={Math.ceil(total / PER_PAGE)}
                        label={t('orders.pages')}
                        onChange={(number) => setSearch(number > 1 ? `?page=${number}` : '')}
                    />
                </div>
            </section>

            <section
                aria-label={t('orders.details')}
                className={cn('lg:sticky lg:top-8 lg:self-start', !id && 'hidden lg:block')}
            >
                {id ? (
                    <Details key={`${id}:${language}`} id={id} back={to(BASE)} news={news} />
                ) : (
                    (answer === null || total > 0) && (
                        <div className="flex min-h-48 flex-col items-center justify-center rounded-2xl border border-dashed border-border px-6 py-10 text-center">
                            <p className="text-body text-graphite">{t('history.choose')}</p>
                        </div>
                    )
                )}
            </section>
        </div>
    );
}
