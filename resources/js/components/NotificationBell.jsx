import { Bell } from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { NotificationItem } from '@/components/NotificationItem';
import { NotificationsSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useLanguage } from '@/lib/i18n';
import { useNotifications } from '@/lib/notifications';

const SHOWN = 5;

/** Story 9: the bell with the unread count; it opens the newest notifications over the page (owner's choice, 2026-12-28). */
export function NotificationBell() {
    const { t } = useLanguage();
    const { answer, unread, isRead, markRead, reload } = useNotifications();
    const [open, setOpen] = useState(false);
    const items = answer?.status === 200 ? answer.data.items.slice(0, SHOWN) : [];

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger
                aria-label={t('notifications.bell', { count: unread })}
                className="relative flex size-10 shrink-0 items-center justify-center rounded-full bg-track text-ink transition-colors hover:bg-accent-subtle hover:text-accent-ink data-[state=open]:bg-accent-subtle data-[state=open]:text-accent-ink"
            >
                <Bell className="size-5" aria-hidden="true" />
                {unread > 0 && (
                    <span
                        data-unread-badge
                        className="absolute -end-1 -top-1 min-w-5 rounded-full bg-coral px-1 text-center text-caption leading-5 font-bold text-accent-foreground tabular-nums"
                    >
                        {unread > 99 ? '99+' : unread}
                    </span>
                )}
            </PopoverTrigger>
            <PopoverContent
                aria-labelledby="bell-title"
                collisionPadding={8}
                className="flex max-h-(--radix-popover-content-available-height) w-[min(25rem,calc(100vw-1rem))] flex-col overflow-hidden"
            >
                <div className="flex items-center justify-between gap-3 px-4 py-3">
                    <h2 id="bell-title" className="text-body font-bold text-ink">
                        {t('notifications.title')}
                    </h2>
                    {answer?.status === 200 && (
                        <span className="text-caption text-graphite tabular-nums">
                            {t('notifications.count', { count: unread })}
                        </span>
                    )}
                </div>
                <div className="min-h-0 flex-1 overflow-y-auto border-y border-border">
                    {answer === null && <NotificationsSkeleton rows={3} framed={false} />}
                    {answer !== null && answer.status !== 200 && (
                        <div className="space-y-3 p-4">
                            <FailureNotice outcome={answer} />
                            <Button variant="outline" onClick={reload}>
                                {t('status.retry')}
                            </Button>
                        </div>
                    )}
                    {answer?.status === 200 && items.length === 0 && (
                        <p className="px-4 py-8 text-center text-body text-graphite">
                            {t('notifications.empty_title')}
                        </p>
                    )}
                    {items.length > 0 && (
                        <ul aria-label={t('notifications.title')} className="divide-y divide-border">
                            {items.map((item) => (
                                <li key={item.id}>
                                    <NotificationItem
                                        item={item}
                                        read={isRead(item)}
                                        onOpen={(opened) => {
                                            setOpen(false);
                                            markRead(opened);
                                        }}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                <Link
                    to="/notifications"
                    onClick={() => setOpen(false)}
                    className="block px-4 py-3 text-center text-label font-bold text-accent-ink hover:bg-surface-subtle focus-visible:-outline-offset-2"
                >
                    {t('notifications.see_all')}
                </Link>
            </PopoverContent>
        </Popover>
    );
}
