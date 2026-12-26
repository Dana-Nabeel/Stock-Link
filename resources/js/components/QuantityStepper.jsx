import { Minus, Plus } from 'lucide-react';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export const MAX_QUANTITY = 1_000_000;

/** Digits only, so the field never holds 1.5 or −1 (AC 5.3); an empty field stays empty until it is sent. */
export function cleanQuantity(text) {
    return text.replace(/\D/g, '').slice(0, 7);
}

/**
 * A whole number of units with − and + beside it. `onCommit` runs on −, + and when the typed number is confirmed
 * (Enter or leaving the field); the page decides when to send it.
 */
export function QuantityStepper({
    name,
    value,
    onChange,
    onCommit = () => {},
    busy = false,
    invalid = false,
    className,
}) {
    const { t } = useLanguage();
    const number = Number.parseInt(value, 10) || 0;
    const step = (delta) => {
        const next = String(Math.min(MAX_QUANTITY, Math.max(1, number + delta)));
        onChange(next);
        onCommit(next);
    };

    return (
        <div
            dir="ltr"
            aria-busy={busy}
            className={cn(
                'inline-flex h-10 items-center rounded-xl border border-field-border bg-surface',
                invalid && 'border-danger',
                className,
            )}
        >
            <button
                type="button"
                onClick={() => step(-1)}
                disabled={busy || number <= 1}
                aria-label={t('cart.decrease', { name })}
                className="flex size-10 items-center justify-center rounded-s-xl text-accent-ink hover:bg-track focus-visible:outline-2 focus-visible:outline-ring disabled:text-graphite disabled:opacity-50"
            >
                <Minus className="size-4" aria-hidden="true" />
            </button>
            <input
                type="text"
                inputMode="numeric"
                autoComplete="off"
                value={value}
                aria-label={t('cart.quantity_of', { name })}
                aria-invalid={invalid}
                onChange={(event) => onChange(cleanQuantity(event.target.value))}
                onBlur={() => onCommit(value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        onCommit(value);
                    }
                }}
                className="h-full w-16 border-x border-field-border bg-transparent text-center text-body font-bold text-ink tabular-nums focus-visible:outline-2 focus-visible:outline-ring"
            />
            <button
                type="button"
                onClick={() => step(1)}
                disabled={busy || number >= MAX_QUANTITY}
                aria-label={t('cart.increase', { name })}
                className="flex size-10 items-center justify-center rounded-e-xl text-accent-ink hover:bg-track focus-visible:outline-2 focus-visible:outline-ring disabled:text-graphite disabled:opacity-50"
            >
                <Plus className="size-4" aria-hidden="true" />
            </button>
        </div>
    );
}
