<?php

declare(strict_types=1);

namespace Pouya1364\DePlz;

use InvalidArgumentException;

final class PLZ
{
    /** What JavaScript's trim() removes. PHP's trim() differs: it strips NUL and misses Unicode whitespace. */
    private const WHITESPACE = '[\x{09}-\x{0D}\x{20}\x{A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]';

    /**
     * Whether the input is exactly five digits from 01001 to 99998.
     * Checks the format only, not whether the PLZ has been assigned.
     */
    public static function isValid(string $input): bool
    {
        return preg_match('/\A[0-9]{5}\z/', $input) === 1
            && (int) $input >= 1001
            && (int) $input <= 99998;
    }

    /**
     * The most likely federal state, or null if the PLZ is invalid or unassigned.
     * A few PLZs serve places in two states; for those one of the two is returned.
     */
    public static function getState(string $input): ?GermanState
    {
        return self::lookup($input)->state;
    }

    /** Validity, state, routing zone and confidence in one object. */
    public static function lookup(string $input): PLZLookupResult
    {
        if (! self::isValid($input)) {
            return new PLZLookupResult($input, false);
        }

        $range = self::findRange((int) $input);

        return new PLZLookupResult(
            $input,
            true,
            $range === null ? null : GermanState::from($range[2]),
            (int) $input[0],
            $range === null ? null : Confidence::from($range[3]),
        );
    }

    /**
     * Trims surrounding whitespace. Never pads or truncates.
     *
     * @throws InvalidArgumentException if the result is not a valid PLZ
     */
    public static function format(string $input): string
    {
        // preg_replace() returns null for invalid UTF-8, which is not a valid PLZ either.
        $trimmed = preg_replace('/\A'.self::WHITESPACE.'+|'.self::WHITESPACE.'+\z/u', '', $input) ?? '';

        if (! self::isValid($trimmed)) {
            throw new InvalidArgumentException("Invalid PLZ: \"$input\". Expected a 5-digit German postal code.");
        }

        return $trimmed;
    }

    /** The Deutsche Post routing zone (leading digit, 0-9), or null if the PLZ is invalid. */
    public static function getZone(string $input): ?int
    {
        return self::isValid($input) ? (int) $input[0] : null;
    }

    /** @return array{int, int, string, string}|null */
    private static function findRange(int $plz): ?array
    {
        /** @var list<array{int, int, string, string}>|null $ranges */
        static $ranges = null;
        if ($ranges === null) {
            /** @var list<array{int, int, string, string}> $ranges */
            $ranges = require __DIR__.'/Data/Ranges.php';
        }

        $low = 0;
        $high = count($ranges) - 1;
        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            if ($plz < $ranges[$middle][0]) {
                $high = $middle - 1;
            } elseif ($plz > $ranges[$middle][1]) {
                $low = $middle + 1;
            } else {
                return $ranges[$middle];
            }
        }

        return null;
    }
}
