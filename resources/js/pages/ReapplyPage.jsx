import { BadgeCheck } from 'lucide-react';
import { useState } from 'react';
import { useParams } from 'react-router';
import { AuthLayout } from '@/components/AuthLayout';
import { FailureNotice } from '@/components/FailureNotice';
import { FormField } from '@/components/FormField';
import { LinkInvalid } from '@/components/LinkInvalid';
import { PasswordFields } from '@/components/PasswordField';
import { Button } from '@/components/ui/button';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useSubmit } from '@/lib/useSubmit';

const empty = { name: '', password: '', password_confirmation: '', business_name: '', license_number: '', phone: '' };
const order = ['name', 'password', 'business_name', 'license_number', 'phone'];

/** Story 13: /reapply/{token} replaces a rejected application. Email and role are not on the form (AC 13.8). */
export default function ReapplyPage() {
    const { token } = useParams();
    const { t } = useLanguage();
    useTitle('reapply.title');
    const form = useSubmit('/reapplications', empty, order);
    const [showPassword, setShowPassword] = useState(false);
    const { values, errors, outcome } = form;

    if (outcome?.code === 'LinkExpired') {
        return (
            <AuthLayout>
                <LinkInvalid message={outcome.message} />
            </AuthLayout>
        );
    }

    if (outcome?.code === 'ReapplicationReceived') {
        return (
            <AuthLayout>
                <div className="space-y-5">
                    <span className="flex size-12 items-center justify-center rounded-2xl bg-success-subtle text-success">
                        <BadgeCheck className="size-6" aria-hidden="true" />
                    </span>
                    <h1 className="text-[1.625rem] leading-[1.4] font-semibold text-ink">{t('reapply.done_title')}</h1>
                    <p className="leading-relaxed text-graphite">{t('reapply.done_body')}</p>
                </div>
            </AuthLayout>
        );
    }

    const license = values.license_number.trim() === '' ? null : values.license_number;

    return (
        <AuthLayout>
            <h1 className="text-[1.625rem] leading-[1.4] font-semibold text-ink">{t('reapply.title')}</h1>
            <p className="mt-2 leading-relaxed text-graphite">{t('reapply.lead')}</p>

            <form
                noValidate
                onSubmit={(event) => form.submit(event, { token, license_number: license })}
                className="mt-7 space-y-5"
            >
                {outcome && <FailureNotice outcome={outcome} />}

                <FormField
                    id="name"
                    name="name"
                    label={t('fields.name')}
                    autoComplete="name"
                    value={values.name}
                    onChange={form.onChange}
                    error={errors.name}
                />
                <PasswordFields
                    values={values}
                    errors={errors}
                    onChange={form.onChange}
                    visible={showPassword}
                    onToggle={() => setShowPassword((shown) => !shown)}
                />
                <FormField
                    id="business_name"
                    name="business_name"
                    label={t('fields.business_name_any')}
                    autoComplete="organization"
                    value={values.business_name}
                    onChange={form.onChange}
                    error={errors.business_name}
                />
                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="license_number"
                        name="license_number"
                        dir="ltr"
                        label={t('fields.license_number')}
                        hint={t('fields.license_hint_any')}
                        value={values.license_number}
                        onChange={form.onChange}
                        error={errors.license_number}
                    />
                    <FormField
                        id="phone"
                        name="phone"
                        type="tel"
                        dir="ltr"
                        label={t('fields.phone')}
                        autoComplete="tel"
                        value={values.phone}
                        onChange={form.onChange}
                        error={errors.phone}
                    />
                </div>

                <Button type="submit" size="lg" className="w-full" disabled={form.sending} aria-busy={form.sending}>
                    {form.sending ? t('status.sending') : t('reapply.submit')}
                </Button>
            </form>
        </AuthLayout>
    );
}
