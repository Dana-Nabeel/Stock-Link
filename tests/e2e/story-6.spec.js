import { expect, test } from '@playwright/test';
import { seedSupplier } from './support/browse-seed.js';
import { seedCategory, seedProduct } from './support/catalog-seed.js';
import { seedAccount } from './support/login-seed.js';
import { changeProduct } from './support/order-seed.js';

/*
 * Story 6 in the browser: the store owner sends the cart from the summary beside it, after a confirmation, and sees
 * one order per supplier; or sees what changed in the cart. The rules (keys, notes, totals, races) are in
 * tests/Feature/Ordering. Each test logs in as a new store; seeded products have a stock of 40.
 */
test.describe.configure({ timeout: 90_000 });

const REFERENCE = /SL-\d{8}-\d{6}/;

/** A new store whose cart holds 2 × 10.00 of the first supplier and 1 × 7.00 of the second, on the cart page. */
async function openCart(page) {
    const mark = `${test.info().project.name}-${Date.now()}`;
    const category = seedCategory(`منظفات ${mark}`, `Cleaning ${mark}`);
    const suppliers = [`أ مورد الأول ${mark}`, `ب مورد الثاني ${mark}`].map((name) => ({
        ...seedSupplier(name),
        name,
    }));
    const products = [
        seedProduct(suppliers[0].email, category, 'صابون سائل', '10.00'),
        seedProduct(suppliers[1].email, category, 'معطر جو', '7.00'),
    ];

    const account = seedAccount('store');
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);

    for (const [index, quantity] of [2, 1].entries()) {
        const status = await page.evaluate(
            async ([product_id, amount]) => {
                const token = decodeURIComponent(globalThis.document.cookie.match(/XSRF-TOKEN=([^;]+)/)[1]);
                const response = await fetch('/api/cart/lines', {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token },
                    body: JSON.stringify({ product_id, quantity: amount }),
                });

                return response.status;
            },
            [products[index], quantity],
        );
        expect([200, 201]).toContain(status);
    }
    await page.goto('/store/cart');
    await expect(summary(page)).toContainText('27.00');

    return suppliers;
}

const summary = (page) => page.getByRole('region', { name: 'ملخّص الطلب' });
const dialog = (page) => page.getByRole('alertdialog', { name: 'تأكيد إرسال الطلب' });

async function send(page) {
    await summary(page).getByRole('button', { name: 'إرسال الطلب' }).click();
    await dialog(page).getByRole('button', { name: 'تأكيد الإرسال' }).click();
}

test('e2e_6_submit_creates_one_order_per_supplier', async ({ page }) => {
    const [a, b] = await openCart(page);

    // The summary stands beside the cart on a wide screen and under it on a narrow one.
    const cart = await page.getByRole('region', { name: a.name }).boundingBox();
    const panel = await summary(page).boundingBox();
    if (page.viewportSize().width >= 1024) {
        expect(panel.x + panel.width).toBeLessThanOrEqual(cart.x);
    } else {
        expect(panel.y).toBeGreaterThan(cart.y + cart.height);
    }

    await summary(page).getByRole('button', { name: 'إرسال الطلب' }).click();
    await expect(dialog(page)).toContainText('عدد الطلبات2');
    await expect(dialog(page)).toContainText('27.00');
    await dialog(page).getByRole('button', { name: 'تأكيد الإرسال' }).click();

    await expect(page.getByRole('heading', { level: 1 })).toHaveText('أُرسل طلبك');
    const orders = page.getByRole('list', { name: 'الطلبات المرسلة' }).getByRole('listitem');
    await expect(orders).toHaveCount(2);
    await expect(orders.filter({ hasText: a.name })).toContainText('20.00');
    await expect(orders.filter({ hasText: a.name })).toContainText(REFERENCE);
    await expect(orders.filter({ hasText: b.name })).toContainText('7.00');
    await expect(orders.filter({ hasText: b.name })).toContainText('بانتظار المورّد');

    await page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link', { name: /السلة/ }).click();
    await expect(page.getByText('سلتك فارغة')).toBeVisible();
});

test('e2e_6_going_back_sends_nothing', async ({ page }) => {
    await openCart(page);
    let sent = 0;
    page.on('request', (request) => (sent += request.url().endsWith('/api/orders') ? 1 : 0));

    await summary(page).getByRole('button', { name: 'إرسال الطلب' }).click();
    await dialog(page).getByRole('button', { name: 'رجوع' }).click();

    await expect(dialog(page)).toHaveCount(0);
    await page.reload();
    await expect(summary(page)).toContainText('27.00');
    expect(sent).toBe(0);
});

test('e2e_6_script_in_note_rendered_as_text', async ({ page }) => {
    await openCart(page);
    const note = '<img src=x onerror="document.title=1"><script>document.title=2</script>';
    await page.getByLabel(/^ملاحظة للموردين/).fill(note);

    await send(page);

    await expect(page.getByText(note, { exact: true })).toBeVisible();
    await expect(page.locator('main img[src="x"], main script')).toHaveCount(0);
});

test('e2e_6_changed_cart_is_shown_before_sending', async ({ page }) => {
    const [a, b] = await openCart(page);
    changeProduct(a.email, 'صابون سائل', 'price', '12.00');
    changeProduct(a.email, 'صابون سائل', 'stock_quantity', 1);
    changeProduct(b.email, 'معطر جو', 'is_active', 'false');

    await send(page);

    const notice = page.getByRole('main').getByRole('alert');
    await expect(notice).toContainText('تغيّرت سلتك، ولم يُرسل أي طلب.');
    await expect(notice).toContainText('10.00');
    await expect(notice).toContainText('12.00');
    await expect(notice).toContainText('المتوفر 1، وفي سلتك 2.');
    await expect(notice).toContainText('لم يعد متاحًا، فأُزيل من السلة.');
    await expect(page.getByRole('region', { name: b.name })).toHaveCount(0);
    await expect(summary(page)).toContainText('24.00');

    await page.getByRole('button', { name: 'إنقاص عدد وحدات صابون سائل' }).click();
    await expect(notice).not.toContainText('المتوفر 1');
    await expect(summary(page)).toContainText('12.00');
    await send(page);

    await expect(page.getByText(REFERENCE)).toHaveCount(1);
});

test('e2e_6_lost_answer_is_retried_with_the_same_key', async ({ page }) => {
    await openCart(page);
    const keys = [];
    await page.route('**/api/orders', async (route) => {
        keys.push(route.request().headers()['idempotency-key']);
        const response = await route.fetch();
        // The orders exist, but the first answer never reaches the store owner.
        await (keys.length === 1 ? route.abort() : route.fulfill({ response }));
    });

    await send(page);
    await expect(page.getByText('تعذّر الاتصال بالخادم')).toBeVisible();
    await send(page);

    await expect(page.getByText(REFERENCE)).toHaveCount(2);
    expect(keys).toHaveLength(2);
    expect(keys[1]).toBe(keys[0]);
});
