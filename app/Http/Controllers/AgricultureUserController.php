<?php



namespace App\Http\Controllers;



use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

use Auth;

use App\Models\User;

use App\Models\Community;

use App\Models\Household;

use App\Models\AgricultureSystem;

use App\Models\AgricultureHolderStatus;

use App\Models\AgricultureSystemCycle;

use App\Models\AgricultureHolder;

use App\Models\AgricultureHolderSystem;

use App\Models\AzollaType;

use App\Models\AgricultureHolderDonor;

use App\Models\Donor;
use App\Models\Region;
use App\Helpers\AzollaSystemCalculator;
use App\Services\RelatedChangeTracker;

use Illuminate\Support\Facades\DB;

use App\Models\AgricultureInstallationType;

use App\Exports\AgricultureHolderExport;

use App\Exports\AgricultureHolderSmartboardExport;

use App\Exports\AgricultureHolderCombinedExport;

use Maatwebsite\Excel\Facades\Excel;

use App\Models\AgricultureSystemComponent;

use App\Models\AgricultureSystemComponentHolder;

//New

use Illuminate\Support\Facades\Storage;

use BaconQrCode\Renderer\ImageRenderer;

use BaconQrCode\Writer;

use BaconQrCode\Renderer\RendererStyle\RendererStyle;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;

class AgricultureUserController extends Controller

{

    /**

     * Display a listing of the resource.

     */

    public function index(Request $request)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            // Get agriculture holders by status with related data

            $requestedHolders = AgricultureHolder::with([

                'community', 

                'household', 

                'agricultureHolderStatus', 

                'agricultureSystems.azollaType'

            ])

            ->whereHas('agricultureHolderStatus', function($query) {

                $query->where('english_name', 'Requested');

            })

            ->where('is_archived', 0)

            ->orderBy('requested_date', 'desc')

            ->get();



            $confirmedHolders = AgricultureHolder::with([

                'community', 

                'household', 

                'agricultureHolderStatus', 

                'agricultureSystems.azollaType'

            ])

            ->whereHas('agricultureHolderStatus', function($query) {

                $query->where('english_name', 'Confirmed');

            })

            ->where('is_archived', 0)



            ->orderBy('requested_date', 'desc')

            ->get();



            $progressHolders = AgricultureHolder::with([

                'community', 

                'household', 

                'agricultureHolderStatus', 

                'agricultureSystems.azollaType'

            ])

            ->whereHas('agricultureHolderStatus', function($query) {

                $query->where('english_name', 'In Progress');

                

            })

            ->where('is_archived', 0)

            ->orderBy('requested_date', 'desc')

            ->get();


            $totalMixingMachines = 0;
            $completedHolders = AgricultureHolder::with([

                'community', 

                'household', 

                'agricultureHolderStatus', 

                'agricultureSystems.azollaType'

            ])

            ->whereHas('agricultureHolderStatus', function($query) {

                $query->where('english_name', 'Completed');

            })

            ->where('is_archived', 0)

            ->orderBy('completed_date', 'desc')

            ->get();

            // Calculate total mixing machines across all non-archived holders.
            // Mixing machines are components in category id = 2.
            $holderIds = AgricultureHolder::where('is_archived', 0)->pluck('id')->toArray();

            // detect actual column names in agriculture_system_components to avoid unknown column errors
            try {
                $columns = \Schema::getColumnListing('agriculture_system_components');
            } catch (\Exception $e) {
                $columns = [];
            }

            $systemCol = null; $componentCol = null; $quantityCol = null; $archivedCol = null;
            foreach ($columns as $col) {
                $lc = strtolower($col);
                if (!$systemCol && str_contains($lc, 'system') && str_ends_with($lc, '_id')) $systemCol = $col;
                if (!$componentCol && str_contains($lc, 'component') && str_ends_with($lc, '_id')) $componentCol = $col;
                if (!$quantityCol && ($lc === 'quantity' || str_contains($lc, 'qty'))) $quantityCol = $col;
                if (!$archivedCol && ($lc === 'is_archived' || $lc === 'archived')) $archivedCol = $col;
            }

            $systemCol = $systemCol ?? 'agriculture_system_id';
            $componentCol = $componentCol ?? 'agriculture_component_id';
            $quantityCol = $quantityCol ?? 'quantity';
            $archivedCol = $archivedCol ?? 'is_archived';

            // detect component model column 
            $componentModelCol = null;
            foreach ($columns as $col) {
                $lc = strtolower($col);
                if (!$componentModelCol && str_contains($lc, 'component_model') && str_ends_with($lc, '_id')) $componentModelCol = $col;
            }

            // Count mixing machines as one per system: fetch distinct holder-system pairs
            // where the agriculture_system_components row indicates component model = 4
            $totalMixingMachines = 0;
            $mixingPerHolder = [];
            if (!empty($holderIds)) {
                try {
                    $holderPairs = [];

                    // Query 1: holder_systems joined to system_components
                    $q1 = DB::table('agriculture_holder_systems as ahs')
                        ->join('agriculture_system_components as asc', "asc.{$systemCol}", '=', 'ahs.agriculture_system_id')
                        ->whereIn('ahs.agriculture_holder_id', $holderIds)
                        ->where("asc.{$archivedCol}", 0)
                        ->distinct()
                        ->select('ahs.agriculture_holder_id as holder_id', 'ahs.agriculture_system_id as system_id');

                    if (!empty($componentModelCol)) {
                        $q1->where("asc.{$componentModelCol}", 4);
                    } else {
                        $q1->join('agriculture_components as ac', 'ac.id', '=', "asc.{$componentCol}")
                           ->where('ac.id', 4);
                    }

                    $pairs1 = $q1->get();

                        // debug log counts (only when debug enabled)
                        try {
                            if (config('app.debug')) \Log::info('mixing_query_pairs1_count: ' . count($pairs1));
                        } catch (\Throwable $e) { }

                        foreach ($pairs1 as $p) {
                            $key = $p->holder_id . '|' . $p->system_id;
                            $holderPairs[$key] = ['holder' => (int)$p->holder_id, 'system' => (int)$p->system_id];
                        }

                    // Query 2: holder-specific component entries that reference a system_component
                    $q2 = DB::table('agriculture_system_component_holders as asch')
                        ->join('agriculture_system_components as asc', 'asc.id', '=', 'asch.agriculture_system_component_id')
                        ->whereIn('asch.agriculture_holder_id', $holderIds)
                        ->where('asch.is_archived', 0)
                        ->distinct()
                        ->select('asch.agriculture_holder_id as holder_id', DB::raw("asc.{$systemCol} as system_id"));

                    if (!empty($componentModelCol)) {
                        $q2->where("asc.{$componentModelCol}", 4);
                    } else {
                        $q2->join('agriculture_components as ac', 'ac.id', '=', "asc.{$componentCol}")
                           ->where('ac.id', 4);
                    }

                    $pairs2 = $q2->get();

                        try {
                            if (config('app.debug')) \Log::info('mixing_query_pairs2_count: ' . count($pairs2));
                        } catch (\Throwable $e) { }

                        foreach ($pairs2 as $p) {
                            $key = $p->holder_id . '|' . $p->system_id;
                            $holderPairs[$key] = ['holder' => (int)$p->holder_id, 'system' => (int)$p->system_id];
                        }

                    // compute per-holder counts and total
                    $group = [];
                    foreach ($holderPairs as $key => $v) {
                        $hid = $v['holder'];
                        $group[$hid] = ($group[$hid] ?? 0) + 1;
                    }
                    $mixingPerHolder = $group;
                    $totalMixingMachines = array_sum($group);
                } catch (\Throwable $e) {
                    $mixingPerHolder = [];
                    $totalMixingMachines = 0;
                }
            }

            // Workshop attendance map for all agriculture holders.
            // Shared holders are already stored in agriculture_holders.
            $sharedPerHolder = [];
            $workshopPerHolder = [];
            try {
                foreach ($holderIds as $hid) {
                    // workshop attendance flag (household attended workshop_type_id = 6)
                    $householdId = DB::table('agriculture_holders')->where('id', $hid)->value('household_id');
                    if ($householdId) {
                        $attended = DB::table('workshop_communities')
                            ->where('workshop_type_id', 6)
                            ->where('household_id', $householdId)
                            ->exists();
                        $workshopPerHolder[$hid] = $attended ? 1 : 0;
                    } else {
                        $workshopPerHolder[$hid] = 0;
                    }
                }
            } catch (\Throwable $e) {
                $sharedPerHolder = [];
                $workshopPerHolder = [];
            }
            $mainWorkshopCount = collect($workshopPerHolder)->sum();
            $totalWorkshopCount = $mainWorkshopCount;

            // compute tab counts and summary aggregates used by the view
            $requestedCount = is_countable($requestedHolders) ? $requestedHolders->count() : 0;
            $confirmedCount = is_countable($confirmedHolders) ? $confirmedHolders->count() : 0;
            $progressCount = is_countable($progressHolders) ? $progressHolders->count() : 0;
            $completedCount = is_countable($completedHolders) ? $completedHolders->count() : 0;
            $totalCurrentMainHolders=   $progressCount + $completedCount;
            $totalMainHolders = is_countable($holderIds) ? count($holderIds) : 0;
            $communityCount = (int) \DB::table('agriculture_holders')->where('is_archived', 0)->distinct()->count('community_id');

            // Shared users are agriculture_holders where is_main_mixer = 0.
            $sharedCount = (int) DB::table('agriculture_holders')
                ->where('is_archived', 0)
                ->where('is_main_mixer', 0)
                ->count();

            // Completed azolla systems (sum of azolla units for completed holders when available)
            $totalAzolla = 0;
            try { $totalAzolla = is_countable($completedHolders) ? (int)$completedHolders->sum('azolla_unit') : 0; } catch (\Throwable $e) { $totalAzolla = 0; }

            // totalMainHolders already contains both main and shared records.
            $totalCurrentHolders = $totalMainHolders;
            $agricultureSystems = AgricultureSystem::where('is_archived', 0)->orderBy('name', 'ASC')->get();
            $regions = Region::where('is_archived', 0)->orderBy('english_name', 'ASC')->get();

