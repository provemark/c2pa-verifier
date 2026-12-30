# Step 710 — 0.14.0 released

*2026-12-30.* Maurice: "push 706 en bereid 0.14.0 voor" (step 707), "push
707", "ja, laat 703 tot en met 705 reviewen", "ja, bouw 708 en tel de
DER-lezer mee", "push 708", "ja, zet de datum op 30 december en tag
v0.14.0", "ja, maak ook de GitHub-release", then "schrijf de
released-note".

## Done

- **Commits:** `5be8476f` (step 707, the preparation), `23c1869b` (step
  708, a fix found by a review of steps 703 to 705 before the tag) and
  `a1500d00` (step 709, the release date), each pushed with CI 9 of 9
  `success` (run 52766334583 for `a1500d00`).
- **Tag:** `v0.14.0`, annotated, on `a1500d00`, pushed. CI on the tag: run
  52767309056, 9 of 9 `success`.
- **GitHub release:** `v0.14.0`, not a draft, not a pre-release. Its text
  is the opening of the CHANGELOG's 0.14.0 entry, one sentence on step
  708's comparison, and the three fixes of a wrong `Valid` or `Trusted`;
  the rest is referred to `CHANGELOG.md` and `SECURITY.md`.
- **Packagist:** `v0.14.0`, from `a1500d00`.

## Checked

In a fresh project with an empty Composer cache of its own
(`COMPOSER_CACHE_DIR` in a scratch folder), ran
`composer require 'provemark/c2pa-verifier:^0.14'`:

- it resolves to `v0.14.0` at `a1500d00`;
- 874 files are installed: step 708's package count (872, before its own
  note) plus the notes of steps 708 and 709;
- `Verifier::VERSION` is `0.14.0`, loaded from the installed package;
- `vendor/bin/c2pa-verify`, without trust settings, gives the following;
  with `--at 2026-12-30T12:00:00Z` each report is byte for byte the one
  this repository's `bin/c2pa-verify` gives:

| file | state | failure codes |
|---|---|---|
| `c2pa-rs/C_with_CAWG_data.jpg` | `Valid` | `signingCredential.untrusted`, `cawg.x509.credential.untrusted` |
| `cawg-identity/claim_aggregation/adobe_connected_identities.jpg` | `Invalid` | `signingCredential.expired`, `signingCredential.untrusted`, `cawg.ica.did_unavailable`, `cawg.identity.network_traffic_blocked`, `cawg.ica.untrusted_issuer`, `cawg.ica.signer_payload.mismatch` |
| `cawg-identity/validation_method/pad1_invalid.jpg` | `Invalid` | `signingCredential.untrusted`, `cawg.identity.pad.invalid`, `cawg.x509.credential.untrusted` |

Up to `0.13.2` each of these was refused for its identity assertion; now
the identity is validated and named by its own codes.

## Not done

- **No advisory**, by Maurice's decision (2026-12-30: "geen advisory").
  The three cases of a wrong `Valid` or `Trusted` in released code (steps
  695, 705, 708) are recorded in `SECURITY.md` and in the CHANGELOG, with
  the versions they affected.
- **Downstream has not moved.** The library, the Drupal module, the
  WordPress plugin and the demo stay on `^0.13` until they want CAWG;
  each moves only on Maurice's word.
