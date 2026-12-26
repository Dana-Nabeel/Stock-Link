import { expect, test } from '@playwright/test';
import { seedCategory, seedProduct } from './support/catalog-seed.js';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 3 in the browser: the supplier adds, edits and deactivates its products in the side panel. The rules (limits,
 * categories, ownership, audit) are in tests/Feature/Catalog. Each test has its own supplier, and category names carry
 * a unique mark because every browser runs against one database.
 */
test.describe.configure({ timeout: 60_000 });

const unique = () => `${test.info().project.name}-${Date.now()}`;

async function logIn(page, role = 'supplier') {
    const account = seedAccount(role);
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);

    return account;
}

const panel = (page) => page.getByRole('dialog');

test('e2e_3_add_product', async ({ page }) => {
    const mark = unique();
    seedCategory(`مواد غذائية ${mark}`, `Groceries ${mark}`);
    await logIn(page);

    await page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: 'منتجاتي' }).click();
    await expect(page.getByText('لم تضف منتجات بعد')).toBeVisible();
    await page.getByRole('button', { name: 'إضافة منتج' }).first().click();
    await panel(page).getByLabel('اسم المنتج').fill('أرز بسمتي 5 كغ');
    await panel(page)
        .getByLabel('الفئة')
        .selectOption({ label: `مواد غذائية ${mark}` });
    await panel(page).getByLabel('الوحدة').fill('كرتونة');
    await panel(page).getByLabel('السعر').fill('12.5');
    await panel(page).getByLabel('الكمية المتوفرة').fill('40');
    await panel(page).getByRole('button', { name: 'إضافة منتج' }).click();

    await expect(panel(page)).toHaveCount(0);
    await expect(page.getByRole('status').filter({ hasText: 'أُضيف المنتج إلى كتالوجك.' })).toBeVisible();
    const row = page.getByRole('row').filter({ hasText: 'أرز بسمتي 5 كغ' });
    await expect(row).toContainText(`مواد غذائية ${mark}`);
    await expect(row).toContainText('12.50');
    await expect(row).toContainText('نشط');
});

test('e2e_3_invalid_fields_are_shown_on_each_field', async ({ page }) => {
    const mark = unique();
    seedCategory(`مشروبات ${mark}`, `Beverages ${mark}`);
    await logIn(page);
    await page.goto('/supplier/products');

    await page.getByRole('button', { name: 'إضافة منتج' }).first().click();
    await panel(page)
        .getByLabel('الفئة')
        .selectOption({ label: `مشروبات ${mark}` });
    await panel(page).getByLabel('الوحدة').fill('كرتونة');
    await panel(page).getByLabel('السعر').fill('0');
    await panel(page).getByLabel('الكمية المتوفرة').fill('-1');
    await panel(page).getByRole('button', { name: 'إضافة منتج' }).click();

    await expect(panel(page).getByText('حقل اسم المنتج مطلوب.')).toBeVisible();
    await expect(panel(page).getByText('يجب أن يكون السعر أكبر من صفر.')).toBeVisible();
    await expect(panel(page).getByText('لا يمكن أن تكون الكمية المتوفرة سالبة.')).toBeVisible();
    await expect(panel(page).getByLabel('السعر')).toHaveAttribute('aria-invalid', 'true');
});

test('e2e_3_edit_price', async ({ page }) => {
    const mark = unique();
    const category = seedCategory(`منظفات ${mark}`, `Cleaning ${mark}`);
    const account = await logIn(page);
    seedProduct(account.email, category, 'مسحوق غسيل 3 كغ');
    await page.goto('/supplier/products');

    await page.getByRole('button', { name: 'تعديل المنتج مسحوق غسيل 3 كغ' }).click();
    await expect(panel(page).getByLabel('السعر')).toHaveValue('12.50');
    await panel(page).getByLabel('السعر').fill('15');
    await panel(page).getByRole('button', { name: 'حفظ التعديلات' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'حُفظت تعديلات المنتج.' })).toBeVisible();
    await expect(page.getByRole('row').filter({ hasText: 'مسحوق غسيل 3 كغ' })).toContainText('15.00');
});

test('e2e_3_deactivate_product', async ({ page }) => {
    const mark = unique();
    const category = seedCategory(`حلويات ${mark}`, `Sweets ${mark}`);
    const account = await logIn(page);
    seedProduct(account.email, category, 'كعك بالسمسم');
    await page.goto('/supplier/products');

    await page.getByRole('button', { name: 'إيقاف المنتج كعك بالسمسم' }).click();
    await page.getByRole('button', { name: 'تأكيد الإيقاف' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'أُوقف المنتج' })).toBeVisible();
    const row = page.getByRole('row').filter({ hasText: 'كعك بالسمسم' });
    await expect(row).toContainText('موقوف');
    await expect(page.getByRole('button', { name: 'إيقاف المنتج كعك بالسمسم' })).toHaveCount(0);
});

test('e2e_3_store_is_sent_home', async ({ page }) => {
    await logIn(page, 'store');

    await page.goto('/supplier/products');

    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('link', { name: 'منتجاتي' })).toHaveCount(0);
});

test('e2e_3_script_in_name_rendered_as_text', async ({ page }) => {
    const mark = unique();
    const category = seedCategory(`أدوات ${mark}`, `Tools ${mark}`);
    const account = await logIn(page);
    const script = `<img src=x onerror="window.__xss=1"><script>window.__xss=2</script> ${mark}`;
    seedProduct(account.email, category, script);
    await page.goto('/supplier/products');

    await expect(page.getByText(script, { exact: true })).toBeVisible();
    expect(await page.evaluate(() => globalThis.__xss)).toBeUndefined();
    expect(await page.locator('main img').count()).toBe(0);
});
