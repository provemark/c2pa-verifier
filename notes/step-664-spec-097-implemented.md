# Step 664: SPEC-097 implemented

**Date:** 2026-12-28. **Spec:** SPEC-097, closing; SPEC-007 amendment 15.

SPEC-097 is `implemented`. Its traceability table maps each acceptance
criterion to its tests in `tests/Unit/Verifier/IdentityReportTest.php`
(group `SPEC-097`) and to its source.

The spec came in four steps:

| step | what | amendment |
|---|---|---|
| 661 | an identity claims aggregation credential in the JSON report, as signed | 1: `c2patool` shows `c2pa-rs`'s own reading of it |
| 662 | an X.509 identity in the JSON report: `signature_info` and `signer_payload` | 2: `c2patool` shows a failing one raw |
| 663 | `identities()`, with a state per identity | 3: AC5 read with SPEC-096 Q1 |
| 664 | this closing | — |

## What changed in this step

- The README has a section "Who signed: CAWG identities". It shows how to
  read `identities()`, and warns that a name may be shown only together
  with its state. The example was run against `ica-ed25519.png` and
  `x509-es256.png`: both come out `Trusted`, and the first lists its
  verified web site.
- SPEC-007 amendment 15 records that SPEC-007's rule "byte strings inside
  assertion data as base64" no longer holds for an identity assertion in
  the report. The report replaces that data after
  `ManifestStore::toArray()`, which itself is unchanged.

No code changed.

## Still open from SPEC-097

Q5: the reader library's SPEC-019 AC2 equivalence test is to be checked
against the new identity `data` when the library next moves to this
verifier. That is the library's step, not this repository's.
