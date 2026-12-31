import {
    ClipboardCheck,
    House,
    Inbox,
    Package,
    ReceiptText,
    ShoppingCart,
    Store,
    Tags,
    UsersRound,
} from 'lucide-react';
import { useRef } from 'react';
import { NavLink, useLocation } from 'react-router';
import { Logo } from '@/components/Logo';
import { SidebarCalendar } from '@/components/SidebarCalendar';
import { Skeleton } from '@/components/ui/skeleton';
import { useAccount } from '@/lib/account';
import { useCart } from '@/lib/cart';
import { useLanguage } from '@/lib/i18n';
import { OPENING_AT, useSlidingOpening } from '@/lib/motion/useSlidingOpening';
import { cn } from '@/lib/utils';

/** Each role's menu. Items are added with the stories that bring their pages. */
const menus = {
    admin: [
        { to: '/home', key: 'nav.home', Icon: House },
        { to: '/admin/registrations', key: 'nav.registrations', Icon: ClipboardCheck },
        { to: '/admin/accounts', key: 'nav.accounts', Icon: UsersRound },
        { to: '/admin/categories', key: 'nav.categories', Icon: Tags },
    ],
    supplier: [
        { to: '/home', key: 'nav.home', Icon: House },
        { to: '/supplier/orders', key: 'nav.orders', Icon: Inbox },
        { to: '/supplier/products', key: 'nav.products', Icon: Package },
    ],
    store: [
        { to: '/home', key: 'nav.home', Icon: House },
        { to: '/store/suppliers', key: 'nav.suppliers', Icon: Store },
        { to: '/store/orders', key: 'nav.my_orders', Icon: ReceiptText },
        { to: '/store/cart', key: 'nav.cart', Icon: ShoppingCart, counted: true },
    ],
};

/** The number of cart lines beside the cart item, when there are any (Story 5). */
function Count({ counted, onDark = false }) {
    const { lineCount } = useCart();

    if (!counted || lineCount === 0) {
        return null;
    }

    return (
        <span
            className={cn(
                'ms-auto min-w-6 rounded-full px-2 text-center text-caption font-bold tabular-nums',
                onDark ? 'bg-accent text-accent-foreground' : 'bg-accent-subtle text-accent-ink',
            )}
        >
            {lineCount}
        </span>
    );
}

/** Two Latin initials ("MS"), or one Arabic letter: Arabic initials side by side read as a word ("يا"). */
function initials(name) {
    const words = name.split(/\s+/).filter(Boolean);
    if (/^[\u0600-\u06FF]/.test(words[0] ?? '')) {
        return words[0][0];
    }

    return words
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('');
}

/**
 * The navigation of signed-in pages (design-system.md, "Sidebar"): a raised navy column held at full height, a
 * gradient header with the account, and the menu, whose active item is an opening in the navy that shows the page
 * and slides from item to item. The navy lies behind the menu on its own, so its shadow follows the opening.
 * Below the menu is the current month (Story 17), and `logout` is the button at its foot (Story 16).
 */
