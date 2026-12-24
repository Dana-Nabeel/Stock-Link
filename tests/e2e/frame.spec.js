import { expect, test } from '@playwright/test';

/*
 * The page frame (logo, language switch, side panel) is drawn once and stays while a page's code downloads and when
 * moving between pages. If it were drawn again, a click on "English" while the page arrives would be lost, and the
 * panel's entrance would play twice (design-system.md, "Motion" and "Loading states").
 */
const slow = (ms) => (route) => setTimeout(() => route.continue(), ms);
const english = (page) => page.getByRole('button', { name: 'English' });
const mark = (page) =>
    english(page).evaluate((element) => {
        element.stocklinkFrame = true;
    });
const stillMarked = (page) => english(page).evaluate((element) => element.stocklinkFrame === true);

test('e2e_1_frame_stays_while_a_page_loads', async ({ page }) => {
    await page.route('**/build/assets/RegisterPage-*.js', slow(3000));

    await page.goto('/register', { waitUntil: 'commit' });
    await expect(page.locator('[data-skeleton="page"]')).toBeVisible({ timeout: 10_000 });
    await mark(page);

    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إنشاء حساب جديد');
    expect(await stillMarked(page)).toBe(true);
});

test('e2e_1_frame_stays_between_login_and_register', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('تسجيل الدخول');
    await mark(page);

    await page.getByRole('link', { name: 'أنشئ حسابًا' }).click();

    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إنشاء حساب جديد');
    expect(await stillMarked(page)).toBe(true);
});
