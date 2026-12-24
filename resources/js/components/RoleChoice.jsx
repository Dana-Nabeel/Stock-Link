import { Store, Truck } from 'lucide-react';
import { useLanguage } from '@/lib/i18n';

const roles = [
    { value: 'store', Icon: Store },
    { value: 'supplier', Icon: Truck },
];

/**
 * The two account types a visitor may register as (AC 13.14). Each card holds an invisible native radio that covers
 * it, so a click or tap lands on the radio itself and the keyboard works as usual.
 */
export function RoleChoice({ value, onChange, error }) {
    const { t } = useLanguage();

    return (
        <fieldset aria-describedby={error ? 'role-error' : undefined} aria-invalid={error ? true : undefined}>
            <legend className="mb-2 text-label font-medium text-ink">{t('fields.role')}</legend>
            <div className="grid gap-4 sm:grid-cols-2">
                {roles.map(({ value: role, Icon }) => (
                    <label
                        key={role}
                        className="relative flex cursor-pointer gap-3 rounded-2xl border border-field-border p-4 transition-colors hover:bg-surface-subtle has-[:checked]:border-accent has-[:checked]:bg-accent-subtle has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-accent"
                    >
                        <input
                            type="radio"
                            name="role"
                            value={role}
                            checked={value === role}
                            onChange={onChange}
                            className="absolute inset-0 size-full cursor-pointer appearance-none rounded-2xl opacity-0"
                        />
                        <Icon className="mt-0.5 size-5 shrink-0 text-accent-ink" aria-hidden="true" />
                        <span>
                            <span className="block text-body font-bold text-ink">{t(`roles.${role}`)}</span>
                            <span className="mt-0.5 block text-caption text-graphite">{t(`roles.${role}_body`)}</span>
                        </span>
                    </label>
                ))}
            </div>
            {error && (
                <p id="role-error" className="mt-2 text-caption text-danger">
                    {error}
                </p>
            )}
        </fieldset>
    );
}
