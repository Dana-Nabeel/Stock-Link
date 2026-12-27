import { useRef, useState } from 'react';
import { useLocation } from 'react-router';
import { useCart } from '@/lib/cart';

/** 32 random hexadecimal characters, inside the 8 to 100 the API accepts (spec 4.1). */
function newKey() {
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join(
        '',
    );
}

/** No clear answer arrived, so the orders may exist already: the next try must be the same request. */
const uncertain = (status) => status === 0 || status === 429 || status >= 500;

/**
 * Story 6: sends the cart with its note. A try that got no clear answer keeps its idempotency key, so sending again
 * returns the first orders instead of new ones (AC 6.5); any other answer, or a changed note, starts a new key.
 */
export function useCheckout() {
    const { submit, reload } = useCart();
    const visit = useLocation().key;
    const [note, setNote] = useState('');
    const [sending, setSending] = useState(false);
    const [answer, setAnswer] = useState(null);
    const attempt = useRef(null);

    const send = async () => {
        if (attempt.current?.note !== note) {
            attempt.current = { key: newKey(), note };
        }
        setSending(true);
        const result = await submit(attempt.current.key, note);
        setSending(false);
        setAnswer({ result, note, visit });
        if (uncertain(result.status)) {
            return;
        }
        attempt.current = null;
        if (result.status === 200 || result.status === 201) {
            setNote('');
        }
        reload();
    };

    const { result } = answer ?? {};
    const sent = result?.status === 200 || result?.status === 201;

    return {
        note,
        setNote,
        sending,
        send,
        // The confirmation belongs to this visit: choosing the cart in the menu again shows the cart.
        submitted: sent && answer.visit === visit ? { orders: result.data.details.orders, note: answer.note } : null,
        changes: result?.code === 'CartChanged' ? result.data.details.changes : [],
        failure: result && !sent && result.code !== 'CartChanged' ? result : null,
    };
}
