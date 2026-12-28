import { expect, test } from '@playwright/test';
import { openIncomingOrders, seedIncomingOrder, seedOrderedSupplier } from './support/incoming-seed.js';

/* Story 15 in the browser: the note, the lines and the total of an incoming order in the side panel. */
test.describe.configure({ timeout: 90_000 });

const mark = () => `${test.info().project.name}-${Date.now()}`;
const panel = (page, order) => page.getByRole('dialog', { name: order.business_name });
const open = (page, order) =>
    page
        .getByRole('list', { name: 'الطلبات الواردة' })
        .getByRole('link')
        .filter({ hasText: order.business_name })
        .click();

test('e2e_15_script_in_note_is_shown_as_text', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const note = '<img src=x onerror="document.title=1"><script>document.title=2</script>\nالاستلام من الباب الخلفي';
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 1 }, { note });
    await openIncomingOrders(page, supplier);
    await open(page, order);

    const text = panel(page, order).getByRole('region', { name: 'ملاحظة المتجر' }).getByRole('paragraph');
    await expect(text).toBeVisible();
    // innerText keeps the line break only when it is drawn as one.
    expect(await text.innerText()).toBe(note);
    await expect(page.locator('img[src="x"], [role=dialog] script')).toHaveCount(0);
    await expect(page).toHaveTitle('الطلبات الواردة | ستوك لينك');
});

test('e2e_15_lines_total_and_no_note', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 2, [supplier.freshener]: 3 });
    await openIncomingOrders(page, supplier);
    await open(page, order);

    await expect(panel(page, order)).toContainText(order.reference);
    const lines = panel(page, order).getByRole('list', { name: 'بنود الطلب' }).getByRole('listitem');
    await expect(lines).toHaveCount(2);
    await expect(lines.nth(0)).toContainText('صابون سائل');
    await expect(lines.nth(0)).toContainText('10.00');
    await expect(lines.nth(0)).toContainText('20.00');
    await expect(lines.nth(1)).toContainText('معطر جو');
    await expect(lines.nth(1)).toContainText('7.00');
    await expect(lines.nth(1)).toContainText('21.00');
    await expect(panel(page, order)).toContainText('41.00');
    await expect(panel(page, order).getByText('ملاحظة المتجر')).toHaveCount(0);
});

test('e2e_15_skeleton_while_the_order_loads', async ({ page }) => {
    const supplier = seedOrderedSupplier(mark());
    const order = seedIncomingOrder(supplier.email, { [supplier.soap]: 1 });
    let release;
    const held = new Promise((resolve) => (release = resolve));
    await page.route('**/api/supplier/orders/*', async (route) => {
        await held;
        await route.continue();
    });
    await openIncomingOrders(page, supplier);
    await open(page, order);

    await expect(page.locator('[data-skeleton="order"]')).toBeVisible();
    release();
    await expect(panel(page, order)).toContainText('10.00');
    await expect(page.locator('[data-skeleton="order"]')).toHaveCount(0);
});
