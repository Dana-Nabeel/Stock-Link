import { expect, test } from '@playwright/test';
import { openIncomingOrders, seedIncomingOrder, seedOrderedSupplier } from './support/incoming-seed.js';

/*
 * Story 7 in the browser: the supplier opens an incoming order in the side panel and moves it on, each step after a
 * question. The rules (state machine, stock, expiry, races) are in tests/Feature/Ordering. Each test logs in as a new
 * supplier whose products have a stock of 40.
 */
test.describe.configure({ timeout: 90_000 });

const mark = () => `${test.info().project.name}-${Date.now()}`;
const orders = (page) => page.getByRole('list', { name: 'الطلبات الواردة' }).getByRole('listitem');
const panel = (page, order) => page.getByRole('dialog', { name: order.business_name });
const question = (page, name) => page.getByRole('alertdialog', { name });

test('e2e_7_an_order_goes_from_pending_to_completed', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 2, [supplier.freshener]: 1 });
    await openIncomingOrders(page, supplier);

    await expect(orders(page)).toHaveCount(1);
    await expect(orders(page)).toContainText(order.reference);
    await expect(orders(page)).toContainText('27.00');
    await expect(orders(page)).toContainText('بانتظار التأكيد');
    await orders(page).getByRole('link').click();

    const steps = [
        ['تأكيد الطلب', 'تأكيد الطلب', 'نعم، أكّد الطلب', 'مؤكَّد'],
        ['الطلب جاهز للاستلام', 'الطلب جاهز للاستلام', 'نعم، الطلب جاهز', 'جاهز للاستلام'],
        ['إكمال الطلب', 'إكمال الطلب', 'نعم، استلمه المتجر', 'مكتمل'],
    ];
    for (const [button, title, send, status] of steps) {
        await panel(page, order).getByRole('button', { name: button, exact: true }).click();
        await question(page, title).getByRole('button', { name: send }).click();
        await expect(panel(page, order).getByText(status, { exact: true })).toBeVisible();
    }
    await expect(panel(page, order).getByRole('button', { name: 'إكمال الطلب' })).toHaveCount(0);

    await panel(page, order).getByRole('button', { name: 'إغلاق' }).click();
    await expect(page).toHaveURL(/\/supplier\/orders$/);
    await expect(orders(page)).toContainText('مكتمل');
});

test('e2e_7_rejecting_needs_a_reason', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 2 });
    await openIncomingOrders(page, supplier);
    await orders(page).getByRole('link').click();

    await panel(page, order).getByRole('button', { name: 'رفض الطلب' }).click();
    const dialog = question(page, 'رفض الطلب');
    await dialog.getByRole('button', { name: 'إرسال الرفض' }).click();
    await expect(dialog.getByLabel('سبب الرفض')).toHaveAccessibleDescription('حقل سبب الرفض مطلوب.');

    await dialog.getByLabel('سبب الرفض').fill('نفد المنتج من المخزن.');
    await dialog.getByRole('button', { name: 'إرسال الرفض' }).click();

    await expect(dialog).toHaveCount(0);
    await expect(panel(page, order).getByText('مرفوض', { exact: true })).toBeVisible();
    await expect(panel(page, order).getByRole('button', { name: 'رفض الطلب' })).toHaveCount(0);
});

test('e2e_7_going_back_sends_nothing_and_a_lost_connection_keeps_the_reason', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 2 });
    await openIncomingOrders(page, supplier);
    await orders(page).getByRole('link').click();
    const reject = panel(page, order).getByRole('button', { name: 'رفض الطلب' });
    let sent = 0;
    await page.route('**/api/supplier/orders/*/rejection', (route) => {
        sent += 1;

        return route.abort();
    });

    await reject.click();
    await question(page, 'رفض الطلب').getByRole('button', { name: 'رجوع' }).click();
    await expect(reject).toBeFocused();
    expect(sent).toBe(0);

    await reject.click();
    await question(page, 'رفض الطلب').getByLabel('سبب الرفض').fill('نفد المنتج.');
    await question(page, 'رفض الطلب').getByRole('button', { name: 'إرسال الرفض' }).click();
    await expect(question(page, 'رفض الطلب').getByText('تعذّر الاتصال بالخادم')).toBeVisible();
    await expect(question(page, 'رفض الطلب').getByLabel('سبب الرفض')).toHaveValue('نفد المنتج.');
});

test('e2e_7_a_short_stock_names_the_product', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 41, [supplier.freshener]: 1 });
    await openIncomingOrders(page, supplier);
    await orders(page).getByRole('link').click();

    await panel(page, order).getByRole('button', { name: 'تأكيد الطلب' }).click();
    await question(page, 'تأكيد الطلب').getByRole('button', { name: 'نعم، أكّد الطلب' }).click();

    const alert = panel(page, order).getByRole('alert');
    await expect(alert).toContainText('صابون سائل: المتوفر 40، والمطلوب 41.');
    await expect(alert).not.toContainText('معطر جو');
    await expect(panel(page, order).getByText('بانتظار التأكيد')).toBeVisible();
    await expect(panel(page, order).getByRole('button', { name: 'رفض الطلب' })).toBeVisible();
});

test('e2e_7_an_expired_order_is_cancelled_at_the_first_action', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 2 }, { age: 73 });
    await openIncomingOrders(page, supplier);
    await orders(page).getByRole('link').click();

    await panel(page, order).getByRole('button', { name: 'تأكيد الطلب' }).click();
    await question(page, 'تأكيد الطلب').getByRole('button', { name: 'نعم، أكّد الطلب' }).click();

    await expect(panel(page, order).getByRole('alert')).toContainText('انتهت مهلة هذا الطلب');
    await expect(panel(page, order).getByText('ملغى', { exact: true })).toBeVisible();
    await expect(panel(page, order).getByRole('button', { name: 'تأكيد الطلب' })).toHaveCount(0);
});

test('e2e_7_cards_or_a_list_newest_first', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const old = seedIncomingOrder(supplier.email, { [supplier.soap]: 1 }, { status: 'completed', age: 90 });
    const recent = seedIncomingOrder(supplier.email, { [supplier.soap]: 2 });
    await openIncomingOrders(page, supplier);

    for (const view of ['بطاقات', 'قائمة']) {
        await page.getByRole('main').getByRole('button', { name: view }).click();
        await expect(orders(page)).toHaveCount(2);
        await expect(orders(page).nth(0)).toContainText(recent.business_name);
        await expect(orders(page).nth(1)).toContainText(old.business_name);
        const overflow = await page.evaluate(
            () => globalThis.document.documentElement.scrollWidth - globalThis.innerWidth,
        );
        expect(overflow).toBeLessThanOrEqual(0);
    }

    // The choice is kept, and the open order has its own address.
    await orders(page).nth(1).getByRole('link').click();
    await page.reload();
    await expect(panel(page, old)).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('main').getByRole('button', { name: 'قائمة' })).toHaveAttribute('aria-pressed', 'true');
});

test('e2e_7_skeleton_while_the_orders_load', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    let release;
    const held = new Promise((resolve) => (release = resolve));
    await page.route('**/api/supplier/orders?*', async (route) => {
        await held;
        await route.continue();
    });
    await openIncomingOrders(page, supplier);

    await expect(page.locator('[data-skeleton="orders"]')).toBeVisible();
    release();
    await expect(page.getByText('لا توجد طلبات بعد')).toBeVisible();
    await expect(page.locator('[data-skeleton="orders"]')).toHaveCount(0);
});
