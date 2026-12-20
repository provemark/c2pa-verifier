# Step 634 — Prepare 0.13.2

*2026-12-20.* Maurice: "ja, werk de patch 0.13.2 uit". He wants 0.14.0
released only when all of CAWG is in; one fix on `main` should not wait
that long.

## What it is

A patch on a branch from `v0.13.1`, `release-0.13.2`, with two steps taken
over from `main`:

- **step 624**, a signing certificate with a path length is refused
  (SPEC-015 amendment 13, SPEC-061 amendment 10): a wrong `Trusted` up to
  `0.13.1`;
- **step 632b**, a third place that names *now*, masked in the CLI test:
  test only, so that the tag's CI does not fail on the same race.

Nothing of steps 618–623 or 625–633 (CAWG identity, the empty
`gathered_assertions` that ended where it began) is on the branch. The
contract does not change (222 symbols), so a caller on `^0.13` receives it.

In the logs (`AI-LOG.md`, `NOTES.md`, `docs/comparison.md`) only the
entries of the two steps were taken over.

## What changes

- **`CHANGELOG.md`**: **0.13.2 — 2026-12-20**.
- **The version**: `Verifier::VERSION` is `0.13.2`.
- **`README.md`**: the sentence on the current tag.
- **`SECURITY.md`**: the fault counted, 36 cases. The sentence "The method
  — for every rule of the form …", whose first line was lost when 0.13.0
  was prepared, is restored here too.

## Measured against `v0.13.1`

A worktree at `v0.13.1` with a copied `vendor/` (it loaded its own `src/`),
against this branch, on one copy of this branch's fixtures. Every file but
`.md`, `.json`, `.pem` and `.php`, a `.txt` with `--text`, `--at
2026-12-20T12:00:00Z`; four configurations (none, the programme's lists,
the conformance test root, the file's own settings), as a report and as
crJSON.

- 1,345 files, 8,718 runs a side; no exception and no exit 2.
- 8 runs differ, all of one file, `trust/chain-matrix/leaf-pathlen.png`:
  `Valid` → `Invalid` in three configurations, `Trusted` → `Invalid` with
  its own root. That is the probe made for this fix.

## Left

Each on Maurice's word: push the branch; tag `v0.13.2` on its last
commit, the GitHub release, then Packagist; then, on `main`, the 0.13.2
records and the 0.14.0 section back to *Unreleased*; then downstream (the
WordPress plugin and the demo bundle 0.13.x).
