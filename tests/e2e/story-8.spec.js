import { expect, test } from '@playwright/test';
import { openMyOrders, seedHistoryOrder } from './support/history-seed.js';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 8 in the browser: the store's orders with the chosen one beside them (above them below 1024px), its timeline
 * and its lines. Who may read what, the page size and the fields are in tests/Feature/Ordering.
 */
test.describe.configure({ timeout: 90_000 });

const orders = (page) => page.getByRole('list', { name: 'طلباتي' }).getByRole('listitem');
const details = (page) => page.getByRole('region', { name: 'تفاصيل الطلب' });
const steps = (page) => details(page).getByRole('list', { name: 'مسار الطلب' }).getByRole('listitem');
const isWide = (page) => page.viewportSize().width >= 1024;
const overflow = (page) => page.evaluate(() => globalThis.document.documentElement.scrollWidth - globalThis.innerWidth);

test('e2e_8_history_newest_first_with_statuses', async ({ page }) => {
    const store = seedAccount('store');
    const old = seedHistoryOrder(store.email, 'completed', { age: 90 });
    const recent = seedHistoryOrder(store.email, 'pending');
    seedHistoryOrder(seedAccount('store').email, 'ready');
    await openMyOrders(page, store);

    await expect(orders(page)).toHaveCount(2);
    await expect(orders(page).nth(0)).toContainText(recent.business_name);
    await expect(orders(page).nth(0)).toContainText(recent.reference);
    await expect(orders(page).nth(0)).toContainText('بانتظار المورّد');
    await expect(orders(page).nth(0)).toContainText('41.00');
    await expect(orders(page).nth(1)).toContainText(old.business_name);
    await expect(orders(page).nth(1)).toContainText('مكتمل');
    expect(await overflow(page)).toBeLessThanOrEqual(0);
});

test('e2e_8_timeline_lines_and_note_of_an_order', async ({ page }) => {
    const store = seedAccount('store');
    const order = seedHistoryOrder(store.email, 'ready', { note: 'بعد العاشرة صباحًا\nمن الباب الخلفي' });
    await openMyOrders(page, store);
    await orders(page).getByRole('link').click();

    await expect(page).toHaveURL(new RegExp(`/store/orders/${order.id}$`));
    await expect(details(page).getByRole('heading', { level: 2 })).toHaveText(order.business_name);
    await expect(steps(page)).toHaveCount(4);
    await expect(steps(page).nth(0)).toContainText('أُرسل الطلب');
    await expect(steps(page).nth(0)).toContainText(`المتجر Business of ${store.email}`);
    await expect(steps(page).nth(1)).toContainText('أكّد المورّد الطلب');
    await expect(steps(page).nth(1)).toContainText(`المورّد ${order.business_name}`);
    await expect(steps(page).nth(2)).toContainText('الطلب جاهز للاستلام');
    await expect(steps(page).nth(2)).toHaveAttribute('aria-current', 'step');
    await expect(steps(page).nth(3)).toContainText('لم يحدث بعد');

    const times = await steps(page)
        .getByRole('time')
        .evaluateAll((elements) => elements.map((element) => element.dateTime));
    expect(times).toHaveLength(3);
    expect(times).toEqual([...times].sort());

    const note = details(page).getByRole('region', { name: 'ملاحظتك للموردين' }).getByRole('paragraph');
    expect(await note.innerText()).toBe('بعد العاشرة صباحًا\nمن الباب الخلفي');
    const lines = details(page).getByRole('list', { name: 'بنود الطلب' }).getByRole('listitem');
    await expect(lines).toHaveCount(2);
    await expect(lines.nth(0)).toContainText('صابون سائل');
    await expect(lines.nth(0)).toContainText('20.00');
    await expect(lines.nth(1)).toContainText('معطر جو');
    await expect(lines.nth(1)).toContainText('21.00');
    await expect(details(page)).toContainText('41.00');
    expect(await overflow(page)).toBeLessThanOrEqual(0);
});

