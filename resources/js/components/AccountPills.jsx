import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const PILL = 'inline-block w-fit shrink-0 rounded-full px-3 py-0.5 text-caption font-medium';

/** Whether an account is a supplier's or a store's. */
export function RolePill({ role }) {
    const { t } = useLanguage();

    return <span className={cn(PILL, 'bg-navy-2-subtle text-navy-2')}>{t(`admin.role_${role}`)}</span>;
}

/** Whether an account may use the platform, in words and in the colour that means the same (design-system.md). */
export function AccountStatusPill({ status }) {
    const { t } = useLanguage();

    return (
        <span
            className={cn(
                PILL,
                status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger',
            )}
        >
            {t(`accounts.status_${status}`)}
        </span>
    );
}
