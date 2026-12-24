import { MailCheck } from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { FormField } from '@/components/FormField';
import { Notice } from '@/components/Notice';
import { PasswordFields } from '@/components/PasswordField';
import { RoleChoice } from '@/components/RoleChoice';
import { Button } from '@/components/ui/button';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useSubmit } from '@/lib/useSubmit';

const empty = {
    role: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    business_name: '',
    license_number: '',
    phone: '',
};
const order = ['role', 'name', 'email', 'password', 'business_name', 'license_number', 'phone'];

/** Story 13: POST /api/registrations. Every accepted request shows the same "check your email" screen. */
export default function RegisterPage() {
    const { t } = useLanguage();
    useTitle('register.title');
    const form = useSubmit('/registrations', empty, order);
    const [showPassword, setShowPassword] = useState(false);
    const { values, errors, outcome } = form;
    const supplier = values.role === 'supplier';

    if (outcome?.status === 202) {
        return (
            <>
                <div className="space-y-5">
                    <span className="flex size-12 items-center justify-center rounded-2xl bg-accent-subtle text-accent-ink">
                        <MailCheck className="size-6" aria-hidden="true" />
                    </span>
                    <h1 className="text-title font-bold text-ink">{t('register.sent_title')}</h1>
                    <p className="text-lead text-graphite">{t('register.sent_body')}</p>
                    <p
                        dir="ltr"
                        className="w-fit rounded-xl bg-surface-subtle px-3 py-2 text-body font-medium text-ink"
                    >
                        {values.email.trim()}
                    </p>
                    <Notice>{t('register.sent_hint')}</Notice>
                    <Button variant="outline" onClick={form.reset}>
                        {t('register.again')}
                    </Button>
                </div>
            </>
        );
    }

    const license = values.license_number.trim() === '' ? null : values.license_number;

    return (
        <>
            <h1 className="text-title font-bold text-ink">{t('register.title')}</h1>
            <p className="mt-2 text-lead text-graphite">{t('register.lead')}</p>

            <form
                noValidate
                onSubmit={(event) => form.submit(event, { license_number: license })}
                className="mt-8 space-y-5"
            >
                {outcome && <FailureNotice outcome={outcome} />}

                <RoleChoice value={values.role} onChange={form.onChange} error={errors.role} />

                <FormField
                    id="name"
                    name="name"
                    label={t('fields.name')}
                    autoComplete="name"
                    value={values.name}
                    onChange={form.onChange}
                    error={errors.name}
                />
                <FormField
                    id="email"
                    name="email"
                    type="email"
                    dir="ltr"
                    label={t('fields.email')}
                    autoComplete="email"
                    value={values.email}
                    onChange={form.onChange}
                    error={errors.email}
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
                    label={t(supplier ? 'fields.business_name_supplier' : 'fields.business_name_store')}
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
                        optional={supplier ? null : t('fields.optional')}
                        hint={supplier ? t('fields.license_hint_supplier') : null}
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
                    {form.sending ? t('status.sending') : t('register.submit')}
                </Button>
            </form>

            <p className="mt-6 text-center text-body text-graphite">
                {t('register.have_account')}{' '}
                <Link to="/login" className="font-bold text-accent-ink underline-offset-4 hover:underline">
                    {t('register.login_link')}
                </Link>
            </p>
        </>
    );
}
