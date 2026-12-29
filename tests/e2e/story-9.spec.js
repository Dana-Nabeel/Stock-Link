import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import {
    change,
    logIn,
    logInLive,
    reference,
    seedNotifications,
    seedOrder,
    supplierAtWork,
    suspend,
} from './support/notification-seed.js';

/*
 * Story 9 in the browser, with a real Reverb: the bell, its list, the notifications page, live alerts and what happens
 * when the connection is lost. The API, the texts and who may listen to what are in tests/Feature/Notifications.
 */
test.describe.configure({ timeout: 180_000 });

const bell = (page) => page.getByRole('banner').getByRole('button', { name: /^الإشعارات/ });
const unread = (page, count) => page.getByRole('button', { name: `الإشعارات (غير المقروءة: ${count})` });
const panel = (page) => page.getByRole('dialog', { name: 'الإشعارات' });
const rows = (scope) => scope.getByRole('list', { name: 'الإشعارات' }).getByRole('listitem');
const main = (page) => page.getByRole('main');
const overflow = (page) => page.evaluate(() => globalThis.document.documentElement.scrollWidth - globalThis.innerWidth);
const isList = (request) => new URL(request.url()).pathname === '/api/notifications';

test('ac_9_7', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    seedNotifications(store, [change(1, 'ready', { age: 60 })]);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logInLive(page, store);
    await expect(unread(page, 1)).toBeVisible();
    let loads = 0;
    page.on('load', () => (loads += 1));

    await act(order, 'confirmation');

    const alert = page.getByRole('alert');
    await expect(alert).toContainText(`أكّد المورّد طلبك ${order.reference}.`, {
        timeout: 3_000,
    });
    await expect(unread(page, 2)).toBeVisible({ timeout: 1_000 });
    await expect(bell(page)).toHaveText('2');
    expect(loads).toBe(0);
    expect(await overflow(page)).toBeLessThanOrEqual(0);

    await alert.getByRole('button', { name: 'عرض الطلب' }).click();
    await expect(page).toHaveURL(new RegExp(`/store/orders/${order.id}$`));
    await expect(unread(page, 1)).toBeVisible();
});

test('ac_9_9', async ({ page, context, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const orders = [seedOrder(store, supplier), seedOrder(store, supplier)];
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logInLive(page, store);
    await context.setOffline(true);
    await act(orders[0], 'confirmation');
    await act(orders[1], 'confirmation');
    await expect(unread(page, 0)).toBeVisible();

    let lists = 0;
    page.on('request', (request) => (lists += isList(request) ? 1 : 0));
    const answered = page.waitForResponse((response) => isList(response.request()), { timeout: 5_000 });
    await context.setOffline(false);

    const { unread_count: count } = await (await answered).json();
    expect(count).toBe(2);
    await expect(unread(page, count)).toBeVisible();
    await bell(page).click();
    await expect(rows(panel(page))).toHaveCount(2);
    expect(lists).toBe(1);
});

test('e2e_9_one_resync_per_reconnect', async ({ page, context, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logInLive(page, store);
    let lists = 0;
    page.on('request', (request) => (lists += isList(request) ? 1 : 0));

    for (const times of [1, 2]) {
        await context.setOffline(true);
        const answered = page.waitForResponse((response) => isList(response.request()), { timeout: 5_000 });
        await context.setOffline(false);
        await answered;
        // Longer than the wait after which the page would read the list without the socket.
        await page.waitForTimeout(4_000);
        expect(lists).toBe(times);
    }

    // The channel is open again, and a notification reaches the page once.
    await act(order, 'confirmation');
    await expect(page.getByRole('alert')).toContainText(order.reference, {
        timeout: 3_000,
    });
    await expect(unread(page, 1)).toBeVisible();
    expect(lists).toBe(2);
});

test('e2e_9_script_in_reason_rendered_as_text_in_toast_and_list', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    await logInLive(page, store);
    const reason = '<img src=x onerror="document.title=1"><script>document.title=2</script>';

    await act(order, 'rejection', { reason });

    const text = `رفض المورّد طلبك ${order.reference}. السبب: ${reason}`;
    await expect(page.getByRole('alert')).toContainText(text, { timeout: 3_000 });
    await bell(page).click();
    await expect(rows(panel(page)).first()).toContainText(text);
    await panel(page).getByRole('link', { name: 'عرض كل الإشعارات' }).click();
    await expect(rows(main(page)).first()).toContainText(text);
    // The same words again, now as the server sends them.
    await page.reload();
    await expect(rows(main(page)).first()).toContainText(text);
    await expect(page.locator('img[src="x"], main script, [role="alert"] script')).toHaveCount(0);
    await expect(page).toHaveTitle('الإشعارات | ستوك لينك');
});

test('e2e_9_suspended_user_receives_nothing', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const orders = [seedOrder(store, supplier), seedOrder(store, supplier)];
    const act = await supplierAtWork(browser, baseURL, supplier);
    const frames = [];
    page.on('websocket', (socket) => socket.on('framereceived', ({ payload }) => frames.push(String(payload))));
    await logInLive(page, store);
    await act(orders[0], 'confirmation');
    await expect(page.getByRole('alert')).toContainText(orders[0].reference, {
        timeout: 3_000,
    });
    expect(frames.join()).toContain(orders[0].reference);

    suspend(store);
    await act(orders[1], 'confirmation');
    await page.waitForTimeout(3_000);

    expect(frames.join()).not.toContain(orders[1].reference);
    await expect(page.getByText(orders[1].reference)).toHaveCount(0);
});

