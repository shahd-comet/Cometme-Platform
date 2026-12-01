<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgricultureMonitoringSurvey extends Model
{
    use HasFactory;

    public function agricultureHolder()
    {
        return $this->belongsTo(AgricultureHolder::class, 'agriculture_holder_id', 'id');
    }
}
