# Step 651: the time stamp of CAWG's identity claims aggregation credential

**Date:** 2026-12-27. **Spec:** SPEC-095 amendment 13, AC16 (AC8 changed).

## What this step does

An identity claims aggregation credential (ICA) is a statement by an
identity service about who made the content. Its COSE_Sign1 may carry a
time stamp: a `sigTst2` header with an RFC 3161 token. CAWG Identity
Assertion 1.4 §8.1.5.2.5 asks the validator to check it by the procedure
C2PA uses for a time stamp. Until now this verifier refused any ICA with
one (`general.error`). Now it validates it:

- One token, its imprint over the COSE_Sign1's signature (C2PA v2), its CMS
  signature, and its TSA's validity and chain to a `"tsa"` anchor. Success
  is `cawg.ica.time_stamp.validated`. The code is the same one
  `TimestampCheck::checkHeader()` gives the claim's time stamp and the X.509
  identity's (step 648).
- Anything else is `cawg.ica.time_stamp.invalid`. That code is a failure in
  §8.1.5.6, so the file is `Invalid`, and the time stamp is used in no
  further calculation. It covers:
  - a TSA that is not trusted;
  - an imprint over other bytes;
  - two tokens;
  - a `sigTst2` in both headers;
  - a header that does not parse.
- A v1 `sigTst` is ignored without a code, as §8.1.5.2.5 says a validator
  should.
- A validated time stamp's time is the third value §8.1.5.2.6 compares
  `validFrom` and `validUntil` with, beside the validation time and the
  manifest's time stamp.
- `cawg.ica.credential_valid` now needs no failure, rather than no code at
  all, since `.validated` is a success beside it.
- `credentialStatus` stays refused (§8.1.5.2.7, its own step).

Two status codes enter the contract: `CawgIcaTimeStampValidated` and
`CawgIcaTimeStampInvalid` (269 → 271 symbols).

## Decided by Maurice

**A TSA that is not trusted is `invalid` (strict).** The C2PA procedure
requires the TSA's chain to a trust anchor. `c2pa-rs` 0.92.1 validates the
ICA's token with `CertificateTrustPolicy::passthrough()`
(`ica_signature_verifier.rs`), so any TSA passes there. That weakens the
check, so it is not followed.

## Measured

- **`c2patool` 0.29.1 on the five new files**, under three settings
  (`ica-unlisted`, `ica-listed`, `ica-listed-tsa`):

  | file | `c2patool` 0.29.1 | here |
  |---|---|---|
  | `ica-tst.png`, no TSA anchor | `.time_stamp.validated`, `Trusted` | `.time_stamp.invalid`, `Invalid` |
  | `ica-tst.png`, TSA anchor | `.time_stamp.validated`, `Trusted` | the same |
  | `ica-tst-imprint.png` | `.invalid`, `Invalid` | the same |
  | `ica-tst-two.png` | `.invalid`, `Invalid` | the same |
  | `ica-tst-v1.png` | `.invalid`, `Invalid` | ignored, `Trusted` |
  | `ica-tst-before.png` | `.validated`, `.valid_from.invalid` | the same under the TSA anchor; without it, `.invalid` alone |

  On the v1 file, `c2pa-rs` reads the v1 token too, as v1, where §8.1.5.2.5
  says to ignore it.
- **Regenerating `bin/make-ica-variants.php`** made new keys for all ICA
  files. The 14 older oracles keep their state and their codes (14 of 14).
- **Tests.** Red before green: 9 of 10 new tests failed before the code.
  The v1 test passed at once, since a v1 `sigTst` was never refused; it went
  red under the mutation that reads `sigTst` as `sigTst2`. Six mutations,
  all caught:
  - the settings not passed;
  - any TSA accepted (as `c2pa-rs`);
  - the time stamp left out of the validity comparison;
  - v1 read;
  - both headers accepted;
  - `credential_valid` given beside a failure.

  `composer check`: exit 0, 2,247 passed, 1 skipped.
- **Corpus before and after** (copied fixtures, clock 2026-12-20T12:00:00Z,
  four trust configurations, report and crJSON): 9,170 runs a side, no state
  moves. Nine files differ:
  - the five new files;
  - `c2pa-rs`'s three ICA images with a `sigTst2`
    (`.time_stamp.invalid` where the refusal was; they were `Invalid`
    already);
  - `valid_from_in_future` and `valid_until_in_past`, whose explanation now
    names the credential's own time stamp.

  At that clock the run-time ICA files are `Invalid` on both sides (their
  certificates start on the day they were made), so the tests use 2030.

## Reasoned, not measured

That the imprint of an ICA's `sigTst2` covers the COSE_Sign1's signature
as C2PA's v2 does. §8.1.5.2.5 points to C2PA's procedure. `c2patool`
validates the tokens made that way.
