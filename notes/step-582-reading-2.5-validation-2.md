# Step 582 — Reading C2PA 2.5: §14.10 to §14.12

*2026-12-05.* The fourth step of the 2.5 reading: assertions, ingredients
and the asset's content. Docs only. 94 rows of the 2.4 reading were read
again; 13 rules are new.

## What changed in 2.5, and what it means here

- **Redaction gets a defined form** (§14.10.3): a kept assertion becomes
  one UUID box with the C2PA Redaction UUID and zeros, and a validator
  shall accept it. `c2pa-rs` 0.92.1 does. This verifier hashes the box and
  fails it: **candidate S3**, stricter. It was P06-9 in the 2.4 reading,
  set aside because no CBOR reader would read zero bytes; 2.5 makes it a
  UUID box, so the verdict now depends on it.
- **New rules that `c2pa-rs` 0.92.1 does not apply**, so the verdict here
  equals `c2patool`'s and is more lenient than 2.5. Already on the list in
  `docs/milestones.md` (steps 416–418): the action times, `c2pa.deleted`,
  a redacted ingredient as a target, `ingredientLocationMismatch`,
  `assertion.redacted`, an ingredient's own `relatedAssertions`. New to
  the list, added in step 585: `c2pa.hash.segment` as a hard binding and as
  a forbidden label in cloud data and external references;
  `claim.actions.missing` (here the same verdict under
  `assertion.action.malformed`); the `processStart`/`processEnd` check on
  assertion metadata; the whole of `c2pa.linked-resource-integrity`. None
  lets a changed asset byte, assertion or signature pass.
- **Where an opening action may stand** is now "the first actions
  assertion of `created_assertions` or of `gathered_assertions`, not both".
  The existing checks give the same outcome.
- **The hard binding must be in `created_assertions`** (§14.12): this
  verifier has required that since SPEC-013 amendment 13, from 2.4 §10.2.2.
- **Ingredients.** 2.5 drops the sentence that asked for
  `ingredient.unknownProvenance` (the code stays in Appendix D, and is
  still issued) and replaces the merge of recorded `validationResults` with
  "return each status code". P06-11 stays partial; no verdict depends on
  it.
- **Text.** Padding after the wrapper is allowed; two wrappers and a
  truncated wrapper are now "no manifests" (part of S4, step 581).
- **New formats** (structured text, ONNX, SafeTensors, WARC, append-only
  text): not read.

## Measured and reasoned

- Measured: the per-section diff of §14.10 to §14.12; `c2pa-rs` 0.92.1's
  source for the redaction UUID (`store_core.rs`: zeros accepted, other
  bytes `assertion.notRedacted`), `relatedAssertions` (actions only),
  `hash.segment`, linked resource integrity, `claim.actions.missing`,
  `processStart` (none).
- Read: `HardBindings`, `CloudDataCheck`, `ExternalReferenceCheck`,
  `ActionsCheck`, `IngredientManifestCheck`, `Verifier` (the
  `gathered_assertions` rule), the full 2.5 text of §14.11.3.3.
- Not measured: S3 (needs a probe; `c2patool`'s builder removes rather
  than zeroes).
