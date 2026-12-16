# Step 609 — The drift alarms compare with `c2patool` 0.29.1

*2026-12-16. Recorded answers, tests and documents; no change to the
verifier.*

`c2patool` 0.29.1 (2026-12-11, `c2pa` 0.92.8) is the first one that carries
the fixes of `c2pa` 0.92.1 to 0.92.8 (steps 564 and 565 read the earlier
ones). Step 554 says what the drift alarms are; this step moves them in the
same way.

## Measured

**The 116 recorded answers**, each file with its criterion's settings:

- **Control first.** 0.29.0 run again gave 115 of its 116 recorded answers
  byte for byte. The other one is the remote Photoshop file, whose signing
  certificate has expired since.
- **0.29.1:** no state and no failure code moved because of the version.
  The three Truepic files and the remote Photoshop file lose
  `assertion.dataHash.match`, which 0.29.0 reported beside
  `assertion.dataHash.mismatch`.

**The whole corpus**, 962 media files, without settings and with the test
certificates' settings, 0.29.0 against 0.29.1: no state and no failure code
moved. 98 of 1,924 runs differ:

| runs | what |
|---|---|
| 72 | `assertion.bmffHash.additionalExclusionsPresent` no longer reported |
| 18 | `assertion.dataHash.match` no longer reported beside a mismatch |
| 8 | the error text for an incomplete JPEG manifest |

**Why the 72.** They are 36 files. In all 36 the exclusions beyond
`/uuid`, `/ftyp` and `/mfra` are exactly `/free` and `/skip`. The 41 other
files whose BMFF hash 0.29.1 could show all exclude something more
(`/mdat`, `/moov`, `stco`, the Pixel paths, two made-up paths), and all 41
keep the code. This verifier still reports it on the 36: SPEC-038's
question, the next step.

**Outside the corpus.** 0.29.1 also reads `c2pa.hash.multi-asset` when the
hard binding fails (`c2pa-rs` pull request 3183). Its two Pixel 10 samples
under the C2PA trust lists: the original is `Trusted` in both, the one
without its trailing video is `Trusted` in 0.29.1 and `Invalid` here. That
is stricter here, and needs its own specification.

## Built

- `tests/Fixtures/c2patool/0.29.1/` replaces `0.29.0/`, which nothing but
  the alarms read. 112 of the 116 files are the same.
- `DRIFT_ORACLE` is `0.29.1`.
- SPEC-013 amendment 27, SPEC-014 amendment 13, `docs/comparison.md` and
  the four READMEs that name the version.

## Seen red

In each alarm one 0.29.1 answer's state was changed by hand, the test run,
and the file restored:

| alarm | answer changed | result |
|---|---|---|
| AC10 | `variants/pixel-changed` → `Valid` | 1 failed |
| AC11 | `public-testfiles/adobe-20220124-C` → `Valid` | 1 failed |
| AC12 | `c2pa-rs/C` → `Valid` | 1 failed |
| AC13 | `writers/openai-20260826-c2pa_2x` → `Trusted` | 1 failed |
| AC17 | `matrix/es256.png` → `Trusted` | 1 failed |
| SPEC-014 AC10 | `jpg` → `Invalid` | 1 failed |
