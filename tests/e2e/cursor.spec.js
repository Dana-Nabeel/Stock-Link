import { expect, test } from '@playwright/test';

/* design-system.md, "Components": every enabled button shows the hand cursor, whatever component drew it. */
const cursorOf = (locator) =>
    locator.evaluate((element) => element.ownerDocument.defaultView.getComputedStyle(element).cursor);

test('e2e_1_buttons_show_the_pointer_cursor', async ({ page }) => {
    await page.goto('/login');

    // Count once the login page has loaded, not while the language switch alone is drawn.
    await expect(page.getByRole('button', { name: 'تسجيل الدخول' })).toBeVisible();
    const buttons = page.getByRole('button');
    const count = await buttons.count();
    expect(count).toBeGreaterThanOrEqual(3);

    for (let i = 0; i < count; i++) {
        expect(await cursorOf(buttons.nth(i)), await buttons.nth(i).textContent()).toBe('pointer');
    }
});
