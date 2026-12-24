import { useGSAP } from '@gsap/react';
import gsap from 'gsap';

gsap.registerPlugin(useGSAP);

/**
 * The one entrance moment of the auth pages (design-system.md, "Motion"): the panel's text settles in, then each
 * step card rises from below in turn. With reduced motion nothing moves; the content is already in place.
 */
export function useEntrance(scope) {
    useGSAP(
        () => {
            const media = gsap.matchMedia();
            media.add('(prefers-reduced-motion: no-preference)', () => {
                gsap.timeline({ defaults: { ease: 'power3.out' } })
                    .from('[data-enter]', { y: 14, opacity: 0, duration: 0.4, stagger: 0.08 })
                    .from('[data-enter-step]', { y: 48, opacity: 0, duration: 0.4, stagger: 0.16 }, '-=0.15');
            });

            return () => media.revert();
        },
        { scope },
    );
}
