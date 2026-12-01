<?php

namespace App\Imports;

use App\Models\Community;
use App\Models\Household;
use App\Models\AgricultureHolder;
use App\Models\AgricultureFeedMixture;
use App\Models\AgricultureFeedMixtureNutrition;
use App\Models\AnimalType;
use App\Models\FeedItem;
use App\Models\AmountUnit;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class FeedingImport implements ToCollection
{
    public function collection(Collection $rows)
    {
            $expectedHeaders = [
        'community',
        'household',
        'total feed',
        'animal_type',
        'animal #',
        'feed_item',
        'amount',
        'amount_unit',
        'protein',
        'calcium',
        'phosphorus',
        'sodium',
        'notes',
    ];

    $actualHeaders = collect($rows->first())
        ->take(13)
        ->map(fn ($header) => strtolower(trim((string) $header)))
        ->values()
        ->toArray();

    if ($actualHeaders !== $expectedHeaders) {
        throw new \Exception(
            'Invalid file format. Please use the Feeding template.'
        );
    }
        $currentMixture = null;
        $currentAnimalNumber = null;

       
        foreach ($rows as $index => $row) {

            // Skip header
            if ($index === 0) {
                continue;
            }

            $communityName = trim($row[0] ?? '');
            $householdName = trim($row[1] ?? '');
            $totalFeed = $row[2] ?? null;

            $animalTypeName = trim($row[3] ?? '');
            $animalNumber = trim((string) ($row[4] ?? ''));

            if ($animalNumber !== '') {
                $currentAnimalNumber = $animalNumber;
            }
            $feedItemName = trim($row[5] ?? '');
            $amount = $row[6] ?? null;

            $amountUnitName = trim($row[7] ?? '');

            $protein = $row[8] ?? null;
            $calcium = $row[9] ?? null;
            $phosphorus = $row[10] ?? null;
            $sodium = $row[11] ?? null;
            $notes = $row[12] ?? null;

            /*
            |--------------------------------------------------------------------------
            | New Household Block
            |--------------------------------------------------------------------------
            */
            if ($householdName !== '') {

                $community = Community::where('english_name', $communityName)
                    ->first();
                $holder = AgricultureHolder::where('is_archived', 0)
                    ->whereHas('household', function ($q) use ($householdName) {
                        $q->where('english_name', $householdName);
                    })
                    ->whereHas('community', function ($q) use ($communityName) {
                        $q->where('english_name', $communityName);
                    })
                    ->latest('id')
                    ->first();


                if (!$community || !$holder) {
                    continue;
                }


                $currentMixture = AgricultureFeedMixture::create([
                    'agriculture_holder_id' => $holder->id,
                    'total_feed' => $totalFeed,
                    'total_herds' => $animalNumber,
                    'notes' => null,
                ]);
            }

            if (!$currentMixture) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Keep Animal Number for merged rows
            |--------------------------------------------------------------------------
            */
            /*
            |--------------------------------------------------------------------------
            | Skip Total Rows
            |--------------------------------------------------------------------------
            */
            if (
                $animalTypeName === '' ||
                strtolower($animalTypeName) === 'total'
            ) {
                continue;
            }

            if (
                $feedItemName === '' ||
                strtolower($feedItemName) === 'total'
            ) {
                continue;
            }
        

                // Skip rows without amount
                if ($amount === null || trim((string) $amount) === '') {
                    continue;
                }

            /*
            |--------------------------------------------------------------------------
            | Lookup IDs
            |--------------------------------------------------------------------------
            */
            $animalType = AnimalType::where('english_name', $animalTypeName)
                ->first();

            $feedItem = FeedItem::where('english_name', $feedItemName)
                ->first();

            $amountUnit = AmountUnit::where('name', $amountUnitName)
                ->first();

            if (
                !$animalType ||
                !$feedItem ||
                !$amountUnit
            ) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Save Nutrition Record
            |--------------------------------------------------------------------------
            */
            AgricultureFeedMixtureNutrition::create([
                'agriculture_feed_mixture_id' => $currentMixture->id,
                'animal_type_id' => $animalType->id,
                'animal_number' => $currentAnimalNumber,
                'feed_item_id' => $feedItem->id,
                'amount_unit_id' => $amountUnit->id,
                'amount' => $amount,
                'protein' => $protein,
                'calcium' => $calcium,
                'phosphorus' => $phosphorus,
                'sodium' => $sodium,
                'notes' => $notes,
            ]);
        }
    }
}