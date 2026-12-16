<?php

namespace App\Console\Commands;

use App\Support\EnergySystemCost;
use Illuminate\Console\Command;

class RecalculateEnergySystemCosts extends Command
{
    protected $signature = 'energy:recalculate-costs';

    protected $description = 'Recalculate total_costs of every active energy system from its component costs (not logged in Employee Activities)';

    public function handle(): int
    {
        $count = EnergySystemCost::recalculateAll();
        $this->info("Checked {$count} energy systems.");

        return self::SUCCESS;
    }
}
