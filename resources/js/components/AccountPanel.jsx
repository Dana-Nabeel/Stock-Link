import { BadgeCheck, Clock, Mail, Phone } from 'lucide-react';
import { useRef, useState } from 'react';
import { AccountDialog } from '@/components/AccountDialog';
import { AccountStatusPill, RolePill } from '@/components/AccountPills';
import { FailureNotice } from '@/components/FailureNotice';
import { Notice } from '@/components/Notice';
import { AccountDetailsSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useLanguage } from '@/lib/i18n';
import { useAnswer } from '@/lib/useAnswer';

const OPEN = ['pending', 'confirmed', 'ready'];

const countOpen = (account) => OPEN.reduce((sum, status) => sum + account.open_orders[status], 0);

function Fact({ Icon, label, children }) {
    return (
        <div className="min-w-0">
            <dt className="flex items-center gap-1.5 text-caption text-graphite">
                <Icon className="size-3.5 shrink-0" aria-hidden="true" />
                {label}
            </dt>
            <dd className="mt-0.5 text-body break-words text-ink">{children}</dd>
        </div>
    );
}

function Details({ account }) {
    const { language, t } = useLanguage();
    const approved = new Intl.DateTimeFormat(language === 'ar' ? 'ar-u-nu-latn' : 'en-GB', {
        dateStyle: 'long',
    }).format(new Date(account.approved_at));
    const open = countOpen(account);

    return (
        <>
            <dl className="grid gap-5 sm:grid-cols-2">
                <Fact Icon={BadgeCheck} label={t('admin.license')}>
                    {account.license_number ? <bdi>{account.license_number}</bdi> : t('admin.no_license')}
                </Fact>
                <Fact Icon={Clock} label={t('accounts.approved_at')}>
                    {approved}
                </Fact>
                <Fact Icon={Mail} label={t('admin.email')}>
                    <bdi>{account.email}</bdi>
                </Fact>
                <Fact Icon={Phone} label={t('admin.phone')}>
                    <bdi dir="ltr">{account.phone}</bdi>
                </Fact>
            </dl>
            <div className="rounded-2xl bg-surface-subtle p-4">
                <p className="text-label font-bold text-ink">
                    {open === 0 ? t('accounts.no_open_orders') : t('accounts.open_orders', { count: open })}
                </p>
                {open > 0 && (
                    <ul className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-label text-graphite">
                        {OPEN.filter((status) => account.open_orders[status] > 0).map((status) => (
                            <li key={status}>
                                {t(`orders.status_${status}`)}:{' '}
                                <span className="tabular-nums">{account.open_orders[status]}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

/**
 * Story 11: one account in the side panel (owner's choice, 2026-12-29) with its contact details, its open orders and
 * the button that deactivates or reactivates it. After an answer the panel and the list behind it load again.
 */
export function AccountPanel({ id, onChanged }) {
    const { language, t } = useLanguage();
    const [version, setVersion] = useState(0);
    const answer = useAnswer(`/admin/accounts/${id}`, `${language}:${id}`, language, version);
    const [outcome, setOutcome] = useState(null);
    const [asking, setAsking] = useState(false);
    const result = useRef(null);
    const opener = useRef(null);
    const answered = useRef(false);

    const account = answer?.status === 200 ? answer.data : null;
    const reload = () => setVersion((count) => count + 1);

    const ask = () => {
        answered.current = false;
        setAsking(true);
    };
    const settle = (answerOfStep) => {
        answered.current = true;
        setOutcome(answerOfStep);
        setAsking(false);
        reload();
        onChanged();
    };
    // After an answer the focus goes to it; after going back, to the button that asked.
    const settleFocus = (event) => {
        event.preventDefault();
        (answered.current ? result.current : opener.current)?.focus();
    };

    return (
        <>
            <SheetHeader>
                {account && (
                    <span className="flex gap-2">
                        <RolePill role={account.role} />
                        <AccountStatusPill status={account.status} />
                    </span>
                )}
                <SheetTitle className="text-title break-words">
                    {account ? <bdi>{account.business_name}</bdi> : t('accounts.details')}
                </SheetTitle>
                <SheetDescription>{account ? <bdi>{account.name}</bdi> : t('accounts.details_lead')}</SheetDescription>
            </SheetHeader>
            <div className="flex-1 space-y-6 overflow-y-auto px-6 pb-6">
                <div ref={result} tabIndex={-1} className="outline-none empty:hidden">
                    {outcome && (
                        <Notice tone={outcome.status === 200 ? 'success' : 'danger'}>
                            {outcome.status === 404 ? t('accounts.missing') : outcome.message}
                        </Notice>
                    )}
                </div>
                {answer === null && <AccountDetailsSkeleton />}
                {answer !== null && account === null && (
                    <div className="space-y-4">
                        <FailureNotice
                            outcome={answer.status === 404 ? { ...answer, message: t('accounts.missing') } : answer}
                        />
                        {answer.status !== 404 && (
                            <Button variant="outline" onClick={reload}>
                                {t('status.retry')}
                            </Button>
                        )}
                    </div>
                )}
                {account && <Details account={account} />}
            </div>
            {account && (
                <SheetFooter className="border-t border-border">
                    <Button
                        ref={opener}
                        variant={account.status === 'active' ? 'destructive' : 'default'}
                        className="w-full"
                        onClick={ask}
                    >
                        {t(account.status === 'active' ? 'accounts.deactivation' : 'accounts.reactivation')}
                    </Button>
                </SheetFooter>
            )}
            {account && (
                <AccountDialog
                    account={account}
                    openOrders={countOpen(account)}
                    open={asking}
                    onOpenChange={setAsking}
                    onAnswer={settle}
                    onCloseAutoFocus={settleFocus}
                />
            )}
        </>
    );
}
