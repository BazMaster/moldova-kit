# Progress

## Done and checked

- Research: sources of all rules, behaviour of the BNM service (`docs/sources.md`).
- IDNP, IDNO, IBAN, phones, exchange rates, invented values, Laravel layer.
- Independent test (black box and mutations) and two rounds of independent review; no serious finding is left.
- A new user tried the README in a plain PHP project and in Laravel 13; the unclear parts are fixed.
- Live request to BNM from GitHub Actions ("Live check of BNM", 23 December 2026).
- v0.1.0 is released and was installed from GitHub in an empty project and in a new Laravel 13 application.

- Version 0.2.0: names of banks from the current list of BNM, command `moldova-kit:rates`.
- The command ran once against the real BNM from GitHub Actions in a new Laravel 13 application (24 December 2026):
  40 currencies, then the cache, an outage and a wrong date.
- v0.2.0 is released. It was installed by the README in new Laravel 12 and 13 applications; the command was checked there
  with an invented BNM server: success, cache, stale rates, outage and a wrong date.

- The package is on Packagist since 24 December 2026, and the README files no longer need the `composer config` line.

- The Laravel form request example was checked in a Laravel 13 application with synthetic input: valid values were
  normalized and saved by a temporary model, and invalid input returned HTTP 422.

## In progress

- Nothing.

## Next step

- `docs/ROADMAP.md` and the open issues.
