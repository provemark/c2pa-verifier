# Step 594 — Prepare 0.12.1

*2026-12-05.* Maurice: "ok, niet voorlopen. bereid de patch-release voor".
A patch: the contract is unchanged (218 symbols; `composer check`'s
surface check passes), and `StatusCode::ManifestTextMultipleWrappers`
stays, no longer emitted.

It carries:

- steps 587–588 (SPEC-035 amendment 8: a zeroed Redaction UUID box is a
  redaction);
- steps 589–590 (SPEC-047 amendment 3, SPEC-008 amendment 4: the same
  chain under label 33 and `"x5chain"` is one credential);
- steps 591–592 (SPEC-060 amendment 4: a cut or doubled text wrapper is
  no manifest);
- the documentation steps 583–586 and 593 (the reading of C2PA 2.5).

## What changes

- **`CHANGELOG.md`.** *Unreleased* becomes **0.12.1 — 2026-12-05**, with
  an introduction and the comparison below.
- **The version.** `Verifier::VERSION` is `0.12.1`.
- **`README.md`.** The sentence on the current tag names 0.12.1.
- `SECURITY.md` is unchanged: no finding.

## Measured against `v0.12.0`

**Setup.** A worktree at `v0.12.0` with a copied `vendor/` (its
`VERSION` read 0.12.0, so it loaded its own `src/`). Both sides run
`Command::run()` in process with the four verifiers the shim builds.

**Files.** The 1,245 under `tests/Fixtures/`, except `.md`, `.json`,
`.pem` and `.php`. A `.txt` file is run with `--text`.

**Configurations**, all with `--at 2026-12-05T12:00:00Z`: none; the
programme's lists as `--trust-list` / `--tsa-trust-list` (the JSON copies
of steps 551, 561 and 576, `C2PA-TRUST-LIST.json` `709555a0…`,
`C2PA-TSA-TRUST-LIST.json` `6f409f08…`); the conformance test root; the
file's own `<name>.settings.json` where one exists. Each as a report and
as `--crjson`. The version string is replaced before comparing: 7,738
runs a side.

**Results:**

- No exception and no exit 2 on either side.
- 66 runs differ, in eleven files:
  - `redaction-uuid/zeroed.png` (SPEC-035 amendment 8):
    `Invalid` → `Valid` (`signingCredential.untrusted`) in each
    configuration;
  - `chain-constraints/x5chain-same-unprotected.png` (SPEC-047
    amendment 3): `Invalid` (`signingCredential.invalid`) → `Valid`
    (`signingCredential.untrusted`);
  - `chain-constraints/x5chain-both.png`,
    `manifest-probes/x5chain-unprotected-too.png`, `cose/double-label.png`:
    `Invalid` before and after, other explanations; `double-label` now
    `signingCredential.invalid` (step 590);
  - `text/two-wrappers.txt`, `version-2.txt`, `cut-in-store.txt`,
    `letter-in-run.txt` (no manifest now) and `bad-then-good.txt`
    (`assertion.dataHash.mismatch` now): exit 1 before and after
    (SPEC-060 amendment 4);
  - `c2pa-rs/video1.mp4`: the two reports are identical when run
    without the replacement; its claim generator `c2pa-rs/0.12.0` was
    turned into `VERSION` on the old side only. No difference in the
    verifier.
- Every other run is byte for byte the same, crJSON included.

## Checks

- `bin/package-check.php`: 737 files, 7.0 MB, 2.4 MB as a zip.
- CI on `d8e6a9d` (step 592): 9 of 9 `success`.

## Left

Each on Maurice's word:

1. tag `v0.12.1`, the GitHub release, then Packagist;
2. downstream: a constraint of `^0.12` admits it; the library, the Drupal
   module, the WordPress plugin and the demo are on `^0.11` and stay
   there until they want it.
