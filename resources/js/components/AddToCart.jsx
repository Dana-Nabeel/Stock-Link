import { ShoppingCart } from 'lucide-react';
import { useState } from 'react';
import { QuantityStepper } from '@/components/QuantityStepper';
import { Button } from '@/components/ui/button';
import { cartFailure, useCart } from '@/lib/cart';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Story 5 on a catalog card or row: a quantity and "add to cart". The answer is said under it: added, or why not
 * (not enough stock, with what is left; no longer available; not a valid quantity).
 */
export function AddToCart({ product, compact = false }) {
    const { t } = useLanguage();
    const { add } = useCart();
    const [quantity, setQuantity] = useState('1');
    const [sending, setSending] = useState(false);
    const [answer, setAnswer] = useState(null);

    const send = async () => {
        setSending(true);
        const result = await add(product.id, Number.parseInt(quantity, 10) || 0);
        setSending(false);
        if (result.status === 200) {
            setQuantity('1');
            setAnswer({ ok: true, text: t('cart.added') });
        } else {
            setAnswer({ ok: false, text: cartFailure(result, t) });
        }
    };

    return (
        <div className={cn('flex flex-col gap-2', compact && 'items-end')}>
            <div className="flex flex-wrap items-center gap-2">
                <QuantityStepper
                    name={product.name}
                    value={quantity}
                    busy={sending}
                    invalid={answer?.ok === false}
                    onChange={(value) => {
                        setQuantity(value);
                        setAnswer(null);
                    }}
                />
                <Button
                    type="button"
                    size="sm"
                    className="h-10 rounded-xl px-4"
                    onClick={send}
                    aria-busy={sending}
                    disabled={sending}
                >
                    <ShoppingCart className="size-4" aria-hidden="true" />
                    {sending ? t('status.sending') : t('cart.add')}
                </Button>
            </div>
            <p aria-live="polite" className={cn('min-h-5 text-caption', answer?.ok ? 'text-success' : 'text-danger')}>
                {answer?.text}
            </p>
        </div>
    );
}
