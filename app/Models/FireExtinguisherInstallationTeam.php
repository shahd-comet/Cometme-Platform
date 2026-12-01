<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FireExtinguisherInstallationTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fire_extinguisher_installation_id'
    ];

    public function FireExtinguisherInstallation()
    {

        return $this->belongsTo(FireExtinguisherInstallation::class, 'fire_extinguisher_installation_id');
    }

    public function User()
    {

        return $this->belongsTo(User::class, 'user_id');
    }
}
