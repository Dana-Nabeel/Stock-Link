import { useCallback, useState } from 'react';
import { post } from '@/lib/api';
import { useLanguage } from '@/lib/i18n';

/**
 * Form state for the API forms: field values, the server's per-field errors (details.errors) and the outcome.
 * After a ValidationFailed answer the first invalid field gets the focus.
 */
export function useSubmit(path, initialValues, fieldOrder) {
    const { language } = useLanguage();
    const [values, setValues] = useState(initialValues);
    const [errors, setErrors] = useState({});
    const [outcome, setOutcome] = useState(null);
    const [sending, setSending] = useState(false);

    const onChange = useCallback((event) => {
        const { name, value } = event.target;
        setValues((current) => ({ ...current, [name]: value }));
    }, []);

    const submit = useCallback(
        async (event, extra = {}) => {
            event.preventDefault();
            setSending(true);
            const result = await post(path, { ...values, ...extra }, language);
            setSending(false);
            setErrors(result.code === 'ValidationFailed' ? result.errors : {});
            setOutcome(result);

            if (result.code === 'ValidationFailed') {
                const first = fieldOrder.find((field) => result.errors[field]);
                const element =
                    first === 'role' ? document.querySelector('input[name="role"]') : document.getElementById(first);
                element?.focus();
            }

            return result;
        },
        [path, values, language, fieldOrder],
    );

    return { values, onChange, errors, outcome, sending, submit, reset: () => setOutcome(null) };
}
