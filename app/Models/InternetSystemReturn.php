<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InternetSystemReturn extends Model
{
    use HasFactory;
    protected $fillable = [
        'is_archived',
        'return_date',
        'reason_id',
        'repository_id',
        'internet_system_id',
        'internet_system_community_id',
        'notes',
        'user_id',
        ];

        public function internetSystem()
        {
            return $this->belongsTo(InternetSystem::class);
        }
        public function internetSystemCommunity()
        {
            return $this->belongsTo(InternetSystemCommunity::class);
        }
        public function items()
        {
            return $this->hasMany(InternetSystemReturnItem::class);
        }

        public function user()
        {
            return $this->belongsTo(User::class, 'user_id');
        }
        public function repository()
        {
            return $this->belongsTo(Repository::class);
        }

        public function reason()
        {
            return $this->belongsTo(ReturnedSystemReason::class, 'reason_id');
        }


}   
