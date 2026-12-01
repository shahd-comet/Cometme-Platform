<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnergySystemFireExtinguisher extends Model
{

    use HasFactory; 

    protected $fillable = [
        'energy_fire_extinguisher_id',
        'energy_system_id'
    ];

    public function energySystem()
    {

        return $this->belongsTo(EnergySystem::class, 'energy_system_id');
    }


    public function model()
    {

        return $this->belongsTo(EnergyFireExtinguisher::class, 'energy_fire_extinguisher_id');
    }
}
