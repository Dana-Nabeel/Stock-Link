import { Skeleton } from '@/components/ui/skeleton';
import { useLanguage } from '@/lib/i18n';

/**
 * Loading states (design-system.md): a skeleton shaped like the content that is on its way, announced once as
 * "loading" while the shapes themselves stay hidden from screen readers.
 */
function Loading({ kind, label, children }) {
    const { t } = useLanguage();

    return (
        <div data-skeleton={kind} role="status" aria-busy="true" aria-live="polite">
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
        <Loading kind="home">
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
