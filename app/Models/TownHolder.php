<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TownHolder extends Model
{
    use HasFactory;

    protected $fillable = [
        'comet_id',
        'english_name',
        'arabic_name',
        'phone_number',
        'has_internet',
        'has_refrigerator',
        'town_id',
        'community_id',
        'is_activist',
        'number_of_people',
        'number_of_male',
        'number_of_female',
        'number_of_adults',
        'number_of_children',
        'school_students',
        'university_students',
    ];

    protected $casts = [
        'number_of_people' => 'integer',
        'number_of_male' => 'integer',
        'number_of_female' => 'integer',
        'number_of_adults' => 'integer',
        'number_of_children' => 'integer',
        'school_students' => 'integer',
        'university_students' => 'integer',
    ];

    public function Town()
    {
        return $this->belongsTo(Town::class, 'town_id', 'id');
    }

    public function Community()
    {
        return $this->belongsTo(Community::class, 'community_id', 'id');
    }
}