<?php

namespace App\Exports;

use App\Models\AgricultureHolder;
use App\Models\AgricultureInstallationType;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class AgricultureHolderExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle, WithEvents
{
    protected $request;

    public function __construct($request = null)
    {
        $this->request = $request;
    }

public function collection()
{
    $community = null;

    if ($this->request) {
        if (is_array($this->request)) {
            $community = $this->request['community'] ?? null;
        } elseif (is_object($this->request)) {
            if (method_exists($this->request, 'input')) {
                $community = $this->request->input('community');
            } elseif (property_exists($this->request, 'community')) {
                $community = $this->request->community ?? null;
            }
        }

        if ($community === '') {
            $community = null;
        }
    }

    $holders = AgricultureHolder::with([
        'community',
        'household',
        'agricultureHolderStatus',
        'agricultureSystemCycle',
        'agricultureSystems',
        'agricultureHolderDonors.donor',
    ])
        ->where('is_archived', 0)
        ->when($community, function ($query, $communityId) {
            $query->where('community_id', $communityId);
        })
        ->orderBy('household_id')
        ->orderByDesc('updated_at')
        ->orderByDesc('id')
        ->get()
        ->unique('household_id')
        ->values();

    $mainReferences = $holders->where('is_main_mixer', 0)
        ->pluck('main_holder_id')
        ->filter()
        ->unique()
        ->values();

    // Current records store agriculture_holders.id in main_holder_id.
    $mainHoldersById = AgricultureHolder::with('household')
        ->whereIn('id', $mainReferences)
        ->where('is_main_mixer', 1)
        ->where('is_archived', 0)
        ->get()
        ->keyBy('id');

    // Some historical shared records store households.id instead.
    $mainHoldersByHouseholdId = AgricultureHolder::with('household')
        ->whereIn('household_id', $mainReferences)
        ->where('is_main_mixer', 1)
        ->where('is_archived', 0)
        ->orderByDesc('updated_at')
        ->orderByDesc('id')
        ->get()
        ->unique('household_id')
        ->keyBy('household_id');

    return $holders->map(function ($holder) use (
        $mainHoldersById,
        $mainHoldersByHouseholdId
    ) {
        $holder->export_holder_type = (int) $holder->is_main_mixer === 1
            ? 'Main'
            : 'Shared';

        $holder->export_main_holder_name = '';
        $holder->export_requested_date = $holder->requested_date;
        $holder->export_confirmation_date = $holder->confirmation_date;
        $holder->export_completed_date = $holder->completed_date;

        if ((int) $holder->is_main_mixer === 0 && $holder->main_holder_id) {
            $mainHolder = $mainHoldersById->get($holder->main_holder_id)
                ?? $mainHoldersByHouseholdId->get($holder->main_holder_id);
            $mainHousehold = $mainHolder ? $mainHolder->household : null;

            $holder->export_main_holder_name = $mainHousehold
                ? ($mainHousehold->english_name ?? $mainHousehold->name ?? '')
                : '';

            // Use each main-holder date only when that date is missing
            // from the shared holder's historical record.
            if ($mainHolder) {
                $holder->export_requested_date =
                    $holder->requested_date ?: $mainHolder->requested_date;

                $holder->export_confirmation_date =
                    $holder->confirmation_date ?: $mainHolder->confirmation_date;

                $holder->export_completed_date =
                    $holder->completed_date ?: $mainHolder->completed_date;
            }
        }

        return $holder;
    })->values();
}

    private function calculateMixingMachineCost($holderId)
{
    $currentSystemIds = DB::table('agriculture_holder_systems')
        ->where('agriculture_holder_id', $holderId)
        ->where('is_archived', 0)
        ->pluck('agriculture_system_id');

    if ($currentSystemIds->isEmpty()) {
        return 0;
    }

    $latestRows = DB::table(
        'agriculture_system_component_holders as asch'
    )
        ->join(
            'agriculture_system_components as ascp',
            'ascp.id',
            '=',
            'asch.agriculture_system_component_id'
        )
        ->where('asch.agriculture_holder_id', $holderId)
        ->where('asch.is_archived', 0)
        ->where('ascp.agriculture_component_model_id', 4)
        ->whereIn(
            'ascp.agriculture_system_year_id',
            $currentSystemIds
        )
        ->selectRaw('MAX(asch.id) AS latest_id')
        ->groupBy('asch.agriculture_system_component_id');

    $total = DB::table(
        'agriculture_system_component_holders as asch'
    )
        ->joinSub($latestRows, 'latest', function ($join) {
            $join->on('asch.id', '=', 'latest.latest_id');
        })
        ->selectRaw('
            SUM(
                COALESCE(asch.quantity, 0)
                *
                COALESCE(asch.unit_price, 0)
            ) AS total_cost
        ')
        ->value('total_cost');

    return round((float) ($total ?? 0), 2);
}
    public function map($item): array
    {
        $community = $item->community
            ? ($item->community->english_name ?? $item->community->name ?? '')
            : '';

        $household = $item->household
            ? ($item->household->english_name ?? $item->household->name ?? '')
            : '';

        $male = $item->household
            ? ($item->household->male
                ?? $item->household->number_of_male
                ?? $item->household->number_of_males
                ?? 0)
            : 0;

        $female = $item->household
            ? ($item->household->female
                ?? $item->household->number_of_female
                ?? $item->household->number_of_females
                ?? 0)
            : 0;

        $adults = $item->household
            ? ($item->household->adults
                ?? $item->household->number_of_adults
                ?? 0)
            : 0;

        $children = $item->household
            ? ($item->household->children
                ?? $item->household->number_of_children
                ?? 0)
            : 0;

        $phoneNumber = $item->household
            ? ($item->household->phone_number
                ?? $item->household->phone
                ?? $item->household->mobile
                ?? '')
            : '';

        $holderStatus = $item->agricultureHolderStatus
            ? ($item->agricultureHolderStatus->english_name ?? $item->agricultureHolderStatus->name ?? '')
            : '';

        $mainOrShared = $item->export_holder_type
            ?? ((int) $item->is_main_mixer === 1 ? 'Main' : 'Shared');
        $mainHolderName = $item->export_main_holder_name ?? '';
        
        $requestedDate = $item->export_requested_date
            ? $item->export_requested_date->format('Y-m-d')
            : '';

        $confirmationDate = $item->export_confirmation_date
            ? $item->export_confirmation_date->format('Y-m-d')
            : '';

        $installationDate = $item->export_completed_date
            ? $item->export_completed_date->format('Y-m-d')
            : '';

        $installationType = '';

        if (!empty($item->agriculture_installation_type_id)) {
            $type = AgricultureInstallationType::find($item->agriculture_installation_type_id);
            $installationType = $type ? ($type->english_name ?? $type->name ?? '') : '';
        }

        $systemCycle = $item->agricultureSystemCycle
            ? ($item->agricultureSystemCycle->name ?? '')
            : '';

        $agriSystems = '';

        if ($item->agricultureSystems && $item->agricultureSystems->count() > 0) {
            $agriSystems = $item->agricultureSystems
                ->pluck('name')
                ->filter()
                ->values()
                ->implode(', ');
        }

        $isCompleted = (int) $item->agriculture_holder_status_id === 4;
        $isShared = $mainOrShared === 'Shared';
        
        $systemCost = $isCompleted
            ? $this->calculateHolderSystemCost($item->id, $isShared)
            : '';
        
        $mixingMachineCost = $isCompleted && !$isShared
            ? $this->calculateMixingMachineCost($item->id)
            : ($isCompleted && $isShared ? 0 : '');
        $sizeOfHerds = $item->size_of_herds ?? '';
        $azollaUnits = $item->azolla_unit ?? '';
        $numCows = $item->size_of_cow ?? '';
        $numCamels = $item->size_of_camel ?? '';
        $numChickens = $item->size_of_chicken ?? '';

        $areaOfInstallation = $item->area_of_installation ?? '';
        $area = $item->area ?? '';
        $alternativeArea = $item->alternative_area ?? '';
        $notes = $item->notes ?? '';

        $donors = '';
        $contributionAmount = DB::table('agriculture_holder_systems')
            ->where('agriculture_holder_id', $item->id)
            ->where('is_archived', 0)
            ->selectRaw('SUM(contribution_amount) AS total')
            ->value('total');
        if ($item->agricultureHolderDonors && $item->agricultureHolderDonors->count() > 0) {
            $donors = $item->agricultureHolderDonors
                ->map(function ($d) {
                    return $d->donor ? ($d->donor->donor_name ?? '') : '';
                })
                ->filter()
                ->values()
                ->implode(', ');
        }

        return [
            $community,
            $household,
            $male,
            $female,
            $adults,
            $children,
            $phoneNumber,
            $holderStatus,
            $mainOrShared,
            $mainHolderName,
            $requestedDate,
            $confirmationDate,
            $installationDate,
            $installationType,
            $systemCycle,
            $agriSystems,
            $systemCost,
            $contributionAmount,
            $mixingMachineCost,
            $sizeOfHerds,
            $azollaUnits,
            $numCows,
            $numCamels,
            $numChickens,
            $areaOfInstallation,
            $area,
            $alternativeArea,
            $notes,
            $donors,

        ];
    }

    private function calculateHolderSystemCost($holderId, $excludeMixingMachine = false)
{
    /*
     * Get only the current systems assigned to this holder.
     */
    $currentSystemIds = DB::table('agriculture_holder_systems')
        ->where('agriculture_holder_id', $holderId)
        ->where('is_archived', 0)
        ->pluck('agriculture_system_id');

    if ($currentSystemIds->isEmpty()) {
        return 0;
    }

    /*
     * Get only the latest active holder row for each system component.
     * This prevents repeated edits/saves from being counted more than once.
     */
    $latestComponentRows = DB::table(
        'agriculture_system_component_holders as holder_components'
    )
        ->join(
            'agriculture_system_components as system_components',
            'system_components.id',
            '=',
            'holder_components.agriculture_system_component_id'
        )
        ->where('holder_components.agriculture_holder_id', $holderId)
        ->where('holder_components.is_archived', 0)
        ->when($excludeMixingMachine, function ($query) {
            $query->where(
                'system_components.agriculture_component_model_id',
                '!=',
                4
            );
        })
        ->whereIn(
            'system_components.agriculture_system_year_id',
            $currentSystemIds
        )
        ->selectRaw('
            MAX(holder_components.id) AS latest_id
        ')
        ->groupBy(
            'holder_components.agriculture_system_component_id'
        );

    $total = DB::table(
        'agriculture_system_component_holders as holder_components'
    )
        ->joinSub(
            $latestComponentRows,
            'latest_components',
            function ($join) {
                $join->on(
                    'holder_components.id',
                    '=',
                    'latest_components.latest_id'
                );
            }
        )
        ->selectRaw('
            SUM(
                COALESCE(holder_components.quantity, 0)
                *
                COALESCE(holder_components.unit_price, 0)
            ) AS total_cost
        ')
        ->value('total_cost');

    return round((float) ($total ?? 0), 2);
}

    public function headings(): array
    {
        return [
            'Community',
            'Household',
            'Male',
            'Female',
            'Adults',
            'Children',
            'Phone Number',
            'Household Status (Agriculture)',
            'Holder Type',
            'Main Holder',
            'Request Date',
            'Confirmation Date',
            'Installation Date',
            'Type of Installation',
            'System Cycle',
            'Agriculture System',
            'System Cost',
            'Contribution Amount',
            'Mixing Machine Cost',
            'Size of Herds',
            'Azolla Units',
            'Number of Cows',
            'Number of Camels',
            'Number of Chickens',
            'Which area will you build the system in?',
            'Area',
            'Alternative Area',
            'Notes',
            'Donors',
        ];
    }

    public function title(): string
    {
        return 'Agriculture Holders';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->freezePane('A2');
                $highestColumn = $sheet->getHighestColumn();
                $sheet->setAutoFilter('A1:' . $highestColumn . '1');
                $sheet->getStyle('G2:G' . $sheet->getHighestRow())
                      ->getNumberFormat()
                      ->setFormatCode('@');
            },
        ];
    }
}
