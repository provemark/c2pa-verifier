# Step 693: the dates of a data model 1.1 credential

**Date:** 2026-12-29. **Spec:** SPEC-097 amendment 5. **Found by:** the
second review after step 681 (P2).

CAWG 1.4 accepts an identity claims aggregation credential of the W3C VC
data model 1.1 or 2.0. Their dates have different names: `issuanceDate` and
`expirationDate` in 1.1, `validFrom` and `validUntil` in 2.0. The check
(SPEC-095) reads each model's own names. The report's
`IdentityReport::$validFrom` and `$validUntil` read only the 2.0 names, so a
1.1 credential was checked against its dates but showed none.

Now the report follows the model the same way the check does, by the first
`@context`. A 2.0 credential that also carries an `issuanceDate` does not
show it: it is no date of that model. Nothing about the verdict changes.

## Measured

- Red first: a 1.1 credential showed `null` for both.
- The corpus before and after: 3,924 runs a side; nothing moves. No
  identity in the corpus is of data model 1.1.
- `pest --parallel`: 2,481 passed, 1 skipped.
