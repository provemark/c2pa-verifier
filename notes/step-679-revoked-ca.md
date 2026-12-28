# Step 679: a revoked CA is a revoked credential

**Date:** 2026-12-28. **Spec:** SPEC-096 amendment 11. **Found by:** the CAWG
review after step 666 (A3).

## The fault

An X.509 identity's `rVals` header may staple OCSP responses. There were
two cases, judged differently:

- **A revoked leaf:** `cawg.identity.credential_revoked`, a failure; the
  file is `Invalid`.
- **A revoked CA of its chain:** `cawg.x509.credential.untrusted` only. That
  failure keeps the state at `Valid` at most (decision 5, Q1), so the file
  stayed `Valid`.

A revoked CA revokes everything it vouched for, the leaf included, so the
second case was the milder of the two for the more serious fault.

## The fix

The identity now gets `cawg.identity.credential_revoked` beside
`credential.untrusted`. The latter still says why. The file is `Invalid`
(CAWG 1.4 §7.2, §8.2.2.3).

`c2patool` 0.29.1 checks no CAWG revocation; it calls the file `Trusted`
with the CAWG anchor.

## Measured

- Red first: the CA test failed before the fix (no revoked code, state
  `Valid`).
- The corpus before and after: 3,915 runs a side. One verdict moves:
  `x509-ocsp-ca.png` with `x509-cawg`, from `Valid` to `Invalid`. Its
  identity was `Invalid` in `identities()` already, since `credential.untrusted`
  came without `well-formed`.
- `pest --parallel`: 2,424 passed, 1 skipped.
