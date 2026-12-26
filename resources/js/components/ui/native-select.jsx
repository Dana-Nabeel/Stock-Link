import { ChevronDownIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

/* shadcn/ui native select (CLI 4.24.1) styled like our Input, with the chevron on the end side. */
function NativeSelect({ className, ...props }) {
    return (
        <div className="relative w-full" data-slot="native-select-wrapper">
            <select
                data-slot="native-select"
                className={cn(
                    'h-11 w-full min-w-0 cursor-pointer appearance-none rounded-xl border border-input bg-surface py-2 ps-3.5 pe-10 text-body text-ink transition-[color,box-shadow] outline-none disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50',
                    'focus-visible:border-ring',
                    'aria-invalid:border-destructive aria-invalid:bg-danger-subtle/40',
                    className,
                )}
                {...props}
            />
            <ChevronDownIcon
                className="pointer-events-none absolute end-3.5 top-1/2 size-4 -translate-y-1/2 text-graphite"
                aria-hidden="true"
            />
        </div>
    );
}

function NativeSelectOption(props) {
    return <option data-slot="native-select-option" {...props} />;
}

export { NativeSelect, NativeSelectOption };
