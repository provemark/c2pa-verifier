# Step 655: an identity that references another identity

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 17, AC20 (AC8 changed);
SPEC-096 amendment 2.

## What this step does

An identity assertion lists in `signer_payload.referenced_assertions` the
parts of the manifest it signs: always the hard binding (the hash of the
content), and possibly more. CAWG Identity Assertion 1.4 §5.1.1 allows that
list to name other identity assertions too, "provided that no cycle of
references among identity assertions is created". For example, an editor's
identity can cover the photographer's.

Until now this verifier refused every identity assertion with such a
reference (`general.error`). Now a reference to another identity assertion
of the same manifest is judged like any other reference, by the envelope
check of SPEC-095 amendment 1. The claim must list it with the same `url`
and `hash`, otherwise `cawg.identity.assertion.mismatch` follows. The
refusal is shared by both credential types, so this holds for
`cawg.identity_claims_aggregation` and `cawg.x509.cose` alike.

A reference into another manifest (an ingredient's) stays refused: it needs
the ingredient graph traced, and gets its own step.

## Why a cycle is not looked for

For A to reference B, A's bytes hold B's hash. For B to reference A, B's
bytes hold A's hash. For both to match the claim, each hash would have to be
computed over bytes that already contain it: a fixed point of SHA-2, which
cannot be made. So in any cycle at least one reference does not match the
claim, and that is already `assertion.mismatch`. A self-reference fails the
same way, which is why §5.1.1's note says one "MUST NOT" exist. The verifier
never follows a reference into the assertion it names, so a crafted cycle
cannot make it loop either.

This was reasoned first and then put to a falsification attempt:
`ica-two-cycle.png` holds a cycle (B carries the hash of an earlier A, A the
hash of B). It is `assertion.mismatch` on B, as predicted.

The referenced identity does not itself have to be valid for the reference
to count: neither §5.1.1 nor §7.1 says so, and each identity is validated
on its own as before.

## Files

`bin/make-ica-variants.php` signs a PNG with two placeholder assertions,
which `c2patool` labels `cawg.identitx` and `cawg.identitx__1`, and replaces
them with identity assertions A (`cawg.identity`) and B (`cawg.identity__1`),
both by the run's Ed25519 issuer:

- `ica-two.png`: B references A as the claim lists it.
- `ica-two-hash.png`: B references A with another hash.
- `ica-two-cycle.png`: A and B reference each other.

## Measured

- `c2patool` 0.29.1, under all three settings:
  - `ica-two.png` is `Trusted` with two `cawg.ica.credential_valid`, the same
    verdict as here. Both carry the URL of `cawg.identity`, without the
    `__1`, which looks like a naming slip in `c2pa-rs`'s report.
  - `ica-two-hash.png` and `ica-two-cycle.png`: `c2patool` gives
    `cawg.identity.assertion.mismatch` (again under the URL of
    `cawg.identity`) and keeps the file `Valid`. Here the failure is on
    `cawg.identity__1` and the file is `Invalid`, as SPEC-095 AC6 decided for
    any identity failure.
- Red before green: five tests failed before the code (the three file tests
  and the two refusal rows).
- A mutation that skipped the hash check for references to identity
  assertions was caught by two of the three file tests.
- All ICA fixtures and `c2patool` answers were regenerated (new throw-away
  keys). The 42 earlier answers keep the same state and the same `cawg.*`
  codes.
- Corpus before and after (the tree of step 654 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,226 runs a side, no state moves.
  Only the three new files differ in text, `general.error` giving way to
  the codes above. At that clock they are `Invalid` on both sides, because
  their certificates start on 2026-12-28; the tests run them in 2030. No
  file of the corpus had an identity referencing another one.
- `composer check`: 2,320 passed, 1 skipped; the contract is unchanged (279).

## Found on the way, not changed

1.4 §5.1.1 asks for the same `url`, `alg` *and* `hash`, but the envelope
check compares the `url` and the `hash` only. `c2pa-rs` 0.92.1 has the `alg`
comparison commented out ("TO REVIEW"). This is reported for a decision and
is not changed in this step.
