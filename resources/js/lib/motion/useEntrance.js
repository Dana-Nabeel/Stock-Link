import { useGSAP } from '@gsap/react';
import gsap from 'gsap';

gsap.registerPlugin(useGSAP);

/**
 * The one entrance moment of the auth pages: the panel's lines rise into place in sequence (design-system.md,
 * "Motion"). With reduced motion nothing moves; the content is already in place.
 */
export function useEntrance(scope, selector = '[data-enter]') {
    useGSAP(
        () => {
            const media = gsap.matchMedia();
            media.add('(prefers-reduced-motion: no-preference)', () => {
                gsap.from(selector, { y: 14, opacity: 0, duration: 0.4, ease: 'power2.out', stagger: 0.08 });
            });

            return () => media.revert();
        },
        { scope },
    );
}
