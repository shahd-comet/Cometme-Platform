<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Log;
use App\Models\Community;
use App\Models\CommunityVendor;
use App\Models\User;
use App\Models\ServiceType;
use App\Models\PublicStructure;
use App\Models\Region; 
use App\Models\Town;
use App\Models\VendorUserName;
use App\Models\VendorRegion;
use App\Models\Vendor;
use App\Models\VendorService;
use App\Models\VendingHistory;
use App\Imports\ImportVendingHistory;
use App\Helpers\SequenceHelper;
use Carbon\Carbon;
use Image;
use DataTables;
use Excel;
use Auth;
use DB; 
use Route;

class VendingSummaryController extends Controller
{

    /**
     * Getting the total for different agents
     *
     * @return \Illuminate\Http\Response
     */
    public function getCounts()
    {
        $vendingHistoryCount = VendingHistory::where("is_archived", 0)->count();

        $vendorsCount = Vendor::where("is_archived", 0)->count();

        return response()->json([
            'vendingHistoryCount' => $vendingHistoryCount,
            'vendorsCount'       => $vendorsCount
        ]);
    }
    

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if (Auth::guard('user')->user() != null) {

            $vendingData = DB::table('vending_histories')
                ->where('vending_histories.is_archived', 0)
                ->join('vendor_services', 'vending_histories.vendor_service_id', 'vendor_services.id')
                ->join('service_types', 'vendor_services.service_type_id', 'service_types.id')
                ->select(
                    'service_types.service_name', 
                    'vending_histories.total_amount_due', 
                    'vending_histories.amount_collected', 
                    'vending_histories.remaining_balance'
                )
                ->get();

            $result = [];
            $total = [
                'total_amount_due' => 0,
                'amount_collected' => 0,
                'remaining_balance' => 0
            ];

            foreach ($vendingData as $row) {
                
                $service = $row->service_name;

                if (!isset($result[$service])) {
                    $result[$service] = [
                        'total_amount_due' => 0,
                        'amount_collected' => 0,
                        'remaining_balance' => 0,
                    ];
                }

                $result[$service]['total_amount_due'] += $row->total_amount_due;
                $result[$service]['amount_collected'] += $row->amount_collected;
                $result[$service]['remaining_balance'] += $row->remaining_balance;

                $total['total_amount_due'] += $row->total_amount_due;
                $total['amount_collected'] += $row->amount_collected;
                $total['remaining_balance'] += $row->remaining_balance;
            }

            $result['total'] = $total;

            $communities = Community::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $regions = Region::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get(); 
            $vendors = Vendor::where('is_archived', 0)->get();
            $vendorRegions = VendorRegion::where('is_archived', 0)->get();
            $vendorUsers = VendorUserName::all();
            $towns = Town::where('is_archived', 0)
                ->orderBy('english_name', 'ASC')
                ->get();
            $services = ServiceType::where('is_archived', 0)->where("service_name", "!=", "Camera")->get();
            $users = User::where('is_archived', 0)->get();

            return view('vendor.index', compact('communities', 'regions', 'vendorRegions', 'vendorUsers',
                'towns', 'services', 'vendors', 'users', 'result')
            );
        } else {

            return view('errors.not-found');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    { 
        $vendingHistory = new VendingHistory();
        $vendingHistory->vendor_id = $request->vendor_id;
        $vendorService = VendorService::where("vendor_id", $request->vendor_id)
            ->where("service_type_id", $request->service_type_id)
            ->first();
        $vendingHistory->vendor_service_id = $vendorService->id;
        $vendingHistory->visit_date = $request->visit_date;
        $vendingHistory->user_id = $request->user_id;
        $vendingHistory->collecting_date_from = $request->collecting_date_from;
        $vendingHistory->collecting_date_to = $request->collecting_date_to;
        $vendingHistory->total_amount_due = $request->total_amount_due;
        $vendingHistory->amount_collected = $request->amount_collected;
        $vendingHistory->remaining_balance = $request->remaining_balance;
        $vendingHistory->notes = $request->notes;
        $vendingHistory->save();

        return redirect('/vending-history')
            ->with('message', 'New Vending History Added Successfully!');
    }


    /**
     * Show the specified resource from storage.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    { 
        $town = null; 
        $community = null;
        $vendorRegion = null;
        $vendorUserName = null;
        $vendorService = null;
        $user = null;

        $vendingHistory = VendingHistory::findOrFail($id); 
        $vendorService = VendorService::findOrFail($vendingHistory->vendor_service_id);
        
        if($vendorService->vendor_user_name_id) $vendorUserName = VendorUserName::findOrFail($vendorService->vendor_user_name_id);

        $vendor = Vendor::findOrFail($vendingHistory->vendor_id); 
        $vendorRegion = VendorRegion::findOrFail($vendor->vendor_region_id);
        
        if($vendor->community_id) $community = Community::where("id", $vendor->community_id)->first();
        if($vendor->town_id) $town = Town::where("id", $vendor->town_id)->first();

        if($vendingHistory->user_id) $user = User::where("id", $vendingHistory->user_id)->first();

        $response['town'] = $town;
        $response['vendingHistory'] = $vendingHistory;
        $response['vendorService'] = $vendorService;
        $response['community'] = $community;
        $response['vendor'] = $vendor;
        $response['vendorRegion'] = $vendorRegion;
        $response['vendorUserName'] = $vendorUserName;
        $response['user'] = $user;

        return response()->json($response);
    }

    /**
     * View Edit page.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $vendingHistory = VendingHistory::findOrFail($id);

        $users = User::where('is_archived', 0)->get();

        return view('vendor.history.edit', compact('vendingHistory', 'users'));
    }

    /**
     * Update an existing resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request, int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $vendingHistory = VendingHistory::find($id);
        $vendingHistory->visit_date = $request->visit_date;
        if($request->user_id) $vendingHistory->user_id = $request->user_id;
        $vendingHistory->collecting_date_from = $request->collecting_date_from;
        $vendingHistory->collecting_date_to = $request->collecting_date_to;
        $vendingHistory->total_amount_due = $request->total_amount_due;
        $vendingHistory->amount_collected = $request->amount_collected;
        $vendingHistory->remaining_balance = $request->remaining_balance;
        $vendingHistory->notes = $request->notes;
        $vendingHistory->save();

        return redirect('/vending-history')->with('message', 'Vending Visit Record Updated Successfully!');
    }

    /**
     * Delete a resource from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function deleteVendingHistory(Request $request)
    {
        $id = $request->id;

        $vendingHistory = VendingHistory::find($id);
        if($vendingHistory) {

            $vendingHistory->is_archived = 1;
            $vendingHistory->save();

            $response['success'] = 1;
            $response['msg'] = 'Vending History Deleted successfully'; 
        } else {

            $response['success'] = 0;
            $response['msg'] = 'Invalid ID.';
        }

        return response()->json($response); 
    }

    /**
     * 
     * @return \Illuminate\Support\Collection
     */
    public function import(Request $request)
    {
        // Check if file exists in the request
        if (!$request->hasFile('excel_file')) {

            return redirect()->back()->with('error', 'No file uploaded.');
        }

        $file = $request->file('excel_file');

        // Check if the file is valid
        if (!$file->isValid()) {

            return redirect()->back()->with('error', 'File upload failed.');
        }

        // Validate extension
        $extension = $file->getClientOriginalExtension();
        $allowedExtensions = ['xlsx', 'xls', 'csv'];

        if (!in_array($extension, $allowedExtensions)) {

            return redirect()->back()->with('error', 'Invalid file format. Please upload an Excel or CSV file.');
        }

        try {

            // Clear the existing table before import

            DB::table('vending_histories')->truncate();

            // Import data
            Excel::import(new ImportVendingHistory, $file);

            return redirect()->back()->with('success', 'Vedning History Data Imported Successfully!');
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {

            // Handles row validation errors from the import

            $failures = $e->failures();
            return redirect()->back()->with('error', 'Validation failed during import: ' . $failures[0]->errors()[0]);
        } catch (\Exception $e) {

            // Handles all other exceptions
            return redirect()->back()->with('error', 'An error occurred during import: ' . $e->getMessage());
        }
    }

    /**
     * Get resources from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getServiceByVendor($vendor_id)
    {
        if (!$vendor_id) {

            $html = '<option value="">Choose One...</option>';
        } else {

            $html = '<option value="">Select...</option>';

            $services = DB::table('vendor_services')
                ->join('service_types', 'vendor_services.service_type_id', 'service_types.id')
                ->where("vendor_services.vendor_id", $vendor_id)
                ->select('service_types.id', 'service_types.service_name')
                ->get();

            foreach ($services as $service) {

                $html .= '<option value="'.$service->id.'">'.$service->service_name.'</option>';
            }
        }

        return response()->json(['html' => $html]);
    }
}