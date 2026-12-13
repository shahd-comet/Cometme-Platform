<?php

namespace App\Models\Concerns;

use App\Services\EnergyDonorActivityLogger;
use App\Support\ActivityChanges;

trait TracksEnergyDonorActivity
{
    public static function bootTracksEnergyDonorActivity()
    {
        static::created(function ($meter) {
            app(EnergyDonorActivityLogger::class)->record(
                $meter,
                'create',
                [],
                ActivityChanges::withoutEmpty($meter->donorActivityValues($meter->getAttributes()))
            );
        });

        static::updated(function ($meter) {
            $new = $meter->donorActivityValues($meter->getChanges());

            // Ignore saves that only change timestamps.
            if ($new === []) {
                return;
            }

            $old = [];
            foreach ($new as $field => $value) {
                $old[$field] = $meter->getRawOriginal($field);
            }

            // Skip values that were only rewritten in another form (null -> '', 1.50 -> 1.5).
            [$old, $new] = ActivityChanges::onlyReal($old, $new);
            if ($new === []) {
                return;
            }

            $action = 'update';
            if (array_key_exists('is_archived', $new)) {
                if ((string) $new['is_archived'] === '1') {
                    $action = 'archive';
                } elseif ((string) ($old['is_archived'] ?? '') === '1'
                    && (string) $new['is_archived'] === '0') {
                    $action = 'restore';
                }
            }

            app(EnergyDonorActivityLogger::class)->record(
                $meter, $action, $old, $new
            );
        });

        static::deleted(function ($meter) {
            app(EnergyDonorActivityLogger::class)->record(
                $meter,
                'delete',
                $meter->donorActivityValues($meter->getAttributes()),
                []
            );
        });
    }

    // Keep each model write and its audit row on the same transaction/connection.
    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            return parent::save($options);
        });
    }

    public function delete()
    {
        return $this->getConnection()->transaction(function () {
            return parent::delete();
        });
    }

    protected function donorActivityValues(array $values): array
    {
        unset(
            $values[$this->getKeyName()],
            $values[$this->getCreatedAtColumn()],
            $values[$this->getUpdatedAtColumn()]
        );

        // Never include credentials or verification fields in audit snapshots.
        foreach (array_keys($values) as $field) {
            if (preg_match('/password|token|secret|verification|(^|_)code($|_)/i', $field)) {
                unset($values[$field]);
            }
        }

        return $values;
    }
}
