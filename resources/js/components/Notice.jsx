import { CircleAlert, CircleCheck, Info } from 'lucide-react';
import { cn } from '@/lib/utils';

const tones = {
    info: { Icon: Info, className: 'bg-surface-subtle text-ink' },
    danger: { Icon: CircleAlert, className: 'bg-danger-subtle text-danger' },
    success: { Icon: CircleCheck, className: 'bg-success-subtle text-success' },
};

/** A short message inside a card; danger notices are announced as alerts. */
export function Notice({ tone = 'info', children, className }) {
    const { Icon, className: toneClass } = tones[tone];

    return (
        <div
            role={tone === 'danger' ? 'alert' : 'status'}
            className={cn('flex gap-3 rounded-2xl p-4', toneClass, className)}
        >
            <Icon className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <div className="text-sm leading-normal">{children}</div>
        </div>
    );
}
