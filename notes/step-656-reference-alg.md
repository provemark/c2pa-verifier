# Step 656: a reference's `alg` compared

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 18 (AC7); SPEC-096
amendment 3.

## What this step does

Each entry in an identity assertion's `signer_payload.referenced_assertions`
is a hashed URI with three fields: `url`, `hash` and an optional `alg`.
CAWG Identity Assertion 1.4 §5.1.1 asks that, for each one, "an assertion
with the same `url`, `alg`, and `hash` values MUST also be listed" in the
claim. Until now the envelope check (SPEC-095 amendment 1) compared the
`url` and the `hash` only. Now it compares the `alg` as well. A difference
is `cawg.identity.assertion.mismatch`, and its explanation names both
values.

## As written, not as meant

An absent `alg` in a hashed URI means "the claim's algorithm" (C2PA 2.4
§8.3.1). So an absent `alg` and `"sha256"` in a SHA-256 claim mean the same.
Two readings were possible:

1. compare the fields as written: both absent, or the same text;
2. fill an absent `alg` from the claim first, then compare.

Maurice chose the first. It is what §5.1.1 says ("the same … values"), and
a mistake in it errs towards `Invalid`, never towards `Valid`. A mutation
that implemented the second reading was caught by the tests.

## Why it matters little, and is done anyway

When the `hash` bytes match, the referenced assertion is bound whatever
`alg` says. So a differing `alg` alone does not let a forgery through, and
this step closes no hole where a file would wrongly be `Valid`. It brings
the check in line with a MUST of the spec. `c2pa-rs` 0.92.1 has the same
comparison commented out in `signer_payload.rs`, with a note that it is
still to be reviewed. That is open work rather than a deliberate choice, so
the spec is followed.

## Measured

- In the corpus, `alg` is absent on both sides in all 83 references whose
  `url` the claim lists. That covers `c2pa-rs`'s files, the CAWG test
  files, files from other writers, and the run-time ICA and X.509 files.
- Red before green: three tests failed before the code (an `alg` in the
  reference only, in the claim only, and two different texts). The two
  matching cases passed before and after.
- Two mutations were caught: comparing only when both sides have an `alg`,
  and filling an absent `alg` with `sha256` before comparing.
- Corpus before and after (the tree of step 655 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,226 runs a side, no
  state moves and no difference in text.
- `composer check`: 2,325 passed, 1 skipped; the contract is unchanged (279).
