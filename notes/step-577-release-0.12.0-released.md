# Step 577 — 0.12.0 released

*2026-12-05.* Maurice: "akkoord, bereid 0.12.0 voor" (step 576), "ja, push
maar en tag v0.12.0", then "ja, maak de GitHub-release ook".

## Done

- **Commit:** `a1658e6` (step 576), pushed. CI run 47489493481, 9 of 9
  jobs `success`, the ML-DSA job (step 572) among them.
- **Tag:** `v0.12.0`, annotated, on `a1658e6`, pushed. CI on the tag: run
  47489826621, 9 of 9 `success`.
- **GitHub release:** `v0.12.0`, marked latest. Its text is the CHANGELOG's
  0.12.0 entry.
- **Packagist:** `v0.12.0` from `a1658e6`.

## Checked

A fresh project, `composer clear-cache`, then
`composer require 'provemark/c2pa-verifier:^0.12'`:

- it resolves to `v0.12.0` at `a1658e6`;
- 719 files: step 576's package count plus its own note;
- `Verifier::VERSION` is `0.12.0`, loaded from the installed package;
- `databox/databox-twin-unknown-uuid.png` under its test roots is
  `Invalid`, with `assertion.missing` (step 571);
- `ml-dsa/mldsa44.png` under its settings is `Invalid` by default
  (`algorithm.unsupported`, `signingCredential.invalid`) and `Trusted` with
  `new Verifier(mlDsa: true)` (PHP 8.5, OpenSSL 4.0.3);
- `ml-dsa/mldsa44-fragmented-init.mp4` with `bmff-fragmented/seg_1…5.m4s`
  is `Trusted` with `new FragmentedVerifier(mlDsa: true)` (step 574);
- `vendor/bin/c2pa-verify --ml-dsa` on `mldsa44.png` with its settings
  prints `Trusted` (step 575).

## Not done

- **No advisory.** The one finding of the 2026-12-04 review is recorded in
  `SECURITY.md`, not counted (step 576).
- **Downstream stays on `^0.11`, on purpose.** The library, the Drupal
  module and the WordPress plugin all require `^0.11`, which does not
  admit `0.12.0`. Maurice asked whether they should follow now. The
  advice was no, and no decision to move them was taken:
  - none of them renders an icon from a manifest, so step 571 does not
    reach their users;
  - ML-DSA is off by default and `c2patool` does not verify it yet.

  They follow when one of three things happens: a fix for a wrong `Valid`
  or `Trusted` that 0.11 also has (which could then ship as 0.11.6),
  `c2patool` verifying ML-DSA, or one of them rendering manifest icons.
