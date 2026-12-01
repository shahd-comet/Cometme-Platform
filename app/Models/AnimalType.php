<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnimalType extends Model
{
    use HasFactory;
    protected $fillable = [
        'is_archived',
        'english_name',
        'arabic_name',
    ];
}
