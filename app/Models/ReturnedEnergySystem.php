<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnedEnergySystem extends Model
{
    use HasFactory; 

    public function EnergySystem()
    {
        return $this->belongsTo(EnergySystem::class, 'energy_system_id', 'id');
    }

    public function ReturnedSystemReason()
    {
        return $this->belongsTo(ReturnedSystemReason::class, 'returned_system_reason_id', 'id');
    }

    public function Repository()
    {
        return $this->belongsTo(Repository::class, 'repository_id', 'id');
    }

    public function components()
    {
        return $this->hasMany(ReturnedEnergySystemComponent::class, 'returned_energy_system_id');
    }
}
