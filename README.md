# de-plz for PHP

[![CI](https://github.com/pouya1364/de-plz-php/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/pouya1364/de-plz-php/actions/workflows/ci.yml)
[![Latest version](https://img.shields.io/packagist/v/pouya1364/de-plz.svg)](https://packagist.org/packages/pouya1364/de-plz)
[![Total downloads](https://img.shields.io/packagist/dt/pouya1364/de-plz.svg)](https://packagist.org/packages/pouya1364/de-plz)
[![PHP version](https://img.shields.io/packagist/dependency-v/pouya1364/de-plz/php.svg)](https://packagist.org/packages/pouya1364/de-plz)
[![License](https://img.shields.io/packagist/l/pouya1364/de-plz.svg)](LICENSE)

Validate a German postal code (Postleitzahl, PLZ) and find its federal state (Bundesland), without shipping or querying a full address dataset.

Most German forms and checkouts need to check a PLZ, and many need the Bundesland as well, for example for public holidays, shipping rules or statistics. This package answers both from a small built-in range table. It has no runtime dependencies and makes no network calls.

It is the PHP version of the npm package [de-plz](https://www.npmjs.com/package/de-plz) and returns the same results.

## Installation

```bash
composer require pouya1364/de-plz
```

Requires PHP 8.2 or newer.

Using Laravel? [pouya1364/de-plz-laravel](https://github.com/pouya1364/de-plz-laravel) adds a `GermanPlz` validation rule with English and German messages.

## Quick start

```php
use Pouya1364\DePlz\PLZ;

PLZ::isValid('10115'); // true
PLZ::isValid('1011');  // false, too short
PLZ::isValid('00000'); // false, outside the assigned range

PLZ::getState('10115'); // GermanState::BE
PLZ::getState('80331')?->value; // 'DE-BY'

PLZ::format(' 10115 '); // '10115'
PLZ::getZone('80331');  // 8
```

Pass PLZs as strings. As an integer, `01067` loses its leading zero and is no longer a valid PLZ.

## API

### `PLZ::isValid(string $input): bool`

Whether the input is exactly five digits in the assigned range `01001`–`99998`. This checks the format only. It does not mean that the specific PLZ has been assigned.

### `PLZ::getState(string $input): ?GermanState`

The most likely federal state, or `null` if the PLZ is invalid or lies in an unassigned region.

```php
PLZ::getState('50667'); // GermanState::NW (Köln)
PLZ::getState('abc');   // null
```

### `PLZ::lookup(string $input): PLZLookupResult`

Everything in one object, including the confidence.

```php
$result = PLZ::lookup('10115');

$result->valid;      // true
$result->state;      // GermanState::BE
$result->zone;       // 1
$result->confidence; // Confidence::Majority

$result->toArray();
// ['plz' => '10115', 'valid' => true, 'state' => 'DE-BE', 'zone' => 1, 'confidence' => 'majority']
```

For an invalid PLZ, `valid` is `false` and `state`, `zone` and `confidence` are `null`.

### `PLZ::format(string $input): string`

Removes surrounding whitespace and returns the PLZ. Throws an `InvalidArgumentException` if the result is not a valid PLZ. It never pads or truncates.

### `PLZ::getZone(string $input): ?int`

The Deutsche Post routing zone, which is the leading digit (0–9), or `null` if the PLZ is invalid.

### `GermanState`

A string enum with ISO 3166-2 codes as values.

| Case | Value | State | Case | Value | State |
|---|---|---|---|---|---|
| `BW` | `DE-BW` | Baden-Württemberg | `NI` | `DE-NI` | Niedersachsen |
| `BY` | `DE-BY` | Bayern | `NW` | `DE-NW` | Nordrhein-Westfalen |
| `BE` | `DE-BE` | Berlin | `RP` | `DE-RP` | Rheinland-Pfalz |
| `BB` | `DE-BB` | Brandenburg | `SL` | `DE-SL` | Saarland |
| `HB` | `DE-HB` | Bremen | `SN` | `DE-SN` | Sachsen |
| `HH` | `DE-HH` | Hamburg | `ST` | `DE-ST` | Sachsen-Anhalt |
| `HE` | `DE-HE` | Hessen | `SH` | `DE-SH` | Schleswig-Holstein |
| `MV` | `DE-MV` | Mecklenburg-Vorpommern | `TH` | `DE-TH` | Thüringen |

## Accuracy and known limitations

PLZ areas follow postal routing, not state borders. The range table breaks wherever the state changes between neighbouring PLZs, and returns the correct state for about 99.9% of delivery PLZs when checked against OpenPLZ API data.

What it can't get exactly right:

- **PLZs that span two states.** Some PLZs serve places on both sides of a border, for example `21039` and `22113` (Hamburg / Schleswig-Holstein), `19273` (Mecklenburg-Vorpommern / Niedersachsen), and `69434` (Baden-Württemberg / Hessen). One of the two states is returned.
- **Bulk-recipient and PO-box codes.** These have no delivery area and take the state of the surrounding range.

Every range is therefore reported with `Confidence::Majority` (`confidence: majority`).

The Leitregionen `05`, `43` and `62` are unassigned. PLZs in them pass `isValid()` but have no state.

## Data

Postal code data from [GeoNames](https://www.geonames.org), licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) (November 2026), condensed into ranges and checked against [OpenPLZ API](https://www.openplzapi.org) data.

The range table is maintained in the npm package. `src/Data/Ranges.php` is generated from it, so please report wrong states [there](https://github.com/pouya1364/de-plz/issues).

## Contributing

```bash
composer install
composer check   # tests, PHPStan and code style

# Regenerate the range table from a checkout of the npm package
php bin/generate-ranges.php path/to/npm/de-plz
```

## License

MIT © pouya1364. The postal code data is licensed under CC BY 4.0, see [Data](#data).
