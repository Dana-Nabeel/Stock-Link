import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-browse-seed.php and returns {id, email} of a supplier in the given state. */
export function seedSupplier(businessName, state = 'approved') {
    const output = execFileSync('php', ['tests/Support/e2e-browse-seed.php', businessName, state], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return JSON.parse(output);
}
