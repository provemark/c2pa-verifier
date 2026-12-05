# Step 581 — Reading C2PA 2.5: §14.1 to §14.9

*2026-12-05.* The third step of the 2.5 reading. Docs only. §14
(validation, 2.4 §15) differs from 2.4 in 74 of its 110 sections and holds
149 of the rows to be read again, so it is split: this step reads §14.1 to
§14.9 (results, locating the store, the signature, the time stamp,
revocation); step 582 reads §14.10 to §14.12. The rest of the plan moves
up by one (§16 in 583, Appendix A in 584, the dropped rules and the tally
in 585).

## What changed in 2.5, and what it means here

- **Wording.** "Time stamp" for "time-stamp"; the time-stamp procedure's
  codes spelled `timeStamp.*`, as the code table always had them; RFC 2630
  → RFC 5652, RFC 8152 → RFC 9052, RFC 7230 → RFC 9110.
- **The code table** moved to Appendix D: 126 codes, 21 new, 10 of 2.4's
  gone. This verifier holds 74 of the 126. It still emits two of the
  removed ones, `manifest.text.corruptedWrapper` and
  `manifest.text.multipleWrappers` (SPEC-060).
- **Status entries** may carry `resourceUrl` instead of `url`, for linked
  resource integrity. No code raised here concerns one; a recorded entry
  without `url` acknowledges nothing, which can leave a code standing but
  never removes one.
- **Locating the store** (§14.5.1) is now explicit: it has no status code,
  and none found, or more than one where one is allowed, *shall* be
  treated as no manifests. This verifier refuses a second store as
  `Invalid`. That is candidate S4: another outcome, not a more lenient
  one.
- **New codes for unreadable stores** (`manifest.inaccessible.encrypted`,
  `.malformed`): here a malformed store is `general.error` or a claim code,
  `Invalid` either way; `c2pa-rs` 0.92.1 has neither code.
- **New formats** (append-only text, TIFF, WARC) and the procedures for
  HTML and structured text: none is read here.
- **The time stamp.** 2.5 names `claimSignature.insideValidity` as the
  success on the path with a trusted time stamp too, and explains that a
  failing time stamp never rejects the manifest. Both as here since step
  555.
- **Revocation.** 2.5 dropped the sentence telling validators to check
  `revocationReason` for `removeFromCRL`. The verifier still does; step 585
  gathers the dropped rules.

## Measured and reasoned

- Measured: the per-section diff (scratch script, pages of 2026-12-05);
  the code lists of 2.4 §15.2.2 and 2.5 Appendix D extracted from the
  pages and compared with `src/Report/StatusCode.php` (126 / 115 / 77; 74
  of 2.5's held); `c2pa-rs` 0.92.1's source searched for the new codes and
  rules (`claim.actions.missing`, `ingredientLocationMismatch`,
  `whenStart`, `processStart`, linked resource integrity and segment hash:
  none; the redaction UUID and `relatedAssertions`: present, read in step
  582).
- Read: `IngredientManifestCheck::recorded()`, `Verifier::verify()`,
  `PlainTextManifestStoreExtractor`, `OcspCheck::statusOf()`.
- Not measured: what `c2patool` 0.29.0 does with two stores (S4).
