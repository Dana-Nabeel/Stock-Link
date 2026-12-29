import { execFileSync } from 'node:child_process';
import { expect } from '@playwright/test';

function seed(...args) {
    const output = execFileSync('php', ['tests/Support/e2e-notification-seed.php', ...args], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}

/** A pending order of the store at the supplier: {id, reference}. */
export const seedOrder = (store, supplier) => seed('order', store.email, supplier.email);

/** Stored notifications {type, data, age, read} that no browser hears about live; returns their ids. */
export const seedNotifications = (account, list) => seed('stored', account.email, JSON.stringify(list));

/** Suspends the account and closes its live connections, as a deactivation does (AC 11.1). */
export const suspend = (account) => seed('suspend', account.email);

/** A notification of the store's order `id`, whose reference ends in it. */
export const change = (id, status, extra = {}) => {
    const { age, read, ...data } = extra;

    return {
        type: 'order.status_changed',
        data: { reference: reference(id), order_id: id, status, ...data },
        age,
        read,
    };
};
export const reference = (id) => `SL-20200104-${String(id).padStart(6, '0')}`;

/** Logs in on the login page, in Arabic. */
export async function logIn(page, account) {
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

/** Logs in and waits until the live channel is open: the page then checks its count once. The wait covers a slow login. */
export async function logInLive(page, account) {
    const checked = page.waitForResponse('**/api/notifications/unread-count', {
        timeout: 60_000,
    });
    await logIn(page, account);
    await checked;
}

/** The supplier in a browser of their own, who acts on orders through the API: act(order, 'confirmation'). */
export async function supplierAtWork(browser, baseURL, supplier) {
    const context = await browser.newContext({ baseURL });
    const page = await context.newPage();
    await logIn(page, supplier);

    return async (order, action, body = {}) => {
        const status = await page.evaluate(
            async ([path, json]) => {
                const token = /XSRF-TOKEN=([^;]*)/.exec(globalThis.document.cookie)[1];
                const response = await fetch(path, {
                    method: 'POST',
                    referrerPolicy: 'origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': decodeURIComponent(token),
                    },
                    body: json,
                });

                return response.status;
            },
            [`/api/supplier/orders/${order.id}/${action}`, JSON.stringify(body)],
        );
        expect(status).toBe(200);
    };
}
