<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireExtinguisherInstallationType extends Model
{
    use HasFactory;

    protected $fillable = [
        'energy_fire_extinguisher_id',
        'fire_extinguisher_installation_id',
        'quantity'
    ];

    public function FireExtinguisherInstallation()
    {

        return $this->belongsTo(FireExtinguisherInstallation::class, 'fire_extinguisher_installation_id');
    }

    public function EnergyFireExtinguisher()
    {

        return $this->belongsTo(EnergyFireExtinguisher::class, 'energy_fire_extinguisher_id');
    }
}