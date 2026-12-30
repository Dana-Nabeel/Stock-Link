import { ChevronRight, Inbox } from 'lucide-react';
import { useRef, useState } from 'react';
import { Link, Navigate, useNavigate, useParams, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Money } from '@/components/Money';
import { OrderPanel } from '@/components/OrderPanel';
import { OrderStatusPill } from '@/components/OrderStatusPill';
import { Pager } from '@/components/Pager';
import { IncomingOrdersSkeleton } from '@/components/PageSkeleton';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent } from '@/components/ui/sheet';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useNews } from '@/lib/notifications';
import { useAnswer } from '@/lib/useAnswer';

const PER_PAGE = 50;
const BASE = '/supplier/orders';

const Reference = ({ children }) => (
    <span dir="ltr" className="inline-block text-label text-graphite tabular-nums">
        {children}
    </span>
);

function OrderCard({ order, to }) {
    const { t } = useLanguage();

    return (
        <Link
            id={`order-${order.id}`}
            to={to}
            className="flex h-full flex-col gap-5 rounded-2xl border border-border shadow-box bg-surface p-5 transition-colors hover:border-accent hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span>
                <span className="flex items-start justify-between gap-3">
                    <span className="min-w-0 text-body font-bold break-words text-ink">
                        <bdi>{order.business_name}</bdi>
                    </span>
                    <OrderStatusPill status={order.status} />
                </span>
                <Reference>{order.reference}</Reference>
            </span>
            <span className="mt-auto flex items-center justify-between gap-3">
                <Money value={order.total} className="text-lead font-bold text-ink" />
                <span className="flex items-center gap-1 text-label font-medium text-accent-ink">
                    {t('orders.open')}
                    <ChevronRight className="size-4 rtl:rotate-180" aria-hidden="true" />
                </span>
            </span>
        </Link>
    );
}

function OrderRow({ order, to }) {
    return (
        <Link
            id={`order-${order.id}`}
            to={to}
            className="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-4 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring sm:flex-nowrap"
        >
            <span className="min-w-0 flex-1 basis-full sm:basis-0">
                <span className="block text-body font-bold break-words text-ink">
                    <bdi>{order.business_name}</bdi>
                </span>
                <Reference>{order.reference}</Reference>
            </span>
            <span className="sm:w-36">
                <OrderStatusPill status={order.status} className="inline-block" />
            </span>
            <span className="ms-auto text-end sm:ms-0 sm:w-28">
                <Money value={order.total} className="text-body font-bold text-ink" />
            </span>
            <ChevronRight className="size-4 shrink-0 text-accent-ink rtl:rotate-180" aria-hidden="true" />
        </Link>
    );
}

/**
 * Story 7: the orders stores sent to the logged-in supplier, newest first, as cards or a list. An order opens in a
 * panel beside them and has its own address, so it can be reopened or linked to.
 */
export default function SupplierOrdersPage() {
    const { language, t } = useLanguage();
    useTitle('orders.title');
    const { id } = useParams();
    const navigate = useNavigate();
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const [view, setView] = useView('orders');
    const news = useNews('order.submitted', 'order.cancelled_account_deactivated');
    const answer = useAnswer(`${BASE}?page=${page}`, `${language}:${page}:${version}`, language, news);
    const content = useRef(null);
    const heading = useRef(null);
    useReveal(content, [view, answer !== null]);
    // The panel keeps its order while it slides out.
    const [shown, setShown] = useState(id);
    if (id !== undefined && id !== shown) {
        setShown(id);
    }

    if (answer?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (answer?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const items = answer?.status === 200 ? answer.data.items : [];
    const total = answer?.status === 200 ? answer.data.total : 0;
    const linkTo = (order) => ({ pathname: `${BASE}/${order.id}`, search: search.toString() });
    const reload = () => setVersion((count) => count + 1);
    const returnFocus = (event) => {
        event.preventDefault();
        (document.getElementById(`order-${shown}`) ?? heading.current)?.focus();
    };

    return (
        <div>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 ref={heading} tabIndex={-1} className="text-title font-bold text-ink outline-none">
                        {t('orders.title')}
                    </h1>
                    <p className="mt-1 text-body text-graphite">
                        {answer?.status === 200 ? t('orders.count', { count: total }) : t('orders.lead')}
                    </p>
                </div>
                <ViewToggle view={view} onChange={setView} />
            </div>

            <div ref={content} className="mt-6">
                {answer === null && <IncomingOrdersSkeleton view={view} />}
                {answer !== null && answer.status !== 200 && (
                    <div className="space-y-4">
                        <FailureNotice outcome={answer} />
                        <Button variant="outline" onClick={reload}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {answer?.status === 200 && total === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                        <Inbox className="size-8 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">{t('orders.empty_title')}</p>
                        <p className="mt-1 max-w-md text-body text-graphite">{t('orders.empty_body')}</p>
                    </div>
                )}
                {items.length > 0 && (
                    <ul
                        aria-label={t('orders.title')}
                        className={
                            view === 'grid'
                                ? 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3'
                                : 'divide-y divide-border rounded-2xl border border-border shadow-box'
                        }
                    >
                        {items.map((order) => (
                            <li key={order.id} data-reveal>
                                {view === 'grid' ? (
                                    <OrderCard order={order} to={linkTo(order)} />
                                ) : (
                                    <OrderRow order={order} to={linkTo(order)} />
                                )}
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

            <Sheet
                open={id !== undefined}
                onOpenChange={(open) => !open && navigate({ pathname: BASE, search: search.toString() })}
            >
                <SheetContent closeLabel={t('orders.close')} className="gap-0" onCloseAutoFocus={returnFocus}>
                    <OrderPanel key={shown} id={shown} news={news} onChanged={reload} />
                </SheetContent>
            </Sheet>
        </div>
    );
}
