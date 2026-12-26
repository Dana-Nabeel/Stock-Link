import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-review-seed.php and returns {id, email, name, business} for a pending registration. */
export function seedRegistration(role = 'store', name, business) {
    const args = ['tests/Support/e2e-review-seed.php', role];
    if (name !== undefined) {
        args.push(name, business ?? name);
    }
    const output = execFileSync('php', args, { env: { ...process.env, APP_ENV: 'testing' }, encoding: 'utf8' });

    return JSON.parse(output);
}
