# Step 626 — The ICA credential's key and signature (SPEC-095 amendment 3)

2026-12-19.

## What it is

Step 625 read the identity claims aggregation credential without checking
who signed it. This step takes the issuer's public key from its DID and
verifies the COSE signature over the credential (CAWG Identity Assertion
1.2 §8.1.5.2.3 and §8.1.5.2.4; RFC 9052 §4.4). Without it, anyone could
write a credential naming any issuer and have its content read.

## The key

A `did:jwk` carries its key: the identifier is a JWK (RFC 7517), base64url
without padding. Read strictly by the did:jwk method text (`quartzjer/did-jwk`
`spec.md` on `main`, read 2026-12-19) and RFC 7518/8037:

- the encoding must be canonical base64url; padding is no DID at all
  (`=` is not a DID Core §3.1 character), so that is `invalid_issuer`;
- a JWK for a private key "must be rejected by all implementations";
- `use` must be absent or `sig`: with `enc` the derived document holds only
  `keyAgreement`, so there is no assertion method;
- OKP Ed25519 (32 bytes), EC on P-256, P-384, P-521 (full-length
  coordinates, a point on the curve), RSA (`n` and `e` in minimal octets,
  `e` odd and at least 3 as SPEC-049);
- the key must fit the `alg` by the claim signature's rules (SPEC-009),
  through a new `SignatureVerifier::verifyWith()` that the claim signature
  now uses too.

Anything else is `cawg.ica.invalid_did_document`. `c2pa-rs` reads OKP
Ed25519 only. A `did:web` document is never fetched; until a caller can
give one (a later step), every `did:web` is `cawg.ica.did_unavailable`.

## Measured

- `tests/Unit/Cawg/IcaSignatureTest.php` (7 tests, keys made by the test
  and thrown away): 5 red against step 625's code; the two that assert no
  code passed before, and pass now with the check in place. Green after.
  The step-625 tests leave this step's three codes out, as their
  credentials carry no real key.
- Twelve mutations; five survived the first round because a later check
  (the RSA size, OpenSSL's own parse) also refused the case. The cases were
  sharpened (a 2,048-bit key for the exponent and the leading zero, the
  explanation for the lengths, a non-canonical last character), and all
  twelve were then caught.
- The `c2pa-rs` images, checked with the public key in their own `did:jwk`
  (Maurice's decision): `signature_mismatch.jpg` is `signature_mismatch`, as
  `c2patool` 0.29.1 says; every other `did:jwk` image's signature verifies.
  The four `did:web` images (`unresolvable_did`,
  `did_doc_without_assertion_method`, `adobe_connected_identities`,
  `ims_multiple_manifests`) are `did_unavailable`; `c2patool` fetched their
  documents.
- Corpus before (step 625) and after, with and without
  `tests/Fixtures/trust/full.settings.json`: 2,552 runs a side, no state
  moved; those five files gained a code, with both settings.
- `composer check` (exit 0) and `pest --parallel`: 2,010 passed, 1 skipped.

## What did not change

The verdict: every code still comes beside the `general.error` refusal.
Trust in the issuer (`untrusted_issuer`, `credential_valid`), the
credential's own time-stamp (`sigTst2`) and giving `did:web` documents are
later steps.
