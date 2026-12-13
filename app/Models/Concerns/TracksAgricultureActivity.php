<?php

namespace App\Models\Concerns;

use App\Services\EmployeeActivityLogger;
use App\Support\ActivityChanges;

trait TracksAgricultureActivity
{
    public static function bootTracksAgricultureActivity()
    {
        static::created(function ($holder) {
            app(EmployeeActivityLogger::class)->agriculture(
                $holder,
                'create',
                [],
                ActivityChanges::withoutEmpty($holder->activityValues($holder->getAttributes()))
            );
        });

        static::updated(function ($holder) {
            $new = $holder->activityValues($holder->getChanges());

            // Ignore saves that only change timestamps.
            if ($new === []) {
                return;
            }

            $old = [];
            foreach ($new as $field => $value) {
                $old[$field] = $holder->getRawOriginal($field);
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

            app(EmployeeActivityLogger::class)->agriculture(
                $holder, $action, $old, $new
            );
        });

        static::deleted(function ($holder) {
            app(EmployeeActivityLogger::class)->agriculture(
                $holder,
                'delete',
                $holder->activityValues($holder->getAttributes()),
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

    protected function activityValues(array $values): array
    {
        unset(
            $values[$this->getKeyName()],
            $values[$this->getCreatedAtColumn()],
            $values[$this->getUpdatedAtColumn()],
            $values['qrcode_path']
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
