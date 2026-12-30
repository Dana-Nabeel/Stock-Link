import { ChevronRight, PackageSearch } from 'lucide-react';
import { useRef, useState } from 'react';
import { Link, Navigate, useParams, useSearchParams } from 'react-router';
import { AddToCart } from '@/components/AddToCart';
import { CartSheet } from '@/components/CartSheet';
import { FailureNotice } from '@/components/FailureNotice';
import { Money } from '@/components/Money';
import { Notice } from '@/components/Notice';
import { Pager } from '@/components/Pager';
import { CatalogSkeleton } from '@/components/PageSkeleton';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useAnswer } from '@/lib/useAnswer';

const PER_PAGE = 50;

/**
 * Story 4: one supplier's catalog as a store owner sees it: available products by name, with category, unit and
 * price, as cards or a table. A supplier the store may not see answers NotFound and the page says so. Story 5 adds a
 * quantity and "add to cart" to each product, and the quick cart beside the view switch.
 */
export default function StoreCatalogPage() {
    const { language, t } = useLanguage();
    const { id } = useParams();
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const [view, setView] = useView('catalog');
    const answer = useAnswer(
        `/suppliers/${encodeURIComponent(id)}/products?page=${page}`,
        `${id}:${language}:${page}:${version}`,
        language,
    );
    useTitle('catalog.title');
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
    const category = (item) => (language === 'ar' ? item.category_name_ar : item.category_name_en);

    return (
        <div>
            <Link
                to="/store/suppliers"
                className="inline-flex items-center gap-1 text-label font-medium text-accent-ink hover:underline"
            >
                <ChevronRight className="size-4 ltr:rotate-180" aria-hidden="true" />
                {t('catalog.back')}
            </Link>

            {answer?.status === 404 ? (
                <div className="mt-6 max-w-xl">
                    <Notice tone="info">
                        <strong className="block font-bold">{t('catalog.missing_title')}</strong>
                        {t('catalog.missing_body')}
                    </Notice>
                </div>
            ) : (
                <>
                    <div className="mt-4 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            {answer?.status === 200 ? (
                                <>
                                    <h1 className="text-title font-bold break-words text-ink">
                                        <bdi>{answer.data.supplier.business_name}</bdi>
                                    </h1>
                                    <p className="mt-1 text-body text-graphite">
                                        {t('catalog.count', { count: total })}
                                    </p>
                                </>
                            ) : (
                                <h1 className="text-title font-bold text-ink">{t('catalog.title')}</h1>
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <CartSheet />
                            <ViewToggle view={view} onChange={setView} />
                        </div>
                    </div>

                    <div ref={content} className="mt-6">
                        {answer === null && <CatalogSkeleton view={view} />}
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
                                <PackageSearch className="size-8 text-graphite" aria-hidden="true" />
                                <p className="mt-3 text-lead font-medium text-ink">{t('catalog.empty_title')}</p>
                                <p className="mt-1 max-w-md text-body text-graphite">{t('catalog.empty_body')}</p>
                            </div>
                        )}
                        {items.length > 0 && view === 'grid' && (
                            <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {items.map((item) => (
                                    <li
                                        key={item.id}
                                        data-reveal
                                        className="flex h-full flex-col gap-3 rounded-2xl border border-border shadow-box bg-surface p-5"
                                    >
                                        <span className="w-fit rounded-full bg-navy-2-subtle px-2.5 py-0.5 text-caption font-medium text-navy-2">
                                            {category(item)}
                                        </span>
                                        <h2 className="text-body font-bold break-words text-ink">
                                            <bdi>{item.name}</bdi>
                                        </h2>
                                        <div className="mt-auto flex items-end justify-between gap-3 border-t border-border pt-3">
                                            <span className="text-label text-graphite">
                                                {t('catalog.per_unit')} <bdi>{item.unit}</bdi>
                                            </span>
                                            <Money value={item.price} className="text-lead font-bold text-ink" />
                                        </div>
                                        <AddToCart product={item} />
                                    </li>
                                ))}
                            </ul>
                        )}
                        {items.length > 0 && view === 'list' && (
                            <div className="rounded-2xl border border-border shadow-box">
                                <Table>
                                    <TableHeader>
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead>{t('products.name')}</TableHead>
                                            <TableHead>{t('products.category')}</TableHead>
                                            <TableHead>{t('products.unit')}</TableHead>
                                            <TableHead className="text-end">{t('products.price')}</TableHead>
                                            <TableHead>{t('cart.quantity')}</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {items.map((item) => (
                                            <TableRow key={item.id} data-reveal>
                                                <TableCell className="max-w-72 font-bold break-words text-ink">
                                                    <bdi>{item.name}</bdi>
                                                </TableCell>
                                                <TableCell>{category(item)}</TableCell>
                                                <TableCell>
                                                    <bdi>{item.unit}</bdi>
                                                </TableCell>
                                                <TableCell className="text-end font-bold">
                                                    <Money value={item.price} />
                                                </TableCell>
                                                <TableCell className="pt-5">
                                                    <AddToCart product={item} />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        )}
                        <Pager
                            page={page}
                            pages={Math.ceil(total / PER_PAGE)}
                            label={t('catalog.pages')}
                            onChange={(number) => setSearch(number > 1 ? `?page=${number}` : '')}
                        />
                    </div>
                </>
            )}
        </div>
    );
}
