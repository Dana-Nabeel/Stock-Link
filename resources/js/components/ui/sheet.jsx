import { XIcon } from 'lucide-react';
import { Dialog as SheetPrimitive } from 'radix-ui';
import { cn } from '@/lib/utils';

/*
 * shadcn/ui sheet (CLI 4.24.1) on our tokens: logical sides `start` and `end`, so a panel follows the page direction
 * (design-system.md, Motion item 4), and no slide when the user prefers reduced motion.
 */
function Sheet(props) {
    return <SheetPrimitive.Root data-slot="sheet" {...props} />;
}

function SheetTrigger(props) {
    return <SheetPrimitive.Trigger data-slot="sheet-trigger" {...props} />;
}

function SheetClose(props) {
    return <SheetPrimitive.Close data-slot="sheet-close" {...props} />;
}

function SheetPortal(props) {
    return <SheetPrimitive.Portal data-slot="sheet-portal" {...props} />;
}

function SheetOverlay({ className, ...props }) {
    return (
        <SheetPrimitive.Overlay
            data-slot="sheet-overlay"
            className={cn(
                'fixed inset-0 z-50 bg-ink/40 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0 motion-reduce:animate-none',
                className,
            )}
            {...props}
        />
    );
}

function SheetContent({ className, children, side = 'end', showCloseButton = true, closeLabel, ...props }) {
    return (
        <SheetPortal>
            <SheetOverlay />
            <SheetPrimitive.Content
                data-slot="sheet-content"
                className={cn(
                    'fixed inset-y-0 z-50 flex h-full w-full flex-col gap-4 bg-surface shadow-lg transition ease-in-out sm:max-w-md data-[state=closed]:animate-out data-[state=closed]:duration-200 data-[state=open]:animate-in data-[state=open]:duration-300 motion-reduce:animate-none',
                    side === 'end' &&
                        'end-0 border-s border-border data-[state=closed]:slide-out-to-end data-[state=open]:slide-in-from-end',
                    side === 'start' &&
                        'start-0 border-e border-border data-[state=closed]:slide-out-to-start data-[state=open]:slide-in-from-start',
                    className,
                )}
                {...props}
            >
                {children}
                {showCloseButton && (
                    <SheetPrimitive.Close
                        aria-label={closeLabel}
                        className="absolute end-4 top-4 rounded-md p-1.5 text-graphite transition-colors hover:bg-track hover:text-ink focus-visible:outline-2 focus-visible:outline-ring"
                    >
                        <XIcon className="size-5" aria-hidden="true" />
                    </SheetPrimitive.Close>
                )}
            </SheetPrimitive.Content>
        </SheetPortal>
    );
}

function SheetHeader({ className, ...props }) {
    return <div data-slot="sheet-header" className={cn('flex flex-col gap-1.5 p-6 pe-14', className)} {...props} />;
}

function SheetFooter({ className, ...props }) {
    return <div data-slot="sheet-footer" className={cn('mt-auto flex flex-col gap-2 p-6', className)} {...props} />;
}

function SheetTitle({ className, ...props }) {
    return (
        <SheetPrimitive.Title
            data-slot="sheet-title"
            className={cn('text-lead font-bold text-ink', className)}
            {...props}
        />
    );
}

function SheetDescription({ className, ...props }) {
    return (
        <SheetPrimitive.Description
            data-slot="sheet-description"
            className={cn('text-label text-graphite', className)}
            {...props}
        />
    );
}

export { Sheet, SheetTrigger, SheetClose, SheetContent, SheetHeader, SheetFooter, SheetTitle, SheetDescription };
