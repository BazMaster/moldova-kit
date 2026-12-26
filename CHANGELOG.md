# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/). Before 1.0 a minor version may change the API.

## [Unreleased]

### Changed

- `json_encode()` now writes checked values as normalized strings instead of objects with a `value` field.
- Rates keep their decimal string and stale flag. The date is now a `YYYY-MM-DD` string.

## [0.2.0] - 2026-12-24

### Added

- `Iban::bankName()`: the official name of the bank, by the list of BNM of 21 December 2026. An unknown code gives
  `null` and does not make the IBAN invalid.
- Laravel: the command `moldova-kit:rates {date?}` loads the rates of a day into the cache and fails when BNM gives no
  fresh rates.

## [0.1.0] - 2026-12-23

### Added

- `Idnp` and `Idno`: format checks with a reason of rejection.
- `Iban`: check digits, bank code and formatting.
- `Phone`: one `+373` form, number type by the National Numbering Plan of 2026.
- `Bnm`: official exchange rates with a cache, a mark for stale rates and exact decimal conversion.
- `FakeData`: invented values for tests.
- Laravel 12 and 13: validation rules, `Bnm` facade, configuration, messages in English, Romanian and Russian.

[Unreleased]: https://github.com/BazMaster/moldova-kit/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/BazMaster/moldova-kit/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/BazMaster/moldova-kit/releases/tag/v0.1.0
