<?php

namespace App\Models;

use App\Models\Concerns\TracksWaterLinkActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllWaterHolderDonor extends Model
{
    use HasFactory, TracksWaterLinkActivity;

    public function Donor()
    {
        return $this->belongsTo(Donor::class, 'donor_id', 'id');
    }
}
