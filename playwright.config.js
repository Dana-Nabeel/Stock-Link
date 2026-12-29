import { randomUUID } from 'node:crypto';
import { defineConfig, devices } from '@playwright/test';

/*
 * e2e_* tests (spec NFR-7). The server runs with APP_ENV=testing on the test database, rebuilt before each run.
 * PHP's built-in server (started inside public/, as Laravel's router script expects) keeps these variables, while `artisan serve` would replace them with the .env.testing values.
 */
const port = 8123;
const baseURL = `http://127.0.0.1:${port}`;

/*
 * Live notifications (Story 9) go through a real Reverb on this machine. Its key and secret are made for each run; the
 * workers inherit them, so a seed can also talk to Reverb.
 */
const livePort = 8125;
Object.assign(process.env, {
    BROADCAST_CONNECTION: 'reverb',
    REVERB_APP_ID: 'e2e',
    REVERB_APP_KEY: process.env.REVERB_APP_KEY ?? randomUUID(),
    REVERB_APP_SECRET: process.env.REVERB_APP_SECRET ?? randomUUID(),
    REVERB_HOST: '127.0.0.1',
    REVERB_PORT: String(livePort),
    REVERB_SCHEME: 'http',
    APP_URL: baseURL,
});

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
    use: { baseURL, trace: { mode: 'retain-on-failure', screenshots: false } },
    projects: Object.entries(browsers).flatMap(([browser, device]) =>
        Object.entries(viewports).map(([size, viewport]) => ({
            name: `${browser}-${size}`,
            use: { ...device, viewport },
        })),
    ),
    webServer: [
        {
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
                QUEUE_CONNECTION: 'database', // as in production: a request never waits for a broadcast or an email
                MAIL_MAILER: 'array',
            },
        },
        {
            command: `php artisan reverb:start --host=127.0.0.1 --port=${livePort}`,
            url: `http://127.0.0.1:${livePort}/up`,
            reuseExistingServer: false,
            env: { APP_ENV: 'testing', CACHE_STORE: 'array' },
        },
        {
            // Started last, once the tables exist; it has no address to wait for.
            command: 'php artisan queue:work --sleep=0.2',
            env: { APP_ENV: 'testing', CACHE_STORE: 'array', QUEUE_CONNECTION: 'database', MAIL_MAILER: 'array' },
        },
    ],
});
