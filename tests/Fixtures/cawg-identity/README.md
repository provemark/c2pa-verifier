# CAWG identity assertions from c2pa-rs (step 620)

The 33 JPEG test images of the identity assertion in `contentauth/c2pa-rs`,
`sdk/src/identity/tests/fixtures/`, at commit `4851e617` (2026-12-18), in
the same folders. Licensed by their authors under MIT or Apache-2.0, as
`c2pa-rs`. Unchanged; SHA-256 of the 33 sorted hashes:
`72015e2abf9962467dad48838854cd374636dff70f67b53a0f0919726b40ae86`.

- `claim_aggregation/ica_validation/`: one image per outcome of an identity
  claims aggregation credential (ICA), the subject of SPEC-095.
- `claim_aggregation/`: two images from Adobe with connected identities.
- `validation_method/`: `cawg.x509.cose` credentials and the envelope
  around them. Outside SPEC-095.

`c2patool` 0.29.1, without trust settings (`signingCredential.untrusted`
left out, every image has it). The answers are in
`../c2patool/cawg-identity/`.

| file | `c2patool` 0.29.1 |
|---|---|
| `claim_aggregation/adobe_connected_identities.jpg` | `Valid` |
| `claim_aggregation/ica_validation/did_doc_without_assertion_method.jpg` | `Invalid` (`cawg.ica.invalid_did_document`) |
| `claim_aggregation/ica_validation/invalid_content_type.jpg` | `Invalid` (`cawg.ica.invalid_content_type`) |
| `claim_aggregation/ica_validation/invalid_content_type_assigned.jpg` | `Invalid` (`cawg.ica.invalid_content_type`) |
| `claim_aggregation/ica_validation/invalid_cose_sign1.jpg` | `Invalid` (`cawg.ica.invalid_cose_sign1`) |
| `claim_aggregation/ica_validation/invalid_cose_sign_alg.jpg` | `Invalid` (`cawg.ica.invalid_alg`) |
| `claim_aggregation/ica_validation/invalid_issuer_did.jpg` | `Invalid` (`cawg.ica.invalid_issuer`) |
| `claim_aggregation/ica_validation/invalid_time_stamp.jpg` | `Invalid` (`cawg.ica.time_stamp.invalid`) |
| `claim_aggregation/ica_validation/invalid_vc.jpg` | `Invalid` (`cawg.ica.invalid_verifiable_credential`) |
| `claim_aggregation/ica_validation/missing_content_type.jpg` | `Invalid` (`cawg.ica.invalid_content_type`) |
| `claim_aggregation/ica_validation/missing_cose_sign_alg.jpg` | `Invalid` (`cawg.ica.invalid_alg`) |
| `claim_aggregation/ica_validation/missing_vc.jpg` | `Invalid` (`cawg.ica.invalid_verifiable_credential`) |
| `claim_aggregation/ica_validation/signature_mismatch.jpg` | `Invalid` (`cawg.ica.signature_mismatch`) |
| `claim_aggregation/ica_validation/signer_payload_mismatch.jpg` | `Invalid` (`cawg.ica.signer_payload.mismatch`) |
| `claim_aggregation/ica_validation/success.jpg` | `Valid` |
| `claim_aggregation/ica_validation/unresolvable_did.jpg` | `Invalid` (`cawg.ica.did_unavailable`) |
| `claim_aggregation/ica_validation/unsupported_did_method.jpg` | `Invalid` (`cawg.ica.invalid_issuer`) |
| `claim_aggregation/ica_validation/valid_from_after_time_stamp.jpg` | `Invalid` (`cawg.ica.valid_from.invalid`) |
| `claim_aggregation/ica_validation/valid_from_in_future.jpg` | `Invalid` (`cawg.ica.valid_from.invalid`) |
| `claim_aggregation/ica_validation/valid_from_missing.jpg` | `Invalid` (`cawg.ica.valid_from.missing`) |
| `claim_aggregation/ica_validation/valid_time_stamp.jpg` | `Valid` |
| `claim_aggregation/ica_validation/valid_until_in_future.jpg` | `Valid` |
| `claim_aggregation/ica_validation/valid_until_in_past.jpg` | `Invalid` (`cawg.ica.valid_until.invalid`) |
| `claim_aggregation/ims_multiple_manifests.jpg` | `Valid` |
| `validation_method/duplicate_assertion_reference.jpg` | `Valid` (`cawg.identity.assertion.duplicate`, `cawg.x509.credential.untrusted`) |
| `validation_method/extra_assertion_claim_v1.jpg` | `Valid` (`cawg.identity.assertion.mismatch`, `cawg.x509.credential.untrusted`) |
| `validation_method/extra_field.jpg` | `Valid` (`cawg.x509.credential.untrusted`) |
| `validation_method/invalid_sig_type.jpg` | `Valid` (`cawg.identity.sig_type.unknown`) |
| `validation_method/malformed_cbor.jpg` | `Invalid` (`assertion.required.missing`) |
| `validation_method/no_hard_binding.jpg` | `Valid` (`cawg.identity.hard_binding_missing`, `cawg.x509.credential.untrusted`) |
| `validation_method/pad1_invalid.jpg` | `Valid` (`cawg.identity.pad.invalid`, `cawg.x509.credential.untrusted`) |
| `validation_method/pad2_invalid.jpg` | `Valid` (`cawg.identity.pad.invalid`, `cawg.x509.credential.untrusted`) |
| `validation_method/x509_algorithm_unsupported.jpg` | `Valid` (`cawg.x509.algorithm.unsupported`) |

Four images name a `did:web` issuer (`unresolvable_did`,
`did_doc_without_assertion_method` and the two from Adobe). `c2patool`
fetched their DID documents from the network when these answers were
recorded, so they can change when those pages change. This verifier never
fetches them (SPEC-095).
