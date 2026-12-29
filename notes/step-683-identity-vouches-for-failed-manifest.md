# Step 683: an identity that vouches for a failed manifest's assertion

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 32. **Found by:** the
second review after step 681 (W2).

## The fault

An identity assertion lists the assertions it vouches for. Since step 657
that list may name an assertion of an ingredient's manifest (CAWG 1.4
§5.1.1); the reference is compared with that manifest's claim. It was never
compared with the assertion's bytes, which the C2PA check judges. If those
bytes no longer matched the ingredient's claim, the C2PA check said
`assertion.hashedURI.mismatch` there, and when the active manifest's
ingredient record acknowledged that failure, nothing stopped the identity.
It was `Trusted`, vouching for content that is not what was signed.

Step 667 had closed the same gap for an identity inside the failed
manifest; this is the identity outside it that points in.

## The fix

An identity that references an assertion of another manifest whose C2PA
validation failed, acknowledged or not, is not interpreted: no
`cawg.ica.credential_valid`, no `cawg.identity.trusted` or `.well-formed`,
and `Invalid` in `identities()`. This holds for both kinds of identity.
The file's state stays the acknowledgment's, as in step 667.

## The fixture

`tests/Fixtures/ica/ica-ingredient-acknowledged.png`: the identity in the
active manifest references its parentOf ingredient's
`c2pa.thumbnail.claim` as that claim lists it; one byte in the middle of
that thumbnail was changed before the active manifest was signed, so
`c2patool` recorded the failure in the ingredient assertion. The thumbnail
was chosen because changing it breaks nothing but its hash.

The generator makes every ICA file anew with fresh keys, so the whole set
and its `c2patool` 0.29.1 answers were regenerated.

## Measured

| settings | before | now | `c2patool` 0.29.1 |
|---|---|---|---|
| `ica-listed` | file `Trusted`, identity `Trusted` | file `Trusted`, identity `Invalid` | `Valid` |
| `ica-unlisted` | file `Valid`, identity `Valid` | file `Valid`, identity `Invalid` | `Valid` |

- Red first: 2 tests failed on the old code.
- The corpus before and after: 3,918 and 2,612 runs a side; only that
  file moves, its identity, never the file's state.
- The old ICA set against the regenerated one, under the new code: no state
  or identity moves.
