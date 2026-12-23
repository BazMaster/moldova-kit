# 002. Decimal numbers and test tools

**Problem.** Rates must not be floats. Tests must run on PHP 8.3, 8.4 and 8.5.

**Decimal options.** `ext-bcmath`: not installed everywhere, and rounding only since PHP 8.4. Own code: easy to get
wrong. `brick/math`: pure PHP, and Laravel already depends on it.
**Choice.** `brick/math`, only inside `Rate`. The public API uses strings, so the library can be replaced.
**Cost.** One dependency. The version range is wide, because Laravel 12 and 13 need different ones.

**Test options.** Pest 5 needs PHP 8.4, PHPUnit 13 too. Pest 4 and PHPUnit 12 work on PHP 8.3.
**Choice.** PHPUnit 12: one tool less, and the same version on every PHP.
**Cost.** An upgrade is needed when PHP 8.3 is dropped.
