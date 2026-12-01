<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InternetSystemReturnItem extends Model
{
    use HasFactory;
    protected $fillable = [
        'internet_system_return_id',
        'component_id',
        'component_type',
        'system_component_pivot_id',
        'quantity',
        'units',
        'unit_cost',
        'status',
        'notes',
        'cabinet_pivot_id',
        'number_of_retrieved_by_us',
        'number_of_taken_by_residents',
        'number_of_damaged'
    ];
    
    public function return()
    {
        return $this->belongsTo(InternetSystemReturn::class, 'internet_system_return_id');
    }

    public function component()
    {
        return $this->morphTo();
    }


}
