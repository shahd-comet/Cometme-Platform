<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Town;
use App\Models\TownHolder;
use App\Models\Household;
use App\Models\PublicStructure;
use App\Models\InternetUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\InternetSyncCompleted;
use App\Support\ActivityBatch;
use Illuminate\Support\Facades\Auth;
use DB;

class InternetHolderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        /**
         * this api should contains the following:
         * 1. Main users : meter number must be appeared.
         * 2. Sahred user : after getting the flag for him from here http://comet-me.info/api/energy-holder
         *    must take the name from the api (add is_main to internet is_main)
         * 3. Young holder: add his full name to add him as a new houshold on DB, then add his english name
         * 4. Main Public : meter number must be appeared.
         * 5. Sahred Public : after getting the flag from here http://comet-me.info/api/energy-holder
         *    must take the name from the api
         * 6. New Public Structures: add is_public flag to the internet flag to add them in the platform
         */

        return $this->getContractHolders();
    }

    /**
     * The "Get Internet Holders" button on the internet users page. Same sync as the API route,
     * but through the platform, so Employee Activities knows which employee pressed it.
     */
    public function syncFromPlatform()
    {
        if (!Auth::guard('user')->user()) {
            return response()->json(['error' => 'Please login to access this page.'], 401);
        }

        return $this->getContractHolders();
    }

    /**
     * Get Last Internet Users & Update Exists
     *
     * @return mixed
     */
    public function getContractHolders()
    {
        $response = Http::get('http://185.190.140.86/api/users/');

        if (!$response->successful()) {
            return response()->json(['error' => 'API unavailable'], 500);
        }

        $holders = $response->json();

        // Employee Activities: the whole sync is ONE line (who, how many new internet users and their names).
        ActivityBatch::sync('internet users', InternetUser::class, fn () => DB::transaction(function () use ($holders) {

            foreach ($holders as $holder) {

                // Skip comet employees
                if ($holder['user_group_name'] === 'Comet Employee') {
                    continue;
                }

                $userType = null;
                $userId = null;

                // Community
                $community = Community::where(
                    'arabic_name',
                    $holder['user_group_name']
                )->first();

                // Town
                $town = Town::where(
                    'comet_id',
                    $holder['comet_town_id']
                )->first();

                // TOWN HOLDER CASE
                if (!empty($holder['comet_town_id'])) {

                    if ($town) {

                        // Check API ID first, then Comet ID
                        $townHolder = TownHolder::where(
                            'api_id',
                            $holder['id']
                        )->first();

                        if (!$townHolder) {
                            $townHolder = TownHolder::where(
                                'comet_id',
                                $holder['comet_id']
                            )->first();
                        }

                        // Create only if it doesn't exist
                        if (!$townHolder) {

                            $lastCometId = TownHolder::latest('id')
                                ->value('comet_id');

                            if (!$lastCometId) {
                                $cometId = 'th1';
                            } else {
                                preg_match(
                                    '/^([a-zA-Z]+)(\d+)$/',
                                    $lastCometId,
                                    $matches
                                );

                                $prefix = $matches[1];
                                $number = (int) $matches[2];

                                $cometId = $prefix . ($number + 1);
                            }

                            $townHolder = new TownHolder();
                            $townHolder->comet_id = $cometId;
                        }

                        // Update existing or newly created TownHolder
                        $townHolder->api_id = $holder['id'];
                        $townHolder->arabic_name = trim(
                            $holder['holder_full_name']
                        );
                        $townHolder->phone_number = $holder['holder_mobile'];
                        $townHolder->town_id = $town->id;
                        $townHolder->has_internet = 1;

                        $townHolder->save();

                        $userType = 'town_holder';
                        $userId = $townHolder->id;
                    }

                } else if (
                    empty($holder['comet_town_id']) &&
                    (
                        $holder['is_community_internal'] == 1 ||
                        $holder['is_activist'] == 1
                    )
                ) {

                    if ($community) {

                        // Check API ID first, then Comet ID
                        $townHolder = TownHolder::where(
                            'api_id',
                            $holder['id']
                        )->first();

                        if (!$townHolder) {
                            $townHolder = TownHolder::where(
                                'comet_id',
                                $holder['comet_id']
                            )->first();
                        }

                        // Create only if it doesn't exist
                        if (!$townHolder) {

                            $lastCometId = TownHolder::latest('id')
                                ->value('comet_id');

                            if (!$lastCometId) {
                                $cometId = 'th1';
                            } else {
                                preg_match(
                                    '/^([a-zA-Z]+)(\d+)$/',
                                    $lastCometId,
                                    $matches
                                );

                                $prefix = $matches[1];
                                $number = (int) $matches[2];

                                $cometId = $prefix . ($number + 1);
                            }

                            $townHolder = new TownHolder();
                            $townHolder->comet_id = $cometId;
                        }

                        // Update existing or newly created TownHolder
                        $townHolder->api_id = $holder['id'];
                        $townHolder->arabic_name = trim(
                            $holder['holder_full_name']
                        );
                        $townHolder->phone_number = $holder['holder_mobile'];
                        $townHolder->community_id = $community->id;
                        $townHolder->has_internet = 1;
                        $townHolder->is_activist = $holder['is_activist'];
                        $townHolder->is_community_internal =
                            $holder['is_community_internal'];

                        $townHolder->save();

                        $userType = 'town_holder';
                        $userId = $townHolder->id;
                    }

                } else {

                    // PUBLIC STRUCTURE
                    if (
                        $holder['is_public_entity'] == 1 &&
                        empty($holder['comet_town_id'])
                    ) {

                        $publicUser = PublicStructure::where(
                            'comet_id',
                            trim((string) $holder['comet_id'])
                        )->first();

                        if (!$publicUser) {
                            \Illuminate\Support\Facades\Log::warning(
                                'Internet sync: public structure not found',
                                [
                                    'comet_id' => $holder['comet_id'],
                                    'holder_full_name' =>
                                        $holder['holder_full_name'],
                                ]
                            );

                            continue;
                        }

                        $publicUser->phone_number = $holder['holder_mobile'];
                        $publicUser->save();

                        $userType = 'public';
                        $userId = $publicUser->id;

                    } else if (
                        $holder['is_public_entity'] == 0 &&
                        empty($holder['comet_town_id'])
                    ) {

                        $household = Household::where(
                            'comet_id',
                            $holder['comet_id']
                        )->first();

                        if ($household) {
                            $household->phone_number = $holder['holder_mobile'];
                            $household->internet_system_status = 'Served';
                            $household->save();

                            $userType = 'household';
                            $userId = $household->id;
                        }
                    }
                }

                if (!$userType || !$userId) {
                    continue;
                }

                // INTERNET USER CREATION / UPDATE
                $column = match ($userType) {
                    'public'       => 'public_structure_id',
                    'household'    => 'household_id',
                    'town_holder'  => 'town_holder_id',
                };

                InternetUser::updateOrCreate(
                    [
                        'internet_status_id' => 1,
                        $column              => $userId,
                    ],
                    [
                        'start_date'          => $holder['created_on'],
                        'active'              => $holder['active'],
                        'last_purchase_date'  => $holder['last_purchase_date'],
                        'expired_gt_than_30d' => $holder['expired_gt_than_30d'],
                        'expired_gt_than_60d' => $holder['expired_gt_than_60d'],
                        'is_expire'           => $holder['is_expire'],
                        'paid'                => $holder['paid'],
                        'community_id'        => $community->id ?? null,
                        'town_id'             => $town->id ?? null,
                        'is_hotspot'          => $holder['is_hotspot'],
                        'is_ppp'              => $holder['is_ppp'],
                        'from_api'            => 1,
                        'is_archived'         => $holder['is_deleted'],
                        'number_of_people'    => $holder['port_limit'] ?? 1,
                    ]
                );

                // COMMUNITY UPDATES
                if ($community) {

                    if (is_null(
                        $community->internet_service_beginning_year
                    )) {
                        $community->internet_service_beginning_year =
                            Carbon::parse($holder['created_on'])->year;
                    }

                    $community->internet_service = 'Yes';
                    $community->save();
                }
            }
        }));

        // Send email after successful execution
        Mail::to([
            'leqa@comet-me.org',
            'shahd@comet-me.org',
            'ibrahim.m@comet-me.org',
            'arafat@comet-me.org',
            'mohammadhamshari@comet-me.org',
            'ahmadturkman@comet-me.org'
        ])->send(
            new InternetSyncCompleted(count($holders))
        );

        return response()->json(['status' => 'success']);
    }
}
