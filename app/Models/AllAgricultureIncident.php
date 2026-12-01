<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllAgricultureIncident extends Model
{
    protected $fillable = [
        'all_incident_id',
        'agriculture_holder_id',
        'agriculture_system_id',
    ];
}
