<?php

declare(strict_types=1);

namespace Pouya1364\DePlz\Tests;

use PHPUnit\Framework\TestCase;
use Pouya1364\DePlz\Confidence;
use Pouya1364\DePlz\GermanState;
use Pouya1364\DePlz\PLZ;

final class RangesTest extends TestCase
{
    public function test_ranges_are_sorted_in_bounds_and_do_not_overlap(): void
    {
        $previousTo = 1000;
        foreach (self::ranges() as [$from, $to]) {
            self::assertGreaterThan($previousTo, $from);
            self::assertGreaterThanOrEqual($from, $to);
            $previousTo = $to;
        }
        self::assertLessThanOrEqual(99998, $previousTo);
    }

    public function test_every_state_is_used_and_every_value_is_an_enum_case(): void
    {
        $states = [];
        foreach (self::ranges() as [, , $state, $confidence]) {
            self::assertNotNull(GermanState::tryFrom($state), $state);
            self::assertNotNull(Confidence::tryFrom($confidence), $confidence);
            $states[$state] = true;
        }
        self::assertCount(count(GermanState::cases()), $states);
        self::assertCount(16, $states);
    }

    public function test_the_only_gaps_are_the_unassigned_leitregionen(): void
    {
        $gaps = [];
        $previousTo = null;
        foreach (self::ranges() as [$from, $to]) {
            if ($previousTo !== null && $from > $previousTo + 1) {
                $gaps[] = [$previousTo + 1, $from - 1];
            }
            $previousTo = $to;
        }
        self::assertSame([[5000, 5999], [43000, 43999], [62000, 62999]], $gaps);
    }

    public function test_both_ends_of_every_range_resolve_to_its_state(): void
    {
        foreach (self::ranges() as [$from, $to, $state]) {
            foreach ([$from, $to] as $number) {
                $plz = sprintf('%05d', $number);
                self::assertSame($state, PLZ::getState($plz)?->value, $plz);
            }
        }
    }

    /** @return list<array{int, int, string, string}> */
    private static function ranges(): array
    {
        /** @var list<array{int, int, string, string}> $ranges */
        $ranges = require __DIR__.'/../src/Data/Ranges.php';

        return $ranges;
    }
}
