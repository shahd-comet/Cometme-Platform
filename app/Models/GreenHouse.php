<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GreenHouse extends Model
{
    protected $table = 'greenhouses';

    use HasFactory;

    protected $fillable = [
        'english_name',
        'arabic_name',
        'is_archived',
        'town_id',
        'width',
        'length',
        'height'
    ];
    
    public function town()
{
    return $this->belongsTo(\App\Models\Town::class, 'town_id', 'id');
}

public function waterQualities()
{
    return $this->hasMany(AgricultureWaterQuality::class, 'greenhouse_id')
        ->where('is_archived', 0);
}
}
