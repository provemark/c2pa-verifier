# Step 583 — Reading C2PA 2.5: §16, standard assertions

*2026-12-05.* The fifth step of the 2.5 reading. Docs only. 2.4 §18 is 2.5
§16, regrouped; 132 of 201 sections differ, and 98 rows of the 2.4 reading
were read again.

## What was found

- **Mostly no change for a validator.** The differences are the
  regrouping, CDDL with its comments on separate lines, and rules for
  writers (`allActionsIncluded` now *shall* for generators, templates'
  `templateParameters` deprecated, `trustListUris`). The validator side of
  the new assertions (segment hash, linked resource integrity, an
  ingredient's `relatedAssertions`, action times) is in §14 and was read in
  step 582.
- **One 2.4 *by design* is now the rule.** 2.4 said a v3 ingredient
  without `activeManifest` carries no `validationResults`; this verifier
  never refused that. 2.5 allows it (to record, say, `manifest.inaccessible`
  for a remote manifest).
- **The BMFF hash with both `hash` and `merkle`.** 2.5 §16.3.2.2 now says
  in words which combinations belong to which file: both are allowed for a
  non-fragmented MP4, which SPEC-080 reads; a fragmented one carries only
  `merkle`. Here a fragmented one with both is refused as
  `assertion.bmffHash.mismatch`; 2.5 §14.12.2 names
  `assertion.bmffHash.malformed`. Step 582's row called that *covered*; it
  is corrected to *partial (the code)*.
- **RIFF data hashes** (§16.3.1.6, new) are read with Appendix A in step
  584, which holds the RIFF embedding.

No candidate.

## Measured and reasoned

- Measured: the per-section diff of §16 against 2.4 §18, filtered to the
  lines that name validation, rejection, failure codes or consumers.
- Read: `IngredientAssertion::fromAssertion()` (results without a
  manifest are accepted), `BmffHashCheck` (the fragmented case's code).