test('e2e_8_rejection_reason_is_shown_as_text', async ({ page }) => {
    const store = seedAccount('store');
    const reason = '<img src=x onerror="document.title=1"><script>document.title=2</script>';
    seedHistoryOrder(store.email, 'rejected', { reason });
    await openMyOrders(page, store);
    await orders(page).getByRole('link').click();

    await expect(steps(page)).toHaveCount(2);
    await expect(steps(page).nth(1)).toContainText('رفض المورّد الطلب');
    await expect(steps(page).nth(1)).toContainText(reason);
    await expect(page.locator('img[src="x"], main script')).toHaveCount(0);
    await expect(page).toHaveTitle('طلباتي | ستوك لينك');
});

test('e2e_8_expired_order_says_why', async ({ page }) => {
    const store = seedAccount('store');
    seedHistoryOrder(store.email, 'cancelled', { age: 100 });
    await openMyOrders(page, store);
    await orders(page).getByRole('link').click();

    await expect(steps(page)).toHaveCount(2);
    await expect(steps(page).nth(1)).toContainText('أُلغي الطلب');
    await expect(steps(page).nth(1)).toContainText('تلقائيًا');
    await expect(steps(page).nth(1)).toContainText('لم يردّ المورّد خلال 72 ساعة.');
});

test('e2e_8_the_list_stays_beside_the_order_or_is_one_step_back', async ({ page }) => {
    const store = seedAccount('store');
    const order = seedHistoryOrder(store.email, 'confirmed');
    await openMyOrders(page, store);
    await orders(page).getByRole('link').click();
    await page.reload();
    await expect(details(page).getByRole('heading', { level: 2 })).toHaveText(order.business_name);

    const back = details(page).getByRole('link', { name: 'العودة إلى طلباتي' });
    if (isWide(page)) {
        await expect(back).toBeHidden();
        await expect(orders(page).getByRole('link')).toHaveAttribute('aria-current', 'true');
    } else {
        await expect(orders(page)).toHaveCount(0);
        await back.click();
        await expect(page).toHaveURL(/\/store\/orders$/);
        await expect(orders(page)).toHaveCount(1);
    }
});

test('e2e_8_another_stores_order_is_not_found', async ({ page }) => {
    const store = seedAccount('store');
    const foreign = seedHistoryOrder(seedAccount('store').email, 'pending');
    await openMyOrders(page, store);
    await page.goto(`/store/orders/${foreign.id}`);

    await expect(details(page).getByRole('alert')).toBeVisible();
    await expect(page.getByRole('main')).not.toContainText(foreign.business_name);
    await expect(details(page).getByRole('button', { name: 'إعادة المحاولة' })).toHaveCount(0);
});

test('e2e_8_skeletons_while_the_orders_and_one_order_load', async ({ page }) => {
    const store = seedAccount('store');
    const order = seedHistoryOrder(store.email, 'pending');
    const gate = () => {
        let open;
        const opened = new Promise((resolve) => (open = resolve));

        return { open, opened };
    };
    const list = gate();
    const one = gate();
    await page.route('**/api/orders?*', async (route) => {
        await list.opened;
        await route.continue();
    });
    await page.route('**/api/orders/*', async (route) => {
        await one.opened;
        await route.continue();
    });
    await openMyOrders(page, store);

    await expect(page.locator('[data-skeleton="history"]')).toBeVisible();
    list.open();
    await expect(orders(page)).toHaveCount(1);
    await expect(page.locator('[data-skeleton="history"]')).toHaveCount(0);

    await orders(page).getByRole('link').click();
    await expect(page.locator('[data-skeleton="history-order"]')).toBeVisible();
    one.open();
    await expect(details(page).getByRole('heading', { level: 2 })).toHaveText(order.business_name);
    await expect(page.locator('[data-skeleton="history-order"]')).toHaveCount(0);
});

test('e2e_8_no_orders_yet', async ({ page }) => {
    await openMyOrders(page, seedAccount('store'));

    await expect(page.getByText('لم ترسل أي طلب بعد')).toBeVisible();
    await page.getByRole('main').getByRole('link', { name: 'تصفّح الموردين' }).click();
    await expect(page).toHaveURL(/\/store\/suppliers$/);
});
