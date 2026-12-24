import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-seed.php and returns {email, token} for a link in the given state. */
export function seed(scenario) {
    const output = execFileSync('php', ['tests/Support/e2e-seed.php', scenario], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}
