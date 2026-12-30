import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { logIn, seedOrder } from './support/notification-seed.js';

/*
 * Story 11 in the browser: the administrator finds an account, deactivates and reactivates it in the side panel, and
 * the people it concerns see it happen. The rules (who, stock, sessions, races) are in tests/Feature.
 */
test.describe.configure({ timeout: 180_000 });

const main = (page) => page.getByRole('main');
const accounts = (page) => main(page).getByRole('list', { name: 'الحسابات' }).getByRole('listitem');
const panel = (page, account) => page.getByRole('dialog', { name: business(account) });
const question = (page) => page.getByRole('alertdialog');
const alert = (page) => page.getByRole('alert');
const business = (account) => `Business of ${account.email}`;

/** The administrator on the accounts page, reached from the menu, with the account searched for. */
async function findAccount(page, admin, account) {
    await logIn(page, admin);
    await page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: 'الحسابات' }).click();
    await expect(main(page).getByRole('heading', { level: 1 })).toHaveText('الحسابات');
    await main(page).getByRole('searchbox', { name: 'ابحث باسم المنشأة' }).fill(account.email.toUpperCase());
    await expect(accounts(page)).toHaveCount(1);
}

/** Deactivates the account in a browser of the administrator's own. */
async function deactivate(browser, baseURL, account) {
    const context = await browser.newContext({ baseURL });
    const page = await context.newPage();
    await findAccount(page, seedAccount('admin'), account);
    await accounts(page).getByRole('link').click();
    await panel(page, account).getByRole('button', { name: 'إيقاف الحساب' }).click();
    await question(page).getByRole('button', { name: 'نعم، أوقِف الحساب' }).click();
    await expect(panel(page, account).getByText('موقوف', { exact: true })).toBeVisible();
    await context.close();
}

/** Opens a page and waits until its live channel is open: it then checks the unread count once. */
async function openLive(page, path) {
    const checked = page.waitForResponse('**/api/notifications/unread-count', { timeout: 60_000 });
    await page.goto(path);
    await checked;
    await expect(page.locator('[data-skeleton]')).toHaveCount(0);
}

test('e2e_11_an_account_is_deactivated_and_reactivated', async ({ page }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    seedOrder(store, supplier);
    await findAccount(page, seedAccount('admin'), supplier);
    await expect(accounts(page)).toContainText('نشط');
    await expect(accounts(page)).not.toContainText('0590000009');
    await accounts(page).getByRole('link').click();

    const open = panel(page, supplier);
    await expect(open).toContainText(supplier.email);
    await expect(open).toContainText('0590000009');
    await expect(open).toContainText('الطلبات المفتوحة: 1');
    await open.getByRole('button', { name: 'إيقاف الحساب' }).click();
    await expect(question(page)).toContainText(`إيقاف حساب ${business(supplier)}`);
    await expect(question(page)).toContainText('ستُلغى طلباته المفتوحة وعددها 1');
    await question(page).getByRole('button', { name: 'نعم، أوقِف الحساب' }).click();

    await expect(open.getByRole('status')).toHaveText('أُوقف الحساب، وأُلغيت طلباته المفتوحة.');
    await expect(open.getByText('موقوف', { exact: true })).toBeVisible();
    await expect(open).toContainText('لا توجد طلبات مفتوحة');
    await open.getByRole('button', { name: 'إغلاق' }).click();
    await expect(accounts(page)).toContainText('موقوف');

    await accounts(page).getByRole('link').click();
    await open.getByRole('button', { name: 'إعادة تفعيل الحساب' }).click();
    await expect(question(page)).toContainText('تبقى الطلبات التي أُلغيت عند الإيقاف ملغاة.');
    await question(page).getByRole('button', { name: 'نعم، أعِد التفعيل' }).click();
    await expect(open.getByRole('status')).toHaveText('أُعيد تفعيل الحساب، ويستطيع صاحبه تسجيل الدخول.');
    await expect(open.getByText('نشط', { exact: true })).toBeVisible();
});

