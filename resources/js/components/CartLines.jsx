import { Trash2 } from 'lucide-react';
import { useId, useState } from 'react';
import { Link } from 'react-router';
import { Money } from '@/components/Money';
import { QuantityStepper } from '@/components/QuantityStepper';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cartFailure, useCart } from '@/lib/cart';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** One line's quantity and removal: a new quantity is sent when confirmed, and a refusal is said under it. */
function useLine(line, iconOnly = false) {
    const { t } = useLanguage();
    const { setQuantity, remove } = useCart();
    const [value, setValue] = useState(String(line.quantity));
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    // A new quantity from the server (after a change here or in the other view) replaces what the field shows.
    const [shown, setShown] = useState(line.quantity);
    if (shown !== line.quantity) {
        setShown(line.quantity);
        setValue(String(line.quantity));
    }

    const commit = async (next) => {
        const quantity = Number.parseInt(next, 10) || 0;
        if (quantity === line.quantity) {
            setValue(String(line.quantity));

            return;
        }
        setBusy(true);
        const result = await setQuantity(line.id, quantity);
        setBusy(false);
        if (result.status === 200) {
            setError(null);
        } else {
            setError(cartFailure(result, t));
            setValue(String(line.quantity));
        }
    };

    const drop = async () => {
        setBusy(true);
        const result = await remove(line.id);
        setBusy(false);
        if (result.status !== 200) {
            setError(cartFailure(result, t));
        }
    };

    const stepper = (
        <QuantityStepper
            name={line.name}
            value={value}
            onChange={setValue}
            onCommit={commit}
            busy={busy}
            invalid={error !== null}
        />
    );
    const removeButton = (
        <button
            type="button"
            onClick={drop}
            disabled={busy}
            aria-label={t('cart.remove_label', { name: line.name })}
            className="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-label font-medium text-coral hover:bg-danger-subtle focus-visible:outline-2 focus-visible:outline-ring disabled:opacity-50"
        >
            <Trash2 className="size-4" aria-hidden="true" />
            <span className={iconOnly ? 'sr-only' : 'max-sm:sr-only'}>{t('cart.remove')}</span>
        </button>
    );
    const message = (
        <p aria-live="polite" className="text-caption text-danger empty:hidden">
            {error}
        </p>
    );

    return { stepper, removeButton, message };
}

