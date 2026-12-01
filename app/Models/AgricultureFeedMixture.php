<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgricultureFeedMixture extends Model
{
    use HasFactory;
    protected $fillable = [
        'is_archived',
        'agriculture_holder_id',
        'total_feed',
        'total_herds',
        'notes',
    ];

public function agricultureHolder()
{
    return $this->belongsTo(AgricultureHolder::class);
}


}