# Step 632 — SPEC-095 implemented

2026-12-20.

## What it is

A spec goes to `implemented` when every acceptance criterion has a test that
makes it happen, and its Traceability table says which. SPEC-095 (the CAWG
identity claims aggregation credential) was built in steps 620–631; this step
checks each of its eleven criteria against its text, as the eight amendments
changed it, and against the tests, and closes the spec.

## What was found

No criterion lacked a test. The table was behind:

- **AC7** (the envelope) named no test, though `IdentityEnvelopeTest.php`
  has covered it since step 621.
- **AC6** and **AC10** still read "partly", from before the signature and
  the trust were built. Every code of AC6's list is now made by a test
  (`invalid_cose_sign1`, `invalid_alg`, `invalid_content_type`,
  `invalid_verifiable_credential`, `invalid_issuer`, `signature_mismatch`,
  `signer_payload.mismatch`, `valid_from.missing`, `valid_from.invalid`,
  `valid_until.invalid`). The `c2pa-rs` images carry
  `signer_payload.mismatch` beside their own code, since `c2pa-rs` writes
  the hash as an array of numbers where CAWG 1.2 §8.1.2.6 asks for base64
  text (amendment 2). AC10 is the credential's bounds only; the DID
  document's bound is AC9's.
- **AC9** read "partly" too; step 631 added its last part, the bound refused
  in the settings.
- Amendments 5 and 6 did not record their confirmation ("ja, bouw 628",
  "ja, bouw 629"); they do now.

## What stays out

As the spec's *Out of scope* says, and unchanged by this step: `cawg.x509.cose`
and any other `sig_type`, a `sigTst2`, a `credentialStatus`, the `expected_*`
fields, references to assertions of other manifests or to other identity
assertions, a list of trusted issuers of aggregators, the JSON-schema check,
other DID methods, and the identity itself in the report. An assertion that
uses one of them keeps `general.error`, its reason named. Each needs its own
spec.

## Measured

- `php bin/spec-check.php`: OK with the status `implemented`. With the AC7
  row set back to "—" it fails (`status implemented but Traceability row
  AC7 names no test`), so the gate holds.
- No code changed; `composer check` exit 0.
