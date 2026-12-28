import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The step that follows each status (domain model, section 4); the other statuses are final. */
const NEXT = { pending: 'confirmed', confirmed: 'ready', ready: 'completed' };
const ENDED = ['rejected', 'cancelled'];

function Actor({ entry }) {
    const { t } = useLanguage();

    return (
        <>
            {t(`history.actor_${entry.actor_role}`)}
            {entry.actor_business_name !== null && (
                <>
                    {' '}
                    <bdi>{entry.actor_business_name}</bdi>
                </>
            )}
        </>
    );
}

/** Why the supplier rejected the order, in its own words as plain text, or why the platform cancelled it. */
function Reason({ entry }) {
    const { t } = useLanguage();

    return (
        <p className="mt-2 rounded-xl bg-surface-subtle px-4 py-2.5 text-label break-words whitespace-pre-line text-graphite">
            <span className="font-bold text-ink">{t('history.reason')}</span>{' '}
            {entry.reason_text === null ? t(`history.reason_${entry.reason_code}`) : <bdi>{entry.reason_text}</bdi>}
        </p>
    );
}

function Step({ dot, last, current, children }) {
    return (
        <li aria-current={current ? 'step' : undefined} className="relative ps-8 pb-5 last:pb-0">
            <span aria-hidden="true" className={cn('absolute start-1 top-1.5 size-3.5 rounded-full', dot)} />
            {!last && <span aria-hidden="true" className="absolute start-2.5 top-6 bottom-0 w-0.5 bg-field-border" />}
            {children}
        </li>
    );
}

/**
 * Story 8: everything that happened to an order, oldest first, with who did it and when, then the step still to come
 * in a quiet tone (owner's choice, 2026-12-28).
 */
export function OrderTimeline({ timeline }) {
    const { language, t } = useLanguage();
    const time = new Intl.DateTimeFormat(language === 'ar' ? 'ar-u-nu-latn' : 'en-GB', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
    const next = NEXT[timeline.at(-1)?.status];

    return (
        <ol aria-label={t('history.timeline')}>
            {timeline.map((entry, index) => {
                const current = index === timeline.length - 1;
                const ended = ENDED.includes(entry.status);

                return (
                    // A status happens once in an order.
                    <Step
                        key={entry.status}
                        current={current}
                        last={current && next === undefined}
                        dot={cn(
                            ended ? 'bg-danger' : 'bg-accent',
                            current && 'ring-4',
                            current && (ended ? 'ring-danger-subtle' : 'ring-accent-subtle'),
                        )}
                    >
                        <p className="text-body font-bold text-ink">{t(`history.step_${entry.status}`)}</p>
                        <p className="text-caption text-graphite">
                            <time dateTime={entry.changed_at}>{time.format(new Date(entry.changed_at))}</time>
                            {' · '}
                            <Actor entry={entry} />
                        </p>
                        {entry.reason_code !== null && <Reason entry={entry} />}
                    </Step>
                );
            })}
            {next !== undefined && (
                <Step last dot="border-2 border-field-border bg-surface">
                    <p className="text-body font-medium text-graphite">{t(`history.next_${next}`)}</p>
                    <p className="text-caption text-graphite">{t('history.not_yet')}</p>
                </Step>
            )}
        </ol>
    );
}
