<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AmountUnit extends Model
{
    use HasFactory;
    protected $fillable = [
        'is_archived',
        'name',
    ];
}