test('e2e_11_going_back_changes_nothing', async ({ page }) => {
    const supplier = seedAccount('supplier');
    await findAccount(page, seedAccount('admin'), supplier);
    await accounts(page).getByRole('link').click();
    const button = panel(page, supplier).getByRole('button', { name: 'إيقاف الحساب' });
    await button.click();
    await expect(question(page)).not.toContainText('ستُلغى');

    await question(page).getByRole('button', { name: 'رجوع' }).click();

    await expect(question(page)).toHaveCount(0);
    await expect(button).toBeFocused();
    await expect(panel(page, supplier).getByText('نشط', { exact: true })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(panel(page, supplier)).toHaveCount(0);
    await expect(accounts(page).getByRole('link')).toBeFocused();
});

test('e2e_11_a_deactivated_user_is_logged_out', async ({ page, browser, baseURL }) => {
    const supplier = seedAccount('supplier');
    await logIn(page, supplier);

    await deactivate(browser, baseURL, supplier);

    await page.goto('/supplier/orders');
    await expect(page).toHaveURL(/\/login$/);
    await page.getByLabel('البريد الإلكتروني').fill(supplier.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(supplier.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(alert(page)).toHaveText('هذا الحساب موقوف. تواصل مع إدارة المنصة.');
});

test('e2e_11_the_store_sees_its_order_cancelled', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    await logIn(page, store);
    await openLive(page, `/store/orders/${order.id}`);

    await deactivate(browser, baseURL, supplier);

    await expect(alert(page)).toContainText('لأن حساب المورّد أُوقف.', { timeout: 15_000 });
    await expect(alert(page)).toContainText(order.reference);
    const details = main(page).getByRole('region', { name: 'تفاصيل الطلب' });
    await expect(details).toContainText('ملغى');
    await expect(details).toContainText('أُوقف حساب المورّد.');
});

test('e2e_11_the_supplier_sees_the_order_of_a_deactivated_store_cancelled', async ({ page, browser, baseURL }) => {
    const [store, supplier] = [seedAccount('store'), seedAccount('supplier')];
    const order = seedOrder(store, supplier);
    await logIn(page, supplier);
    await openLive(page, `/supplier/orders/${order.id}`);
    await expect(panel(page, store).getByRole('button', { name: 'تأكيد الطلب' })).toBeVisible();

    await deactivate(browser, baseURL, store);

    await expect(panel(page, store).getByText('ملغى', { exact: true })).toBeVisible({ timeout: 15_000 });
    await expect(panel(page, store).getByRole('button', { name: 'تأكيد الطلب' })).toHaveCount(0);

    // The notice in the list opens the order on the supplier's own page.
    await page.goto('/notifications');
    await main(page).getByRole('link').filter({ hasText: 'لأن حساب المتجر أُوقف.' }).click();
    await expect(page).toHaveURL(new RegExp(`/supplier/orders/${order.id}$`));
    await expect(panel(page, store)).toBeVisible();
});

test('e2e_11_the_list_is_searched_filtered_and_shown_two_ways', async ({ page }) => {
    const store = seedAccount('store');
    await findAccount(page, seedAccount('admin'), store);
    await expect(main(page)).toContainText('عدد النتائج: 1');

    await main(page).getByRole('button', { name: 'الموقوفة' }).click();
    await expect(main(page)).toContainText('لا توجد حسابات مطابقة');
    await expect(main(page).getByRole('button', { name: 'الموقوفة' })).toHaveAttribute('aria-pressed', 'true');
    await main(page).getByRole('button', { name: 'النشطة' }).click();
    await expect(accounts(page)).toHaveCount(1);

    await main(page).getByRole('button', { name: 'قائمة' }).click();
    await page.reload();

    await expect(main(page).getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');
    await expect(main(page).getByRole('searchbox')).toHaveValue(store.email.toUpperCase());
    await expect(accounts(page)).toHaveCount(1);
    await accounts(page).getByRole('link').click();
    await expect(panel(page, store)).toBeVisible();
});

test('e2e_11_the_screen_in_english', async ({ page }) => {
    const supplier = seedAccount('supplier');
    await findAccount(page, seedAccount('admin'), supplier);
    await page.getByRole('button', { name: 'English' }).click();

    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(main(page).getByRole('heading', { level: 1 })).toHaveText('Accounts');
    await main(page).getByRole('list', { name: 'Accounts' }).getByRole('link').click();
    await panel(page, supplier).getByRole('button', { name: 'Deactivate account' }).click();
    await question(page).getByRole('button', { name: 'Yes, deactivate it' }).click();
    await expect(panel(page, supplier).getByRole('status')).toHaveText(
        'The account was deactivated and its open orders were cancelled.',
    );
});

test('e2e_11_skeletons_while_accounts_load', async ({ page }) => {
    const supplier = seedAccount('supplier');
    await findAccount(page, seedAccount('admin'), supplier);
    const slow = (route) => setTimeout(() => route.continue(), 2_000);
    await page.route('**/api/admin/accounts/*', slow);
    await page.route('**/api/admin/accounts?*', slow);

    await page.reload();
    await expect(page.locator('[data-skeleton="accounts"]')).toBeVisible();
    await expect(accounts(page)).toHaveCount(1);
    await expect(page.locator('[data-skeleton="accounts"]')).toHaveCount(0);
    await accounts(page).getByRole('link').click();
    await expect(page.locator('[data-skeleton="account"]')).toBeVisible();
    await expect(panel(page, supplier)).toContainText(supplier.email);
    await expect(page.locator('[data-skeleton="account"]')).toHaveCount(0);
});

test('e2e_11_the_page_is_for_administrators', async ({ page }) => {
    await logIn(page, seedAccount('supplier'));
    await expect(page.getByRole('link', { name: 'الحسابات' })).toHaveCount(0);

    await page.goto('/admin/accounts');

    await expect(page).toHaveURL(/\/home$/);
});
