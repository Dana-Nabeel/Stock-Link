import { Link2Off } from 'lucide-react';
import { Link } from 'react-router';
import { Button } from '@/components/ui/button';
import { useLanguage } from '@/lib/i18n';

/** Shown for LinkExpired: the server's message says what to do next. */
export function LinkInvalid({ message }) {
    const { t } = useLanguage();

    return (
        <div className="space-y-5">
            <span className="flex size-12 items-center justify-center rounded-2xl bg-danger-subtle text-danger">
                <Link2Off className="size-6" aria-hidden="true" />
            </span>
            <h1 className="text-[1.625rem] leading-[1.4] font-semibold text-ink">{t('link.invalid_title')}</h1>
            <p className="leading-relaxed text-graphite">{message}</p>
            <Button asChild variant="outline">
                <Link to="/register">{t('link.back')}</Link>
            </Button>
        </div>
    );
}
