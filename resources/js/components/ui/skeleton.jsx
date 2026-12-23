import { cn } from '@/lib/utils';

/**
 * shadcn/ui skeleton on our tokens: a neutral track block that pulses while content loads (the one looping motion
 * design-system.md allows) and stays still when the user prefers reduced motion.
 */
function Skeleton({ className, ...props }) {
    return (
        <div
            data-slot="skeleton"
            aria-hidden="true"
            className={cn('animate-pulse rounded-md bg-track motion-reduce:animate-none', className)}
            {...props}
        />
    );
}

export { Skeleton };
