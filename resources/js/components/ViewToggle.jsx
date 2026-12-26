import { LayoutGrid, List } from 'lucide-react';
import { useState } from 'react';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const VIEWS = [
    { value: 'grid', Icon: LayoutGrid, key: 'view.grid' },
    { value: 'list', Icon: List, key: 'view.list' },
];

function stored(name) {
    try {
        return globalThis.localStorage?.getItem(`stocklink.view.${name}`) === 'list' ? 'list' : 'grid';
    } catch {
        return 'grid';
    }
}

/** The page's chosen view ('grid' or 'list'), kept on this device for the next visit (owner's request, Story 4). */
export function useView(name) {
    const [view, setView] = useState(() => stored(name));

    const choose = (value) => {
        setView(value);
        try {
            globalThis.localStorage?.setItem(`stocklink.view.${name}`, value);
        } catch {
            // Private browsing can refuse storage; the choice then lasts for this visit only.
        }
    };

    return [view, choose];
}

/** Two pressed-state buttons that switch a page between cards and a list. */
export function ViewToggle({ view, onChange }) {
    const { t } = useLanguage();

    return (
        <div
            role="group"
            aria-label={t('view.label')}
            className="inline-flex rounded-xl border border-field-border bg-surface p-1"
        >
            {VIEWS.map(({ value, Icon, key }) => (
                <button
                    key={value}
                    type="button"
                    aria-pressed={view === value}
                    onClick={() => onChange(value)}
                    className={cn(
                        'flex items-center gap-2 rounded-lg px-3 py-1.5 text-label font-medium transition-colors',
                        'focus-visible:outline-2 focus-visible:outline-ring',
                        view === value
                            ? 'bg-sidebar text-accent-foreground'
                            : 'text-graphite hover:bg-track hover:text-ink',
                    )}
                >
                    <Icon className="size-4" aria-hidden="true" />
                    {t(key)}
                </button>
            ))}
        </div>
    );
}
