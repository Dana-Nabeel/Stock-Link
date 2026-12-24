import { Eye, EyeOff } from 'lucide-react';
import { FormField } from '@/components/FormField';
import { Input } from '@/components/ui/input';
import { useLanguage } from '@/lib/i18n';

/** The password field with a button that shows or hides it (and the fields named in `controls`). */
export function PasswordField({
    value,
    onChange,
    error,
    hint,
    autoComplete,
    visible,
    onToggle,
    controls = 'password',
}) {
    const { t } = useLanguage();

    return (
        <FormField id="password" label={t('fields.password')} hint={hint} error={error}>
            {(aria) => (
                <div className="relative" dir="ltr">
                    <Input
                        {...aria}
                        name="password"
                        type={visible ? 'text' : 'password'}
                        autoComplete={autoComplete}
                        value={value}
                        onChange={onChange}
                        className="pe-11"
                    />
                    <button
                        type="button"
                        onClick={onToggle}
                        aria-pressed={visible}
                        aria-controls={controls}
                        aria-label={visible ? t('fields.hide_password') : t('fields.show_password')}
                        className="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-e-xl text-graphite hover:text-ink"
                    >
                        {visible ? (
                            <EyeOff className="size-4" aria-hidden="true" />
                        ) : (
                            <Eye className="size-4" aria-hidden="true" />
                        )}
                    </button>
                </div>
            )}
        </FormField>
    );
}

/** Password and confirmation, with one button that shows or hides both. */
export function PasswordFields({ values, errors, onChange, visible, onToggle }) {
    const { t } = useLanguage();
    const type = visible ? 'text' : 'password';

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <PasswordField
                value={values.password}
                onChange={onChange}
                error={errors.password}
                hint={t('fields.password_hint')}
                autoComplete="new-password"
                visible={visible}
                onToggle={onToggle}
                controls="password password_confirmation"
            />
            <FormField
                id="password_confirmation"
                name="password_confirmation"
                label={t('fields.password_confirmation')}
                type={type}
                dir="ltr"
                autoComplete="new-password"
                value={values.password_confirmation}
                onChange={onChange}
            />
        </div>
    );
}
