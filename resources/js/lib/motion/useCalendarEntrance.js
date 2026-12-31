import { useGSAP } from '@gsap/react';
import gsap from 'gsap';

gsap.registerPlugin(useGSAP);

let entered = false;

/**
 * The sidebar calendar's entrance (Story 17): the large number rises behind the days while the weeks fade in. It runs
 * once after a full page load; with reduced motion nothing moves.
 */
export function useCalendarEntrance(scope) {
    useGSAP(
        () => {
            if (entered) {
                return undefined;
            }
            const media = gsap.matchMedia();
            media.add('(prefers-reduced-motion: no-preference)', () => {
                gsap.timeline({ onComplete: () => (entered = true) })
                    .from('[data-large-number]', { y: 32, opacity: 0, duration: 0.4, ease: 'power2.out' })
                    .from(
                        '[data-enter]',
                        { opacity: 0, duration: 0.25, ease: 'power2.out', stagger: 0.005, clearProps: 'opacity' },
                        0,
                    )
                    .set('[data-large-number]', { clearProps: 'all' });
            });

            return () => media.revert();
        },
        { scope },
    );
}
