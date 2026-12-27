import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-order-seed.php: a supplier's product gets a new price, stock_quantity or is_active. */
export function changeProduct(supplierEmail, name, column, value) {
    execFileSync('php', ['tests/Support/e2e-order-seed.php', supplierEmail, name, column, String(value)], {
        env: { ...process.env, APP_ENV: 'testing' },
    });
}
