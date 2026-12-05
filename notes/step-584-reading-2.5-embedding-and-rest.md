# Step 584 — Reading C2PA 2.5: Appendix A, chapters 5 to 11 and the rest

*2026-12-05.* The sixth step of the 2.5 reading. Docs only. The last 119
rows of the 2.4 reading were read again: Appendix A (embedding), 2.4 §5 to
§11, the deprecation appendix (now E, with a new Appendix H of deprecated
constructs), and live media (§15) as one block.

## What was found

- **Mostly renumbering and rewording.** §11 is rewritten around one table
  of the C2PA JUMBF boxes; "time-stamp" became "time stamp"; RFC 8152
  became RFC 9052. The rules a validator meets are the same.
- **Unknown boxes** must now meet the toggle and label rules. The parser
  already applies them to every description box.
- **Text wrapper padding** (A.8.5, new) is already read: the padding is
  counted and not judged.
- **BMFF placement** (A.5.2) is looser than 2.4 (the box may sit next to
  `moov`); nothing here checks the position, as before (P10-2).
- **Two rules became stricter for writers without a matching check in
  §14:** `caBX` *shall* precede `IDAT` (2.4: recommended), and an update
  manifest's ingredient is a v3 ingredient (2.4: v1 or v2 too). Here both
  are read as before. No verdict on content depends on them; they go into
  step 585's list.
- **The status table** moved five constructs: `c2pa.hash.segment` defined;
  `templateParameters`, the string label `"x5chain"`, `trustListUri` and
  `c2pa.removed` deprecated. Validators keep accepting `"x5chain"`, as
  this verifier does.
- **New formats** (TTML, MIDI, `.fact*`, Parquet, ONNX, SafeTensors, Ogg
  Vorbis, append-only text) are not read: no verdict.
- A blank line inside the tally table of `docs/reading-c2pa-2.5.md` broke
  the table; removed.

No candidate.

## Measured and reasoned

- Measured: the per-section diffs of 2.5 chapters 5 to 11, Appendix A and
  Appendices E and H against 2.4; the status-of-constructs table parsed
  from both pages, column 2.4 against column 2.5.
- Read: `UpdateManifestCheck::rules()`, `JumbfParser::description()`,
  `PlainTextManifestStoreExtractor`, `JpegManifestStoreExtractor` (stops at
  the first SOS), `HashedUriCheck`.
