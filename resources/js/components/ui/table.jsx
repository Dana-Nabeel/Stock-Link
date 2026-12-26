import { cn } from '@/lib/utils';

/* shadcn/ui table (CLI 4.24.1) on our tokens: logical alignment (text-start), borders in `border`, numbers tabular. */
function Table({ className, ...props }) {
    return (
        <div data-slot="table-container" className="relative w-full overflow-x-auto">
            <table data-slot="table" className={cn('w-full caption-bottom text-body', className)} {...props} />
        </div>
    );
}

function TableHeader({ className, ...props }) {
    return (
        <thead data-slot="table-header" className={cn('[&_tr]:border-b [&_tr]:border-border', className)} {...props} />
    );
}

function TableBody({ className, ...props }) {
    return <tbody data-slot="table-body" className={cn('[&_tr:last-child]:border-0', className)} {...props} />;
}

function TableRow({ className, ...props }) {
    return (
        <tr
            data-slot="table-row"
            className={cn('border-b border-border transition-colors hover:bg-surface-subtle', className)}
            {...props}
        />
    );
}

function TableHead({ className, ...props }) {
    return (
        <th
            data-slot="table-head"
            className={cn(
                'h-11 px-3 text-start align-middle text-label font-medium whitespace-nowrap text-graphite',
                className,
            )}
            {...props}
        />
    );
}

function TableCell({ className, ...props }) {
    return <td data-slot="table-cell" className={cn('px-3 py-3 align-middle', className)} {...props} />;
}

function TableCaption({ className, ...props }) {
    return <caption data-slot="table-caption" className={cn('mt-4 text-label text-graphite', className)} {...props} />;
}

export { Table, TableHeader, TableBody, TableRow, TableHead, TableCell, TableCaption };