function LineCard({ line, flagged }) {
    const { t } = useLanguage();
    const { stepper, removeButton, message } = useLine(line);

    return (
        <li
            data-reveal
            className={cn(
                'flex h-full flex-col gap-3 rounded-2xl border bg-surface p-4 shadow-box',
                flagged ? 'border-warning' : 'border-border',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="text-body font-bold break-words text-ink">
                        <bdi>{line.name}</bdi>
                    </h3>
                    <p className="mt-0.5 text-label text-graphite">
                        <Money value={line.price} /> {t('catalog.per_unit')} <bdi>{line.unit}</bdi>
                    </p>
                </div>
                {removeButton}
            </div>
            <div className="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3">
                {stepper}
                <Money value={line.subtotal} className="text-lead font-bold text-ink" />
            </div>
            {message}
        </li>
    );
}

function LineRow({ line, flagged }) {
    const { stepper, removeButton, message } = useLine(line, true);

    return (
        <TableRow data-reveal className={cn(flagged && 'bg-warning-subtle hover:bg-warning-subtle')}>
            <TableCell className="font-bold break-words whitespace-normal text-ink">
                <bdi>{line.name}</bdi>
                <span className="block text-caption font-normal text-graphite">
                    <bdi>{line.unit}</bdi>
                </span>
            </TableCell>
            <TableCell>
                <Money value={line.price} />
            </TableCell>
            <TableCell>
                {stepper}
                {message}
            </TableCell>
            <TableCell className="text-end font-bold">
                <Money value={line.subtotal} />
            </TableCell>
            <TableCell className="text-end">{removeButton}</TableCell>
        </TableRow>
    );
}

function LineCompact({ line }) {
    const { stepper, removeButton, message } = useLine(line);

    return (
        <li className="space-y-2 border-t border-border py-3 first:border-0">
            <div className="flex items-start justify-between gap-3">
                <span className="text-label font-bold break-words text-ink">
                    <bdi>{line.name}</bdi>
                </span>
                {removeButton}
            </div>
            <div className="flex items-center justify-between gap-3">
                {stepper}
                <Money value={line.subtotal} className="text-body font-bold text-ink" />
            </div>
            {message}
        </li>
    );
}

/**
 * One supplier's part of the cart (AC 5.1): its lines as cards, table rows or the compact rows of the quick panel,
 * and the supplier's subtotal. The section is named by the supplier, so it can be found by name. `flagged` holds the
 * ids of lines that changed at the last submission (Story 6).
 */
export function CartGroup({ group, view = 'grid', flagged = [] }) {
    const { t } = useLanguage();
    const heading = useId();
    const compact = view === 'compact';

    return (
        <section
            aria-labelledby={heading}
            data-reveal={compact ? undefined : true}
            className={cn(
                '@container rounded-2xl border border-border shadow-box',
                compact ? 'bg-surface p-4' : 'bg-surface-subtle p-4 sm:p-5',
            )}
        >
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id={heading} className={cn('font-bold break-words text-ink', compact ? 'text-body' : 'text-lead')}>
                    <Link to={`/store/suppliers/${group.supplier.id}`} className="hover:underline">
                        <bdi>{group.supplier.business_name}</bdi>
                    </Link>
                </h2>
                <span className="text-label text-graphite">{t('cart.lines', { count: group.lines.length })}</span>
            </div>

            {view === 'grid' && (
                <ul className="mt-4 grid gap-3 @lg:grid-cols-2 @4xl:grid-cols-3">
                    {group.lines.map((line) => (
                        <LineCard key={line.id} line={line} flagged={flagged.includes(line.id)} />
                    ))}
                </ul>
            )}
            {view === 'list' && (
                <div className="mt-4 rounded-2xl border border-border shadow-box bg-surface">
                    <Table className="min-w-[35rem] table-fixed">
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead className="w-[28%]">{t('products.name')}</TableHead>
                                <TableHead className="w-[16%]">{t('cart.unit_price')}</TableHead>
                                <TableHead className="w-[30%]">{t('cart.quantity')}</TableHead>
                                <TableHead className="w-[17%] text-end">{t('cart.line_total')}</TableHead>
                                <TableHead className="w-[9%] text-end">
                                    <span className="sr-only">{t('products.actions')}</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {group.lines.map((line) => (
                                <LineRow key={line.id} line={line} flagged={flagged.includes(line.id)} />
                            ))}
                        </TableBody>
                    </Table>
                </div>
            )}
            {compact && (
                <ul className="mt-2">
                    {group.lines.map((line) => (
                        <LineCompact key={line.id} line={line} />
                    ))}
                </ul>
            )}

            <div className="mt-4 flex items-center justify-between gap-3 border-t border-border pt-3 text-label">
                <span className="text-graphite">{t('cart.subtotal')}</span>
                <Money value={group.subtotal} className="text-body font-bold text-ink" />
            </div>
        </section>
    );
}

/** The grand total of every supplier's lines. */
export function CartTotal({ total, className }) {
    const { t } = useLanguage();
    const heading = useId();

    return (
        <section
            aria-labelledby={heading}
            className={cn('flex items-center justify-between gap-4 rounded-2xl bg-sidebar px-5 py-4', className)}
        >
            <h2 id={heading} className="text-lead font-bold text-accent-foreground">
                {t('cart.total')}
            </h2>
            <Money value={total} className="text-title font-bold text-accent-foreground" />
        </section>
    );
}
