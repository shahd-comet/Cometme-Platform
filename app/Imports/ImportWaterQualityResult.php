<?php

namespace App\Imports;

use App\Models\AgricultureHolder;
use App\Models\AgricultureWaterQuality;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class WaterQualityImport implements ToCollection
{
    public function collection(Collection $rows)
    {
        
        $expectedHeaders = [
    'community',
    'household',
    'date',
    'ph',
    'ec/ms',
    'tds/ppm',
    'turbidity/ntu',
    'colony',
    'notes',
];

$actualHeaders = collect($rows->first())
    ->take(9) 
    ->map(fn ($header) => strtolower(trim((string) $header)))
    ->values()
    ->toArray();

$expectedHeaders = [
    'community',
    'household',
    'date',
    'ph',
    'ec/ms',
    'tds/ppm',
    'turbidity/ntu',
    'colony',
    'notes',
];

if ($actualHeaders !== $expectedHeaders) {
    throw new \Exception(
        'Invalid file format. Please use the Water Quality template.'
    );
}
        foreach ($rows as $index => $row) {

            if ($index === 0) {
                continue;
            }

            // skip empty rows
            if ($row->filter(fn ($value) => trim((string) $value) !== '')->isEmpty()) {
                continue;
            }

            $communityName = trim($row[0] ?? '');
            $householdName = trim($row[1] ?? '');
            $dateValue = $row[2] ?? null;

            $ph = $row[3] ?? null;
            $ec = $row[4] ?? null;
            $tds = $row[5] ?? null;
            $turbidity = $row[6] ?? null;
            $colony = $row[7] ?? null;
            $notes = $row[8] ?? null;

            if ($communityName === '' || $householdName === '') {
                continue;
            }

            $holder = AgricultureHolder::where('is_archived', 0)
                ->whereHas('household', function ($q) use ($householdName) {
                    $q->where('english_name', $householdName);
                })
                ->whereHas('community', function ($q) use ($communityName) {
                    $q->where('english_name', $communityName);
                })
                ->latest('id')
                ->first();
                
                

            if (!$holder) {
                continue;
            }

            $date = null;

            if ($dateValue) {
                if (is_numeric($dateValue)) {
                    $date = Date::excelToDateTimeObject($dateValue)->format('Y-m-d');
                } else {
                    $date = date('Y-m-d', strtotime($dateValue));
                }
            }
        
        AgricultureWaterQuality::updateOrCreate(
            [
                'agriculture_holder_id' => $holder->id,
                'date' => $date,
            ],
            [
                'ph' => $ph,
                'ec' => $ec,
                'tds' => $tds,
                'turbidity' => $turbidity,
                'colony' => $colony,
                'notes' => $notes,
            ]
        );
        }
    }
}