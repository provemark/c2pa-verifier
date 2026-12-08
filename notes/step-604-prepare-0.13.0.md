# Step 604 — Prepare 0.13.0

*2026-12-08.* Maurice: "maak release 0.13.0 klaar". It is a minor:

- the report's `format` has a new value, `tiff`;
- the `Verifier` constructor takes a new last parameter, the TIFF reader
  (SPEC-013 amendment 26).

A caller that names its arguments or passes none needs no change. The
recorded public surface is unchanged (`bin/api-check.php`): the new
classes are `@internal`.

It carries steps 595–603:

- the measurement (595);
- SPEC-093 and its fixtures, tests and build (596–601);
- the fixes from two reviews (602–603, amendments 2 and 3).

## What changes

- **`CHANGELOG.md`.** *Unreleased* becomes **0.13.0 — 2026-12-08**, with
  an introduction: why it is a minor, and the comparison below. The TIFF
  entry names the two reviews.
- **The version.** `Verifier::VERSION` is `0.13.0`.
- **`README.md`.** The sentence on the current tag names 0.13.0 and what
  it adds.
- **`SECURITY.md`.** A new entry under *Findings so far*: the two
  reviews, marked *not counted, never released*. They found no wrong
  `Valid` or `Trusted`; they found a crash, a slow walk and a memory
  blow-up, all on hostile TIFFs, all fixed before the release.

## Measured against `v0.12.1`

**Setup.** A worktree at `v0.12.1` with a copied `vendor/` (its
`VERSION` read 0.12.1, so it loaded its own `src/`). Both sides run
`Command::run()` in process with the four verifiers the shim builds.

**Files.** Everything under `tests/Fixtures/`, except `.md`, `.json`,
`.pem` and `.php`. That is 1,245 on the old side and 1,273 on the new:
the 28 TIFF files are new. A `.txt` file is run with `--text`.

**Configurations**, all with `--at 2026-12-08T12:00:00Z`:

- none;
- the programme's lists as `--trust-list` / `--tsa-trust-list`: the JSON
  copies of steps 551, 561, 576 and 594, `C2PA-TRUST-LIST.json`
  `709555a0…` and `C2PA-TSA-TRUST-LIST.json` `6f409f08…`;
- the conformance test root;
- the file's own `<name>.settings.json`, where one exists.

Each runs as a report and as `--crjson`: 7,738 runs on the old side and
7,906 on the new. Two strings are replaced before comparing:

- the version string;
- in the "unsupported file type" message, which now names TIFF among the
  signatures, `GIF, TIFF, WebP` is read as `GIF, WebP`.

**Results:**

- No exception and no exit 2 on either side.
- Of the 7,738 runs both sides have, **0 differ**, crJSON included.
- The 168 runs only the new side has are the 28 TIFF files. The SPEC-093
  tests pin their verdicts.
- Before the message was replaced, 1,338 runs differed. All of them were
  files that are no image (`.bin`, `.crt` and the like), whose message
  names TIFF now. Their exit code and state are the same.

## Fuzzing on the release code

`php bin/fuzz.php 606 1000 <out> tests/Fixtures/fixture-signed.tif
tests/Fixtures/tiff`, and seed 607 with `--trust`, on step 603:

- 20,625 and 16,500 runs; 0 faults; 0 raised above the unmutated state;
  slowest run 0.01 s; peak memory 8 MiB;
- 349 suspects, every one changed only inside a COSE `pad` byte string,
  which the signature leaves unsigned by design. This was checked by
  diffing each against its original.

## Checks

- `bin/package-check.php`: 746 files, 7.1 MB, 2.5 MB as a zip.
- `bin/api-check.php`: the recorded surface matches.
- `composer check`: 1,870 passed, 1 skipped.
- CI on `f1646e5` (step 603): run 48128506440, 9 of 9 `success`.

## Left

Each on Maurice's word:

1. tag `v0.13.0`, the GitHub release, then Packagist;
2. downstream:
   - the ResourceSpace plugin is the one that asked for TIFF, and moves
     its lock file (its SPEC-001 amendment 1);
   - the library, the Drupal module, the WordPress plugin and the demo
     can stay on their constraint, which does not admit `0.13.0`, until
     they want TIFF.
