<?php

/*
 * e2e_9_* only (testing database, never served over HTTP). Prints JSON.
 * Usage: php tests/Support/e2e-notification-seed.php <command>
 *   order <store email> <supplier email>    a pending order between the two: {id, reference}
 *   stored <email> <JSON list>              notifications {type, data, age (minutes), read}, not sent live: their ids
 *   suspend <email>                         what a deactivation does: suspended, and every live connection closed
 */

use App\Domain\Notifications\Ports\LiveConnections;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\Cart;
use Tests\Support\Catalog;
use Tests\Support\Incoming;
use Tests\Support\Notices;
use Tests\Support\Products;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing')) {
    fwrite(STDERR, "e2e-notification-seed runs only with APP_ENV=testing.\n");
    exit(1);
}

[, $command, $email] = $argv;
$user = fn (string $email): int => (int) DB::table('users')->where('email', $email)->value('id');

echo json_encode(match ($command) {
    'order' => (function () use ($argv, $email, $user): array {
        $mark = bin2hex(random_bytes(4));
        $supplier = Products::supplierRow($user($argv[3]));
        $product = Cart::product($supplier, Catalog::category("منظفات {$mark}", "Cleaning {$mark}"), 'صابون سائل', '10.00');
        // An old date and a random number, so the reference never meets one that a submission test gets today.
        $reference = 'SL-20200103-'.random_int(100000, 999999);
        $id = DB::transaction(function () use ($supplier, $product, $email, $user, $reference): int {
            $id = Incoming::order($supplier, Cart::storeRow($user($email)), [$product => 2]);
            DB::table('orders')->where('id', $id)->update(['reference_number' => $reference]);

            return $id;
        });

        return ['id' => $id, 'reference' => $reference];
    })(),
    'stored' => array_map(
        fn (array $one) => Notices::stored($user($email), $one['type'], $one['data'], now()->subMinutes($one['age'] ?? 0), $one['read'] ?? false),
        json_decode($argv[3], true),
    ),
    'suspend' => (function () use ($email, $user): array {
        DB::table('users')->where('email', $email)->update(['status' => 'suspended']);
        app(LiveConnections::class)->close($user($email));

        return ['suspended' => true];
    })(),
});
