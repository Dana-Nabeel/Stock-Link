import { Send } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import { CHANGES_ID } from '@/components/CartChanges';
import { CartTotal } from '@/components/CartLines';
import { FailureNotice } from '@/components/FailureNotice';
import { FormField } from '@/components/FormField';
import { Money } from '@/components/Money';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { useLanguage } from '@/lib/i18n';

const NOTE_MAX = 500;

/** The question before sending (owner's choice, 2026-12-27): a store cannot cancel an order once it is sent. */
function ConfirmDialog({ cart, sending, onConfirm }) {
    const { t } = useLanguage();
    const [open, setOpen] = useState(false);
    const answered = useRef(false);

    // After an answer the focus goes to what changed in the cart, if anything did; otherwise back to the button.
    const settleFocus = (event) => {
        const notice = answered.current ? document.getElementById(CHANGES_ID) : null;
        answered.current = false;
        if (notice) {
            event.preventDefault();
            notice.focus();
        }
    };

    return (
        <AlertDialog open={open} onOpenChange={(next) => !sending && setOpen(next)}>
            <AlertDialogTrigger asChild>
                <Button size="lg" className="w-full">
                    <Send className="size-4 rtl:-scale-x-100" aria-hidden="true" />
                    {t('checkout.send')}
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent onCloseAutoFocus={settleFocus}>
                <AlertDialogTitle>{t('checkout.confirm_title')}</AlertDialogTitle>
                <AlertDialogDescription>{t('checkout.confirm_body')}</AlertDialogDescription>
                <dl className="space-y-2 rounded-2xl bg-surface-subtle p-4 text-body">
                    <div className="flex justify-between gap-4">
                        <dt className="text-graphite">{t('checkout.orders_count')}</dt>
                        <dd className="font-bold text-ink tabular-nums">{cart.groups.length}</dd>
                    </div>
                    <div className="flex justify-between gap-4">
                        <dt className="text-graphite">{t('cart.total')}</dt>
                        <dd>
                            <Money value={cart.total} className="font-bold text-ink" />
                        </dd>
                    </div>
                </dl>
                <AlertDialogFooter>
                    <Button
                        className="sm:flex-1"
                        disabled={sending}
                        aria-busy={sending}
                        onClick={async () => {
                            await onConfirm();
                            answered.current = true;
                            setOpen(false);
                        }}
                    >
                        {sending ? t('status.sending') : t('checkout.confirm')}
                    </Button>
                    <AlertDialogCancel asChild>
                        <Button variant="outline" className="sm:flex-1" disabled={sending}>
                            {t('checkout.back')}
                        </Button>
                    </AlertDialogCancel>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}

/**
 * Story 6: the order's summary beside the cart (owner's choice, 2026-12-27): each supplier's subtotal, the note they
 * all see, the grand total and the send button. It stays in view on wide screens and follows the cart on narrow ones.
 */
export function CheckoutPanel({ cart, checkout }) {
    const { t } = useLanguage();
    const heading = useId();
    const { note, setNote, sending, send, failure } = checkout;

    return (
        <section
            aria-labelledby={heading}
            className="space-y-5 rounded-2xl border border-border shadow-box bg-surface p-5 lg:sticky lg:top-4"
        >
            <h2 id={heading} className="text-lead font-bold text-ink">
                {t('checkout.summary')}
            </h2>
            <ul className="max-h-40 space-y-2 overflow-y-auto text-label">
                {cart.groups.map((group) => (
                    <li key={group.supplier.id} className="flex items-baseline justify-between gap-4">
                        <bdi className="min-w-0 break-words text-graphite">{group.supplier.business_name}</bdi>
                        <Money value={group.subtotal} className="font-medium text-ink" />
                    </li>
                ))}
            </ul>
            <FormField
                id="order-note"
                label={t('checkout.note')}
                optional={t('checkout.optional')}
                error={failure?.errors.note}
                hint={
                    <span className="flex justify-between gap-3">
                        {t('checkout.note_hint')}
                        <span dir="ltr" className="shrink-0 tabular-nums">
                            {note.length} / {NOTE_MAX}
                        </span>
                    </span>
                }
            >
                {(field) => (
                    <Textarea
                        {...field}
                        rows={3}
                        maxLength={NOTE_MAX}
                        value={note}
                        disabled={sending}
                        placeholder={t('checkout.note_example')}
                        onChange={(event) => setNote(event.target.value)}
                        className="max-h-48 min-h-20 rounded-xl bg-surface text-body md:text-body"
                    />
                )}
            </FormField>
            <CartTotal total={cart.total} className="flex-wrap gap-x-4 gap-y-0 px-4" />
            {failure && <FailureNotice outcome={failure} />}
            <ConfirmDialog cart={cart} sending={sending} onConfirm={send} />
            <p className="text-caption text-graphite">{t('checkout.split_hint')}</p>
        </section>
    );
}
