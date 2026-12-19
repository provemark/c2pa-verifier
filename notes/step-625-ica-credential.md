# Step 625 — The ICA credential, read strictly (SPEC-095 amendment 2)

2026-12-19.

## What it is

A CAWG identity assertion of type `cawg.identity_claims_aggregation`
carries a W3C verifiable credential inside a COSE_Sign1: an issuer (a DID)
states who made the asset, and binds that statement to the asset by
repeating the assertion's `signer_payload` in `credentialSubject.c2paAsset`.
This step reads that credential as CAWG Identity Assertion 1.2 §8.1.5 says,
up to the issuer's key and the COSE signature, which are the next step.

## The rule that decided it

The maintainer's rule for this verifier is to follow the specification
strictly and to depart only where `c2patool` or `c2pa-rs` made a deliberate
choice that is better. Reading the CAWG 1.2 text (fetched 2026-12-19) beside
`c2pa-rs` (`ica_signature_verifier.rs`, `w3c_vc/credential.rs`,
`hashed_uri.rs` at `4851e617`) gave five places where `c2pa-rs` does less
or other than the text, none by a stated choice:

| point | CAWG 1.2 | `c2pa-rs` | here |
|---|---|---|---|
| the hash in `c2paAsset` | base64 text, §8.1.2.6 | writes an array of the base64 text's byte values (`serde_bytes`' JSON form), reads both | base64 text only |
| data model | 1.1 or 2.0, §8.1.5.2.2 | 2.0 only | both |
| algorithms | seven, §8.1.5.2.1 | EdDSA only ("TEMPORARY") | seven (keys: step 626) |
| identities | §8.1.2.5 rules, own codes §8.1.5.4 | type, provider, date shape only | every rule, `verified_identities.*` |
| `@context`, `type` values | §8.1.2.1, §8.1.2.2 | present, not checked | checked |

The codes are §8.1.5.6's; an unsupported DID method is
`did_unsupported_method`, which `c2patool` reports as `invalid_issuer`.

## What changed

`src/Cawg/IcaCredentialCheck.php` checks, in §8.1.5's order: the COSE_Sign1
(stop on failure), its `alg`, its content type, the credential and its
bounds (stop on failure: 64 KiB, depth 32, 64 identities), the issuer DID
and its method, the validity range against the validation time and the
active manifest's trusted time-stamp, the binding, the identities. Every
failure after the stops is reported, each code once. Twelve `cawg.ica.*`
codes join `StatusCode`. The verifier runs it on every identity assertion
whose envelope parses with the ICA `sig_type`, beside the `general.error`
refusal, which stays: no verdict moves.

## Measured

- `tests/Unit/Cawg/IcaCredentialTest.php` (12 tests) red against an empty
  check (11 failed, the control green), then green.
- Twelve mutations; one survived (the manifest time-stamp ignored for
  `validUntil`), a test was added for it, then it was caught.
- The 33 `c2pa-rs` identity images, against `c2patool` 0.29.1's codes:
  of the 24 ICA images, three stop as in `c2patool` (`invalid_cose_sign1`,
  `invalid_vc`, `missing_vc`); the other 21 are `signer_payload.mismatch`
  here (the byte-value array); the 19 that copy `success.jpg`'s identities
  are also `verified_identities.invalid`; `invalid_alg`, `invalid_content_type`,
  `invalid_issuer`, `valid_from.*` and `valid_until.invalid` agree;
  `unsupported_did_method` is `did_unsupported_method`. Signature, DID
  document and time-stamp codes are not reached yet, nor
  `valid_from_after_time_stamp`'s `valid_from.invalid`: that file's
  `validFrom` is later than the credential's own time-stamp (`sigTst2`,
  §8.1.5.2.5), which is read with the signature. Every file stays
  `Invalid` with `general.error`.
- The corpus before (`da1d3a9f`) and after, with and without
  `tests/Fixtures/trust/full.settings.json`, validation time
  2026-12-19T12:00:00Z: 2,552 runs a side, no state moved; the status
  lists of 25 files gained the new codes (the 24 ICA images and
  `tests/Fixtures/writers/c2pa-rs-cawg_ica.jpg`), with both settings.
- `composer check` and `pest --parallel`.

## What it means

Strictly read, no identity credential found so far passes: neither
`c2pa-rs`'s own images nor VPRO's published file (which stops earlier, at
its claim). Only a credential written as the text says will, such as the
files SPEC-095 AC3 makes at run time. The writers' side is noted, not
reported.
