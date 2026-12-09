# Step 601 — TIFF built (SPEC-093)

*2026-12-08. SPEC-093 implemented, with the amendments its open question 7
named: SPEC-013 amendment 26, SPEC-024 amendment 7, SPEC-069 amendment 2.*

## What was built

- `src/Container/TiffManifestStoreExtractor.php` walks the main IFD chain
  (classic TIFF and BigTIFF, either byte order), bounded at 4,096 IFDs and
  4,096 entries per IFD, with cycle detection, and reads tag 52545 from
  the last IFD, else the first. A second tag in those two IFDs, a type
  other than 7, a count that differs from the store's LBox, a store that
  is not a `jumb` box, or a store past the end of the file is a
  `ContainerException`. Its `locate()` tells where the entry is.
- `src/Hash/TiffExclusionAllowance.php` allows one region beyond the
  store: that entry's count field, 4 bytes, 8 in BigTIFF. It finds the
  entry with the extractor's `locate()`, so the chain is walked by one
  piece of code.
- `ExclusionAllowance::unsigned()`: each allowance says what its allowed
  bytes are, for the informational's last sentence. JPEG returns
  SPEC-069 amendment 1's words exactly; the four test doubles that
  implement the interface return the same words, so their tests are
  unchanged.
- `FormatDetector` returns `tiff` for `II*\0`, `MM\0*`, `II+\0`, `MM\0+`;
  the `Verifier` takes the TIFF extractor as its last constructor
  parameter, routes `tiff` to it and to the TIFF allowance, and names TIFF
  in the unknown-format message. `bin/fuzz.php` routes TIFF the same way.

## Measured

- **Red, then green.** Step 600 left 44 tests red
  (`vendor/bin/pest --group=SPEC-093`: 44 failed). After the build: 44
  passed (193 assertions).
- `composer check`: 1,866 passed, 1 skipped; `vendor/bin/pest --parallel`
  the same.
- **The corpus against `v0.12.1`** (every file under `tests/Fixtures`,
  without settings and with `trust/full.settings.json`; the old code from
  a worktree with `vendor/` copied, not linked): 2,352 runs a side, 56
  differ. All 56 are the 28 TIFF files, in both modes; no other file
  moved.

## Found during the build

- The first build read every IFD at the wrong place: `StreamReader`'s
  offset argument names the place in an error message, it does not seek.
  The tests caught it (AC1: "IFD 1 is at offset 134221824"); the reads now
  seek first.
- The first build counted tag 52545 in every IFD of the chain for AC5, so
  a tag in a middle IFD beside the one in the last would have been
  refused. The spec says a middle IFD is not looked at (AC4, open
  question 2), so the count now covers the last and the first IFD only,
  as approved. A tag in a middle IFD is then ignored, as in `c2pa-rs`;
  its bytes are hashed like any other. Whether to refuse that case too is
  left as a question; no file has it. *Decided 2026-12-09 (step 606,
  SPEC-093 amendment 4): not refused.*

## Documentation

`docs/comparison.md` (five TIFF rows; TIFF removed from the unsupported
row), `docs/milestones.md`, the TIFF rows in both spec readings (now
covered, the 2.5 tally moved by one), README, and an `Unreleased` section
in `CHANGELOG.md`: this is meant for the next minor (SPEC-093 open
question 6).
