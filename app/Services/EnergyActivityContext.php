<?php

namespace App\Services;

use InvalidArgumentException;

class EnergyActivityContext
{
    private static array $sources = [];

    public static function source(): ?string
    {
        return self::$sources ? self::$sources[count(self::$sources) - 1] : null;
    }

    public static function run(string $source, callable $callback)
    {
        if (!in_array($source, ['web', 'automatic', 'import', 'api', 'console'], true)) {
            throw new InvalidArgumentException('Unsupported energy activity source.');
        }

        self::$sources[] = $source;
        try {
            return $callback();
        } finally {
            array_pop(self::$sources);
        }
    }
}
