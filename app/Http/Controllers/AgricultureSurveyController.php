<?php

namespace App\Http\Controllers;

use App\Exports\Agriculture\Analysis\AgricultureSurveyWorkbook;
use App\Services\AgricultureSurveyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AgricultureSurveyController extends Controller
{
    public function index(Request $request, AgricultureSurveyService $service)
    {
        $filters = $this->filters($request);
        $rows = collect();
        $communities = collect();
        $serverTime = null;
        $loadError = null;

        try {
            $data = $service->fetch();
            $communities = $data['rows']->pluck('community_name')->filter()->unique()->sort()->values();
            $rows = $service->filter($data['rows'], $filters);
            $serverTime = $data['server_time'];
        } catch (Throwable $exception) {
            Log::warning('Agriculture survey API request failed.', ['exception_type' => get_class($exception)]);
            $loadError = 'Unable to load survey results. Please try again.';
        }

        $viewData = compact('rows', 'communities', 'filters', 'serverTime', 'loadError');

        if ($request->boolean('embedded')) {
            return response()->json([
                'html' => view('agriculture.survey.tab-content', $viewData)->render(),
                'rows' => $rows->values(),
            ])->header('Cache-Control', 'no-store');
        }

        return view('agriculture.survey.index', $viewData);
    }

    public function export(Request $request, AgricultureSurveyService $service)
    {
        $filters = $this->filters($request);
        try {
            $data = $service->fetch();
        } catch (Throwable $exception) {
            Log::warning('Agriculture survey export API request failed.', ['exception_type' => get_class($exception)]);
            return redirect()->route('agriculture-survey.index', $filters)
                ->with('survey_error', 'Unable to export survey results. Please try again.');
        }

        return Excel::download(new AgricultureSurveyWorkbook($service->filter($data['rows'], $filters)),
            'agriculture-surveys-'.now()->format('Y-m-d').'.xlsx');
    }

    private function filters(Request $request): array
    {
        $values = $request->validate([
            'community' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => array_merge(['nullable', 'date_format:Y-m-d'],
                $request->filled('from_date') ? ['after_or_equal:from_date'] : []),
        ]);

        return array_merge(['community' => '', 'search' => '', 'from_date' => '', 'to_date' => ''],
            array_map(fn ($value) => trim((string) $value), $values));
    }
}
