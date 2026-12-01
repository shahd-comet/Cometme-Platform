<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

use App\Models\User;
use App\Models\Community;
use App\Models\Household;
use App\Models\AgricultureHolder;
use App\Models\AgricultureMonitoringSurvey;
use App\Models\AgricultureMonitoringSurveyAnswer;
use App\Imports\Agriculture\ImportAgricultureMonitoringSurvey;

use Intervention\Image\Facades\Image;
use Auth;
use DB;
use Route;
use DataTables;
use Excel;

class AgricultureMonitoringSurveyController extends Controller
{

    // This method for generating the action buttons
    private function generateActionButtons($row) 
    {
        $detailsButton = "<a type='button' class='viewMonitoringSurveyButton' data-id='".$row->id."' data-bs-toggle='modal' data-bs-target='#viewMonitoringSurveyModal' ><i class='fa-solid fa-eye text-info'></i></a>";

        return $detailsButton; 
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {	
        $communityFilter = $request->input('filter');
        $regionFilter = $request->input('second_filter');
        $subRregionFilter = $request->input('third_filter');

        if (Auth::guard('user')->user() != null) {

            if ($request->ajax()) {

                $duplicateHouseholds = DB::table('agriculture_monitoring_surveys as duplicate_surveys')
                    ->join(
                        'agriculture_holders as duplicate_holders',
                        'duplicate_holders.id',
                        '=',
                        'duplicate_surveys.agriculture_holder_id'
                    )
                    ->where('duplicate_surveys.is_archived', 0)
                    ->select('duplicate_holders.household_id')
                    ->groupBy('duplicate_holders.household_id')
                    ->havingRaw('COUNT(DISTINCT duplicate_surveys.id) > 1');

                $data = DB::table('agriculture_monitoring_surveys')
                    ->join('agriculture_holders', 'agriculture_holders.id', 'agriculture_monitoring_surveys.agriculture_holder_id')
                    ->join('communities', 'agriculture_holders.community_id', 'communities.id')
                    ->join('regions', 'communities.region_id', 'regions.id')
                    ->join('sub_regions', 'communities.sub_region_id', 'sub_regions.id')
                    ->join('households', 'agriculture_holders.household_id', 'households.id')
                    ->join('users', 'agriculture_monitoring_surveys.user_id', 'users.id')
                    ->leftJoin('agriculture_monitoring_survey_answers', 'agriculture_monitoring_surveys.id',
                        'agriculture_monitoring_survey_answers.agriculture_monitoring_survey_id')
                    ->where('agriculture_monitoring_surveys.is_archived', 0)
                    ->leftJoinSub($duplicateHouseholds, 'duplicate_households', 'households.id',
                        'duplicate_households.household_id'
                    );   

                    
                if($communityFilter != null) $data->where('communities.id', $communityFilter);
                if($regionFilter != null) $data->where('regions.id', $regionFilter);
                if($subRregionFilter != null) $data->where('sub_regions.id', $subRregionFilter);

                $search = $request->input('search.value');
                if (!empty($search)) {
                    $data->where(function ($w) use ($search) {
                        $w->where('households.english_name', 'LIKE', "%$search%")
                        ->orWhere('households.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('communities.english_name', 'LIKE', "%$search%")
                        ->orWhere('communities.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('regions.english_name', 'LIKE', "%$search%")
                        ->orWhere('regions.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('sub_regions.arabic_name', 'LIKE', "%$search%")
                        ->orWhere('sub_regions.english_name', 'LIKE', "%$search%")
                        ->orWhere('agriculture_monitoring_survey_answers.answer', 'LIKE', "%$search%")
                        ->orWhere('agriculture_monitoring_surveys.answer', 'LIKE', "%$search%");
                    });
                }

                $totalRecords = DB::table('agriculture_monitoring_surveys')
                    ->where('is_archived', 0)
                    ->count();

                $filteredRecords = (clone $data)
                    ->distinct('agriculture_monitoring_surveys.id')
                    ->count('agriculture_monitoring_surveys.id');

                $data = $data
                    ->select(
                        'households.english_name as english_name', 'agriculture_monitoring_surveys.submission_time',
                        'agriculture_monitoring_surveys.id as id', 'agriculture_monitoring_surveys.created_at as created_at', 
                        'agriculture_monitoring_surveys.updated_at as updated_at',
                        'communities.english_name as community',
                        'regions.english_name as region',
                        'sub_regions.english_name as sub_region',
                        DB::raw("'action' AS action"),
                        DB::raw("
                            CASE
                                WHEN duplicate_households.household_id IS NOT NULL
                                THEN 1
                                ELSE 0
                            END AS is_duplicate
                        ")
                    )
                    ->groupBy('agriculture_monitoring_surveys.id')
                    ->latest('agriculture_monitoring_surveys.id')
                    ->offset($request->start)
                    ->limit($request->length)
                    ->get();


                foreach ($data as $row) {

                    $row->action = $this->generateActionButtons($row); // Add the action buttons
                }

                return response()->json([
                    "draw" => $request->draw,  // DataTables draw count
                    "recordsTotal" => $totalRecords,
                    "recordsFiltered" => $filteredRecords,
                    "data" => $data
                ]); 
            }
        } else {

            return view('errors.not-found');    
        }
    }

    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    { 
        $agricultureMonitoring = AgricultureMonitoringSurvey::findOrFail($id);
        $agricultureMonitoringAnswers = AgricultureMonitoringSurveyAnswer::where("agriculture_monitoring_survey_id", $id)
            ->select("answer")
            ->get();
        $agricultureHolder = AgricultureHolder::findOrFail($agricultureMonitoring->agriculture_holder_id);
        $community = Community::findOrFail($agricultureHolder->community_id);
        $household = Household::findOrFail($agricultureHolder->household_id); 
        $user = User::where("id", $agricultureMonitoring->user_id)->first();


        $response['agricultureMonitoring'] = $agricultureMonitoring;
        $response['community'] = $community;
        $response['household'] = $household;
        $response['user'] = $user;
        $response['agricultureMonitoringAnswers'] = $agricultureMonitoringAnswers;

        return response()->json($response);
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
    {

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'excel_file.uploaded' => 'File upload failed. Check file size or php.ini.',
        ]);


        $path = $request->file('excel_file')->store('temp');

        try {
            Excel::import(new ImportAgricultureMonitoringSurvey, storage_path('app/' . $path));

            \Storage::delete($path);

            return back()->with('success', 'Excel Data imported successfully!');
        } catch (\Exception $e) {

            \Storage::delete($path);

            dd(
                $e->getMessage(),
                $e->getFile(),
                $e->getLine() 
            );
        }
    }
}