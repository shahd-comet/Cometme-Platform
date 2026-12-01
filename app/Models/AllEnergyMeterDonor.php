<?php

namespace App\Models;

use App\Models\Concerns\TracksEnergyDonorActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllEnergyMeterDonor extends Model
{
    use HasFactory, TracksEnergyDonorActivity;

    public function Donor()
    {
        return $this->belongsTo(Donor::class, 'donor_id', 'id');
    }
}
