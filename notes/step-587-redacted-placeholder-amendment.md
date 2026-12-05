# Step 587 — SPEC-035 amendment 8 proposed: a zeroed Redaction UUID box is a redaction

*2026-12-05.* Spec text only; no code. The amendment waits for approval.

## Why

C2PA 2.5 §14.10.3 lets a redacted assertion stay in the store as one UUID
content box holding the C2PA Redaction UUID and only zero bytes, and says
a validator shall accept it. This verifier reads only the removed form:
step 586 measured `c2patool` 0.29.0 `Trusted` and this verifier `Invalid`
on such a box. Maurice decided to follow 2.5 (S3).

## What the amendment says

- Such a box, at a URI that is redacted (as amendments 5 to 7 scope it), is
  a *redacted placeholder* and is treated everywhere as a removed box: not
  hashed, no `assertion.notRedacted`, no `assertion.undeclared`, not read
  as the assertion its label names.
- Everything else at a redacted URI is judged as today. The placeholder
  shape where nothing is redacted is an ordinary box and fails its hash.
- AC13 to AC16, and a fixture maker that plants the box without
  re-signing (the child's unprotected COSE `pad` shrinks by the same
  number of bytes).

## Open question 5

Measured in this step: `c2patool` 0.29.0 also trusts a `uuid` box with
another ID and only zeros (`c2pa-rs` checks only that the data is zero).
2.5 names the Redaction UUID. Proposed: the 2.5 letter, which refuses it,
stricter than `c2patool`. To be answered with the approval.

## Measured and reasoned

- Measured: `c2patool` 0.29.0 and this verifier on a probe with a `uuid`
  box of another ID and four zero bytes, planted as in step 586:
  `Trusted` there, `Invalid` here (`assertion.hashedURI.mismatch`,
  `assertion.notRedacted`).
- Read: C2PA 2.5 §14.10.3, §14.10.4.1, §14.11.3; `c2pa-rs` `store.rs`.
