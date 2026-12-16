# Step 610 — `free` and `skip` are not additional exclusions

*2026-12-16. SPEC-038 amendment 3, approved by Maurice van Loon.*

## What it is

A BMFF hash (MP4, MOV, AVIF, HEIC) may leave boxes out. Some always are:
the C2PA `uuid` box, `ftyp` and `mfra`. For anything more the report says
`assertion.bmffHash.additionalExclusionsPresent`, an informational code.
`free` and `skip` are padding, and `c2pa-rs` leaves them out by default, so
nearly every file it signs had the code.

C2PA 2.4 §15.12.2 names `free` and `skip` beside the required exclusions:
they do not give the code. `c2patool` 0.28.0 gave it anyway and this
verifier followed. `c2patool` 0.29.1 no longer does.

## Built

`BmffHashCheck::hasAdditionalExclusions()` passes a top-level `/free` and
`/skip`; the explanation names them. `/moov/free` and any other path still
give the code.

## Measured

- **Red first.** AC5 failed on `fixture-signed.mp4`, which still had the
  code; after the change it passes.
- **One more test moved.** SPEC-071 AC1 pinned the code on two files that
  `c2pa-rs` writes.
- **The corpus, before and after**, 962 media files with two settings:
  70 of 1,924 runs differ (35 files), each by exactly this one code. No
  state and no failure code moved.
- **Against 0.29.1's 36 files.** 33 are the same. Three lose the code only
  there, because they never had it here: two have a malformed `subset`, one
  a box of size 0 that is not last, and each is refused before the code.
  Two lose it only here, because `c2patool` gives no report on them
  (`bmff-probes/init-no-count.mp4`, `claim-alg/entries-alg.mp4`).
- **Mutations, each failing:** `/skip` left out (3 tests), `/moov/free`
  let through (1), `/mdat` let through (2).

## What is given up

What an excluded `free` box holds is not signed, and the report no longer
hints at it. The hint was on nearly every file and did not name the boxes.
