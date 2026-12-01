<?php

namespace App\Http\Controllers;

use App\Models\AgricultureHolder;
use App\Models\AgricultureWaterQuality;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\WaterQualityImport;
use App\Models\GreenHouse;

class AgricultureSamplingController extends Controller
{
    public function show($id)
    {
        $holder = AgricultureHolder::with('waterQualities')->findOrFail($id);

        return view('agriculture.user.sampling.sampling-modal', compact('holder'));
    }

    public function store(Request $request, $holderId)
    {
        foreach ($request->date ?? [] as $index => $date) {
            if (!$date) {
                continue;
            }

            AgricultureWaterQuality::create([
                'agriculture_holder_id' => $holderId,
                'date' => $date,
                'ph' => $request->ph[$index] ?? null,
                'ec' => $request->ec[$index] ?? null,
                'tds' => $request->tds[$index] ?? null,
                'turbidity' => $request->turbidity[$index] ?? null,
                'colony' => $request->colony[$index] ?? null,
            ]);
        }

        $holder = AgricultureHolder::with('waterQualities')->findOrFail($holderId);

        return view('agriculture.user.sampling.sampling-modal', compact('holder'));
    }
    public function destroy($id)
    {
        $sampling = AgricultureWaterQuality::findOrFail($id);

        $holderId = $sampling->agriculture_holder_id;

        $sampling->is_archived = 1;
        $sampling->save();
        if ($sampling->greenhouse_id !== null) {
    return $this->showGreenhouse($sampling->greenhouse_id);
}

        $holder = AgricultureHolder::with(['waterQualities' => function ($query) {
            $query->where('is_archived', 0);
        }])->findOrFail($holderId);

        return view('agriculture.user.sampling.sampling-modal', compact('holder'));
    }
    public function edit($id)
    {
        $sampling = AgricultureWaterQuality::findOrFail($id);

        return response()->json($sampling);;
    }
    public function update(Request $request, $id)
    {
        $sampling = AgricultureWaterQuality::findOrFail($id);

        $sampling->date = $request->date;
        $sampling->ph = $request->ph;
        $sampling->ec = $request->ec;
        $sampling->tds = $request->tds;
        $sampling->turbidity = $request->turbidity;
        $sampling->colony = $request->colony;

        $sampling->save();

        return response()->json($sampling);
    }

public function import(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:xlsx,xls,csv',
    ]);

    try {

        Excel::import(
            new WaterQualityImport,
            $request->file('file')
        );

        return back()->with(
            'message',
            'Water Quality imported successfully'
        );

    } catch (\Exception $e) {

        return back()->with(
            'error',
            'Import failed: ' . $e->getMessage()
        );
    }
}

//Green Houses Methods

public function showGreenhouse($greenhouseId)
{
    $greenhouse = GreenHouse::with('waterQualities')->findOrFail($greenhouseId);

    return view('agriculture.user.sampling.sampling-modal', [
        'holder' => $greenhouse,
        'samplingStoreUrl' => route('greenhouse-sampling.store', $greenhouse->id),
    ]);
}

public function storeGreenhouse(Request $request, $greenhouseId)
{
    $greenhouse = GreenHouse::findOrFail($greenhouseId);
    $validated = $request->validate([
        'date' => ['required', 'array', 'min:1'],
    ]);
    
$dates = array_filter($validated['date'], function ($date) {
    return $date !== null && $date !== '';
});

    $validated = validator(['date' => $dates], [
        'date' => ['required', 'array', 'min:1'],
        'date.*' => ['required', 'date_format:Y-m-d'],
    ])->validate();
    
    \Illuminate\Support\Facades\DB::transaction(function () use ($request, $greenhouse, $validated) {
        foreach ($validated['date'] as $index => $date) {
            $sampling = $greenhouse->waterQualities()->make([
                'date' => $date,
                'ph' => $request->input("ph.$index"),
                'ec' => $request->input("ec.$index"),
                'tds' => $request->input("tds.$index"),
                'turbidity' => $request->input("turbidity.$index"),
                'colony' => $request->input("colony.$index"),
            ]);

            $sampling->agriculture_holder_id = null;
            $sampling->is_archived = 0;
            $sampling->save();
        }
    });

    return $this->showGreenhouse($greenhouse->id);
}
}