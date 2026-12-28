# Step 665: CAWG training-mining and metadata, read

**Date:** 2026-12-28. **Docs only.**

## What was read

- **CAWG Training and Data Mining Assertion 1.1** (ratified 16 May 2025),
  label `cawg.training-mining`. It is a map `entries`. The four predefined
  keys are `cawg.data_mining`, `cawg.ai_inference`, `cawg.ai_training` and
  `cawg.ai_generative_training`; custom labels are allowed, and the
  `cawg.` prefix is reserved. Each entry has a `use` of `allowed`,
  `notAllowed` or `constrained`, and an optional `constraint_info`. A
  consumer without further information treats `constrained` as
  `notAllowed`. It replaces C2PA 1.4's `c2pa.training-mining`, which C2PA
  2.x no longer defines.
- **CAWG Metadata Assertion 1.1** (ratified 16 May 2025), label
  `cawg.metadata`. It is one JSON content box holding JSON-LD with
  `@context`, as C2PA's metadata assertions are. The field restrictions
  of C2PA's appendix for `c2pa.metadata` do not apply to it.

Neither specification has a validation section, and neither defines a
status code. C2PA 2.4 §15.10.3.2.4 asks no assertion-specific validation of
`c2pa.metadata` either.

## What happens with them

This verifier treats both like any assertion: their hashed URIs are
checked, so a changed one fails, and their content is shown in the JSON
report as decoded.

Measured on `c2pa-rs/C_with_CAWG_data.jpg`: `c2patool` 0.29.1 shows the same
`cawg.training-mining` content, with its keys sorted.

`c2pa-rs` 0.92.1 checks nothing in a training-mining assertion. For a
version 2 claim it does decode every assertion whose label ends in
`.metadata`, `cawg.metadata` included (`METADATA_LABEL_REGEX`). It stops the
validation when `@context` is missing (`Claim::verify_metadata`). Here that
is not judged, by Maurice's decision of 2026-10-09 (SPEC-063 amendment 2):
§15.10.3.2 lists no validation for it. The difference was already recorded
for `c2pa.metadata` and now names `cawg.metadata` too.

## In the corpus

- 4 files carry `cawg.training-mining`.
- 5 carry `c2pa.metadata`.
- 2 carry the old C2PA 1.4 `c2pa.training-mining`, read as an assertion
  like any other.
- None carries `cawg.metadata`.

## Decided

Maurice, 2026-12-28: document only. There is nothing to check, and
inventing a check (on the CDDL, say) would depart from the specification
and from `c2pa-rs`. A convenience accessor for the permissions
(`trainingMining()`) was offered and not taken; it can come later as its
own spec.
