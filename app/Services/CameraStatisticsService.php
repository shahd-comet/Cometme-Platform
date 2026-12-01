<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CameraStatisticsService
{
    public function getSummaryTotals(): array
    {
        $initiallyInstalled = (int) DB::table('camera_community_types')
            ->join(
                'camera_communities',
                'camera_community_types.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->sum('camera_community_types.number');

        $added = (int) DB::table('camera_community_additions')
            ->join(
                'camera_communities',
                'camera_community_additions.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->sum('camera_community_additions.number_of_cameras');

        $replaced = (int) DB::table('camera_community_replacements')
            ->join(
                'camera_communities',
                'camera_community_replacements.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->sum('camera_community_replacements.new_camera_count');

        $totalRemoved = (int) DB::table('camera_community_returned')
    ->join(
        'camera_communities',
        'camera_community_returned.camera_community_id',
        '=',
        'camera_communities.id'
    )
    ->where('camera_communities.is_archived', 0)
    ->sum('camera_community_returned.number_of_cameras');

$returnedToComet = (int) DB::table('camera_community_returned')
    ->join(
        'camera_communities',
        'camera_community_returned.camera_community_id',
        '=',
        'camera_communities.id'
    )
    ->where('camera_communities.is_archived', 0)
    ->where('camera_community_returned.status', 2)
    ->sum('camera_community_returned.number_of_cameras');

        $damaged = (int) DB::table(
            'all_camera_incident_damaged_equipment'
        )
            ->where('incident_equipment_id', 31)
            ->sum('count');

$totals = $this->calculateValues(
    $initiallyInstalled,
    $added,
    $damaged,
    $replaced,
    $returnedToComet
);

        return [
    'installed' => $initiallyInstalled,
    'added' => $added,
    'damaged' => $damaged,
    'replaced' => $replaced,

    'removed' => $totalRemoved,
    'returned_to_comet' => $returnedToComet,

    'total_current' => $totals['total_current'],
    'total_ever' => $totals['total_ever'],
'total_served_towns' => DB::table('camera_communities')
    ->where('is_archived', 0)
    ->whereNotNull('town_id')
    ->distinct()
    ->count('town_id'),

'total_town_cameras' => DB::table('camera_community_types')
    ->join(
        'camera_communities',
        'camera_community_types.camera_community_id',
        '=',
        'camera_communities.id'
    )
    ->where('camera_communities.is_archived', 0)
    ->whereNotNull('camera_communities.town_id')
    ->sum('camera_community_types.number'),
];
    }

    public function installedSelects(): array
{
    return [
        DB::raw('(
            SELECT COALESCE(SUM(cct.number), 0)
            FROM camera_community_types cct
            INNER JOIN camera_communities cc
                ON cc.id = cct.camera_community_id
            WHERE cc.is_archived = 0
            AND (
                (
                    camera_communities.compound_id IS NOT NULL
                    AND cc.compound_id =
                        camera_communities.compound_id
                    AND cc.community_id =
                        camera_communities.community_id
                )
                OR
                (
                    camera_communities.compound_id IS NULL
                    AND cc.id = camera_communities.id
                )
            )
        ) as initially_installed_cameras'),

        DB::raw('(
            SELECT COALESCE(SUM(cca.number_of_cameras), 0)
            FROM camera_community_additions cca
            INNER JOIN camera_communities cc
                ON cc.id = cca.camera_community_id
            WHERE cc.is_archived = 0
            AND (
                (
                    camera_communities.compound_id IS NOT NULL
                    AND cc.compound_id =
                        camera_communities.compound_id
                    AND cc.community_id =
                        camera_communities.community_id
                )
                OR
                (
                    camera_communities.compound_id IS NULL
                    AND cc.id = camera_communities.id
                )
            )
        ) as added_cameras'),

        DB::raw('(
            SELECT COALESCE(SUM(ccr.new_camera_count), 0)
            FROM camera_community_replacements ccr
            INNER JOIN camera_communities cc
                ON cc.id = ccr.camera_community_id
            WHERE cc.is_archived = 0
            AND (
                (
                    camera_communities.compound_id IS NOT NULL
                    AND cc.compound_id =
                        camera_communities.compound_id
                    AND cc.community_id =
                        camera_communities.community_id
                )
                OR
                (
                    camera_communities.compound_id IS NULL
                    AND cc.id = camera_communities.id
                )
            )
        ) as replaced_cameras'),

        DB::raw('(
            SELECT COALESCE(SUM(ccret.number_of_cameras), 0)
            FROM camera_community_returned ccret
            INNER JOIN camera_communities cc
                ON cc.id = ccret.camera_community_id
            WHERE cc.is_archived = 0
            AND ccret.status = 2
            AND (
                (
                    camera_communities.compound_id IS NOT NULL
                    AND cc.compound_id =
                        camera_communities.compound_id
                    AND cc.community_id =
                        camera_communities.community_id
                )
                OR
                (
                    camera_communities.compound_id IS NULL
                    AND cc.id = camera_communities.id
                )
            )
        ) as removed_cameras'),

        DB::raw('(
            SELECT CASE
                WHEN camera_communities.compound_id IS NOT NULL
                    THEN 0
                ELSE COALESCE(SUM(acide.count), 0)
            END
            FROM all_camera_incident_damaged_equipment acide
            INNER JOIN all_camera_incidents aci
                ON acide.all_camera_incident_id = aci.id
            INNER JOIN all_incidents ai
                ON ai.id = aci.all_incident_id
            WHERE acide.incident_equipment_id = 31
            AND ai.service_type_id = 4
            AND ai.is_archived = 0
            AND (
                (
                    camera_communities.community_id IS NOT NULL
                    AND aci.community_id =
                        camera_communities.community_id
                )
                OR
                (
                    camera_communities.repository_id IS NOT NULL
                    AND aci.repository_id =
                        camera_communities.repository_id
                )
            )
        ) as damaged_cameras'),
    ];
}
    public function calculateTotals($row): array
    {
        $initiallyInstalled = (int) (
            $row->initially_installed_cameras ?? 0
        );

        $added = (int) ($row->added_cameras ?? 0);
        $damaged = (int) ($row->damaged_cameras ?? 0);
        $replaced = (int) ($row->replaced_cameras ?? 0);
        $removed = (int) ($row->removed_cameras ?? 0);

        $totals = $this->calculateValues(
            $initiallyInstalled,
            $added,
            $damaged,
            $replaced,
            $removed
        );

        return [
            'initially_installed_cameras' => $initiallyInstalled,
            'added_cameras' => $added,
            'damaged_cameras' => $damaged,
            'replaced_cameras' => $replaced,
            'removed_cameras' => $removed,
            'total_current' => $totals['total_current'],
            'total_ever' => $totals['total_ever'],

        ];
        
    }

    public function calculateValues(
        int $initiallyInstalled,
        int $added,
        int $damaged,
        int $replaced,
        int $removed
    ): array {
        return [
            'total_current' => $initiallyInstalled
                + $added
                + $replaced
                - $damaged
                - $removed,

            'total_ever' => $initiallyInstalled
                + $added
                + $replaced,
        ];
    }

    public function returnedByCommunity()
    {
        return DB::table('camera_community_returned')
            ->join(
                'camera_communities',
                'camera_community_returned.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->leftJoin(
                'communities',
                'camera_communities.community_id',
                '=',
                'communities.id'
            )
            ->leftJoin(
                'regions',
                'communities.region_id',
                '=',
                'regions.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->whereNotNull('camera_communities.community_id')
            ->where('camera_community_returned.status', 2)
            ->select(
                'regions.english_name as region',
                'communities.english_name as community',
                DB::raw('
                    COALESCE(
                        SUM(
                            camera_community_returned.number_of_cameras
                        ),
                        0
                    ) as returned
                ')
            )
            ->groupBy(
                'regions.english_name',
                'communities.english_name'
            )
            ->get();
    }

    public function returnedByRepository()
    {
        return DB::table('camera_community_returned')
            ->join(
                'camera_communities',
                'camera_community_returned.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->leftJoin(
                'repositories',
                'camera_communities.repository_id',
                '=',
                'repositories.id'
            )
            ->leftJoin(
                'regions',
                'repositories.region_id',
                '=',
                'regions.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->whereNotNull('camera_communities.repository_id')
            ->where('camera_community_returned.status', 2)
            ->select(
                'regions.english_name as region',
                'repositories.name as community',
                DB::raw('
                    COALESCE(
                        SUM(
                            camera_community_returned.number_of_cameras
                        ),
                        0
                    ) as returned
                ')
            )
            ->groupBy(
                'regions.english_name',
                'repositories.name'
            )
            ->get();
    }

    public function returnedByTown()
    {
        return DB::table('camera_community_returned')
            ->join(
                'camera_communities',
                'camera_community_returned.camera_community_id',
                '=',
                'camera_communities.id'
            )
            ->leftJoin(
                'towns',
                'camera_communities.town_id',
                '=',
                'towns.id'
            )
            ->leftJoin(
                'regions',
                'towns.region_id',
                '=',
                'regions.id'
            )
            ->where('camera_communities.is_archived', 0)
            ->whereNotNull('camera_communities.town_id')
            ->where('camera_community_returned.status', 2)
            ->select(
                'regions.english_name as region',
                'towns.english_name as community',
                DB::raw('COALESCE(SUM(camera_community_returned.number_of_cameras), 0) as returned')
            )
            ->groupBy(
                'regions.english_name',
                'towns.english_name'
            )
            ->get();
    }
}