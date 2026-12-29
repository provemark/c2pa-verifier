# Step 699: an X.509 identity's time stamp in either bucket

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 20 (takes back
amendment 15). **Found by:** the third review of the CAWG work (finding C1).

## What step 691 got wrong

Step 691 read an identity's `sigTst2` only from the COSE unprotected
header, for both kinds of identity. For the ICA credential that is the
spec: CAWG 1.4 §8.1.5.2.5 stores its time stamp "in a COSE unprotected
header". The X.509 identity has its own rule, in §8.2.1. There
"headers" means the union of the protected and the unprotected header
parameters, and unless otherwise specified "a header MAY appear in either
bucket". Nothing in §8.2 specifies otherwise for `sigTst2`.

## The fix

The X.509 identity's `sigTst2` is read from either bucket again, as before
step 691. One in both buckets is `cawg.x509.time_stamp.malformed`, because
no rule says which one counts.

A v2 time stamp covers the signature's protected header (C2PA 2.4
§10.3.2.5). A token stored in that header would have to cover itself, so it
never matches: it is now judged and gives `cawg.x509.time_stamp.mismatch`,
informational, where step 691 gave no code. Either way its time is not
used.

c2pa-rs reads `sigTst2` from the unprotected header only, in the time-stamp
code it shares with the claim signature. That is not a choice made for
CAWG, so it is not followed.

## Measured

- Red first: the moved token gave no code. Green after: moved,
  `.mismatch`; in both buckets, `.malformed`; in the unprotected header,
  `.validated` and `.trusted` as before.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,506 passed, 1 skipped; PHPStan clean.
