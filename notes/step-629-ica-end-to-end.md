# Step 629 — Files that pass, made at run time (SPEC-095 amendment 6)

2026-12-20.

## What it is

Since step 628 a file with an identity claims aggregation credential can be
`Valid` or `Trusted`. No file in the corpus went that way: every ICA image of
`c2pa-rs` has a failure under the strict reading of step 625. So the path to
`cawg.ica.credential_valid` had only been walked in unit tests, never in a
whole file. This step makes such files and verifies them end to end.

## How the files are made

`bin/make-ica-variants.php`:

1. `c2patool` 0.29.1 signs `fixture-unsigned.png` and `fixture-unsigned.jpg`
   with a throw-away hierarchy (root, intermediate, signer; P-256). Each
   manifest carries a placeholder assertion `cawg.identitx`, as long as the
   label `cawg.identity`.
2. The script replaces the placeholder in place, at the same length, with an
   identity assertion (CAWG 1.2 §5.2). Its `signer_payload` references the
   hard binding exactly as the claim lists it. Its credential is a
   verifiable credential (data model 2.0) signed by a throw-away `did:jwk`
   key, as a COSE_Sign1. `pad1` (§6.2) takes up the remaining bytes, which is
   what it is for, so the data hash stays as it was.
3. The assertion's hash is recomputed in the claim, the claim is signed again
   with the same C2PA key, and a PNG's chunk CRC is recomputed.

The C2PA keys live in a scratch directory and are deleted at the end; the
`did:jwk` keys never leave memory. The repository gets the files, the public
root certificate and two settings files: one listing both issuers as
`trusted_ica_issuers` of a `"cawg"` entry, one without.

| file | credential | what it shows |
|---|---|---|
| `ica-ed25519.png` | EdDSA (Ed25519) | passes |
| `ica-es256.jpg` | ES256 (P-256) | passes |
| `ica-ed25519-pixel.png` | as `ica-ed25519.png` | one pixel byte changed: the data hash breaks |
| `ica-ed25519-credential-signature.png` | one bit of the credential's signature flipped | the C2PA claim is sound, the credential is not |

## What it found

The pixel file was `Invalid` with `assertion.dataHash.mismatch`, and **with
`cawg.ica.credential_valid`**. CAWG 1.2 §9.4.6 says: "When validation of a
C2PA Manifest has failed, a compliant identity assertion consumer should not
attempt to interpret the content of any identity assertion in that C2PA
Manifest". SPEC-095 AC11 asked for the same. `credential_valid` is now
withheld when the C2PA validation (before any CAWG code) is `Invalid`. The
other `cawg.*` codes are still given: they report faults, not validity.
`c2patool` 0.29.1 gives `credential_valid` on that file; this verifier follows
the text.

## Measured

| file, settings | here | `c2patool` 0.29.1 |
|---|---|---|
| `ica-ed25519.png`, listed | `Trusted`, `credential_valid` | `Trusted`, `credential_valid` |
| `ica-ed25519.png`, not listed | `Valid`, `untrusted_issuer` (a failure, step 627) | `Trusted`, `untrusted_issuer` informational |
| `ica-es256.jpg`, listed | `Trusted`, `credential_valid` | `Invalid`, `invalid_alg` (`c2pa-rs` verifies EdDSA only) |
| `ica-ed25519-pixel.png`, listed | `Invalid`, no `credential_valid` | `Invalid`, `credential_valid` |
| `ica-ed25519-credential-signature.png`, listed | `Invalid`, `signature_mismatch` | `Invalid`, `signature_mismatch` |

- `tests/Unit/Cawg/IcaEndToEndTest.php`: the pixel test red before the fix,
  green after. The tests for the passing files were green at once: they test
  what steps 625–628 built, on new files. That they can fail was shown by
  mutation instead.
- Seven mutations (the §9.4.6 rule in the check and in the verifier, the
  lifted refusal, the trust list, the issuer list passed on, the success
  rule, the credential signature), all caught. The signature mutation first
  survived; the fourth file was added for it.
- The corpus before (step 628) and after, with no settings and with
  `tests/Fixtures/trust/full.settings.json`, the new files included: 2,132
  runs a side, no state and no code moved. Without the issuers listed no
  file reaches `credential_valid`, so the §9.4.6 rule has nothing to
  withhold there.
- `composer check`: exit 0, 2,059 passed, 1 skipped.
