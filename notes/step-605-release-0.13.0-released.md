# Step 605 — 0.13.0 released

*2026-12-08.* Maurice: "maak release 0.13.0 klaar" (step 604), "ja, push
het", then "ja, tag en maak de release".

## Done

- **Commit:** `3ac7caf` (step 604), pushed. CI run 48132389806: 9 of 9
  jobs `success`.
- **Tag:** `v0.13.0`, annotated, on `3ac7caf`, pushed. CI on the tag: run
  48133441435, 9 of 9 `success`.
- **GitHub release:** `v0.13.0`, marked latest. Its text is the
  CHANGELOG's 0.13.0 entry.
- **Packagist:** `v0.13.0`, from `3ac7caf`.

## Checked

In a fresh project, after `composer clear-cache`, ran
`composer require 'provemark/c2pa-verifier:^0.13'`:

- it resolves to `v0.13.0` at `3ac7caf`;
- 747 files are installed: step 604's package count plus its own note;
- `Verifier::VERSION` is `0.13.0`, loaded from the installed package;
- `vendor/bin/c2pa-verify` gives the following, without trust settings:

| file | `format` | state | failure codes |
|---|---|---|---|
| `fixture-signed.tif` | `tiff` | `Valid` | `signingCredential.untrusted` |
| `tiff/big-multi.tif` | `tiff` | `Valid` | `signingCredential.untrusted` |
| `tiff/big.tif` | `tiff` | `Invalid` | `signingCredential.untrusted`, `assertion.dataHash.mismatch` |

`tiff/big.tif` is the single-page BigTIFF where `c2patool` puts the count
exclusion on another entry (upstream issue 3181).

## Not done

- **No advisory.** The two reviews of the TIFF reader found nothing in a
  released version. They are recorded in `SECURITY.md` as not counted
  (step 604).
- **Downstream has not moved.**
  - The ResourceSpace plugin asked for TIFF; whether it moves its lock
    file to `0.13.0` is decided there.
  - The library, the Drupal module, the WordPress plugin and the demo
    require `^0.12` or lower, which does not admit `0.13.0`. They stay
    until they want TIFF.
