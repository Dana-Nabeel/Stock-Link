import { defineConfig, devices } from '@playwright/test';

/*
 * e2e_* tests (spec NFR-7). The server runs with APP_ENV=testing on the test database, rebuilt before each run.
 * PHP's built-in server (started inside public/, as Laravel's router script expects) keeps these variables, while `artisan serve` would replace them with the .env.testing values.
 */
const port = 8123;
const baseURL = `http://127.0.0.1:${port}`;

const viewports = {
    desktop: { width: 1366, height: 768 },
    tablet: { width: 820, height: 1180 },
};

const browsers = {
    chromium: devices['Desktop Chrome'],
    firefox: devices['Desktop Firefox'],
    webkit: devices['Desktop Safari'],
};

export default defineConfig({
    testDir: 'tests/e2e',
    workers: 1,
    retries: 0,
    reporter: [['list']],
    use: { baseURL, trace: 'retain-on-failure' },
    projects: Object.entries(browsers).flatMap(([browser, device]) =>
        Object.entries(viewports).map(([size, viewport]) => ({
            name: `${browser}-${size}`,
            use: { ...device, viewport },
        })),
    ),
    webServer: {
        command: `npm run build && php artisan migrate:fresh --force && cd public && php -S 127.0.0.1:${port} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
        url: `${baseURL}/up`,
        timeout: 180_000,
        reuseExistingServer: false,
        env: {
            APP_ENV: 'testing',
            APP_URL: baseURL,
            SANCTUM_STATEFUL_DOMAINS: `127.0.0.1:${port}`,
            SESSION_DRIVER: 'file',
            SESSION_SECURE_COOKIE: 'false',
            CACHE_STORE: 'array', // the 5-per-minute limit is covered by sec_13_ip_rate_limit_returns_429
            QUEUE_CONNECTION: 'sync',
            MAIL_MAILER: 'array',
            BROADCAST_CONNECTION: 'null',
        },
    },
});
