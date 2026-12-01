<?php

namespace App\Models;

use App\Models\Concerns\TracksWaterActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GridPublicStructure extends Model
{
    use HasFactory, TracksWaterActivity;

}
