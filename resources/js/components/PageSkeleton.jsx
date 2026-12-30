import { Skeleton } from '@/components/ui/skeleton';
import { useLanguage } from '@/lib/i18n';

/**
 * Loading states (design-system.md): a skeleton shaped like the content that is on its way, announced once as
 * "loading" while the shapes themselves stay hidden from screen readers.
 */
function Loading({ kind, label, className, children }) {
    const { t } = useLanguage();

    return (
        <div data-skeleton={kind} role="status" aria-busy="true" aria-live="polite" className={className}>
            <span className="sr-only">{label ?? t('status.loading')}</span>
            {children}
        </div>
    );
}

/** The shape of a form page: title, lead, the role cards and the fields. */
export function FormSkeleton() {
    return (
        <Loading kind="page">
            <Skeleton className="h-9 w-2/3 rounded-lg" />
            <Skeleton className="mt-3 h-4 w-full" />
            <Skeleton className="mt-2 h-4 w-4/5" />
            <div className="mt-8 grid gap-4 sm:grid-cols-2">
                <Skeleton className="h-24 rounded-2xl" />
                <Skeleton className="h-24 rounded-2xl" />
            </div>
            {[1, 2, 3].map((field) => (
                <div key={field} className="mt-5 space-y-2">
                    <Skeleton className="h-4 w-28" />
                    <Skeleton className="h-11 rounded-xl" />
                </div>
            ))}
            <Skeleton className="mt-8 h-12 rounded-xl" />
        </Loading>
    );
}

/** The shape of the login form: title, lead, two fields and the button. */
export function LoginSkeleton() {
    return (
        <Loading kind="page">
            <Skeleton className="h-9 w-1/2 rounded-lg" />
            <Skeleton className="mt-3 h-4 w-4/5" />
            {[1, 2].map((field) => (
                <div key={field} className="mt-5 space-y-2 first-of-type:mt-8">
                    <Skeleton className="h-4 w-28" />
                    <Skeleton className="h-11 rounded-xl" />
                </div>
            ))}
            <Skeleton className="mt-8 h-12 rounded-xl" />
        </Loading>
    );
}

/** The shape of the home page while the account loads: greeting, area name, two lines. */
export function HomeSkeleton() {
    return (
        <Loading kind="home" className="mx-auto max-w-3xl">
            <Skeleton className="h-6 w-32 rounded-full" />
            <Skeleton className="mt-5 h-9 w-2/3 rounded-lg" />
            <Skeleton className="mt-4 h-4 w-full" />
            <Skeleton className="mt-2 h-4 w-3/5" />
        </Loading>
    );
}

/** The shape of a result message: icon, title, two lines and a button. */
export function MessageSkeleton({ label }) {
    return (
        <Loading kind="message" label={label}>
            <Skeleton className="size-12 rounded-2xl" />
            <Skeleton className="mt-5 h-9 w-3/5 rounded-lg" />
            <Skeleton className="mt-4 h-4 w-full" />
            <Skeleton className="mt-2 h-4 w-2/3" />
            <Skeleton className="mt-6 h-11 w-44 rounded-xl" />
        </Loading>
    );
}

