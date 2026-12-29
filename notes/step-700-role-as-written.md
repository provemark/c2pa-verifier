# Step 700: a role is held to §5.3 by its writer only

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 42 (takes back
amendment 38 for roles). **Found by:** the third review of the CAWG work
(finding C2).

## What step 690 got wrong

Step 690 refused an identity assertion whose `role` is not a label of CAWG
1.4 §5.3 (`photographer`, or a `cawg.` role 1.4 does not define), with
`cawg.identity.cbor.invalid`.

§5.1.2 lets roles other than CAWG's be used "subject to the restrictions
described in" §5.3. That binds whoever writes the role. What a validator
does is in §9: `cawg.identity.cbor.invalid` is for an assertion that does
not follow the CDDL `identity` rule, and there a role is any non-empty text
string. The CBOR of such an assertion is valid; the code said it was not.

## The fix

A role is kept as written. It must still be a non-empty text string, in a
non-empty list (amendment 12). The label rule for a verified identity's
`type` and `method` (§8.1.2.5) is unchanged.

## Measured

- Red first: both changed cases. Green after.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,506 passed, 1 skipped; PHPStan clean.
