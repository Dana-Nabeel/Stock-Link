import { ShoppingCart } from 'lucide-react';
import { useRef } from 'react';
import { Link, Navigate } from 'react-router';
import { CartChanges } from '@/components/CartChanges';
import { CartGroup } from '@/components/CartLines';
import { CheckoutPanel } from '@/components/CheckoutPanel';
import { FailureNotice } from '@/components/FailureNotice';
import { CartSkeleton } from '@/components/PageSkeleton';
import { SubmittedOrders } from '@/components/SubmittedOrders';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { useAccount } from '@/lib/account';
import { useCart } from '@/lib/cart';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useCheckout } from '@/lib/useCheckout';

/** A line the store owner has already fixed, or removed, is no longer listed as above the stock. */
function stillOpen(change, groups) {
    if (change.change !== 'insufficient_stock') {
        return true;
    }
    const line = groups.flatMap((group) => group.lines).find(({ id }) => id === change.line_id);

    return line !== undefined && line.quantity > change.stock;
}

/**
 * Story 5: the store owner's cart, one section per supplier with its lines and subtotal, and the grand total
 * (AC 5.1). Quantities change in place (AC 5.6) and lines can be removed (AC 5.7). Lines show as cards or a table.
 * Story 6: the summary beside them sends the cart; then the page shows the new orders, or what changed in the cart.
 */
export default function StoreCartPage() {
    const { t } = useLanguage();
    const account = useAccount();
    const { enabled, cart, reload } = useCart();
    const [view, setView] = useView('cart');
    useTitle('cart.title');
    const content = useRef(null);
    const loaded = cart?.status === 200;
    const checkout = useCheckout();
    useReveal(content, [view, loaded]);

    if (cart?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (cart?.status === 403 || (account !== null && account.role !== 'store')) {
        return <Navigate to="/home" replace />;
    }

    if (checkout.submitted) {
        return <SubmittedOrders {...checkout.submitted} />;
    }

    const data = loaded ? cart.data : null;
    const changes = data ? checkout.changes.filter((change) => stillOpen(change, data.groups)) : [];

    return (
        <div>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-title font-bold text-ink">{t('cart.title')}</h1>
                    <p className="mt-1 text-body text-graphite">
                        {data
                            ? t('cart.count', { count: data.line_count, suppliers: data.groups.length })
                            : t('cart.lead')}
                    </p>
                </div>
                <ViewToggle view={view} onChange={setView} />
            </div>

            <div ref={content} className="mt-6 space-y-4">
                {(cart === null || !enabled) && <CartSkeleton view={view} />}
                {cart !== null && !loaded && (
                    <div className="space-y-4">
                        <FailureNotice outcome={cart} />
                        <Button variant="outline" onClick={reload}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {changes.length > 0 && <CartChanges changes={changes} />}
                {data && data.line_count === 0 && checkout.failure && <FailureNotice outcome={checkout.failure} />}
                {data && data.line_count === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                        <ShoppingCart className="size-8 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">{t('cart.empty_title')}</p>
                        <p className="mt-1 max-w-md text-body text-graphite">{t('cart.empty_body')}</p>
                        <Button asChild className="mt-5">
                            <Link to="/store/suppliers">{t('cart.browse')}</Link>
                        </Button>
                    </div>
                )}
                {data && data.line_count > 0 && (
                    <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                        <div className="min-w-0 space-y-4">
                            {data.groups.map((group) => (
                                <CartGroup
                                    key={group.supplier.id}
                                    group={group}
                                    view={view}
                                    flagged={changes.map((change) => change.line_id)}
                                />
                            ))}
                            <p className="text-caption text-graphite">{t('cart.prices_note')}</p>
                        </div>
                        <CheckoutPanel cart={data} checkout={checkout} />
                    </div>
                )}
            </div>
        </div>
    );
}
