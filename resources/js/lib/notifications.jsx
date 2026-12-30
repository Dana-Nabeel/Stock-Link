import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router';
import { useAccount } from '@/lib/account';
import { get, post } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';
import { connectLive } from '@/lib/live';
import { noticePath, noticeText } from '@/lib/notice';

const PER_PAGE = 50;
const POLL_EVERY = 30_000;
const EMPTY = { answer: null, language: null, unread: 0 };

const NotificationsContext = createContext(null);

/**
 * Story 9: the signed-in user's newest notifications and unread count, read once for the frame, so the bell, its list
 * and the notifications page always agree. New ones arrive on the user's private channel and show a toast (ADR-0005).
 * While the channel is down the count is checked every 30 seconds, and when it returns the list is read again once.
 */
export function NotificationsProvider({ children }) {
    const { language, t } = useLanguage();
    const navigate = useNavigate();
    const role = useAccount()?.role;
    const [feed, setFeed] = useState(EMPTY);
    const [readIds, setReadIds] = useState(() => new Set());
    const [live, setLive] = useState(false);
    const [behind, setBehind] = useState(false);

    // What the last request and the live events agree on, readable between two renders.
    const latest = useRef(EMPTY);
    const marked = useRef(new Set());
    const arrived = useRef([]);
    const ticket = useRef(0);
    const loading = useRef(null);
    const missedSome = useRef(false);
    const handlers = useRef({});

    const show = useCallback((next) => {
        latest.current = next;
        setFeed(next);
    }, []);

    /** `true` when something may have been missed, so the list has to be read again. */
    const fallBehind = useCallback((value) => {
        missedSome.current = value;
        setBehind(value);
    }, []);

    const load = useCallback(() => {
        const mine = ++ticket.current;
        arrived.current = [];
        const run = async () => {
            const answer = await get('/notifications', language);
            if (mine !== ticket.current) {
                return answer.status;
            }
            if (answer.status !== 200) {
                // What is on the screen stays there; without anything to show, the failure is shown.
                if (latest.current.answer?.status !== 200 || latest.current.language !== language) {
                    show({ ...latest.current, answer, language });
                }
                fallBehind(true);

                return answer.status;
            }
            const { items, total, unread_count: unread } = answer.data;
            // Arrived or were opened while the answer was on its way, so the answer does not count them.
            const known = new Set(items.map((item) => item.id));
            const missed = arrived.current.filter((item) => !known.has(item.id));
            const opened = items.filter((item) => !item.is_read && marked.current.has(item.id));
            show({
                answer: {
                    ...answer,
                    data: {
                        ...answer.data,
                        items: [...missed, ...items].slice(0, PER_PAGE),
                        total: total + missed.length,
                    },
                },
                language,
                unread: Math.max(0, unread + missed.length - opened.length),
            });
            fallBehind(false);

            return answer.status;
        };
        loading.current = run();

        return loading.current;
    }, [language, show, fallBehind]);

    /** Asks for the count alone, and for the list only when the two differ. */
    const check = useCallback(async () => {
        await loading.current;
        const answer = await get('/notifications/unread-count', language);
        if (answer.status === 200 && answer.data.unread_count !== latest.current.unread) {
            return load();
        }

        return answer.status;
    }, [language, load]);

    const markRead = useCallback(
        async (item) => {
            if (item.is_read || marked.current.has(item.id)) {
                return;
            }
            const mark = (add) => {
                marked.current = new Set(marked.current);
                marked.current[add ? 'add' : 'delete'](item.id);
                setReadIds(marked.current);
            };
            mark(true);
            show({ ...latest.current, unread: Math.max(0, latest.current.unread - 1) });
            const answer = await post(`/notifications/${item.id}/read`, {}, language);
            if (answer.status !== 200) {
                mark(false);
                load();
            }
        },
        [language, load, show],
    );

    const receive = async (event) => {
        const feedNow = latest.current;
        const items = feedNow.answer?.data?.items ?? [];
        if ([...items, ...arrived.current].some((item) => item.id === event.id)) {
            return;
        }
        const item = {
            id: event.id,
            type: event.type,
            text: noticeText(t, event.type, event.data),
            status: event.data.status ?? null,
            order_id: event.order_id,
            registration_id: event.registration_id,
            is_read: false,
            created_at: new Date().toISOString(),
        };
        arrived.current = [item, ...arrived.current];
        if (feedNow.answer?.status === 200) {
            const data = feedNow.answer.data;
            show({
                ...feedNow,
                answer: {
                    ...feedNow.answer,
                    data: { ...data, items: [item, ...items].slice(0, PER_PAGE), total: data.total + 1 },
                },
                unread: feedNow.unread + 1,
            });
        }

        const { showNotice } = await import('@/lib/noticeToast');
        const path = noticePath(item, role);
        showNotice({
            item,
            text: item.text,
            close: t('notifications.close'),
            action: path && t(item.order_id ? 'notifications.open_order' : 'notifications.open_registration'),
            onAction: () => {
                markRead(item);
                navigate(path);
            },
        });
    };

    const signedOut = () => navigate('/login', { replace: true });
    const poll = async () => {
        const failed = missedSome.current || latest.current.answer?.status !== 200;
        const status = await (failed ? load() : check());
        if (status === 401) {
            signedOut();
        }
    };

    // The channel and the timer outlive a render; they always call the newest version of these.
    useEffect(() => {
        handlers.current = {
            item: receive,
            up: async () => {
                setLive(true);
                // A list that was already on its way counts as the one reload; the count then says if it was enough.
                await loading.current;
                await (missedSome.current ? load() : check());
            },
            down: () => {
                setLive(false);
                fallBehind(true);
            },
            late: () => missedSome.current && load(),
            signedOut,
            poll,
        };
    });

    useEffect(() => {
        load();
    }, [load]);

    const channel = feed.answer?.data?.channel ?? null;
    useEffect(() => {
        if (channel === null) {
            return undefined;
        }

        return connectLive(channel, {
            item: (event) => handlers.current.item(event),
            up: () => handlers.current.up(),
            down: () => handlers.current.down(),
            late: () => handlers.current.late(),
            signedOut: () => handlers.current.signedOut(),
        });
    }, [channel]);

    const polling = !live || behind;
    useEffect(() => {
        if (!polling) {
            return undefined;
        }
        const timer = setInterval(() => navigator.onLine && handlers.current.poll(), POLL_EVERY);

        return () => clearInterval(timer);
    }, [polling]);

    const value = useMemo(
        () => ({
            // Texts come in one language: after a switch nothing is shown until the new ones arrive.
            answer: feed.language === language ? feed.answer : null,
            newest: (types) => feed.answer?.data?.items?.find((item) => types.includes(item.type))?.id ?? null,
            loaded: feed.answer?.status === 200,
            unread: feed.unread,
            isRead: (item) => item.is_read || readIds.has(item.id),
            reload: () => {
                show({ ...latest.current, answer: null });
                load();
            },
            markRead,
        }),
        [feed, language, readIds, load, markRead, show],
    );

    return <NotificationsContext.Provider value={value}>{children}</NotificationsContext.Provider>;
}

export function useNotifications() {
    return useContext(NotificationsContext);
}

/**
 * Counts up when a notification of one of these types arrives, live or found after a lost connection, so the page it is about
 * can read its data again.
 */
export function useNews(...types) {
    const { newest, loaded } = useNotifications();
    const id = newest(types);
    const [seen, setSeen] = useState({ id: undefined, count: 0 });
    if (loaded && seen.id !== id) {
        setSeen({ id, count: seen.id === undefined ? 0 : seen.count + 1 });
    }

    return seen.count;
}
