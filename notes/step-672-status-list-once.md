# Step 672: a status list read once per credential

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 26. **Found by:** the CAWG
review after step 666 (finding 5, resources; reasoned there, measured here).

## The fault

An ICA credential's `credentialStatus` may hold many entries. For each
revocation entry, `BitstringStatusList::status()` did all of W3C Bitstring
Status List 1.0 §3.2 again:

- it verified the list's signature;
- it read its JSON;
- it decompressed its bitstring (up to 2 MB).

300 entries naming one 2 MB list, within the credential's 64 KB bound, took
0.27 s for one credential. A manifest may carry many identity assertions.

## The fix

The work splits in two:

- **Once per list for a credential:** everything that does not depend on
  the entry, now in `bits()`. A credential's entries share its issuer, its
  keys and the validation time, so the result is kept by URL for that
  credential.
- **Per entry:** `statusSize`, `statusListIndex`, the range check and the
  bit itself. One entry's answer is never another's; a test pins that with
  a set and an unset bit in the same list.

The verdicts are unchanged.

## Measured

- The probe (300 entries, one 2 MB list of zeros with bit 7 set): 0.27 s
  before.
- Red first: the timing test failed on the old code (0.279 s against a
  bound of 0.1 s).
- `composer check`: 2,403 passed, 1 skipped.
