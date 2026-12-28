<?php

namespace App\Console\Commands;

use App\Domain\Ordering\ExpirePendingOrders;
use Illuminate\Console\Command;

/** AC 7.13: the scheduler runs this every minute (routes/console.php). */
final class ExpireOrders extends Command
{
    protected $signature = 'stocklink:expire-orders';

    protected $description = 'Cancel orders that have been pending for 72 hours';

    public function handle(ExpirePendingOrders $expire): int
    {
        $this->info('Orders cancelled as expired: '.$expire());

        return self::SUCCESS;
    }
}
