import { BadgeCheck, Ban, Bell, Check, ClipboardCheck, Clock, Inbox, Package, X } from 'lucide-react';
import { Link } from 'react-router';
import { useAccount } from '@/lib/account';
import { useLanguage } from '@/lib/i18n';
import { noticeParts, noticePath, noticeTime } from '@/lib/notice';
import { cn } from '@/lib/utils';

const NAVY = 'bg-navy-2-subtle text-navy-2';
const TEAL = 'bg-success-subtle text-success';
const RED = 'bg-danger-subtle text-danger';

/** The colours follow the order status pills (design-system.md); the sentence beside the icon says the same in words. */
const looks = {
    'order.submitted': [Inbox, NAVY],
    'registration.submitted': [ClipboardCheck, NAVY],
    'order.cancelled_account_deactivated': [Ban, RED],
    confirmed: [Check, NAVY],
    ready: [Package, NAVY],
    completed: [BadgeCheck, TEAL],
    rejected: [X, RED],
    cancelled: [Clock, RED],
};

export function NoticeIcon({ item }) {
    const [Icon, tone] = looks[item.status] ?? looks[item.type] ?? [Bell, NAVY];

    return (
        <span aria-hidden="true" className={cn('flex size-9 shrink-0 items-center justify-center rounded-full', tone)}>
            <Icon className="size-4" />
        </span>
    );
}

/** Story 9: one notification; opening it marks it as read and goes to its order or registration request. */
export function NotificationItem({ item, read, onOpen }) {
    const { language, t } = useLanguage();
    const path = noticePath(item, useAccount()?.role);
    const [before, reference, after] = noticeParts(item.text);
    const className = cn(
        'flex w-full items-start gap-3 px-4 py-3.5 text-start transition-colors hover:bg-track focus-visible:-outline-offset-2',
        !read && 'bg-surface-subtle',
    );
    const content = (
        <>
            <NoticeIcon item={item} />
            <span className="min-w-0 flex-1">
                {/* The reason in it was written by a supplier: plain text, never HTML. */}
                <span className={cn('block text-label break-words text-ink', !read && 'font-bold')}>
                    {before}
                    {reference !== '' && (
                        <span dir="ltr" className="whitespace-nowrap">
                            {reference}
                        </span>
                    )}
                    {after}
                </span>
                <time dateTime={item.created_at} className="block text-caption text-graphite tabular-nums">
                    {noticeTime(item.created_at, language)}
                </time>
            </span>
            {!read && (
                <span className="mt-2 size-2 shrink-0 rounded-full bg-accent">
                    <span className="sr-only">{t('notifications.unread')}</span>
                </span>
            )}
        </>
    );

    return path === null ? (
        <button type="button" className={className} onClick={() => onOpen(item)}>
            {content}
        </button>
    ) : (
        <Link to={path} className={className} onClick={() => onOpen(item)}>
            {content}
        </Link>
    );
}
