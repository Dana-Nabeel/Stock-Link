import { execFileSync } from 'node:child_process';

/** Runs tests/Support/e2e-catalog-seed.php with the given arguments and returns the new row's id. */
function seed(...args) {
    const output = execFileSync('php', ['tests/Support/e2e-catalog-seed.php', ...args.map(String)], {
        env: { ...process.env, APP_ENV: 'testing' },
        encoding: 'utf8',
    });

    return Number(output);
}

export const seedCategory = (nameAr, nameEn, inactive = false) =>
    seed('category', nameAr, nameEn, ...(inactive ? ['inactive'] : []));

export const seedProduct = (supplierEmail, categoryId, name, price = '12.50') =>
    seed('product', supplierEmail, categoryId, name, price);
