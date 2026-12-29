# Step 707 — Prepare 0.14.0

*2026-12-29.* Maurice: "push 706 en bereid 0.14.0 voor". It is a minor, and
the CAWG work it waited for is complete: every open question of SPEC-095,
SPEC-096 and SPEC-097 is decided (the last in step 706). Not tagged.

It carries steps 618–706 (step 633 prepared an earlier version of this
release; step 635 put `main` back on `0.13.2` after the path-length fix was
released alone).

## What changes

- **`CHANGELOG.md`**: *Unreleased* becomes **0.14.0 — 2026-12-29**, with a
  new opening: what CAWG is validated, what is not built by decision, the
  contract (83 symbols, 222 → 305), the two wrong `Trusted` in released
  code, and the comparison below. Under *Changed*, the bullet that said the
  `cawg.x509.cose` credential and other parts stay refused is gone (each is
  validated now; *Added* says so), and the bullet on `c2patool` says what
  differs now.
- **`Verifier::VERSION`**: `0.14.0`.
- **`README.md`**: the tag sentence names `0.14.0`; *Status* gets a
  paragraph on who signed; the two "on `main`, not in a release yet" notes
  are gone.
- **`SECURITY.md`**: 38 cases now. The two wrong `Trusted` of steps 695 and
  705 are counted, both from `0.6.0` to `0.13.2`. The four ways an identity
  could pass that the reviews found in unreleased code (steps 682, 683, 695,
  696) are listed as not counted.
- **`docs/comparison.md`**: the row "A CAWG identity assertion is `Invalid`
  until validated" says it was so up to `0.13.2`.

## Measured against `v0.13.2`

**Setup.** A worktree at `v0.13.2` with a copied `vendor/`; each side
printed the path of the `Verifier` it loaded. Both sides ran one copy of
this step's `tests/Fixtures/`.

**Runs.** `Command::run()` in process, with the four verifiers the shim
builds; every file except `.md`, `.json`, `.pem` and `.php`; a `.txt` with
`--text`; `--at 2026-12-29T12:00:00Z`. Four configurations: none; the
programme's lists (`--trust-list`, `--tsa-trust-list`, the JSON copies);
the conformance test root (`conformance-test/root.settings.json`); and the
file's own settings (its `<name>.settings.json`, else the one settings file
in its folder; for `tests/Fixtures/ica/`, `ica-listed.settings.json`). Each
as a report and as `--crjson`. The version string is replaced before
comparing. The script was written again for this step, since step 633's
was lost with the scratch space.

**Results.**

- 1,455 files, 10,166 runs a side; no exception and no exit 2 on either.
- 818 runs differ, in 119 files.
- **39 files change verdict:**
  - 15 run-time ICA files in `tests/Fixtures/ica/`: `Invalid` (refused) →
    `Valid` in the first three configurations, `Trusted` under
    `ica-listed`.
  - 22 X.509 identity files (20 in `tests/Fixtures/x509/`,
    `c2pa-rs/C_with_CAWG_data.jpg`, `cawg-identity/validation_method/extra_field.jpg`):
    `Invalid` (refused) → `Valid`; none of them has its own settings file.
  - `revocation-ca-store/ca-store-revoked.png` and `ca-store-own.png`:
    `Trusted` → `Valid` under their own root. Step 705.
- **80 files differ in text only.** The identity files name their checks
  where they named a refusal. Eighteen files outside CAWG, in
  `revocation/`, `anchor-in-chain/`, `revocation-issuer/`,
  `revocation-stored-issuer/`, `revocation-ca-store/`, `c2pa-rs/` and
  `writers/`: their explanation says "response 0 is about another
  certificate than …" where it said "… answers about no certificate in this
  chain" (step 696); five were diffed in full.

## Fuzzing

- `bin/fuzz.php 706 5` over the four corpora and the signed fixtures: 1,590
  runs, 0 faults, 30 suspects. The same seed under `v0.13.2`: 29 suspects,
  the same 29. The thirtieth, `C_with_CAWG_data.jpg` with a block of random
  bytes at 45,660, was `Invalid` before only because its identity was
  refused. The block lies in the signature of the second certificate of
  the claim's time-stamp token (DigiCert Trusted G4 TimeStamping RSA4096).
  The report is byte for byte the original's without trust; with the TSA
  list both are `timeStamp.untrusted` and the mutated one's explanation
  names that certificate's signature. `c2patool` 0.29.1 says `Valid` too.
