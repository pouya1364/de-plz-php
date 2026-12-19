# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- PHP port of the npm package [de-plz](https://www.npmjs.com/package/de-plz) 0.2.0, with the same range data and results.
- `PLZ::isValid()`, `PLZ::format()` and `PLZ::getZone()` for validation, trimming and routing zones.
- `PLZ::getState()` and `PLZ::lookup()` for federal-state lookup with a confidence field.
