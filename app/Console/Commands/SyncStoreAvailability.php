<?php

namespace App\Console\Commands;

use App\Services\StoreAvailability;
use Illuminate\Console\Command;

class SyncStoreAvailability extends Command
{
    protected $signature = 'app:sync-store-availability';

    protected $description = 'Synchronize store availability with active admin sessions.';

    public function handle(StoreAvailability $storeAvailability): int
    {
        $storeAvailability->synchronize();

        return self::SUCCESS;
    }
}
