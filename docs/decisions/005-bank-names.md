# 005. Names of banks

**Problem.** An IBAN has two characters of the bank. Banks change names, close, and new codes appear between releases.

**Facts** (see `docs/sources.md`). BNM publishes one current list without a history. It keeps the code when a bank
changes its name: `EX` was Eximbank and is now Intesa Sanpaolo Bank. Payment companies and the State Treasury are in
the same list.

**Choice.**
- The package has the current list of BNM and nothing else. All participants are included, not only banks.
- A renamed bank has the new name from the list. Old names are not kept.
- A closed bank that BNM removed from the list gives `null`, like any unknown code.
- An unknown code never makes an IBAN invalid: the list in the package can be older than a new bank.
- Names are official, in Romanian, and are not translated.

**Rejected.** A history of old names and closed banks: BNM publishes no such list, so the source would be memory or
the press. Loading the list from the site: it is a PDF with a changing address.

**Cost.** The list must be checked before each release. A name says who has the code, not that the account exists or
that the bank has a licence today.