- `bin/fuzz.php 707 20 --trust` over `tests/Fixtures/ica`, `x509`,
  `cawg-identity`, `cawg`, `revocation-ca-store` and `revocation`: 1,360
  runs over 85 file and settings pairs, 0 faults, 0 suspects, 0 raised
  above the unmutated state.

## Against `c2patool` 0.29.1

Every identity file with a recorded `c2patool` 0.29.1 answer
(`tests/Fixtures/c2patool/cawg-identity/`, `ica/`, `x509/`), with the
settings it was recorded under, run here at `2026-12-29T12:00:00Z`.
Failures other than `signingCredential.untrusted`. 277 rows, 168 with the
same state.

| `c2patool` → here | rows |
|---|---|
| same state | 168 |
| `Valid` → `Invalid` | 65 |
| `Trusted` → `Invalid` | 20 |
| `Valid` → `Trusted` | 10 |
| `Trusted` → `Valid` | 8 |
| `Invalid` → `Trusted` | 4 |
| `Invalid` → `Valid` | 2 |

Read by group (each in `docs/comparison.md`, the CAWG row):

- **The `c2pa-rs` images** (12 `Valid` → `Invalid`): the writer's faults
  (the asset hash as an array of numbers, a crypto wallet without
  `address`), a `did:web` never fetched, an expired signer at this time,
  and in `validation_method/` a failure of the identity, which here makes
  the file `Invalid`.
- **A failed identity makes the file `Invalid`** (most `Valid` or
  `Trusted` → `Invalid`): a revoked credential or CA
  (`cawg.identity.credential_revoked`), an expired certificate
  (`cawg.x509.signature.outside_validity`), a broken signature, an empty
  role (`cawg.identity.cbor.invalid`), a binding to the wrong hard binding
  (`hard_binding_incorrect`), a reference to an assertion that is gone,
  a `credentialStatus` that cannot be checked here
  (`cawg.ica.revocation.unavailable` or `.unsupported`), and a credential
  time stamp from a TSA not trusted (`ica-tst.png`,
  `cawg.ica.time_stamp.invalid`). `c2patool` keeps such files `Valid` or
  `Trusted`.
- **An issuer not listed** (8 `Trusted` → `Valid`, `ica-unlisted`):
  `cawg.ica.untrusted_issuer` keeps the state at `Valid` here; `c2patool`
  makes it informational.
- **An identity whose reference points into an ingredient's manifest** (10
  `Valid` → `Trusted`, the ingredient and update files): looked up in that
  manifest here (SPEC-095 amendment 19); `c2patool` finds no such
  assertion and gives `cawg.identity.assertion.mismatch`.
- **`ica-es256.jpg` and `ica-tst-v1.png`** (6 `Invalid` → `Valid` or
  `Trusted`): ES256 is a C2PA §13.2 algorithm (`c2pa-rs`: Ed25519 only);
  a token under the v1 header `sigTst` is not the credential's time stamp
  here, so it is not judged (`c2patool`: `cawg.ica.time_stamp.invalid`).

The full table:

