<?php

declare(strict_types=1);

namespace Pouya1364\DePlz\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pouya1364\DePlz\Confidence;
use Pouya1364\DePlz\GermanState;
use Pouya1364\DePlz\PLZ;

final class PLZTest extends TestCase
{
    #[DataProvider('validPlzs')]
    public function test_accepts_valid_plz(string $plz): void
    {
        self::assertTrue(PLZ::isValid($plz));
        self::assertSame($plz, PLZ::format($plz));
    }

    /** @return iterable<array{string}> */
    public static function validPlzs(): iterable
    {
        yield ['10115'];
        yield ['80331'];
        yield 'lowest' => ['01001'];
        yield 'bulk recipient' => ['01053'];
        yield 'TU Dresden' => ['01062'];
        yield 'leading zero' => ['01067'];
        yield 'unassigned Leitregion' => ['05123'];
        yield 'highest' => ['99998'];
    }

    #[DataProvider('invalidPlzs')]
    public function test_rejects_invalid_plz_everywhere(string $input): void
    {
        self::assertFalse(PLZ::isValid($input));
        self::assertNull(PLZ::getState($input));
        self::assertNull(PLZ::getZone($input));
        self::assertSame(
            ['plz' => $input, 'valid' => false, 'state' => null, 'zone' => null, 'confidence' => null],
            PLZ::lookup($input)->toArray(),
        );
    }

    /** @return iterable<array{string}> */
    public static function invalidPlzs(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['1011'];
        yield 'leading zero lost' => ['1067'];
        yield 'too long' => ['101155'];
        yield 'letters' => ['ABCDE'];
        yield 'short letters' => ['abc'];
        yield 'trailing letter' => ['1011A'];
        yield 'all zeros' => ['00000'];
        yield 'unused 00xxx' => ['00999'];
        yield 'just below the range' => ['01000'];
        yield 'just above the range' => ['99999'];
        yield 'only whitespace' => ['     '];
        yield 'surrounding whitespace' => [' 10115 '];
        yield 'trailing newline' => ["10115\n"];
        yield 'inner space' => ['10 15'];
        yield 'negative' => ['-1011'];
        yield 'decimal' => ['10.15'];
        yield 'exponent' => ['101e2'];
        yield 'Arabic-Indic digits' => ['١٠١١٥'];
        yield 'fullwidth digits' => ['１０１１５'];
        yield 'NUL byte' => ["10115\0"];
        yield 'invalid UTF-8' => ["1011\xFF"];
    }

    #[DataProvider('paddedPlzs')]
    public function test_format_trims_the_same_whitespace_as_javascript(string $input): void
    {
        self::assertSame('10115', PLZ::format($input));
    }

    /** @return iterable<array{string}> */
    public static function paddedPlzs(): iterable
    {
        yield 'spaces' => [' 10115 '];
        yield 'newline' => ["10115\n"];
        yield 'ASCII whitespace' => ["\t\v\f\r\n10115\t\v\f\r\n"];
        yield 'no-break space' => ["\u{00A0}10115\u{00A0}"];
        yield 'other Unicode whitespace' => ["\u{1680}\u{2000}\u{200A}\u{2028}10115\u{2029}\u{202F}\u{205F}\u{3000}"];
        yield 'byte order mark' => ["\u{FEFF}10115"];
    }

    #[DataProvider('unformattablePlzs')]
    public function test_format_throws_instead_of_guessing(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid PLZ: \"$input\". Expected a 5-digit German postal code.");

