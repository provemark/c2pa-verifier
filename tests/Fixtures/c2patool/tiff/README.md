# c2patool's JSON on the signed TIFF (step 598)

Four recordings of `../../fixture-signed.tif`:

| file | tool | settings | state |
|---|---|---|---|
| `fixture-signed.json` | `c2patool` 0.29.0 | none | `Valid`, `signingCredential.untrusted` |
| `fixture-signed.trusted.json` | `c2patool` 0.29.0 | `--settings ../../trust/full.settings.json` | `Trusted` |
| `fixture-signed.0.28.1.json` | `c2patool` 0.28.1 | none | `Valid`, `signingCredential.untrusted` |
| `fixture-signed.0.28.1.trusted.json` | `c2patool` 0.28.1 | `--settings ../../trust/full.settings.json` | `Trusted` |

Recorded 2026-12-08 with `c2patool <file> [--settings …] > <name>.json`,
run from `tests/Fixtures/`. All four carry the informational
`assertion.dataHash.additionalExclusionsPresent` (the count-field
exclusion). The answers to the variants under `../../tiff/` are in that
directory's README.
