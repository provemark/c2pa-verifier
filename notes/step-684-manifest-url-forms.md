# Step 684: every form of a manifest's url

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 33. **Found by:** the
second review after step 681 (W3).

Since step 667 an identity is not interpreted when its own manifest
failed. Whether a manifest failed was read from the url of each failure:
the failure counted when its url began with `self#jumbf=/c2pa/<label>/`.
Two forms were missed:

- **the manifest itself**, without a part after it. `ingredient.manifest.mismatch`
  and `ingredient.claimSignature.mismatch` carry that url, here and in
  `c2patool`;
- **no leading slash**, `self#jumbf=c2pa/<label>/...`, which C2PA 2.4 §8.3
  allows and an ingredient record may use. The ingredient check already
  reads both forms when it matches an acknowledgment.

A failure in either form now counts. The rule moved into
`IdentityReports::failedManifests`, which finds the failed manifests once
per file instead of once per identity (a first part of W3's neighbour,
R1).

## Measured

- Red first: the new function holding the old rule failed 3 of the 5 new
  tests, exactly the three missed forms.
- The corpus before and after: 3,918 and 2,612 runs a side; nothing moves.

Not reproduced end to end: a file with such a failure acknowledged needs
an attacker's own signature over the active manifest.
