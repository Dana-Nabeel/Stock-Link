import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { logIn, logInLive, seedNotifications, seedOrder, change, supplierAtWork } from './support/notification-seed.js';

/*
 * Story 16 in the browser: the log out button, what stays on the screen afterwards, the next account on the same
 * browser, and the browser's other tabs. The API is in tests/Feature/Identity/LogoutTest.php.
 */
test.describe.configure({ timeout: 180_000 });

const REQUEST = '**/api/sessions/current';
const button = (page, name = 'تسجيل الخروج') => page.getByRole('button', { name, exact: true });
const loginTitle = (page) => page.getByRole('heading', { level: 1, name: 'تسجيل الدخول' });
const unread = (page, count) => page.getByRole('button', { name: `الإشعارات (غير المقروءة: ${count})` });
const overflow = (page) => page.evaluate(() => globalThis.document.documentElement.scrollWidth - globalThis.innerWidth);
const business = (account) => `Business of ${account.email}`;

async function expectLoggedOut(page) {
    await expect(page).toHaveURL(/\/login$/);
    await expect(loginTitle(page)).toBeVisible();
    await expect(page.getByRole('alert')).toHaveCount(0);
}

/**
 * The browser loses its session. An answer still on its way sets the cookie again, so it is cleared until it stays away.
 * Log in with `logInLive` first: a page that is still loading would get 401 and open the log in page by itself.
 */
async function endSession(page, context) {
    await expect(async () => {
        await context.clearCookies();
        await page.waitForTimeout(1_500);
        expect(await context.cookies()).toEqual([]);
    }).toPass({ timeout: 30_000 });
}

/** Fills the log in form that is already on the screen, so the page is not loaded again. */
async function logInHere(page, account) {
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

for (const role of ['store', 'supplier', 'admin']) {
    test(`ac_16_9_${role}`, async ({ page }) => {
        await logIn(page, seedAccount(role));

        await button(page).click();

        await expectLoggedOut(page);
        await page.goto('/home');
        await expectLoggedOut(page);
    });
}

test('ac_16_9_on_a_phone_and_by_keyboard', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await logIn(page, seedAccount('store'));
    await page.goto('/notifications');
    await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toBeVisible();
    await expect(button(page)).toHaveCount(1);
    await expect(button(page)).toBeInViewport({ ratio: 1 });
    expect(await overflow(page)).toBeLessThanOrEqual(0);

    await page.getByRole('button', { name: 'English' }).click();
    await expect(button(page, 'Log out')).toBeInViewport({ ratio: 1 });
    expect(await overflow(page)).toBeLessThanOrEqual(0);

    expect(await button(page, 'Log out').evaluate((element) => element.tabIndex)).toBe(0);
    await button(page, 'Log out').focus();
    await page.keyboard.press('Enter');

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { level: 1, name: 'Log in' })).toBeVisible();
});

test('ac_16_10', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    await logIn(page, store);
    await page.goto(`/store/orders/${order.id}`);
    await expect(page.getByRole('main')).toContainText(order.reference);
    await button(page).click();
    await expectLoggedOut(page);

    await page.goBack();

    await expectLoggedOut(page);
    for (const text of [business(store), store.name, order.reference, business(supplier)]) {
        await expect(page.locator('body')).not.toContainText(text);
    }
});

test('ac_16_11', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    seedNotifications(store, [change(1, 'ready', { age: 60 }), change(2, 'confirmed', { age: 90 })]);
    await logIn(page, store);
    await expect(unread(page, 2)).toBeVisible();
    await button(page).click();
    await expectLoggedOut(page);

    await logInHere(page, supplier);

    await expect(unread(page, 0)).toBeVisible();
    const menu = page.getByRole('navigation', { name: 'القائمة الرئيسية' });
    await expect(menu.getByRole('link', { name: 'منتجاتي' })).toBeVisible();
    await expect(menu.getByRole('link', { name: 'السلة' })).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText(business(store));
});

test('e2e_16_next_account_after_an_ended_session', async ({ page, context }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    await logInLive(page, store);
    const menu = page.getByRole('navigation', { name: 'القائمة الرئيسية' });
    await expect(menu.getByRole('link', { name: 'السلة' })).toBeVisible();
    await endSession(page, context);
    await menu.getByRole('link', { name: 'الموردون' }).click();
    await expectLoggedOut(page);

    await logInHere(page, supplier);

    await expect(menu.getByRole('link', { name: 'منتجاتي' })).toBeVisible();
    await expect(menu.getByRole('link', { name: 'السلة' })).toHaveCount(0);
});

test('ac_16_12', async ({ page, context }) => {
    await logInLive(page, seedAccount('store'));
    await endSession(page, context);

    await button(page).click();

    await expectLoggedOut(page);
});

test('ac_16_13', async ({ page }) => {
    await logIn(page, seedAccount('store'));
    const alert = page.getByRole('main').getByRole('alert');
    const failures = [
        (route) => route.abort('internetdisconnected'),
        (route) => route.fulfill({ status: 500, json: {} }),
        (route) => route.fulfill({ status: 429, json: { code: 'RateLimited', message: '', details: {} } }),
    ];

    for (const failure of failures) {
        await page.route(REQUEST, failure);
        await button(page).click();
        await expect(alert).toContainText('حاول مرة أخرى');
        await expect(alert).toBeInViewport();
        await expect(page).toHaveURL(/\/home$/);
        await expect(button(page)).toBeEnabled();
        await page.unroute(REQUEST);
    }

    await button(page).click();
    await expectLoggedOut(page);
});

test('e2e_16_a_second_press_sends_nothing', async ({ page }) => {
    await logIn(page, seedAccount('store'));
    let sent = 0;
    await page.route(REQUEST, async (route) => {
        sent += 1;
        await new Promise((resolve) => setTimeout(resolve, 1_500));
        await route.continue();
    });

    await button(page).dblclick();

    await expectLoggedOut(page);
    expect(sent).toBe(1);
});

test('e2e_16_other_tabs_leave_at_once', async ({ page, context }) => {
    const store = seedAccount('store');
    await logIn(page, store);
    const second = await context.newPage();
    await second.goto('/store/suppliers');
    await expect(second.getByRole('main').getByRole('heading', { level: 1 })).toBeVisible();

    await button(page).click();

    await expectLoggedOut(page);
    await expect(second).toHaveURL(/\/login$/, { timeout: 5_000 });
    await expect(second.locator('body')).not.toContainText(business(store));
});

test('ac_16_7', async ({ page, context, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    const act = await supplierAtWork(browser, baseURL, supplier);
    const elsewhere = await (await browser.newContext({ baseURL })).newPage();
    await logInLive(elsewhere, store);
    await logInLive(page, store);
    const second = await context.newPage();
    await second.goto('/home');
    await expect(unread(second, 0)).toBeVisible();
    let loads = 0;
    elsewhere.on('load', () => (loads += 1));

    await button(page).click();
    await expectLoggedOut(page);
    await act(order, 'confirmation');

    await expect(unread(elsewhere, 1)).toBeVisible({ timeout: 60_000 });
    expect(loads).toBe(0);
    for (const tab of [page, second]) {
        await expectLoggedOut(tab);
    }
});
