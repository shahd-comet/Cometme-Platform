<?php

namespace App\Models;

use App\Support\EnergySystemComponents;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One component of an energy system upgrade. component_type says what it is;
 * for catalog types the matching *_id column points to the catalog model.
 */
class EnergySystemUpgradeItem extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'unit' => 'float',
        'cost' => 'float',
    ];

    public function upgrade()
    {
        return $this->belongsTo(EnergySystemUpgrade::class, 'energy_system_upgrade_id', 'id');
    }

    /** The catalog id of this item (null for cost-only types such as cables). */
    public function catalogId()
    {
        $c = EnergySystemComponents::get($this->component_type);

        return ($c && $c['upgrade_fk']) ? $this->{$c['upgrade_fk']} : null;
    }

    public function lineTotal(): float
    {
        return (float) $this->unit * (float) $this->cost;
    }
}
