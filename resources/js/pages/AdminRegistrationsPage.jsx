import { ArrowRight, Check, Clock, Inbox, Mail, Phone, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useParams, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Notice } from '@/components/Notice';
import { DetailsSkeleton, QueueSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { get, post } from '@/lib/api';
import { useLanguage, useTitle } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const PER_PAGE = 50;
const REASON_MAX = 500;
const BASE = '/admin/registrations';

/** Loads `path` again whenever `key` changes; until the matching answer arrives, `loaded` is null. */
function useAnswer(path, key, language) {
    const [answer, setAnswer] = useState(null);

    useEffect(() => {
        if (path === null) {
            return undefined;
        }
        let current = true;
        get(path, language).then((result) => current && setAnswer({ key, result }));

        return () => {
            current = false;
        };
    }, [path, key, language]);

    return answer?.key === key ? answer.result : null;
}

/**
 * Story 14: the administrator's registration queue. The list of pending requests stays in view while the chosen
 * request's details and its decision sit beside it; on a phone the details take the whole width.
 */
export default function AdminRegistrationsPage() {
    const { language, t } = useLanguage();
    useTitle('admin.title');
    const { id } = useParams();
    const navigate = useNavigate();
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const [done, setDone] = useState(null);

    const queue = useAnswer(`${BASE}?page=${page}`, `${language}:${page}:${version}`, language);

    if (queue?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (queue?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const decided = (outcome) => {
        setDone(outcome);
        setVersion((count) => count + 1);
        navigate({ pathname: BASE, search: search.toString() });
    };

    const total = queue?.status === 200 ? queue.data.total : 0;
    const pages = Math.max(1, Math.ceil(total / PER_PAGE));
    const pageLink = (number) => ({ pathname: BASE, search: number > 1 ? `?page=${number}` : '' });

    return (
        <div className="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-8">
            <section aria-labelledby="queue-title" className={cn(id && 'hidden lg:block')}>
                <h1 id="queue-title" className="text-title font-bold text-ink">
                    {t('admin.title')}
                </h1>
                {queue?.status === 200 && (
                    <p className="mt-1 text-body text-graphite">{t('admin.count', { count: total })}</p>
                )}

                {done && (
                    <Notice tone={done.status === 200 ? 'success' : 'danger'} className="mt-5">
                        {done.message}
                    </Notice>
                )}

                <div className="mt-5">
                    {queue === null && <QueueSkeleton />}
                    {queue !== null && queue.status !== 200 && (
                        <div className="space-y-4">
                            <FailureNotice outcome={queue} />
                            <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                                {t('status.retry')}
                            </Button>
                        </div>
                    )}
                    {queue?.status === 200 && queue.data.items.length === 0 && (
                        <div className="flex flex-col items-center rounded-2xl bg-surface-subtle px-6 py-10 text-center">
                            <Inbox className="size-8 text-graphite" aria-hidden="true" />
                            <p className="mt-3 text-lead font-medium text-ink">{t('admin.empty_title')}</p>
                            <p className="mt-1 text-body text-graphite">{t('admin.empty_body')}</p>
                        </div>
                    )}
                    {queue?.status === 200 && queue.data.items.length > 0 && (
                        <ul className="space-y-2">
                            {queue.data.items.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        to={{ pathname: `${BASE}/${item.id}`, search: search.toString() }}
                                        aria-current={String(item.id) === id ? 'true' : undefined}
                                        onClick={() => setDone(null)}
                                        className={cn(
                                            'block rounded-2xl border border-border shadow-box px-4 py-3 transition-colors hover:bg-surface-subtle',
                                            String(item.id) === id &&
                                                'border-accent bg-accent-subtle hover:bg-accent-subtle',
                                        )}
                                    >
                                        <span className="flex items-start justify-between gap-3">
                                            <span className="min-w-0">
                                                <span className="block truncate text-body font-bold text-ink">
                                                    {item.name}
                                                </span>
                                                <span className="block truncate text-label text-graphite">
                                                    {item.business_name}
                                                </span>
                                            </span>
                                            <span className="shrink-0 rounded-full bg-navy-2-subtle px-2.5 py-0.5 text-caption font-medium text-navy-2">
                                                {t(`admin.role_${item.role}`)}
                                            </span>
                                        </span>
                                        <span className="mt-1 block text-caption text-graphite">
                                            {item.license_number === null ? (
                                                t('admin.no_license')
                                            ) : (
                                                <>
                                                    {t('admin.license_in_list')}{' '}
                                                    <bdi dir="ltr">{item.license_number}</bdi>
                                                </>
                                            )}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    {pages > 1 && (
                        <nav aria-label={t('admin.pages')} className="mt-4 flex items-center justify-between gap-3">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={page <= 1}
                                onClick={() => setSearch(pageLink(page - 1).search)}
                            >
                                {t('admin.previous')}
                            </Button>
                            <span className="text-label text-graphite">{t('admin.page_of', { page, pages })}</span>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={page >= pages}
                                onClick={() => setSearch(pageLink(page + 1).search)}
                            >
                                {t('admin.next')}
                            </Button>
                        </nav>
                    )}
                </div>
            </section>

            <section
                aria-label={t('admin.details')}
                className={cn('lg:sticky lg:top-8 lg:self-start', !id && 'hidden lg:block')}
            >
                {id ? (
                    <Details
                        key={`${id}:${language}`}
                        id={id}
                        back={{ pathname: BASE, search: search.toString() }}
                        onDecided={decided}
                    />
                ) : (
                    <div className="flex min-h-48 flex-col items-center justify-center rounded-2xl border border-dashed border-border px-6 py-10 text-center">
                        <p className="text-body text-graphite">{t('admin.choose')}</p>
                    </div>
                )}
            </section>
        </div>
    );
}

/** One request: who sent it, how to reach them, and the decision. */
function Details({ id, back, onDecided }) {
    const { language, t } = useLanguage();
    const [attempt, setAttempt] = useState(0);
    const [step, setStep] = useState(null);
    const [reason, setReason] = useState('');
    const [sending, setSending] = useState(false);
    const [failure, setFailure] = useState(null);

    const answer = useAnswer(`${BASE}/${id}`, `${id}:${attempt}`, language);

    if (answer === null) {
        return <DetailsSkeleton />;
    }

    const backLink = (
        <Link
            to={back}
            className="mb-4 inline-flex items-center gap-1.5 text-label font-medium text-accent-ink lg:hidden"
        >
            <ArrowRight className="size-4 ltr:rotate-180" aria-hidden="true" />
            {t('admin.back')}
        </Link>
    );

    if (answer.status !== 200) {
        return (
            <div>
                {backLink}
                <div className="space-y-4">
                    <FailureNotice outcome={answer} />
                    {answer.status !== 404 && (
                        <Button variant="outline" onClick={() => setAttempt((count) => count + 1)}>
                            {t('status.retry')}
                        </Button>
                    )}
                </div>
            </div>
        );
    }

    const registration = answer.data;
    const submitted = new Intl.DateTimeFormat(language === 'ar' ? 'ar-u-nu-latn' : 'en-GB', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(new Date(registration.submitted_at));

    const decide = async (action, body) => {
        setSending(true);
        setFailure(null);
        const result = await post(`${BASE}/${id}/${action}`, body, language);
        setSending(false);
        if (result.status === 200 || result.status === 409 || result.status === 404) {
            onDecided(result);

            return;
        }
        setFailure(result);
    };

    const reasonError = failure?.errors?.reason ? t('admin.reason_error') : null;

    return (
        <div>
            {backLink}
            <div className="rounded-2xl border border-border shadow-box p-5 sm:p-6">
                <span className="rounded-full bg-navy-2-subtle px-2.5 py-0.5 text-caption font-medium text-navy-2">
                    {t(`admin.role_${registration.role}`)}
                </span>
                <h2 className="mt-3 text-title font-bold text-ink">{registration.name}</h2>
                <p className="text-lead text-graphite">{registration.business_name}</p>

                <dl className="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt className="text-caption text-graphite">{t('admin.license')}</dt>
                        <dd className="mt-0.5 text-body text-ink">
                            {registration.license_number === null ? (
                                t('admin.no_license')
                            ) : (
                                <bdi dir="ltr">{registration.license_number}</bdi>
                            )}
                        </dd>
                    </div>
                    <div>
                        <dt className="flex items-center gap-1.5 text-caption text-graphite">
                            <Clock className="size-3.5" aria-hidden="true" />
                            {t('admin.submitted')}
                        </dt>
                        <dd className="mt-0.5 text-body text-ink">{submitted}</dd>
                    </div>
                    <div>
                        <dt className="flex items-center gap-1.5 text-caption text-graphite">
                            <Mail className="size-3.5" aria-hidden="true" />
                            {t('admin.email')}
                        </dt>
                        <dd className="mt-0.5 text-body break-all text-ink">
                            <bdi dir="ltr">{registration.email}</bdi>
                        </dd>
                    </div>
                    <div>
                        <dt className="flex items-center gap-1.5 text-caption text-graphite">
                            <Phone className="size-3.5" aria-hidden="true" />
                            {t('admin.phone')}
                        </dt>
                        <dd className="mt-0.5 text-body text-ink">
                            <bdi dir="ltr">{registration.phone}</bdi>
                        </dd>
                    </div>
                </dl>
            </div>

            <div className="mt-5 space-y-4">
                {failure && !reasonError && <FailureNotice outcome={failure} />}

                {step === null && (
                    <div className="flex flex-wrap gap-3">
                        <Button size="lg" onClick={() => setStep('approve')}>
                            <Check aria-hidden="true" />
                            {t('admin.approve')}
                        </Button>
                        <Button size="lg" variant="outline" onClick={() => setStep('reject')}>
                            <X aria-hidden="true" />
                            {t('admin.reject')}
                        </Button>
                    </div>
                )}

                {step === 'approve' && (
                    <div className="space-y-4 rounded-2xl bg-surface-subtle p-5">
                        <p className="text-body text-ink">{t('admin.approve_confirm')}</p>
                        <div className="flex flex-wrap gap-3">
                            <Button disabled={sending} aria-busy={sending} onClick={() => decide('approval', {})}>
                                {sending ? t('status.sending') : t('admin.approve_send')}
                            </Button>
                            <Button variant="ghost" disabled={sending} onClick={() => setStep(null)}>
                                {t('admin.cancel')}
                            </Button>
                        </div>
                    </div>
                )}

                {step === 'reject' && (
                    <form
                        className="space-y-4 rounded-2xl bg-surface-subtle p-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            decide('rejection', { reason });
                        }}
                    >
                        <div className="space-y-2">
                            <Label htmlFor="reason">{t('admin.reason')}</Label>
                            <Textarea
                                id="reason"
                                value={reason}
                                maxLength={REASON_MAX}
                                rows={4}
                                autoFocus
                                aria-invalid={reasonError ? true : undefined}
                                aria-describedby="reason-hint"
                                onChange={(event) => {
                                    setReason(event.target.value);
                                    setFailure(null);
                                }}
                                className="rounded-xl bg-surface text-body"
                            />
                            <p
                                id="reason-hint"
                                className={cn('text-caption', reasonError ? 'text-danger' : 'text-graphite')}
                            >
                                {reasonError ?? t('admin.reason_hint')}{' '}
                                <span dir="ltr">
                                    {reason.length}/{REASON_MAX}
                                </span>
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Button type="submit" variant="destructive" disabled={sending} aria-busy={sending}>
                                {sending ? t('status.sending') : t('admin.reject_send')}
                            </Button>
                            <Button type="button" variant="ghost" disabled={sending} onClick={() => setStep(null)}>
                                {t('admin.cancel')}
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