| file | `c2patool` 0.29.1 | this verifier |
|---|---|---|
| `adobe_connected_identities.jpg` | `Valid` | `Invalid` (signingCredential.expired, cawg.ica.did_unavailable, cawg.identity.network_traffic_blocked, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch) |
| `did_doc_without_assertion_method.jpg` | `Invalid` (cawg.ica.invalid_did_document) | `Invalid` (cawg.ica.did_unavailable, cawg.identity.network_traffic_blocked, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_content_type.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_content_type_assigned.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_cose_sign1.jpg` | `Invalid` (cawg.ica.invalid_cose_sign1) | `Invalid` (cawg.ica.invalid_cose_sign1) |
| `invalid_cose_sign_alg.jpg` | `Invalid` (cawg.ica.invalid_alg) | `Invalid` (cawg.ica.invalid_alg, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_issuer_did.jpg` | `Invalid` (cawg.ica.invalid_issuer) | `Invalid` (cawg.ica.invalid_issuer, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_time_stamp.jpg` | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `invalid_vc.jpg` | `Invalid` (cawg.ica.invalid_verifiable_credential) | `Invalid` (cawg.ica.invalid_verifiable_credential) |
| `missing_content_type.jpg` | `Invalid` (cawg.ica.invalid_content_type) | `Invalid` (cawg.ica.invalid_content_type, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `missing_cose_sign_alg.jpg` | `Invalid` (cawg.ica.invalid_alg) | `Invalid` (cawg.ica.invalid_alg, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `missing_vc.jpg` | `Invalid` (cawg.ica.invalid_verifiable_credential) | `Invalid` (cawg.ica.invalid_verifiable_credential) |
| `signature_mismatch.jpg` | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signature_mismatch, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `signer_payload_mismatch.jpg` | `Invalid` (cawg.ica.signer_payload.mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `success.jpg` | `Valid` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `unresolvable_did.jpg` | `Invalid` (cawg.ica.did_unavailable) | `Invalid` (cawg.ica.did_unavailable, cawg.identity.network_traffic_blocked, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `unsupported_did_method.jpg` | `Invalid` (cawg.ica.invalid_issuer) | `Invalid` (cawg.ica.did_unsupported_method, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_from_after_time_stamp.jpg` | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_from_in_future.jpg` | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_from.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_from_missing.jpg` | `Invalid` (cawg.ica.valid_from.missing) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_from.missing, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_time_stamp.jpg` | `Valid` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_until_in_future.jpg` | `Valid` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `valid_until_in_past.jpg` | `Invalid` (cawg.ica.valid_until.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_until.invalid, cawg.ica.signer_payload.mismatch, cawg.ica.verified_identities.invalid) |
| `ims_multiple_manifests.jpg` | `Valid` | `Invalid` (signingCredential.expired, cawg.ica.did_unavailable, cawg.identity.network_traffic_blocked, cawg.ica.untrusted_issuer, cawg.ica.signer_payload.mismatch) |
| `duplicate_assertion_reference.jpg` | `Valid` (cawg.identity.assertion.duplicate, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.assertion.duplicate, cawg.x509.credential.untrusted) |
| `extra_assertion_claim_v1.jpg` | `Valid` (cawg.identity.assertion.mismatch, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.assertion.mismatch, cawg.x509.credential.untrusted) |
| `extra_field.jpg` | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `invalid_sig_type.jpg` | `Valid` (cawg.identity.sig_type.unknown) | `Invalid` (cawg.identity.sig_type.unknown) |
| `malformed_cbor.jpg` | `Invalid` (assertion.required.missing) | `Invalid` (cawg.identity.cbor.invalid) |
| `no_hard_binding.jpg` | `Valid` (cawg.identity.hard_binding_missing, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.hard_binding_missing, cawg.x509.credential.untrusted) |
| `pad1_invalid.jpg` | `Valid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) |
| `pad2_invalid.jpg` | `Valid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) | `Invalid` (cawg.identity.pad.invalid, cawg.x509.credential.untrusted) |
| `x509_algorithm_unsupported.jpg` | `Valid` (cawg.x509.algorithm.unsupported) | `Invalid` (cawg.x509.algorithm.unsupported) |
| `ica-active-beside-failed.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-active-beside-failed.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-active-beside-failed.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-binding-both.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect) |
| `ica-binding-both.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect) |
| `ica-binding-both.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect, cawg.ica.untrusted_issuer) |
| `ica-binding-ingredient.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect) |
| `ica-binding-ingredient.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect) |
| `ica-binding-ingredient.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.hard_binding_incorrect, cawg.ica.untrusted_issuer) |
| `ica-ed25519-credential-signature.png` (ica-listed) | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.signature_mismatch) |
| `ica-ed25519-credential-signature.png` (ica-listed-tsa) | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.signature_mismatch) |
| `ica-ed25519-credential-signature.png` (ica-unlisted) | `Invalid` (cawg.ica.signature_mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.signature_mismatch) |
| `ica-ed25519-pixel.png` (ica-listed) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `ica-ed25519-pixel.png` (ica-listed-tsa) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `ica-ed25519-pixel.png` (ica-unlisted) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch, cawg.ica.untrusted_issuer) |
| `ica-ed25519.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-ed25519.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-ed25519.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-empty-containers.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-empty-containers.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-empty-containers.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-empty-role.png` (ica-listed) | `Trusted` | `Invalid` (cawg.identity.cbor.invalid) |
| `ica-empty-role.png` (ica-listed-tsa) | `Trusted` | `Invalid` (cawg.identity.cbor.invalid) |
| `ica-empty-role.png` (ica-unlisted) | `Trusted` | `Invalid` (cawg.identity.cbor.invalid) |
| `ica-es256.jpg` (ica-listed) | `Invalid` (cawg.ica.invalid_alg) | `Trusted` |
| `ica-es256.jpg` (ica-listed-tsa) | `Invalid` (cawg.ica.invalid_alg) | `Trusted` |
| `ica-es256.jpg` (ica-unlisted) | `Invalid` (cawg.ica.invalid_alg) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-expected-fields.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-expected-fields.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-expected-fields.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-absent.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-ingredient-absent.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-ingredient-absent.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch, cawg.ica.untrusted_issuer) |
| `ica-ingredient-acknowledged.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient-acknowledged.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient-acknowledged.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-changed-reference.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-ingredient-changed-reference.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-ingredient-changed-reference.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-deep.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient-deep.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient-deep.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-failed-signature.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-ingredient-failed-signature.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-ingredient-failed-signature.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-hash.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-ingredient-hash.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-ingredient-hash.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch, cawg.ica.untrusted_issuer) |
| `ica-ingredient-pixel.png` (ica-listed) | `Invalid` (assertion.dataHash.mismatch, cawg.identity.assertion.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `ica-ingredient-pixel.png` (ica-listed-tsa) | `Invalid` (assertion.dataHash.mismatch, cawg.identity.assertion.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `ica-ingredient-pixel.png` (ica-unlisted) | `Invalid` (assertion.dataHash.mismatch, cawg.identity.assertion.mismatch) | `Invalid` (assertion.dataHash.mismatch, cawg.ica.untrusted_issuer) |
| `ica-ingredient-stamped-early.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-ingredient-stamped-early.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-ingredient-stamped-early.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-ingredient-stamped.png` (ica-listed) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.valid_from.invalid) |
| `ica-ingredient-stamped.png` (ica-listed-tsa) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.valid_from.invalid) |
| `ica-ingredient-stamped.png` (ica-unlisted) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.valid_from.invalid) |
| `ica-ingredient.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-ingredient.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-status-other.png` (ica-listed) | `Trusted` | `Invalid` (cawg.ica.revocation.unsupported) |
| `ica-status-other.png` (ica-listed-tsa) | `Trusted` | `Invalid` (cawg.ica.revocation.unsupported) |
| `ica-status-other.png` (ica-unlisted) | `Trusted` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.revocation.unsupported) |
| `ica-status.png` (ica-listed) | `Trusted` | `Invalid` (cawg.ica.revocation.unavailable, cawg.identity.network_traffic_blocked) |
| `ica-status.png` (ica-listed-tsa) | `Trusted` | `Invalid` (cawg.ica.revocation.unavailable, cawg.identity.network_traffic_blocked) |
| `ica-status.png` (ica-unlisted) | `Trusted` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.revocation.unavailable, cawg.identity.network_traffic_blocked) |
| `ica-tst-before.png` (ica-listed) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.time_stamp.invalid, cawg.ica.valid_from.invalid) |
| `ica-tst-before.png` (ica-listed-tsa) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.valid_from.invalid) |
| `ica-tst-before.png` (ica-unlisted) | `Invalid` (cawg.ica.valid_from.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid, cawg.ica.valid_from.invalid) |
| `ica-tst-imprint.png` (ica-listed) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.time_stamp.invalid) |
| `ica-tst-imprint.png` (ica-listed-tsa) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.time_stamp.invalid) |
| `ica-tst-imprint.png` (ica-unlisted) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid) |
| `ica-tst-two.png` (ica-listed) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.time_stamp.invalid) |
| `ica-tst-two.png` (ica-listed-tsa) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.time_stamp.invalid) |
| `ica-tst-two.png` (ica-unlisted) | `Invalid` (cawg.ica.time_stamp.invalid) | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid) |
| `ica-tst-v1.png` (ica-listed) | `Invalid` (cawg.ica.time_stamp.invalid) | `Trusted` |
| `ica-tst-v1.png` (ica-listed-tsa) | `Invalid` (cawg.ica.time_stamp.invalid) | `Trusted` |
| `ica-tst-v1.png` (ica-unlisted) | `Invalid` (cawg.ica.time_stamp.invalid) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-tst.png` (ica-listed) | `Trusted` | `Invalid` (cawg.ica.time_stamp.invalid) |
| `ica-tst.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-tst.png` (ica-unlisted) | `Trusted` | `Invalid` (cawg.ica.untrusted_issuer, cawg.ica.time_stamp.invalid) |
| `ica-two-cycle.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-two-cycle.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-two-cycle.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.identity.assertion.mismatch) |
| `ica-two-hash.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-two-hash.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.identity.assertion.mismatch) |
| `ica-two-hash.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Invalid` (cawg.ica.untrusted_issuer, cawg.identity.assertion.mismatch) |
| `ica-two.png` (ica-listed) | `Trusted` | `Trusted` |
| `ica-two.png` (ica-listed-tsa) | `Trusted` | `Trusted` |
| `ica-two.png` (ica-unlisted) | `Trusted` | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-update-ingredient.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-update-ingredient.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-update-ingredient.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Valid` (cawg.ica.untrusted_issuer) |
| `ica-update-none.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch, cawg.identity.hard_binding_missing) | `Invalid` (cawg.identity.hard_binding_missing) |
| `ica-update-none.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch, cawg.identity.hard_binding_missing) | `Invalid` (cawg.identity.hard_binding_missing) |
| `ica-update-none.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch, cawg.identity.hard_binding_missing) | `Invalid` (cawg.identity.hard_binding_missing, cawg.ica.untrusted_issuer) |
| `ica-update.png` (ica-listed) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-update.png` (ica-listed-tsa) | `Valid` (cawg.identity.assertion.mismatch) | `Trusted` |
| `ica-update.png` (ica-unlisted) | `Valid` (cawg.identity.assertion.mismatch) | `Valid` (cawg.ica.untrusted_issuer) |
| `x509-ed25519.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ed25519.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ed25519.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ed25519.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ed25519.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-email.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-email.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-email.png` (x509-cawg-tsa) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-email.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-email.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-es256-payload.png` (x509-cawg) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-payload.png` (x509-cawg-email) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-payload.png` (x509-cawg-tsa) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-payload.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256-payload.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256-pixel.png` (x509-cawg) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `x509-es256-pixel.png` (x509-cawg-email) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `x509-es256-pixel.png` (x509-cawg-tsa) | `Invalid` (assertion.dataHash.mismatch) | `Invalid` (assertion.dataHash.mismatch) |
| `x509-es256-pixel.png` (x509-crossed) | `Invalid` (assertion.dataHash.mismatch, cawg.x509.credential.untrusted) | `Invalid` (assertion.dataHash.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256-pixel.png` (x509-none) | `Invalid` (assertion.dataHash.mismatch, cawg.x509.credential.untrusted) | `Invalid` (assertion.dataHash.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256-signature.png` (x509-cawg) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-signature.png` (x509-cawg-email) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-signature.png` (x509-cawg-tsa) | `Valid` (cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch) |
| `x509-es256-signature.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256-signature.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.mismatch) | `Invalid` (cawg.x509.signature.mismatch, cawg.x509.credential.untrusted) |
| `x509-es256.jpg` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-es256.jpg` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-es256.jpg` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-es256.jpg` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-es256.jpg` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-es256.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-es256.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-es256.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-es256.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-es256.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-expired.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-expired.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-expired.png` (x509-cawg-tsa) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-expired.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-expired.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-ingredient-changed-reference.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ingredient-changed-reference.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ingredient-changed-reference.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ingredient-changed-reference.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ingredient-changed-reference.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ingredient-failed-signature.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ingredient-failed-signature.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ingredient-failed-signature.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ingredient-failed-signature.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ingredient-failed-signature.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ingredient-stamped.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-ingredient-stamped.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-ingredient-stamped.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ingredient-stamped.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-ingredient-stamped.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-ingredient-unstamped.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-ingredient-unstamped.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-ingredient-unstamped.png` (x509-cawg-tsa) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-ingredient-unstamped.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-ingredient-unstamped.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-ingredient.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ingredient.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ingredient.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ingredient.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ingredient.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-no-aki.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.credential.invalid) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-no-aki.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.credential.invalid) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-no-aki.png` (x509-cawg-tsa) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.credential.invalid) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-no-aki.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.credential.invalid) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-no-aki.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.credential.invalid) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-ca.png` (x509-cawg) | `Trusted` | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-ca.png` (x509-cawg-email) | `Trusted` | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-ca.png` (x509-cawg-tsa) | `Trusted` | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-ca.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-ca.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-good.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ocsp-good.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ocsp-good.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ocsp-good.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-good.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-later.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ocsp-later.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ocsp-later.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ocsp-later.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-later.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-nostamp.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ocsp-nostamp.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ocsp-nostamp.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ocsp-nostamp.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-nostamp.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-removed.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ocsp-removed.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ocsp-removed.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ocsp-removed.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-removed.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-revoked-nostamp.png` (x509-cawg) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked-nostamp.png` (x509-cawg-email) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked-nostamp.png` (x509-cawg-tsa) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked-nostamp.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-revoked-nostamp.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-revoked.png` (x509-cawg) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked.png` (x509-cawg-email) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked.png` (x509-cawg-tsa) | `Trusted` | `Invalid` (cawg.identity.credential_revoked) |
| `x509-ocsp-revoked.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-revoked.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Invalid` (cawg.x509.credential.untrusted, cawg.identity.credential_revoked) |
| `x509-ocsp-unknown.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-ocsp-unknown.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-ocsp-unknown.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-ocsp-unknown.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-ocsp-unknown.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime-mailbox.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime-mailbox.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime-mailbox.png` (x509-cawg-tsa) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime-mailbox.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime-mailbox.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-smime.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-smime.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-smime.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-smime.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-imprint.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-tst-imprint.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-tst-imprint.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-tst-imprint.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-imprint.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-short.png` (x509-cawg) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-tst-short.png` (x509-cawg-email) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.signature.outside_validity) |
| `x509-tst-short.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-tst-short.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-tst-short.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) | `Invalid` (cawg.x509.credential.untrusted, cawg.x509.signature.outside_validity) |
| `x509-tst-two.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-tst-two.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-tst-two.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-tst-two.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-two.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-v1.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-tst-v1.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-tst-v1.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-tst-v1.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst-v1.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst.png` (x509-cawg) | `Trusted` | `Trusted` |
| `x509-tst.png` (x509-cawg-email) | `Trusted` | `Trusted` |
| `x509-tst.png` (x509-cawg-tsa) | `Trusted` | `Trusted` |
| `x509-tst.png` (x509-crossed) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |
| `x509-tst.png` (x509-none) | `Valid` (cawg.x509.credential.untrusted) | `Valid` (cawg.x509.credential.untrusted) |

## Checks

- `vendor/bin/pest --parallel`: 2,560 passed, 1 skipped.
- `bin/api-check.php`: 305 symbols, the recorded surface matches.
- `bin/spec-check.php`: 98 specs. PHPStan and Pint clean.
- `bin/package-check.php`: 871 files, 8.0 MB, 2.8 MB as a zip.

## Left

Each on Maurice's word:

1. push this step; tag `v0.14.0`, the GitHub release, then Packagist;
2. downstream: the library, the Drupal module, the WordPress plugin and the
   demo can stay on `^0.13`, which does not admit `0.14.0`, until they want
   CAWG identity.
