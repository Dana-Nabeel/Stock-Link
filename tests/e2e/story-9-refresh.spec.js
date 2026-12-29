import { expect, test } from '@playwright/test';
import { seedCategory, seedProduct } from './support/catalog-seed.js';
import { seedAccount } from './support/login-seed.js';
import { logIn, seedOrder, supplierAtWork } from './support/notification-seed.js';

/*
 * Story 9, found by the owner while trying it (2026-12-29): a notification says that an order changed, so the order
 * screens behind it say the same without a reload, and the alert stands clear of the header.
 */
test.describe.configure({ timeout: 180_000 });

const main = (page) => page.getByRole('main');
const details = (page) => main(page).getByRole('region', { name: 'تفاصيل الطلب' });
const alert = (page) => page.getByRole('alert');

/** Opens a page and waits until its live channel is open: it then checks the unread count once. */
async function openLive(page, path) {
    const checked = page.waitForResponse('**/api/notifications/unread-count', { timeout: 60_000 });
    await page.goto(path);
    await checked;
    await expect(page.locator('[data-skeleton]')).toHaveCount(0);
}

/** Counts the times a skeleton takes the place of something from now on. */
async function watchSkeletons(page) {
    await page.evaluate(() => {
        globalThis.skeletons = 0;
        new globalThis.MutationObserver(() => {
            globalThis.skeletons += globalThis.document.querySelectorAll('[data-skeleton]').length;
        }).observe(globalThis.document.body, { childList: true, subtree: true });
    });

    return () => page.evaluate(() => globalThis.skeletons);
}

test('e2e_9_the_open_order_follows_its_notification', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logIn(page, store);
    await openLive(page, `/store/orders/${order.id}`);
    await expect(details(page)).toContainText('بانتظار المورّد');
    const skeletons = await watchSkeletons(page);

    await act(order, 'confirmation');
    await expect(alert(page)).toContainText('أكّد المورّد طلبك');
    await expect(details(page)).toContainText('مؤكَّد');

    await act(order, 'readiness');
    await expect(alert(page)).toContainText('جاهز للاستلام');
    await alert(page).getByRole('button', { name: 'عرض الطلب' }).click();

    await expect(page).toHaveURL(new RegExp(`/store/orders/${order.id}$`));
    await expect(details(page)).toContainText('جاهز للاستلام');
    await expect(details(page)).not.toContainText('بانتظار المورّد');
    expect(await skeletons()).toBe(0);
});

test('e2e_9_the_order_lists_follow_their_notifications', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logIn(page, store);
    await openLive(page, '/store/orders');
    const row = main(page).getByRole('link').filter({ hasText: order.reference });
    await expect(row).toContainText('بانتظار المورّد');
    const skeletons = await watchSkeletons(page);

    await act(order, 'rejection', { reason: 'نفدت الكمية' });

    await expect(row).toContainText('مرفوض');
    expect(await skeletons()).toBe(0);
});

test('e2e_9_a_new_order_appears_on_the_supplier_screen', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const mark = `${test.info().project.name}-${Date.now()}`;
    const product = seedProduct(supplier.email, seedCategory(`فئة ${mark}`, `Category ${mark}`), 'صابون', '10.00');
    const context = await browser.newContext({ baseURL });
    const shop = await context.newPage();
    await logIn(shop, store);
    await logIn(page, supplier);
    await openLive(page, '/supplier/orders');
    await expect(main(page)).toContainText('لا توجد طلبات بعد');
    const skeletons = await watchSkeletons(page);

    const send = (path, body, headers = {}) =>
        shop.evaluate(
            async ([url, json, extra]) => {
                const token = /XSRF-TOKEN=([^;]*)/.exec(globalThis.document.cookie)[1];
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': decodeURIComponent(token),
                        ...extra,
                    },
                    body: json,
                });

                return response.status;
            },
            [path, JSON.stringify(body), headers],
        );
    expect([200, 201]).toContain(await send('/api/cart/lines', { product_id: product, quantity: 2 }));
    expect(await send('/api/orders', {}, { 'Idempotency-Key': `refresh-${mark}` })).toBe(201);

    await expect(alert(page)).toBeVisible();
    await expect(main(page).getByRole('list', { name: 'الطلبات الواردة' }).getByRole('listitem')).toHaveCount(1);
    expect(await skeletons()).toBe(0);
});

test('e2e_9_the_alert_stands_clear_of_the_header', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await logIn(page, store);
    await openLive(page, '/store/orders');

    await act(order, 'confirmation');
    await expect(alert(page)).toBeVisible();

    const header = await page.getByRole('banner').boundingBox();
    const box = await alert(page).boundingBox();
    const gap = box.y - (header.y + header.height);
    expect(gap).toBeGreaterThanOrEqual(8);
    expect(gap).toBeLessThanOrEqual(24);
    // The order reference stays on one line.
    const lines = await alert(page)
        .getByText(order.reference, { exact: true })
        .evaluate((element) => element.getClientRects().length);
    expect(lines).toBe(1);
});