test('e2e_9_bell_opens_the_order_and_marks_it_read', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    seedNotifications(store, [
        change(order.id, 'ready', { age: 150 }),
        ...[11, 12, 13].map((id) => change(id, 'confirmed', { age: id * 100 })),
        change(14, 'completed', { age: 1500, read: true }),
        change(15, 'cancelled', { age: 3000, read: true, reason_code: 'expired' }),
    ]);
    await logIn(page, store);
    await expect(unread(page, 4)).toBeVisible();
    await bell(page).click();

    await expect(rows(panel(page))).toHaveCount(5);
    const first = rows(panel(page)).first();
    await expect(first).toContainText(`طلبك ${reference(order.id)} جاهز للاستلام.`);
    await expect(first).toContainText('قبل ساعتين');
    await expect(first).toContainText('غير مقروء');
    await expect(rows(panel(page)).nth(4)).not.toContainText('غير مقروء');
    expect(await overflow(page)).toBeLessThanOrEqual(0);

    await first.getByRole('link').click();
    await expect(page).toHaveURL(new RegExp(`/store/orders/${order.id}$`));
    await expect(panel(page)).toHaveCount(0);
    await expect(unread(page, 3)).toBeVisible();

    await page.reload();
    await expect(unread(page, 3)).toBeVisible();
    await bell(page).click();
    await expect(rows(panel(page)).first()).not.toContainText('غير مقروء');
});

test('e2e_9_page_lists_everything_newest_first', async ({ page }) => {
    const store = seedAccount('store');
    seedNotifications(
        store,
        Array.from({ length: 51 }, (_, index) => change(index + 1, 'ready', { age: index * 10, read: index > 0 })),
    );
    await logIn(page, store);
    await bell(page).click();
    await panel(page).getByRole('link', { name: 'عرض كل الإشعارات' }).click();

    await expect(page).toHaveURL(/\/notifications$/);
    await expect(main(page).getByRole('heading', { level: 1 })).toHaveText('الإشعارات');
    await expect(main(page)).toContainText('غير المقروءة: 1 من 51');
    await expect(rows(main(page))).toHaveCount(50);
    await expect(rows(main(page)).nth(0)).toContainText(reference(1));
    await expect(rows(main(page)).nth(49)).toContainText(reference(50));
    expect(await overflow(page)).toBeLessThanOrEqual(0);

    await main(page).getByRole('button', { name: 'التالي' }).click();
    await expect(page).toHaveURL(/\/notifications\?page=2$/);
    await expect(rows(main(page))).toHaveCount(1);
    await expect(rows(main(page))).toContainText(reference(51));
});

test('e2e_9_texts_follow_the_language', async ({ page }) => {
    const store = seedAccount('store');
    seedNotifications(store, [change(7, 'confirmed')]);
    await logIn(page, store);
    await page.goto('/notifications');
    await expect(rows(main(page))).toContainText(`أكّد المورّد طلبك ${reference(7)}.`);

    await page.getByRole('button', { name: 'English' }).click();

    const list = main(page).getByRole('list', { name: 'Notifications' }).getByRole('listitem');
    await expect(list).toContainText(`The supplier confirmed your order ${reference(7)}.`);
    await expect(page.getByRole('button', { name: 'Notifications (unread: 1)' })).toBeVisible();
});

test('e2e_9_administrator_opens_a_registration', async ({ page }) => {
    const admin = seedAccount('admin');
    seedNotifications(admin, [{ type: 'registration.submitted', data: { user_id: 999_999 } }]);
    await logIn(page, admin);
    await bell(page).click();
    await rows(panel(page))
        .filter({ hasText: 'وصل طلب تسجيل جديد بانتظار مراجعتك.' })
        .first()
        .getByRole('link')
        .click();

    await expect(page).toHaveURL(/\/admin\/registrations\/999999$/);
});

test('e2e_9_count_is_checked_every_30_seconds_without_the_socket', async ({ page }) => {
    const store = seedAccount('store');
    await page.routeWebSocket(/\/app\//, (socket) => socket.close());
    await page.clock.install();
    await logIn(page, store);
    await expect(unread(page, 0)).toBeVisible();
    seedNotifications(store, [change(3, 'ready')]);

    await page.clock.runFor(31_000);

    await expect(unread(page, 1)).toBeVisible();
    await bell(page).click();
    await expect(rows(panel(page))).toContainText(reference(3));
});

test('e2e_9_skeleton_empty_list_and_a_failed_request', async ({ page }) => {
    const store = seedAccount('store');
    let open;
    const opened = new Promise((resolve) => (open = resolve));
    let fail = true;
    await page.route(
        (url) => url.pathname === '/api/notifications',
        async (route) => {
            await opened;
            await (fail ? route.abort() : route.continue());
        },
    );
    await logIn(page, store);
    await page.goto('/notifications');
    await expect(main(page).locator('[data-skeleton="notifications"]')).toBeVisible();

    open();
    await expect(main(page)).toContainText('تعذّر الاتصال بالخادم');
    await expect(page.locator('[data-skeleton="notifications"]')).toHaveCount(0);

    fail = false;
    await main(page).getByRole('button', { name: 'إعادة المحاولة' }).click();
    await expect(main(page)).toContainText('لا إشعارات بعد');
    await expect(bell(page)).toHaveText('');
});
