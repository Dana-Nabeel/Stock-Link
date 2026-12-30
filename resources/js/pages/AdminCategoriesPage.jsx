import { Pencil, Plus, Tags } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Navigate } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Notice } from '@/components/Notice';
import { CategoriesSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { get, request } from '@/lib/api';
import { useLanguage, useTitle } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const BASE = '/admin/categories';
const NAME_MAX = 80;

/** The field errors of an answer: validation messages, or the taken name's field (CategoryNameTaken). */
function fieldErrors(answer) {
    if (answer?.code === 'CategoryNameTaken') {
        return { [answer.data.details?.field ?? 'name_en']: answer.message };
    }

    return answer?.errors ?? {};
}

/** The two names of a category, each in its own script direction. */
function NameFields({ idPrefix, names, errors, onChange, disabled }) {
    const { t } = useLanguage();

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {[
                ['name_ar', 'rtl', 'ar'],
                ['name_en', 'ltr', 'en'],
            ].map(([field, dir, lang]) => (
                <div key={field} className="space-y-2">
                    <Label htmlFor={`${idPrefix}-${field}`}>{t(`categories.${field}`)}</Label>
                    <Input
                        id={`${idPrefix}-${field}`}
                        dir={dir}
                        lang={lang}
                        value={names[field]}
                        maxLength={NAME_MAX}
                        disabled={disabled}
                        aria-invalid={errors[field] ? true : undefined}
                        aria-describedby={errors[field] ? `${idPrefix}-${field}-error` : undefined}
                        onChange={(event) => onChange({ ...names, [field]: event.target.value })}
                    />
                    {errors[field] && (
                        <p id={`${idPrefix}-${field}-error`} className="text-caption text-danger">
                            {errors[field]}
                        </p>
                    )}
                </div>
            ))}
        </div>
    );
}

/**
 * Story 12: the administrator's category list. Suppliers choose from the active categories when they add products;
 * a deactivated category stays here, marked, and keeps its products.
 */
