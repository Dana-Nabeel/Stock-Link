import { ChevronRight, Search, UsersRound } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Link, Navigate, useNavigate, useParams, useSearchParams } from 'react-router';
import { AccountPanel } from '@/components/AccountPanel';
import { AccountStatusPill, RolePill } from '@/components/AccountPills';
import { FailureNotice } from '@/components/FailureNotice';
import { AccountsSkeleton } from '@/components/PageSkeleton';
import { Pager } from '@/components/Pager';
import { ViewToggle, useView } from '@/components/ViewToggle';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Sheet, SheetContent } from '@/components/ui/sheet';
import { useLanguage, useTitle } from '@/lib/i18n';
import { useReveal } from '@/lib/motion/useReveal';
import { useAnswer } from '@/lib/useAnswer';
import { cn } from '@/lib/utils';

const PER_PAGE = 50;
const BASE = '/admin/accounts';
const FILTERS = ['all', 'active', 'suspended'];
const TYPING_PAUSE = 300;

function AccountCard({ account, to }) {
    const { t } = useLanguage();

    return (
        <Link
            id={`account-${account.id}`}
            to={to}
            className="flex h-full flex-col gap-4 rounded-2xl border border-border shadow-box bg-surface p-5 transition-colors hover:border-accent hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring"
        >
            <span className="flex items-start justify-between gap-3">
                <RolePill role={account.role} />
                <AccountStatusPill status={account.status} />
            </span>
            <span>
                <span className="block text-lead font-bold break-words text-ink">
                    <bdi>{account.business_name}</bdi>
                </span>
                <span className="block text-label break-words text-graphite">
                    <bdi>{account.name}</bdi>
                </span>
            </span>
            <span className="mt-auto flex items-center gap-1 text-label font-medium text-accent-ink">
                {t('accounts.open')}
                <ChevronRight className="size-4 rtl:rotate-180" aria-hidden="true" />
            </span>
        </Link>
    );
}

function AccountRow({ account, to }) {
    return (
        <Link
            id={`account-${account.id}`}
            to={to}
            className="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-4 transition-colors hover:bg-surface-subtle focus-visible:outline-2 focus-visible:outline-ring sm:flex-nowrap"
        >
            <span className="min-w-0 flex-1 basis-full sm:basis-0">
                <span className="block text-body font-bold break-words text-ink">
                    <bdi>{account.business_name}</bdi>
                </span>
                <span className="block text-label break-words text-graphite">
                    <bdi>{account.name}</bdi>
                </span>
            </span>
            <span className="sm:w-24">
                <RolePill role={account.role} />
            </span>
            <span className="sm:w-24">
                <AccountStatusPill status={account.status} />
            </span>
            <ChevronRight className="ms-auto size-4 shrink-0 text-accent-ink rtl:rotate-180" aria-hidden="true" />
        </Link>
    );
}

/** The search box and the status buttons (owner's choice, 2026-12-29). The search starts when the typing pauses. */
function Filters({ term, status, onChange }) {
    const { t } = useLanguage();
    const [text, setText] = useState(term);
    const [applied, setApplied] = useState(term);
    const timer = useRef(null);
    // Going back in the browser changes the address, and the box follows it.
    if (term !== applied) {
        setApplied(term);
        if (term !== text.trim()) {
            setText(term);
        }
    }
    useEffect(() => () => clearTimeout(timer.current), []);

    const type = (event) => {
        const { value } = event.target;
        setText(value);
        clearTimeout(timer.current);
        timer.current = setTimeout(() => onChange(value.trim(), status), TYPING_PAUSE);
    };
    const choose = (next) => {
        clearTimeout(timer.current);
        onChange(text.trim(), next);
    };

    return (
        <div className="mt-6 flex flex-wrap items-center gap-3">
            <div className="relative w-full sm:w-80">
                <Search
                    className="pointer-events-none absolute start-4 top-1/2 size-4 -translate-y-1/2 text-graphite"
                    aria-hidden="true"
                />
                <Input
                    type="search"
                    aria-label={t('accounts.search')}
                    placeholder={t('accounts.search')}
                    autoComplete="off"
                    maxLength={255}
                    value={text}
                    onChange={type}
                    className="ps-10"
                />
            </div>
            <div role="group" aria-label={t('accounts.filter')} className="flex flex-wrap gap-2">
                {FILTERS.map((filter) => (
                    <button
                        key={filter}
                        type="button"
                        aria-pressed={status === filter}
                        onClick={() => choose(filter)}
                        className={cn(
                            'rounded-full px-4 py-2 text-label font-medium transition-colors',
                            'focus-visible:outline-2 focus-visible:outline-ring',
                            status === filter
                                ? 'bg-sidebar text-accent-foreground'
                                : 'bg-track text-ink hover:bg-border',
                        )}
                    >
                        {t(`accounts.filter_${filter}`)}
                    </button>
                ))}
            </div>
        </div>
    );
}

