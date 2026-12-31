import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { logIn, seedOrder } from './support/notification-seed.js';

/*
 * Boxes (design-system.md, "Boxes", owner's request 2026-12-30): every card, list and table with an outline, and the
 * white frames of the page, are raised by the same soft shadow. Dashed boxes, which are empty places, stay flat, and so
 * do the log in and registration pages.
 */
test.describe.configure({ timeout: 120_000 });

/** The boxes on the page once it has loaded: how many there are, and the classes of those without a shadow. */
async function boxes(page) {
    await expect(page.locator('[data-skeleton]')).toHaveCount(0);

    return page.getByRole('main').evaluate((main) => {
        const style = (element) => globalThis.getComputedStyle(element);
        const outlined = [...main.querySelectorAll('*')].filter(
            (element) =>
                style(element).borderTopStyle === 'solid' &&
                style(element).borderTopWidth !== '0px' &&
                style(element).borderTopLeftRadius === '16px',
        );
        const all = [main, globalThis.document.querySelector('header:not(main header)'), ...outlined].filter(Boolean);

        return {
            count: outlined.length,
            flat: all.filter((element) => style(element).boxShadow === 'none').map((element) => element.className),
        };
    });
}

async function expectRaised(page, paths) {
    for (const path of paths) {
        await page.goto(path);
        // Below 1024px an open order hides the list with the page's title, so any heading will do.
        await expect(page.getByRole('main').getByRole('heading').first()).toBeVisible();
        const { count, flat } = await boxes(page);
        expect(count, path).toBeGreaterThan(0);
        expect(flat, path).toEqual([]);
    }
}

/** Shows every list as rows instead of cards from the next page on. */
async function preferRows(page) {
    await page.getByRole('button', { name: 'قائمة', exact: true }).click();
}

test('e2e_4_boxes_of_a_store_are_raised', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    await logIn(page, store);

    await expectRaised(page, ['/store/suppliers', `/store/orders/${order.id}`]);
    await page.goto('/store/suppliers');
    await preferRows(page);
    await expectRaised(page, ['/store/suppliers']);
});

test('e2e_7_boxes_of_a_supplier_are_raised', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    seedOrder(store, supplier);
    await logIn(page, supplier);

    await expectRaised(page, ['/supplier/orders', '/supplier/products']);
    await page.goto('/supplier/orders');
    await preferRows(page);
    await expectRaised(page, ['/supplier/orders']);
});

test('e2e_11_boxes_of_an_administrator_are_raised', async ({ page }) => {
    seedOrder(seedAccount('store'), seedAccount('supplier'));
    await logIn(page, seedAccount('admin'));

    await expectRaised(page, ['/admin/accounts', '/admin/categories']);
    await page.goto('/admin/accounts');
    await preferRows(page);
    await expectRaised(page, ['/admin/accounts']);
});

test('e2e_1_pages_before_login_stay_flat', async ({ page }) => {
    for (const path of ['/login', '/register']) {
        await page.goto(path);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();

        const shadows = await page
            .locator('body *')
            .evaluateAll(
                (all) => all.filter((element) => globalThis.getComputedStyle(element).boxShadow !== 'none').length,
            );
        expect(shadows, path).toBe(0);
    }
});