export default function AdminCategoriesPage() {
    const { language, t } = useLanguage();
    useTitle('categories.title');
    const [version, setVersion] = useState(0);
    const [loaded, setLoaded] = useState(null);
    const [done, setDone] = useState(null);
    const [names, setNames] = useState({ name_ar: '', name_en: '' });
    const [adding, setAdding] = useState(null);
    const [sending, setSending] = useState(false);
    const key = `${language}:${version}`;

    useEffect(() => {
        let current = true;
        get(BASE, language).then((result) => current && setLoaded({ key, result }));

        return () => {
            current = false;
        };
    }, [key, language]);

    const answer = loaded?.key === key ? loaded.result : null;

    if (answer?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (answer?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const changed = (outcome) => {
        setDone(outcome);
        setVersion((count) => count + 1);
    };

    const add = async (event) => {
        event.preventDefault();
        setSending(true);
        setDone(null);
        const result = await request('POST', BASE, names, language);
        setSending(false);
        if (result.status === 201) {
            setNames({ name_ar: '', name_en: '' });
            setAdding(null);
            changed(result);

            return;
        }
        setAdding(result);
    };

    const items = answer?.status === 200 ? answer.data.items : [];
    const active = items.filter((item) => item.is_active).length;
    const addErrors = fieldErrors(adding);
    const addFailure = adding && Object.keys(addErrors).length === 0 ? adding : null;

    return (
        <div className="mx-auto max-w-4xl">
            <h1 className="text-title font-bold text-ink">{t('categories.title')}</h1>
            <p className="mt-1 text-body text-graphite">{t('categories.lead')}</p>

            <form onSubmit={add} className="mt-6 space-y-4 rounded-2xl bg-surface-subtle p-5" noValidate>
                <h2 className="text-lead font-bold text-ink">{t('categories.add_title')}</h2>
                <NameFields
                    idPrefix="new"
                    names={names}
                    errors={addErrors}
                    disabled={sending}
                    onChange={(next) => {
                        setNames(next);
                        setAdding(null);
                    }}
                />
                {addFailure && <FailureNotice outcome={addFailure} />}
                <Button type="submit" disabled={sending} aria-busy={sending}>
                    <Plus aria-hidden="true" />
                    {sending ? t('status.sending') : t('categories.add')}
                </Button>
            </form>

            {done && (
                <Notice tone="success" className="mt-5">
                    {done.message}
                </Notice>
            )}

            <section aria-labelledby="list-title" className="mt-8">
                <div className="flex items-baseline justify-between gap-3">
                    <h2 id="list-title" className="text-lead font-bold text-ink">
                        {t('categories.list_title')}
                    </h2>
                    {answer?.status === 200 && items.length > 0 && (
                        <p className="text-label text-graphite">
                            {t('categories.count', { active, total: items.length })}
                        </p>
                    )}
                </div>

                <div className="mt-4">
                    {answer === null && <CategoriesSkeleton />}
                    {answer !== null && answer.status !== 200 && (
                        <div className="space-y-4">
                            <FailureNotice outcome={answer} />
                            <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                                {t('status.retry')}
                            </Button>
                        </div>
                    )}
                    {answer?.status === 200 && items.length === 0 && (
                        <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-10 text-center">
                            <Tags className="size-8 text-graphite" aria-hidden="true" />
                            <p className="mt-3 text-lead font-medium text-ink">{t('categories.empty_title')}</p>
                            <p className="mt-1 text-body text-graphite">{t('categories.empty_body')}</p>
                        </div>
                    )}
                    {items.length > 0 && (
                        <ul className="divide-y divide-border rounded-2xl border border-border shadow-box">
                            {items.map((item) => (
                                <CategoryRow
                                    key={`${item.id}:${item.name_ar}:${item.name_en}:${item.is_active}`}
                                    category={item}
                                    onChanged={changed}
                                    onStart={() => setDone(null)}
                                />
                            ))}
                        </ul>
                    )}
                </div>
            </section>
        </div>
    );
}

/** One category: its names and state, renamed in place, deactivated after a confirmation. */
function CategoryRow({ category, onChanged, onStart }) {
    const { language, t } = useLanguage();
    const [step, setStep] = useState(null);
    const [names, setNames] = useState({ name_ar: category.name_ar, name_en: category.name_en });
    const [failure, setFailure] = useState(null);
    const [sending, setSending] = useState(false);

    const run = async (method, path, body) => {
        setSending(true);
        setFailure(null);
        const result = await request(method, path, body, language);
        setSending(false);
        if (result.status === 200) {
            setStep(null);
            onChanged(result);

            return;
        }
        setFailure(result);
    };

    const errors = fieldErrors(failure);
    const otherFailure = failure && Object.keys(errors).length === 0 ? failure : null;

    return (
        <li className="p-4 sm:px-5">
            {step === 'rename' ? (
                <form
                    noValidate
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        run('PATCH', `${BASE}/${category.id}`, names);
                    }}
                >
                    <NameFields
                        idPrefix={`category-${category.id}`}
                        names={names}
                        errors={errors}
                        disabled={sending}
                        onChange={(next) => {
                            setNames(next);
                            setFailure(null);
                        }}
                    />
                    {otherFailure && <FailureNotice outcome={otherFailure} />}
                    <div className="flex flex-wrap gap-3">
                        <Button type="submit" size="sm" disabled={sending} aria-busy={sending}>
                            {sending ? t('status.sending') : t('categories.save')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            disabled={sending}
                            onClick={() => setStep(null)}
                        >
                            {t('categories.cancel')}
                        </Button>
                    </div>
                </form>
            ) : (
                <>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="min-w-0">
                            <p className="flex flex-wrap items-center gap-2">
                                <span lang="ar" dir="rtl" className="text-body font-bold break-words text-ink">
                                    {category.name_ar}
                                </span>
                                <span
                                    className={cn(
                                        'rounded-full px-2.5 py-0.5 text-caption font-medium',
                                        category.is_active
                                            ? 'bg-accent-subtle text-accent-ink'
                                            : 'bg-surface-subtle text-graphite',
                                    )}
                                >
                                    {t(category.is_active ? 'categories.active' : 'categories.inactive')}
                                </span>
                            </p>
                            <p lang="en" dir="ltr" className="text-label break-words text-graphite">
                                <bdi>{category.name_en}</bdi>
                            </p>
                        </div>
                        {step === null && (
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => {
                                        onStart();
                                        setStep('rename');
                                    }}
                                    aria-label={t('categories.rename_label', { name: category.name_ar })}
                                >
                                    <Pencil aria-hidden="true" />
                                    {t('categories.rename')}
                                </Button>
                                {category.is_active && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => {
                                            onStart();
                                            setStep('deactivate');
                                        }}
                                        aria-label={t('categories.deactivate_label', { name: category.name_ar })}
                                    >
                                        {t('categories.deactivate')}
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>
                    {step === 'deactivate' && (
                        <div className="mt-4 space-y-3 rounded-xl bg-surface-subtle p-4">
                            <p className="text-body text-ink">{t('categories.deactivate_confirm')}</p>
                            {otherFailure && <FailureNotice outcome={otherFailure} />}
                            <div className="flex flex-wrap gap-3">
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    disabled={sending}
                                    aria-busy={sending}
                                    onClick={() => run('POST', `${BASE}/${category.id}/deactivation`, {})}
                                >
                                    {sending ? t('status.sending') : t('categories.deactivate_send')}
                                </Button>
                                <Button size="sm" variant="ghost" disabled={sending} onClick={() => setStep(null)}>
                                    {t('categories.cancel')}
                                </Button>
                            </div>
                        </div>
                    )}
                </>
            )}
        </li>
    );
}