            // Build the shared users table from agriculture_holders.
            try {
                $sharedHolders = AgricultureHolder::with(['household', 'community'])
                    ->where('is_archived', 0)
                    ->where('is_main_mixer', 0)
                    ->get();

                $mainHoldersById = AgricultureHolder::with('household')
                    ->whereIn(
                        'id',
                        $sharedHolders->pluck('main_holder_id')->filter()->unique()->values()
                    )
                    ->get()
                    ->keyBy('id');

                $sharedUsers = $sharedHolders->map(function ($sharedHolder) use ($mainHoldersById) {
                    $mainHolder = $mainHoldersById->get($sharedHolder->main_holder_id);

                    return (object) [
                        'id' => $sharedHolder->id,
                        'shared_name' => optional($sharedHolder->household)->english_name
                            ?? optional($sharedHolder->household)->name
                            ?? 'N/A',
                        'main_user' => optional(optional($mainHolder)->household)->english_name
                            ?? optional(optional($mainHolder)->household)->name
                            ?? 'N/A',
                        'community' => optional($sharedHolder->community)->english_name
                            ?? optional($sharedHolder->community)->name
                            ?? 'N/A',
                        'sheep' => (int) ($sharedHolder->size_of_herds ?? 0),
                        'mixing' => 0,
                    ];
                })->values();
            } catch (\Throwable $e) {
                $sharedUsers = collect();
            }

