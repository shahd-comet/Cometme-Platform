<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireExtinguisherInstallation extends Model
{
    use HasFactory;

    protected $fillable = [
        'repository_id',
        'energy_system_id',
        'installation_date',
        'quantity',
        'notes'
    ]; 

    public function EnergySystem()
    {

        return $this->belongsTo(EnergySystem::class, 'energy_system_id');
    }

    public function EnergySystemFireExtinguisher()
    {

        return $this->belongsTo(EnergySystemFireExtinguisher::class, 'energy_system_fire_extinguisher_id');
    }

    public function Repository()
    {

        return $this->belongsTo(Repository::class, 'repository_id');
    }

    public function installationTypes()
    {
        return $this->hasMany(
            FireExtinguisherInstallationType::class,
            'fire_extinguisher_installation_id'
        );
    }

    public function installationTeam()
    {
        return $this->hasMany(
            FireExtinguisherInstallationTeam::class,
            'fire_extinguisher_installation_id'
        );
    }
}
