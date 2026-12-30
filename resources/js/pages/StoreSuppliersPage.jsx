import { ChevronRight, Store } from 'lucide-react';
import { Link, Navigate, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Pager } from '@/components/Pager';
import { DirectorySkeleton } from '@/components/PageSkeleton';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useAnswer } from '@/lib/useAnswer';
import { useRef, useState } from 'react';

const PER_PAGE = 50;

/** The first letter of a business name for its badge, after the Arabic article "ال" (النور → ن). */
const letter = (name) => {
    const letters = Array.from(name.trim());

    return (letters[0] === 'ا' && letters[1] === 'ل' && letters.length > 3 ? letters[2] : letters[0]) ?? '';
};

/**
 * Story 4: the suppliers a store owner can order from (approved and active), each opening its catalog. The owner
 * picks cards or a list; the choice is kept on this device.
 */
export default function StoreSuppliersPage() {
    const { language, t } = useLanguage();
    useTitle('directory.title');
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const [view, setView] = useView('directory');
    const answer = useAnswer(`/suppliers?page=${page}`, `${language}:${page}:${version}`, language);
    const content = useRef(null);
    useReveal(content, [view, answer]);

    if (answer?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (answer?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const items = answer?.status === 200 ? answer.data.items : [];
    const total = answer?.status === 200 ? answer.data.total : 0;

    return (
        <div>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-title font-bold text-ink">{t('directory.title')}</h1>
                    <p className="mt-1 text-body text-graphite">
                        {answer?.status === 200 ? t('directory.count', { count: total }) : t('directory.lead')}
                    </p>
                </div>
                <ViewToggle view={view} onChange={setView} />
            </div>

            <div ref={content} className="mt-6">
                {answer === null && <DirectorySkeleton view={view} />}
                {answer !== null && answer.status !== 200 && (
                    <div className="space-y-4">
                        <FailureNotice outcome={answer} />
                        <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {answer?.status === 200 && total === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                        <Store className="size-8 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">{t('directory.empty_title')}</p>
                        <p className="mt-1 max-w-md text-body text-graphite">{t('directory.empty_body')}</p>
                    </div>
                )}
                {items.length > 0 && view === 'grid' && (
                    <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {items.map((supplier) => (
                            <li key={supplier.id} data-reveal>
                                <Link
                                    to={`/store/suppliers/${supplier.id}`}
                                    className="group flex h-full flex-col gap-4 rounded-2xl border border-border shadow-box bg-surface p-5 transition-colors hover:border-accent hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    <span
                                        aria-hidden="true"
                                        className="flex size-12 items-center justify-center rounded-xl bg-navy-2-subtle text-lead font-bold text-navy-2"
                                    >
                                        {letter(supplier.business_name)}
                                    </span>
                                    <span className="text-lead font-bold break-words text-ink">
                                        <bdi>{supplier.business_name}</bdi>
                                    </span>
                                    <span className="mt-auto flex items-center gap-1 text-label font-medium text-accent-ink">
                                        {t('directory.open')}
                                        <ChevronRight className="size-4 rtl:rotate-180" aria-hidden="true" />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                {items.length > 0 && view === 'list' && (
                    <ul className="divide-y divide-border rounded-2xl border border-border shadow-box">
                        {items.map((supplier) => (
                            <li key={supplier.id} data-reveal>
                                <Link
                                    to={`/store/suppliers/${supplier.id}`}
                                    className="flex items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring"
                                >
                                    <span className="text-body font-bold break-words text-ink">
                                        <bdi>{supplier.business_name}</bdi>
                                    </span>
                                    <span className="flex shrink-0 items-center gap-1 text-label font-medium text-accent-ink">
                                        {t('directory.open')}
                                        <ChevronRight className="size-4 rtl:rotate-180" aria-hidden="true" />
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Pager
                    page={page}
                    pages={Math.ceil(total / PER_PAGE)}
                    label={t('directory.pages')}
                    onChange={(number) => setSearch(number > 1 ? `?page=${number}` : '')}
                />
            </div>
        </div>
    );
}
