<?php

namespace App\Models;

use App\Models\Concerns\TracksEnergyDonorActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllEnergyMeterNewDonor extends Model
{
    use HasFactory, TracksEnergyDonorActivity;

    protected $fillable = ['donor_id', 'all_energy_meter_id', 'community_id'];

    public function Donor()
    {
        return $this->belongsTo(Donor::class, 'donor_id', 'id');
    }
}
