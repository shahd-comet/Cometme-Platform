<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnergySystemUpgrade extends Model
{
    use HasFactory;

    protected $fillable = ['energy_system_id', 'year', 'date', 'description', 'notes'];

    public function energySystem()
    {
        return $this->belongsTo(EnergySystem::class, 'energy_system_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(EnergySystemUpgradeItem::class, 'energy_system_upgrade_id', 'id');
    }
}
