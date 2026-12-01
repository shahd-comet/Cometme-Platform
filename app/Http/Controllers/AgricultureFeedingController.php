<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AgricultureFeedMixtureNutrition;
use App\Models\AgricultureHolder;
use App\Models\AnimalType;
use App\Models\FeedItem;
use App\Models\AmountUnit;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\FeedingImport;
use App\Models\AgricultureFeedMixture;

class AgricultureFeedingController extends Controller
{
  public function index()
  {
    //
  }

  public function store(Request $request, $holderId)
{
    $mixture = AgricultureFeedMixture::create([
        'agriculture_holder_id' => $holderId,
        'total_feed' => $request->input('total_feed'),
        'total_herds' => $request->input('total_herds'),
        'notes' => $request->input('mixture_notes'),
    ]);

    foreach ($request->input('animal_type_id', []) as $index => $animalTypeId) {
        if (!$animalTypeId) {
            continue;
        }

        AgricultureFeedMixtureNutrition::create([
            'agriculture_feed_mixture_id' => $mixture->id,
            'animal_type_id' => $animalTypeId,
            'animal_number' => $request->input("animal_number.$index"),
            'feed_item_id' => $request->input("feed_item_id.$index"),
            'amount_unit_id' => $request->input("amount_unit_id.$index"),
            'amount' => $request->input("amount.$index"),
            'protein' => $request->input("protein.$index"),
            'calcium' => $request->input("calcium.$index"),
            'phosphorus' => $request->input("phosphorus.$index"),
            'sodium' => $request->input("sodium.$index"),
            'notes' => $request->input("notes.$index"),
        ]);
    }

    return response()->json([
        'success' => true,
    ]);
}
 public function details($holderId)
{
    $holder = AgricultureHolder::findOrFail($holderId);

    $animalTypes = AnimalType::where('is_archived', 0)->get();
    $feedItems = FeedItem::where('is_archived', 0)->get();
    $amountUnits = AmountUnit::where('is_archived', 0)->get();

    $mixtureIds = AgricultureFeedMixture::where('agriculture_holder_id', $holderId)
        ->where('is_archived', 0)
        ->pluck('id');

    $latestIds = AgricultureFeedMixtureNutrition::selectRaw('MAX(id) as id')
        ->whereIn('agriculture_feed_mixture_id', $mixtureIds)
        ->where('is_archived', 0)
        ->groupBy('animal_type_id', 'feed_item_id')
        ->pluck('id');

    $feedings = AgricultureFeedMixtureNutrition::with([
            'animalType',
            'feedItem',
            'amountUnit',
        ])
        ->whereIn('id', $latestIds)
        ->get()
        ->groupBy('animal_type_id');


    return view(
        'agriculture.user.feeding.feeding-modal',
        compact('holder', 'animalTypes', 'feedItems', 'amountUnits', 'feedings')
    );
}
public function import(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:xlsx,xls,csv',
    ]);

    try {

        Excel::import(
            new FeedingImport,
            $request->file('file')
        );

        return back()->with(
            'message',
            'Feeding data imported successfully'
        );

    } catch (\Exception $e) {

        return back()->with(
            'error',
            'Import failed: ' . $e->getMessage()
        );
    }
    

}
  public function destroy($id)
  {
    $feeding = AgricultureFeedMixtureNutrition::findOrFail($id);

    $holderId = $feeding->agriculture_feed_mixture_id;

    $feeding->is_archived = 1;
    $feeding->save();

    return response()->json([
      'success' => true,
    ]);
  }
  public function edit($id)
  {
    $feeding = AgricultureFeedMixtureNutrition::findOrFail($id);

    return response()->json($feeding);
  }
  public function update(Request $request, $id)
  {
    $feeding = AgricultureFeedMixtureNutrition::findOrFail($id);

    $feeding->animal_type_id = $request->animal_type_id;
    $feeding->animal_number = $request->animal_number;
    $feeding->feed_item_id = $request->feed_item_id;
    $feeding->amount_unit_id = $request->amount_unit_id;
    $feeding->amount = $request->amount;
    $feeding->protein = $request->protein;
    $feeding->calcium = $request->calcium;
    $feeding->phosphorus = $request->phosphorus;
    $feeding->sodium = $request->sodium;
    $feeding->notes = $request->notes;

    $feeding->save();

    return response()->json([
      'success' => true,
    ]);
  }
}