        PLZ::format($input);
    }

    /** @return iterable<array{string}> */
    public static function unformattablePlzs(): iterable
    {
        yield 'empty' => [''];
        yield 'never pads' => ['1011'];
        yield 'letters' => ['abcde'];
        yield 'never truncates' => ['101155'];
        yield 'out of range' => [' 00999 '];
        yield 'NUL byte, which PHP trim() would remove' => ["10115\0"];
        yield 'zero-width space, not whitespace in JavaScript' => ["10115\u{200B}"];
        yield 'invalid UTF-8' => ["10115\xFF"];
    }

    #[DataProvider('zones')]
    public function test_zone_is_the_leading_digit(string $plz, int $zone): void
    {
        self::assertSame($zone, PLZ::getZone($plz));
    }

    /** @return iterable<array{string, int}> */
    public static function zones(): iterable
    {
        yield ['01067', 0];
        yield ['10115', 1];
        yield ['80331', 8];
        yield ['99998', 9];
    }

    #[DataProvider('referencePlzs')]
    public function test_finds_the_state_of_real_postal_codes(string $plz, string $state): void
    {
        self::assertSame($state, PLZ::getState($plz)?->value);
    }

    /**
     * Same list as tests/reference.test.ts and tests/lookup.test.ts in the npm package.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function referencePlzs(): iterable
    {
        $reference = [
            'DE-BB' => '01945 03046 03075 04910 12529 14467 15230 16225 17268 17291 17326 19309 19322 19348',
            'DE-BE' => '10115 12347 13355 14129 14193',
            'DE-BW' => '68159 69117 70173 76131 79098 88045 88147 89073 97877 97900 97980',
            'DE-BY' => '63739 80331 87435 88131 89231 89407 90402 96047 97070 97892',
            'DE-HB' => '27568 27580 28195 28779',
            'DE-HE' => '34117 36037 37242 60311 65549 65589 65627 68519 68623 69239 69509',
            'DE-HH' => '20095 21031 22087 22765 27499',
            'DE-MV' => '17033 17248 18055 19053 23936 23966',
            'DE-NI' => '21244 21680 26122 28832 30159 31535 31536 34346 37073 38100 48455 48499 49074',
            'DE-NW' => '32052 33602 37696 40210 48143 48485 49477 50667 53111 57072 59955 59964',
            'DE-RP' => '51598 53424 53474 54290 55116 55257 56068 57518 57610 65558 66482 66953 67655 76829',
            'DE-SH' => '21465 22846 22926 23552 24103 25813 27498',
            'DE-SL' => '66111 66424 66538 66740',
            'DE-SN' => '01053 01062 01067 02625 04103 07919 07952 07985 08056 09111',
            'DE-ST' => '06108 29410 38820 38855 39104 39576',
            'DE-TH' => '04600 06567 07545 07743 36433 37308 96515 98527 99084 99998',
        ];
        foreach ($reference as $state => $plzs) {
            foreach (explode(' ', $plzs) as $plz) {
                yield "$plz is in $state" => [$plz, $state];
            }
        }

        // These serve places in two states. Pinned to keep results stable between releases.
        foreach (['21039' => 'DE-HH', '22113' => 'DE-HH', '22145' => 'DE-HH', '59969' => 'DE-NW'] as $plz => $state) {
            yield "border-spanning $plz stays $state" => [(string) $plz, $state];
        }
    }

    #[DataProvider('unassignedPlzs')]
    public function test_unassigned_leitregion_is_valid_but_has_no_state(string $plz, int $zone): void
    {
        self::assertNull(PLZ::getState($plz));
        self::assertSame(
            ['plz' => $plz, 'valid' => true, 'state' => null, 'zone' => $zone, 'confidence' => null],
            PLZ::lookup($plz)->toArray(),
        );
    }

    /** @return iterable<array{string, int}> */
    public static function unassignedPlzs(): iterable
    {
        yield ['05000', 0];
        yield ['05123', 0];
        yield ['05999', 0];
        yield ['43000', 4];
        yield ['43999', 4];
        yield ['62000', 6];
        yield ['62999', 6];
    }

    public function test_lookup_returns_full_metadata(): void
    {
        $result = PLZ::lookup('10115');

        self::assertSame('10115', $result->plz);
        self::assertTrue($result->valid);
        self::assertSame(GermanState::BE, $result->state);
        self::assertSame(1, $result->zone);
        self::assertSame(Confidence::Majority, $result->confidence);
    }

    public function test_result_has_the_same_json_shape_as_the_npm_package(): void
    {
        $json = '{"plz":"10115","valid":true,"state":"DE-BE","zone":1,"confidence":"majority"}';

        self::assertSame($json, json_encode(PLZ::lookup('10115')->toArray()));
        self::assertSame($json, json_encode(PLZ::lookup('10115')));
    }
}
