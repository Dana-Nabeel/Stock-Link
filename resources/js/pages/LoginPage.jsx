import { useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { FormField } from '@/components/FormField';
import { PasswordField } from '@/components/PasswordField';
import { Button } from '@/components/ui/button';
import { forgetAccount } from '@/lib/account';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useSubmit } from '@/lib/useSubmit';

const empty = { email: '', password: '' };
const order = ['email', 'password'];

/**
 * Story 1: POST /api/sessions. The server decides the role; the page only goes home when the answer is 200. Every
 * refusal (wrong password, locked, not approved, suspended) shows the server's message above the form.
 */
export default function LoginPage() {
    const { t } = useLanguage();
    useTitle('login.title');
    const navigate = useNavigate();
    const form = useSubmit('/sessions', empty, order);
    const [showPassword, setShowPassword] = useState(false);
    const { values, errors, outcome } = form;

    const submit = async (event) => {
        const result = await form.submit(event);
        if (result.status === 200) {
            forgetAccount();
            navigate('/home', { replace: true });
        }
    };

    return (
        <>
            <h1 className="text-title font-bold text-ink">{t('login.title')}</h1>
            <p className="mt-2 text-lead text-graphite">{t('login.lead')}</p>

            <form noValidate onSubmit={submit} className="mt-8 space-y-5">
                {outcome && <FailureNotice outcome={outcome} />}

                <FormField
                    id="email"
                    name="email"
                    type="email"
                    dir="ltr"
                    label={t('fields.email')}
                    autoComplete="username"
                    value={values.email}
                    onChange={form.onChange}
                    error={errors.email}
                />
                <PasswordField
                    value={values.password}
                    onChange={form.onChange}
                    error={errors.password}
                    autoComplete="current-password"
                    visible={showPassword}
                    onToggle={() => setShowPassword((shown) => !shown)}
                />

                <Button type="submit" size="lg" className="w-full" disabled={form.sending} aria-busy={form.sending}>
                    {form.sending ? t('login.sending') : t('login.submit')}
                </Button>
            </form>

            <p className="mt-6 text-center text-body text-graphite">
                {t('login.no_account')}{' '}
                <Link to="/register" className="font-bold text-accent-ink underline-offset-4 hover:underline">
                    {t('login.register_link')}
                </Link>
            </p>
        </>
    );
}