export function AppSidebar({ logout }) {
    const { language, t } = useLanguage();
    const { pathname } = useLocation();
    const account = useAccount();
    const items = account ? (menus[account.role] ?? []) : [];
    const sidebar = useRef(null);
    const plate = useRef(null);
    const cover = useRef(null);
    useSlidingOpening({
        sidebar,
        plate,
        cover,
        rtl: language === 'ar',
        dependencies: [pathname, language, items.length],
    });

    return (
        <aside
            ref={sidebar}
            className="sticky top-2 hidden h-[calc(100vh-1rem)] w-64 shrink-0 flex-col rounded-[28px] lg:flex"
        >
            <div aria-hidden="true" className="sidebar-shadow pointer-events-none absolute inset-0">
                <div className="absolute inset-0 overflow-hidden rounded-[28px]">
                    <div
                        ref={plate}
                        data-sidebar-plate
                        className="absolute inset-x-0 bg-sidebar"
                        style={{ top: -OPENING_AT, height: 2 * OPENING_AT }}
                    />
                    <div ref={cover} data-sidebar-cover className="absolute inset-0 bg-sidebar" />
                </div>
            </div>
            <div className="relative shrink-0 rounded-t-[28px] bg-brand-gradient px-5 pt-6 pb-5">
                <Logo onDark />
                <div className="mt-6 flex items-center gap-3">
                    {account ? (
                        <>
                            <span
                                aria-hidden="true"
                                className="flex size-10 shrink-0 items-center justify-center rounded-full bg-sidebar text-label font-bold text-accent-foreground"
                            >
                                {initials(account.name)}
                            </span>
                            <span className="min-w-0">
                                <span className="block truncate text-label font-bold text-accent-foreground">
                                    {account.business_name ?? t(`nav.role_${account.role}`)}
                                </span>
                                <span className="block truncate text-caption text-sidebar-ink">{account.name}</span>
                            </span>
                        </>
                    ) : (
                        <>
                            <Skeleton className="size-10 rounded-full bg-sidebar/60" />
                            <div className="flex-1 space-y-2">
                                <Skeleton className="h-3.5 w-3/4 bg-sidebar/60" />
                                <Skeleton className="h-3 w-1/2 bg-sidebar/60" />
                            </div>
                        </>
                    )}
                </div>
            </div>

            <nav aria-label={t('nav.label')} className="relative flex-1 pt-6 pb-5 ps-3">
                <ul className="space-y-1">
                    {items.map(({ to, key, Icon, counted }) => (
                        <li key={to}>
                            <NavLink
                                to={to}
                                className={({ isActive }) =>
                                    cn(
                                        'flex items-center gap-3 px-5 py-3 text-label font-medium transition-colors duration-250',
                                        'focus-visible:outline-focus-on-dark',
                                        isActive
                                            ? 'rounded-s-full text-ink'
                                            : 'me-3 rounded-full text-sidebar-ink hover:bg-navy-2 hover:text-accent-foreground',
                                    )
                                }
                            >
                                <Icon className="size-5" aria-hidden="true" />
                                {t(key)}
                                <Count counted={counted} onDark />
                            </NavLink>
                        </li>
                    ))}
                </ul>
            </nav>

            <SidebarCalendar />

            <div className="relative shrink-0 border-t border-sidebar-ink/20 p-3">{logout}</div>
        </aside>
    );
}

/** The same menu on screens narrower than the sidebar: a row of links under the header. */
export function MobileNav() {
    const { t } = useLanguage();
    const account = useAccount();
    const items = account ? (menus[account.role] ?? []) : [];

    if (account === null) {
        // The row keeps its height while the account loads, so the page under it does not move when the links arrive.
        return (
            <div aria-hidden="true" className="flex gap-2 overflow-hidden px-1 lg:hidden">
                {[1, 2, 3].map((item) => (
                    <Skeleton key={item} className="w-28 rounded-full bg-surface py-2 text-label">
                        &nbsp;
                    </Skeleton>
                ))}
            </div>
        );
    }
    if (items.length < 2) {
        return null;
    }

    return (
        <nav aria-label={t('nav.label')} className="overflow-x-auto lg:hidden">
            <ul className="flex gap-2 px-1">
                {items.map(({ to, key, Icon, counted }) => (
                    <li key={to} className="shrink-0">
                        <NavLink
                            to={to}
                            className={({ isActive }) =>
                                cn(
                                    'flex items-center gap-2 rounded-full px-4 py-2 text-label font-medium',
                                    isActive ? 'bg-sidebar text-accent-foreground' : 'bg-surface text-ink',
                                )
                            }
                        >
                            <Icon className="size-4" aria-hidden="true" />
                            {t(key)}
                            <Count counted={counted} />
                        </NavLink>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
