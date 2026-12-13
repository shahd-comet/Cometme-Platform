<?php

namespace Tests\Unit;

use App\Support\ActivityChanges;
use PHPUnit\Framework\TestCase;

class ActivityChangesTest extends TestCase
{
    /** @dataProvider sameValues */
    public function test_values_that_mean_the_same(array $pair): void
    {
        $this->assertTrue(ActivityChanges::same($pair[0], $pair[1]));
    }

    public function sameValues(): array
    {
        return [
            'null vs empty' => [[null, '']],
            'null vs spaces' => [[null, '  ']],
            'int vs string' => [[4, '4']],
            'trailing decimal zeros' => [['1.50', '1.5']],
            'whole decimal' => [['4.00', '4']],
            'midnight date' => [['2024-01-01', '2024-01-01 00:00:00']],
            'bool vs int' => [[true, 1]],
            'surrounding spaces' => [['Ali ', 'Ali']],
        ];
    }

    /** @dataProvider differentValues */
    public function test_values_that_differ(array $pair): void
    {
        $this->assertFalse(ActivityChanges::same($pair[0], $pair[1]));
    }

    public function differentValues(): array
    {
        return [
            'leading zero' => [['0599123456', '599123456']],
            'zero vs empty' => [['0', null]],
            'different status' => [[4, 5]],
            'date with time' => [['2024-01-01', '2024-01-01 10:00:00']],
            'integer tens' => [['10', '1']],
        ];
    }

    public function test_only_real_keeps_real_changes(): void
    {
        [$old, $new] = ActivityChanges::onlyReal(
            ['a' => null, 'b' => 'x', 'c' => '1.0'],
            ['a' => '', 'b' => 'y', 'c' => 1]
        );

        $this->assertSame(['b' => 'x'], $old);
        $this->assertSame(['b' => 'y'], $new);
    }
}
