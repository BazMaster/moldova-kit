# Sources of the rules

Every rule in this package comes from an official text. "Read" means the document itself was opened.
"Not read" means that only a search result was seen, and says what the rule rests on instead.

## IDNP (personal number)

- **Rule used:** 13 digits, the first is 2.
- **Source:** Government Decision 236 of 6 May 2026, annex 1, point 25.1, Monitorul Oficial 206-209 of 14 May 2026.
  [PDF, page 140](https://monitorul.gov.md/flow/services/view.php?doc=DgKVtGJUhrvhDH5nqwSL.pdf&format=pdf&subfolder=May2026/).
  Read on 2026-12-23. It replaces Government Decision 333/2002.
- **Text:** "format din 13 cifre, dispuse în ordine strictă: „2" + „AAA" + „XXX" + „YYYYY" + „K""
- AAA: last three digits of the year when the number was assigned (not the year of birth). XXX: code of the
  registration office. YYYYY: serial number. K: check digit.
- **Check digit is not verified.** The decision names it but does not say how to calculate it.

## IDNO (number of a legal unit)

- **Rule used:** 13 digits, the first is 1.
- **Source:** Government Decision 955 of 28 December 2022, point 26(1), Monitorul Oficial 21-22 of 26 January 2023.
  [PDF, page 14](https://monitorul.gov.md/flow/services/view.php?doc=btUuchCeFylzXkJaDeoC.pdf&format=pdf&subfolder=January2023/).
  Read on 2026-12-23. Later amendments were not checked.
- **Text:** "o serie din 13 simboluri alfanumerice aranjate într-o ordine strictă: „1"+„XXX"+„YYY"+„ZZZZZ"+„K""
- The decision says "alphanumeric". The [OECD note supplied by the State Tax Service](https://www.oecd.org/content/dam/oecd/en/topics/policy-issue-focus/aeoi/moldova-tin.pdf)
  says "13 digits" (read on 2026-12-23), so the package accepts digits only.
- **Check digit is not verified,** for the same reason as in the IDNP. The OECD note only calls it a "special algorithm".

Not read: the annexes of the older decisions 333/2002 and 272/2002, because legis.md refuses automated requests.
If you find the algorithm in an official text, please open an issue.

## IBAN

- **Rule used:** `MD`, 2 check digits, 2 characters of the bank, 18 characters of the account; 24 in total;
  Latin letters and digits; check digits by ISO 7064 MOD 97-10.
- **Source:** National Bank of Moldova, regulation on credit transfers, direct debits and IBAN (Decision 108 of
  8 June 2023), point 55 and the annex on check digits.
  [PDF in English](https://www.bnm.md/files/Reg_TrCrDDSEPA+IBAN_eng.pdf). Read on 2026-12-23.
- **Text:** "the following two characters (numeric) - represent the control code (calculated according to international
  standard MOD 97-10, ISO-7064)"; "the following twenty characters (alphanumeric)"; a shorter account is filled
  "by leading zeros". The annex calculates `MD69AA123456789012345678` step by step; the tests use this example.
- Orders of the Ministry of Finance show that Treasury accounts have letters in the account part, for example
  [Order 149 of 29 December 2025](https://www.mf.gov.md/sites/default/files/Ordin%20MF%20nr.%20149%20din%2029.12.2025%20(1).pdf),
  annex, point 2.1. Read on 2026-12-23.
- The package does not check that the bank code exists.

## Names of banks

- **Rule used:** 20 codes with names, from the current list of BNM. A code outside the list has no name.
- **Source:** National Bank of Moldova, "Lista identificatorilor băncilor și ai altor participanți la SAPI, utilizați la
  formarea codurilor IBAN", [PDF in Romanian](https://www.bnm.md/files/Lista%20iban%20SAPI%20-%20ro_0.pdf) and
  [PDF in English](https://www.bnm.md/files/Lista%20iban%20SAPI%20-%20en_0.pdf), linked from the
  [page about IBAN](https://www.bnm.md/en/content/iban). Read on 2026-12-24.
- The PDF has no date inside. The server says that both files were last changed on 21 December 2026.
- All 20 codes and names were compared in both PDFs and are the same.
- The names are copied from the list. Only the mixed quotation marks and the old letters ţ and ş are written in one way.
- The address of the PDF changes with each version, and older files are removed. Start from the page about IBAN.
- An older version of the list, seen only in a search result, has Eximbank for the code `EX`. The current one has
  Intesa Sanpaolo Bank. What the package does with renamed and closed banks: `docs/decisions/005-bank-names.md`.
- The [page about licensed banks](https://www.bnm.md/en/content/authorized-banks-republic-moldova) (read on 2026-12-24)
  has the same ten banks, but writes some names in another way, for example "MOLDOVA - AGROINDBANK" for MAIB.
  The package follows the list of identifiers.

## Phone numbers

- **Rule used:** country code 373; 8 digits after it, or 9 for the codes 41-44; the codes from table 3 of the plan.
- **Source:** National Numbering Plan, ANRCETI Decision 44 of 17 November 2025, in force since 1 January 2026.
  [PDF](https://www.arcom.md/files/filefield/1.%20%20HCA%20nr.%2044%20din%2017.11.2025%20priv%20aprob%20PNN.pdf).
  Read on 2026-12-23. Points 4, 12, 15, 17 and 23, and table 3 (point 42).
- **Text:** the national prefix 0 "nu este inclus în numărul național semnificativ"; numbers are
  "secvențe de 8 cifre... în mod excepțional, de 9 cifre".
- The plan has a slip: codes 215 and 216 are assigned, but the next row calls 215-218 not allocable.
  The package accepts 215 and 216.
- The plan reserves no numbers for examples, and it does not say which operator has which code.

## Exchange rates

- **Service:** `https://www.bnm.md/en/official_exchange_rates?get_xml=1&date=22.12.2026`, the public XML of the
  National Bank of Moldova. We found no description of it, so the behaviour below was observed on 2026-12-23
  (a Wednesday) with requests for 14 days:
  - an answer has 40 currencies with nominals 1, 10 and 100, and values with 4 decimals;
  - the date in the answer is always the date of the request;
  - Saturday and Sunday (19 and 20 December) have the rates of Friday;
  - 24 to 27 December, which include a holiday and a weekend, already had rates;
  - Monday 28 December had none yet, and the answer was status 404 with an empty body.
- One of these answers is saved in `tests/Rates/fixtures`.
