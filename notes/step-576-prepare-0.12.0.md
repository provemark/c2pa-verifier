# Step 576 — Prepare 0.12.0

*2026-12-05.* Maurice: "akkoord, bereid 0.12.0 voor". It is a minor:

- the contract grows from 217 to 218 symbols
  (`FragmentedVerifier::__construct`, step 574);
- `Verifier` and the command line take a new option.

It carries:

- steps 565–567 (reading, a feasibility measurement, a PHPStan fix);
- SPEC-092 (ML-DSA, opt-in): steps 568–570 and 572–575;
- step 571 (SPEC-067 amendment 2, from the review of the code changed
  since 0.10.0).

## What changes

- **`CHANGELOG.md`.** *Unreleased* becomes **0.12.0 — 2026-12-05**, with
  an introduction: why it is a minor, and the corpus comparison below.
- **The version.** `Verifier::VERSION` is `0.12.0`.
- **`README.md`.** The sentence on the current tag names 0.12.0 and what
  it changes.
- **`SECURITY.md`.** A new entry under *Findings so far*: the review of
  2026-12-04 and its one finding, *not counted*. The rule that broke is
  this verifier's own, stricter than `c2patool`, which does not refuse
  such a file. The hashed box was always the real one.

## Measured against `v0.11.5`

**Setup.** A worktree at `v0.11.5` with a copied `vendor/`, checked to
load its own `src/` (`VERSION` 0.11.5). Both sides run the command in
process, as the shim builds it without `--ml-dsa`.

**Files.** The 1,239 under `tests/Fixtures/`, except `.md`, `.json`,
`.pem` and `.php`.

**Configurations**, all with `--at 2026-12-05T12:00:00Z`:

- none;
- the programme's lists as `--trust-list` / `--tsa-trust-list`: the same
  local copies as steps 551 and 561, the JSON lists in the book
  repository's `fixtures/trust/` (`C2PA-TRUST-LIST.json`, SHA-256
  `709555a0…`; `C2PA-TSA-TRUST-LIST.json`, `6f409f08…`). The first run
  used the WordPress plugin's PEM copies by mistake, because the copies
  were looked for as `.pem` only and the earlier notes gave no path. This
  configuration was run again with the JSON lists; see below;
- the conformance test root
  (`tests/Fixtures/conformance-test/root.settings.json`);
- the file's own `<name>.settings.json`, where one exists.

For each file and side: the report with its exit status, and `--crjson`.
The version string is replaced before comparing. That is 7,702 runs a
side.

**Results:**

- No exception and no exit 2 on either side.
- 62 runs differ, all in eight files that are new since `v0.11.5`.
- **One verdict moves**, in 3 runs: `databox/databox-twin-unknown-uuid.png`
  (step 571), `Valid` → `Invalid` with `assertion.missing`, in each
  configuration it has.
- **The seven ML-DSA probes** (`ml-dsa/*.png`, `.jpg`, `.mp4`) keep
  their verdict, `Invalid`, and every code. Only the explanations
  differ. Before, they read "alg -48 is not supported (C2PA 2.4 …)" and
  "key of type other (10496 bits)". Now they name ML-DSA-44 and say it is
  accepted only when turned on (SPEC-092).
- Every other run is byte for byte the same, crJSON included.
- **Rerun with the JSON lists** (the step 551 copies), report and crJSON:
  2,478 runs a side, no exception, no exit 2. The same eight new files
  differ, as above. One more file shows a difference that the comparison
  itself makes: `c2pa-rs/video1.mp4`. Its claim generator reads
  `c2pa-rs/0.12.0`, which the version-string replacement turned into
  `VERSION` on the new side once `VERSION` was 0.12.0. That is no
  difference in the verifier. The PEM run came before the version bump,
  so there the replacement touched nothing.

## Checks

- `bin/package-check.php`: 718 files, 6.7 MB, 2.4 MB as a zip, counted on
  the uncommitted tree.
- CI on `49f0edf` (steps 572–575): run 47488526282, 9 of 9 `success`,
  the ML-DSA job on OpenSSL 3.5.9 with 19 passed.

## Left

Each on Maurice's word:

1. tag `v0.12.0`, the GitHub release, then Packagist;
2. downstream. The library, the Drupal module, the WordPress plugin and
   the demo can stay on `^0.11` until they want the option; a constraint
   of `^0.11` does not admit `0.12.0`.