            return view('agriculture.user.index', compact(
                'requestedHolders',
                'confirmedHolders', 
                'progressHolders',
                'completedHolders',
                'totalMixingMachines',
                'mixingPerHolder',
                'sharedPerHolder',
                'workshopPerHolder',
                'regions',
                'agricultureSystems',
                'requestedCount',
                'confirmedCount',
                'progressCount',
                'completedCount',
                'sharedCount',
                'totalMainHolders',
                'communityCount',
                'totalAzolla',
                'totalCurrentHolders',
                'sharedUsers',
                'totalCurrentMainHolders'
            ));

            

        } catch (\Exception $e) {

            return back()->with('error', 'Error loading agriculture users: ' . $e->getMessage());

        }

    }



    /**

     * Determine contribution by system type (e.g. 'azolla_20') and installation type id (1=Easy,2=Medium,3=Hard).

     */

    private function determineContributionBySystemAndInstallation($systemType, $installationTypeId)

    {

        if (empty($systemType) || empty($installationTypeId)) return null;



        // installationTypeId mapping: 1 => Easy, 2 => Medium (Misuim), 3 => Hard

        $installKey = (int)$installationTypeId;



        $map = [

            // systemType => [ installId => amount ]

            'azolla_20' => [1 => 250, 2 => 300, 3 => 350],

            'azolla_50' => [1 => 300, 2 => 350, 3 => 350],

            'azolla_100' => [1 => 350, 2 => 400, 3 => 450],

        ];



        $st = strtolower($systemType);

        if (isset($map[$st]) && isset($map[$st][$installKey])) {

            return $map[$st][$installKey];

        }



        // fallback: try to infer numeric size from systemType name

        foreach (['100' => 'azolla_100', '50' => 'azolla_50', '20' => 'azolla_20'] as $num => $key) {

            if (str_contains($st, (string)$num) && isset($map[$key][$installKey])) {

                return $map[$key][$installKey];

            }

        }



        return null;

    }



    /**

     * Try to infer the primary system type assigned to a holder (returns string like 'azolla_50')

     */

    private function inferSystemTypeFromHolder(AgricultureHolder $holder)

    {

        try {

            $sys = $holder->agricultureSystems()->first();

            if (!$sys) return null;

            // try azollaType relation first

            if (method_exists($sys, 'azollaType') && $sys->azollaType) {

                $name = strtolower($sys->azollaType->name ?? '');

                if (str_contains($name, '20')) return 'azolla_20';

                if (str_contains($name, '50')) return 'azolla_50';

                if (str_contains($name, '100')) return 'azolla_100';

            }

            // fallback to system name

            $name = strtolower($sys->name ?? '');

            if (str_contains($name, '20')) return 'azolla_20';

            if (str_contains($name, '50')) return 'azolla_50';

            if (str_contains($name, '100')) return 'azolla_100';

        } catch (\Exception $e) {

            return null;

        }



        return null;

    }



    /**

     * Determine a system type key (azolla_20|azolla_50|azolla_100) from an AgricultureSystem model.

     */

    private function getSystemTypeFromSystem($system)

    {

        try {

            if (method_exists($system, 'azollaType') && $system->azollaType) {

                $name = strtolower($system->azollaType->name ?? '');

                if (str_contains($name, '20')) return 'azolla_20';

                if (str_contains($name, '50')) return 'azolla_50';

                if (str_contains($name, '100')) return 'azolla_100';

            }

            $name = strtolower($system->name ?? '');

            if (str_contains($name, '20')) return 'azolla_20';

            if (str_contains($name, '50')) return 'azolla_50';

            if (str_contains($name, '100')) return 'azolla_100';

        } catch (\Exception $e) {

            return null;

        }

        return null;

    }



    /**

     * Sum contribution amounts for all systems assigned to a holder (runtime only).

     * Returns integer total or null if cannot compute.

     */

    private function totalContributionForHolder(AgricultureHolder $holder, $installationTypeId)

    {

        try {

            $systems = $holder->agricultureSystems()->where('is_archived', 0)->get();

            if (!$systems || $systems->count() === 0) {

                return null;

            }



            $total = 0;

            $any = false;

            foreach ($systems as $sys) {

                $stype = $this->getSystemTypeFromSystem($sys);

                if (!$stype) continue;

                $amt = $this->determineContributionBySystemAndInstallation($stype, $installationTypeId);

                if ($amt !== null) {

                    $total += $amt;

                    $any = true;

                }

            }



            return $any ? $total : null;

        } catch (\Exception $e) {

            return null;

        }

    }



    /**

     * Generate and store a QR code image (SVG) for a given holder and return it.

     */

    public function qrcode(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            $holder = AgricultureHolder::findOrFail($id);



            // If QR already exists and file is present, serve it

            if (!empty($holder->qrcode_path) && Storage::disk('public')->exists($holder->qrcode_path)) {

                $fullPath = storage_path('app/public/' . $holder->qrcode_path);

                return response()->file($fullPath);

            }



            // Text encoded in QR: link to the holder show page (can be changed)

            $text = route('agriculture-user.show', $id);



            // Render SVG QR using BaconQrCode

            $renderer = new ImageRenderer(

                new RendererStyle(300),

                new SvgImageBackEnd()

            );

            $writer = new Writer($renderer);

            $svg = $writer->writeString($text);



            // Save to storage/app/public/agriculture_qrcodes/ with holder and community in filename

            $dir = 'agriculture_qrcodes';

            $holderName = $holder->household->english_name ?? ('holder_' . $holder->id);

            $communityName = $holder->community->english_name ?? ($holder->community->name ?? 'community');

            $holderSlug = $this->sanitizeFileNameComponent($holderName);

            $communitySlug = $this->sanitizeFileNameComponent($communityName);

            $filename = 'holder_' . $holderSlug . '_' . $communitySlug . '_' . $id . '_' . time() . '.svg';

            $path = $dir . '/' . $filename;

            Storage::disk('public')->put($path, $svg);



            // Persist path to model

            $holder->qrcode_path = $path;

            $holder->save();



    //         // Try to convert SVG to JPEG for easier downloading/viewing

    //         $jpegUrl = null;

    //         try {

    //             if (class_exists('\Imagick')) {

    //                 $imagick = new \Imagick();

    //                 // Read SVG from string

    //                 $imagick->readImageBlob($svg);

    //                 // Set white background for JPEG

    //                 $imagick->setImageBackgroundColor('white');

    //                 if (method_exists($imagick, 'mergeImageLayers')) {

    //                     $imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);

    //                 }

    //                 $imagick->setImageFormat('jpeg');

    //                 $imagick->setImageCompressionQuality(85);

    //                 $jpegBlob = $imagick->getImageBlob();

    //                 $jpgFilename = 'holder_' . $holderSlug . '_' . $communitySlug . '_' . $id . '_' . time() . '.jpg';

    //                 $jpgPath = $dir . '/' . $jpgFilename;

    //                 Storage::disk('public')->put($jpgPath, $jpegBlob);

    //                 $jpegUrl = Storage::url($jpgPath);

    //             }

    //         } catch (\Exception $e) {

    //             // If conversion fails, ignore and continue returning SVG

    //             $jpegUrl = null;

    //         }



    //         // If request is AJAX, return the SVG content

    //         if ($request->ajax()) {

    //             $response = ['success' => true, 'url' => Storage::url($path)];

    //             if ($jpegUrl) $response['jpeg_url'] = $jpegUrl;

    //             return response()->json($response);

    //         }



    //         // Non-AJAX: return SVG file

    //         return response($svg, 200)->header('Content-Type', 'image/svg+xml');



        } catch (\Exception $e) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Error generating QR: ' . $e->getMessage()], 500);

            }

            return back()->with('error', 'Error generating QR code: ' . $e->getMessage());

      }

    }



    /**

     * JSON endpoint for QR code - returns existing QR URL or generates and returns URL.

     * This is intended for AJAX/frontend calls to show a preview/download and to ensure

     * QR is generated only once per holder.

     */

    public function qrcodeJson(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

        }

        try {

            $holder = AgricultureHolder::findOrFail($id);



            // If QR already exists and file is present, return its public URL and an inline data URL

            if (!empty($holder->qrcode_path) && Storage::disk('public')->exists($holder->qrcode_path)) {

                $path = $holder->qrcode_path;

                $url = Storage::url($path);

                $dataUrl = null;

                try {

                    $fullPath = storage_path('app/public/' . $path);

                    $contents = file_get_contents($fullPath);

                    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

                    if ($ext === 'svg') {

                        $dataUrl = 'data:image/svg+xml;charset=utf-8;base64,' . base64_encode($contents);

                    } else {

                        $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'application/octet-stream';

                        $dataUrl = 'data:' . $mime . ';base64,' . base64_encode($contents);

                    }

                } catch (\Exception $e) {

                    $dataUrl = null;

                }



                // Use Household's comet_id when available and include community name

                $householdCometId = null;

                $holderName = null;

                $communityName = null;

                try {

                    if ($holder->household) {

                        $householdCometId = $holder->household->comet_id ?? $holder->household->id;

                        $holderName = $holder->household->english_name ?? null;

                        $communityName = $holder->community->english_name ?? ($holder->community->name ?? null);

                    }

                } catch (\Exception $e) {

                    $householdCometId = null;

                    $holderName = null;

                    $communityName = null;

                }



                return response()->json([

                    'success' => true,

                    'exists' => true,

                    'url' => $url,

                    'data_url' => $dataUrl,

                    'comet_id' => $householdCometId ?? $holder->id,

                    'holder_name' => $holderName ?? ('holder_' . $holder->id),

                    'community_name' => $communityName ?? null

                ]);

                

            }



            // Otherwise generate SVG QR and save once (same behavior as qrcode())

            $text = route('agriculture-user.show', $id);



            $renderer = new ImageRenderer(

                new RendererStyle(300),

                new SvgImageBackEnd()

            );

            $writer = new Writer($renderer);

            $svg = $writer->writeString($text);



            $dir = 'agriculture_qrcodes';

            $holderName = $holder->household->english_name ?? ('holder_' . $holder->id);

            $communityName = $holder->community->english_name ?? ($holder->community->name ?? 'community');

            $holderSlug = $this->sanitizeFileNameComponent($holderName);

            $communitySlug = $this->sanitizeFileNameComponent($communityName);

            $filename = 'holder_' . $holderSlug . '_' . $communitySlug . '_' . $id . '_' . time() . '.svg';

            $path = $dir . '/' . $filename;

            Storage::disk('public')->put($path, $svg);



            // Persist path to model and save

            $holder->qrcode_path = $path;

            $holder->save();



            // // Prepare data URL (prefer JPEG if we can convert, otherwise SVG inline)

            // $jpegUrl = null;

            // $dataUrl = null;

            // try {

            //     if (class_exists('\Imagick')) {

            //         $imagick = new \Imagick();

            //         $imagick->readImageBlob($svg);

            //         $imagick->setImageBackgroundColor('white');

            //         if (method_exists($imagick, 'mergeImageLayers')) {

            //             $flat = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);

            //         } else {

            //             $flat = $imagick;

            //         }

            //         $flat->setImageFormat('jpeg');

            //         $flat->setImageCompressionQuality(85);

            //         $jpegBlob = $flat->getImageBlob();

            //         $jpgFilename = 'holder_' . $holderSlug . '_' . $communitySlug . '_' . $id . '_' . time() . '.jpg';

            //         $jpgPath = $dir . '/' . $jpgFilename;

            //         Storage::disk('public')->put($jpgPath, $jpegBlob);

            //         $jpegUrl = Storage::url($jpgPath);

            //         $dataUrl = 'data:image/jpeg;base64,' . base64_encode($jpegBlob);

            //     }

            // } catch (\Exception $e) {

            //     // conversion failed â€” we'll fall back to SVG data URL

            //     $dataUrl = null;

            // }



            // if (!$dataUrl) {

            //     $dataUrl = 'data:image/svg+xml;charset=utf-8;base64,' . base64_encode($svg);

            // }



            // Use Household's comet_id when available

            $householdCometId = null;

            $holderName = null;

            try {

                if ($holder->household) {

                    $householdCometId = $holder->household->comet_id ?? $holder->household->id;

                    $holderName = $holder->household->english_name ?? null;

                }

            } catch (\Exception $e) {

                $householdCometId = null;

                $holderName = null;



            }

            $response = [

                            'success' => true,

                            'exists' => false,

                            'url' => Storage::url($path),

                            'data_url' => $dataUrl,

                            'comet_id' => $householdCometId ?? $holder->id,

                            'holder_name' => $holderName ?? ('holder_' . $holder->id)

                        ];            

            if (!empty($jpegUrl)) $response['jpeg_url'] = $jpegUrl;

            return response()->json($response);



        } catch (\Exception $e) {

            return response()->json(['success' => false, 'message' => 'Error generating QR: ' . $e->getMessage()], 500);

        }

    }



    /**

     * Show the form for creating a new resource.

     */

    public function create()

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14])) {

            return back()->with('error', 'You do not have permission to create agriculture users.');

        }



        try {

            $communities = Community::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();

                

            $households = Household::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();



            $people = User::select('id', 'name')->orderBy('name', 'ASC')->get();

            $donors = Donor::where('is_archived', 0)->orderBy('donor_name', 'ASC')->get();



            // Fetch agriculture installation types using the model

            $agricultureInstallationTypes = AgricultureInstallationType::where('is_archived', 0)

                ->orderBy('id', 'asc')

                ->get();



            // Fetch agriculture system cycles

            $agricultureSystemCycles = AgricultureSystemCycle::orderBy('name', 'ASC')->get();



            // Fetch existing agriculture systems to allow explicit selection in the create form

            $agricultureSystems = AgricultureSystem::where('is_archived', 0)->orderBy('name', 'ASC')->get();



            return view('agriculture.user.create', compact(

                'communities', 

                'households',

                'people',

                'donors',

                'agricultureInstallationTypes',

                'agricultureSystemCycles',

                'agricultureSystems'

            ));

            

        } catch (\Exception $e) {

            return back()->with('error', 'Error loading form data: ' . $e->getMessage());

        }

    }



    /**

     * Store a newly created resource in storage.

     */

    public function store(Request $request)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14])) {

            return back()->with('error', 'You do not have permission to create agriculture users.');

        }



        // Enhanced validation with herd size requirement

        $request->validate([

            'community_id' => 'required|exists:communities,id',

            'household_id' => 'required|exists:households,id',

            'agriculture_installation_type_id' => 'nullable|exists:agriculture_installation_types,id',

            'agriculture_system_cycle_id' => 'nullable|exists:agriculture_system_cycles,id',

            'size_of_herds' => 'required|integer|min:0|max:10000', // Required field for herd size

            'azolla_unit' => 'nullable|integer|min:0', // Auto-calculated, not required input

            'size_of_goat' => 'nullable|integer|min:0',

            'size_of_cow' => 'nullable|integer|min:0',

            'size_of_camel' => 'nullable|integer|min:0',

            'size_of_chicken' => 'nullable|integer|min:0',

            'requested_date' => 'nullable|date',

            'completed_date' => 'nullable|date|after_or_equal:requested_date',

            'contribution_amount' => 'nullable|numeric|min:0',

            'area' => 'nullable|string|max:255',

            'area_of_installation' => 'nullable|string|in:A,B,C',

            'alternative_area' => 'nullable|string|max:1000',

            'notes' => 'nullable|string|max:1000',
            //system Contribution amounts for each system type (azolla_20, azolla_50, azolla_100)
            'system_contribution_amounts' => 'nullable|array',
            'system_contribution_amounts.*' => 'nullable|numeric|min:0',

            'shared_contribution_amounts' => 'nullable|array',
            'shared_contribution_amounts.*' => 'nullable|numeric|min:0',


            // allow user to explicitly select one or more existing systems by id

            'selected_system_ids' => 'nullable|array',

            'selected_system_ids.*' => 'integer|exists:agriculture_systems,id'

            ,

            'manual_entry' => 'nullable|boolean'

        ], [

            'size_of_herds.required' => 'Herd size is required to calculate systems automatically.',

            'size_of_herds.min' => 'Herd size must be at least 1 sheep.',

            'size_of_herds.max' => 'Herd size cannot exceed 10,000 sheep.',

            'completed_date.after_or_equal' => 'Completed date cannot be before requested date.'

        ]);



        try {

            DB::beginTransaction();

            

            // Get herd size and validate business rules

            $herdSize = (int) $request->size_of_herds;

            $calculationSummary = AzollaSystemCalculator::generateCalculationSummary($herdSize);

            

            // Check for validation errors from business rules

            if (!$calculationSummary['is_valid']) {

                return back()->withInput()

                    ->with('error', 'Herd size validation failed: ' . implode(', ', $calculationSummary['validation_errors']));

            }



            // Find the "Requested" status (create it if it doesn't exist)

            $requestedStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'Requested'],

                [

                    'english_name' => 'Requested',

                    'arabic_name' => 'Ù…Ø·Ù„ÙˆØ¨', // Arabic translation

                    'comet_id' => 'AGR_STATUS_REQ_' . time()

                ]

            );



            // Determine azolla units: use manual value when provided, otherwise auto-calc

            if ($request->has('manual_entry') && $request->filled('azolla_unit')) {

                $azollaUnits = (int) $request->azolla_unit;

            } else {

                $azollaUnits = AzollaSystemCalculator::calculateAzollaUnits($herdSize);

            }

            

            // Get the default agriculture system cycle before creating the holder

            $defaultCycle = $this->getDefaultAgricultureSystemCycle();

            

            // Create AgricultureHolder record with "Requested" status

            $existingHolder = AgricultureHolder::where('community_id', $request->community_id)
                ->where('household_id', $request->household_id)
                ->where('is_archived', 0)
                ->first();

            if ($existingHolder) {
                DB::rollBack();

                return back()
                    ->withInput()
                    ->with('error', 'This household already exists in Agriculture users.');
            }

            $agricultureHolder = AgricultureHolder::create([
                'community_id' => $request->community_id,
                'household_id' => $request->household_id,
                'agriculture_holder_status_id' => $requestedStatus->id,
                'agriculture_system_cycle_id' => $request->input('agriculture_system_cycle_id') ?? $defaultCycle->id,
                'agriculture_installation_type_id' => $request->input('agriculture_installation_type_id') ?? $request->input('agriculture_installation_types_id') ?? null,
                'azolla_unit' => $azollaUnits,
                'size_of_herds' => $herdSize,
                'size_of_goat' => $request->size_of_goat ?? 0,
                'size_of_cow' => $request->size_of_cow ?? 0,
                'size_of_camel' => $request->size_of_camel ?? 0,
                'size_of_chicken' => $request->size_of_chicken ?? 0,
                'requested_date' => $request->requested_date ?? now(),
                'area_of_installation' => $request->input('area_of_installation') ?? null,
                'completed_date' => $request->completed_date,
                'area' => $request->area,
                'alternative_area' => $request->alternative_area,
                'notes' => $request->notes,
                'is_main_mixer'=>1
            ]);


            // Assign systems according to user's explicit selection or automatic calculation.

            if (
                $request->has('selected_system_ids')
                && is_array($request->input('selected_system_ids'))
                && count($request->input('selected_system_ids')) > 0
            ) {
                $selectedSystemIds = $request->input(
                    'selected_system_ids',
                    []
                );


                $systemContributionAmounts = $request->input(
                    'system_contribution_amounts',
                    []
                );

                $systemsCreated = $this->assignSelectedSystems(
                    $agricultureHolder,
                    $selectedSystemIds
                );

                foreach ($selectedSystemIds as $systemId) {
                    AgricultureHolderSystem::where(
                        'agriculture_holder_id',
                        $agricultureHolder->id
                    )
                        ->where(
                            'agriculture_system_id',
                            $systemId
                        )
                        ->update([
                            'contribution_amount' =>
                                $systemContributionAmounts[$systemId] ?? null,
                        ]);
                }
            } elseif ($request->has('manual_entry')) {

                // Manual entry requested: do not auto-assign systems. Leave systems unassigned unless user selected them.

                $systemsCreated = 0;

            } else {

                // Save system requirements to agriculture_holder_systems based on calculation

                $systemsCreated = $this->saveSystemRequirements($agricultureHolder, $calculationSummary['systems']);

            }



            // Only throw when we expected auto-assignment but got none

            if (!$request->has('selected_system_ids') && !$request->has('manual_entry') && $systemsCreated === 0) {

                throw new \Exception('No system requirements were saved. Please check the calculation logic.');

            }



            // Persist shared herd information if present in the form

        if ($request->has('shared_herd')) {
    $sharedHouseholdIds = $request->input('shared_household_ids', []);
    $sharedSheepCounts = $request->input('shared_sheep_counts', []);
    $sharedSystemIds = $request->input('shared_system_ids', []);

    $sharedContributionAmounts = $request->input(
    'shared_contribution_amounts',
    []
);

    foreach ($sharedHouseholdIds as $index => $sharedHouseholdId) {
        if (empty($sharedHouseholdId)) {
            continue;
        }

        $sharedSheepCount = (int) ($sharedSheepCounts[$index] ?? 0);
        $sharedSystemId = $sharedSystemIds[$index] ?? null;

        $sharedContributionAmount =
            $sharedContributionAmounts[$index] ?? null;

        if ((int) $sharedHouseholdId === (int) $agricultureHolder->household_id) {
            throw new \Exception(
                'The main household cannot also be selected as a shared holder.'
            );
        }

        $existingSharedHolder = AgricultureHolder::where(
                'household_id',
                $sharedHouseholdId
            )
            ->where('is_archived', 0)
            ->first();

        if ($existingSharedHolder) {
            throw new \Exception(
                'One of the selected shared households already exists in Agriculture users.'
            );
        }

        $sharedAzollaUnits = $sharedSheepCount > 0
            ? AzollaSystemCalculator::calculateAzollaUnits($sharedSheepCount)
            : 0;

        $sharedHolder = AgricultureHolder::create([
            'community_id' => $request->community_id,
            'household_id' => $sharedHouseholdId,
            'agriculture_holder_status_id' => $requestedStatus->id,

            'agriculture_system_cycle_id' =>
                $request->input('agriculture_system_cycle_id')
                ?? $defaultCycle->id,

            'agriculture_installation_type_id' =>
                $request->input('agriculture_installation_type_id')
                ?? $request->input('agriculture_installation_types_id')
                ?? null,

            'azolla_unit' => $sharedAzollaUnits,
            'size_of_herds' => $sharedSheepCount,

            'size_of_goat' => 0,
            'size_of_cow' => 0,
            'size_of_camel' => 0,
            'size_of_chicken' => 0,

            'requested_date' => $request->requested_date ?? now(),
            'area_of_installation' => $request->input('area_of_installation'),
            'area' => $request->area,
            'alternative_area' => $request->alternative_area,
            'notes' => $request->notes,

            'is_main_mixer' => 0,
            'is_archived' => 0,
        ]);

        $sharedHolder->main_holder_id = $agricultureHolder->id;
        $sharedHolder->save();

        if (!empty($sharedSystemId)) {
            $assignedSystems = $this->assignSelectedSystems(
                $sharedHolder,
                [$sharedSystemId],
                false
            );

            if ($assignedSystems === 0) {
                throw new \Exception(
                    'The selected system could not be assigned to one of the shared holders.'
                );
            }

            AgricultureHolderSystem::where(
                'agriculture_holder_id',
                $sharedHolder->id
            )
                ->where(
                    'agriculture_system_id',
                    $sharedSystemId
                )
                ->update([
                    'contribution_amount' =>
                        $sharedContributionAmount,
                ]);
        }

    }
}



            // Persist donors if provided (agriculture_holder_donors)

            if ($request->has('donor_herd') || $request->has('number_of_donors')) {

                $numDonors = intval($request->input('number_of_donors', 0));

                for ($d = 1; $d <= $numDonors; $d++) {

                    $donorField = 'donor_' . $d . '_id';

                    $donorId = $request->input($donorField);

                    if ($donorId) {

                        AgricultureHolderDonor::create([

                            'agriculture_holder_id' => $agricultureHolder->id,

                            'donor_id' => $donorId

                        ]);

                    }

                }

            }



            DB::commit();

            

            $successMessage = sprintf(

                'Agriculture Holder created successfully with "Requested" status! Generated %d Azolla units and assigned %d existing systems for %d sheep.',

                $azollaUnits,

                $systemsCreated,

                $herdSize

            );

            

            return redirect()->route('agriculture-user.index')

                ->with('message', $successMessage);

                

        } catch (\Exception $e) {

            DB::rollBack();

            return back()->withInput()

                ->with('error', 'Error creating agriculture user: ' . $e->getMessage());

        }

    }



    /**

     * Assign existing agriculture systems to holder based on calculated requirements

     *

     * @param AgricultureHolder $holder

     * @param array $systemsNeeded

     * @return int Number of systems assigned

     */

    private function saveSystemRequirements(AgricultureHolder $holder, array $systemsNeeded): int

    {

        $systemsAssigned = 0;

        

        foreach ($systemsNeeded as $index => $systemRequirement) {

            // Find existing agriculture system based on system type

            $existingSystem = $this->findExistingAgricultureSystem($systemRequirement['system_type']);

            

            if ($existingSystem) {

                // Assign existing system to holder

                AgricultureHolderSystem::create([

                    'agriculture_holder_id' => $holder->id,

                    'agriculture_system_id' => $existingSystem->id,

                    'is_archived' => 0

                ]);

                // Copy system components into holder-specific table so user can have different values

                // Detect actual FK/archived column names in case the schema changed

                try {

                    $cols = \Schema::getColumnListing('agriculture_system_components');

                } catch (\Exception $e) {

                    $cols = [];

                }

                $systemCol = null; $archivedCol = null;

                foreach ($cols as $col) {

                    $lc = strtolower($col);

                    if (!$systemCol && str_contains($lc, 'system') && str_ends_with($lc, '_id')) $systemCol = $col;

                    if (!$archivedCol && ($lc === 'is_archived' || $lc === 'archived')) $archivedCol = $col;

                }

                $systemCol = $systemCol ?? 'agriculture_system_id';

                $archivedCol = $archivedCol ?? 'is_archived';



                $components = \DB::table('agriculture_system_components as asc')

                    ->where("asc.{$systemCol}", $existingSystem->id)

                    ->where("asc.{$archivedCol}", 0)

                    ->get();



                foreach ($components as $component) {

                    AgricultureSystemComponentHolder::create([

                        'agriculture_system_component_id' => $component->id,

                        'agriculture_holder_id' => $holder->id,

                        'quantity' => $component->quantity,

                        'unit_price' => $component->unit_price,

                        'is_archived' => 0

                    ]);

                }



                $systemsAssigned++;

            }

        }

        

        return $systemsAssigned;

    }



    /**

     * Find existing agriculture system based on system type

     *

     * @param string $systemType

     * @return AgricultureSystem|null

     */

    private function findExistingAgricultureSystem(string $systemType): ?AgricultureSystem

    {

        // Map system types to existing agriculture_system IDs (preferred lookup by id)

        // Adjust the IDs below to match the actual IDs in your `agriculture_systems` table.

        $systemMapping = [

            'azolla_20' => 3,   // previously 'Azolla 20 units'

            'azolla_50' => 4,   // previously 'Azolla 50 units'

            'azolla_100' => 5   // previously 'Azolla 100 units'

        ];



        $systemId = $systemMapping[$systemType] ?? null;



        if ($systemId) {

            return AgricultureSystem::where('id', $systemId)

                ->where('is_archived', 0)

                ->first();

        }



        return null;

    }



    /**
     * Employee Activities: log a change to the systems assigned to a holder as one line
     * (the links are deleted and re-created on every save).
     */
    private function trackHolderSystems(AgricultureHolder $holder): RelatedChangeTracker
    {
        return RelatedChangeTracker::start($holder, 'Systems', function () use ($holder) {
            return RelatedChangeTracker::names('agriculture_holder_systems', 'agriculture_holder_id', $holder->id, 'agriculture_system_id', 'agriculture_systems', 'name');
        }, [AgricultureHolderSystem::class, AgricultureSystemComponentHolder::class]);
    }

    /**

     * Assign specific existing agriculture systems (by id) to a holder and copy components.

     *

     * @param AgricultureHolder $holder

     * @param array $systemIds

     * @return int Number of systems assigned

     */