/**
 * Story 11: the approved suppliers and stores, by name, as cards or a list. An account opens in a panel beside them
 * and has its own address; the search, the status and the page are in the address too.
 */
export default function AdminAccountsPage() {
    const { language, t } = useLanguage();
    useTitle('accounts.title');
    const { id } = useParams();
    const navigate = useNavigate();
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const term = search.get('search') ?? '';
    const status = FILTERS.includes(search.get('status')) ? search.get('status') : 'all';
    const [version, setVersion] = useState(0);
    const [view, setView] = useView('accounts');
    const query = new URLSearchParams({ page, search: term, status }).toString();
    const answer = useAnswer(`${BASE}?${query}`, `${language}:${query}`, language, version);
    const content = useRef(null);
    const heading = useRef(null);
    useReveal(content, [view, query, answer !== null]);
    // The panel keeps its account while it slides out.
    const [shown, setShown] = useState(id);
    if (id !== undefined && id !== shown) {
        setShown(id);
    }

    if (answer?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (answer?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const items = answer?.status === 200 ? answer.data.items : [];
    const total = answer?.status === 200 ? answer.data.total : 0;
    const filtered = term !== '' || status !== 'all';
    const linkTo = (account) => ({ pathname: `${BASE}/${account.id}`, search: search.toString() });
    const reload = () => setVersion((count) => count + 1);
    const show = (next, options) =>
        setSearch(
            Object.entries({ search: term, status, page: 1, ...next }).filter(
                ([, value]) => value !== '' && value !== 'all' && value !== 1,
            ),
            options,
        );
    const returnFocus = (event) => {
        event.preventDefault();
        (document.getElementById(`account-${shown}`) ?? heading.current)?.focus();
    };

    return (
        <div>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 ref={heading} tabIndex={-1} className="text-title font-bold text-ink outline-none">
                        {t('accounts.title')}
                    </h1>
                    <p className="mt-1 text-body text-graphite" aria-live="polite">
                        {answer?.status === 200
                            ? t(filtered ? 'accounts.results' : 'accounts.count', { count: total })
                            : t('accounts.lead')}
                    </p>
                </div>
                <ViewToggle view={view} onChange={setView} />
            </div>

            <Filters
                term={term}
                status={status}
                onChange={(text, next) => show({ search: text, status: next }, { replace: true })}
            />

            <div ref={content} className="mt-6">
                {answer === null && <AccountsSkeleton view={view} />}
                {answer !== null && answer.status !== 200 && (
                    <div className="space-y-4">
                        <FailureNotice outcome={answer} />
                        <Button variant="outline" onClick={reload}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {answer?.status === 200 && total === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                        <UsersRound className="size-8 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">
                            {t(filtered ? 'accounts.none_title' : 'accounts.empty_title')}
                        </p>
                        <p className="mt-1 max-w-md text-body text-graphite">
                            {t(filtered ? 'accounts.none_body' : 'accounts.empty_body')}
                        </p>
                    </div>
                )}
                {items.length > 0 && (
                    <ul
                        aria-label={t('accounts.title')}
                        className={
                            view === 'grid'
                                ? 'grid gap-4 sm:grid-cols-2 xl:grid-cols-3'
                                : 'divide-y divide-border rounded-2xl border border-border shadow-box'
                        }
                    >
                        {items.map((account) => (
                            <li key={account.id} data-reveal>
                                {view === 'grid' ? (
                                    <AccountCard account={account} to={linkTo(account)} />
                                ) : (
                                    <AccountRow account={account} to={linkTo(account)} />
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                <Pager
                    page={page}
                    pages={Math.ceil(total / PER_PAGE)}
                    label={t('accounts.pages')}
                    onChange={(number) => show({ page: number })}
                />
            </div>

            <Sheet
                open={id !== undefined}
                onOpenChange={(open) => !open && navigate({ pathname: BASE, search: search.toString() })}
            >
                <SheetContent closeLabel={t('orders.close')} className="gap-0" onCloseAutoFocus={returnFocus}>
                    <AccountPanel key={shown} id={shown} onChanged={reload} />
                </SheetContent>
            </Sheet>
        </div>
    );
}
