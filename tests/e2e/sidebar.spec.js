import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { logIn } from './support/notification-seed.js';

/*
 * The sidebar (design-system.md, "Sidebar", owner's request 2026-12-30): the active item is an opening cut out of the
 * raised navy plate, and the opening slides to the item that is chosen.
 */
test.use({ viewport: { width: 1366, height: 768 } });

const menu = (page) => page.getByRole('navigation', { name: /القائمة الرئيسية|Main menu/ }).first();
const plate = (page) => page.locator('[data-sidebar-plate]');

/** How far the middle of the opening is from the middle of the active item, in pixels; null without an opening. */
const distance = (page) =>
    plate(page).evaluate((element) => {
        const active = globalThis.document.querySelector('aside [aria-current="page"]')?.getBoundingClientRect();
        const { top } = element.closest('aside').getBoundingClientRect();
        const { m42 } = new globalThis.DOMMatrix(globalThis.getComputedStyle(element).transform);

        return active ? Math.abs(top + m42 - active.top) : null;
    });

/** Records where the opening is on every frame from now on. */
const watch = (page) =>
    plate(page).evaluate((element) => {
        globalThis.places = [];
        const record = () => {
            globalThis.places.push(
                Math.round(new globalThis.DOMMatrix(globalThis.getComputedStyle(element).transform).m42),
            );
            globalThis.requestAnimationFrame(record);
        };
        record();
    });
const places = (page) => page.evaluate(() => [...new Set(globalThis.places)]);

test('e2e_1_sidebar_opening_slides_to_the_chosen_item', async ({ page }) => {
    await logIn(page, seedAccount('store'));
    await expect.poll(() => distance(page)).toBeLessThan(1);
    await watch(page);

    await menu(page).getByRole('link', { name: 'السلة' }).click();
    await expect(menu(page).getByRole('link', { name: 'السلة' })).toHaveAttribute('aria-current', 'page');

    await expect.poll(() => distance(page)).toBeLessThan(1);
    const seen = await places(page);
    // The two ends and at least one place between them: a busy computer may draw few frames.
    expect(seen.length).toBeGreaterThan(2);
    expect(seen).toEqual([...seen].sort((a, b) => a - b));
});

test('e2e_1_sidebar_opening_does_not_slide_with_reduced_motion', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await logIn(page, seedAccount('store'));
    await expect.poll(() => distance(page)).toBeLessThan(1);
    await watch(page);

    await menu(page).getByRole('link', { name: 'السلة' }).click();
    await expect(menu(page).getByRole('link', { name: 'السلة' })).toHaveAttribute('aria-current', 'page');

    await expect.poll(() => distance(page)).toBeLessThan(1);
    expect(await places(page)).toHaveLength(2);
});

test('e2e_1_sidebar_is_raised_and_open_on_the_page_side', async ({ page }) => {
    await logIn(page, seedAccount('store'));
    await expect.poll(() => distance(page)).toBeLessThan(1);
    // A point beside the page, at the height of the active item: inside the opening the plate is not there.
    const open = () =>
        plate(page).evaluate((element) => {
            const aside = element.closest('aside').getBoundingClientRect();
            const active = globalThis.document.querySelector('aside [aria-current="page"]').getBoundingClientRect();
            const rtl = globalThis.document.documentElement.dir === 'rtl';
            const at = (x) => {
                element.style.pointerEvents = 'auto';
                const hit = globalThis.document.elementsFromPoint(x, active.top + active.height / 2).includes(element);
                element.style.pointerEvents = '';

                return hit;
            };

            return {
                page: at(rtl ? aside.left + 3 : aside.right - 3),
                edge: at(rtl ? aside.right - 3 : aside.left + 3),
            };
        });

    expect(await open()).toEqual({ page: false, edge: true });
    await expect(plate(page).locator('xpath=../..')).toHaveCSS('filter', /drop-shadow/);

    await page.getByRole('button', { name: 'English' }).click();
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    expect(await open()).toEqual({ page: false, edge: true });
});

test('e2e_1_sidebar_is_whole_on_a_page_outside_the_menu', async ({ page }) => {
    await logIn(page, seedAccount('store'));
    const cover = page.locator('[data-sidebar-cover]');
    await expect(cover).toHaveCSS('opacity', '0');

    await page.getByRole('button', { name: /الإشعارات/ }).click();
    await page.getByText('عرض كل الإشعارات').click();

    await expect(page).toHaveURL(/\/notifications$/);
    await expect(cover).toHaveCSS('opacity', '1');
});
