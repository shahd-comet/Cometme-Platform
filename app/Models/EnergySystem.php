<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnergySystem extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'energy_system_type_id', 'installation_year','serial_number'];

    /**
     * Store a recalculated total cost (the sum of the component costs).
     *
     * The list pages recalculate every system on each visit. Saving through the model
     * logged each recalculation in Employee Activities as an edit by whoever opened the
     * page, and the total_costs column keeps fewer digits than PHP computes, so the same
     * systems were "changed" again on every visit (87329.6 -> 87329.649597168).
     * A derived value is not a user edit: write it with a query (not logged) and only
     * when it really differs from what is stored.
     */
    public static function storeTotalCost(self $system, $totalCost): void
    {
        $new = round((float) $totalCost, 2);
        $old = $system->total_costs;

        if ($old !== null && $old !== '') {
            $old = (float) $old;
            // tolerance covers the column's limited precision on large totals
            if (abs($old - $new) <= max(0.01, abs($new) * 1e-5)) {
                return;
            }
        } elseif ($new == 0) {
            // empty -> 0 is not a change worth writing
            return;
        }

        static::whereKey($system->getKey())->update(['total_costs' => $new]);
        $system->setRawAttributes(array_merge($system->getAttributes(), ['total_costs' => $new]), true);
    }


    public function Community()
    {
        
        return $this->belongsTo(Community::class, 'community_id', 'id');
    }

    public function Compound()
    {
        
        return $this->belongsTo(Compound::class, 'compound_id', 'id');
    }

    public function EnergySystemType()
    {
        
        return $this->belongsTo(EnergySystemType::class, 'energy_system_type_id', 'id');
    }
 
    public function EnergySystemCycle()
    {
        
        return $this->belongsTo(EnergySystemCycle::class, 'energy_system_cycle_id', 'id');
    }
 
    public function EnergySystemStatus()
    {
        
        return $this->belongsTo(EnergySystemStatus::class, 'energy_system_status_id', 'id');
    }
 
    public function RetrievedEnergySystem()
    {
        
        return $this->belongsTo(EnergySystem::class, 'retrieved_energy_system_id', 'id');
    }

    public function batteries()
    {
        return $this->belongsToMany( 
            EnergyBattery::class, 
            'energy_system_batteries', 'energy_system_id', 'battery_type_id')
        ->withPivot('id', 'cost', 'battery_units'); 
    }

    public function pvs() {

        return $this->belongsToMany(
            EnergyPv::class, 
            'energy_system_pvs', 'energy_system_id', 'pv_type_id')
        ->withPivot('id', 'cost', 'pv_units');
    }

    public function batteryMount() {

        return $this->belongsToMany(
            EnergyBatteryMount::class, 
            'energy_system_battery_mounts', 'energy_system_id', 'energy_battery_mount_id')
        ->withPivot('id', 'cost', 'unit');
    }

    public function airConditioners() {

        return $this->belongsToMany(
            EnergyAirConditioner::class, 
            'energy_system_air_conditioners', 'energy_system_id', 'energy_air_conditioner_id')
        ->withPivot('id', 'cost', 'energy_air_conditioner_units');
    }
    
    public function bsp() {

        return $this->belongsToMany(
            EnergyBatteryStatusProcessor::class, 
            'energy_system_battery_status_processors', 'energy_system_id', 'energy_battery_status_processor_id')
        ->withPivot('id', 'cost', 'bsp_units');
    }

    public function bts() {

        return $this->belongsToMany(
            EnergyBatteryTemperatureSensor::class, 
            'energy_system_battery_temperature_sensors', 'energy_system_id', 'energy_battery_temperature_sensor_id')
        ->withPivot('id', 'cost', 'bts_units');
    }

    public function chargeController() {

        return $this->belongsToMany(
            EnergyChargeController::class, 
            'energy_system_charge_controllers', 'energy_system_id', 'energy_charge_controller_id')
        ->withPivot('id', 'cost', 'controller_units');
    }

    public function generator() {

        return $this->belongsToMany(
            EnergyGenerator::class, 
            'energy_system_generators', 'energy_system_id', 'energy_generator_id')
        ->withPivot('id', 'cost', 'generator_units');
    }

    public function inverter() {

        return $this->belongsToMany(
            EnergyInverter::class, 
            'energy_system_inverters', 'energy_system_id', 'energy_inverter_id')
        ->withPivot('id', 'cost', 'inverter_units');
    }

    public function loadRelay() {

        return $this->belongsToMany(
            EnergyLoadRelay::class, 
            'energy_system_load_relays', 'energy_system_id', 'energy_load_relay_id')
        ->withPivot('id', 'cost', 'load_relay_units');
    }

    public function mcbChargeController() {

        return $this->belongsToMany(
            EnergyMcbChargeController::class, 
            'energy_system_mcb_charge_controllers', 'energy_system_id', 'energy_mcb_charge_controller_id')
        ->withPivot('id', 'cost', 'mcb_controller_units');
    }

    public function mcbInverter() {

        return $this->belongsToMany(
            EnergyMcbInverter::class, 
            'energy_system_mcb_inverters', 'energy_system_id', 'energy_mcb_inverter_id')
        ->withPivot('id', 'cost', 'mcb_inverter_units');
    }

    public function mcbPv() {

        return $this->belongsToMany(
            EnergyMcbPv::class, 
            'energy_system_mcb_pvs', 'energy_system_id', 'energy_mcb_pv_id')
        ->withPivot('id', 'cost', 'mcb_pv_units');
    }

    public function monitoring() {

        return $this->belongsToMany(
            EnergyMonitoring::class, 
            'energy_system_monitorings', 'energy_system_id', 'energy_monitoring_id')
        ->withPivot('id', 'cost', 'monitoring_units');
    }

    public function pvMount() {

        return $this->belongsToMany(
            EnergyPvMount::class, 
            'energy_system_pv_mounts', 'energy_system_id', 'energy_pv_mount_id')
        ->withPivot('id', 'cost', 'unit');
    }

    public function relayDriver() { 

        return $this->belongsToMany(
            EnergyRelayDriver::class, 
            'energy_system_relay_drivers', 'energy_system_id', 'relay_driver_type_id')
        ->withPivot('id', 'cost', 'relay_driver_units');
    }

    public function remoteControlCenter() {
 
        return $this->belongsToMany(
            EnergyRemoteControlCenter::class, 
            'energy_system_remote_control_centers', 'energy_system_id', 'energy_remote_control_center_id')
        ->withPivot('id', 'cost', 'rcc_units');
    }

    public function windTurbine() {

        return $this->belongsToMany(
            EnergyWindTurbine::class, 
            'energy_system_wind_turbines', 'energy_system_id', 'energy_wind_turbine_id')
        ->withPivot('id', 'cost', 'turbine_units');
    }

    public function cables()
    {
        return $this->hasMany(EnergySystemCable::class, 'energy_system_id');
    }

    public function wiring() 
    {
        return $this->hasMany(EnergySystemWiringHouse::class, 'energy_system_id');
    }
    
    public function electricityRooms()
    {
        return $this->hasMany(EnergySystemElectricityRoom::class, 'energy_system_id');
    }

    public function electricityBosRooms()
    {
        return $this->hasMany(EnergySystemElectricityBosRoom::class, 'energy_system_id');
    }
    public function grid()
    {
        return $this->hasMany(EnergySystemGrid::class, 'energy_system_id');
    }
}
