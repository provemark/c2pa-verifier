# Step 708: a year below 100 is that year

**Date:** 2026-12-29. **Spec:** SPEC-016 amendment 9, SPEC-095 amendment
46. **Decided by:** Maurice van Loon, 2026-12-29 ("ja, bouw 708 en tel de
DER-lezer mee").

## How it was found

Before tagging 0.14.0, steps 703 to 705 were reviewed once more, by a
Claude Code subagent that had not written them (`AI-LOG.md`). It was given
the three commits and the specifications, not the notes' conclusions. It
found one fault in step 704, and the same fault, older, in the DER reader.
Both were measured again here before anything was changed. Nothing else in
703 to 705 was found wrong (what was checked is listed below).

## The fault

PHP's `gmmktime()` does not take a year as written. A year from 0 to 69 is
read as 2000–2069, and a year from 70 to 100 as 1970–2000. Two places used
it to turn a date into a time:

- `Der::time()`, for every GeneralizedTime: a certificate's validity, an
  OCSP response's `producedAt`, `thisUpdate`, `nextUpdate` and
  `revocationTime`, a time-stamp token's `genTime`. A GeneralizedTime has a
  four-digit year (X.680 §46; RFC 5280 §4.1.2.5.2, `YYYYMMDDHHMMSSZ`), so
  `00501231235959Z` is the end of the year 50.
- `IcaCredentialCheck::xmlDateTime()` (step 704), for a data model 1.1
  credential's `issuanceDate` and `expirationDate`. XML Schema 1.1 §3.3.7
  reads the year as written.

UTCTime is not affected: its two-digit year is 1950–2049 by RFC 5280
§4.1.2.5.1, and that rule was already applied before `gmmktime()`. Data
model 2.0 dates and `verifiedAt` already went through `DateTimeImmutable`.

## What it did

**Measured** (the functions themselves):

| input | read as before | read now |
|---|---|---|
| GeneralizedTime `00501231235959Z` | 2050-12-31T23:59:59Z | 0050-12-31T23:59:59Z |
| GeneralizedTime `00010101000000Z` | 2001-01-01 | 0001-01-01 |
| GeneralizedTime `01000101000000Z` | 2000-01-01 | 0100-01-01 |
| `xmlDateTime('0050-01-01T00:00:00Z')` | 2050-01-01 | 0050-01-01 |
| a certificate with `notAfter` `00501231235959Z` (`validTo`) | 2556143999 | -60557760001 |
| a 1.1 credential with `expirationDate` 0050 | no code | `cawg.ica.valid_until.invalid` |
| a 1.1 credential with `issuanceDate` 0050 | `cawg.ica.valid_from.invalid` | no code |

**Reasoned** (from the code that uses these times, not run on a signed
file): a certificate whose `notAfter` is in the year 50 was held valid until
2050; an OCSP response whose `nextUpdate` is in the year 50 was held
current; a `revocationTime` in the year 50 was read as after the signing
time, so the certificate was not counted as revoked
(`OcspCheck`, `revokedAt <= $time`). A `thisUpdate`, `producedAt` or
`genTime` moved into the future fails instead.

Every such value is inside a signature: the CA's, the OCSP responder's, the
time-stamp authority's or the credential issuer's. A signer that writes the
year 50 could as well have written 2050. It is still an expired
certificate, or an out-of-date or revoking response, that did not fail.

## Counted in `SECURITY.md`

By Maurice's decision the DER reader's case is counted as one wrong `Valid`
or `Trusted` in released code (39 cases now). The OCSP times were read this
way from `0.1.0`, a certificate's validity from `0.2.3` (SPEC-044), up to
`0.13.2`. The case in step 704 was never released (amendment 45 is new in
0.14.0); it is listed with the other unreleased identity faults.

## What changes

Both places build the time with `DateTimeImmutable::createFromFormat()` in
UTC, from the year as written (`%04d`). Nothing else changes: the checks on
month, day, hour, minute and second run before, as they did.

## Tests, red before green

- `tests/Unit/Asn1/DerReaderTest.php`: a GeneralizedTime in the years 0001,
  0050, 0069, 0099 and 0100 is that year; 2050 as before.
- `tests/Unit/Trust/CertificateValidityTest.php`: `not-after-9999`'s leaf
  with `99991231235959Z` patched to `00501231235959Z` (same length, the
  signature is not read for the validity) ends in the year 50, before its
  `notBefore`.
- `tests/Unit/Cawg/IcaXmlDateTimeTest.php`: the same five years and the end
  of a day in 0050, for both biases.
- `tests/Unit/Cawg/IcaCredentialTest.php`: a 1.1 credential that expired in
  0050 is `valid_until.invalid`; one issued in 0050 has no code.

Red, before the fix: 13 failed (DER: five years; certificate: 1, "Failed
asserting that 2556143999 is identical to -60557760001"; `xmlDateTime`:
six; credential: 1), the 2050 case passed. After the fix, these and the
SPEC-016, SPEC-044 and amendment 45 tests: 118 passed.

## What the review checked and found right

- Step 703: a value object holds only `@value`, `@language` and
  `@direction`, with a non-empty `@value`; a map's keys are BCP 47 tags; a
  key of over a megabyte makes `preg_match()` fail, which is a refusal, not
  a crash; `identities()` shows a non-string name as null.
- Step 704, apart from this fault: a value without a zone at the instant
  least in the credential's favour, a fraction moving a start up,
  `24:00:00`, the ±14:00 bound, `checkdate()` on the real year. Year 0000,
  negative years and years of five digits stay refused (amendment 45).
- Step 705: only CAs between the anchor and the leaf are read, so a path
  shorter than three has none; stapled responses first and the store's
  second answer what one pool would; the memo key covers what the answer
  depends on; the cost is of the order amendment 4 already had.

## Over the corpus

Every fixture in the four trust configurations of step 707, as a report
and as crJSON, `--at 2026-12-29T12:00:00Z`, this tree against a worktree of
`5be8476f` (step 707, `0.14.0` as pushed) with a copied `vendor/` (each side
printed its own `src/`): 10,166 runs a side, **0 differ**, no exception, no
exit 2. No fixture carries a year below 100.

A first comparison, against the run step 707 kept for its own side,
showed 12 runs of two files differing in text only
(`public-testfiles/nikon-20221019-building.jpeg`,
`mp3-writers/c2pa-ts-signed.mp3`). Both files hold the text `0.14.0` in
their own manifest (a writer's version), and the comparison script
replaces `Verifier::VERSION` in the output; that run was made before
`VERSION` became `0.14.0`. Run one by one, both reports were byte for byte
the same on either side, and the full run against `5be8476f` above has no
difference at all.

## Checks

- `vendor/bin/pest --parallel`: 2,574 passed, 1 skipped (14 new).
- `bin/spec-check.php`: 98 specs OK. `bin/api-check.php`: the recorded
  surface matches (no contract change).
- PHPStan: no errors. Pint: passed.
- `bin/package-check.php`: 872 files, 8.1 MB, 2.8 MB as a zip, before this
  note was committed. Step 707's note gave 871, counted before that note
  itself was added.
