<?php

namespace App\Http\Controllers;

use App\Models\AgricultureHolder;
use App\Models\AgricultureWaterQuality;
use Illuminate\Http\Request;

class AgricultureSamplingAnalysisController extends Controller
{
    public function index(Request $request)
    {
        $query = http_build_query($request->only(['community_id', 'holder_id', 'from_date', 'to_date', 'mode']));
        return redirect()->to(url('agriculture-analysis') . ($query !== '' ? '?' . $query : ''));
    }

    public function data(Request $request): array
    {
        $filters = $request->validate([
            'community_id' => 'nullable|integer|exists:communities,id',
            'holder_id' => 'nullable|integer|exists:agriculture_holders,id',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d' . ($request->filled('from_date') ? '|after_or_equal:from_date' : ''),
            'mode' => 'nullable|in:latest,all',
        ]);
        $mode = $filters['mode'] ?? 'latest';

        $holders = AgricultureHolder::where('is_archived', 0)
            ->with(['household', 'community'])->get()->sortBy(function ($holder) {
                return $holder->household?->english_name ?? '';
            });
        $communities = $holders->pluck('community')->filter()->unique('id')->sortBy('english_name');

        $query = AgricultureWaterQuality::where('is_archived', 0)
            ->whereHas('agricultureHolder', function ($query) use ($filters) {
                $query->where('is_archived', 0);
                if (!empty($filters['community_id'])) {
                    $query->where('community_id', $filters['community_id']);
                }
                if (!empty($filters['holder_id'])) {
                    $query->whereKey($filters['holder_id']);
                }
            })
            ->with(['agricultureHolder.household', 'agricultureHolder.community']);

        if (!empty($filters['from_date'])) {
            $query->whereDate('date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('date', '<=', $filters['to_date']);
        }

        $results = $query->orderByDesc('date')->orderByDesc('id')->get();
        if ($mode === 'latest') {
            $results = $results->unique('agriculture_holder_id')->values();
        }

        $metrics = ['ph', 'ec', 'tds', 'colony', 'turbidity'];
        $rows = $results->map(function ($result) use ($metrics) {
            $holder = $result->agricultureHolder;
            $row = [
                'id' => $result->id,
                'holder_id' => $holder->id,
                'holder' => $holder->household?->english_name ?? 'Unknown holder',
                'community_id' => $holder->community_id,
                'community' => $holder->community?->english_name ?? 'Unknown community',
                'date' => substr((string) $result->date, 0, 10),
            ];
            foreach ($metrics as $metric) {
                $value = $result->{$metric};
                $row[$metric] = is_numeric($value) ? (float) $value : null;
            }
            return $row;
        })->values();

        $groups = $rows->groupBy(function ($row) {
            return $row['community_id'] ?? 'unknown';
        })->map(function ($group) use ($metrics) {
            $averages = [];
            $counts = [];
            foreach ($metrics as $metric) {
                $values = $group->pluck($metric)->filter(fn ($value) => $value !== null);
                $averages[$metric] = $values->isEmpty() ? null : round($values->avg(), 3);
                $counts[$metric] = $values->count();
            }
            return [
                'name' => $group->first()['community'],
                'rows' => $group->values(),
                'averages' => $averages,
                'counts' => $counts,
            ];
        })->sortBy('name')->values();

        return compact('holders', 'communities', 'filters', 'mode', 'rows', 'groups');
    }
}
