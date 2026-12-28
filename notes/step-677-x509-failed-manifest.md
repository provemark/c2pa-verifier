# Step 677: no X.509 success code in a manifest that failed

**Date:** 2026-12-28. **Spec:** SPEC-096 amendment 10. **Found by:** the CAWG
review after step 666 (S5).

## The fault

CAWG 1.4 §9.4.6 asks a validator not to interpret an identity in a manifest
whose validation failed. Since step 667 that is judged per manifest. An
X.509 identity there got no outcome, but three success codes still stood:

- `cawg.x509.signature.validated`;
- `cawg.x509.credential.trusted`;
- `cawg.x509.signature.inside_validity`.

They were read from a manifest that nothing vouches for. An ICA in the
same place gets no success code at all.

## The fix

`X509IdentityCheck::check()` now runs the checks (moved to `checked()`).
When the manifest failed, it keeps only the failures and the informational
codes, such as `cawg.x509.ocsp.skipped`. A fault in the identity is never
hidden; nothing in it is vouched for.

`c2patool` 0.29.1 interprets such an identity all the same: it gives
`cawg.identity.well-formed` on `x509-es256-pixel.png`.

## Measured

- Red first: the three failed-manifest cases failed before the fix.
- One test of step 646 pinned the old reading ("the credential is read")
  and now pins the new one.
- The corpus before and after: 3,915 runs a side. Only the three files with
  an X.509 identity in a failed manifest move, and only their codes; no
  state moves.
- `pest --parallel`: 2,423 passed, 1 skipped.
