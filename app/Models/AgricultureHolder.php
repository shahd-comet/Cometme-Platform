<?php

namespace App\Models;

use App\Models\Concerns\TracksAgricultureActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgricultureHolder extends Model
{
    use HasFactory, TracksAgricultureActivity;

    protected $fillable = [
        'community_id',
        'household_id',
        'main_holder_id',
        'agriculture_holder_status_id',
        'confirmation_date',
        'agriculture_installation_type_id',
        'area_of_installation',
        'azolla_unit',
        'size_of_herds',
        'size_of_goat',
        'size_of_cow',
        'size_of_camel',
        'size_of_chicken',
        'agriculture_system_cycle_id',
        'requested_date',
        'completed_date',
        'area',
        'alternative_area',
        'notes',
        'qrcode_path',
        'is_archived',
        'is_main_mixer',
    ];

    protected $casts = [
        'requested_date' => 'date',
        'confirmation_date' => 'date',
        'completed_date' => 'date',
        'azolla_unit' => 'integer',
        'size_of_herds' => 'integer',
        'size_of_goat' => 'integer',
        'size_of_cow' => 'integer',
        'size_of_camel' => 'integer',
        'size_of_chicken' => 'integer',
        'is_main_mixer' => 'boolean',
        'contribution_amount' => 'integer',
    ];

    public function community()
    {
        return $this->belongsTo(Community::class, 'community_id');
    }

    public function household()
    {
        return $this->belongsTo(Household::class, 'household_id');
    }

    public function agricultureHolderStatus()
    {
        return $this->belongsTo(AgricultureHolderStatus::class, 'agriculture_holder_status_id');
    }

    public function agricultureSystemCycle()
    {
        return $this->belongsTo(AgricultureSystemCycle::class, 'agriculture_system_cycle_id');
    }

    public function agricultureHolderSystems()
    {
        return $this->hasMany(AgricultureHolderSystem::class, 'agriculture_holder_id');
    }

    public function agricultureSystems()
    {
        return $this->belongsToMany(AgricultureSystem::class, 'agriculture_holder_systems', 'agriculture_holder_id', 'agriculture_system_id');
    }

    public function agricultureSharedHolders()
    {
        return $this->hasMany(AgricultureSharedHolder::class, 'agriculture_holder_id');
    }

    public function agricultureHolderDonors()
    {
        return $this->hasMany(AgricultureHolderDonor::class, 'agriculture_holder_id');
    }

    public function waterQualities()
    {
        return $this->hasMany(AgricultureWaterQuality::class, 'agriculture_holder_id')
            ->where('is_archived', 0);
    }

    public function agricultureSystemComponentHolders()
    {
        return $this->hasMany(AgricultureSystemComponentHolder::class, 'agriculture_holder_id');
    }

    public function mainHolder()
    {
        return $this->belongsTo(Household::class, 'main_holder_id');
    }
}
