import { expect, test } from '@playwright/test';
import { seedSupplier } from './support/browse-seed.js';
import { seedCategory, seedProduct } from './support/catalog-seed.js';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 5 in the browser: the store owner adds products from a supplier's catalog, sees the cart grouped by supplier
 * on its page and in the quick panel, changes and removes lines. The rules (stock, limits, other stores) are in
 * tests/Feature/Ordering. Each test logs in as a new store, so carts never mix between browsers; seeded products have
 * a stock of 40.
 */
test.describe.configure({ timeout: 90_000 });

const unique = () => `${test.info().project.name}-${Date.now()}`;

async function logIn(page, role = 'store') {
    const account = seedAccount(role);
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

/** Two suppliers as in AC 5.1: A sells A1 at 10.00 and A2 at 5.50, B sells B1 at 7.00. */
function twoSuppliers(mark) {
    const category = seedCategory(`منظفات ${mark}`, `Cleaning ${mark}`);
    const a = seedSupplier(`أ مورد الأول ${mark}`);
    const b = seedSupplier(`ب مورد الثاني ${mark}`);
    seedProduct(a.email, category, 'صابون سائل', '10.00');
    seedProduct(a.email, category, 'مناديل ورقية', '5.50');
    seedProduct(b.email, category, 'معطر جو', '7.00');

    return { a: { ...a, name: `أ مورد الأول ${mark}` }, b: { ...b, name: `ب مورد الثاني ${mark}` } };
}

function card(page, product) {
    return page.getByRole('main').getByRole('listitem').filter({ hasText: product });
}

async function addFromCard(page, product, quantity) {
    const item = card(page, product);
    await item.getByLabel(`عدد وحدات ${product}`, { exact: true }).fill(String(quantity));
    await item.getByRole('button', { name: 'أضف إلى السلة' }).click();
    await expect(item.getByText('أُضيف إلى السلة')).toBeVisible();
}

test('e2e_5_add_from_catalogs_and_see_totals', async ({ page }) => {
    const { a, b } = twoSuppliers(unique());
    await logIn(page);

    await page.goto(`/store/suppliers/${a.id}`);
    await addFromCard(page, 'صابون سائل', 2);
    await addFromCard(page, 'مناديل ورقية', 1);
    await page.goto(`/store/suppliers/${b.id}`);
    await addFromCard(page, 'معطر جو', 3);

    const cartLink = page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: /السلة/ });
    await expect(cartLink).toContainText('3');
    await cartLink.click();
    await expect(page).toHaveURL(/\/store\/cart$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('السلة');

    const groupA = page.getByRole('region', { name: a.name });
    const groupB = page.getByRole('region', { name: b.name });
    await expect(groupA).toContainText('صابون سائل');
    await expect(groupA).toContainText('20.00');
    await expect(groupA).toContainText('25.50');
    await expect(groupB).toContainText('21.00');
    await expect(groupA).not.toContainText('معطر جو');
    await expect(page.getByRole('region', { name: 'الإجمالي الكلي' })).toContainText('46.50 ₪');
});

test('e2e_5_change_and_remove_on_the_cart_page', async ({ page }) => {
    const { a, b } = twoSuppliers(unique());
    await logIn(page);
    await page.goto(`/store/suppliers/${a.id}`);
    await addFromCard(page, 'صابون سائل', 1);
    await page.goto(`/store/suppliers/${b.id}`);
    await addFromCard(page, 'معطر جو', 1);
    await page.goto('/store/cart');

    const groupA = page.getByRole('region', { name: a.name });
    await groupA.getByRole('button', { name: 'زيادة عدد وحدات صابون سائل' }).click();
    await expect(groupA.getByLabel('عدد وحدات صابون سائل', { exact: true })).toHaveValue('2');
    await expect(page.getByRole('region', { name: 'الإجمالي الكلي' })).toContainText('27.00');

    await page.getByRole('button', { name: 'إزالة معطر جو' }).click();
    await expect(page.getByRole('region', { name: b.name })).toHaveCount(0);
    await expect(page.getByRole('region', { name: 'الإجمالي الكلي' })).toContainText('20.00');

    await page.getByRole('button', { name: 'إزالة صابون سائل' }).click();
    await expect(page.getByText('سلتك فارغة')).toBeVisible();
});

test('e2e_5_more_than_the_stock_shows_what_is_left', async ({ page }) => {
    const { a } = twoSuppliers(unique());
    await logIn(page);
    await page.goto(`/store/suppliers/${a.id}`);

    const item = card(page, 'صابون سائل');
    await item.getByLabel('عدد وحدات صابون سائل', { exact: true }).fill('41');
    await item.getByRole('button', { name: 'أضف إلى السلة' }).click();

    await expect(item.getByText('المتوفر 40، وفي سلتك 0.')).toBeVisible();
});

test('e2e_5_quick_cart_panel_from_the_catalog', async ({ page }) => {
    const { a } = twoSuppliers(unique());
    await logIn(page);
    await page.goto(`/store/suppliers/${a.id}`);
    await addFromCard(page, 'مناديل ورقية', 2);

    await page.getByRole('button', { name: /^السلة/ }).click();
    const panel = page.getByRole('dialog', { name: 'السلة' });
    await expect(panel).toContainText(a.name);
    await expect(panel).toContainText('11.00');
    await panel.getByRole('button', { name: 'زيادة عدد وحدات مناديل ورقية' }).click();
    await expect(panel.getByLabel('عدد وحدات مناديل ورقية', { exact: true })).toHaveValue('3');
    await expect(panel).toContainText('16.50');

    await panel.getByRole('link', { name: 'فتح صفحة السلة' }).click();
    await expect(page).toHaveURL(/\/store\/cart$/);
});

test('e2e_5_cart_views_and_skeleton', async ({ page }) => {
    const { a } = twoSuppliers(unique());
    await logIn(page);
    await page.goto(`/store/suppliers/${a.id}`);
    await addFromCard(page, 'صابون سائل', 1);

    let release;
    const held = new Promise((resolve) => (release = resolve));
    await page.route('**/api/cart', async (route) => {
        await held;
        await route.continue();
    });
    await page.goto('/store/cart');
    await expect(page.locator('[data-skeleton="cart"]')).toBeVisible();
    release();
    await expect(page.locator('[data-skeleton="cart"]')).toHaveCount(0);
    await page.unroute('**/api/cart');

    await page.getByRole('button', { name: 'قائمة' }).click();
    await expect(page.getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');
    const row = page.getByRole('main').getByRole('row').filter({ hasText: 'صابون سائل' });
    await expect(row).toContainText('10.00');
    await page.reload();
    await expect(page.getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');
});

test('e2e_5_supplier_has_no_cart', async ({ page }) => {
    await logIn(page, 'supplier');

    await page.goto('/store/cart');

    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('link', { name: /السلة/ })).toHaveCount(0);
});
