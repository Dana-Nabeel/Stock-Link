import { ShoppingCart } from 'lucide-react';
import { useRef } from 'react';
import { Link, Navigate } from 'react-router';
import { CartGroup, CartTotal } from '@/components/CartLines';
import { FailureNotice } from '@/components/FailureNotice';
import { CartSkeleton } from '@/components/PageSkeleton';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { useAccount } from '@/lib/account';
import { useCart } from '@/lib/cart';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';

/**
 * Story 5: the store owner's cart, one section per supplier with its lines and subtotal, and the grand total
 * (AC 5.1). Quantities change in place (AC 5.6) and lines can be removed (AC 5.7). Lines show as cards or a table.
 */
export default function StoreCartPage() {
    const { t } = useLanguage();
    const account = useAccount();
    const { enabled, cart, reload } = useCart();
    const [view, setView] = useView('cart');
    useTitle('cart.title');
    const content = useRef(null);
    const loaded = cart?.status === 200;
    useReveal(content, [view, loaded]);

    if (cart?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (cart?.status === 403 || (account !== null && account.role !== 'store')) {
        return <Navigate to="/home" replace />;
    }

    const data = loaded ? cart.data : null;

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
                {data && data.groups.map((group) => <CartGroup key={group.supplier.id} group={group} view={view} />)}
                {data && data.line_count > 0 && (
                    <>
                        <CartTotal total={data.total} />
                        <p className="text-caption text-graphite">{t('cart.prices_note')}</p>
                    </>
                )}
            </div>
        </div>
    );
}
