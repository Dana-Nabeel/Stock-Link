import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 12 in the browser: the administrator adds, renames and deactivates categories, and moves between admin pages
 * with the sidebar (the row of links on a tablet). The rules (normalised names, limit, races, audit) are in
 * tests/Feature/Catalog. Every browser runs against one database, so each test's names carry a unique mark.
 */
test.describe.configure({ timeout: 60_000 });

const unique = () => `${test.info().project.name}-${Date.now()}`;
const menu = (page) => page.getByRole('navigation', { name: 'القائمة الرئيسية' });

async function logIn(page, role = 'admin') {
    const account = seedAccount(role);
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

async function addCategory(page, nameAr, nameEn) {
    await page.getByLabel('الاسم العربي').first().fill(nameAr);
    await page.getByLabel('الاسم الإنجليزي').first().fill(nameEn);
    await page.getByRole('button', { name: 'إضافة الفئة' }).click();
}

test('e2e_12_menu_moves_between_admin_pages', async ({ page }) => {
    await logIn(page);

    await menu(page).getByRole('link', { name: 'الفئات' }).click();
    await expect(page).toHaveURL(/\/admin\/categories$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('الفئات');
    await expect(menu(page).getByRole('link', { name: 'الفئات' })).toHaveAttribute('aria-current', 'page');

    await menu(page).getByRole('link', { name: 'طلبات التسجيل' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('طلبات التسجيل');
});

test('e2e_12_add_and_duplicate_category', async ({ page }) => {
    const mark = unique();
    await logIn(page);
    await page.goto('/admin/categories');

    await addCategory(page, `مواد غذائية ${mark}`, `Groceries ${mark}`);
    await expect(page.getByRole('status').filter({ hasText: 'أُضيفت الفئة.' })).toBeVisible();
    await expect(page.getByText(`مواد غذائية ${mark}`, { exact: true })).toBeVisible();
    await expect(page.getByLabel('الاسم العربي').first()).toHaveValue('');

    await addCategory(page, `خضار ${mark}`, ` groceries ${mark.toUpperCase()} `);
    await expect(page.getByText('توجد فئة بهذا الاسم.')).toBeVisible();
    await expect(page.getByLabel('الاسم الإنجليزي').first()).toHaveAttribute('aria-invalid', 'true');

    await page.getByLabel('الاسم العربي').first().fill('');
    await page.getByLabel('الاسم الإنجليزي').first().fill(`Vegetables ${mark}`);
    await page.getByRole('button', { name: 'إضافة الفئة' }).click();
    await expect(page.getByText('حقل الاسم العربي مطلوب.')).toBeVisible();
});

test('e2e_12_rename_category', async ({ page }) => {
    const mark = unique();
    await logIn(page);
    await page.goto('/admin/categories');
    await addCategory(page, `مشروبات ${mark}`, `Drinks ${mark}`);
    await expect(page.getByText(`مشروبات ${mark}`, { exact: true })).toBeVisible();

    await page.getByRole('button', { name: `تعديل اسم فئة مشروبات ${mark}` }).click();
    const row = page.getByRole('listitem').filter({ has: page.getByRole('button', { name: 'حفظ الاسم' }) });
    await row.getByLabel('الاسم الإنجليزي').fill(`Beverages ${mark}`);
    await row.getByRole('button', { name: 'حفظ الاسم' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'حُفظ اسم الفئة الجديد.' })).toBeVisible();
    await expect(page.getByText(`Beverages ${mark}`, { exact: true })).toBeVisible();
    await expect(page.getByText(`Drinks ${mark}`, { exact: true })).toHaveCount(0);
});

test('e2e_12_deactivate_category', async ({ page }) => {
    const mark = unique();
    await logIn(page);
    await page.goto('/admin/categories');
    await addCategory(page, `حلويات ${mark}`, `Sweets ${mark}`);
    await expect(page.getByText(`حلويات ${mark}`, { exact: true })).toBeVisible();

    await page.getByRole('button', { name: `إيقاف فئة حلويات ${mark}` }).click();
    await page.getByRole('button', { name: 'تأكيد الإيقاف' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'أُوقفت الفئة' })).toBeVisible();
    const row = page.getByRole('listitem').filter({ hasText: `حلويات ${mark}` });
    await expect(row).toContainText('موقوفة');
    await expect(row.getByRole('button', { name: /إيقاف/ })).toHaveCount(0);
});

test('e2e_12_supplier_is_sent_home', async ({ page }) => {
    await logIn(page, 'supplier');

    await page.goto('/admin/categories');

    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('link', { name: 'الفئات' })).toHaveCount(0);
});

test('e2e_12_script_in_name_rendered_as_text', async ({ page }) => {
    const mark = unique();
    // At most 80 characters (spec 4.1); an <img onerror> is what would run if the name were rendered as HTML.
    const script = `<img src=x onerror="window.__xss=1"><b>b</b> ${mark}`;
    await logIn(page);
    await page.goto('/admin/categories');

    await addCategory(page, script, script);

    await expect(page.getByText(script, { exact: true }).first()).toBeVisible();
    expect(await page.evaluate(() => globalThis.__xss)).toBeUndefined();
    expect(await page.locator('main img').count()).toBe(0);
});
