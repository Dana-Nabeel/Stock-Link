import { expect, test } from '@playwright/test';
import { seed } from './support/seed.js';

/*
 * Slow networks: every wait shows a skeleton shaped like the content (design-system.md, "Loading states"), announced
 * once to screen readers, and the skeleton leaves when the content arrives.
 */
const slow = (ms) => (route) => setTimeout(() => route.continue(), ms);

test('e2e_13_skeleton_before_the_app_loads', async ({ page }) => {
    await page.route('**/build/assets/app-*.js', slow(2500));

    await page.goto('/register', { waitUntil: 'commit' });

    const skeleton = page.locator('[data-skeleton="app"]');
    await expect(skeleton).toBeVisible();
    await expect(skeleton).toHaveAttribute('role', 'status');
    await expect(skeleton).toHaveAttribute('aria-busy', 'true');

    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إنشاء حساب جديد');
    await expect(skeleton).toHaveCount(0);
});

test('e2e_13_skeleton_while_a_page_loads', async ({ page }) => {
    await page.route('**/build/assets/ReapplyPage-*.js', slow(4000));

    // Watch from the first byte: WebKit may fire "load" only after the delayed page file has arrived.
    await page.goto(`/reapply/${'0'.repeat(64)}`, { waitUntil: 'commit' });

    const skeleton = page.locator('[data-skeleton="page"]');
    await expect(skeleton).toBeVisible({ timeout: 10_000 });
    // The real page frame (logo, language switch) is already drawn; only the form waits for its code.
    await expect(page.getByRole('button', { name: 'English' })).toBeVisible();
    await expect(page.getByText('ستوك لينك', { exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إعادة تقديم الطلب');
    await expect(skeleton).toHaveCount(0);
});

test('e2e_13_skeleton_while_the_link_is_checked', async ({ page }) => {
    const { token } = seed('unverified');
    await page.route('**/api/email-verifications', slow(2500));

    await page.goto(`/verify-email/${token}`);

    const skeleton = page.locator('[data-skeleton="message"]');
    await expect(skeleton).toBeVisible();
    await expect(skeleton).toHaveAttribute('aria-busy', 'true');
    await expect(page.getByRole('heading', { level: 1 })).toHaveCount(0);

    await expect(page.getByRole('heading', { name: 'تم تأكيد بريدك الإلكتروني' })).toBeVisible();
    await expect(skeleton).toHaveCount(0);
});
