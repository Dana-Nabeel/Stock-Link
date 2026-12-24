import { expect, test } from '@playwright/test';

/*
 * One type scale (design-system.md section 3): the same role has the same size everywhere, whatever classes a
 * component merges in. Sizes are in CSS pixels at the default 16px root.
 */
const fontSize = (locator) =>
    locator.evaluate((element) => element.ownerDocument.defaultView.getComputedStyle(element).fontSize);

test('e2e_13_type_scale', async ({ page }) => {
    await page.goto('/register');

    const label = await fontSize(page.locator('label[for="name"]'));
    expect(label).toBe('14px');
    expect(await fontSize(page.locator('legend'))).toBe(label);

    expect(await fontSize(page.getByLabel('الاسم الكامل'))).toBe('15px');
    expect(await fontSize(page.getByRole('heading', { level: 1 }))).toBe('26px');
    expect(await fontSize(page.getByRole('button', { name: 'إنشاء الحساب' }))).toBe('15px');
});
