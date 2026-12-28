# Step 658: the specific hard binding

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 20, AC22 (AC7 changed);
SPEC-096 amendment 5.

## What this step does

An identity assertion is bound to the asset by referencing its hard binding,
the assertion that hashes the content. Until now the envelope check asked
only whether some reference had a hard binding label. Since step 657 a
reference may point into an ingredient's manifest. So an identity could
reference only its ingredient's `c2pa.hash.data`, and still pass. It would
then be bound to the earlier asset, not to this one: the same identity would
pass on any file with that ingredient.

CAWG Identity Assertion 1.4 §5.1.1 says the list MUST include "the specific
hard binding assertion" chosen as in the opening paragraph of C2PA 2.4
§15.12, and "MUST NOT include a reference to any other hard binding
assertion". §7.1 names `cawg.identity.hard_binding_incorrect` for an
incorrect one.

§15.12 says which hard binding counts:

- for a standard manifest, its own;
- for an update manifest, that of its `parentOf` ingredient's manifest;
- if that is an update manifest as well, that of the first standard
  manifest up the chain.

The verifier already uses this rule for the active manifest. Now it applies
the same rule to the manifest the identity is in, starting from that
manifest (`UpdateManifestCheck::bindingManifest` got a `$from`). For an
identity in an ingredient's manifest, that manifest is the start, because it
was the active manifest when it was signed. This is reasoned: §15.12 speaks
of the active manifest only.

A reference whose last segment is a hard binding label is the specific one
when its absolute URI names that binding in that manifest. Its hash is
judged by the check of amendment 1, as before.

| references to a hard binding | result |
|---|---|
| none | `cawg.identity.hard_binding_missing` (as before) |
| only the specific one | nothing |
| none of them the specific one, or the specific one beside another | `cawg.identity.hard_binding_incorrect` (new, a failure) |

If no standard manifest with a hard binding is found for the identity's
manifest, there is no specific one, so any reference to a hard binding is
`incorrect`. When such a manifest is active, it is already rejected with
`claim.hardBindings.missing`.

## What `c2pa-rs` does

`c2pa-rs` 0.92.1 looks only for a reference with a hard binding label and
never names `hard_binding_incorrect`. That is a check it does not make, so
the spec is followed.

## Files

`bin/make-ica-variants.php`, now with `icSignUpdate()` (`c2patool
--update`) and `icReplace(hardBinding:)`:

- `ica-update.png`: an update manifest; the identity references its
  parent's `c2pa.hash.data`.
- `ica-update-none.png`: an update manifest; the identity references its own
  `c2pa.actions.v2` and no hard binding.
- `ica-binding-ingredient.png`: a standard manifest; the identity references
  only its ingredient's `c2pa.hash.data`.
- `ica-binding-both.png`: a standard manifest; the identity references its
  own and its ingredient's.
- `ica-update-ingredient.png`: a standard manifest whose `parentOf`
  ingredient is `ica-update.png`'s update manifest, so the identity sits in
  an ingredient.

## Measured

- `c2patool` 0.29.1, under all three settings, keeps every file `Valid`:
  - `ica-update.png`, `ica-binding-ingredient.png`, `ica-binding-both.png`
    and `ica-update-ingredient.png` give `cawg.identity.assertion.mismatch`
    ("referenced assertion not in claim"), as it looks in the own claim
    only (step 657).
  - `ica-update-none.png` gives `hard_binding_missing` and also
    `assertion.mismatch` on the update manifest's own `c2pa.actions.v2`. The
    generator writes that reference as an absolute URI, and the claim lists
    it relative. `c2pa-rs` strips the absolute prefix from the claim's URL
    only, not from the reference, so it does not find it. This verifier
    resolves both to the same absolute URI, as it has since SPEC-095
    amendment 1.
- Here:
  - `ica-update.png` and `ica-update-ingredient.png` are `Trusted`.
  - `ica-binding-ingredient.png` and `ica-binding-both.png` are `Invalid`
    with `hard_binding_incorrect`.
  - `ica-update-none.png` is `Invalid` with `hard_binding_missing`.
- Red before green: the two `incorrect` cases failed before the code (the
  status code did not exist). The two update-manifest cases already passed
  after step 657; they pin that behaviour, and the mutations below show
  that they test the new code.
- Four mutations were caught:
  - the manifest's own bindings used for an update manifest;
  - `incorrect` never raised;
  - any hard-binding label taken as the specific one;
  - the chain always started at the active manifest. This one first
    survived, because every identity sat in the active manifest. It was
    caught after `ica-update-ingredient.png` was added.
- All ICA fixtures and `c2patool` answers were regenerated (new throw-away
  keys). The 63 earlier answers keep the same state and the same `cawg.*`
  codes.
- Corpus before and after (the tree of step 657 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,298 runs a side, no state moves.
  Only `ica-binding-ingredient.png` and `ica-binding-both.png` differ in
  text, where `hard_binding_incorrect` is now named. No identity in the rest
  of the corpus references any hard binding other than its own manifest's.
- `composer check`: 2,335 passed, 1 skipped; one new status code, contract 280.
