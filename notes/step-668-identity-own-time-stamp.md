# Step 668: an identity judged at its own manifest's time stamp

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 24, SPEC-096 amendment
8. **Follows:** step 667.

## The fault

A credential is judged at the moment of signing when there is a trusted
time stamp for it:

- CAWG 1.4 §8.1.5.2.6 compares an ICA credential's `validFrom` and
  `validUntil` with the validation time and the time stamp of the C2PA
  manifest.
- §8.2.2.2 judges an X.509 identity's certificates at the identity's own
  time stamp, else at the manifest's, else now.

In both, the manifest is the one the identity sits in.

Only the active manifest's trusted time reached the identity checks. An
identity in an ingredient manifest got none, even when the ingredient check
had judged that manifest's signer at a trusted time stamp of its own. Two
results went wrong:

- **ICA, a wrong pass.** A credential issued after its manifest was stamped
  read `credential_valid`.
- **X.509, a wrong failure.** An identity whose certificate ended after the
  stamp read `outside_validity`.

## The fix

The ingredient check already records, per manifest, the time its signer was
judged at and where that time came from (the evidence of SPEC-082). The
identity now gets that time when it came from a trusted time stamp, and no
time otherwise. For the active manifest nothing changes.

## Files

Each new file has a stamp: a token from the throw-away TSA over the
ingredient's claim signature, held in the active manifest's
`c2pa.time-stamp` assertion (C2PA 2.4 §18.18).

- `ica-ingredient-stamped.png`: the identity's `validFrom` is 2029-06-01,
  after the stamp and before the validation time.
- `ica-ingredient-stamped-early.png`: `validFrom` 2025-12-20, the control.
- `x509-ingredient-stamped.png`: the actor's certificate ended two minutes
  after signing. The token is taken inside those two minutes.
- `x509-ingredient-unstamped.png`: the same without the assertion, the
  control.

## Measured

- **`c2patool` 0.29.1** on the stamped files, with the TSA trusted:
  - ICA: `cawg.ica.valid_from.invalid`;
  - X.509: `cawg.x509.time_stamp.trusted`, `.validated` and
    `credential.trusted`, file `Trusted`.

  So `c2pa-rs` judges these identities at their own manifest's stamp. The
  explanation before this step said it gives no CAWG code for an identity
  in an ingredient; that was wrong.
- **The earlier `c2patool` answers:** all 225 (90 ICA, 135 X.509) keep their
  state and `cawg.*` codes after the regeneration.
- **Red first:** two tests failed before the fix.
- **Two mutations:**
  - "active manifest only" was caught.
  - "any recorded time, trusted or not" survived at first: the validation
    time and an untrusted stamp give the same verdict. It was caught once
    the untrusted-TSA test pinned the explanation ("no trusted time
    stamp").
- **The corpus before and after** (step 667's tree and this one, clock
  2030-01-01):
  - 3,915 runs a side with no settings, the ICA list and the CAWG X.509
    anchor: nothing moves;
  - 2,610 runs with the two TSA settings: only the two stamped files move,
    both to `c2patool`'s verdict.
- **`composer check`:** 2,396 passed, 1 skipped.

## Noted, unchanged

`c2patool` gives `cawg.x509.time_stamp.trusted` and `.validated` for an
X.509 identity judged at a manifest's stamp. This verifier issues no
`cawg.x509.time_stamp.*` code for a manifest's stamp (SPEC-096 amendment
1). This is left for the closing review.
