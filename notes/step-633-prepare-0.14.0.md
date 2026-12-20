# Step 633 — Prepare 0.14.0

*2026-12-20.* Maurice: "doe 633". It is a minor:

- the public contract gains 27 symbols (222 → 249): the `cawg.identity.*`
  and `cawg.ica.*` status codes, `TrustAnchorSet::$icaIssuers`, and
  `TrustSettings::withDidDocuments()`, `$didDocuments`, `MAX_DID_DOCUMENTS`,
  `MAX_DID_DOCUMENT_BYTES`;
- a file that was `Invalid` because of its identity assertion can now be
  `Valid` or `Trusted`.

It carries steps 618–632b: SPEC-095 (drafted, approved, built,
implemented), SPEC-007 amendments 13 and 14 (an empty
`gathered_assertions`, read as none and then refused again: no net change),
and SPEC-015 amendment 13 (a signing certificate with a path length).

## What changes

- **`CHANGELOG.md`**: a section **0.14.0 — 2026-12-20**, with why it is a
  minor and the comparison below.
- **The version**: `Verifier::VERSION` is `0.14.0`.
- **`README.md`**: the sentence on the current tag names 0.14.0.
- **`SECURITY.md`**: the path-length fault of step 624 is counted (36 cases
  now). Found while doing it: the sentence "The method — for every rule of
  the form …" had lost its first line when 0.13.0 was prepared; restored.

## Measured against `v0.13.1`

**Setup.** A worktree at `v0.13.1` with a copied `vendor/`; it loaded its
own `src/`, checked by the path each run printed. Both sides ran the same
copy of `tests/Fixtures/` of this step, so new fixtures run on both.

**Runs.** `Command::run()` in process with the four verifiers the shim
builds; every file except `.md`, `.json`, `.pem` and `.php`; a `.txt` with
`--text`; `--at 2026-12-20T12:00:00Z`. Four configurations: none; the
programme's lists (`--trust-list`, `--tsa-trust-list`, the JSON copies
`709555a0…` and `6f409f08…`); the conformance test root; and the file's own
settings (for `tests/Fixtures/ica/`, `ica-listed.settings.json`). Each as a
report and as `--crjson`. The version string is replaced before comparing.

**Results.**

- 1,383 files, 8,956 runs a side; no exception and no exit 2 on either.
- 276 runs differ, in 44 files.
- **Three files change verdict:**
  - `ica/ica-ed25519.png` and `ica/ica-es256.jpg`: `Invalid` (refused) →
    `Valid`, and `Trusted` with their issuer listed. The purpose of SPEC-095.
  - `trust/chain-matrix/leaf-pathlen.png`: `Valid` → `Invalid`, and
    `Trusted` → `Invalid` with its own root. Step 624.
- The other 41 keep their verdict: the 33 `c2pa-rs` identity images, the
  other three run-time ICA files, the four files of `tests/Fixtures/cawg/`,
  `c2pa-rs/C_with_CAWG_data.jpg` and `writers/c2pa-rs-cawg_ica.jpg`. Their
  reports now carry `cawg.*` codes, or name the reason for the refusal more
  precisely.

## Against `c2patool` 0.29.1

Every CAWG file with `c2patool`'s recorded answer: the `c2pa-rs` images
without settings, the run-time files with the settings they were recorded
with. Failures other than `signingCredential.untrusted`. Run with
`--at 2026-12-20T12:00:00Z` here.

