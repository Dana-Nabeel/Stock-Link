import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';

/*
 * The frame on screens narrower than the sidebar: the row of links keeps its place while the account loads, so the
 * page under it does not move and a tap lands where it was aimed (found by e2e_4_view_choice_is_kept).
 */
test('e2e_4_menu_row_does_not_move_the_page', async ({ page }) => {
    const account = seedAccount('store');
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(account.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);

    let release;
    const held = new Promise((resolve) => (release = resolve));
    await page.route('**/api/me', async (route) => {
        await held;
        await route.continue();
    });
    await page.goto('/store/suppliers');
    const button = page.getByRole('button', { name: 'قائمة' });
    const links = page.getByRole('navigation', { name: 'القائمة الرئيسية' }).getByRole('link');
    await expect(button).toBeVisible();
    await page.evaluate(() => globalThis.document.fonts.ready);
    await expect(links).toHaveCount(0);
    const before = await page.getByRole('main').boundingBox();

    release();
    await expect(links).not.toHaveCount(0);
    const after = await page.getByRole('main').boundingBox();
    expect(after.y).toBe(before.y);
});
