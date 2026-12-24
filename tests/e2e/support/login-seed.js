import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-login-seed.php and returns {email, password, name} for an account in the given state. */
export function seedAccount(scenario) {
    const output = execFileSync('php', ['tests/Support/e2e-login-seed.php', scenario], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}