private function assignSelectedSystems(
    AgricultureHolder $holder,
    array $systemIds,
    bool $isMainMixer = true
): int {
    $systemsAssigned = 0;

    foreach ($systemIds as $systemId) {
        $existingSystem = AgricultureSystem::where('id', (int) $systemId)
            ->where('is_archived', 0)
            ->first();

        if (!$existingSystem) {
            continue;
        }

        AgricultureHolderSystem::create([
            'agriculture_holder_id' => $holder->id,
            'agriculture_system_id' => $existingSystem->id,
            'is_archived' => 0,
        ]);

        try {
            $columns = \Schema::getColumnListing(
                'agriculture_system_components'
            );
        } catch (\Exception $e) {
            $columns = [];
        }

        $systemColumn = null;
        $archivedColumn = null;
        $componentModelColumn = null;
        $componentColumn = null;

        foreach ($columns as $column) {
            $lowerColumn = strtolower($column);

            if (
                !$systemColumn
                && str_contains($lowerColumn, 'system')
                && str_ends_with($lowerColumn, '_id')
            ) {
                $systemColumn = $column;
            }

            if (
                !$archivedColumn
                && in_array($lowerColumn, ['is_archived', 'archived'])
            ) {
                $archivedColumn = $column;
            }

            if (
                !$componentModelColumn
                && str_contains($lowerColumn, 'component_model')
                && str_ends_with($lowerColumn, '_id')
            ) {
                $componentModelColumn = $column;
            }

            if (
                !$componentColumn
                && str_contains($lowerColumn, 'component')
                && str_ends_with($lowerColumn, '_id')
                && !str_contains($lowerColumn, 'component_model')
            ) {
                $componentColumn = $column;
            }
        }

        if (!$systemColumn) {
            throw new \Exception(
                'System foreign key was not found in agriculture_system_components.'
            );
        }

        $componentsQuery = DB::table('agriculture_system_components')
            ->where($systemColumn, $existingSystem->id);

        if ($archivedColumn) {
            $componentsQuery->where($archivedColumn, 0);
        }

        $components = $componentsQuery->get();

        foreach ($components as $component) {
            $isMixingMachine = false;

            if (
                $componentModelColumn
                && isset($component->{$componentModelColumn})
                && (int) $component->{$componentModelColumn} === 4
            ) {
                $isMixingMachine = true;
            } elseif (
                $componentColumn
                && isset($component->{$componentColumn})
                && (int) $component->{$componentColumn} === 4
            ) {
                $isMixingMachine = true;
            }

            AgricultureSystemComponentHolder::create([
                'agriculture_system_component_id' => $component->id,
                'agriculture_system_id' => $existingSystem->id,
                'agriculture_holder_id' => $holder->id,

                'quantity' => (!$isMainMixer && $isMixingMachine)
                    ? 0
                    : ($component->quantity ?? 0),

                'unit_price' => $component->unit_price ?? 0,

                'is_archived' => 0,
            ]);
        }

        $systemsAssigned++;
    }

    return $systemsAssigned;
}



    /**

     * Get or create Azolla Type based on system type

     */

    private function getOrCreateAzollaType(string $systemType): AzollaType

    {

        $typeMapping = [

            'azolla_20' => ['name' => 'Azolla 20 Unit', 'description' => 'Supports 1-20 sheep'],

            'azolla_50' => ['name' => 'Azolla 50 Unit', 'description' => 'Supports 21-50 sheep'],

            'azolla_100' => ['name' => 'Azolla 100 Unit', 'description' => 'Supports 51-100 sheep']

        ];



        $typeData = $typeMapping[$systemType] ?? $typeMapping['azolla_20'];

        

        return AzollaType::firstOrCreate(

            ['name' => $typeData['name']],

            [

                'name' => $typeData['name'],

                'description' => $typeData['description'],

                'is_archived' => 0

            ]

        );

    }



    /**

     * Get the default agriculture system cycle

     */

    private function getDefaultAgricultureSystemCycle(): AgricultureSystemCycle

    {

        // Try to get an existing cycle, or create a default one

        return AgricultureSystemCycle::firstOrCreate(

            ['name' => 'Standard Cycle'],

            [

                'name' => 'Standard Cycle',

                'description' => 'Default agriculture system cycle for new systems',

                'is_archived' => 0

            ]

        );

    }



    /**

     * Sanitize a string to be safely included in a filename.

     */

    private function sanitizeFileNameComponent(string $str): string

    {

        $str = mb_strtolower(trim($str));

        $str = preg_replace('/[^\p{L}\p{Nd}\s_-]+/u', '', $str);

        $str = preg_replace('/\s+/', '_', $str);

        $str = preg_replace('/_+/', '_', $str);

        $str = preg_replace('/[^a-z0-9_-]/', '', $str);

        $str = substr($str, 0, 50);

        return $str ?: 'unknown';

    }



    /**

     * Display the specified resource.

     */

    public function show($id)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            // Load the real agriculture holder with related data

            $agricultureUser = AgricultureHolder::with([

                'community',

                'household',

                'agricultureHolderStatus',

                'agricultureSystems.azollaType'

            ])->findOrFail($id);



            $sharedHerds = AgricultureHolder::with(['household', 'community'])
                ->where('main_holder_id', $agricultureUser->id)
                ->where('is_main_mixer', 0)
                ->where('is_archived', 0)
                ->orderBy('id', 'asc')
                ->get();



            // Also fetch donors for this holder

            $holderDonors = AgricultureHolderDonor::with('donor')

                ->where('agriculture_holder_id', $agricultureUser->id)

                ->orderBy('id', 'asc')

                ->get();



            // compute contribution amount at runtime (do not store in DB)

            $contributionAmount = $this->totalContributionForHolder(

                $agricultureUser,

                $agricultureUser->agriculture_installation_type_id

            );



            // also prepare a per-system breakdown so we can inspect why total may be null

            $contributionBreakdown = [];

            try {

                $systems = $agricultureUser->relationLoaded('agricultureSystems') ? $agricultureUser->agricultureSystems : $agricultureUser->agricultureSystems()->where('is_archived', 0)->get();

                foreach ($systems as $sys) {

                    $stype = $this->getSystemTypeFromSystem($sys);

                    $amt = $this->determineContributionBySystemAndInstallation($stype, $agricultureUser->agriculture_installation_type_id);

                    $contributionBreakdown[] = [

                        'system_id' => $sys->id ?? null,

                        'system_name' => $sys->name ?? ($sys->azollaType->name ?? 'â€”'),

                        'system_type' => $stype,

                        'amount' => $amt

                    ];

                }

            } catch (\Exception $e) {

                $contributionBreakdown = [];

            }



            return view('agriculture.user.show', compact('agricultureUser', 'sharedHerds', 'holderDonors', 'contributionAmount', 'contributionBreakdown'));



        } catch (\Exception $e) {

            return back()->with('error', 'Agriculture user not found.');

        }

    }



    /**

     * Show the form for editing the specified resource.

     */

    public function edit($id)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14])) {

            return back()->with('error', 'You do not have permission to edit agriculture users.');

        }



        try {

            // Load the real agriculture holder for editing

            $agricultureUser = AgricultureHolder::with([

                'community',

                'household',
                'agricultureHolderDonors.donor'

            ])->findOrFail($id);



            $donors = Donor::where('is_archived', 0)->orderBy('donor_name', 'ASC')->get();

            

            $communities = Community::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();

                

            $households = Household::where('is_archived', 0)

                ->orderBy('english_name', 'ASC')

                ->get();



            $agricultureSystems = AgricultureSystem::where('is_archived', 0)

                ->orderBy('name', 'ASC')

                ->get();

            $existingShared = AgricultureHolder::with([
            'agricultureSystems' => function ($query) {
                $query->where('agriculture_holder_systems.is_archived', 0);
            }
        ])
            ->where('main_holder_id', $agricultureUser->id)
            ->where('is_main_mixer', 0)
            ->where('is_archived', 0)
            ->get()
            ->map(function ($sharedHolder) {

        return [
            'household_id' => (int) $sharedHolder->household_id,
            'size_of_herds' => (int) $sharedHolder->size_of_herds,
            'system_id' => optional($sharedHolder->agricultureSystems->first())->id,
        ];
    })
    ->values();

            $agricultureHolderStatuses = AgricultureHolderStatus::orderBy('english_name', 'ASC')

                ->get();



            $agricultureSystemCycles = AgricultureSystemCycle::orderBy('name', 'ASC')

                ->get();



            // also load installation types for edit view via model

            $agricultureInstallationTypes = AgricultureInstallationType::where('is_archived', 0)

                ->orderBy('id', 'asc')

                ->get();



            return view('agriculture.user.edit', compact(

                'agricultureUser', 

                'communities', 

                'households', 

                'existingShared',

                'agricultureSystems', 

                'agricultureHolderStatuses', 

                'agricultureSystemCycles',

                'donors',

                'agricultureInstallationTypes'

            ));

            

        } catch (\Exception $e) {

            return back()->with('error', 'Agriculture user not found.');

        }

    }



    /**

     * Update the specified resource in storage.

     */

