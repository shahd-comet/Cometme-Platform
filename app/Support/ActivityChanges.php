<?php

namespace App\Support;

/**
 * Decides which field changes are real, so the activity log does not record
 * saves that only rewrite the same value in a different form
 * (null vs '', '1.50' vs '1.5', '2024-01-01' vs '2024-01-01 00:00:00', trailing spaces).
 */
class ActivityChanges
{
    /**
     * Keep only the fields whose old and new values really differ.
     *
     * @return array{0: array, 1: array} [old, new]
     */
    public static function onlyReal(array $old, array $new): array
    {
        foreach (array_keys($new) as $field) {
            if (array_key_exists($field, $old) && self::same($old[$field], $new[$field])) {
                unset($old[$field], $new[$field]);
            }
        }

        return [$old, $new];
    }

    /**
     * Drop empty fields (null / blank text) from a create snapshot.
     */
    public static function withoutEmpty(array $values): array
    {
        return array_filter($values, function ($value) {
            return self::normalize($value) !== null;
        });
    }

    public static function same($a, $b): bool
    {
        return self::normalize($a) === self::normalize($b);
    }

    private static function normalize($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        // A date stored with a midnight time is the same date.
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[ T]00:00:00(\.0+)?$/', $value, $m)) {
            return $m[1];
        }

        // '1.50' and '1.5', '4.0' and '4' are the same number.
        // Leading zeros are kept on purpose: '0599…' and '599…' differ (phone numbers, IDs).
        if (preg_match('/^-?\d+\.\d+$/', $value)) {
            $value = rtrim(rtrim($value, '0'), '.');
        }

        return $value;
    }
}
