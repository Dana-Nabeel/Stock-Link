import { expect, test } from '@playwright/test';
import { seedAccount } from './support/login-seed.js';
import { logIn } from './support/notification-seed.js';

/*
 * Story 17: the calendar of the current month in the sidebar. The page's clock is set before it opens and then runs
 * on by itself; the server keeps the real time.
 */
test.describe.configure({ timeout: 90_000 });
test.use({ viewport: { width: 1366, height: 768 } });

const LAST_DAY = '2026-12-31T09:00:00Z';
const calendar = (page, name = 'الخميس، 31 ديسمبر 2026') => page.getByRole('img', { name, exact: true });
const anyCalendar = (page) => page.locator('[data-calendar]');
const day = (page, number) => anyCalendar(page).locator(`[data-day="${number}"]`);
const title = (page) => anyCalendar(page).locator('[data-title]');
const today = (page) => anyCalendar(page).locator('[data-today]');
const largeNumber = (page) => anyCalendar(page).locator('[data-large-number]');
const logOut = (page) => page.getByRole('complementary').getByRole('button', { name: 'تسجيل الخروج', exact: true });
const middle = async (locator) => {
    const { x, width } = await locator.boundingBox();

    return x + width / 2;
};

async function open(page, role, time = LAST_DAY) {
    await page.clock.install({ time: new Date(time) });
    await logIn(page, seedAccount(role));
}

async function expectWhollyInView(page, days) {
    await expect(title(page)).toBeInViewport({ ratio: 1 });
    for (let number = 1; number <= days; number++) {
        await expect(day(page, number)).toBeInViewport({ ratio: 1 });
    }
    await expect(logOut(page)).toBeInViewport({ ratio: 1 });
    await expect(page.getByRole('complementary').getByText('ستوك لينك')).toBeInViewport({ ratio: 1 });
}

/** Counts, from the first moment on, how often a style is set on something inside the calendar. */
const recordMotion = (page) =>
    page.addInitScript(() => {
        globalThis.moves = 0;
        new globalThis.MutationObserver((changes) => {
            globalThis.moves += changes.filter(({ target }) => target.closest?.('[data-calendar]')).length;
        }).observe(globalThis.document, { subtree: true, attributes: true, attributeFilter: ['style', 'transform'] });
    });
const moves = (page) => page.evaluate(() => globalThis.moves);

for (const role of ['store', 'supplier', 'admin']) {
    test(`ac_17_1_${role}`, async ({ page }) => {
        await open(page, role);

        await expect(calendar(page)).toBeVisible();
        await expect(title(page)).toHaveText('الخميس، ديسمبر 2026');
        await expect(anyCalendar(page).locator('[data-day]')).toHaveText(
            Array.from({ length: 31 }, (_, i) => `${i + 1}`),
        );
        await expect(today(page)).toHaveText('31');
        await expect(largeNumber(page)).toHaveText('31');

        const weekdays = anyCalendar(page).locator('[data-weekday]');
        await expect(weekdays).toHaveText(['س', 'ح', 'ن', 'ث', 'ر', 'خ', 'ج']);
        expect(Math.abs((await middle(day(page, 1))) - (await middle(weekdays.nth(3))))).toBeLessThan(1);

        const lastLink = await page.getByRole('complementary').getByRole('link').last().boundingBox();
        expect((await title(page).boundingBox()).y).toBeGreaterThanOrEqual(lastLink.y + lastLink.height);
        await expectWhollyInView(page, 31);
    });
}

test.describe('on a device in another time zone', () => {
    test.use({ timezoneId: 'Pacific/Honolulu' });

    test('ac_17_2', async ({ page }) => {
        await open(page, 'store', '2026-12-31T22:00:00Z');

        await expect(calendar(page, 'الجمعة، 1 يناير 2027')).toBeVisible();
        await expect(title(page)).toHaveText('الجمعة، يناير 2027');
        await expect(today(page)).toHaveText('1');
    });
});

test('ac_17_3_while_the_page_is_open', async ({ page }) => {
    await open(page, 'store', '2026-12-31T21:50:00Z');
    await expect(calendar(page)).toBeVisible();

    await page.clock.fastForward('10:00');

    await expect(calendar(page, 'الجمعة، 1 يناير 2027')).toBeVisible();
    await expect(title(page)).toHaveText('الجمعة، يناير 2027');
    await expect(today(page)).toHaveText('1');
    await expect(largeNumber(page)).toHaveText('1');
});

