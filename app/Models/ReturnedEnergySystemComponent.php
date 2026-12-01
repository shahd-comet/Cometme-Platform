<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnedEnergySystemComponent extends Model
{
    use HasFactory;

    protected $fillable = [
        'returned_energy_system_id', 
        'component_type',
        'component_id',
        'unit_cost',
        'unit',
        'number_of_retrieved_by_us',
        'number_of_taken_by_residents',
        'number_of_damaged',
    ];

    public function returnedEnergySystem()
    {
        return $this->belongsTo(ReturnedEnergySystem::class, 'returned_energy_system_id');
    }

    public static function mapComponentDetails($components) 
    {
        $returnedSystemComponents = ReturnedEnergySystemComponent::where('returned_energy_system_id', $energySystemReturned->id)
        ->get()
        ->map(function ($component) {
            
            $componentName = '-';
            $componentName = 0;
            switch ($component->component_type) {
                case 'Battery':
                    $battery = EnergyBattery::find($component->component_id);
                    $componentName = $battery->battery_model ?? '-';
                    $componentUnit = $cc->battery_units ?? 0;
                    break;
                case 'PV':
                    $pv = EnergyPV::find($component->component_id);
                    $componentName = $pv->pv_model ?? '-';
                    $componentUnit = $cc->pv_units ?? 0;
                    break;
                case 'Charge Controller':
                    $cc = EnergyChargeController::find($component->component_id);
                    $componentName = $cc->charge_controller_model ?? '-';
                    $componentUnit = $cc->controller_units ?? 0;
                    break;
                case 'PV Mount':
                    $cc = EnergyPvMount::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->unit ?? 0;
                    break;
                case 'Battery Mount':
                    $cc = EnergyBatteryMount::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->unit ?? 0;
                    break;
                case 'Generator':
                    $cc = EnergyGenerator::find($component->component_id);
                    $componentName = $cc->generator_model ?? '-';
                    $componentUnit = $cc->generator_units ?? 0;
                    break;
                case 'Battery Temperature Sensor':
                    $cc = EnergyBatteryTemperatureSensor::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->bts_units ?? 0;
                    break;
                case 'Battery Status Processor':
                    $cc = EnergyBatteryStatusProcessor::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->bsp_units ?? 0;
                    break;
                case 'Air Conditioners':
                    $cc = EnergyAirConditioner::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->energy_air_conditioner_units ?? 0;
                    break;
                case 'Inverter':
                    $cc = EnergyInverter::find($component->component_id);
                    $componentName = $cc->inverter_model ?? '-';
                    $componentUnit = $cc->inverter_units ?? 0;
                    break;
                case 'Load Relay':
                    $cc = EnergyLoadRelay::find($component->component_id);
                    $componentName = $cc->load_relay_model ?? '-';
                    $componentUnit = $cc->load_relay_units ?? 0;
                    break;
                case 'mcb Charge Controller':
                    $cc = EnergyMcbChargeController::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->mcb_controller_units ?? 0;
                    break;
                case 'mcb Inverter':
                    $cc = EnergyMcbInverter::find($component->component_id);
                    $componentName = $cc->inverter_MCB_model ?? '-';
                    $componentUnit = $cc->mcb_inverter_units ?? 0;
                    break;
                case 'mcb PV':
                    $cc = EnergyPvMount::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->mcb_pv_units ?? 0;
                    break;
                case 'Monitoring':
                    $cc = EnergyMonitoring::find($component->component_id);
                    $componentName = $cc->monitoring_model ?? '-';
                    $componentUnit = $cc->monitoring_units ?? 0;
                    break;
                case 'Relay Driver':
                    $cc = EnergyRelayDriver::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->relay_driver_units ?? 0;
                    break;
                case 'RCC':
                    $cc = EnergyRemoteControlCenter::find($component->component_id);
                    $componentName = $cc->model ?? '-';
                    $componentUnit = $cc->rcc_units ?? 0;
                    break;
                case 'Wind Turbine':
                    $cc = EnergyWindTurbine::find($component->component_id);
                    $componentName = $cc->wind_turbine_model ?? '-';
                    $componentUnit = $cc->turbine_units ?? 0;
                    break;
            }

            return [
                'id' => $component->id,
                'component_type' => $component->component_type,
                'component_name' => $componentName,
                'total_unit' => $componentUnit,
                'unit_cost' => $component->unit_cost,
                'unit' => $component->unit,
                'number_of_retrieved_by_us' => $component->number_of_retrieved_by_us,
                'number_of_taken_by_residents' => $component->number_of_taken_by_residents,
                'number_of_damaged' => $component->number_of_damaged,
            ];
        });
    }
}
