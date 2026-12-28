# Step 669: `verify_trust` false for an ICA issuer too

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 25. **Found by:** the
CAWG review after step 666 (finding 2).

## The fault

`verify_trust: false` in the trust settings means that trust is not judged
(SPEC-014 amendment 1). The claim signer is then not checked against the
anchors, and the file is `Valid` at most. An X.509 identity already took no
CAWG anchor in that case (SPEC-096, build 3).

An ICA credential still used the `trusted_ica_issuers` list. A listed
issuer gave `cawg.ica.credential_valid`, and the identity read `Trusted` in
`identities()`, while the caller had asked for no trust judging.

## The fix

With `verify_trust` false, no issuer is on a list. A sound credential is
`cawg.ica.untrusted_issuer`: a failure that keeps the state at `Valid` at
most (amendment 4), as an X.509 identity is
`cawg.x509.credential.untrusted`.

## `c2patool`

Measured with 0.29.1, `verify_trust` false added to the repository's
settings files. It applies both CAWG lists regardless:

- `tests/Fixtures/ica/ica-ed25519.png` gives `cawg.ica.credential_valid`;
- `tests/Fixtures/x509/x509-es256.png` gives
  `cawg.x509.credential.trusted`.

CAWG 1.4 has no such setting. This verifier keeps one meaning for it and
never says `Trusted` where trust judging was turned off. That is a
deliberate difference, named in `docs/comparison.md`.

## Measured

- Red first: one test failed before the fix.
- The corpus before and after (step 668's tree and this one, clock
  2030-01-01): 5,220 runs a side, with no settings, the ICA list, and the
  ICA list and the CAWG X.509 anchor each with `verify_trust` false. Only
  the 32 runs with the ICA list and trust off move, and only their
  identity data. No file state moves: without trust judging the file was
  `Valid` at most already.
- `composer check`: 2,399 passed, 1 skipped.
