import { expect, test } from '@playwright/test';
import { seed } from './support/seed.js';

const unique = () => `e2e-${Date.now()}-${Math.floor(Math.random() * 1e6)}@e2e.test`;

test('e2e_13_register_store', async ({ page }) => {
    await page.goto('/register');

    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إنشاء حساب جديد');

    await page.getByRole('radio', { name: /متجر/ }).check();
    await page.getByLabel('الاسم الكامل').fill('محمد سالم');
    const email = unique();
    await page.getByLabel('البريد الإلكتروني').fill(email);
    await page.getByLabel('كلمة المرور', { exact: true }).fill('correct-horse-2');
    await page.getByLabel('تأكيد كلمة المرور').fill('correct-horse-2');
    await page.getByLabel('اسم المتجر').fill('متجر النور');
    await page.getByLabel('رقم الهاتف').fill('0590000002');
    await page.getByRole('button', { name: 'إنشاء الحساب' }).click();

    await expect(page.getByRole('heading', { name: 'تحقق من بريدك الإلكتروني' })).toBeVisible();
    await expect(page.getByText(email)).toHaveAttribute('dir', 'ltr');
});

test('e2e_13_field_errors_from_the_server', async ({ page }) => {
    await page.goto('/register');

    await page.getByRole('radio', { name: /مورّد/ }).check();
    await page.getByLabel('الاسم الكامل').fill('يوسف المجد');
    await page.getByLabel('البريد الإلكتروني').fill(unique());
    await page.getByLabel('كلمة المرور', { exact: true }).fill('short');
    await page.getByLabel('تأكيد كلمة المرور').fill('short');
    await page.getByLabel('اسم الشركة').fill('شركة المجد');
    await page.getByLabel('رقم الهاتف').fill('0590000001');
    await page.getByRole('button', { name: 'إنشاء الحساب' }).click();

    const password = page.getByLabel('كلمة المرور', { exact: true });
    const license = page.getByLabel('رقم الترخيص');
    await expect(password).toHaveAttribute('aria-invalid', 'true');
    await expect(license).toHaveAttribute('aria-invalid', 'true');
    await expect(page.getByText('يجب ألا تقل كلمة المرور عن 8 أحرف.')).toBeVisible();
    await expect(page.getByText('حقل رقم الترخيص مطلوب للمورّد.')).toBeVisible();
    await expect(page.getByLabel('الاسم الكامل')).toHaveValue('يوسف المجد');
});

test('e2e_13_english_layout', async ({ page }) => {
    await page.goto('/register');

    await page.getByRole('button', { name: 'English' }).click();

    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Create an account');
    await page.getByRole('button', { name: 'Create account' }).click();
    await expect(page.getByText('Enter the name.')).toBeVisible();

    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
});

test('e2e_13_verify_email_link', async ({ page }) => {
    const { token } = seed('unverified');

    const response = await page.goto(`/verify-email/${token}`);

    expect(response.headers()['referrer-policy']).toBe('no-referrer');
    await expect(page.getByRole('heading', { name: 'تم تأكيد بريدك الإلكتروني' })).toBeVisible();

    await page.reload();
    await expect(page.getByRole('heading', { name: 'الرابط غير صالح' })).toBeVisible();
});

test('e2e_13_reapply_link', async ({ page }) => {
    const { token } = seed('rejected');

    await page.goto(`/reapply/${token}`);

    await expect(page.getByRole('heading', { level: 1 })).toHaveText('إعادة تقديم الطلب');
    await expect(page.getByLabel('البريد الإلكتروني')).toHaveCount(0);
    await page.getByLabel('الاسم الكامل').fill('يوسف المجد');
    await page.getByLabel('كلمة المرور', { exact: true }).fill('brand-new-pass-9');
    await page.getByLabel('تأكيد كلمة المرور').fill('brand-new-pass-9');
    await page.getByLabel('اسم النشاط التجاري').fill('شركة المجد للتوزيع');
    await page.getByLabel(/رقم الترخيص/).fill('562-999-000');
    await page.getByLabel('رقم الهاتف').fill('0599999999');
    await page.getByRole('button', { name: 'إعادة تقديم الطلب' }).click();

    await expect(page.getByRole('heading', { name: 'أُرسل طلبك للمراجعة' })).toBeVisible();
});

test('e2e_13_expired_reapply_link', async ({ page }) => {
    await page.goto(`/reapply/${'0'.repeat(64)}`);

    await page.getByLabel('الاسم الكامل').fill('يوسف المجد');
    await page.getByLabel('كلمة المرور', { exact: true }).fill('brand-new-pass-9');
    await page.getByLabel('تأكيد كلمة المرور').fill('brand-new-pass-9');
    await page.getByLabel('اسم النشاط التجاري').fill('شركة المجد');
    await page.getByLabel('رقم الهاتف').fill('0599999999');
    await page.getByRole('button', { name: 'إعادة تقديم الطلب' }).click();

    await expect(page.getByRole('heading', { name: 'الرابط غير صالح' })).toBeVisible();
});
