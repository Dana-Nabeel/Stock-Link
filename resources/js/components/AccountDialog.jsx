import { TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { FailureNotice } from '@/components/FailureNotice';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { post } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';

/** Answers that say where the account stands now; after any other one the dialog stays, so it can be sent again. */
const FINAL = [200, 403, 404, 409];

function Question({ account, openOrders, onAnswer }) {
    const { language, t } = useLanguage();
    const [sending, setSending] = useState(false);
    const [failure, setFailure] = useState(null);
    // The account behind the dialog loads again after the answer; the question stays as it was asked.
    const [step] = useState(account.status === 'active' ? 'deactivation' : 'reactivation');
    const deactivating = step === 'deactivation';

    const send = async () => {
        setSending(true);
        setFailure(null);
        const result = await post(`/admin/accounts/${account.id}/${step}`, {}, language);
        setSending(false);
        if (FINAL.includes(result.status)) {
            onAnswer(result);

            return;
        }
        setFailure(result);
    };

    return (
        <>
            <AlertDialogTitle className="break-words">
                {t(`accounts.${step}_title`, { name: account.business_name })}
            </AlertDialogTitle>
            <AlertDialogDescription>
                {t(deactivating ? `accounts.deactivation_body_${account.role}` : 'accounts.reactivation_body')}
            </AlertDialogDescription>
            {deactivating && openOrders > 0 && (
                <p className="flex gap-3 rounded-2xl bg-warning-subtle p-4 text-label text-warning">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <span>{t('accounts.deactivation_orders', { count: openOrders })}</span>
                </p>
            )}
            {failure && <FailureNotice outcome={failure} />}
            <AlertDialogFooter>
                <Button
                    variant={deactivating ? 'destructive' : 'default'}
                    className="sm:flex-1"
                    disabled={sending}
                    aria-busy={sending}
                    onClick={send}
                >
                    {sending ? t('status.sending') : t(`accounts.${step}_send`)}
                </Button>
                <AlertDialogCancel asChild>
                    <Button variant="outline" className="sm:flex-1" disabled={sending}>
                        {t('orders.back')}
                    </Button>
                </AlertDialogCancel>
            </AlertDialogFooter>
        </>
    );
}

/**
 * Story 11: the question before an account is deactivated or reactivated. It says how many open orders a deactivation
 * cancels, because they stay cancelled when the account comes back (AC 11.4).
 */
export function AccountDialog({ account, openOrders, open, onOpenChange, onAnswer, onCloseAutoFocus }) {
    return (
        <AlertDialog open={open} onOpenChange={onOpenChange}>
            <AlertDialogContent onCloseAutoFocus={onCloseAutoFocus}>
                <Question account={account} openOrders={openOrders} onAnswer={onAnswer} />
            </AlertDialogContent>
        </AlertDialog>
    );
}
