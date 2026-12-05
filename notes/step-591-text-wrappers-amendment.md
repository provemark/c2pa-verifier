# Step 591 — SPEC-060 amendment 4 proposed: a cut or doubled text wrapper is no manifest

*2026-12-05.* Spec text only; no code. The amendment waits for approval.

## Why

C2PA 2.5 §14.5.2.6 and A.8.4.2: a candidate that does not fully decode
is ignored, and none or more than one valid wrapper is "no manifests";
§14.12.1.3.3 says the same of a partly copied text. 2.5 removed
`manifest.text.multipleWrappers` and `manifest.text.corruptedWrapper`.
This verifier refuses such texts as `Invalid` (SPEC-060 amendment 3).
Decision S4 of the 2.5 reading: follow 2.5 for text.

## What the amendment says

- A valid wrapper is the frame `c2pa` 0.92.1 decodes (`decode_frame()`):
  the magic, version 1, and a run holding the declared length.
- Other candidates are ignored and stay text, inside the data hash.
- None or several valid wrappers: no manifest.
- One valid wrapper: its store is judged as a store. A length under 8 or
  an LBox that differs stays `Invalid` with `manifest.text.corruptedWrapper`
  (Maurice: keep that code). `length-too-long.txt` stays `Invalid`.
- The verifier's own limits stay `general.error`.

## Measured and reasoned

- Measured today (`bin/c2pa-verify --text`): `two-wrappers`, `version-2`,
  `cut-in-store`, `letter-in-run`, `bad-then-good`, `length-too-long` are
  `Invalid` with a text code; `magic-other` and `no-marker` have no
  manifest.
- Measured in step 586: `c2patool` 0.28.1 (text build) says *No claim
  found* to the first four, `Invalid` (`assertion.dataHash.mismatch`) to
  `bad-then-good`, `Valid` to `length-too-long`.
- Read: C2PA 2.5 §14.5.2.6, A.8.4.2, §14.12.1.3.3; `c2pa` 0.92.1
  `src/asset_handlers/plain_text_io.rs`.
- Reasoned: no file becomes `Valid` or `Trusted`; an ignored candidate's
  bytes are hashed as text, and none or two valid wrappers give no
  manifest.
