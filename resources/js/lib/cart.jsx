import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { get, request } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';

const CartContext = createContext(null);

/**
 * Story 5: the store owner's cart, read once for the signed-in frame and read again after every change, so the
 * sidebar count, the cart page and the quick panel always show the same cart. `cart` is null while it loads, then
 * the answer of GET /api/cart ({status, data}).
 */
export function CartProvider({ enabled, children }) {
    const { language } = useLanguage();
    const [cart, setCart] = useState(null);
    const [version, setVersion] = useState(0);

    useEffect(() => {
        if (!enabled) {
            return undefined;
        }
        let current = true;
        get('/cart', language).then((answer) => current && setCart(answer));

        return () => {
            current = false;
        };
    }, [enabled, language, version]);

    const reload = useCallback(() => setVersion((count) => count + 1), []);

    const change = useCallback(
        async (method, path, body) => {
            const result = await request(method, path, body, language);
            if (result.status !== 422 && result.status !== 0) {
                const answer = await get('/cart', language);
                setCart(answer);
            }

            return result;
        },
        [language],
    );

    const value = useMemo(
        () => ({
            enabled,
            cart,
            reload,
            lineCount: cart?.status === 200 ? cart.data.line_count : 0,
            add: (productId, quantity) => change('POST', '/cart/lines', { product_id: productId, quantity }),
            setQuantity: (lineId, quantity) => change('PATCH', `/cart/lines/${lineId}`, { quantity }),
            remove: (lineId) => change('DELETE', `/cart/lines/${lineId}`, {}),
            // Story 6: the caller shows the answer first, then reloads the cart, which may be empty by then.
            submit: (key, note) => request('POST', '/orders', { note }, language, { 'Idempotency-Key': key }),
        }),
        [enabled, cart, reload, change, language],
    );

    return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
    return useContext(CartContext);
}

/** The message under a product or a line after a cart change that did not go through. */
export function cartFailure(result, t) {
    if (result.status === 0) {
        return t('status.network_title');
    }
    if (result.code === 'InsufficientStock') {
        return t('cart.stock_left', { stock: result.data.details.stock, in_cart: result.data.details.in_cart });
    }

    return result.errors.quantity ?? result.errors.cart ?? result.message;
}
