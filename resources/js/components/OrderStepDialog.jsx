import { useState } from 'react';
import { FailureNotice } from '@/components/FailureNotice';
import { FormField } from '@/components/FormField';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { post } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';

const REASON_MAX = 500;

/** Answers that decide the order's fate; after any other one the dialog stays, with the typed reason. */
const FINAL = [200, 404, 409];

function StepQuestion({ orderId, step, onAnswer }) {
    const { language, t } = useLanguage();
    const [reason, setReason] = useState('');
    const [sending, setSending] = useState(false);
    const [failure, setFailure] = useState(null);
    const rejecting = step === 'rejection';

    const send = async () => {
        setSending(true);
        setFailure(null);
        const result = await post(`/supplier/orders/${orderId}/${step}`, rejecting ? { reason } : {}, language);
        setSending(false);
        if (FINAL.includes(result.status)) {
            onAnswer(result);

            return;
        }
        setFailure(result);
    };

    return (
        <>
            <AlertDialogTitle>{t(`orders.${step}_title`)}</AlertDialogTitle>
            <AlertDialogDescription>{t(`orders.${step}_body`)}</AlertDialogDescription>
            {rejecting && (
                <FormField
                    id="rejection-reason"
                    label={t('orders.reason')}
                    error={failure?.errors.reason}
                    hint={
                        <span className="flex justify-between gap-3">
                            {t('orders.reason_hint')}
                            <span dir="ltr" className="shrink-0 tabular-nums">
                                {reason.length} / {REASON_MAX}
                            </span>
                        </span>
                    }
                >
                    {(field) => (
                        <Textarea
                            {...field}
                            rows={4}
                            maxLength={REASON_MAX}
                            value={reason}
                            disabled={sending}
                            placeholder={t('orders.reason_example')}
                            onChange={(event) => setReason(event.target.value)}
                            className="max-h-48 min-h-24 rounded-xl bg-surface text-body md:text-body"
                        />
                    )}
                </FormField>
            )}
            {failure && !failure.errors.reason && <FailureNotice outcome={failure} />}
            <AlertDialogFooter>
                <Button
                    variant={rejecting ? 'destructive' : 'default'}
                    className="sm:flex-1"
                    disabled={sending}
                    aria-busy={sending}
                    onClick={send}
                >
                    {sending ? t('status.sending') : t(`orders.${step}_send`)}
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
 * Story 7: the question before each step, over the screen (owner's choice, 2026-12-27), because no step can be undone
 * and the store is told at once. A rejection also asks for its reason.
 */
export function OrderStepDialog({ orderId, step, open, onOpenChange, onAnswer, onCloseAutoFocus }) {
    return (
        <AlertDialog open={open} onOpenChange={onOpenChange}>
            <AlertDialogContent onCloseAutoFocus={onCloseAutoFocus}>
                {step && <StepQuestion orderId={orderId} step={step} onAnswer={onAnswer} />}
            </AlertDialogContent>
        </AlertDialog>
    );
}
