import { BadgeCheck } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { useParams } from 'react-router';
import { AuthLayout } from '@/components/AuthLayout';
import { FailureNotice } from '@/components/FailureNotice';
import { LinkInvalid } from '@/components/LinkInvalid';
import { MessageSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { post, postLinkOnce } from '@/lib/api';
import { useLanguage, useTitle } from '@/lib/i18n';

/** Story 13: the link /verify-email/{token} posts its token to the API (spec 4.1), once per page load. */
export default function VerifyEmailPage() {
    const { token } = useParams();
    const { language, t } = useLanguage();
    useTitle('verify.title');
    const [result, setResult] = useState(null);

    useEffect(() => {
        let current = true;
        postLinkOnce('/email-verifications', token, language).then((answer) => current && setResult(answer));

        return () => {
            current = false;
        };
        // The link is used once, in the language the page opened with; switching language does not resend it.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [token]);

    const retry = useCallback(async () => {
        setResult(null);
        setResult(await post('/email-verifications', { token }, language));
    }, [token, language]);

    if (result === null) {
        return (
            <AuthLayout>
                <MessageSkeleton label={t('verify.working')} />
            </AuthLayout>
        );
    }

    if (result.code === 'EmailVerified') {
        return (
            <AuthLayout>
                <div className="space-y-5">
                    <span className="flex size-12 items-center justify-center rounded-2xl bg-success-subtle text-success">
                        <BadgeCheck className="size-6" aria-hidden="true" />
                    </span>
                    <h1 className="text-[1.625rem] leading-[1.4] font-semibold text-ink">{t('verify.done_title')}</h1>
                    <p className="leading-relaxed text-graphite">{t('verify.done_body')}</p>
                </div>
            </AuthLayout>
        );
    }

    if (result.code === 'LinkExpired') {
        return (
            <AuthLayout>
                <LinkInvalid message={result.message} />
            </AuthLayout>
        );
    }

    return (
        <AuthLayout>
            <div className="space-y-5">
                <h1 className="text-[1.625rem] leading-[1.4] font-semibold text-ink">{t('verify.title')}</h1>
                <FailureNotice outcome={result} />
                <Button onClick={retry}>{t('status.retry')}</Button>
            </div>
        </AuthLayout>
    );
}
