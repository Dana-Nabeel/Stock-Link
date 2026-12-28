import { execFileSync } from 'node:child_process';
import { expect } from '@playwright/test';

/** Runs tests/Support/e2e-history-seed.php: the store's order to a new supplier; returns {id, reference, business_name}. */
export function seedHistoryOrder(storeEmail, status, { age = 1, note = '', reason } = {}) {
    const args = [storeEmail, status, String(age), note, ...(reason === undefined ? [] : [reason])];
    const output = execFileSync('php', ['tests/Support/e2e-history-seed.php', ...args], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}

/** Logs the store in and opens its orders from the menu. */
export async function openMyOrders(page, account) {
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
    await page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: 'طلباتي' }).click();
    await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toHaveText('طلباتي');
}
