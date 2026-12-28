# Step 681: a time-stamp assertion's token coded for an X.509 identity

**Date:** 2026-12-28. **Spec:** SPEC-096 amendment 12. **Trigger:** the
difference noted in step 668, explained before 0.14.0.

## Three sources of time

To judge an X.509 identity's certificate, CAWG 1.4 §8.2.2.2 takes a time
from, in order:

1. **The identity's own `sigTst2`.** It gets `cawg.x509.time_stamp.*`
   codes, built in step 648.
2. **A token a time-stamp assertion holds for the identity's manifest**
   (§8.2.2.2.1, the mapping of C2PA 2.4 §18.18). §8.2.2.2.2 validates it
   like the first: `cawg.x509.time_stamp.trusted` and `.validated` when it
   passes, the informational code of its fault when it does not, and the
   token is then ignored.
3. **The claim signature's own token.** §8.2.2.2 names it a source, but
   §8.2.2.2.1 and §8.2.2.2.2 give it no code. `c2pa-rs` gives none, and
   neither does this verifier.

Step 668 judged an identity in an ingredient manifest at that manifest's
time, but gave no code for source 2. Amendment 1 of SPEC-096 had said "the
manifest's time stamp gives no code", which is true only for source 3.

## Measured

`c2patool` 0.29.1, on `tests/Fixtures/x509/x509-ingredient-stamped.png`:

| settings | its codes | here, before | here, now |
|---|---|---|---|
| `x509-cawg-tsa` | `.trusted`, `.validated` ("using the associated manifest timestamp") | none | `.trusted`, `.validated` |
| `x509-cawg`, `x509-none` (TSA not trusted) | none | none | `.untrusted`, informational |

The verdicts were equal before and stay so. In the second row this verifier
follows §8.2.2.2.2, which asks for the code.

- Red first: 3 of the 4 new tests failed on the old code; the control
  (no time-stamp assertion, no code) passed.
- The corpus before and after: 3,915 runs a side at the three CAWG
  settings, 2,610 at the two TSA settings. Five runs move, all of that one
  file; no state moves.
- `pest --parallel`: 2,429 passed, 1 skipped.

Not measured: a mismatched or expired token from a time-stamp assertion.
They take the same path as the untrusted one, mapped from the C2PA code of
the timestamp check (`timeStamp.mismatch`, `.outsideValidity`).

## Also

A sentence in `docs/comparison.md` still said a revoked CA in an X.509
chain has no outcome; since step 679 it is `cawg.identity.credential_revoked`.
