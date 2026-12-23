import { Notice } from '@/components/Notice';
import { useLanguage } from '@/lib/i18n';

/**
 * The answer of a failed request: the server's message (ValidationFailed, RateLimited, CsrfTokenMismatch), or ours
 * when no answer arrived. Successful answers show nothing.
 */
export function FailureNotice({ outcome }) {
    const { t } = useLanguage();

    if (outcome.status >= 200 && outcome.status < 300) {
        return null;
    }

    return (
        <Notice tone="danger">
            {outcome.status === 0 ? (
                <>
                    <strong className="block font-semibold">{t('status.network_title')}</strong>
                    {t('status.network_body')}
                </>
            ) : (
                outcome.message
            )}
        </Notice>
    );
}
