# 006. JSON output

**Problem.** A checked value becomes an object with a single field. A rate includes a PHP date object.

**Options.** Keep those objects or define a format for API clients.

**Choice.** A checked value is its normalized string. A rate keeps `currency`, `nominal`, `value`, `date` and
`isStale`. The amount stays a string so it keeps all its decimals. The date uses the rate's own calendar day.

**Cost.** Clients that read `value` from a checked value or `date.date` from a rate must update their code.
