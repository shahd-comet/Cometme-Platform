<?php

namespace App\Console\Commands;

use App\Support\CommunityCounts;
use Illuminate\Console\Command;

class RecalculateCommunityCounts extends Command
{
    protected $signature = 'communities:recalculate-counts';

    protected $description = 'Recalculate number_of_household, number_of_people and camera_service of every community (not logged in Employee Activities)';

    public function handle(): int
    {
        $count = CommunityCounts::recalculateAll();
        $this->info("Checked {$count} communities.");

        return self::SUCCESS;
    }
}
