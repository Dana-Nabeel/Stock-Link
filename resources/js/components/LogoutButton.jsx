import { LogOut } from 'lucide-react';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const places = {
    sidebar:
        'w-full gap-3 rounded-full px-5 py-3 text-sidebar-ink hover:bg-navy-2 hover:text-accent-foreground focus-visible:outline-focus-on-dark',
    header: 'h-10 min-w-10 shrink-0 justify-center gap-2 rounded-full bg-track text-ink hover:bg-accent-subtle hover:text-accent-ink sm:px-4 lg:hidden',
};

/**
 * Story 16: at the bottom of the sidebar, and beside the bell where the sidebar is hidden (owner's choice, 2026-12-30).
 * On a phone the header has room for the icon only; its text is still read out.
 */
export function LogoutButton({ place, sending, onLogout }) {
    const { t } = useLanguage();
    const inHeader = place === 'header';

    return (
        <button
            type="button"
            onClick={onLogout}
            disabled={sending}
            aria-busy={sending}
            className={cn(
                'flex items-center text-label font-medium transition-colors duration-250 disabled:opacity-60',
                places[place],
            )}
        >
            <LogOut className="size-5 rtl:-scale-x-100" aria-hidden="true" />
            <span className={cn(inHeader && 'sr-only sm:not-sr-only')}>{t('nav.logout')}</span>
        </button>
    );
}
