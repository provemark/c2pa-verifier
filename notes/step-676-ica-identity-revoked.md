# Step 676: `cawg.identity.credential_revoked` for an ICA

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 29. **Found by:** the CAWG
review after step 666 (S3).

CAWG 1.4 §7.2 names `cawg.identity.credential_revoked`, a failure, for an
identity assertion "signed using a revoked credential". It is the
identity's own code, beside whatever the credential's type says:

- an X.509 identity already had it (SPEC-096 AC8);
- a revoked ICA had only `cawg.ica.credential.revoked`.

Both now stand at the identity's URL.

`c2patool` 0.29.1 cannot be asked. It is given no status list, and this
verifier fetches none, so there is no common input to compare on.

## Measured

- Red first: the new test failed before the code (only the ICA code).
- Seven existing expectations of a revoked credential now list both codes.
- The corpus before and after: 3,915 runs a side. Nothing moves, as no
  status list is given there.
- `pest --parallel`: 2,418 passed, 1 skipped.
