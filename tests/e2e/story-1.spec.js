import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';

/*
 * Story 1 in the browser: log in, the error messages, and the home page that needs a session. The API cases themselves
 * (lock timing, approval, rate limit) are in tests/Feature/Identity.
 */
const slow = (ms) => (route) => setTimeout(() => route.continue(), ms);

async function logIn(page, { email, password }) {
    await page.getByLabel('البريد الإلكتروني').fill(email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
}

const greetings = {
    supplier: 'لوحة المورّد',
    store: 'لوحة المتجر',
    admin: 'لوحة الإدارة',
};

for (const [role, area] of Object.entries(greetings)) {
    test(`e2e_1_login_each_role ${role}`, async ({ page }) => {
        const account = seedAccount(role);

        await page.goto('/login');
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('تسجيل الدخول');
        await logIn(page, account);

        await expect(page).toHaveURL(/\/home$/);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText(`مرحبًا، ${account.name}`);
        await expect(page.getByText(area, { exact: true })).toBeVisible();
    });
}

test('e2e_1_wrong_password_message', async ({ page }) => {
    const account = seedAccount('supplier');

    await page.goto('/login');
    await logIn(page, { ...account, password: `${account.password}-x` });

    await expect(page.getByRole('alert')).toHaveText('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
    await expect(page).toHaveURL(/\/login$/);
});

test('e2e_1_locked_message', async ({ page }) => {
    const account = seedAccount('locked');

    await page.goto('/login');
    await logIn(page, account);

    await expect(page.getByRole('alert')).toContainText('أُوقف تسجيل الدخول لهذا البريد مدة 15 دقيقة');
});

test('e2e_1_home_needs_login', async ({ page }) => {
    await page.goto('/home');

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('تسجيل الدخول');
});

test('e2e_1_login_and_register_link_to_each_other', async ({ page }) => {
    await page.goto('/login');
    await page.getByRole('link', { name: 'أنشئ حسابًا' }).click();
    await expect(page).toHaveURL(/\/register$/);

    await page.getByRole('link', { name: 'سجّل الدخول' }).click();
    await expect(page).toHaveURL(/\/login$/);
});

test('e2e_1_skeleton_while_logging_in', async ({ page }) => {
    const account = seedAccount('store');
    await page.route('**/api/sessions', slow(1500));
    await page.route('**/api/me', slow(2500));

    await page.goto('/login');
    await logIn(page, account);

    const button = page.getByRole('button', { name: 'جارٍ تسجيل الدخول…' });
    await expect(button).toBeDisabled();
    await expect(button).toHaveAttribute('aria-busy', 'true');

    const skeleton = page.locator('[data-skeleton="home"]');
    await expect(skeleton).toBeVisible({ timeout: 10_000 });
    await expect(skeleton).toHaveAttribute('aria-busy', 'true');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`مرحبًا، ${account.name}`);
    await expect(skeleton).toHaveCount(0);
});
