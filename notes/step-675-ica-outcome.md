# Step 675: the identity's outcome for an ICA

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 28. **Found by:** the CAWG
review after step 666 (S2).

## What CAWG 1.4 asks

§7.2 gives two success codes as the outcome of any identity assertion:

- `cawg.identity.trusted`: validated, and the named actor trusted;
- `cawg.identity.well-formed`: validated, but no root of trust found for
  the named actor.

An X.509 identity had them (SPEC-096). An ICA had only
`cawg.ica.credential_valid` or `cawg.ica.untrusted_issuer`.

## `c2patool`

All 96 ICA answers of `c2patool` 0.29.1 in `tests/Fixtures/c2patool/ica/`
hold `cawg.ica.credential_valid` or `cawg.ica.untrusted_issuer`, and never
either outcome. That is an outcome left out, not a choice, so this verifier
follows the letter, as it does for X.509.

## Now

- `cawg.identity.trusted` is issued beside `credential_valid`.
- `cawg.identity.well-formed` is issued when `untrusted_issuer` is the only
  failure.
- Neither is issued after any other failure, a failed envelope or a failed
  C2PA manifest.

`identities()` now reads both kinds by one rule:

- `Trusted` on `cawg.identity.trusted` without a failure;
- `Valid` on `well-formed` with the untrusted code as the only failure;
- `Invalid` otherwise.

## Measured

- Red first: 22 tests failed once the outcome was issued. All of them
  pinned exact code lists and now list the outcome as well.
- `IdentityReportTest`'s state table has five ICA cases now, including
  `credential_valid` without the outcome (`Invalid`: the state rests on the
  outcome).
- The corpus before and after (step 674's tree and this one): 3,915 runs a
  side. No file state and no identity's state moves. Only the codes of
  45 runs with an ICA change.
- `pest --parallel`: 2,417 passed, 1 skipped.
