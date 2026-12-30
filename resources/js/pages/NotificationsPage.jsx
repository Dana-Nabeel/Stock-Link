import { BellOff } from 'lucide-react';
import { useRef, useState } from 'react';
import { Navigate, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { NotificationItem } from '@/components/NotificationItem';
import { NotificationsSkeleton } from '@/components/PageSkeleton';
import { Pager } from '@/components/Pager';
import { Button } from '@/components/ui/button';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useNotifications } from '@/lib/notifications';
import { useAnswer } from '@/lib/useAnswer';

const PER_PAGE = 50;

function List({ answer, page, onPage, onRetry }) {
    const { t } = useLanguage();
    const { unread, isRead, markRead } = useNotifications();
    const list = useRef(null);
    const shown = answer?.status === 200;
    // The list enters when it loads or turns a page, not again for each notification that arrives while it is open.
    useReveal(list, [shown, page]);

    const items = shown ? answer.data.items : [];
    const total = shown ? answer.data.total : 0;

    return (
        <div className="mx-auto max-w-4xl">
            <h1 className="text-title font-bold text-ink">{t('notifications.title')}</h1>
            <p className="mt-1 text-body text-graphite tabular-nums">
                {shown && total > 0 ? t('notifications.count_of', { count: unread, total }) : t('notifications.lead')}
            </p>
            <div ref={list} className="mt-6">
                {answer === null && <NotificationsSkeleton />}
                {answer !== null && !shown && (
                    <div className="space-y-4">
                        <FailureNotice outcome={answer} />
                        <Button variant="outline" onClick={onRetry}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {shown && total === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-10 text-center">
                        <BellOff className="size-6 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">{t('notifications.empty_title')}</p>
                        <p className="mt-1 text-body text-graphite">{t('notifications.empty_body')}</p>
                    </div>
                )}
                {items.length > 0 && (
                    <ul
                        aria-label={t('notifications.title')}
                        className="divide-y divide-border overflow-hidden rounded-2xl border border-border shadow-box"
                    >
                        {items.map((item) => (
                            <li key={item.id} data-reveal>
                                <NotificationItem item={item} read={isRead(item)} onOpen={markRead} />
                            </li>
                        ))}
                    </ul>
                )}
                <Pager
                    page={page}
                    pages={Math.ceil(total / PER_PAGE)}
                    label={t('notifications.pages')}
                    onChange={onPage}
                />
            </div>
        </div>
    );
}

/** The newest page is the one the bell already holds, so it stays live and is not asked for twice. */
function NewestPage({ onPage }) {
    const { answer, reload } = useNotifications();

    return answer?.status === 401 ? (
        <Navigate to="/login" replace />
    ) : (
        <List answer={answer} page={1} onPage={onPage} onRetry={reload} />
    );
}

function OlderPage({ page, onPage }) {
    const { language } = useLanguage();
    const [version, setVersion] = useState(0);
    const answer = useAnswer(`/notifications?page=${page}`, `${language}:${page}:${version}`, language);

    return answer?.status === 401 ? (
        <Navigate to="/login" replace />
    ) : (
        <List answer={answer} page={page} onPage={onPage} onRetry={() => setVersion((count) => count + 1)} />
    );
}

/** Story 9: everything the signed-in user was notified of, newest first, 50 a page. */
export default function NotificationsPage() {
    useTitle('notifications.title');
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const onPage = (number) => setSearch(number > 1 ? `?page=${number}` : '');

    return page === 1 ? <NewestPage onPage={onPage} /> : <OlderPage page={page} onPage={onPage} />;
}
