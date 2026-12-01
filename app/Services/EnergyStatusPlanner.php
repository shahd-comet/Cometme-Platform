<?php

namespace App\Services;

class EnergyStatusPlanner
{
    /**
     * Calculate the existing two-pass sync result without persisting intermediate states.
     * Input meters and links must contain active rows only, in their original query order.
     * System status takes precedence first; shared links then override it as before.
     */
    public static function build(array $meters, array $systemStatuses, array $links): array
    {
        $desired = [];
        $sharedHouseholds = [];
        $sharedPublics = [];
        $linksByMain = [];

        foreach ($meters as $meter) {
            $id = $meter['id'];
            $systemId = $meter['energy_system_id'] ?? null;
            $desired[$id] = $meter['energy_system_status_id'] ?? null;
            if ($systemId !== null && isset($systemStatuses[$systemId])) {
                $desired[$id] = $systemStatuses[$systemId];
            }

            if (($meter['is_main'] ?? null) !== 'No') {
                continue;
            }
            $community = $meter['community_id'] ?? null;
            if (!empty($meter['household_id'])) {
                $sharedHouseholds[self::key($meter['household_id'], $community)][] = $id;
            }
            if (!empty($meter['public_structure_id'])) {
                $sharedPublics[self::key($meter['public_structure_id'], $community)][] = $id;
            }
        }

        foreach ($links as $link) {
            $linksByMain[$link['energy_user_id']][] = $link;
        }

        // The original controller loads main statuses once after the system pass.
        // Keep that snapshot to preserve its behavior for chained/multiple links.
        $mainStatuses = $desired;
        foreach ($meters as $meter) {
            $id = $meter['id'];
            $status = $mainStatuses[$id];
            if ($status === null) {
                continue;
            }

            foreach ($linksByMain[$id] ?? [] as $link) {
                $community = $link['community_id'] ?? null;
                if (!empty($link['household_id'])) {
                    foreach ($sharedHouseholds[self::key($link['household_id'], $community)] ?? [] as $sharedId) {
                        $desired[$sharedId] = $status;
                    }
                }
                if (!empty($link['public_structure_id'])) {
                    foreach ($sharedPublics[self::key($link['public_structure_id'], $community)] ?? [] as $sharedId) {
                        $desired[$sharedId] = $status;
                    }
                }
            }
        }

        return $desired;
    }

    private static function key($holderId, $communityId): string
    {
        return (string) (int) $holderId . ':'
            . ($communityId === null ? 'null' : (string) (int) $communityId);
    }
}
