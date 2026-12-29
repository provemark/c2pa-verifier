# Step 704: a data model 1.1 credential's dates as XML Schema reads them

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 45 (open question 6).
**Decided by:** Maurice van Loon, 2026-12-29.

## The rule

VC data model 1.1 §4.6 and §4.8: `issuanceDate` and `expirationDate` are
XML Schema 1.1 dateTime strings. There the time zone is optional (§3.3.7),
an offset runs from -14:00 to +14:00, `24:00:00` is the end of a day, and
there is no leap second. These dates were read as RFC 3339, which requires
a zone, so a date without one was `cawg.ica.valid_from.invalid` or
`cawg.ica.valid_until.invalid`.

Data model 2.0 (§4.9) asks for `dateTimeStamp`, which requires the zone, and
CAWG 1.4 §8.1.2.5 asks RFC 3339 for `verifiedAt`. Neither changes.

## A date without a zone

Such a value is no single instant. XML Schema 1.1 §3.3.7.3 places it within
14 hours of the same value in UTC, either way. It is read fail closed, at
the instant least in the credential's favour:

| field | read as | example: `2025-12-19T00:00:00` |
|---|---|---|
| `issuanceDate` | the latest instant, 14 h after UTC | `2025-12-19T14:00:00Z` |
| `expirationDate` | the earliest instant, 14 h before UTC | `2025-12-18T10:00:00Z` |

So no credential is held valid at a time that some reading of its dates
puts outside its range. For the same reason a fraction of a second moves
`issuanceDate` to the next second.

A year must have four digits, from 0001. XML Schema also allows year 0000,
negative years and longer years; they are refused here, fail closed.

## Measured

- Red first: 23 cases. Green after.
- The data model 2.0 guard (a `validFrom` without a zone stays invalid)
  was green before and after.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,553 passed, 1 skipped; PHPStan clean.
