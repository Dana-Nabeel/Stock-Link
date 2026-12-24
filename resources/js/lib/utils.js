import { clsx } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/*
 * tailwind-merge must know our type scale (resources/css/app.css, --text-*): otherwise it reads `text-label` as a
 * color and drops it when it meets `text-ink`.
 */
const twMerge = extendTailwindMerge({
    extend: { theme: { text: ['title', 'lead', 'body', 'label', 'caption'] } },
});

/** shadcn/ui's class helper: joins conditional classes and lets later Tailwind classes win. */
export function cn(...inputs) {
    return twMerge(clsx(inputs));
}
