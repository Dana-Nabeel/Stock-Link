import { useRef } from 'react';
import { useLanguage } from '@/lib/i18n';
import { useCalendarEntrance } from '@/lib/motion/useCalendarEntrance';
import { useToday } from '@/lib/today';
import { cn } from '@/lib/utils';

/** The days are plain dates, so they are named in UTC: the device's zone cannot move them. */
const naming = (language, options) =>
    new Intl.DateTimeFormat(language === 'ar' ? 'ar-u-ca-gregory-nu-latn' : 'en-GB', { timeZone: 'UTC', ...options });

/**
 * The current month at the foot of the sidebar (Story 17, design-system.md, "Sidebar"): today's number stands large
 * and faint behind the days. For a screen reader it is one image named with today's full date.
 */
export function SidebarCalendar() {
    const { language, t } = useLanguage();
    const [year, month, today] = useToday().split('-').map(Number);
    const root = useRef(null);
    useCalendarEntrance(root);

    const date = (day) => new Date(Date.UTC(year, month - 1, day));
    const name = (options) => naming(language, options).format(date(today));
    const names = {
        weekday: name({ weekday: 'long' }),
        month: name({ month: 'long' }),
        day: today,
        year,
    };
    const narrow = naming(language, { weekday: 'narrow' });
    const length = new Date(Date.UTC(year, month, 0)).getUTCDate();
    const before = (date(1).getUTCDay() + 1) % 7; // the week starts on Saturday

    return (
        <div
            ref={root}
            data-calendar
            role="img"
            aria-label={t('calendar.today', names)}
            tabIndex={-1}
            className="relative flex min-h-0 flex-col overflow-x-hidden overflow-y-auto px-4 pb-3 outline-none"
        >
            <svg
                data-large-number
                aria-hidden="true"
                viewBox="0 0 200 150"
                className="pointer-events-none absolute end-0 bottom-0 h-38 fill-navy-2 font-bold"
            >
                <text
                    x={language === 'ar' ? 0 : 200}
                    y="146"
                    fontSize="190"
                    textAnchor={language === 'ar' ? 'start' : 'end'}
                    direction="ltr"
                >
                    {today}
                </text>
            </svg>
            <p
                aria-hidden="true"
                data-title
                data-enter
                className="relative shrink-0 px-2 pb-2 text-label font-bold text-accent-foreground"
            >
                {t('calendar.title', names)}
            </p>
            <div
                aria-hidden="true"
                className="relative grid min-h-35 grid-cols-7 text-center text-caption text-sidebar-ink"
                style={{
                    gridTemplateRows: `repeat(${Math.ceil((before + length) / 7) + 1}, minmax(1.25rem, 1.75rem))`,
                }}
            >
                {[6, 7, 8, 9, 10, 11, 12].map((offset) => (
                    // 1 January 2023 was a Sunday, so the 7th was a Saturday.
                    <span key={offset} data-weekday data-enter className="self-center">
                        {narrow.format(new Date(Date.UTC(2023, 0, offset + 1)))}
                    </span>
                ))}
                {Array.from({ length }, (_, index) => index + 1).map((day) => (
                    <span
                        key={day}
                        data-day={day}
                        data-today={day === today ? '' : undefined}
                        data-enter
                        style={day === 1 ? { gridColumnStart: before + 1 } : undefined}
                        className={cn(
                            'flex aspect-square h-full items-center justify-center justify-self-center tabular-nums',
                            day === today && 'rounded-full bg-accent font-bold text-accent-foreground',
                        )}
                    >
                        {day}
                    </span>
                ))}
            </div>
        </div>
    );
}
