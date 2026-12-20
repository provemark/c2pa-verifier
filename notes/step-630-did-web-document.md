# Step 630 — The key in a given did:web document (SPEC-095 amendment 7)

2026-12-20.

## What it is

A credential's issuer is a DID. A `did:jwk` carries its key in the DID
itself (step 626). A `did:web` does not: its key is in a DID document on the
issuer's web site. CAWG 1.2 §8.1.4.2 recommends that validators read
`did:web`, because the aggregator in use (Adobe's connected identities, the
example in the spec) uses it. This verifier never fetches anything, so until
now every `did:web` credential was `cawg.ica.did_unavailable` and its file
`Invalid`.

SPEC-095 lets the caller give the document instead. This step reads a given
document and takes the issuer's keys from it. The way to give one (API and
CLI) is step 631; until then the verifier passes no document, and no verdict
moves.

## The rules

- The document is a JSON object, at most 65,536 bytes and depth 16. Its `id`
  is exactly the issuer's DID.
- `assertionMethod` (DID Core §5.3.2) holds 1 to 16 entries: a reference
  (`<did>#…` or `#…`) into `verificationMethod`, or a method embedded in
  place. A method of another DID is refused, since its document is not
  resolved here.
- Each method is of type `JsonWebKey2020` (the type CAWG 1.2 §8.1.4.3 names)
  or `JsonWebKey` (its successor), with a `publicKeyJwk` read as strictly as a
  `did:jwk`'s: no private members, `use` absent or `sig`, the key types and
  sizes of step 626.
- One entry that fails refuses the whole document:
  `cawg.ica.invalid_did_document`.
- The signature counts if it verifies with any assertion method whose key
  fits the `alg`: each is one the DID's controller authorises to sign. None
  that fits is `invalid_did_document`; keys that fit but do not verify are
  `signature_mismatch`. `c2pa-rs` tries the first assertion method only.

A DID document is not signed. `c2patool` trusts the HTTPS connection it
fetches the document over; here the caller who gives it vouches for it. The
issuer must still be in `trusted_ica_issuers` (step 627).

## What changed

- `src/Cawg/DidWebDocument.php` reads the document.
- `DidJwk::key()` is the strict JWK reading of step 626, now shared.
- `IcaCredentialCheck::check()` takes the given documents and verifies the
  signature with each fitting key; the `did:jwk` path and its messages are
  as before.

## Measured

- `tests/Unit/Cawg/IcaDidWebTest.php` (25 cases): 23 red before, green
  after. The two that passed at once test behaviour that already existed
  (no document is `did_unavailable`) or a case added after the build (an
  embedded method of another DID), which a mutation showed can fail.
- Thirteen mutations of the new rules, all caught.
- The corpus before (step 629) and after, with no settings and with
  `tests/Fixtures/trust/full.settings.json`, one validation time: 2,132 runs a
  side, every report byte for byte the same, explanations included. The
  `did:jwk` path kept its behaviour and its words.
- `composer check`: exit 0, 2,084 passed, 1 skipped.
