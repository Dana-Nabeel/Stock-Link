import { useCallback, useEffect, useState } from 'react';
import { request } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';

const CHANNEL = 'stocklink.session';
const LOGGED_OUT = 'logged-out';

/**
 * Story 16: logs this browser out. `status` is `idle`, `sending`, `failed` or `left`; once it is `left` the frame shows
 * nothing, and the log in page is loaded anew, so nothing of the account stays in the page's memory. The browser's
 * other tabs are told and leave too. Only 204, and 401 for a session that had already ended, count as logged out.
 */
export function useLogout() {
    const { language } = useLanguage();
    const [status, setStatus] = useState('idle');

    const leave = useCallback(() => {
        setStatus('left');
        window.location.replace('/login');
    }, []);

    useEffect(() => {
        const tabs = new BroadcastChannel(CHANNEL);
        tabs.onmessage = ({ data }) => data === LOGGED_OUT && leave();
        // The Back button can bring a kept page back as it was, although its session may have ended since.
        const restored = ({ persisted }) => {
            if (persisted) {
                setStatus('left');
                window.location.reload();
            }
        };
        window.addEventListener('pageshow', restored);

        return () => {
            tabs.close();
            window.removeEventListener('pageshow', restored);
        };
    }, [leave]);

    const logOut = useCallback(async () => {
        setStatus('sending');
        const answer = await request('DELETE', '/sessions/current', {}, language);
        if (answer.status !== 204 && answer.status !== 401) {
            setStatus('failed');

            return;
        }
        const tabs = new BroadcastChannel(CHANNEL);
        tabs.postMessage(LOGGED_OUT);
        tabs.close();
        leave();
    }, [language, leave]);

    return { status, logOut };
}