| file | `c2patool` 0.29.1 | this verifier |
|---|---|---|
| `claim_aggregation/adobe_connected_identities.jpg` | `Valid`  | `Invalid` (signingCredential.expired, cawg.ica.did_unavailable, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch) |
| `claim_aggregation/ica_validation/did_doc_without_assertion_method.jpg` | `Invalid` (cawg.ica.invalid_did_document) | `Invalid` (cawg.ica.did_unavailable, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/invalid_content_type.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/invalid_content_type_assigned.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/invalid_cose_sign1.jpg` | `Invalid` (cawg.ica.invalid_cose_sign1) | `Invalid` (cawg.ica.invalid_cose_sign1) |
| `claim_aggregation/ica_validation/invalid_cose_sign_alg.jpg` | `Invalid` (cawg.ica.invalid_alg) | `Invalid` (cawg.ica.invalid_alg, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/invalid_issuer_did.jpg` | `Invalid` (cawg.ica.invalid_issuer) | `Invalid` (cawg.ica.invalid_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/invalid_time_stamp.jpg` | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid, general.error) |
| `claim_aggregation/ica_validation/invalid_vc.jpg` | `Invalid` (cawg.ica.invalid_verifiable_credential) | `Invalid` (cawg.ica.invalid_verifiable_credential) |
| `claim_aggregation/ica_validation/missing_content_type.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/missing_cose_sign_alg.jpg` | `Invalid` (cawg.ica.invalid_alg) | `Invalid` (cawg.ica.invalid_alg, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/missing_vc.jpg` | `Invalid` (cawg.ica.invalid_verifiable_credential) | `Invalid` (cawg.ica.invalid_verifiable_credential) |
| `claim_aggregation/ica_validation/signature_mismatch.jpg` | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signature_mismatch, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/signer_payload_mismatch.jpg` | `Invalid` (cawg.ica.signer_payload.mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/success.jpg` | `Valid`  | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/unresolvable_did.jpg` | `Invalid` (cawg.ica.did_unavailable) | `Invalid` (cawg.ica.did_unavailable, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/unsupported_did_method.jpg` | `Invalid` (cawg.ica.invalid_issuer) | `Invalid` (cawg.ica.did_unsupported_method, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/valid_from_after_time_stamp.jpg` | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid, general.error) |
| `claim_aggregation/ica_validation/valid_from_in_future.jpg` | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_from.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/valid_from_missing.jpg` | `Invalid` (cawg.ica.valid_from.missing) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_from.missing, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/valid_time_stamp.jpg` | `Valid`  | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid, general.error) |
| `claim_aggregation/ica_validation/valid_until_in_future.jpg` | `Valid`  | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ica_validation/valid_until_in_past.jpg` | `Invalid` (cawg.ica.valid_until.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_until.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `claim_aggregation/ims_multiple_manifests.jpg` | `Valid`  | `Invalid` (signingCredential.expired, cawg.ica.did_unavailable, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch) |
| `ica-ed25519-credential-signature.png (ica-listed)` | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.signature_mismatch) |
| `ica-ed25519-credential-signature.png (ica-unlisted)` | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signature_mismatch) |
| `ica-ed25519-pixel.png (ica-listed)` | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `ica-ed25519-pixel.png (ica-unlisted)` | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch, cawg.ica.untrusted_issuer) |
| `ica-ed25519.png (ica-listed)` | `Trusted`  | `Trusted`  |
| `ica-ed25519.png (ica-unlisted)` | `Trusted`  | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-es256.jpg (ica-listed)` | `Invalid` (cawg.ica.invalid_alg) | `Trusted`  |
| `ica-es256.jpg (ica-unlisted)` | `Invalid` (cawg.ica.invalid_alg) | `Valid` (cawg.ica.untrusted_issuer) |
| `validation_method/duplicate_assertion_reference.jpg` | `Valid` (cawg.identity.assertion.duplicate, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.assertion.duplicate, general.error) |
| `validation_method/extra_assertion_claim_v1.jpg` | `Valid` (cawg.identity.assertion.mismatch, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.assertion.mismatch, general.error) |
| `validation_method/extra_field.jpg` | `Valid` (cawg.x509.credential.untrusted) | `Invalid` (general.error) |
| `validation_method/invalid_sig_type.jpg` | `Valid` (cawg.identity.sig_type.unknown) | `Invalid` (general.error) |
| `validation_method/malformed_cbor.jpg` | `Invalid` (assertion.required.missing) | `Invalid` (cawg.identity.cbor.invalid, general.error) |
| `validation_method/no_hard_binding.jpg` | `Valid` (cawg.identity.hard_binding_missing, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.hard_binding_missing, general.error) |
| `validation_method/pad1_invalid.jpg` | `Valid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.pad.invalid, general.error) |
| `validation_method/pad2_invalid.jpg` | `Valid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.pad.invalid, general.error) |
| `validation_method/x509_algorithm_unsupported.jpg` | `Valid` (cawg.x509.algorithm.unsupported) | `Invalid` (general.error) |

Read by group:

- **Where both say `Invalid` with the same code**, this verifier adds
  `untrusted_issuer` (no issuer is listed without settings),
  `signer_payload.mismatch` and `verified_identities.invalid` on the
  `c2pa-rs` images (`c2pa-rs` writes the asset hash as an array of numbers,
  §8.1.2.6, and a crypto wallet without `address`, §8.1.2.5.4; SPEC-095
  amendment 2).
- **`success`, `valid_until_in_future`, `valid_time_stamp`** are `Valid`
  there and `Invalid` here, for the same two writer faults; the last also
  keeps the refusal for its `sigTst2`.
- **`did:web` images** (`adobe_connected_identities`,
  `ims_multiple_manifests`, `unresolvable_did`,
  `did_doc_without_assertion_method`): `c2patool` fetched the documents;
  here they are `did_unavailable`. The first two are also
  `signingCredential.expired` here at this validation time, as in 0.13.1.
- **`ica-es256.jpg`**: `Trusted` here, `invalid_alg` there (`c2pa-rs`
  verifies Ed25519 only; C2PA §13.2 lists ES256).
- **Unlisted issuer**: `Valid` here, `Trusted` there (amendment 4).
- **`ica-ed25519-pixel.png`**: the data hash fails in both; `c2patool` also
  gives `credential_valid`, here it is withheld (§9.4.6).
- **`validation_method/`** (`cawg.x509.cose`, `invalid_sig_type`): refused
  here with `general.error`, `Valid` there with the failures listed.
  Outside SPEC-095.

## Checks

- `bin/package-check.php`: 787 files, 7.4 MB, 2.6 MB as a zip.
- `composer check`: 2,104 passed, 1 skipped; `bin/api-check.php`: the recorded surface matches.

## Left

Each on Maurice's word:

1. push this step; tag `v0.14.0`, the GitHub release, then Packagist;
2. downstream: the library, the Drupal module, the WordPress plugin and the
   demo can stay on `^0.13`, which does not admit `0.14.0`, until they want
   CAWG identity.
