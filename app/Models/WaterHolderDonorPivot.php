<?php

namespace App\Models;

use App\Models\Concerns\TracksWaterLinkActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class WaterHolderDonorPivot extends Pivot
{
    use HasFactory, TracksWaterLinkActivity;

    protected $table = 'all_water_holder_donors';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