test('ac_17_3_when_the_page_is_shown_again', async ({ page }) => {
    await open(page, 'store', '2026-12-30T21:50:00Z');
    await expect(calendar(page, 'الأربعاء، 30 ديسمبر 2026')).toBeVisible();

    await page.clock.setSystemTime(new Date('2026-12-30T22:05:00Z'));
    await page.evaluate(() => globalThis.document.dispatchEvent(new globalThis.Event('visibilitychange')));

    await expect(calendar(page)).toBeVisible();
    await expect(today(page)).toHaveText('31');
});

test('ac_17_4', async ({ page }) => {
    await open(page, 'store');
    await expect(calendar(page)).toBeVisible();
    expect(await middle(day(page, 1))).toBeGreaterThan(await middle(day(page, 2)));

    await page.getByRole('button', { name: 'English' }).click();

    await expect(calendar(page, 'Thursday, 31 December 2026')).toBeVisible();
    await expect(title(page)).toHaveText('Thursday, December 2026');
    await expect(anyCalendar(page).locator('[data-weekday]')).toHaveText(['S', 'S', 'M', 'T', 'W', 'T', 'F']);
    expect(await middle(day(page, 1))).toBeLessThan(await middle(day(page, 2)));
});

test('ac_17_5', async ({ page }) => {
    await open(page, 'store');
    await expect(calendar(page)).toHaveCount(1);
    expect(await calendar(page).ariaSnapshot()).toBe('- img "الخميس، 31 ديسمبر 2026"');

    await page.getByRole('complementary').getByRole('link').last().focus();
    await page.keyboard.press('Tab');

    await expect(logOut(page)).toBeFocused();
});

test('ac_17_6', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await recordMotion(page);
    await open(page, 'store');

    await expect(calendar(page)).toBeVisible();
    await expect(page.locator('[data-skeleton]')).toHaveCount(0);
    expect(await moves(page)).toBe(0);
});

for (const [width, height] of [
    [820, 1180],
    [390, 844],
]) {
    test(`ac_17_7_${width}`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await open(page, 'store');

        await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toBeVisible();
        await expect(anyCalendar(page)).toBeHidden();
        await expect(calendar(page)).toHaveCount(0);
    });
}

test('ac_17_8', async ({ page }) => {
    await recordMotion(page);
    await open(page, 'store');
    await expect(calendar(page)).toBeVisible();
    await expect.poll(() => moves(page)).toBeGreaterThan(0);
    // The motion is over when it has taken its styles away again.
    await expect(anyCalendar(page).locator('[data-enter][style*="opacity"]')).toHaveCount(0);
    await anyCalendar(page).evaluate((element) => {
        element.kept = true;
        globalThis.moves = 0;
    });

    await page.getByRole('complementary').getByRole('link', { name: 'طلباتي' }).click();
    await expect(page).toHaveURL(/\/store\/orders$/);
    await expect(page.locator('[data-skeleton]')).toHaveCount(0);

    expect(await anyCalendar(page).evaluate((element) => element.kept)).toBe(true);
    expect(await moves(page)).toBe(0);
});

test('ac_17_9', async ({ page }) => {
    await open(page, 'admin', '2026-05-01T09:00:00Z');

    await expect(calendar(page, 'الجمعة، 1 مايو 2026')).toBeVisible();
    await expect(anyCalendar(page).locator('[data-day]')).toHaveCount(31);
    await expectWhollyInView(page, 31);
});

test('e2e_17_a_short_window_keeps_log_out_in_view', async ({ page }) => {
    await page.setViewportSize({ width: 1366, height: 560 });
    await open(page, 'admin', '2026-05-01T09:00:00Z');

    await expect(anyCalendar(page)).toBeAttached();
    await expect(logOut(page)).toBeInViewport({ ratio: 1 });
    await page.getByRole('complementary').getByRole('link').last().focus();
    await page.keyboard.press('Tab');
    await expect(logOut(page)).toBeFocused();
});
