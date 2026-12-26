import { useEffect, useState } from 'react';
import { Link, Navigate } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { HomeSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { get } from '@/lib/api';
import { useLanguage, useTitle } from '@/lib/i18n';

/**
 * Story 1: the first page after logging in, one greeting per role until the role's own pages arrive. The account comes
 * from GET /api/me; without a valid session the page sends the visitor to /login.
 */
export default function HomePage() {
    const { language, t } = useLanguage();
    useTitle('home.title');
    const [attempt, setAttempt] = useState(0);
    const [loaded, setLoaded] = useState(null);
    // A new language or a retry asks again; until the matching answer arrives, the skeleton shows.
    const key = `${language}:${attempt}`;

    useEffect(() => {
        let current = true;
        get('/me', language).then((result) => current && setLoaded({ key, result }));

        return () => {
            current = false;
        };
    }, [key, language]);

    if (loaded?.key !== key) {
        return <HomeSkeleton />;
    }

    const answer = loaded.result;

    if (answer.status === 401) {
        return <Navigate to="/login" replace />;
    }

    if (answer.status !== 200) {
        return (
            <>
                <div className="mx-auto max-w-3xl space-y-5">
                    <FailureNotice outcome={answer} />
                    <Button variant="outline" onClick={() => setAttempt((count) => count + 1)}>
                        {t('status.retry')}
                    </Button>
                </div>
            </>
        );
    }

    const { role, name, business_name: business } = answer.data;

    return (
        <div className="mx-auto max-w-3xl">
            <p className="w-fit rounded-full bg-accent-subtle px-3 py-1 text-label font-medium text-accent-ink">
                {t(`home.area_${role}`)}
            </p>
            <h1 className="mt-5 text-title font-bold text-ink">{t('home.greeting', { name })}</h1>
            {business && <p className="mt-1 text-lead font-medium text-graphite">{business}</p>}
            <p className="mt-4 text-lead text-graphite">{t(`home.lead_${role}`)}</p>
            <p className="mt-2 text-body text-graphite">{t('home.coming')}</p>
            {role === 'admin' && (
                <Button asChild size="lg" className="mt-6">
                    <Link to="/admin/registrations">{t('home.open_queue')}</Link>
                </Button>
            )}
            {role === 'supplier' && (
                <Button asChild size="lg" className="mt-6">
                    <Link to="/supplier/products">{t('home.open_products')}</Link>
                </Button>
            )}
            {role === 'store' && (
                <Button asChild size="lg" className="mt-6">
                    <Link to="/store/suppliers">{t('home.open_suppliers')}</Link>
                </Button>
            )}
        </div>
    );
}
