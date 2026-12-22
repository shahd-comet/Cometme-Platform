<?php

namespace App\Console\Commands;

use App\Services\CommunityStatusSync;
use Illuminate\Console\Command;

/**
 * php artisan communities:sync-status
 *
 * Sets every Active / Displaced community to the status its households say it has.
 * Run it once to correct the existing data, and optionally schedule it daily in
 * app/Console/Kernel.php:  $schedule->command('communities:sync-status')->daily();
 */
class SyncCommunityStatuses extends Command
{
    protected $signature   = 'communities:sync-status';
    protected $description = 'Set communities to Active or Displaced from the status of their households';

    public function handle(CommunityStatusSync $sync): int
    {
        $changed = $sync->syncAll();

        $this->info(count($changed) . ' communities updated.');
        foreach ($changed as $id => $status) {
            $this->line("  community #{$id} -> " . ($status === CommunityStatusSync::STATUS_ACTIVE ? 'Active' : 'Displaced'));
        }

        return self::SUCCESS;
    }
}