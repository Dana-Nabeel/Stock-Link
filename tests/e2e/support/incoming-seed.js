import { execFileSync } from 'node:child_process';
import { expect } from '@playwright/test';
import { seedCategory, seedProduct } from './catalog-seed.js';
import { seedAccount } from './login-seed.js';

/** Runs tests/Support/e2e-incoming-seed.php: a new store's order; returns {id, reference, business_name}. */
export function seedIncomingOrder(supplierEmail, lines, { status = 'pending', age = 1, note } = {}) {
    const args = [supplierEmail, JSON.stringify(lines), status, String(age), ...(note === undefined ? [] : [note])];
    const output = execFileSync('php', ['tests/Support/e2e-incoming-seed.php', ...args], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}

/** A new supplier with two products (stock 40): soap at 10.00 and air freshener at 7.00. */
export function seedOrderedSupplier(mark) {
    const account = seedAccount('supplier');
    const category = seedCategory(`منظفات ${mark}`, `Cleaning ${mark}`);

    return {
        ...account,
        soap: seedProduct(account.email, category, 'صابون سائل', '10.00'),
        freshener: seedProduct(account.email, category, 'معطر جو', '7.00'),
    };
}

/** Logs the supplier in and opens the incoming orders from the menu. */
export async function openIncomingOrders(page, account) {
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
    await page
        .getByRole('navigation', { name: 'القائمة الرئيسية' })
        .getByRole('link', { name: 'الطلبات الواردة' })
        .click();
    await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toHaveText('الطلبات الواردة');
}
