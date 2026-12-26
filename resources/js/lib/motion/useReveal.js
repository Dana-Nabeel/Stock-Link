import { useGSAP } from '@gsap/react';
import gsap from 'gsap';

gsap.registerPlugin(useGSAP);

/**
 * The list reveal (design-system.md, "Motion", owner's request 2026-12-26): whenever a list or grid shows new content
 * (it loads, the page changes, or the owner switches between cards and a list), its `[data-reveal]` items fade in and
 * rise 10px in turn. The whole wave stays under 0.5 s however long the list is. With reduced motion nothing moves.
 */
export function useReveal(scope, dependencies) {
    useGSAP(
        () => {
            const media = gsap.matchMedia();
            media.add('(prefers-reduced-motion: no-preference)', () => {
                const items = gsap.utils.toArray('[data-reveal]', scope.current);
                if (items.length > 0) {
                    gsap.from(items, {
                        y: 10,
                        opacity: 0,
                        duration: 0.25,
                        ease: 'power2.out',
                        stagger: { each: 0.04, amount: Math.min(0.2, items.length * 0.04) },
                        clearProps: 'transform,opacity',
                    });
                }
            });

            return () => media.revert();
        },
        { scope, dependencies, revertOnUpdate: true },
    );
}