public function update(Request $request, $id)
{
    if (!Auth::guard('user')->user()) {
        return redirect()
            ->route('login')
            ->with('error', 'Please login to access this page.');
    }

    $userType = Auth::guard('user')->user()->user_type_id;

    if (!in_array($userType, [1, 2, 14])) {
        return back()->with(
            'error',
            'You do not have permission to update agriculture users.'
        );
    }

    $request->validate([
        'community_id' => 'nullable|exists:communities,id',
        'household_id' => 'nullable|exists:households,id',

        'agriculture_installation_type_id' =>
            'nullable|exists:agriculture_installation_types,id',

        'area_of_installation' => 'nullable|string|in:A,B,C',

        'agriculture_system_cycle_id' =>
            'nullable|exists:agriculture_system_cycles,id',

        'size_of_herds' => 'nullable|integer|min:0|max:10000',
        'size_of_goat' => 'nullable|integer|min:0',
        'size_of_cow' => 'nullable|integer|min:0',
        'size_of_camel' => 'nullable|integer|min:0',
        'size_of_chicken' => 'nullable|integer|min:0',

        'requested_date' => 'nullable|date',
        'completed_date' =>
            'nullable|date|after_or_equal:requested_date',

        'contribution_amount' => 'nullable|numeric|min:0',
        'area' => 'nullable|string|max:255',
        'alternative_area' => 'nullable|string|max:1000',
        'notes' => 'nullable|string|max:1000',

        'shared_herd' => 'nullable',
        'number_of_people' => 'nullable|integer|min:0',

        'shared_household_ids' => 'nullable|array',
        'shared_household_ids.*' =>
            'nullable|integer|exists:households,id',

        'shared_sheep_counts' => 'nullable|array',
        'shared_sheep_counts.*' =>
            'nullable|integer|min:0|max:10000',

        'systems' => 'nullable|array',
        'systems.*.system_type' =>
            'nullable|string|in:azolla_20,azolla_50,azolla_100',

        'selected_system_ids' => 'nullable|array',
        'selected_system_ids.*' =>
            'integer|exists:agriculture_systems,id',
        'system_contribution_amounts' => 'nullable|array',
        'system_contribution_amounts.*' =>
            'nullable|numeric|min:0',

        'shared_contribution_amounts' => 'nullable|array',
        'shared_contribution_amounts.*' =>
            'nullable|numeric|min:0',
        'manual_entry' => 'nullable|boolean',
        'azolla_unit' => 'nullable|integer|min:0',
        'shared_system_ids' => 'nullable|array',
        'shared_system_ids.*' =>
        'nullable|integer|exists:agriculture_systems,id',
    ]);

    DB::beginTransaction();

    try {
        $holder = AgricultureHolder::findOrFail($id);

        /*
         * Update the main holder.
         */
        if ($request->has('size_of_herds')) {
            $holder->size_of_herds =
                (int) $request->input('size_of_herds');
        }

        if ($request->filled('community_id')) {
            $holder->community_id =
                (int) $request->input('community_id');
        }

        if ($request->filled('household_id')) {
            $holder->household_id =
                (int) $request->input('household_id');
        }

        if ($request->filled('agriculture_installation_type_id')) {
            $holder->agriculture_installation_type_id =
                (int) $request->input(
                    'agriculture_installation_type_id'
                );
        }

        if ($request->filled('area_of_installation')) {
            $holder->area_of_installation =
                $request->input('area_of_installation');
        }

        if ($request->filled('agriculture_system_cycle_id')) {
            $holder->agriculture_system_cycle_id =
                (int) $request->input(
                    'agriculture_system_cycle_id'
                );
        }

        if ($request->has('size_of_goat')) {
            $holder->size_of_goat =
                (int) $request->input('size_of_goat');
        }

        if ($request->has('size_of_cow')) {
            $holder->size_of_cow =
                (int) $request->input('size_of_cow');
        }

        if ($request->has('size_of_camel')) {
            $holder->size_of_camel =
                (int) $request->input('size_of_camel');
        }

        if ($request->has('size_of_chicken')) {
            $holder->size_of_chicken =
                (int) $request->input('size_of_chicken');
        }

        if ($request->filled('requested_date')) {
            $holder->requested_date =
                $request->input('requested_date');
        }

        if ($request->filled('completed_date')) {
            $holder->completed_date =
                $request->input('completed_date');
        }

        if ($request->has('area')) {
            $holder->area = $request->input('area');
        }

        if ($request->has('alternative_area')) {
            $holder->alternative_area =
                $request->input('alternative_area');
        }

        if ($request->has('notes')) {
            $holder->notes = $request->input('notes');
        }

        $holder->save();

        /*
         * Update systems assigned to the main holder.
         */
        $systemsTracker = $this->trackHolderSystems($holder);
        $selectedSystemIds = $request->input(
            'selected_system_ids',
            []
        );
        $systemContributionAmounts = $request->input(
            'system_contribution_amounts',
            []
        );
        if (
            is_array($selectedSystemIds)
            && count($selectedSystemIds) > 0
        ) {
            AgricultureHolderSystem::where(
                'agriculture_holder_id',
                $holder->id
            )->delete();

            AgricultureSystemComponentHolder::where(
                'agriculture_holder_id',
                $holder->id
            )->delete();

            $assignedSystems = $this->assignSelectedSystems(
                $holder,
                $selectedSystemIds,
                (int) $holder->is_main_mixer === 1
            );

            if ($assignedSystems === 0) {
                throw new \Exception(
                    'The selected systems could not be assigned to the main holder.'
                );
            }

            foreach ($selectedSystemIds as $systemId) {
                AgricultureHolderSystem::where(
                    'agriculture_holder_id',
                    $holder->id
                )
                    ->where(
                        'agriculture_system_id',
                        $systemId
                    )
                    ->update([
                        'contribution_amount' =>
                            $systemContributionAmounts[$systemId] ?? null,
                    ]);
            }
        } elseif ($request->boolean('manual_entry')) {
            if ($request->has('azolla_unit')) {
                $holder->azolla_unit =
                    (int) $request->input('azolla_unit');

                $holder->save();
            }
        } elseif ($request->has('size_of_herds')) {
            $herdSizeForCalc =
                (int) $request->input('size_of_herds');

            if ($herdSizeForCalc > 0) {
                $calculationSummary =
                    AzollaSystemCalculator::generateCalculationSummary(
                        $herdSizeForCalc
                    );

                if (!$calculationSummary['is_valid']) {
                    throw new \Exception(
                        'Herd size validation failed: '
                        . implode(
                            ', ',
                            $calculationSummary['validation_errors']
                        )
                    );
                }

                AgricultureHolderSystem::where(
                    'agriculture_holder_id',
                    $holder->id
                )->delete();

                AgricultureSystemComponentHolder::where(
                    'agriculture_holder_id',
                    $holder->id
                )->delete();

                $this->saveSystemRequirements(
                    $holder,
                    $calculationSummary['systems']
                );

                $holder->azolla_unit =
                    $calculationSummary['azolla_units'];

                $holder->save();
            } else {
                $holder->azolla_unit = 0;
                $holder->save();
            }
        }
        $systemsTracker->finish();

        /*
         * Update shared holders.
         */
        if ($request->has('shared_herd')) {
            $householdIds = $request->input(
                'shared_household_ids',
                []
            );

            $sheepCounts = $request->input(
                'shared_sheep_counts',
                []
            );
            $sharedSystemIds = $request->input(
                'shared_system_ids',
                []
            );

            $sharedContributionAmounts = $request->input(
                'shared_contribution_amounts',
                []
            );

            $submittedHouseholdIds = collect($householdIds)
                ->filter(function ($householdId) {
                    return !empty($householdId);
                })
                ->map(function ($householdId) {
                    return (int) $householdId;
                })
                ->unique()
                ->values()
                ->all();

            $removedSharedHolders = AgricultureHolder::where(
                    'main_holder_id',
                    $holder->id
                )
                ->where('is_main_mixer', 0)
                ->where('is_archived', 0);

            if (!empty($submittedHouseholdIds)) {
                $removedSharedHolders->whereNotIn(
                    'household_id',
                    $submittedHouseholdIds
                );
            }

            // Save each shared record so its before/after audit is captured.
            foreach ($removedSharedHolders->get() as $removedSharedHolder) {
                $removedSharedHolder->is_archived = 1;
                $removedSharedHolder->save();
            }

            foreach ($householdIds as $index => $householdId) {
                if (empty($householdId)) {
                    continue;
                }

                $householdId = (int) $householdId;
                $sharedHerdSize =
                    (int) ($sheepCounts[$index] ?? 0);

                if (
                    $householdId
                    === (int) $holder->household_id
                ) {
                    throw new \Exception(
                        'The main household cannot also be selected as a shared holder.'
                    );
                }
    $sharedAgricultureHolder = AgricultureHolder::firstOrNew([
        'household_id' => $householdId,
        'is_main_mixer' => 0,
    ]);

    if (!$sharedAgricultureHolder->exists) {
        $sharedAgricultureHolder->agriculture_holder_status_id =
            $holder->agriculture_holder_status_id;

        $sharedAgricultureHolder->agriculture_system_cycle_id =
            $holder->agriculture_system_cycle_id;

        $sharedAgricultureHolder->agriculture_installation_type_id =
            $holder->agriculture_installation_type_id;

        $sharedAgricultureHolder->requested_date =
            $holder->requested_date ?? now();

        $sharedAgricultureHolder->area_of_installation =
            $holder->area_of_installation;

        $sharedAgricultureHolder->area = $holder->area;
        $sharedAgricultureHolder->alternative_area =
            $holder->alternative_area;

        $sharedAgricultureHolder->notes = $holder->notes;

        $sharedAgricultureHolder->size_of_goat = 0;
        $sharedAgricultureHolder->size_of_cow = 0;
        $sharedAgricultureHolder->size_of_camel = 0;
        $sharedAgricultureHolder->size_of_chicken = 0;
    }

        $sharedAgricultureHolder->community_id = $holder->community_id;
        $sharedAgricultureHolder->size_of_herds = $sharedHerdSize;

        $sharedAgricultureHolder->azolla_unit =
            $sharedHerdSize > 0
                ? AzollaSystemCalculator::calculateAzollaUnits(
                    $sharedHerdSize
                )
                : 0;

        $sharedAgricultureHolder->is_main_mixer = 0;
        $sharedAgricultureHolder->main_holder_id = $holder->id;
        $sharedAgricultureHolder->is_archived = 0;
        $sharedAgricultureHolder->save();
        $sharedSystemId = $sharedSystemIds[$index] ?? null;
        $sharedContributionAmount =
            $sharedContributionAmounts[$index] ?? null;

$sharedSystemsTracker = $this->trackHolderSystems($sharedAgricultureHolder);
AgricultureHolderSystem::where(
    'agriculture_holder_id',
    $sharedAgricultureHolder->id
)->delete();

AgricultureSystemComponentHolder::where(
    'agriculture_holder_id',
    $sharedAgricultureHolder->id
)->delete();

if (!empty($sharedSystemId)) {
    $assignedSystems = $this->assignSelectedSystems(
        $sharedAgricultureHolder,
        [(int) $sharedSystemId],
        false
    );

    if ($assignedSystems === 0) {
        throw new \Exception(
            'System could not be assigned to shared household ID: '
            . $householdId
        );
    }

    AgricultureHolderSystem::where(
        'agriculture_holder_id',
        $sharedAgricultureHolder->id
    )
        ->where(
            'agriculture_system_id',
            $sharedSystemId
        )
        ->update([
            'contribution_amount' =>
                $sharedContributionAmount,
        ]);
}
$sharedSystemsTracker->finish();
            }
        } else {
            $sharedHoldersToArchive = AgricultureHolder::where('main_holder_id', $holder->id)
                ->where('is_main_mixer', 0)
                ->get();

            foreach ($sharedHoldersToArchive as $sharedHolderToArchive) {
                if ((int) $sharedHolderToArchive->is_archived !== 1) {
                    $sharedHolderToArchive->is_archived = 1;
                    $sharedHolderToArchive->save();
                }
            }
        }

        /*
         * Replace donors.
         */
        $donorsTracker = RelatedChangeTracker::start($holder, 'Donors', function () use ($holder) {
            return RelatedChangeTracker::names('agriculture_holder_donors', 'agriculture_holder_id', $holder->id, 'donor_id', 'donors', 'donor_name');
        }, [AgricultureHolderDonor::class]);
        AgricultureHolderDonor::where(
            'agriculture_holder_id',
            $holder->id
        )->delete();

        if ($request->has('donor_herd')) {
            $numDonors =
                (int) $request->input('number_of_donors', 0);

            for ($index = 1; $index <= $numDonors; $index++) {
                $donorId = $request->input(
                    'donor_' . $index . '_id'
                );

                if (!$donorId) {
                    continue;
                }

                AgricultureHolderDonor::create([
                    'agriculture_holder_id' => $holder->id,
                    'donor_id' => $donorId,
                ]);
            }
        }
        $donorsTracker->finish();

        DB::commit();

        return redirect()
            ->route('agriculture-user.index')
            ->with(
                'message',
                'Agriculture User updated successfully!'
            );
    } catch (\Exception $e) {
        DB::rollBack();

        return back()
            ->withInput()
            ->with(
                'error',
                'Error updating agriculture user: '
                . $e->getMessage()
            );
    }
}


    /**

     * Remove the specified resource from storage.

     */

    public function destroy($id)

    {


    /**
     * Return mixing machines totals per holder (JSON).
     * Mixing machines are components with category id = 2.
     */
    
        if (!Auth::guard('user')->user()) {

            if (request()->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if (request()->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);

            }

            return back()->with('error', 'You do not have permission to delete agriculture users.');

        }



        try {

            DB::beginTransaction();



            $holder = AgricultureHolder::findOrFail($id);



            // Mark holder as archived

            $holder->is_archived = 1;

            $holder->save();



            // Archive related assignments and copies for data integrity

            AgricultureHolderSystem::where('agriculture_holder_id', $holder->id)->update(['is_archived' => 1]);

            $sharedHoldersToArchive = AgricultureHolder::where('main_holder_id', $holder->id)
                ->where('is_main_mixer', 0)
                ->get();

            foreach ($sharedHoldersToArchive as $sharedHolderToArchive) {
                if ((int) $sharedHolderToArchive->is_archived !== 1) {
                    $sharedHolderToArchive->is_archived = 1;
                    $sharedHolderToArchive->save();
                }
            }

            AgricultureHolderDonor::where('agriculture_holder_id', $holder->id)->update(['is_archived' => 1]);

            AgricultureSystemComponentHolder::where('agriculture_holder_id', $holder->id)->update(['is_archived' => 1]);



            DB::commit();



            if (request()->ajax()) {

                return response()->json([

                    'success' => true,

                    'message' => 'Agriculture holder archived successfully.'

                ]);

            }



            return redirect()->route('agriculture-user.index')

                ->with('message', 'Agriculture holder archived successfully.');



        } catch (\Exception $e) {

            DB::rollBack();

            if (request()->ajax()) {

                return response()->json([

                    'success' => false,

                    'message' => 'Error deleting holder: ' . $e->getMessage()

                ], 500);

            }



            return back()->with('error', 'Error deleting Agriculture Holder: ' . $e->getMessage());

        }

    }



    /**

     * Revert a confirmed holder back to Requested status

     */

    public function revertToRequested(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Authorization

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to revert agriculture holders.'], 403);

            }

            return back()->with('error', 'You do not have permission to revert agriculture holders.');

        }



        try {

            DB::beginTransaction();



            $holder = AgricultureHolder::findOrFail($id);



            $requestedStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'Requested'],

                ['english_name' => 'Requested', 'arabic_name' => 'Ù…Ø·Ù„ÙˆØ¨', 'comet_id' => 'AGR_STATUS_REQ_' . time()]

            );



            $holder->agriculture_holder_status_id = $requestedStatus->id;

            // Clear confirmation/completed dates when reverting

            $holder->confirmation_date = null;

            $holder->completed_date = null;

            $holder->save();



            DB::commit();



            if ($request->ajax()) {

                return response()->json(['success' => true, 'message' => 'Holder reverted to Requested.']);

            }



            return redirect()->route('agriculture-user.index')->with('message', 'Holder reverted to Requested.');



        } catch (\Exception $e) {

            DB::rollBack();

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Error reverting holder: ' . $e->getMessage()], 500);

            }

            return back()->with('error', 'Error reverting holder: ' . $e->getMessage());

        }

    }



    /**

     * Get agriculture users by community (AJAX endpoint)

     *

     * @param  int  $community_id

     * @return \Illuminate\Http\JsonResponse

     */

    public function getAgricultureUsersByCommunity($community_id)

    {

        if (!Auth::guard('user')->user()) {

            return response()->json(['error' => 'Unauthorized'], 401);

        }



        try {

            // Basement implementation - return empty array

            $agricultureUsers = [];

            

            return response()->json($agricultureUsers);

            

        } catch (\Exception $e) {

            return response()->json(['error' => 'Error fetching agriculture users'], 500);

        }

    }



    /**

     * Export agriculture users data

     */

    public function export(Request $request)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            // Return combined Excel 

            return Excel::download(new AgricultureHolderCombinedExport($request), 'Agriculture Report.xlsx');

            

        } catch (\Exception $e) {

            return back()->with('error', 'Error exporting agriculture users: ' . $e->getMessage());

        }

    }





    public function exportSmartboard(Request $request)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            return Excel::download(new AgricultureHolderSmartboardExport(), 'agriculture_smartboard.xlsx');

        } catch (\Exception $e) {

            return back()->with('error', 'Error exporting smartboard data: ' . $e->getMessage());

        }

    }



    /**

     * Approve holder - change status to confirmed (status_id = 2)

     */

    public function approve(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to approve agriculture holders.'], 403);

            }

            return back()->with('error', 'You do not have permission to approve agriculture holders.');

        }



        try {

            DB::beginTransaction();

            

            // Find the agriculture holder

            $holder = AgricultureHolder::findOrFail($id);

            

            // Find or create the "Confirmed" status

            $confirmedStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'Confirmed'],

                [

                    'english_name' => 'Confirmed',

                    'arabic_name' => 'Ù…Ø¤ÙƒØ¯',

                    'comet_id' => 'AGR_STATUS_CONF_' . time()

                ]

            );

            

            // Update holder status to confirmed

            $holder->update([

                'agriculture_holder_status_id' => $confirmedStatus->id,

                'confirmation_date' => now()

            ]);

            

            DB::commit();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => true, 

                    'message' => 'Agriculture holder approved successfully and moved to confirmed status.'

                ]);

            }

            

            return redirect()->route('agriculture-user.index')

                ->with('message', 'Agriculture holder approved successfully and moved to confirmed status.');

                

        } catch (\Exception $e) {

            DB::rollBack();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => false, 

                    'message' => 'Error approving holder: ' . $e->getMessage()

                ], 500);

            }

            

            return back()->with('error', 'Error approving agriculture holder: ' . $e->getMessage());

        }

    }



    /**

     * Reject holder - change status to rejected

     */

    public function reject(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to reject agriculture holders.'], 403);

            }

            return back()->with('error', 'You do not have permission to reject agriculture holders.');

        }



        try {

            DB::beginTransaction();

            

            // Find the agriculture holder

            $holder = AgricultureHolder::findOrFail($id);

            

            // Find or create the "Rejected" status

            $rejectedStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'Rejected'],

                [

                    'english_name' => 'Rejected',

                    'arabic_name' => 'Ù…Ø±ÙÙˆØ¶',

                    'comet_id' => 'AGR_STATUS_REJ_' . time()

                ]

            );

            

            // Update holder status to rejected

            $holder->update([

                'agriculture_holder_status_id' => $rejectedStatus->id

            ]);

            

            DB::commit();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => true, 

                    'message' => 'Agriculture holder rejected successfully.'

                ]);

            }

            

            return redirect()->route('agriculture-user.index')

                ->with('message', 'Agriculture holder rejected successfully.');

                

        } catch (\Exception $e) {

            DB::rollBack();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => false, 

                    'message' => 'Error rejecting holder: ' . $e->getMessage()

                ], 500);

            }

            

            return back()->with('error', 'Error rejecting agriculture holder: ' . $e->getMessage());

        }

    }



    /**

     * Move holder to progress - change status to in progress

     */

    public function moveToProgress(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to move agriculture holders.'], 403);

            }

            return back()->with('error', 'You do not have permission to move agriculture holders.');

        }



        try {

            DB::beginTransaction();

            

            // Find the agriculture holder

            $holder = AgricultureHolder::findOrFail($id);

            

            // Find or create the "In Progress" status

            $progressStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'In Progress'],

                [

                    'english_name' => 'In Progress',

                    'arabic_name' => 'Ù‚ÙŠØ¯ Ø§Ù„ØªÙ†ÙÙŠØ°',

                    'comet_id' => 'AGR_STATUS_PROG_' . time()

                ]

            );

            

            // Update holder status to in progress

            $holder->update([

                'agriculture_holder_status_id' => $progressStatus->id

            ]);

            

            DB::commit();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => true, 

                    'message' => 'Agriculture holder moved to progress successfully.'

                ]);

            }

            

            return redirect()->route('agriculture-user.index')

                ->with('message', 'Agriculture holder moved to progress successfully.');

                

        } catch (\Exception $e) {

            DB::rollBack();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => false, 

                    'message' => 'Error moving holder to progress: ' . $e->getMessage()

                ], 500);

            }

            

            return back()->with('error', 'Error moving agriculture holder to progress: ' . $e->getMessage());

        }

    }



    /**

     * Mark holder as complete - change status to completed

     */

    public function markComplete(Request $request, $id)

    {

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Check user permissions

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to complete agriculture holders.'], 403);

            }

            return back()->with('error', 'You do not have permission to complete agriculture holders.');

        }



        try {

            DB::beginTransaction();

            

            // Find the agriculture holder

            $holder = AgricultureHolder::findOrFail($id);

            

            // Find or create the "Completed" status

            $completedStatus = AgricultureHolderStatus::firstOrCreate(

                ['english_name' => 'Completed'],

                [

                    'english_name' => 'Completed',

                    'arabic_name' => 'Ù…ÙƒØªÙ…Ù„',

                    'comet_id' => 'AGR_STATUS_COMP_' . time()

                ]

            );

            

            // Update holder status to completed and set completed date

            $holder->update([

                'agriculture_holder_status_id' => $completedStatus->id,

                'completed_date' => now()

            ]);

            

            DB::commit();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => true, 

                    'message' => 'Agriculture holder marked as completed successfully.'

                ]);

            }

            

            return redirect()->route('agriculture-user.index')

                ->with('message', 'Agriculture holder marked as completed successfully.');

                

        } catch (\Exception $e) {

            DB::rollBack();

            

            if ($request->ajax()) {

                return response()->json([

                    'success' => false, 

                    'message' => 'Error marking holder as complete: ' . $e->getMessage()

                ], 500);

            }

            

            return back()->with('error', 'Error marking agriculture holder as complete: ' . $e->getMessage());

        }

    }



    /**

     * Download all QR codes as a ZIP file (generates missing QR svgs where needed).

     */

    public function downloadAllQrcodes(Request $request)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            return back()->with('error', 'You do not have permission to download QR codes.');

        }



        try {

            // Only include holders currently in progress

            $holders = AgricultureHolder::with(['community', 'household'])

                ->whereHas('agricultureHolderStatus', function($q) {

                    $q->where('english_name', 'In Progress');

                })

                ->get();



            $files = [];

            $dir = storage_path('app/public/agriculture_qrcodes');

            if (!file_exists($dir)) {

                mkdir($dir, 0755, true);

            }



            $renderer = new ImageRenderer(new RendererStyle(300), new SvgImageBackEnd());

            $writer = new Writer($renderer);



            foreach ($holders as $holder) {

                $path = $holder->qrcode_path;



                if (empty($path) || !Storage::disk('public')->exists($path)) {

                    $text = route('agriculture-user.show', $holder->id);

                    $svg = $writer->writeString($text);



                    $holderName = optional($holder->household)->english_name ?? ('holder_' . $holder->id);

                    $communityName = optional($holder->community)->english_name ?? (optional($holder->community)->name ?? 'community');

                    $holderSlug = $this->sanitizeFileNameComponent($holderName);

                    $communitySlug = $this->sanitizeFileNameComponent($communityName);

                    $filename = 'holder_' . $holderSlug . '_' . $communitySlug . '_' . $holder->id . '_' . time() . '.svg';

                    $path = 'agriculture_qrcodes/' . $filename;

                    Storage::disk('public')->put($path, $svg);



                    $holder->qrcode_path = $path;

                    $holder->save();

                }



                if (Storage::disk('public')->exists($path)) {

                    $files[] = storage_path('app/public/' . $path);

                }

            }



            if (empty($files)) {

                return back()->with('error', 'No QR files available to download for holders with status In Progress.');

            }



            $zipName = 'agriculture_qrcodes_' . date('Ymd_His') . '.zip';

            $zipDir = storage_path('app/public/temp');

            if (!file_exists($zipDir)) mkdir($zipDir, 0755, true);

            $zipFullPath = $zipDir . '/' . $zipName;



            $zip = new \ZipArchive();

            if ($zip->open($zipFullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {

                return back()->with('error', 'Could not create zip archive.');

            }



            foreach ($files as $file) {

                if (file_exists($file)) {

                    $zip->addFile($file, basename($file));

                }

            }



            $zip->close();



            return response()->download($zipFullPath)->deleteFileAfterSend(true);



        } catch (\Exception $e) {

            return back()->with('error', 'Error creating QR zip: ' . $e->getMessage());

        }

    }



    /**

     * Show edit form for a holder's assigned system components (allows per-holder overrides)

     */

    public function editSystemComponents($holderId, $systemId)

    {

        if (!Auth::guard('user')->user()) {

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        try {

            $holder = AgricultureHolder::findOrFail($holderId);

            $system = AgricultureSystem::findOrFail($systemId);



            // get system components (resilient to column names)

            try {

                $columns = \Schema::getColumnListing('agriculture_system_components');

            } catch (\Exception $e) {

                $columns = [];

            }

            $systemCol = null; $componentCol = null; $modelCol = null; $quantityCol = null; $unitPriceCol = null; $archivedCol = null;

            foreach ($columns as $col) {

                $lc = strtolower($col);

                if (!$systemCol && str_contains($lc, 'system') && str_ends_with($lc, '_id')) $systemCol = $col;

                if (!$componentCol && str_contains($lc, 'component') && str_ends_with($lc, '_id')) $componentCol = $col;

                if (!$modelCol && str_contains($lc, 'model') && str_ends_with($lc, '_id')) $modelCol = $col;

                if (!$quantityCol && ($lc === 'quantity' || str_contains($lc, 'qty'))) $quantityCol = $col;

                if (!$unitPriceCol && (str_contains($lc, 'unit_price') || str_contains($lc, 'unitprice') || str_contains($lc, 'unit'))) $unitPriceCol = $col;

                if (!$archivedCol && ($lc === 'is_archived' || $lc === 'archived')) $archivedCol = $col;

            }

            $systemCol = $systemCol ?? 'agriculture_system_id';

            $componentCol = $componentCol ?? 'agriculture_component_id';

            $modelCol = $modelCol ?? 'agriculture_component_model_id';

            $quantityCol = $quantityCol ?? 'quantity';

            $unitPriceCol = $unitPriceCol ?? 'unit_price';

            $archivedCol = $archivedCol ?? 'is_archived';



            $rows = \DB::table('agriculture_system_components as asc')

                ->where("asc.{$systemCol}", $system->id)

                ->where("asc.{$archivedCol}", 0)

                ->get();



            $components = collect($rows)->map(function($r) use ($componentCol, $modelCol, $quantityCol, $unitPriceCol) {

                return [

                    'system_component_id' => $r->id,

                    'component_id' => $r->{$componentCol} ?? null,

                    'model_id' => $r->{$modelCol} ?? null,

                    'quantity' => $r->{$quantityCol} ?? null,

                    'unit_price' => $r->{$unitPriceCol} ?? null,

                ];

            })->values();



            // load any existing holder-specific copies

            $holderCopies = AgricultureSystemComponentHolder::where('agriculture_holder_id', $holder->id)

                ->whereIn('agriculture_system_component_id', $components->pluck('system_component_id')->toArray())

                ->get()->keyBy('agriculture_system_component_id');



            // merge values for view

            $merged = $components->map(function($c) use ($holderCopies) {

                $hc = $holderCopies->get($c['system_component_id']);

                return [

                    'system_component_id' => $c['system_component_id'],

                    'holder_component_id' => $hc ? $hc->id : null,

                    'component_id' => $c['component_id'],

                    'model_id' => $c['model_id'],

                    'quantity' => $hc ? $hc->quantity : $c['quantity'],

                    'unit_price' => $hc ? $hc->unit_price : $c['unit_price'],

                ];

            });



            return view('agriculture.user.edit-system-components', compact('holder', 'system', 'merged'));



        } catch (\Exception $e) {

            return back()->with('error', 'Error loading components: ' . $e->getMessage());

        }

    }



    /**

     * Update holder-specific system components (create or update copies)

     */

    public function updateSystemComponents(Request $request, $holderId, $systemId)
    {
        if (!Auth::guard('user')->user()) {
            return redirect()->route('login')->with('error', 'Please login to access this page.');
        }

        $request->validate([
            'system_component_id'   => 'required|array',
            'system_component_id.*' => 'required|integer',
            'quantity'               => 'array',
            'unit_price'             => 'array',
        ]);

        try {
            $holder = AgricultureHolder::findOrFail($holderId);

            $scIds      = $request->input('system_component_id', []);
            $quantities = $request->input('quantity', []);
            $unitPrices = $request->input('unit_price', []);

            $touchedScIds = [];

            foreach ($scIds as $i => $scId) {
                $qty = $quantities[$i] ?? null;
                $up  = $unitPrices[$i] ?? null;

                AgricultureSystemComponentHolder::updateOrCreate(
                    [
                        'agriculture_system_component_id' => $scId,
                        'agriculture_holder_id'            => $holder->id,
                    ],
                    [
                        'agriculture_system_id' => $systemId,
                        'quantity'               => $qty,
                        'unit_price'             => $up,
                        'is_archived'            => 0,
                    ]
                );

                $touchedScIds[] = $scId;
            }

            AgricultureSystemComponentHolder::where('agriculture_holder_id', $holder->id)
                ->whereIn('agriculture_system_component_id', function ($q) use ($systemId) {
                    $q->select('id')
                    ->from('agriculture_system_components')
                    ->where('agriculture_system_id', $systemId);
                })
                ->whereNotIn('agriculture_system_component_id', $touchedScIds)
                ->update(['is_archived' => 1]);

            return redirect()->route('agriculture-user.show', $holder->id)
                ->with('message', 'Holder system components updated successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Error updating components: ' . $e->getMessage());
        }
    }



    /**

     * Delete (archive) a holder-specific component entry

     */

    public function destroySystemComponent(Request $request, $holderId, $systemId, $holderComponentId)

    {

        // Authentication

        if (!Auth::guard('user')->user()) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);

            }

            return redirect()->route('login')->with('error', 'Please login to access this page.');

        }



        // Authorization (mirror other mutating methods)

        $userType = Auth::guard('user')->user()->user_type_id;

        if (!in_array($userType, [1, 2, 14, 15])) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'You do not have permission to remove holder components.'], 403);

            }

            return back()->with('error', 'You do not have permission to remove holder components.');

        }



        try {

            $hc = AgricultureSystemComponentHolder::where('id', $holderComponentId)

                ->where('agriculture_holder_id', $holderId)

                ->firstOrFail();



            // If already archived, return success for idempotency

            if (!empty($hc->is_archived)) {

                if ($request->ajax()) {

                    return response()->json(['success' => true, 'message' => 'Holder component already removed.']);

                }

                return redirect()->route('agriculture-user.show', $holderId)

                    ->with('message', 'Holder component already removed.');

            }



            $hc->update(['is_archived' => 1]);



            if ($request->ajax()) {

                return response()->json(['success' => true, 'message' => 'Holder component removed.']);

            }



            return redirect()->route('agriculture-user.show', $holderId)

                ->with('message', 'Holder component removed.');



        } catch (\Exception $e) {

            if ($request->ajax()) {

                return response()->json(['success' => false, 'message' => 'Error removing holder component: ' . $e->getMessage()], 500);

            }

            return back()->with('error', 'Error removing holder component: ' . $e->getMessage());

        }

    }

}
