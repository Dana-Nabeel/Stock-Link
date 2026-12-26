import { expect, test } from '@playwright/test';
import { seedSupplier } from './support/browse-seed.js';
import { seedCategory, seedProduct } from './support/catalog-seed.js';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 4 in the browser: the store owner opens the supplier directory, then a catalog, as cards or a list. The rules
 * (who is visible, fields, order, pages) are in tests/Feature/Catalog. Every browser runs against one database, so
 * names carry a unique mark; business names start with "0" so they sort onto the directory's first page.
 */
test.describe.configure({ timeout: 60_000 });

const unique = () => `${test.info().project.name}-${Date.now()}`;

async function logIn(page, role = 'store') {
    const account = seedAccount(role);
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

function supplierWithProducts(mark) {
    const supplier = seedSupplier(`0 مخازن الريان ${mark}`);
    const category = seedCategory(`مشروبات ${mark}`, `Beverages ${mark}`);
    seedProduct(supplier.email, category, 'عصير برتقال 1 لتر', '27.00');
    seedProduct(supplier.email, category, 'مياه معدنية 0.5 لتر', '9.50');

    return supplier;
}

test('e2e_4_directory_opens_a_catalog', async ({ page }) => {
    const mark = unique();
    supplierWithProducts(mark);
    seedSupplier(`0 مورد قيد المراجعة ${mark}`, 'pending');
    await logIn(page);

    await page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: 'الموردون' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('الموردون');
    await expect(page.getByText(`0 مورد قيد المراجعة ${mark}`)).toHaveCount(0);
    await page.getByRole('link', { name: new RegExp(`0 مخازن الريان ${mark}`) }).click();

    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`0 مخازن الريان ${mark}`);
    await expect(page.getByText('2 منتج متاح')).toBeVisible();
    const cards = page.getByRole('main').getByRole('listitem');
    await expect(cards.nth(0)).toContainText('عصير برتقال 1 لتر');
    await expect(cards.nth(0)).toContainText('27.00');
    await expect(cards.nth(0)).toContainText(`مشروبات ${mark}`);
    await expect(cards.nth(1)).toContainText('مياه معدنية 0.5 لتر');
});

test('e2e_4_view_choice_is_kept', async ({ page }) => {
    const mark = unique();
    const supplier = supplierWithProducts(mark);
    await logIn(page);
    await page.goto('/store/suppliers');

    await page.getByRole('button', { name: 'قائمة' }).click();
    await expect(page.getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');
    await page.reload();
    await expect(page.getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');

    await page.goto(`/store/suppliers/${supplier.id}`);
    await expect(page.getByRole('button', { name: 'بطاقات' })).toHaveAttribute('aria-pressed', 'true');
    await page.getByRole('button', { name: 'قائمة' }).click();
    const row = page.getByRole('row').filter({ hasText: 'عصير برتقال 1 لتر' });
    await expect(row).toContainText(`مشروبات ${mark}`);
    await expect(row).toContainText('27.00');
});

test('e2e_4_hidden_supplier_is_not_available', async ({ page }) => {
    const mark = unique();
    const suspended = seedSupplier(`0 مورد موقوف ${mark}`, 'suspended');
    await logIn(page);

    await page.goto(`/store/suppliers/${suspended.id}`);

    await expect(page.getByText('هذا المورّد غير متاح')).toBeVisible();
    await expect(page.getByText(`0 مورد موقوف ${mark}`)).toHaveCount(0);
});

test('e2e_4_supplier_is_sent_home', async ({ page }) => {
    await logIn(page, 'supplier');

    await page.goto('/store/suppliers');

    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('link', { name: 'الموردون' })).toHaveCount(0);
});

test('e2e_4_script_in_business_name_rendered_as_text', async ({ page }) => {
    const mark = unique();
    const script = `0 <img src=x onerror="window.__xss=1"> ${mark}`;
    const supplier = seedSupplier(script);
    await logIn(page);

    await page.goto(`/store/suppliers/${supplier.id}`);

    await expect(page.getByRole('heading', { level: 1 })).toHaveText(script);
    expect(await page.evaluate(() => globalThis.__xss)).toBeUndefined();
    expect(await page.locator('main img').count()).toBe(0);
});
