import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** A labelled input whose hint and server error are announced with it (aria-describedby, aria-invalid). */
export function FormField({ id, label, optional, hint, error, children, ...inputProps }) {
    const hintId = hint ? `${id}-hint` : null;
    const errorId = error ? `${id}-error` : null;
    const describedBy = [errorId, hintId].filter(Boolean).join(' ') || undefined;

    return (
        <div className="space-y-1.5">
            <Label htmlFor={id}>
                {label}
                {optional && <span className="font-normal text-graphite">{optional}</span>}
            </Label>
            {children ? (
                children({ id, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy })
            ) : (
                <Input id={id} aria-invalid={error ? true : undefined} aria-describedby={describedBy} {...inputProps} />
            )}
            {error && (
                <p id={errorId} className="text-sm leading-normal text-danger">
                    {error}
                </p>
            )}
            {hint && !error && (
                <p id={hintId} className="text-[0.8125rem] leading-normal text-graphite">
                    {hint}
                </p>
            )}
        </div>
    );
}
