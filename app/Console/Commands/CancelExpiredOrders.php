<?php

namespace App\Console\Commands;

use App\Services\CancelExpiredOrdersService;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Cancel pending orders older than 30 minutes and restore product stock';

    public function handle(CancelExpiredOrdersService $orders): int
    {
        $count = $orders->cancelExpired();
        $this->info("Cancelled {$count} expired order(s).");

        return self::SUCCESS;
    }
}
