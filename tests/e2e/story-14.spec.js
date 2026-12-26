import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { seedRegistration } from './support/review-seed.js';

/*
 * Story 14 in the browser: the administrator opens a request from the queue, sees how to reach its owner, and approves
 * or rejects it. The rules themselves (order of checks, races, limits) are in tests/Feature/Identity.
 */
// Each test starts one or two PHP seed processes before it logs in, and the local `php -S` server (one connection at a
// time) sometimes stalls for about 16 seconds; together they can pass the default 30 seconds. The checks are unchanged.
test.describe.configure({ timeout: 60_000 });

async function logInAsAdmin(page) {
    const admin = seedAccount('admin');
    await page.goto('/login');
    await page.getByLabel('البريد الإلكتروني').fill(admin.email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill(admin.password);
    await page.getByRole('button', { name: 'تسجيل الدخول' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

test('e2e_14_open_queue_from_home', async ({ page }) => {
    const registration = seedRegistration('supplier');
    await logInAsAdmin(page);

    await page.getByRole('link', { name: 'مراجعة طلبات التسجيل' }).click();

    await expect(page).toHaveURL(/\/admin\/registrations$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('طلبات التسجيل');
    const row = page.getByRole('link', { name: new RegExp(registration.name) });
    await expect(row).toBeVisible();
    await expect(row).toContainText('مورّد');
    await expect(row).not.toContainText(registration.email);
});

test('e2e_14_approve_request', async ({ page }) => {
    const registration = seedRegistration('store');
    await logInAsAdmin(page);
    await page.goto('/admin/registrations');

    await page.getByRole('link', { name: new RegExp(registration.name) }).click();
    await expect(page).toHaveURL(new RegExp(`/admin/registrations/${registration.id}$`));
    await expect(page.getByRole('heading', { level: 2 })).toHaveText(registration.name);
    await expect(page.getByText(registration.email)).toBeVisible();

    await page.getByRole('button', { name: 'اعتماد الطلب' }).click();
    await page.getByRole('button', { name: 'تأكيد الاعتماد' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'اعتُمد الطلب' })).toBeVisible();
    await expect(page).toHaveURL(/\/admin\/registrations$/);
    await expect(page.getByRole('link', { name: new RegExp(registration.name) })).toHaveCount(0);
});

test('e2e_14_reject_request_with_reason', async ({ page }) => {
    const registration = seedRegistration('supplier');
    await logInAsAdmin(page);
    await page.goto(`/admin/registrations/${registration.id}`);

    await page.getByRole('button', { name: 'رفض الطلب' }).click();
    await page.getByRole('button', { name: 'إرسال الرفض' }).click();
    await expect(page.getByText('اكتب سبب الرفض، بما لا يزيد على 500 حرف.')).toBeVisible();
    await expect(page.getByLabel('سبب الرفض')).toHaveAttribute('aria-invalid', 'true');

    await page.getByLabel('سبب الرفض').fill('تعذّر التحقق من رقم الترخيص.');
    await expect(page.getByText('28/500')).toBeVisible();
    await page.getByRole('button', { name: 'إرسال الرفض' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'رُفض الطلب' })).toBeVisible();
    await expect(page.getByRole('link', { name: new RegExp(registration.name) })).toHaveCount(0);
});

test('e2e_14_decided_request_is_not_found', async ({ page }) => {
    await logInAsAdmin(page);
    await page.goto('/admin/registrations/999999');

    await expect(page.getByRole('alert')).toHaveText('لم يُعثر على هذا الطلب.');
    await expect(page.getByRole('button', { name: 'اعتماد الطلب' })).toHaveCount(0);
});

test('e2e_14_script_in_applicant_fields_rendered_as_text', async ({ page }) => {
    // Each browser runs this test at the same time against one database, so its name carries a unique mark.
    const script = `<img src=x onerror="window.__xss=1"><script>window.__xss=2</script> ${test.info().project.name}-${Date.now()}`;
    const registration = seedRegistration('store', script, script);
    await logInAsAdmin(page);
    await page.goto('/admin/registrations');

    const row = page.getByRole('link', { name: new RegExp(script.slice(-30)) });
    await expect(row).toBeVisible();
    await row.click();
    await expect(page).toHaveURL(new RegExp(`/admin/registrations/${registration.id}$`));
    await expect(page.getByRole('heading', { level: 2 })).toHaveText(script);

    expect(await page.evaluate(() => globalThis.__xss)).toBeUndefined();
    expect(await page.locator('main img').count()).toBe(0);
});
