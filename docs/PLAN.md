# Plan of v0.1.0

**Goal.** A small PHP package that checks Moldovan IDs, bank accounts and phone numbers and gives the official
exchange rates, useful right after installation.

**Out of scope.** e-Factura, payments, MPass, public holidays, CUATM.

## Architecture

| Part | Content |
|---|---|
| `src/Value.php`, `Reason`, `InvalidValue` | Base of all checked values, reasons of rejection |
| `src/Identity`, `src/Banking`, `src/Phone` | `Idnp`, `Idno`, `Iban`, `Phone` with the numbering plan |
| `src/Rates` | `BnmClient` (HTTP), `BnmXml` (reading), `RateCache`, `Bnm` (rules of freshness), `Rate`, `RateSheet` |
| `src/Testing` | `FakeData` |
| `src/Laravel`, `config`, `lang` | Service provider, facade, validation rules, messages in en, ro, ru |

The core uses PSR-18, PSR-17, PSR-16 and PSR-20. Only `src/Laravel` may use Laravel.

## Stages

| Stage | Ready when |
|---|---|
| 1. Research | Every rule has a source in `docs/sources.md` |
| 2. IDNP, IDNO, IBAN | Valid and invalid values are tested, each rejection has a reason |
| 3. Phones | All codes of the 2026 plan, one normal form |
| 4. Rates | Weekend, nominal, outage and broken answer are tested, no floats |
| 5. Laravel | Rules, configuration and messages work on Laravel 12 and 13 |
| 6. Documentation | README in three languages, a new user can start from it |
| 7. Release | Independent review, green CI, v0.1.0 installed in an empty project |

## Risks

| Risk | Answer |
|---|---|
| No official check digit algorithm | Check the format only and say so |
| BNM changes or stops the XML service | Strict reading, last known rate, clear exceptions |
| The numbering plan changes | One table in `NumberingPlan`, source with a date |
