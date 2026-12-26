<?php

/*
 * Child process for sec_12_concurrent_create_returns_name_taken: creates a category through the real use case on its
 * own database connection and prints the outcome as JSON.
 * Usage: php tests/Support/category-child.php <administrator id> <Arabic name> <English name>
 */

use App\Domain\Catalog\CreateCategory;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $administrator, $nameAr, $nameEn] = $argv;

$result = $app->make(CreateCategory::class)((int) $administrator, $nameAr, $nameEn);

echo json_encode(['ok' => $result->ok, 'error' => $result->error?->value]);
