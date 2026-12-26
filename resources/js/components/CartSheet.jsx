import { ShoppingCart } from 'lucide-react';
import { Link } from 'react-router';
import { CartGroup, CartTotal } from '@/components/CartLines';
import { FailureNotice } from '@/components/FailureNotice';
import { CartSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCart } from '@/lib/cart';
import { useLanguage } from '@/lib/i18n';

/**
 * The quick cart (owner's choice, 2026-12-26): a button with the number of lines that opens the cart in a side panel
 * over the catalog, where lines can be changed or removed without leaving the page.
 */
export function CartSheet() {
    const { t } = useLanguage();
    const { cart, lineCount, reload } = useCart();

    return (
        <Sheet>
            <SheetTrigger asChild>
                <Button variant="outline" className="h-10 rounded-xl px-4">
                    <ShoppingCart className="size-4" aria-hidden="true" />
                    {t('cart.open', { count: lineCount })}
                </Button>
            </SheetTrigger>
            <SheetContent closeLabel={t('products.close')} className="gap-0 bg-canvas">
                <SheetHeader className="bg-surface">
                    <SheetTitle>{t('cart.title')}</SheetTitle>
                    <SheetDescription>{t('cart.sheet_lead')}</SheetDescription>
                </SheetHeader>
                <div className="flex-1 space-y-3 overflow-y-auto p-4">
                    {cart === null && <CartSkeleton view="compact" />}
                    {cart !== null && cart.status !== 200 && (
                        <div className="space-y-3">
                            <FailureNotice outcome={cart} />
                            <Button variant="outline" onClick={reload}>
                                {t('status.retry')}
                            </Button>
                        </div>
                    )}
                    {cart?.status === 200 && cart.data.line_count === 0 && (
                        <p className="rounded-2xl bg-surface p-6 text-center text-body text-graphite">
                            {t('cart.empty_title')}
                        </p>
                    )}
                    {cart?.status === 200 &&
                        cart.data.groups.map((group) => (
                            <CartGroup key={group.supplier.id} group={group} view="compact" />
                        ))}
                </div>
                <SheetFooter className="bg-surface">
                    {cart?.status === 200 && cart.data.line_count > 0 && <CartTotal total={cart.data.total} />}
                    <SheetClose asChild>
                        <Button asChild variant="outline">
                            <Link to="/store/cart">{t('cart.open_page')}</Link>
                        </Button>
                    </SheetClose>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
