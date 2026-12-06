<?php

namespace App\Http\Controllers;

use App\Models\AgricultureHolder;
use App\Models\AgricultureWaterQuality;
use App\Models\AgricultureMonitoringSurvey;
use App\Models\AgricultureMonitoringSurveyAnswer;
use App\Exports\Agriculture\Analysis\WaterSamplingExport;
use App\Services\AgricultureSurveyService;
use App\Exports\Agriculture\Analysis\MonitoringSurveyExport;
use App\Exports\Agriculture\Analysis\Tracker\AgricultureMonitoringTrackerExport;
use App\Services\AgricultureTrackerSummaryService;

use Illuminate\Http\Request;
use DB;
use Excel;

class AgricultureAnalysisController extends Controller
{

    public function index(Request $request)
    {
        $request->validate([
            'summary_from'  => 'nullable|date_format:Y-m-d',
            'summary_to'    => 'nullable|date_format:Y-m-d' . ($request->filled('summary_from') ? '|after_or_equal:summary_from' : ''),
            'ph_min'        => 'nullable|numeric|min:0|max:14',
            'ph_max'        => 'nullable|numeric|min:0|max:14' . ($request->filled('ph_min') ? '|gte:ph_min' : ''),
            'ec_max'        => 'nullable|numeric|min:0',
            'tds_max'       => 'nullable|numeric|min:0',
            'colony_max'    => 'nullable|numeric|min:0',
            'turbidity_max' => 'nullable|numeric|min:0',
        ]);

        $trackerSummary = app(AgricultureTrackerSummaryService::class)->build(
            $request->input('summary_from'),
            $request->input('summary_to'),
            $request->only(AgricultureTrackerSummaryService::LIMIT_KEYS)
        );
            
        $holders = AgricultureHolder::where('is_archived', 0)
            ->with(['household', 'community'])->get()->sortBy(function ($holder) {
                return $holder->household?->english_name ?? '';
            });
        $communities = $holders->pluck('community')->filter()->unique('id')->sortBy('english_name');

        $regions = $holders->pluck('community.Region')
            ->filter()
            ->unique('id')
            ->sortBy('english_name')
            ->values();

        $subRegions = $holders->pluck('community.SubRegion')
            ->filter()
            ->unique('id')
            ->sortBy('english_name')
            ->values();

        $agricultureMonitoringSurveys = DB::table('agriculture_monitoring_surveys as surveys')
            ->join('agriculture_holders as holders', 'holders.id', '=', 'surveys.agriculture_holder_id')
            ->join('communities', 'holders.community_id', '=', 'communities.id')
            ->join('regions', 'communities.region_id', '=', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', '=', 'sub_regions.id')
            ->join('households', 'holders.household_id', '=', 'households.id')
            ->join('users', 'surveys.user_id', '=', 'users.id')
            ->leftJoin('agriculture_monitoring_survey_answers as answers',
                'surveys.id', '=', 'answers.agriculture_monitoring_survey_id')
            ->leftJoinSub(
                DB::table('agriculture_monitoring_surveys as duplicate_surveys')
                    ->join(
                        'agriculture_holders as duplicate_holders',
                        'duplicate_holders.id',
                        '=',
                        'duplicate_surveys.agriculture_holder_id'
                    )
                    ->select('duplicate_holders.household_id')
                    ->where('duplicate_surveys.is_archived', 0)
                    ->groupBy('duplicate_holders.household_id')
                    ->havingRaw('COUNT(DISTINCT duplicate_surveys.id) > 1'),
                'duplicate_households',
                'households.id',
                '=',
                'duplicate_households.household_id'
            )

            ->where('surveys.is_archived', 0)

            ->select(
                'surveys.question'
            )
            ->selectRaw('COUNT(DISTINCT surveys.id) as total')
            ->selectRaw('COUNT(DISTINCT surveys.user_id) as enumerators_count')
            ->selectRaw('COUNT(DISTINCT communities.id) as communities')
            ->selectRaw('COUNT(DISTINCT sub_regions.id) as sub_regions_count')
            ->selectRaw('COUNT(DISTINCT households.id) as unique_households')
            ->selectRaw('COUNT(DISTINCT duplicate_households.household_id) as duplicate_households')
            ->selectRaw("
                COUNT(DISTINCT CASE
                    WHEN surveys.answer = 'Yes' THEN surveys.id
                END) as answered_yes
            ")
            ->selectRaw("
                ROUND(
                    COUNT(DISTINCT CASE
                        WHEN surveys.answer = 'Yes' THEN surveys.id
                    END) * 100.0
                    / NULLIF(COUNT(DISTINCT surveys.id), 0),
                    0
                ) as answered_yes_percentage
            ")
            ->groupBy('surveys.question')
            ->get();

        $responsesByCommunity = DB::table('agriculture_monitoring_surveys as surveys')
            ->join('agriculture_holders as holders', 'holders.id', 'surveys.agriculture_holder_id')
            ->join('communities', 'communities.id', 'holders.community_id')
            ->join('sub_regions', 'sub_regions.id', 'communities.sub_region_id')
            ->where('surveys.is_archived', 0)
            ->select(
                'surveys.question',
                'communities.id as community_id',
                'communities.english_name as community_name',
                'sub_regions.english_name as sub_region_name'
            )
            ->selectRaw('COUNT(DISTINCT surveys.id) as total')
            ->groupBy(
                'surveys.question',
                'communities.id',
                'communities.english_name',
                'sub_regions.english_name'
            )
            ->orderByDesc('total')
            ->get()
            ->groupBy('question');

        $totalYesHouseholds = DB::table('agriculture_monitoring_surveys')
            ->where('is_archived', 0)
            ->where('answer', 'Yes')
            ->select('question')
            ->selectRaw('COUNT(DISTINCT agriculture_holder_id) as total')
            ->groupBy('question')
            ->pluck('total', 'question');

       
        $totalYesSurveys = DB::table('agriculture_monitoring_surveys')
            ->where('is_archived', 0)
            ->where('answer', 'Yes')
            ->select('question')
            ->selectRaw('COUNT(DISTINCT id) as total')
            ->groupBy('question')
            ->pluck('total', 'question');


        $reasonsByQuestion = DB::table('agriculture_monitoring_survey_answers as answers')
            ->join(
                'agriculture_monitoring_surveys as surveys',
                'surveys.id',
                '=',
                'answers.agriculture_monitoring_survey_id'
            )
            ->where('surveys.is_archived', 0)
            ->where('surveys.answer', 'Yes')
            ->select(
                'surveys.question',
                'answers.answer'
            )
            ->selectRaw('COUNT(DISTINCT surveys.id) as total')
            ->groupBy(
                'surveys.question',
                'answers.answer'
            )
            ->orderBy('surveys.question')
            ->orderByDesc('total')
            ->get()
            ->groupBy('question');


        $reasonsByQuestion = $reasonsByQuestion->map(
            function ($reasons, $question) use ($totalYesSurveys) {

                $total = $totalYesSurveys[$question] ?? 0;

                return $reasons->map(function ($reason) use ($total) {

                    $reason->percentage = $total > 0
                        ? round(($reason->total / $total) * 100)
                        : 0;

                    return $reason;
                });
            }
        );


       $submissionsOverTime = DB::table('agriculture_monitoring_surveys')
            ->where('is_archived', 0)
            ->select('question')
            ->selectRaw('DATE(submission_time) as submission_date')
            ->selectRaw('COUNT(*) as daily_total')
            ->groupBy('question')
            ->groupByRaw('DATE(submission_time)')
            ->orderBy('submission_date')
            ->get()
            ->groupBy('question');

        $submissionsOverTime = $submissionsOverTime->map(
            function ($submissions) {

                $cumulative = 0;

                return $submissions->map(function ($item) use (&$cumulative) {

                    $cumulative += $item->daily_total;

                    $item->cumulative_total = $cumulative;

                    return $item;
                });
            }
        );  

        $samplingAnalysis = app(AgricultureSamplingAnalysisController::class)
            ->data($request);

        return view('agriculture.user.analysis.index', compact('holders', 'communities', 'regions', 'subRegions', 
            'agricultureMonitoringSurveys', 'responsesByCommunity', 'submissionsOverTime',
            'reasonsByQuestion','samplingAnalysis', 'trackerSummary'
        ));
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function export(Request $request) 
    {
        $request->validate([
            'file_type' => 'required|in:monitoring_tracker,water_sampling,farmer_survey,monitoring_survey'
        ]);


        return match ($request->file_type) {

            'monitoring_tracker' =>  Excel::download(
                new AgricultureMonitoringTrackerExport($request),
                'Agriculture Monitoring Tracker_'. now()->format('Y-m-d') . '.xlsx'
            ),
            'water_sampling' => Excel::download(
                new WaterSamplingExport($request),
                'Agriculture Water Sampling_'. now()->format('Y-m-d') . '.xlsx'
            ),

            'farmer_survey' => app(AgricultureSurveyController::class)
                ->export($request, $service),

            'monitoring_survey' => Excel::download(
                new MonitoringSurveyExport($request),
                'Agriculture Monitoring Survey_'. now()->format('Y-m-d') . '.xlsx'
            )
        };
    }
}
