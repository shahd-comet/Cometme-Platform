<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class EmployeeActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'employee_name',
        'action',
        'section',
        'description',
        'subject_type',
        'subject_id',
        'subject_name',
        'old_values',
        'new_values',
        'source',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted()
    {
        static::updating(function () {
            throw new LogicException('Activity records cannot be updated.');
        });

        static::deleting(function () {
            throw new LogicException('Activity records cannot be deleted.');
        });
    }
}