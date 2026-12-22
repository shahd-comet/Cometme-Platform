<?php

namespace App\Console\Commands;

use App\Support\EnergySystemFamilies;
use Illuminate\Console\Command;

class RecalculateEnergySystemFamilies extends Command
{
    protected $signature = 'energy:recalculate-families';

    protected $description = 'Recount number_of_families (and grid refrigerator units) of every active energy system (not logged in Employee Activities)';

    public function handle(): int
    {
        $count = EnergySystemFamilies::recalculateAll();
        $this->info("Checked {$count} energy systems.");

        return self::SUCCESS;
    }
}
