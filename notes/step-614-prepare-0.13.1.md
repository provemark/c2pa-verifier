# Step 614 — Prepare 0.13.1

*2026-12-16.* Maurice: "ja" to preparing a 0.14.0, then "kan het niet in een
13.1?". It can. The public contract grows by four `StatusCode` cases and a
refusal is loosened, which in this project usually waits for a minor. But
`0.10.1` shipped a new status code in a patch for the same reason: a caller
on `^0.13` receives it without changing its constraint. The CHANGELOG says
what such a caller should know.

It carries steps 608–613: Pint, the drift alarms on `c2patool` 0.29.1,
SPEC-038 amendment 3 (`free`, `skip`) and SPEC-094 (the multi-asset hash).

## Fixed while preparing

A list may name one assertion from all its parts, and each time the box was
hashed again. A hostile 12 MB file took 1.86 s, against 0.05 s in 0.13.0.
Each box is now hashed once: 0.1 s. Looking up the claim's references a
second time doubled the time on a claim with thousands of entries (2.83 s
against 1.26 s); only references that can matter are now looked up (1.73 s
against 1.43 s). SPEC-094 amendment 3.

## Measured against `v0.13.0`

A worktree at the tag with a copied `vendor/`, the command line run in
process. Everything under `tests/Fixtures/` except `.md`, `.json`, `.pem`
and `.php`: 1,332 files. Four configurations with
`--at 2026-12-17T12:00:00Z` (none; the programme's trust lists
`709555a0…` and `6f409f08…`; the conformance test root; the file's own
settings), each as a report and as `--crjson`: 8,378 runs a side.

- No exception, no exit 2 on either side.
- Five files change verdict: `image-in-two`, `optional-missing`,
  `parts-64`, `png-optional-missing` and `reference-relative`, under
  `multi-asset/`. `Invalid` to `Valid`, and to `Trusted` with their root.
- 112 files differ in some run: 47 under `multi-asset/` and 65 BMFF files.
  The 65 are equal once `assertion.bmffHash.additionalExclusionsPresent` is
  left out, explanations included (SPEC-038 amendment 3).

## Tampering

- **Exhaustive**, on three small probes that are `Trusted`: every byte
  outside the store changed in turn (6,699 files), none other than
  `Invalid`. The complete probe cut at each of its 6,033 lengths: accepted
  at one only, where exactly the optional part is gone. The two probes
  already without it: at none.
- **Random**, `bin/fuzz.php` with seed 614 and, with `--trust`, seed 615:
  25,000 runs, 0 faults, 0 raised above the unmutated state. 11 suspects,
  all of them flips in the unprotected header of the Pixel file, on runs
  that are `Invalid`; `v0.13.0` gives the same kind.

## The library

`provemark/content-credentials` requires `^0.13`, so it will receive this
release by itself. Its test suite, run on a clone with this `src/`: 542
passed, as on 0.13.0. It has no exhaustive `match` on `StatusCode`.

## Checks

`composer check`, `bin/api-check.php` (222 symbols) and
`bin/package-check.php` pass; the numbers are in `AI-LOG.md`.

## Left

Each on Maurice's word: push, CI, tag `v0.13.1`, the GitHub release, then
Packagist; a comment on issue #7; the WordPress plugin and the other callers
below `^0.13`.