/** The shape of the registration queue: title, count and four request rows. */
export function QueueSkeleton() {
    return (
        <Loading kind="queue">
            <div className="space-y-2">
                {[1, 2, 3, 4].map((row) => (
                    <div key={row} className="rounded-2xl border border-border shadow-box px-4 py-3">
                        <div className="flex justify-between gap-3">
                            <Skeleton className="h-4 w-1/2" />
                            <Skeleton className="h-5 w-14 rounded-full" />
                        </div>
                        <Skeleton className="mt-2 h-3.5 w-1/3" />
                        <Skeleton className="mt-2 h-3 w-1/4" />
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** The shape of one request's details: role, name, business, four facts and the two decision buttons. */
export function DetailsSkeleton() {
    return (
        <Loading kind="details">
            <div className="rounded-2xl border border-border shadow-box p-5 sm:p-6">
                <Skeleton className="h-5 w-16 rounded-full" />
                <Skeleton className="mt-3 h-8 w-1/2 rounded-lg" />
                <Skeleton className="mt-2 h-4 w-1/3" />
                <div className="mt-6 grid gap-4 sm:grid-cols-2">
                    {[1, 2, 3, 4].map((fact) => (
                        <div key={fact} className="space-y-1.5">
                            <Skeleton className="h-3 w-20" />
                            <Skeleton className="h-4 w-3/4" />
                        </div>
                    ))}
                </div>
            </div>
            <div className="mt-5 flex gap-3">
                <Skeleton className="h-10 w-36 rounded-md" />
                <Skeleton className="h-10 w-32 rounded-md" />
            </div>
        </Loading>
    );
}

/** The registration screen while its code downloads: the queue beside an empty details area. */
export function AdminQueueSkeleton() {
    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-8">
            <div>
                <Skeleton className="h-9 w-1/2 rounded-lg" />
                <Skeleton className="mt-2 h-4 w-1/3" />
                <div className="mt-5">
                    <QueueSkeleton />
                </div>
            </div>
            <Skeleton className="hidden min-h-48 rounded-2xl lg:block" />
        </div>
    );
}

/** The accounts while they load, in the chosen view: cards or rows. */
export function AccountsSkeleton({ view = 'grid' }) {
    return (
        <Loading kind="accounts">
            {view === 'grid' ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {[1, 2, 3, 4, 5, 6].map((card) => (
                        <div key={card} className="rounded-2xl border border-border shadow-box p-5">
                            <div className="flex justify-between gap-3">
                                <Skeleton className="h-5 w-16 rounded-full" />
                                <Skeleton className="h-5 w-16 rounded-full" />
                            </div>
                            <Skeleton className="mt-5 h-5 w-2/3" />
                            <Skeleton className="mt-2 h-4 w-2/5" />
                            <Skeleton className="mt-5 h-4 w-24" />
                        </div>
                    ))}
                </div>
            ) : (
                <div className="divide-y divide-border rounded-2xl border border-border shadow-box">
                    {[1, 2, 3, 4, 5].map((row) => (
                        <div key={row} className="flex items-center gap-5 px-5 py-4">
                            <div className="flex-1 space-y-2">
                                <Skeleton className="h-4 w-1/2" />
                                <Skeleton className="h-3.5 w-1/3" />
                            </div>
                            <Skeleton className="h-5 w-16 rounded-full" />
                            <Skeleton className="h-5 w-16 rounded-full" />
                        </div>
                    ))}
                </div>
            )}
        </Loading>
    );
}

/** The accounts page while its code downloads: title, the view switch, the search row and the cards. */
export function AccountsPageSkeleton() {
    return (
        <div>
            <div className="flex items-end justify-between gap-4">
                <div className="flex-1">
                    <Skeleton className="h-9 w-40 rounded-lg" />
                    <Skeleton className="mt-2 h-4 w-1/3" />
                </div>
                <Skeleton className="h-10 w-44 rounded-xl" />
            </div>
            <div className="mt-6 flex flex-wrap gap-3">
                <Skeleton className="h-11 w-full rounded-xl sm:w-80" />
                <Skeleton className="h-11 w-60 rounded-full" />
            </div>
            <div className="mt-6">
                <AccountsSkeleton />
            </div>
        </div>
    );
}

/** One account in the side panel while it loads: four facts and the open orders. */
export function AccountDetailsSkeleton() {
    return (
        <Loading kind="account">
            <div className="grid gap-5 sm:grid-cols-2">
                {[1, 2, 3, 4].map((fact) => (
                    <div key={fact} className="space-y-1.5">
                        <Skeleton className="h-3 w-20" />
                        <Skeleton className="h-4 w-3/4" />
                    </div>
                ))}
            </div>
            <Skeleton className="mt-6 h-16 rounded-2xl" />
        </Loading>
    );
}

/** The shape of the category list: four rows with two names, a state and two buttons. */
export function CategoriesSkeleton() {
    return (
        <Loading kind="categories">
            <div className="divide-y divide-border rounded-2xl border border-border shadow-box">
                {[1, 2, 3, 4].map((row) => (
                    <div key={row} className="flex items-center justify-between gap-3 p-4 sm:px-5">
                        <div className="flex-1 space-y-2">
                            <Skeleton className="h-4 w-1/3" />
                            <Skeleton className="h-3.5 w-1/4" />
                        </div>
                        <Skeleton className="h-8 w-28 rounded-md" />
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** The categories page while its code downloads: title, the add form and the list. */
export function CategoriesPageSkeleton() {
    return (
        <div className="mx-auto max-w-4xl">
            <Skeleton className="h-9 w-40 rounded-lg" />
            <Skeleton className="mt-2 h-4 w-2/3" />
            <Skeleton className="mt-6 h-44 rounded-2xl" />
            <div className="mt-8">
                <CategoriesSkeleton />
            </div>
        </div>
    );
}

/** The shape of the supplier's product table: a header and six rows. */
export function ProductsSkeleton() {
    return (
        <Loading kind="products">
            <div className="rounded-2xl border border-border shadow-box">
                <div className="flex gap-6 border-b border-border px-3 py-3.5">
                    {[1, 2, 3, 4, 5].map((cell) => (
                        <Skeleton key={cell} className="h-3.5 flex-1" />
                    ))}
                </div>
                {[1, 2, 3, 4, 5, 6].map((row) => (
                    <div key={row} className="flex items-center gap-6 border-b border-border px-3 py-4 last:border-0">
                        <Skeleton className="h-4 flex-[2]" />
                        <Skeleton className="h-4 flex-1" />
                        <Skeleton className="h-4 flex-1" />
                        <Skeleton className="h-4 flex-1" />
                        <Skeleton className="h-8 w-28 rounded-md" />
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** The products page while its code downloads: title, the add button and the table. */
export function ProductsPageSkeleton() {
    return (
        <div>
            <div className="flex items-end justify-between gap-4">
                <div className="flex-1">
                    <Skeleton className="h-9 w-40 rounded-lg" />
                    <Skeleton className="mt-2 h-4 w-1/3" />
                </div>
                <Skeleton className="h-11 w-36 rounded-xl" />
            </div>
            <div className="mt-6">
                <ProductsSkeleton />
            </div>
        </div>
    );
}

/** The supplier directory while it loads, in the chosen view: cards or rows. */
export function DirectorySkeleton({ view = 'grid' }) {
    return (
        <Loading kind="directory">
            {view === 'grid' ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {[1, 2, 3, 4, 5, 6].map((card) => (
                        <div key={card} className="space-y-4 rounded-2xl border border-border shadow-box p-5">
                            <Skeleton className="size-12 rounded-xl" />
                            <Skeleton className="h-5 w-2/3" />
                            <Skeleton className="h-4 w-1/3" />
                        </div>
                    ))}
                </div>
            ) : (
                <div className="divide-y divide-border rounded-2xl border border-border shadow-box">
                    {[1, 2, 3, 4, 5].map((row) => (
                        <div key={row} className="flex items-center justify-between gap-4 px-5 py-4">
                            <Skeleton className="h-4 w-1/3" />
                            <Skeleton className="h-4 w-24" />
                        </div>
                    ))}
                </div>
            )}
        </Loading>
    );
}

/** A supplier's catalog while it loads, in the chosen view: product cards or table rows. */
export function CatalogSkeleton({ view = 'grid' }) {
    return (
        <Loading kind="catalog">
            {view === 'grid' ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {[1, 2, 3, 4, 5, 6].map((card) => (
                        <div key={card} className="space-y-3 rounded-2xl border border-border shadow-box p-5">
                            <Skeleton className="h-5 w-24 rounded-full" />
                            <Skeleton className="h-4 w-3/4" />
                            <div className="flex justify-between border-t border-border pt-3">
                                <Skeleton className="h-4 w-20" />
                                <Skeleton className="h-5 w-16" />
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="rounded-2xl border border-border shadow-box">
                    {[1, 2, 3, 4, 5, 6].map((row) => (
                        <div
                            key={row}
                            className="flex items-center gap-6 border-b border-border px-3 py-4 last:border-0"
                        >
                            <Skeleton className="h-4 flex-[2]" />
                            <Skeleton className="h-4 flex-1" />
                            <Skeleton className="h-4 flex-1" />
                            <Skeleton className="h-4 w-16" />
                        </div>
                    ))}
                </div>
            )}
        </Loading>
    );
}

/** The directory or catalog page while its code downloads. */
export function BrowsePageSkeleton() {
    return (
        <div>
            <div className="flex items-end justify-between gap-4">
                <div className="flex-1">
                    <Skeleton className="h-9 w-48 rounded-lg" />
                    <Skeleton className="mt-2 h-4 w-1/3" />
                </div>
                <Skeleton className="h-10 w-44 rounded-xl" />
            </div>
            <div className="mt-6">
                <DirectorySkeleton />
            </div>
        </div>
    );
}

/** The cart while it loads: supplier sections with their lines (cards, rows or the quick panel's rows), and the summary. */
export function CartSkeleton({ view = 'grid' }) {
    const line = (key) =>
        view === 'grid' ? (
            <div key={key} className="space-y-3 rounded-2xl border border-border shadow-box bg-surface p-4">
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-3.5 w-1/2" />
                <div className="flex justify-between border-t border-border pt-3">
                    <Skeleton className="h-10 w-36 rounded-xl" />
                    <Skeleton className="h-5 w-16" />
                </div>
            </div>
        ) : (
            <div key={key} className="flex items-center gap-6 border-b border-border px-3 py-4 last:border-0">
                <Skeleton className="h-4 flex-[2]" />
                <Skeleton className="h-10 w-36 rounded-xl" />
                <Skeleton className="h-4 w-16" />
            </div>
        );

    const groups = (
        <div className="space-y-4">
            {[1, 2].map((group) => (
                <div key={group} className="space-y-4 rounded-2xl border border-border shadow-box p-4 sm:p-5">
                    <div className="flex justify-between">
                        <Skeleton className="h-6 w-48" />
                        <Skeleton className="h-4 w-16" />
                    </div>
                    <div
                        className={
                            view === 'grid'
                                ? 'grid gap-3 sm:grid-cols-2'
                                : 'rounded-2xl border border-border shadow-box'
                        }
                    >
                        {[1, 2].map((item) => line(item))}
                    </div>
                </div>
            ))}
        </div>
    );

    return (
        <Loading kind="cart">
            {view === 'compact' ? (
                groups
            ) : (
                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    {groups}
                    <div className="space-y-5 rounded-2xl border border-border shadow-box p-5">
                        <Skeleton className="h-6 w-28" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-4 w-full" />
                        <Skeleton className="h-20 w-full rounded-xl" />
                        <Skeleton className="h-16 w-full rounded-2xl" />
                        <Skeleton className="h-12 w-full rounded-xl" />
                    </div>
                </div>
            )}
        </Loading>
    );
}

/** The cart page while its code downloads. */
export function CartPageSkeleton() {
    return (
        <div>
            <div className="flex items-end justify-between gap-4">
                <div className="flex-1">
                    <Skeleton className="h-9 w-32 rounded-lg" />
                    <Skeleton className="mt-2 h-4 w-1/3" />
                </div>
                <Skeleton className="h-10 w-44 rounded-xl" />
            </div>
            <div className="mt-6">
                <CartSkeleton />
            </div>
        </div>
    );
}

/** The supplier's incoming orders while they load, in the chosen view: cards or rows. */
export function IncomingOrdersSkeleton({ view = 'grid' }) {
    return (
        <Loading kind="orders">
            {view === 'grid' ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {[1, 2, 3, 4, 5, 6].map((card) => (
                        <div key={card} className="rounded-2xl border border-border shadow-box p-5">
                            <div className="flex justify-between gap-3">
                                <Skeleton className="h-5 w-1/2" />
                                <Skeleton className="h-5 w-20 rounded-full" />
                            </div>
                            <Skeleton className="mt-2 h-4 w-2/5" />
                            <div className="mt-6 flex justify-between">
                                <Skeleton className="h-6 w-24" />
                                <Skeleton className="h-4 w-20" />
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="divide-y divide-border rounded-2xl border border-border shadow-box">
                    {[1, 2, 3, 4, 5].map((row) => (
                        <div key={row} className="flex items-center gap-5 px-5 py-4">
                            <div className="flex-1 space-y-2">
                                <Skeleton className="h-4 w-1/2" />
                                <Skeleton className="h-3.5 w-1/3" />
                            </div>
                            <Skeleton className="h-5 w-20 rounded-full" />
                            <Skeleton className="h-4 w-20" />
                        </div>
                    ))}
                </div>
            )}
        </Loading>
    );
}

/** The incoming orders page while its code downloads. */
export function IncomingOrdersPageSkeleton() {
    return (
        <div>
            <div className="flex items-end justify-between gap-4">
                <div className="flex-1">
                    <Skeleton className="h-9 w-48 rounded-lg" />
                    <Skeleton className="mt-2 h-4 w-1/3" />
                </div>
                <Skeleton className="h-10 w-44 rounded-xl" />
            </div>
            <div className="mt-6">
                <IncomingOrdersSkeleton />
            </div>
        </div>
    );
}

/** One order in the side panel while it loads: date, note, three lines and the total. */
export function OrderDetailsSkeleton() {
    return (
        <Loading kind="order">
            <Skeleton className="h-4 w-1/2" />
            <Skeleton className="mt-5 h-20 rounded-2xl" />
            <div className="mt-5 divide-y divide-border border-b border-border">
                {[1, 2, 3].map((line) => (
                    <div key={line} className="flex justify-between gap-4 py-3">
                        <div className="flex-1 space-y-2">
                            <Skeleton className="h-4 w-1/2" />
                            <Skeleton className="h-3.5 w-1/3" />
                        </div>
                        <Skeleton className="h-4 w-20" />
                    </div>
                ))}
            </div>
            <div className="mt-4 flex justify-between">
                <Skeleton className="h-6 w-20" />
                <Skeleton className="h-6 w-24" />
            </div>
        </Loading>
    );
}

/** The store's orders while they load: rows with a name, a status, a reference and a total. */
export function HistorySkeleton() {
    return (
        <Loading kind="history">
            <div className="space-y-2">
                {[1, 2, 3, 4, 5].map((row) => (
                    <div key={row} className="rounded-2xl border border-border shadow-box px-4 py-3">
                        <div className="flex justify-between gap-3">
                            <Skeleton className="h-5 w-1/2" />
                            <Skeleton className="h-5 w-20 rounded-full" />
                        </div>
                        <div className="mt-2.5 flex justify-between gap-3">
                            <Skeleton className="h-4 w-2/5" />
                            <Skeleton className="h-4 w-20" />
                        </div>
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** One of the store's orders while it loads: status, supplier, three steps of the timeline and two lines. */
export function HistoryOrderSkeleton() {
    return (
        <Loading kind="history-order" className="rounded-2xl border border-border shadow-box p-5 sm:p-6">
            <Skeleton className="h-5 w-24 rounded-full" />
            <Skeleton className="mt-3 h-8 w-1/2 rounded-lg" />
            <Skeleton className="mt-2 h-4 w-1/3" />
            <div className="mt-8 space-y-5">
                {[1, 2, 3].map((step) => (
                    <div key={step} className="flex gap-4">
                        <Skeleton className="size-4 rounded-full" />
                        <div className="flex-1 space-y-2">
                            <Skeleton className="h-4 w-1/3" />
                            <Skeleton className="h-3.5 w-3/5" />
                        </div>
                    </div>
                ))}
            </div>
            <div className="mt-8 divide-y divide-border border-b border-border">
                {[1, 2].map((line) => (
                    <div key={line} className="flex justify-between gap-4 py-3">
                        <Skeleton className="h-4 w-1/2" />
                        <Skeleton className="h-4 w-20" />
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** The store's orders page while its code downloads: the list beside an empty details area. */
export function HistoryPageSkeleton() {
    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-8">
            <div>
                <Skeleton className="h-9 w-32 rounded-lg" />
                <Skeleton className="mt-2 h-4 w-1/3" />
                <div className="mt-5">
                    <HistorySkeleton />
                </div>
            </div>
            <Skeleton className="hidden min-h-48 rounded-2xl lg:block" />
        </div>
    );
}

/** Notifications while they load: an icon, a sentence and a time per row, framed on the page and bare under the bell. */
export function NotificationsSkeleton({ rows = 6, framed = true }) {
    return (
        <Loading kind="notifications">
            <div
                className={
                    framed
                        ? 'divide-y divide-border rounded-2xl border border-border shadow-box'
                        : 'divide-y divide-border'
                }
            >
                {Array.from({ length: rows }, (_, row) => (
                    <div key={row} className="flex items-start gap-3 px-4 py-3.5">
                        <Skeleton className="size-9 rounded-full" />
                        <div className="flex-1 space-y-2 py-1">
                            <Skeleton className="h-4 w-3/4" />
                            <Skeleton className="h-3 w-24" />
                        </div>
                    </div>
                ))}
            </div>
        </Loading>
    );
}

/** The notifications page while its code downloads. */
export function NotificationsPageSkeleton() {
    return (
        <div className="mx-auto max-w-4xl">
            <Skeleton className="h-9 w-40 rounded-lg" />
            <Skeleton className="mt-2 h-4 w-1/3" />
            <div className="mt-6">
                <NotificationsSkeleton />
            </div>
        </div>
    );
}
