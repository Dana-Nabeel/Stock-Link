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
            <legend className="mb-1.5 text-sm leading-normal font-medium text-ink">{t('fields.role')}</legend>
            <div className="grid gap-3 sm:grid-cols-2">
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
                            <span className="block font-semibold text-ink">{t(`roles.${role}`)}</span>
                            <span className="block text-[0.8125rem] leading-normal text-graphite">
                                {t(`roles.${role}_body`)}
                            </span>
                        </span>
                    </label>
                ))}
            </div>
            {error && (
                <p id="role-error" className="mt-1.5 text-sm leading-normal text-danger">
                    {error}
                </p>
            )}
        </fieldset>
    );
}
