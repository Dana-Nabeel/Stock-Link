import { useEffect, useState } from 'react';
import { get } from '@/lib/api';

let request = null;

/** The next page asks who is signed in again. Called at log in: the account kept before may be someone else's. */
export function forgetAccount() {
    request = null;
}

/**
 * The signed-in account for the page frame (sidebar header and menu), asked once per page load. Pages that need the
 * account to decide what to show (the home page) ask on their own, so a retry there does not depend on the frame.
 */
export function useAccount() {
    const [account, setAccount] = useState(null);

    useEffect(() => {
        let current = true;
        request ??= get('/me', 'en');
        request.then((answer) => {
            if (answer.status !== 200) {
                request = null;

                return;
            }
            if (current) {
                setAccount(answer.data);
            }
        });

        return () => {
            current = false;
        };
    }, []);

    return account;
}
