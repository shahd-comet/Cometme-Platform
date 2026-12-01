<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgricultureWaterQuality extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'agriculture_holder_id',
        'greenhouse_id',
        'date',
        'ph',
        'ec',
        'tds',
        'turbidity',
        'colony',
        'notes',
    ];
    
    public function agricultureHolder()
    {
        return $this->belongsTo(AgricultureHolder::class);
    }

    public function greenhouse()
    {
        return $this->belongsTo(Greenhouse::class);
    }
}
