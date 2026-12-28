# Step 657: an identity that references an ingredient's assertion

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 19, AC21 (AC8 changed);
SPEC-096 amendment 4.

## What this step does

An ingredient is an earlier asset this one was made from. Its manifest
travels along in the same manifest store. An identity assertion may sign
parts of such an ingredient's manifest too. For example, an editor can
cover the photographer's actions in the original.

CAWG Identity Assertion 1.4 §5.1.1 says that each entry in
`referenced_assertions` must be listed with the same `url`, `alg` and `hash`
in the identity's own claim "or any C2PA claim which can be found by
recursively tracing the ingredient manifests" of that claim (C2PA 2.4
§18.16). §7.1 says that a validator MUST verify it.

Until now this verifier refused every reference into another manifest with
`general.error`. Now the envelope check looks a reference up in the
identity's own claim and in the claims of every manifest reached from its
own manifest through ingredient assertions, at any depth. That walk is
`ManifestGraph::below`, which SPEC-070 and SPEC-035 already use. Each
claim's entries are made absolute under their own manifest's label. The
comparison is that of step 656: `url`, `alg` as written, and `hash`. A
reference that is not found, or is found with another `alg` or `hash`, is
`cawg.identity.assertion.mismatch`. That includes a manifest the store holds
but that the ingredients do not reach.

With step 655 this means nothing in `referenced_assertions` is refused any
more.

The ingredient does not need to be valid itself. §5.1.1 does not ask for
it. The identity's own signature covers the hash it names. And an
ingredient's failures are reported on their own and never mask the active
manifest's.

## What `c2pa-rs` does

`c2pa-rs` 0.92.1 looks a reference up in the identity's own claim only
(`signer_payload.rs`). So `c2patool` 0.29.1 names `assertion.mismatch`
("referenced assertion not in claim") on all four run-time files of this
step, the two sound ones included, and keeps the file `Valid`. That is a
check that has not been built yet, not a deliberate choice, so the spec is
followed. The sound files are `Trusted` here.

## Files

`bin/make-ica-variants.php` signs G, then M with G as its parent, then the
file with M as its parent and the identity placeholder. Every signed file
also has its source as an ingredient without a manifest, so M and G are
found through the ingredient graph, not by label. The identity references
the hard binding and:

- `ica-ingredient.png`: M's `c2pa.actions.v2`, as M's claim lists it.
- `ica-ingredient-deep.png`: G's, as G's claim lists it.
- `ica-ingredient-hash.png`: M's, with another hash.
- `ica-ingredient-absent.png`: an assertion of a manifest the store does
  not hold.

A check-level test runs the same store with the reached manifests left out.
The sound reference is then a mismatch, which shows that only reachability
through the ingredients makes it count.

## Measured

- `c2patool` 0.29.1, all four files, under all three settings:
  `cawg.ica.credential_valid` together with `cawg.identity.assertion.mismatch`,
  and the file `Valid`. Here the first two are `Trusted` and the last two
  are `Invalid` with the mismatch. `credential_valid` is withheld beside an
  envelope failure, as for every envelope failure (SPEC-095 amendment 1).
- `c2pa-rs`'s own `extra_assertion_claim_v1.jpg` names a manifest that the
  store does not hold. Its `general.error` disappears and its mismatch
  stays, so it is still `Invalid`. SPEC-096's AC9 test row was updated.
- Red before green: six tests failed before the code.
- Three mutations were caught: the reached claims ignored in the check,
  the Verifier not passing them, and their URLs read under the identity's
  own label.
- All ICA fixtures and `c2patool` answers were regenerated (new throw-away
  keys). The 51 earlier answers keep the same state and the same `cawg.*`
  codes.
- Corpus before and after (the tree of step 656 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,258 runs a side, no state moves.
  Only `extra_assertion_claim_v1.jpg` and the four new files differ in text.
  At that clock the new files are `Invalid` on both sides, because their
  certificates start on 2026-12-28; the tests run them in 2030.
- `composer check`: 2,330 passed, 1 skipped; the contract is unchanged (279).

## Next

Step 658: which hard binding is the right one (C2PA §15.12) and
`cawg.identity.hard_binding_incorrect`. Until then, a hard binding of an
ingredient that is referenced alone still counts as "a hard binding" for
`hard_binding_missing`, as before.
