import { useGSAP } from '@gsap/react';
import gsap from 'gsap';
import { useRef } from 'react';

gsap.registerPlugin(useGSAP);

/** Where the opening is cut in the plate, in pixels from its top. The plate reaches past the sidebar both ways. */
export const OPENING_AT = 2000;
const CORNER = 24;
const CURVE = 0.5523; // a quarter circle as a Bézier curve

/**
 * The plate's outline with the active item cut out of it: the opening is round at its start, and where it meets the
 * page the plate's own corners are round. `x` counts from the page side, so it is mirrored for each direction.
 */
function outline(width, start, height, rtl) {
    const point = (x, y) => `${rtl ? x : width - x} ${OPENING_AT + y}`;
    const round = height / 2;
    const deep = width - start;
    const near = CORNER * (1 - CURVE);
    const far = round * (1 - CURVE);

    return `path(evenodd, "M0 0H${width}V${2 * OPENING_AT}H0Z ${[
        `M${point(-1, -CORNER)}`,
        `L${point(0, -CORNER)}`,
        `C${point(0, -near)} ${point(near, 0)} ${point(CORNER, 0)}`,
        `L${point(deep - round, 0)}`,
        `C${point(deep - far, 0)} ${point(deep, far)} ${point(deep, round)}`,
        `C${point(deep, height - far)} ${point(deep - far, height)} ${point(deep - round, height)}`,
        `L${point(CORNER, height)}`,
        `C${point(near, height)} ${point(0, height + near)} ${point(0, height + CORNER)}`,
        `L${point(-1, height + CORNER)}Z`,
    ].join('')}")`;
}

/**
 * The sidebar's active item (design-system.md, "Sidebar", owner's request 2026-12-30): an opening in the navy plate
 * that slides to the item that is chosen. Only `transform` moves. The first item, and every item with reduced motion,
 * has its opening at once. On a page outside the menu `cover` closes the opening.
 */
export function useSlidingOpening({ sidebar, plate, cover, rtl, dependencies }) {
    const placed = useRef(false);
    const media = useRef(null);

    useGSAP(
        () => {
            const active = sidebar.current.querySelector('[aria-current="page"]');
            gsap.set(cover.current, { opacity: active ? 0 : 1 });
            if (active) {
                const frame = sidebar.current.getBoundingClientRect();
                const item = active.getBoundingClientRect();
                // After a change of language the page may still have the old direction here; both sides give the start.
                const start = Math.max(frame.right - item.right, item.left - frame.left);
                gsap.set(plate.current, { clipPath: outline(frame.width, start, item.height, rtl) });

                const y = item.top - frame.top;
                const slides = placed.current;
                media.current?.kill();
                media.current = gsap.matchMedia();
                media.current.add(
                    { moving: '(prefers-reduced-motion: no-preference)', still: '(prefers-reduced-motion: reduce)' },
                    ({ conditions }) => {
                        gsap.to(plate.current, {
                            y,
                            duration: slides && conditions.moving ? 0.4 : 0,
                            ease: 'power2.inOut',
                        });
                    },
                );
            }
            placed.current = active !== null;

            return () => {
                placed.current = false;
            };
        },
        { scope: sidebar, dependencies },
    );
}
