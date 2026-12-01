<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;

class LocationController extends Controller
{
    public function index()
    {
        $regions = Region::query()
            ->select('id', 'english_name', 'arabic_name')
            ->with([
                'subRegions' => function ($query) {
                    $query->select(
                        'id',
                        'region_id',
                        'english_name',
                        'arabic_name'
                    )->orderBy('english_name');
                },

                'subRegions.communities' => function ($query) {
                    $query->select(
                        'id',
                        'sub_region_id',
                        'english_name',
                        'arabic_name'
                    )->orderBy('english_name');
                },

                'subRegions.communities.compounds' => function ($query) {
                    $query->select(
                        'id',
                        'community_id',
                        'english_name',
                        'arabic_name'
                    )->orderBy('english_name');
                },
            ])
            ->orderBy('english_name')
            ->get();

        return response()->json([
            'data' => $regions,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}