# SPEC-095: The identity of the publisher — a CAWG identity assertion with an identity claims aggregation credential

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-19 (step 619; the open questions as proposed) |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

Since SPEC-013 amendment 7 (AC12, and AC20 for instance labels) every manifest
with a `cawg.identity` assertion is refused here with `general.error`: the
identity credential inside was not validated, and was "refused rather than
trusted unseen". Step 127 measured that this costs agreement with `c2patool`
on every file that carries one.

That was acceptable while no real writer made such files. It is no longer:

- Media Campus Nederland and VPRO publish images with a `cawg.identity`
  assertion of the kind *identity claims aggregation* (ICA), and
  verifieermij.nl shows the identity (their code, read 2026-12-19:
  Dawn-Technology/c2pa-mcnl and c2pa-ts at `850497b`).
- The sister project `provemark/c2pa-signer` will write the same kind
  (its ADR-0007). It reads back each file it signs with this verifier, so
  it would refuse its own output.

The Creator Assertions Working Group (CAWG) Identity Assertion 1.2 (DIF
ratified, 15 December 2025) defines the assertion (§5, §7) and the ICA
credential (§8.1): a W3C verifiable credential, issued by an *identity claims
aggregator* named by a DID, secured by a COSE_Sign1 and bound to the asset
through `signer_payload`.

Without this spec a correct identity cannot be told apart from a forged one
here, so every such file stays `Invalid`. With it done wrong, a forged
identity is reported as checked — the wrong `Valid` this project exists to
prevent.

## Scope

**In scope**

- **The identity assertion** (CAWG 1.2 §5.2, §7.1) under the label
  `cawg.identity` and its instance labels (`cawg.identity__1`, …), in the
  active manifest and in every manifest the graph reaches, as today's refusal
  is scoped (SPEC-013 AC12, AC20):
  - the CBOR map with `signer_payload`, `signature`, `pad1` and optional
    `pad2`; anything else in the map is ignored (§7.1);
  - `signer_payload` with `referenced_assertions` (one or more hashed URIs),
    `sig_type` and optional `role` (§5.1, §5.1.2);
  - each referenced assertion is in the same claim, with the same `url`,
    `alg` and `hash` (§5.1.1, §7.1); none twice; the hard binding that
    SPEC-013 chose for the manifest among them, and no other hard binding;
  - `pad1` and `pad2` only zero bytes (§6.2, §7.1).
- **The ICA credential** when `sig_type` is
  `cawg.identity_claims_aggregation` (§8.1.5.2), in the order the spec
  gives:
  1. the `signature` is a tagged COSE_Sign1 (§8.1.4, RFC 9052 §4.2);
  2. its protected `alg` is one of -7, -35, -36, -37, -38, -39 or -8
     (Ed25519 only), as this verifier already verifies them (§8.1.5.2.1);
  3. its protected content type is exactly `application/vc`;
  4. its payload is a JSON verifiable credential in the data model 1.1 or 2.0
     (§8.1.5.2.2): `@context`, `type`, `issuer`, `credentialSubject`;
  5. `issuer` (or `issuer.id`) is a DID (§8.1.5.2.3);
  6. the issuer's key comes from its DID document, never from the network
     (see *DIDs* below);
  7. the COSE signature verifies with that key over the credential
     (§8.1.5.2.4);
  8. `validFrom` (2.0) or `issuanceDate` (1.1) is present and not later than
     the validation time or the C2PA manifest's time-stamp; `validUntil` or
     `expirationDate`, when present, not earlier than either (§8.1.5.2.6);
  9. `credentialSubject.c2paAsset` equals `signer_payload` transformed from
     CBOR to JSON as §8.1.2.6 says (byte strings as base64) (§8.1.5.3);
  10. `credentialSubject.verifiedIdentities` is a non-empty array whose entries
      meet §8.1.2.5 (`type`, `provider` with `name`, `verifiedAt`)
      (§8.1.5.4);
  11. the issuer's DID is in the trusted list (see *Trust* below).
- **DIDs.** Two methods:
  - `did:jwk`: the key is the DID itself (a base64url JWK). Nothing to fetch.
  - `did:web`: the DID document is **given** to the verifier by the caller
    (API and CLI, see *API sketch*), never fetched. Its `assertionMethod` must
    name a verification method of type `JsonWebKey2020` or `JsonWebKey` with
    a `publicKeyJwk` (§8.1.4.3).
  - Keys: `OKP`/`Ed25519`, `EC` on P-256, P-384, P-521, and `RSA`, matching
    the COSE `alg`.
- **Trust.** The trusted issuers are the `trusted_ica_issuers` of the
  `trust.anchors` entries with `trust_kind: "cawg"`, the format SPEC-031
  already reads and `c2patool` uses (measured below). This is not trust by
  name: a `did:jwk` carries its key, and for a `did:web` the key comes from a
  document the caller supplied.
- **The status codes** of CAWG 1.2 §7.2 and §8.1.5.6, with the `url` of the
  identity assertion, and **the verdict as `c2patool` 0.29.1 gives it**
  (measured below):
  - every `cawg.identity.*` and `cawg.ica.*` failure is a failure, and the
    file is `Invalid`;
  - `cawg.ica.untrusted_issuer` is **informational**; it does not change
    `Valid` or `Trusted` (CAWG 1.2 calls it a failure; see open question 1);
  - `cawg.ica.credential_valid` is a success when the credential passed and
    its issuer is trusted.
- **Bounds:** the credential's JSON (size, depth, number of identities) and a
  given DID document (size), each with an AC for going over.
- **Amendments this spec forces:**
  - SPEC-013 AC12 and AC20: the refusal stays for every `cawg.identity`
    assertion that this spec does not validate (see *Out of scope*), and is
    lifted for the ones it does.
  - SPEC-031: `trusted_ica_issuers` is used, no longer only read.
  - SPEC-025: the contract gains the way to give DID documents.

**Out of scope** (each needs its own spec before it may be built; until then
an assertion that uses it keeps today's refusal, `general.error`)

- `sig_type` `cawg.x509.cose` (§8.2) and any other `sig_type`.
- A time-stamp inside the credential's COSE_Sign1 (`sigTst2`, §8.1.5.2.5).
- Revocation (`credentialStatus`, §8.1.5.2.7). It needs the network. Read
  since amendment 14 (AC17), never fetched; a status list the caller gives
  is checked since amendment 15 (AC18), the way to give it the next step.
- The three `expected_*` fields (§6.1, §7.1.1–§7.1.3). Removed in CAWG
  1.3; ignored since amendment 10 (AC14).
- References to assertions in ingredient manifests, and identity assertions
  that reference other identity assertions (§5.1.1).
- A trusted *issuer of aggregators* (the second list in §8.1.5.1): CAWG 1.4
  defines no way to trace a DID to one (amendment 22).
- Checking the credential against its JSON schema (§8.1.5.2.8, RECOMMENDED).
- Any DID method other than `did:jwk` and `did:web`, and fetching anything.
- Putting the identity in the report beyond the status codes and their
  explanation (§8.1.5 SHOULD). A later spec, so the contract is changed once.

## Behavior

The fixtures are the 32 identity images of the CAWG test set that `c2pa-rs`
ships and `c2pa-ts` copies (one is already `writers/c2pa-rs-cawg_ica.jpg`),
plus files made by a test at run time with a key it makes and throws away.
No key is ever stored.

- **AC1 — a valid credential from a trusted issuer**
  - Given `success.jpg` (`did:jwk`) and settings whose `"cawg"` entry lists
    its issuer in `trusted_ica_issuers`, with the C2PA chain trusted
  - When it is verified
  - Then the state is `Trusted`, with `cawg.ica.credential_valid` on
    `self#jumbf=…/c2pa.assertions/cawg.identity`, and no `general.error`

- **AC2 — the same credential, issuer not listed**
  - Given `success.jpg` without the issuer listed
  - When it is verified
  - Then the state is still `Trusted`, with `cawg.ica.untrusted_issuer`
    informational and no `cawg.ica.credential_valid`

- **AC3 — a file made at run time, `did:jwk`, Ed25519 and ES256**
  - Given a PNG and a JPEG signed at run time with an identity assertion
    built as Media Campus builds it (only the hard binding referenced, no
    `alg` in the hashed URI, `pad1` sized after signing)
  - When it is verified with the issuer listed
  - Then `cawg.ica.credential_valid`, as `c2patool` 0.29.1 gives

- **AC4 — `did:web` with its document given**
  - Given a run-time file whose issuer is a `did:web`, and its DID document
    given to the verifier
  - When it is verified with the issuer listed
  - Then `cawg.ica.credential_valid`

- **AC5 — `did:web` without its document** *(error path)*
  - Given the same file and no document
  - When it is verified
  - Then the state is `Invalid` with `cawg.ica.did_unavailable`, and the
    explanation says the document was not given and is never fetched

- **AC6 — each ICA failure, as `c2patool` 0.29.1 names it** *(error path)*
  - Given each fixture below
  - When it is verified with the issuer listed
  - Then the state is `Invalid` with exactly the `cawg.ica.*` code given:
    `invalid_cose_sign1` (`invalid_cose_sign1`), `invalid_alg`
    (`invalid_cose_sign_alg`, `missing_cose_sign_alg`),
    `invalid_content_type` (`invalid_content_type`,
    `invalid_content_type_assigned`, `missing_content_type`),
    `invalid_verifiable_credential` (`invalid_vc`, `missing_vc`),
    `invalid_issuer` (`invalid_issuer_did`, `unsupported_did_method`),
    `signature_mismatch`, `signer_payload.mismatch`, `valid_from.missing`,
    `valid_from.invalid` (`valid_from_in_future`), `valid_until.invalid`
    (`valid_until_in_past`); and `valid_until_in_future` is AC1's result

- **AC7 — the envelope** *(error path)*
  - Given a run-time file whose identity assertion (a) leaves out the hard
    binding, (b) references an assertion twice, (c) references one that is
    not in the claim, (d) has a non-zero byte in `pad1`, (e) is not the CBOR
    map of §5.2
  - When it is verified
  - Then `Invalid` with `cawg.identity.hard_binding_missing`,
    `.assertion.duplicate`, `.assertion.mismatch`, `.pad.invalid`,
    `.cbor.invalid`
  - And (amendment 12) an identity assertion that breaks a minimum of the
    CDDL of §5.2: an empty `sig_type`, a `role` present but empty, not a
    list, or holding an empty text, or a `pad2` present but not a byte
    string, is `.cbor.invalid`; no entry in `referenced_assertions` stays
    `.hard_binding_missing`
  - And (amendment 18) a reference whose `alg` is not the claim's entry's
    `alg` as written (one present and the other absent, or two different
    texts) is `.assertion.mismatch`, its `url` and `hash` matching or not;
    both absent, or both the same text, match

- **AC8 — what stays refused** *(error path; since amendment 21 nothing:
  see AC23)*
  - Given a `cawg.x509.cose` assertion (`C_with_CAWG_data.jpg`), an unknown
    `sig_type` (`invalid_sig_type`), and ICA credentials with `sigTst2`
    (`valid_time_stamp`, `invalid_time_stamp`, `valid_from_after_time_stamp`),
    (a `sigTst2` no longer: AC16, amendment 13; a `credentialStatus` no
    longer: AC17, amendment 14; an `expected_*` field no longer: AC14,
    amendment 10)
  - When it is verified
  - Then `Invalid` with today's `general.error` and an explanation naming
    what is not validated here

- **AC9 — a DID document that does not do** *(error path)*
  - Given a `did:web` document with no `assertionMethod`, one whose method
    has another type, one whose key does not match the `alg`, one whose `id`
    is another DID, or one that is not JSON
  - When it is verified
  - Then `Invalid` with `cawg.ica.invalid_did_document`, and settings with a
    document over the bound are refused before verification

- **AC10 — bounds** *(error path)*
  - Given a credential over the size, depth or identity-count bound
  - When it is verified
  - Then `Invalid` with `cawg.ica.invalid_verifiable_credential`, without
    parsing past the bound

- **AC11 — a broken C2PA manifest is not interpreted** (§7.1, §9.4.6)
  - Given a file with a valid ICA whose data hash no longer matches
  - When it is verified
  - Then the C2PA failure is reported and no `cawg.ica.credential_valid`

- **AC12 — the `url` of a status code** (1.4 §7.2; amendment 9)
  - Given any CAWG fixture
  - When it is verified
  - Then every `cawg.*` status has as its `url` a JUMBF URI reference to the
    identity assertion, `self#jumbf=/c2pa/<manifest>/c2pa.assertions/<label>`

- **AC13 — the version named** (amendment 9)
  - Given any CAWG fixture
  - When it is verified
  - Then every explanation that names a CAWG version names 1.4 (the
    exception for the refusal of an `expected_*` field went with that
    refusal, amendment 10)

- **AC14 — the `expected_*` fields are ignored** (1.4 §5.2; amendment 10)
  - Given an ICA credential that passes every check, whose `signer_payload`
    carries `expected_partial_claim`, `expected_claim_generator` and
    `expected_countersigners`, its `c2paAsset` carrying the same
  - When it is verified
  - Then the fields are not refused and their content is not read: with its
    issuer listed, `Trusted` and `cawg.ica.credential_valid`
  - And when the `c2paAsset` lacks one of those fields, it is still
    `cawg.ica.signer_payload.mismatch` (§8.1.5.3: the binding covers the
    whole `signer_payload`)

- **AC15 — lists and maps kept apart in the binding** (§8.1.2.6, §8.1.5.3;
  amendment 11)
  - Given a `signer_payload` with an empty CBOR array, an empty CBOR map, or
    a map keyed by integers
  - When its credential's `c2paAsset` is compared with it
  - Then an array matches only a JSON array (an empty one too), a map only a
    JSON object, and a map with a key that is not text matches nothing: any
    other pairing is `cawg.ica.signer_payload.mismatch`

- **AC16 — the credential's own time stamp** (1.4 §8.1.5.2.5; amendment 13)
  *(error path)*
  - Given run-time ICA files with a `sigTst2` of one token from a TSA under
    a `"tsa"` anchor, the same without that anchor, one whose imprint covers
    other bytes, one with two tokens, one with only a v1 `sigTst`, and one
    whose `validFrom` is after the time stamp but before the validation time
  - When it is verified
  - Then `cawg.ica.time_stamp.validated` for the sound one under the anchor,
    and its time compared with `validFrom` and `validUntil`; for the others
    `cawg.ica.time_stamp.invalid`, a failure (`Invalid`), its time used
    nowhere; the v1 `sigTst` ignored without a code

- **AC17 — the credential's revocation status, not fetched** (1.4
  §8.1.5.2.7; amendment 14) *(error path)*
  - Given run-time ICA files whose credential has a `credentialStatus` with
    a `BitstringStatusListEntry` for `revocation`, and one with another type;
    and credentials whose `credentialStatus` holds no `revocation` entry, or
    is neither an object nor a list of objects
  - When it is verified
  - Then the first is `cawg.ica.revocation.unavailable`, the others
    `cawg.ica.revocation.unsupported`; each a failure (`Invalid`), without
    `cawg.ica.credential_valid` and without the refusal

- **AC18 — a status list that is given** (1.4 §8.1.5.2.7, W3C Bitstring
  Status List 1.0 §3.2; amendment 15) *(error path)*
  - Given a credential whose `BitstringStatusListEntry` names a status list
    credential the caller gave, as a COSE_Sign1 signed by the credential's
    own issuer
  - When it is verified
  - Then the bit at `statusListIndex` (index 0 the left-most bit) decides: 0
    is `cawg.ica.credential.not_revoked`, a success; 1 is
    `cawg.ica.credential.revoked`, a failure (`Invalid`), and validation stops
  - And a list that is not given, whose signature does not verify with the
    issuer's key, of another issuer, outside its validity at the validation
    time, not for `revocation`, shorter than 131,072 entries, that does not
    hold the index, not encoded as the spec says, over the bounds, or that
    cannot be read because `ext-zlib` is missing, is
    `cawg.ica.revocation.unavailable`; a `statusSize` other than 1 is
    `cawg.ica.revocation.unsupported`

- **AC19 — the way to give a status list** (amendment 16)
  - Given a run-time ICA file whose credential names a status list, and
    that list as a file signed by the credential's issuer, with its bit
    unset and with it set
  - When it is verified with `TrustSettings::withStatusLists()` or the
    command line's `--status-list <url>=<path>`, the URL named by the caller
  - Then `cawg.ica.credential.not_revoked` (the file `Trusted` under a listed
    issuer) or `cawg.ica.credential.revoked` (`Invalid`); a list given under
    another URL, or whose own `id` is another URL, is
    `cawg.ica.revocation.unavailable`
  - And more than `MAX_STATUS_LISTS` lists, one over
    `MAX_STATUS_LIST_BYTES` or empty, a URL that is not one, or
    `--status-list` without `--settings` or without `=`, is refused before
    verification

- **AC20 — a reference to another identity assertion** (1.4 §5.1.1;
  amendment 17) *(error path)*
  - Given run-time files with two identity assertions in one manifest, the
    second (`cawg.identity__1`) referencing the first: with the first's
    `url` and `hash` as the claim lists them; with another hash; and both
    referencing each other (a cycle)
  - When it is verified
  - Then the first is not refused and both identities are validated as any
    other (`cawg.ica.credential_valid` each, the file `Trusted` under a
    listed issuer); with another hash the second is
    `cawg.identity.assertion.mismatch` (`Invalid`); in the cycle at least
    one reference is `cawg.identity.assertion.mismatch`

- **AC21 — a reference into an ingredient's manifest** (1.4 §5.1.1, §7.1;
  C2PA 2.4 §18.16; amendment 19) *(error path)*
  - Given run-time files whose active manifest has a `parentOf` ingredient
    M, which has one, G, and whose identity assertion references, beside
    its hard binding: M's `c2pa.actions.v2` as M's claim lists it; G's as
    G's claim lists it; M's with another hash; an assertion of a manifest
    the store does not hold
  - When it is verified
  - Then the first two are not refused and raise nothing on the envelope
    (`cawg.ica.credential_valid`, the file `Trusted` under a listed
    issuer); the last two are `cawg.identity.assertion.mismatch` (`Invalid`)
  - And a manifest the store holds but that is not reached through the
    ingredients of the identity's own manifest does not count: a reference
    into it is `cawg.identity.assertion.mismatch`

- **AC22 — the specific hard binding** (1.4 §5.1.1, §7.1; C2PA 2.4 §15.12;
  amendment 20) *(error path)*
  - Given run-time files: an update manifest whose identity references the
    hard binding of its `parentOf` ingredient's manifest; a standard
    manifest whose identity references only its ingredient's hard binding;
    one that references its own and its ingredient's; an update manifest
    whose identity references no hard binding
  - When it is verified
  - Then the first is not refused and raises nothing on the envelope (the
    file `Trusted` under a listed issuer); the second and third are
    `cawg.identity.hard_binding_incorrect` (`Invalid`); the fourth is
    `cawg.identity.hard_binding_missing`
  - And where no standard manifest with a hard binding is found for the
    identity's manifest, any reference to a hard binding is
    `.hard_binding_incorrect`

- **AC23 — no identity assertion refused; an unknown `sig_type` named**
  (1.4 §7.1; amendment 21) *(error path)*
  - Given `invalid_sig_type.jpg` (c2pa-rs, `sig_type`
    `INVALID.identity.naive_credential`), `malformed_cbor.jpg`, and in memory
    an identity assertion with another unknown `sig_type` and an envelope
    fault
  - When it is verified
  - Then the first is `Invalid` with `cawg.identity.sig_type.unknown`, as
    `c2patool` 0.29.1 names it (it keeps `Valid`, AC6); the second is
    `cawg.identity.cbor.invalid` alone; the third names `.sig_type.unknown`
    beside its envelope code; no identity assertion gives `general.error`

## References

- Specification: CAWG Identity Assertion 1.4 (DIF ratified 2026-12-09;
  amendment 9), whose sections named here are those of 1.2 (ratified
  2025-12-15), the version this spec was approved on,
  §5.1, §5.1.1, §5.2, §6.2, §7.1, §7.2, §8.1.2.5, §8.1.2.6, §8.1.4,
  §8.1.4.1–§8.1.4.3, §8.1.5.1–§8.1.5.6, §9.4.6; C2PA 2.4 §15.12 (which hard
  binding), §8.3.1 (hashed URIs); RFC 9052 §4.2, §4.4; W3C Verifiable
  Credentials Data Model 1.1 and 2.0 §6; did:jwk; did:web; DID Core §5.3.2.
- Oracle: `c2patool` 0.29.1, with settings in the SPEC-031 format.
- **Measured (2026-12-19)**, `c2patool` 0.29.1 on the 32 images, with
  `full-plus-digicert-g4` plus a `"cawg"` entry listing the `did:jwk` issuer:
  - `success`, `valid_until_in_future`: `Trusted`, `credential_valid`;
    without the entry: `Trusted`, `untrusted_issuer` (informational).
  - every ICA failure in AC6: `Invalid`, its one code.
  - the `cawg.x509.cose` images (`pad1_invalid`, `no_hard_binding`,
    `duplicate_assertion_reference`, `extra_assertion_claim_v1`) and
    `invalid_sig_type`: `Valid`, their `cawg.identity.*` failure listed but
    the state not lowered. Out of scope here; they stay refused.
  - `did:web` images: `c2patool` fetched the documents from the network
    (`invalid_did_document`, `did_unavailable` and `untrusted_issuer`
    answers that need them). This verifier will not.
  - In 0.28.0 a CAWG failure never changed the state (step 127); in 0.29.1
    an ICA failure does.
- Reasoned: that Media Campus's files take this path (their code, not a file
  of theirs: none was measured); that leaving `alg` out of a hashed URI in
  `signer_payload` matches, because §8.1.5.3 compares like with like.

## API sketch

```php
// Provemark\C2paVerifier\Trust\TrustSettings — contract (SPEC-025)
public function withDidDocuments(array $documents): self; // list<string> of DID document JSON, keyed by their own `id`
// CLI: --did-document FILE (repeatable)

// internal, final readonly
Provemark\C2paVerifier\Cawg\IdentityAssertion   // the §5.2 map, bounded
Provemark\C2paVerifier\Cawg\IcaCredential        // the VC, parsed, bounded
Provemark\C2paVerifier\Cawg\Did                  // did:jwk, did:web (given), → PublicKey
Provemark\C2paVerifier\Cawg\IdentityCheck        // → list<ValidationStatus>
```

A new Deptrac layer `Cawg` may use `Cbor`, `Cose`, `Trust` and `Report`.

## Open questions

1. **`untrusted_issuer`: informational, as `c2patool` 0.29.1, or a failure, as
   CAWG 1.2 §8.1.5.6?** Proposal: as `c2patool`, by this project's rule
   that the verdict means what `c2patool`'s means. Then `Trusted` says the
   C2PA signer is trusted, not the identity; the README says so. *Blocker.*
   *Status 2026-12-19:* as proposed, decided by Maurice, after comparing
   with verifieermij.nl, which shows an unlisted issuer as a warning too.
   *Superseded 2026-12-19 by amendment 4* (a failure, the state at most
   `Valid`), decided by Maurice after the rule to follow the specification
   strictly.
2. **`did:web` without a document: `Invalid`?** `c2patool` fetches it and can
   say `Trusted`; here the same file is `Invalid` until the caller gives the
   document. Proposal: yes, `did_unavailable`, fail closed, with the remedy in
   the explanation. *Blocker.*
   *Status 2026-12-19:* as proposed, decided by Maurice.
3. **The fixtures.** Proposal: copy the 32 images from `c2pa-rs`
   (MIT/Apache-2.0, as step 39 did) with `c2patool`'s JSON, under
   `tests/Fixtures/cawg-identity/`, and a README with their origin. The
   `did:web` ones are measured here without network, so their expected
   answer here is `did_unavailable` unless a test gives a document.
   *Not a blocker.*
   *Status 2026-12-19:* approved with the spec.
4. **Release.** Proposal: a minor version (0.14.0), because the verdict
   changes for every file with an ICA assertion and the contract grows.
   *Not a blocker.*
   *Status 2026-12-19:* approved with the spec; the release itself only on
   Maurice's word.
5. **`provider.name` as a language map** (step 702, from the third review).
   §8.1.2.5: a "natural language string", which the glossary defines as one
   string or a map of language-tagged strings (VC §10.1). Only a non-empty
   string is taken; a map is `cawg.ica.verified_identities.invalid`, a wrong
   `Invalid`. c2pa-rs takes a plain string only, an absent case. *Open.*
   *Status 2026-12-29 (step 702):* open, for Maurice van Loon to decide.
   *Status 2026-12-29 (step 703):* decided by Maurice van Loon: taken, the
   two map forms; amendment 44.
6. **A data model 1.1 credential's dates without a time zone** (step 702).
   XML Schema dateTime makes the time zone optional; read as RFC 3339 here,
   such a date is `valid_from.invalid` or `valid_until.invalid`. *Open.*
   *Status 2026-12-29 (step 702):* open, for Maurice van Loon to decide.
   *Status 2026-12-29 (step 704):* decided by Maurice van Loon: read as XML
   Schema dateTime, a value without a zone at the instant least in its
   favour; amendment 45.
7. **The spec's own `uri` example** (step 702). §8.1.2.5.2 shows
   `"uri": "named-actor-site.example"`, which is no URI; refused here as
   the text ("a valid URI") allows. Recorded so that a writer copying the
   example is understood. *Open.*
   *Status 2026-12-29 (step 702):* open, for Maurice van Loon to decide.
   *Status 2026-12-29 (step 706):* decided by Maurice van Loon: refused, as
   built. The text asks for "a valid URI" and an example is not normative;
   the example itself is pinned as `cawg.ica.verified_identities.invalid`
   in `tests/Unit/Cawg/IcaCredentialTest.php` (AC6). No code changes.

## Amendments

1. **2026-12-19, step 621, measured.** The envelope (AC7), before the
   credential.
   - **Every identity assertion's envelope is checked, whatever its
     `sig_type`.** Its `cawg.identity.*` codes come beside today's
     `general.error`, which stays until the credential is validated, so no
     verdict moves in this step. `c2patool` 0.29.1 reports these codes for
     `cawg.x509.cose` assertions too.
   - **AC7's files, for now, are five `c2pa-rs` images**
     (`validation_method/`: `no_hard_binding`, `duplicate_assertion_reference`,
     `extra_assertion_claim_v1`, `pad1_invalid`, `pad2_invalid`) and
     `malformed_cbor` for (e), with `extra_field` and `success` as controls.
     They carry `cawg.x509.cose` credentials. The run-time ICA files AC7
     names are added once AC3's builder exists.
   - **As `c2pa-rs` does it** (`signer_payload.rs` at `4851e617`): a
     reference is found in the claim's `created_assertions` and
     `gathered_assertions` by its absolute URI, and only its `hash` is
     compared, not its `alg`; a reference absent from the claim or with
     another hash is `cawg.identity.assertion.mismatch`; the hard binding is
     present when one reference names a hard-binding label (the list
     `HardBindings` keeps), not only "the one SPEC-013 chose", and "no other
     hard binding" is not built; a duplicate is the same absolute URI twice.
     Every failure found is reported, each code once per assertion; `c2pa-rs`
     stops at its first.
   - **(e) "not the CBOR map of §5.2"** is a map without `signer_payload`
     (with a `referenced_assertions` list of hashed URIs and a text
     `sig_type`), a byte-string `signature` and `pad1`, or with a `pad2` or
     `role` of another type. Other keys are ignored (§7.1).
     `c2patool` 0.29.1 refuses `malformed_cbor` as a whole manifest
     (`assertion.required.missing`); here it is
     `cawg.identity.cbor.invalid`. Both are `Invalid`.
   - **Open, measured once AC3's builder exists:** `c2patool` 0.29.1 keeps a
     file `Valid` with an envelope failure listed (all five images above).
     Whether it does so for an ICA credential, and whether this verifier
     follows, is decided then; this spec says `Invalid`.
   - The Deptrac layer `Cawg` may also use `Manifest` and `Hash`
     (`HardBindings`).

   Confirmed by Maurice van Loon, 2026-12-19 (step 621).

2. **2026-12-19, step 625, the credential read strictly.** Decided by
   Maurice van Loon after his rule for this verifier (follow the
   specification strictly; depart only where `c2patool` or `c2pa-rs` made a
   deliberate choice that is better): "strikt". The CAWG 1.2 text
   (cawg.io/identity/1.2/, fetched 2026-12-19, SHA-256 `66ba3e13…`) decides
   each point below, not `c2pa-rs`, whose departures here are absent checks,
   not choices (`ica_signature_verifier.rs`, `w3c_vc/credential.rs` at
   `4851e617`).
   - **The codes are §8.1.5.6's.** Where `c2patool` 0.29.1 names another,
     this spec follows the text: an unsupported DID method is
     `cawg.ica.did_unsupported_method` (`c2patool`: `invalid_issuer`); the
     identities are `cawg.ica.verified_identities.missing` and
     `.invalid` (§8.1.5.4; `c2pa-rs` folds them into
     `invalid_verifiable_credential`). AC6's list changes with it.
   - **The hash in `c2paAsset` is a base64 string** (§8.1.2.6: "MUST be
     converted to the corresponding base 64 encoding", not URL-safe, no line
     feeds). `signer_payload` is transformed from CBOR to JSON as written —
     maps to objects, arrays to arrays, text to strings, byte strings to
     base64, integers and booleans as they are, anything else not
     transformable — and compared with `c2paAsset` as JSON values, keys in
     any order, nothing filled in. `c2pa-rs` writes the hash as an array of
     the base64 text's byte values and reads both; that array is
     `cawg.ica.signer_payload.mismatch` here. Measured: every `c2pa-rs`
     identity image and VPRO's published file use the array, so none of them
     passes this step. Recorded in `docs/comparison.md`.
   - **Both data models**, 1.1 and 2.0 (§8.1.2, §8.1.5.2.2): the first
     `@context` entry names the model (`https://www.w3.org/2018/credentials/v1`
     or `https://www.w3.org/ns/credentials/v2`); `@context` also holds
     `https://cawg.io/identity/1.1/ica/context/` (§8.1.2.1); `type` holds
     `VerifiableCredential` and `IdentityClaimsAggregationCredential`
     (§8.1.2.2); `credentialSubject` is an object or a non-empty array of
     objects, the first read; `issuer` a string or an object with an `id`
     string. Anything else is `cawg.ica.invalid_verifiable_credential`, and
     validation stops (§8.1.5.2.2). `c2pa-rs` reads 2.0 only and checks none
     of the values.
   - **All seven algorithms** of §8.1.5.2.1 (-7, -35, -36, -37, -38, -39,
     -8 as Ed25519); `c2pa-rs` accepts EdDSA only ("TEMPORARY"). The keys and
     the signature are step 626; this step checks the label.
   - **The identities** (§8.1.5.4, §8.1.2.5): a missing, non-array or empty
     `verifiedIdentities` is `.missing`; an entry that breaks any condition
     of §8.1.2.5 is `.invalid` (one code per assertion): an object; `type` a
     non-empty string; `name`, `username`, `address`, `method` non-empty
     strings when present; `uri` and `provider.id` URIs (a scheme and a
     colon) when present; `verifiedAt` an RFC 3339 date-time; `provider` an
     object with a non-empty string `name`; `cawg.document_verification` with
     a `name`, `cawg.social_media` with a `username`, `cawg.crypto_wallet`
     with an `address`, `cawg.web_site` with a `uri`. Measured: `c2pa-rs`'s
     `success.jpg` has a `cawg.crypto_wallet` without `address`.
   - **The dates** (§8.1.5.2.6): `validFrom` (2.0) or `issuanceDate` (1.1)
     missing is `valid_from.missing`; a date that is not RFC 3339 is
     `.invalid`; later than the validation time (this verifier's, now by
     default) or the active manifest's trusted time-stamp is
     `valid_from.invalid`; `validUntil` or `expirationDate` earlier than
     either is `valid_until.invalid`.
   - **The issuer** (§8.1.5.2.3): `issuer` or `issuer.id` that is not a DID
     (`did:` + method + `:` + identifier) is `invalid_issuer`; a method other
     than `jwk` and `web` is `did_unsupported_method`. Resolving the key is
     step 626.
   - **Bounds** (AC10): the credential's JSON at most 65,536 bytes, depth at
     most 32, at most 64 identities; over any is
     `invalid_verifiable_credential` before the rest is read.
   - **Order and reporting:** §8.1.5.2's order; a COSE_Sign1 that does not
     parse and a credential that does not parse stop validation (the spec's
     "MUST stop"); every other failure is reported and validation goes on,
     each code once per assertion. The payload must be attached (a byte
     string); a detached one is `invalid_verifiable_credential`.
   - **No verdict moves in this step:** the codes come beside today's
     `general.error`, as amendment 1's did. `untrusted_issuer` (open
     question 1, decided before the rule) is not touched here; it comes
     back with the trust step.

   Confirmed by Maurice van Loon, 2026-12-19, for every point ("ja, strikt
   op alle punten").

3. **2026-12-19, step 626, the issuer's key and the COSE signature**
   (CAWG 1.2 §8.1.5.2.3, §8.1.5.2.4, §8.1.4.1). Strict, as amendment 2.
   - **`did:jwk`** (the did:jwk method specification, `quartzjer/did-jwk`
     `spec.md` on `main`, read 2026-12-19; it carries no version): the
     identifier is the base64url encoding (no padding) of a JWK (RFC 7517)
     as a JSON object of at most 8,192 bytes. The DID document is the one
     that method derives: one verification method of type `JsonWebKey2020`
     (§8.1.4.3's recommended type) whose `publicKeyJwk` is that JWK, listed
     under `assertionMethod` unless the JWK's `use` is `enc`. Hence
     `cawg.ica.invalid_did_document` for: an identifier that is not
     base64url, or does not decode to a JSON object; a JWK with private
     members (`d`, `p`, `q`, `dp`, `dq`, `qi`, `oth`, `k`: the method says
     a JWK for a private key "must be rejected by all implementations");
     a `use` other than `sig` (with `enc` the document holds only
     `keyAgreement`, so no assertion method; any other value the method
     does not define); a key of another type; a key whose members are
     missing, not base64url, or of the wrong length.
   - **Keys** (RFC 7518 §6, RFC 8037 §2): `OKP` with `crv` `Ed25519` and a
     32-byte `x`; `EC` with `crv` `P-256`, `P-384` or `P-521`, `x` and `y`
     of 32, 48 or 66 bytes and a point on the curve; `RSA` with `n` and `e`,
     `e` odd and at least 3 (SPEC-049). The key must fit the COSE `alg` by
     the same rules as a claim signature's (C2PA §13.2 via §8.1.4.1;
     SPEC-009 with its amendments: ES256/384/512 on their own curve, PS*
     RSA of 2,048 to 16,384 bits, EdDSA Ed25519); a key that does not fit
     is `invalid_did_document` (AC9).
   - **`did:web`**: the document is given by the caller, never fetched
     (above); until the way to give it exists (a later step), every
     `did:web` is `cawg.ica.did_unavailable`, its explanation saying the
     document was not given and is never fetched (AC5).
   - **The signature** (§8.1.5.2.4, RFC 9052 §4.4): over
     `["Signature1", protected, h'', payload]` with the protected header's
     own bytes and the attached payload; ECDSA as `r || s` of the curve's
     length (RFC 9053 §2.1); a signature that does not verify is
     `cawg.ica.signature_mismatch`. An EdDSA signature this PHP cannot
     verify (no sodium, no OpenSSL Ed25519) is `signature_mismatch` too,
     with that reason: never a pass.
   - **When there is nothing to verify with**, no key and no signature code
     is given: an `alg` that is `invalid_alg`, an issuer that is
     `invalid_issuer` or `did_unsupported_method`.
   - **Order:** after the issuer (§8.1.5.2.3), before the validity range;
     every code once; validation goes on after each (the spec's "MAY
     continue").
   - **No verdict moves:** the codes come beside `general.error`, as
     amendments 1 and 2. `untrusted_issuer`, `credential_valid` and the
     lifting of the refusal are the trust step's.
   - The `c2pa-rs` test images are checked with the public key in their own
     `did:jwk` (Maurice: "controleer ook de c2pa-rs testbestanden"); keys for
     the other cases are made by the test and thrown away.
   Confirmed by Maurice van Loon, 2026-12-19 ("ja, bouw 626").

4. **2026-12-19, step 627, the issuer's trust** (CAWG 1.2 §8.1.5.1,
   §8.1.5.2.3, §8.1.5.5). Replaces open question 1's decision, which was
   taken before the rule to follow the specification strictly.
   - **`cawg.ica.untrusted_issuer` is a failure**, as §8.1.5.6 says: it is
     listed among the failures, and `cawg.ica.credential_valid` is not given.
     What a failure means for the asset's state is C2PA's (2.5 §13.3), not
     CAWG's, which defines none: as `signingCredential.untrusted`, an
     untrusted issuer keeps the state at `Valid`, never `Trusted`, and does
     not make it `Invalid` (an asset whose issuer is merely unknown is not
     a broken or forged one). Stricter than `c2patool` 0.29.1, whose
     informational `untrusted_issuer` lets a file be `Trusted` with no
     issuer anyone listed. Decided by Maurice van Loon, 2026-12-19, on that
     advice ("ja, volg je advies"). AC2 changes with it: `Valid`, not
     `Trusted`.
   - **The trusted issuers** are the `trusted_ica_issuers` of the
     `trust.anchors` entries with `trust_kind` `"cawg"` (the first list of
     §8.1.5.1), kept by `TrustAnchorSet::$icaIssuers` (the contract gains
     one property; SPEC-025, SPEC-031). A non-empty list on an entry of
     another kind refuses the settings, as an `allowed_list` on a
     non-`manifest` entry does: it would otherwise be ignored without a
     word. The issuer DID is compared as the exact string. This is not
     trust by name: a `did:jwk` is its key, and a `did:web` key will come
     only from a document the caller gives. Without settings no issuer is
     trusted.
   - **Order:** the trust check comes last in §8.1.5.2.3, after the key,
     before the signature; it runs whenever the issuer is a DID of a
     supported method.
   - **`cawg.ica.credential_valid`** (§8.1.5.5, a success): given only when
     the process completed without a failure code: no `cawg.ica.*` failure
     and no `cawg.identity.*` failure on the same assertion, and nothing
     present that this verifier does not validate yet (a `sigTst2` in the
     COSE unprotected header, §8.1.5.2.5; a `credentialStatus`,
     §8.1.5.2.7), because the process is then not complete.
   - **The refusal stays in this step.** Lifting it, which is what moves
     verdicts, is the next step, explained on its own.

5. **2026-12-20, step 628, the refusal is lifted where the credential is
   validated** (CAWG 1.2 §5.1.1, §7.1, §7.1.1–§7.1.3, §8.1.5.5, §8.1.5.6;
   AC8; SPEC-013 amendment 29).
   - **Lifted** for an identity assertion whose envelope parses (§5.2) and
     whose `sig_type` is `cawg.identity_claims_aggregation`, when none of
     the cases below holds. Its verdict is then what the checks of
     amendments 1–4 find: a `cawg.identity.*` or `cawg.ica.*` failure makes
     the state `Invalid`, `untrusted_issuer` caps it at `Valid`, and
     without a failure `cawg.ica.credential_valid` is given.
   - **Kept**, as `general.error` on the assertion with an explanation
     naming the reason, for what is not validated here (*Out of scope*):
     - an envelope that does not parse: its `sig_type` is unknown, so it
       may be a credential this verifier does not validate
       (`cawg.identity.cbor.invalid` stays beside the refusal);
     - any other `sig_type`, `cawg.x509.cose` (§8.2) included;
     - a `signer_payload` with `expected_partial_claim`,
       `expected_claim_generator` or `expected_countersigners`: §7.1.1–
       §7.1.3 say each MUST be validated, and the envelope check reads
       none of them;
     - a reference to another identity assertion, or to an assertion of
       another manifest (an ingredient's, §5.1.1): the envelope check looks
       in the assertion's own claim only, as `c2pa-rs` does, so it cannot
       tell a right reference there from a wrong one;
     - a credential with a `sigTst2` in its COSE unprotected header
       (§8.1.5.2.5) or a `credentialStatus` (§8.1.5.2.7). A COSE_Sign1 or
       credential that does not parse is not a reason: the check stops
       there with its own failure.
   - **What moves (expected; measured in step 628's note):** the identity
     images of `c2pa-rs` lose `general.error` and stay `Invalid` on their
     `cawg.ica.*` failures; the ones with a `sigTst2`, the `cawg.x509.cose`
     ones and `invalid_sig_type` keep it. No file is expected to become
     `Valid` or `Trusted`: every ICA image in the corpus has a failure.
   Confirmed by Maurice van Loon, 2026-12-20 ("ja, bouw 628").

6. **2026-12-20, step 629, files that pass, made at run time** (AC1, AC2,
   AC3, AC11; CAWG 1.2 §5.2, §6.2, §7.1, §8.1.5.5, §9.4.6).
   - **AC1's file changes.** `success.jpg` fails here under the strict
     reading of amendment 2 (`signer_payload.mismatch`,
     `verified_identities.invalid`), so AC1 and AC2 use files made by
     `bin/make-ica-variants.php`: `c2patool` 0.29.1 signs a fixture with a
     throw-away hierarchy and a placeholder assertion; the script puts an
     identity assertion in its place at the same length (`pad1`, §6.2), its
     credential signed by a throw-away `did:jwk` key, recomputes the
     assertion's hash in the claim and signs the claim again. No key is
     kept. `tests/Fixtures/ica/`: `ica-ed25519.png` (EdDSA),
     `ica-es256.jpg` (ES256; AC3), `ica-ed25519-pixel.png` (one pixel byte
     changed; AC11), the root, and settings with and without the two issuers
     listed. `c2patool` 0.29.1's answers are under
     `tests/Fixtures/c2patool/ica/`.
   - **AC2 reads `Valid`**, as amendment 4 decided.
   - **AC11, found by this step:** the pixel file was `Invalid` with
     `cawg.ica.credential_valid` beside `assertion.dataHash.mismatch`.
     §9.4.6: "When validation of a C2PA Manifest has failed, a compliant
     identity assertion consumer should not attempt to interpret the content
     of any identity assertion in that C2PA Manifest", and §7.1 asks for the
     manifest's finding first. `credential_valid` is now withheld when the
     C2PA validation, before any CAWG code, is `Invalid`. The other
     `cawg.*` codes are still given: they report faults, not validity.
     `c2patool` 0.29.1 gives `credential_valid` on that file; this verifier
     follows the text.
   - **Measured with `c2patool` 0.29.1:** the Ed25519 file with its issuer
     listed is `Trusted` with `credential_valid` there too; unlisted it is
     `Trusted` there with `untrusted_issuer` informational (amendment 4);
     the ES256 file is `invalid_alg` there (`c2pa-rs` verifies EdDSA only,
     amendment 3).
   Confirmed by Maurice van Loon, 2026-12-20 ("ja, bouw 629").

7. **2026-12-20, step 630, the key in a given `did:web` document**
   (CAWG 1.2 §8.1.4.3, §8.1.5.2.3, §8.1.5.2.4; DID Core §5.3.2; AC9). How
   the caller gives the document (API, CLI) is step 631; this step reads
   one. A `did:web` without a document stays `did_unavailable` (AC5).
   - **The document** is a JSON object of at most 65,536 bytes and depth 16.
     Its `id` is exactly the issuer's DID: a document for another DID does
     not count.
   - **`assertionMethod`** (DID Core §5.3.2) is a non-empty list of at most
     16 entries. Each is a reference (a DID URL, or relative `#…`) to an
     entry of `verificationMethod`, or a verification method embedded in
     place. Every method's `id` lies in this document (`<did>#…`): a key of
     another DID would need another document, which is not resolved here.
   - **Each method** is of type `JsonWebKey2020` (§8.1.4.3) or `JsonWebKey`
     (its successor in W3C Controlled Identifiers 1.0; decided by Maurice
     van Loon, 2026-12-20, "ja, bouw 630", as the approved scope already
     listed both), with a `publicKeyJwk`. The key is read as strictly as a
     `did:jwk`'s (amendment 3): no private members, `use` absent or `sig`,
     OKP Ed25519, EC P-256/384/521, RSA with a sound exponent.
   - **Every** assertion method must pass; one that does not makes the
     document `cawg.ica.invalid_did_document` (fail closed: the document is
     not what it claims to be).
   - **Which key:** every assertion method is one the DID's controller
     authorises to sign assertions (DID Core §5.3.2), so the signature counts
     if it verifies with one of them whose key fits the `alg`. No key that
     fits the `alg` is `invalid_did_document`; keys that fit but do not
     verify are `signature_mismatch`. `c2pa-rs` takes the first assertion
     method only, which the text does not support, so the text is followed.
   - **What trust rests on:** a DID document is not signed. `c2patool`
     trusts the HTTPS connection it fetches it over; here the caller who
     gives it vouches for it. The issuer must still be listed in
     `trusted_ica_issuers` (amendment 4).
   - **No verdict moves** in this step: the verifier gives no documents
     until step 631.

8. **2026-12-20, step 631, the way in for a `did:web` document** (AC4, AC5,
   AC9; SPEC-031 amendment 8, SPEC-019 amendment 5).
   - **API:** `TrustSettings::withDidDocuments(list<string> $documents)`
     returns a copy holding them, keyed by their own `id`, in
     `TrustSettings::$didDocuments`; it replaces any documents the settings
     held. The contract gains four symbols: the method, the property and the
     two bounds, `MAX_DID_DOCUMENTS` and `MAX_DID_DOCUMENT_BYTES`. The verifier
     passes them to the credential check (amendment 7).
   - **Refused at once** (`TrustException`, before any file is read): more
     than 16 documents, one that is not a string of 1 to 65,536 bytes, not a
     JSON object, without an `id` string that is a `did:web`, or two with the
     same `id`. A `did:jwk` carries its key and needs no document. What is
     wrong inside a document is reported per file, `invalid_did_document`,
     as §8.1.5.2.3 says.
   - **Not in the settings file:** `c2patool`'s settings have no field for
     it, and an unknown key refuses the settings.
   - **CLI:** `--did-document <path>`, once per document, only with
     `--settings` (the issuer list lives there; without it no issuer is
     trusted). A file over the bound is refused before it is read.
   - **AC4's file:** `bin/make-ica-variants.php` adds `ica-did-web.png`,
     issuer `did:web:example.org` (RFC 2606: no one can publish a real
     document there), with its document `ica-did-web.did.json`. `c2patool`
     is not run on it: it would fetch the document from `example.org`, a
     request outside that is not made unasked (Maurice van Loon,
     2026-12-20, "ja, bouw 631").

9. **2026-12-24, step 638, CAWG Identity Assertion 1.4** (AC12, AC13;
   decided by Maurice van Loon, 2026-12-23, "ja, leg 1.4 vast", after the
   comparison in `notes/step-637-cawg-1.3-1.4-reading.md`).
   - **The version followed is 1.4** (DIF ratified 2026-12-09), for this spec
     and every CAWG spec after it.
   - **What this spec builds is unchanged in 1.4.** §5.1.1, §5.2, §6.2, §7.1,
     §8.1.2 to §8.1.5.6 and §9.4.6 have the same rules and the same numbers;
     only the C2PA sections they cite moved (C2PA 2.4), §8.1.4.1 admits the
     algorithms of C2PA 2.4 §13.2 "or any subsequent version", and example 6
     was corrected. No check changes.
   - **The `url` of a status code** (§7.2): 1.2 asked for the label of the
     identity assertion; 1.4 asks for a JUMBF URI reference to it. This
     verifier gave that form from step 621, as `c2patool` 0.29.1 does; it is
     now a criterion (AC12).
   - **Explanations name 1.4** (AC13), their section numbers unchanged.
   - **Not yet:** 1.3 removed the `expected_*` fields and says a validator
     "MUST ignore" them; AC8 still refuses them, and its explanation still
     names 1.2 §7.1.1–§7.1.3, until the next step changes AC8. The other
     changes of 1.3 and 1.4 (the `cawg.x509.cose` procedure and its codes, an
     X.509 signer without trust no longer rejected, the interim trust date,
     the network-traffic code) belong to specs still to be written.

10. **2026-12-24, step 639, the `expected_*` fields ignored** (AC8, AC13,
    AC14; decided by Maurice van Loon, 2026-12-24, "ja, bouw 639").
    - **CAWG 1.4 §5.2** ("Historical fields"): `expected_partial_claim`,
      `expected_claim_generator` and `expected_countersigners` were removed
      in 1.3, and "Validators and other consumers MUST ignore these fields if
      they are encountered". Their sections (§6.1, §7.1.1–§7.1.3) and their
      five `cawg.identity.*` codes are gone. Amendment 5 refused them,
      following 1.2; that refusal goes.
    - **Ignored means not read, not left out:** no type or content of theirs
      is checked, any CBOR value will do within the envelope's bounds. Their
      bytes stay in `signer_payload`, which §8.1.5.3 binds as a whole to the
      credential's `c2paAsset`: a field in one and not the other is
      `cawg.ica.signer_payload.mismatch`, as any other difference is.
    - **AC14's file:** `bin/make-ica-variants.php` adds
      `ica-expected-fields.png`, an Ed25519 `did:jwk` credential whose
      `signer_payload` and `c2paAsset` carry all three fields. `c2patool`
      0.29.1's answer is kept beside the others.
    - **No other verdict moves:** no fixture before this step carries the
      fields.

11. **2026-12-24, step 640, lists and maps kept apart in the binding**
    (AC15; decided by Maurice van Loon, 2026-12-24, "ja, bouw 640").
    - **Found in step 639** (measured): the decoder gives an empty CBOR
      array and an empty CBOR map alike as PHP `[]`, and the binding read
      both as a JSON object. A `signer_payload` with an empty array did not
      match a `c2paAsset` with `[]` there, as §8.1.2.6 asks (a wrong
      `Invalid`), and did match one with `{}` (an array taken for an object).
    - **The change:** for the binding only, the verifier decodes the identity
      assertion's CBOR again with its maps kept (SPEC-006 amendment 3, as
      crJSON does), within the decoder's default bounds; a failure there is
      `signer_payload.mismatch`. A map becomes a JSON object only when every
      key is text; an array becomes a JSON array, empty or not.
    - **AC15's file:** `bin/make-ica-variants.php` adds
      `ica-empty-containers.png`, whose `signer_payload` and `c2paAsset` both
      carry an extra field (ignored by the envelope, §7.1, and bound all the
      same) holding an empty array and an empty map. Not `"role": []`: §5.2
      asks for one role at least (`[1* tstr]`), which the envelope does not
      check yet (found here; its own step). `c2patool` 0.29.1's answer is
      kept beside the others.
    - Nothing else in the reading of the assertion changes.

12. **2026-12-24, step 641, the minimums of §5.2's CDDL** (AC7; decided by
    Maurice van Loon, 2026-12-24, "ja, bouw 641").
    - **Found in step 640:** the envelope accepted `"role": []`. The CDDL of
      CAWG 1.4 §5.2 reads `"referenced_assertions": [1* $hashed-uri-map]`,
      `"sig_type": tstr .size (1..max-tstr-length)`,
      `? "role": [1* (tstr .size (1..max-tstr-length))]` and
      `? "pad2": bstr`.
    - **Now refused as `cawg.identity.cbor.invalid`:** an empty `sig_type`;
      a `role` that is present but empty, not a list, `null`, or holds an
      empty text; a `pad2` that is present but not a byte string (`null`
      included; it was taken as absent).
    - **An empty `referenced_assertions` stays `hard_binding_missing`**,
      though `[1* …]` breaks the CDDL too. §7.1 gives `cbor.invalid` for
      "the required fields", and `hard_binding_missing` for an assertion that
      "does not reference a hard binding assertion", which an empty list is;
      `c2pa-rs` gives that code on purpose, with its own test file
      (`no_hard_binding.jpg`). A deliberate choice of `c2pa-rs`, so followed.
      Either way the file is `Invalid`.
    - **No upper bound:** `max-tstr-length` is named 120 times in C2PA 2.5,
      always as `.size (1..max-tstr-length)`, and given no value (measured
      in the specification's text, 2026-12-24). The decoder's own bounds
      stay the only limit.
    - **`c2patool` 0.29.1 differs:** it gave a file with `"role": []`
      `Trusted` (measured in step 640). An absent check is not a deliberate
      choice, so the text is followed (`docs/comparison.md`).

13. **2026-12-27, step 651, the credential's own time stamp** (AC8, AC16;
    decided by Maurice van Loon, 2026-12-27, "ja, bouw 651 met punt 1
    streng").
    - **What 1.4 §8.1.5.2.5 asks:** a `sigTst2` in the COSE_Sign1's
      unprotected header is validated by the procedure of C2PA for a time
      stamp. Success is `cawg.ica.time_stamp.validated`. Anything else is
      `cawg.ica.time_stamp.invalid`, a failure code in §8.1.5.6, and the time
      stamp is then used in no further calculation. A v1 `sigTst` "SHOULD"
      be ignored.
    - **How it is validated:** as the X.509 identity's (SPEC-096 AC7,
      SPEC-017). That means one token, its imprint over the COSE_Sign1's
      signature (C2PA §10.3.2.5, v2), its CMS signature, and its TSA's
      validity and chain to a `"tsa"` anchor of the settings. A `sigTst2`
      in both headers, or two tokens, is `invalid`.
    - **A TSA that is not trusted is `invalid` (point 1, strict).** The
      C2PA procedure requires the TSA's chain to a trust anchor. `c2pa-rs`
      0.92.1 validates the ICA's token with a pass-through trust policy
      (`ica_signature_verifier.rs`), so any TSA passes there. That weakens
      the check rather than making it better, so it is not followed. The
      difference is recorded in `docs/comparison.md`.
    - **The time it gives** is the third value §8.1.5.2.6 compares
      `validFrom` and `validUntil` with, beside the validation time and the
      manifest's trusted time stamp. Only a `validated` time stamp gives a
      time.
    - **The failure costs the verdict:** `Invalid`, as every ICA failure
      does (AC6). `cawg.ica.credential_valid` comes only without a failure,
      a validated time stamp included.
    - **AC8 no longer lists `sigTst2`.** The refusal stays for a
      `credentialStatus` (§8.1.5.2.7, its own step).
    - **Two new status codes** in the contract:
      `StatusCode::CawgIcaTimeStampValidated` (success) and
      `CawgIcaTimeStampInvalid` (failure).

14. **2026-12-28, step 652, the revocation status, not fetched** (AC8,
    AC17; decided by Maurice van Loon, 2026-12-28, "ja, bouw 652").
    - **What 1.4 §8.1.5.2.7 asks:** a `credentialStatus` "SHALL" be
      inspected, and an entry whose `statusPurpose` is `revocation` checked
      by the procedure of its `type`; a `BitstringStatusListEntry` (W3C
      Bitstring Status List) is the type 1.4 recommends. A `credentialStatus`
      that holds no revocation list the validator supports "SHOULD" give
      `cawg.ica.revocation.unsupported`; a supported list that cannot be
      reached "SHOULD" give `cawg.ica.revocation.unavailable`. Both are
      failure codes in §8.1.5.6, and validation "MAY" continue.
    - **What this verifier does:** it fetches nothing (no network in the
      verification path; ADR-0007 has revocation data come from the caller),
      and no way to give a status list exists yet, so a list is never reached
      in this step. Per entry with `statusPurpose` exactly `revocation`: a
      `type` of exactly `BitstringStatusListEntry` gives `unavailable`, any
      other `type` `unsupported`. A `credentialStatus` with no such entry,
      or one that is not a JSON object or a non-empty list of objects (VC
      data model 2.0 §4.10), gives `unsupported`: it holds no revocation list
      that can be checked, so the check is not complete. Validation goes on,
      so the other failures are still found.
    - **The verdict:** both codes are failures, so the state is `Invalid`
      (AC6) and `cawg.ica.credential_valid` is not given. Fail closed: a
      credential that may be revoked is never reported as passing.
    - **The refusal is lifted for a `credentialStatus`.** After amendments
      13 and 14 nothing in the credential is refused any more, so
      `IcaCredentialCheck::unvalidated()` is removed.
    - **`c2pa-rs` 0.92.1 checks no revocation** ("TO DO (CAI-7993)" in
      `ica_signature_verifier.rs`). An absent check is not a deliberate
      choice, so the text is followed; the difference is measured in step
      652's note and recorded in `docs/comparison.md`.
    - **Two new status codes** in the contract:
      `StatusCode::CawgIcaRevocationUnsupported` and
      `CawgIcaRevocationUnavailable` (both failures).
      `cawg.ica.credential.not_revoked` and `.revoked` come with the step
      that reads a status list a caller gives, as they can only be given
      then.

15. **2026-12-28, step 653, a status list that is given** (AC17, AC18;
    decided by Maurice van Loon, 2026-12-28, "ja, bouw 653 met de drie
    voorstellen").
    - **What is followed:** CAWG 1.4 §8.1.5.2.7 and, for its recommended
      type, W3C Bitstring Status List 1.0 (Recommendation, 15 May 2025) §2
      and §3.2. The list is never fetched: it is a status list credential
      the caller gives, keyed by the URL in `statusListCredential` (ADR-0007:
      revocation data from the caller). The way to give it is the next step;
      until then `IcaCredentialCheck::check()` takes the lists and the
      verifier passes none, so every list is still `unavailable`.
    - **The steps of §3.2, each failing closed:**
      1. the entry: `statusSize` absent or 1, else `unsupported` (§1.3 lets
         a processor support size 1 only); `statusListIndex` a base-10
         integer string without a sign or leading zero, else `unavailable`;
      2. the list given for `statusListCredential`, else `unavailable`;
      3. its proof: a COSE_Sign1 with an alg of §8.1.5.2.1 and the content
         type `application/vc`, as the credential itself (§3.6: the same
         securing mechanism), whose signature verifies with a key of the
         credential's issuer;
      4. a credential of data model 2.0 whose `type` holds
         `VerifiableCredential` and `BitstringStatusListCredential`, whose
         `credentialSubject` has the `type` `BitstringStatusList`, a
         `statusPurpose` that is or holds `revocation` (§3.2 step 5), and an
         `encodedList` of `u` and base64url without padding (Multibase) of a
         GZIP stream;
      5. the bitstring at least 131,072 bits (step 9, the minimum with no
         lower bound set by CAWG) and holding the index (step 10).
      Any of these that fails is `unavailable`: the status cannot be
      established.
    - **Decision 1, GZIP through `ext-zlib`:** the bitstring is read with
      PHP's `gzdecode()`, bounded. `ext-zlib` becomes a suggested extension,
      as `ext-sodium` is; without it a list cannot be read and is
      `unavailable`, so nothing passes that was not checked. An own inflate
      was not written: a decompressor is where parsers break.
    - **Decision 2, the same issuer only:** §2.2 lets another party issue the
      list if the verifier trusts it. Here only the credential's own issuer
      is accepted: the list's `issuer` must be the same DID, as the exact
      string, and its signature must verify with that issuer's key (the
      `did:jwk` key, or a given `did:web` document's). A list of anyone else
      is `unavailable`.
    - **Decision 3, a list outside its validity:** a `validFrom` after the
      validation time or a `validUntil` before it (VC data model 2.0 §4.6;
      not RFC 3339, also `unavailable`) makes the list `unavailable`.
      Bitstring Status List says a revocation cannot be reversed, so a set
      bit in a list that is valid now means revoked.
    - **The answer:** the bit is 0, `cawg.ica.credential.not_revoked` (a
      success); 1, `cawg.ica.credential.revoked` (a failure). After
      `revoked` validation stops, as §8.1.5.2.7 says it "SHOULD NOT
      continue": the binding and the verified identities are not checked.
      `credential_valid` needs every revocation entry `not_revoked`.
    - **Bounds:** a given list of at most
      `BitstringStatusList::MAX_LIST_BYTES` bytes, JSON within
      `MAX_DEPTH`, a bitstring of at most `MAX_BITSTRING_BYTES` after
      decompression (a larger one is `unavailable`, which also stops a GZIP
      bomb).
    - **`c2pa-rs` 0.92.1 checks no revocation**, so there is nothing to
      measure against; the tests make their lists with a throw-away key.
    - **Two new status codes** in the contract:
      `StatusCode::CawgIcaCredentialNotRevoked` (success) and
      `CawgIcaCredentialRevoked` (failure).

16. **2026-12-28, step 654, the way to give a status list** (AC19; decided
    by Maurice van Loon, 2026-12-28, "ja, bouw 654 met de URL door de
    aanroeper genoemd").
    - **The contract:** `TrustSettings::withStatusLists(array $lists)` returns
      a copy holding status list credentials keyed by the URL the caller
      names, the URL the credential's `statusListCredential` gives
      (`TrustSettings::$statusLists`). At most `MAX_STATUS_LISTS` (16), each
      of 1 to `MAX_STATUS_LIST_BYTES` (1 MiB) bytes; the URL an absolute URI
      of printable ASCII (RFC 3986 §4.3) of at most 2,048 bytes. Anything
      else is a `TrustException`. Only the shape is checked there; what is
      wrong inside a list is reported per file, as
      `cawg.ica.revocation.unavailable` (amendment 15). `withDidDocuments()`
      and `withStatusLists()` keep each other's value.
    - **The command line:** `--status-list <url>=<path>`, once per list, only
      with `--settings`, as `--did-document` (the trusted issuers are listed
      there). The argument is split at its last `=`, as a URL may hold one
      and a path seldom does.
    - **How a list is tied to its URL (the decision):** the caller names it,
      as the caller fetched it. A list that has its own `id` (§2.2: it "MAY"
      match `statusListCredential`) must have that URL as its `id`, else it
      is `unavailable`, so a list cannot be given for another list's URL by
      mistake. A list without `id` is taken as the caller names it: the W3C
      text does not require one, so requiring it would refuse sound lists.
    - **Nothing is fetched.** The verifier passes the lists of its settings
      to the check; without them every list stays `unavailable`.
    - **The contract grows by four symbols:** `withStatusLists()`,
      `$statusLists`, `MAX_STATUS_LISTS`, `MAX_STATUS_LIST_BYTES`.

17. **2026-12-28, step 655, a reference to another identity assertion**
    (AC8, AC20; decided by Maurice van Loon, 2026-12-28, "ja, bouw 655").
    - **What 1.4 §5.1.1 says:** `referenced_assertions` "MAY reference other
      identity assertions, provided that no cycle of references among
      identity assertions is created", and its note: since a referenced
      hash must be known before signing, an identity assertion "MUST NOT
      refer to itself". §7.1 (the validation method) asks of each entry
      only that it be listed with the same `url`, `alg` and `hash` in the
      claim (or an ingredient's, out of scope here).
    - **The refusal is lifted** for a reference to another identity
      assertion of the same manifest, for `cawg.identity_claims_aggregation`
      and `cawg.x509.cose` alike (the refusal is one for both). The
      envelope check of amendment 1 judges it as any reference: not listed
      with that `url` and `hash` in the claim is `assertion.mismatch`.
      `c2pa-rs` 0.92.1 does the same (`signer_payload.rs`: the reference is
      looked up in the claim, whatever it names).
    - **A cycle cannot pass, so it is not looked for (reasoned).** For A to
      reference B, A's bytes hold B's hash; for B to reference A, B's bytes
      hold A's hash. Both matching the claim would need a fixed point of
      SHA-2, which cannot be made. So in any cycle at least one reference
      does not match the claim and is already `assertion.mismatch`, and a
      self-reference the same. The verifier never follows a reference into
      the assertion it names, so a cycle cannot make it loop either. The
      falsification attempt is AC20's cycle file.
    - **The referenced identity is not required to be valid:** §5.1.1 and
      §7.1 do not say so. Each identity assertion is validated on its own,
      as before.
    - **Kept:** a reference into another manifest (an ingredient's), which
      needs the ingredient graph traced (§5.1.1) and its own step.
    - No new status code; the contract is unchanged.

18. **2026-12-28, step 656, `alg` compared as written** (AC7; decided by
    Maurice van Loon, 2026-12-28, "ja, bouw 656 met de letterlijke
    vergelijking").
    - **What 1.4 §5.1.1 says:** for each referenced assertion "an assertion
      with the same `url`, `alg`, and `hash` values MUST also be listed" in
      the claim. The envelope check of amendment 1 compared the `url` and
      the `hash` only.
    - **Compared as written:** both absent, or both the same text, match.
      One present and the other absent is a mismatch, even where the
      present one names the claim's own algorithm. The other reading,
      filling an absent `alg` from the claim before comparing, was weighed
      and not taken: §5.1.1 speaks of the values, and the strict reading
      errs towards `Invalid`, never towards `Valid`.
    - **`c2pa-rs` 0.92.1** has this comparison commented out in
      `signer_payload.rs` ("TO REVIEW"). That is open work, not a
      deliberate choice, so the spec is followed.
    - **Measured:** in the 83 references of the corpus whose `url` the
      claim lists (`c2pa-rs`, the CAWG test files, other writers, the
      run-time ICA and X.509 files), `alg` is absent on both sides, so no
      verdict moves.
    - It applies to `cawg.x509.cose` too (the envelope check is shared;
      SPEC-096 amendment 3). No new status code; the contract is unchanged.

19. **2026-12-28, step 657, a reference into an ingredient's manifest**
    (AC8, AC21; decided by Maurice van Loon, 2026-12-28, "ja, bouw 657").
    - **What 1.4 says:** each referenced assertion must be listed with the
      same `url`, `alg` and `hash` in the identity's own claim "or any C2PA
      claim which can be found by recursively tracing the ingredient
      manifests" of that claim (§5.1.1; §7.1 says the validator MUST
      verify it).
    - **Built:** the envelope check looks a reference up in its own claim
      and in the claims of every manifest reached from its own manifest
      through ingredient assertions, to any depth (`ManifestGraph::below`,
      the walk SPEC-070 and SPEC-035 already use). Each claim's entries
      are made absolute under their own manifest's label; the comparison is
      that of amendment 18 (`url`, `alg` as written, `hash`). Not found, or
      found with another `alg` or `hash`, is `assertion.mismatch`.
    - **The refusal is lifted:** a reference into another manifest is no
      longer `general.error`. With amendment 17 nothing in
      `referenced_assertions` is refused any more.
    - **The ingredient need not be valid itself:** §5.1.1 does not ask it,
      the identity's own signature covers the hash it names, and the
      ingredient's failures are reported on their own (SPEC-020; an
      ingredient never masks a failure of the active manifest).
    - **`c2pa-rs` 0.92.1** looks a reference up in the identity's own claim
      only (`signer_payload.rs`), so `c2patool` 0.29.1 names
      `assertion.mismatch` ("referenced assertion not in claim") on all four
      run-time files, the two sound ones included. That is a check not yet
      made, not a deliberate choice, so the spec is followed: the sound ones
      are `Trusted` here and `Valid` with that failure in `c2patool`.
    - **Not in this step:** which hard binding is the right one (§15.12) and
      `cawg.identity.hard_binding_incorrect`, step 658. Until then a hard
      binding of an ingredient referenced alone still counts as "a hard
      binding" for `hard_binding_missing`, as before.
    - No new status code; the contract is unchanged.

20. **2026-12-28, step 658, the specific hard binding** (AC7, AC22;
    decided by Maurice van Loon, 2026-12-28, "ja, bouw 658").
    - **What 1.4 says:** `referenced_assertions` MUST include "the specific
      hard binding assertion" chosen as in the opening paragraph of C2PA
      §15.12, and "MUST NOT include a reference to any other hard binding
      assertion" (§5.1.1); `cawg.identity.hard_binding_incorrect` reports an
      incorrect one (§7.1).
    - **Which binding:** §15.12 applied to the manifest the identity is in:
      a standard manifest's own hard binding; for an update manifest, that
      of the first standard manifest up its chain of `parentOf`
      ingredients. For an identity in an ingredient's manifest that
      manifest is the start, as it was the active manifest when it was
      signed (reasoned: §15.12 speaks of the active manifest only). A
      standard manifest without a hard binding of its own has none (it is
      rejected with `claim.hardBindings.missing` when it is active).
    - **Judged by absolute URI:** a reference whose last segment is a hard
      binding label is the specific one when its absolute URI names that
      binding in that manifest; its hash is judged by amendment 1.
      - none: `.hard_binding_missing`, as before;
      - one or more, none the specific one, or the specific one beside
        another: `.hard_binding_incorrect`.
    - **Why it matters:** since amendment 19 an identity could reference
      only its ingredient's hard binding, and so be bound to that earlier
      asset, not to this one, and still pass. That would put a valid
      identity on any file with the same ingredient.
    - **`c2pa-rs` 0.92.1** looks only for a reference with a hard binding
      label and never names `.hard_binding_incorrect`; a check not made, so
      the spec is followed.
    - One new status code, a failure; contract 280.

21. **2026-12-28, step 659, the last refusals give way to CAWG's codes**
    (AC8, AC23; decided by Maurice van Loon, 2026-12-28, "ja, inkorten
    zonder schema, bouw 659").
    - **What 1.4 §7.1 says:** the validator MUST keep a list of the
      `sig_type` values it accepts, and "`cawg.identity.sig_type.unknown`
      … SHALL be used" for any other. An assertion that is not the map of
      §5.2 is `cawg.identity.cbor.invalid` (amendment 1).
    - **Built:** the envelope check names `.sig_type.unknown` (a failure)
      for a `sig_type` other than `cawg.identity_claims_aggregation` and
      `cawg.x509.cose`; the rest of the envelope is still judged. The
      `general.error` refusal is removed: beside `.cbor.invalid` it added
      nothing, and with amendments 13, 14, 17 and 19 it had no other case
      left. `IdentityRefusal` is gone; no CAWG identity assertion gives
      `general.error` any more. Its unit tests of what was no longer
      refused (amendments 10, 13, 14, 17, 19) go with it; each of those is
      tested on files (AC14, AC16, AC17, AC20, AC21).
    - **`c2patool` 0.29.1** names `.sig_type.unknown` on
      `invalid_sig_type.jpg` and keeps `Valid`; here it is `Invalid`, as
      every identity failure (AC6).
    - **The JSON schema check of §8.1.5.2.8 is not built.** It is
      RECOMMENDED, not a MUST, and the fields it would check are checked
      one by one already (amendments 2, 3, 13, 14). Maurice's decision of
      2026-12-28, to keep the remaining CAWG work short.
    - One new status code, a failure; contract 281.

22. **2026-12-28, step 666, the second list of §8.1.5.1 is not built**
    (decided by Maurice van Loon, 2026-12-28, "ja, leg amendment 22 vast in
    666"). Docs only.
    - **What 1.4 says:** §8.1.5.1 has the validator keep two lists, "direct
      issuers of identity claims aggregation" and "trust anchors (issuers
      of identity claims aggregator credentials)"; §8.1.5.2.3 asks that
      "the issuer's DID is present or can be traced to its preconfigured
      list of trustable entities", else `cawg.ica.untrusted_issuer`.
    - **What it does not say:** how a DID is traced to an anchor. The
      credential has no member that carries the aggregator's own
      credential, a DID has no chain as a certificate has, and §8.1.5.1
      itself notes that the working group "has not provided guidance about
      which identity claims aggregators to consider trusted".
    - **`c2pa-rs` 0.92.1** keeps the first list only
      (`IcaSignatureVerifier::check_issuer_trust`, `trusted_ica_issuers` of
      a `"cawg"` anchor entry), as amendment 4 does here.
    - **Why it is safe:** without the second list fewer issuers are
      trusted, never more. An issuer not on the first list is
      `untrusted_issuer`, a failure that keeps the state at `Valid` at most
      (amendment 4).
    - **Later:** when CAWG defines a mechanism, it gets its own spec.
    - **Noted for the CAWG review, unchanged here:** `c2pa-rs` strips a
      `#fragment` from the issuer before the comparison; here an issuer
      with one is not a DID (DID syntax has no `#`) and is
      `cawg.ica.invalid_issuer`. Not in the corpus.

23. **2026-12-28, step 667, the C2PA validation judged per manifest**
    (AC11; found by the CAWG review of step 666, a wrong `Trusted`;
    decided by Maurice van Loon, 2026-12-28, "ja, bouw 667").
    - **What 1.4 says:** §9.4.6, "When validation of a C2PA Manifest has
      failed, … should not attempt to interpret the content of any
      identity assertion in that C2PA Manifest"; §7.1 asks for the
      manifest's finding, at least well-formed, first. Both speak of the
      manifest the identity sits in.
    - **What went wrong:** amendment 6 withheld `credential_valid` when the
      file's state, before any CAWG code, was `Invalid`. Since amendment 19
      identities are also checked in ingredient manifests, and a failure of
      an ingredient manifest that the active manifest's ingredient
      assertion records is acknowledged (SPEC-070, C2PA 2.4 §18.16.12.4)
      and leaves the file's state as it is. The identity in that broken
      manifest was then interpreted: `credential_valid`, and `Trusted` in
      `identities()`, even when it vouched for an assertion whose bytes no
      longer matched. Anyone could build it: take a manifest with an
      identity, change what it references, wrap it as an acknowledged
      ingredient, with any outer signer.
    - **Now:** an identity in manifest M is not interpreted when the file
      is `Invalid` before any CAWG code (as before), or when a failure of
      M's own (a URL under `self#jumbf=/c2pa/M/`), acknowledged or not, is
      among the C2PA statuses. `signingCredential.untrusted` does not
      count: an untrusted signer has not failed, as for the active
      manifest. The acknowledgment still decides the file's state; it
      never vouches for the identity in the manifest it excuses.
    - **Files:** `ica-ingredient-failed-signature.png`,
      `ica-ingredient-changed-reference.png`, `ica-active-beside-failed.png`,
      `ica-ingredient-pixel.png` (`bin/make-ica-variants.php`). `c2patool`
      0.29.1 signs a file with the broken one as its `parentOf` ingredient
      and records the failure itself; it calls them `Trusted`, and drops an
      acknowledged failure from its report.
    - The identity in an ingredient manifest is still compared with the
      active manifest's time stamp only; its own manifest's is the next
      step (amendment 24).

24. **2026-12-28, step 668, an identity judged at its own manifest's time
    stamp** (AC11; decided by Maurice van Loon, 2026-12-28, "ja, bouw 668").
    - **What 1.4 says:** §8.1.5.2.6 compares `validFrom` and `validUntil`
      with the validation time and "the time stamp of the C2PA Manifest";
      §8.2.2.2 judges an X.509 identity's certificates at its own time
      stamp, else at the manifest's. The manifest is the one the identity
      sits in.
    - **What went wrong:** only the active manifest's trusted time reached
      the identity checks; an identity in an ingredient manifest got none,
      even when the ingredient check had judged that manifest's signer at a
      trusted time stamp of its own. An ICA credential issued after that
      stamp read `credential_valid` (`c2patool` 0.29.1:
      `cawg.ica.valid_from.invalid`); an X.509 identity whose certificate
      ended after the stamp read `outside_validity` (`c2patool`:
      `cawg.x509.time_stamp.trusted`, `credential.trusted`).
    - **Now:** the identity gets the time its own manifest's signer was
      judged at, when that came from a trusted time stamp (the evidence of
      SPEC-082, `ManifestEvidence::TIMESTAMP`), and no time otherwise. For
      the active manifest nothing changes.
    - **Files:** `ica-ingredient-stamped.png` and the control
      `ica-ingredient-stamped-early.png` (`bin/make-ica-variants.php`); the
      stamp is a token over the ingredient's claim signature in the active
      manifest's `c2pa.time-stamp` assertion (C2PA 2.4 §18.18).
    - **Noted for the closing review, unchanged here:** `c2patool` gives
      `cawg.x509.time_stamp.trusted` and `.validated` for an X.509 identity
      judged at that assertion's token; this verifier issues no
      `cawg.x509.time_stamp.*` code for a manifest's stamp (SPEC-096
      amendment 1).

25. **2026-12-28, step 669, `verify_trust` false for an issuer too** (AC2;
    review finding 2; on Maurice van Loon's word, 2026-12-28, "doe F2 tm
    F6").
    - **What went wrong:** `verify_trust: false` (SPEC-014 amendment 1:
      trust is not judged) left `trusted_ica_issuers` in force, so a listed
      issuer still gave `cawg.ica.credential_valid` and `Trusted` in
      `identities()`. An X.509 identity already took no anchor then
      (SPEC-096 build 3), so the two identity kinds disagreed.
    - **Now:** with `verify_trust` false no issuer is on a list; a sound
      credential is `cawg.ica.untrusted_issuer` and `Valid` at most, as an
      X.509 identity is `cawg.x509.credential.untrusted`.
    - **`c2patool` 0.29.1, measured:** it applies both CAWG lists whatever
      `verify_trust` says (`cawg.ica.credential_valid`,
      `cawg.x509.credential.trusted`). CAWG 1.4 has no such setting; this
      verifier keeps one meaning for it, and never says `Trusted` where
      the caller asked for no trust judging. A deliberate difference,
      named in `docs/comparison.md`.

26. **2026-12-28, step 672, a status list read once per credential**
    (AC18; review finding 5; on Maurice van Loon's word, 2026-12-28, "doe
    F2 tm F6"). Each `credentialStatus` entry verified its list's signature
    and decompressed its bitstring again: 300 entries naming one list of
    2 MB, within `MAX_CREDENTIAL_BYTES`, took 0.27 s for one credential, and
    a manifest may carry many. All of §3.2 that does not depend on the
    entry is now done once per list for a credential (its entries share
    its issuer, keys and validation time); the index is read per entry, so
    one entry's answer is never another's. The verdicts are unchanged.

27. **2026-12-28, step 674, `cawg.identity.network_traffic_blocked`**
    (AC5, AC17, AC18; CAWG review S1; decided by Maurice van Loon,
    2026-12-28, "ja, neem de voorstellen over": beside the code that says
    what was missing).
    - **What 1.4 says:** §7.2, a failure code: the credential "can only be
      validated by downloading related materials from the Internet. The
      validator has been configured to prohibit some required traffic".
      This verifier fetches nothing, ever; it had the code nowhere.
    - **Now:** issued beside `cawg.ica.did_unavailable` (a `did:web`
      document not given) and beside `cawg.ica.revocation.unavailable` when
      the status list an entry names was not given
      (`BitstringStatusList::NOT_GIVEN`). Not when a list was given and does
      not do, nor when the entry itself does not do: no download would help
      then. Both codes beside it were failures already, so no state moves.
    - **X.509:** not issued. An X.509 identity is judged from what the
      assertion holds (stapled OCSP, `rVals`, the chain in `x5chain`); a
      missing staple is `cawg.x509.ocsp.skipped`, as `c2pa-rs` names it.
    - **`c2pa-rs` 0.92.1:** never issues it (it fetches a `did:web`
      document itself). Measured over the corpus, only the files with a
      `did:web` or a status list move, and only their codes: the
      repository's two, and four of `c2pa-rs`'s
      (`unresolvable_did.jpg`, `did_doc_without_assertion_method.jpg`,
      `ims_multiple_manifests.jpg`, `adobe_connected_identities.jpg`).
    - One status code more in the contract (305).

28. **2026-12-28, step 675, the identity's outcome for an ICA** (AC1, AC2;
    CAWG review S2; decided by Maurice van Loon, 2026-12-28, "ja, neem de
    voorstellen over": after measuring `c2patool`).
    - **What 1.4 says:** §7.2's two success codes are the outcome of any
      identity assertion: `cawg.identity.trusted` (validated, the named
      actor trusted), `cawg.identity.well-formed` (validated, no root of
      trust found). An X.509 identity had them (SPEC-096); an ICA had only
      `cawg.ica.credential_valid`.
    - **`c2patool` 0.29.1, measured:** an ICA gets
      `cawg.ica.credential_valid` or `cawg.ica.untrusted_issuer`, never
      either outcome (`tests/Fixtures/c2patool/ica/`, all 96 answers). An
      outcome left out, not a deliberate choice; this verifier follows the
      letter, as it does for X.509.
    - **Now:** `cawg.identity.trusted` beside `credential_valid`;
      `cawg.identity.well-formed` when `untrusted_issuer` is the only
      failure; neither after any other failure, a failed envelope or a
      failed C2PA manifest. `identities()` reads both kinds by the same
      rule: `Trusted` on `cawg.identity.trusted` without a failure, `Valid`
      on `well-formed` with only the untrusted code.
    - **Measured over the corpus:** no file state and no identity's state
      moves; only the codes of the 45 runs with an ICA.

29. **2026-12-28, step 676, `cawg.identity.credential_revoked` for an ICA**
    (AC18; CAWG review S3; decided by Maurice van Loon, 2026-12-28, "ja,
    neem de voorstellen over": beside the ICA code). §7.2 names
    `cawg.identity.credential_revoked` for an identity "signed using a
    revoked credential"; an X.509 identity had it (SPEC-096 AC8), a revoked
    ICA only `cawg.ica.credential.revoked`. Both now, at the identity's URL.
    `c2patool` 0.29.1 cannot be asked: it is given no status list, and this
    verifier fetches none. Over the corpus nothing moves (no list given).

30. **2026-12-28, step 678, every bad `verifiedIdentities` entry named**
    (AC6; CAWG review S6; decided by Maurice van Loon, 2026-12-28, "ja,
    neem de voorstellen over"). `cawg.ica.verified_identities.invalid` is
    one code per identity; its explanation named only the first entry that
    broke a rule of §8.1.2.5, as a code is kept once. It now names each,
    joined with `;`, within `MAX_IDENTITIES` (64) entries. The verdict is
    unchanged; over the corpus nothing moves.

31. **2026-12-28, step 680, a URL from the file shown printable** (AC7;
    CAWG review, a minor finding; on Maurice van Loon's word, 2026-12-28,
    "en de fix"). The envelope check put a reference's `url`, and the hard
    binding's, into its explanations as written: control characters and
    any length. Terminal output is untrusted (SPEC-043), and an explanation
    reaches callers who print it themselves. Each URL is now printable
    ASCII, a `?` for any other byte, at most 256 bytes, as the `sig_type`
    already was. Over the corpus nothing moves.

32. **2026-12-29, step 683, an identity that vouches for a failed manifest's
    assertion** (AC11; the second review after step 681, W2; on Maurice van
    Loon's word, 2026-12-28). Amendment 23 stops an identity whose own
    manifest failed, acknowledged or not (§9.4.6). An identity may also
    reference an assertion of an ingredient's manifest (amendment 19); that
    reference was compared with the ingredient's claim only, so an
    assertion whose bytes no longer match that claim, the failure
    acknowledged by the active manifest, was still vouched for: the identity
    `Trusted`. Now an identity that references an assertion of another
    manifest whose C2PA validation failed is not interpreted either, for
    `cawg.identity_claims_aggregation` and `cawg.x509.cose` alike: no
    `credential_valid`, no outcome, `Invalid` in `identities()`; the file's
    state stays the acknowledgment's, as in amendment 23. Measured on
    `tests/Fixtures/ica/ica-ingredient-acknowledged.png` (new): before,
    `Trusted` with the issuer listed, the identity `Trusted`; now the file
    `Trusted`, the identity `Invalid`. `c2patool` 0.29.1 calls it `Valid`
    under all three ICA settings. Over the corpus only that file moves, its
    identity only; regenerating the ICA files moved nothing.

33. **2026-12-29, step 684, every form of a manifest's url** (AC11; the
    second review after step 681, W3; on Maurice van Loon's word,
    2026-12-28). Amendment 23 asks whether an identity's manifest failed by
    the url of each failure. It matched `self#jumbf=/c2pa/<label>/` only, so
    a failure whose url is the manifest itself (`ingredient.manifest.mismatch`,
    `ingredient.claimSignature.mismatch`, as this verifier and `c2patool`
    write them) or is written without the leading slash, as an ingredient
    record may write it, did not count. The ingredient check already
    accepts both forms when it matches an acknowledgment (SPEC-070). Now
    the manifest itself, or a part of it, in either form, counts; the set
    of failed manifests is found once per file. Reasoned, not reproduced
    end to end: the case needs an attacker's signature. Over the corpus
    nothing moves.

34. **2026-12-29, step 686, work done once per manifest** (the second
    review after step 681, R1; on Maurice van Loon's word, 2026-12-28).
    The identity checks repeated, for every identity assertion, work that
    does not depend on it: the claim entries its references are looked up
    in, the manifests below its own, the specific hard binding, the store's
    certificate-status responses and whether a manifest failed. A file of
    many identities and a large claim cost their product: measured on
    `tests/Fixtures/cawg/many-identities-claim.png` (1,300 identities, 8,000
    more claim entries, 944 KB), 5.3 s here against 1.06 s in `0.13.2`.
    Now each is worked out once per manifest or per file, and a status list
    is read once for every credential of the same issuer at the same time:
    1.07 s, the C2PA checks' own share; `many-identities.png` (1,300
    identities) 0.12 s, as in `0.13.2`, from 0.89 s. Both files are made by
    `bin/make-many-identities.php` from `x509-es256.png`, without a key. No
    verdict changes.

35. **2026-12-29, step 687, explanations without control characters**
    (the second review after step 681, T1; on Maurice van Loon's word,
    2026-12-28). The explanations of the identity checks quote what the
    file carries: a certificate's common name, a DID, a URL. Step 680
    cleaned the envelope's URLs; a common name with terminal escapes still
    reached the explanations of the X.509 checks raw, and from there any
    caller that prints them. Now every status of the identity checks has
    the control characters C0, DEL and C1 and the bidirectional overrides
    of its explanation replaced by `?`, the set the command line escapes
    (SPEC-043). The report's data, `IdentityReport::$commonName` and the
    rest, stays as the file holds it; the README's `identities()` example
    now escapes it before it prints. The C2PA checks' own explanations are
    unchanged (SPEC-043 leaves them to the caller). Over the corpus nothing
    moves.

36. **2026-12-29, step 688, explanations bounded** (the second review
    after step 681, T2; on Maurice van Loon's word, 2026-12-28). Text from
    the file reached the identity checks' explanations at any length the
    store allows: a DID method name or an issuer of 60 KB gave an
    explanation of 60 KB, and the lists of mismatched references, of
    duplicates and of certificate policies were joined without a bound.
    Each explanation of the identity checks is now at most 4,096 bytes,
    cut on a character and naming its full length, in the same place as
    amendment 35. The status codes are unchanged. Over the corpus nothing
    moves.

37. **2026-12-29, step 689, an issuer that cannot be verified is
    untrusted** (the second review after step 681, S1; on Maurice van
    Loon's word, 2026-12-28). CAWG 1.4 §8.1.5.2.3: "If the issuer is not
    verifiably trusted, the validator MUST issue" `cawg.ica.untrusted_issuer`.
    An issuer that is not a DID (`cawg.ica.invalid_issuer`) or of a DID
    method this verifier does not resolve (`cawg.ica.did_unsupported_method`)
    gave only that code; it cannot be verified at all, so it now gives
    `cawg.ica.untrusted_issuer` beside it, also when the caller lists it.
    The verdicts do not change: each was already a failure. Measured:
    c2patool 0.29.1 gives only `cawg.ica.invalid_issuer` on both c2pa-rs
    test images, an absent check rather than a deliberate choice. Over the
    corpus only those two images move, by the one code; their state is
    Invalid before and after.

38. **2026-12-29, step 690, labels and alphanumeric names** (the second
    review after step 681, S2; on Maurice van Loon's word, 2026-12-28).
    CAWG 1.4 lets other values than its own be used for a verified
    identity's `type` (§8.1.2.5.1) and `method` (§8.1.2.5.6) and for a
    role (§5.1.2), "subject to the restrictions described in" §5.3. The
    verifier took any non-empty text. Now each such value is one CAWG 1.4
    defines or a label by the ABNF of §5.3: two components at least,
    separated by `.`, each a letter or digit followed by letters, digits,
    `-` and `_`; `__` is reserved for labelling assertions; a label of the
    `cawg` namespace (any case, an ABNF string being case-insensitive) that
    CAWG 1.4 does not define is reserved and "MUST NOT be assigned by any
    other entity". And the `username` of a `cawg.social_media` identity and
    the `address` of a `cawg.crypto_wallet` one "MUST be the unique
    alphanumeric string" (§8.1.2.5.3, §8.1.2.5.4): A–Z, a–z, 0–9. A bad
    type, method, username or address is `cawg.ica.verified_identities.invalid`;
    a bad role makes the assertion malformed, as the other role faults of
    amendment 12 do (a role of one character, accepted there as the CDDL's
    minimum, is no label). Two readings, put to Maurice: *alphanumeric* is
    ASCII (the strictest, and no look-alike characters); a component may
    begin with a digit, as the ABNF says, where the prose names the POSIX
    convention that begins with a letter. c2pa-rs checks only that each is
    non-empty, an absent check. The text of §5.3 and §5.1.2 was read from
    the specification's source at its `v1.4` tag. Over the corpus nothing
    moves: every value in it is one CAWG defines.

39. **2026-12-29, step 691, a time stamp only in the unprotected header**
    (the second review after step 681, S3; on Maurice van Loon's word,
    2026-12-28). CAWG 1.4 §8.1.5.2.5: the credential's time stamp "will be
    stored in a COSE unprotected header named `sigTst2`". Amendment 13
    took a `sigTst2` from either header, and one in both as
    `cawg.ica.time_stamp.invalid`. A `sigTst2` in the protected header is
    no such header: it is now ignored, giving no code and no time, as the
    claim signature's own check (SPEC-017) and c2pa-rs 0.92.1 read it
    (`sigtst.rs`, the unprotected header only). With one in both headers
    the unprotected one is judged. Ignoring it is the safe side: it adds
    no time and so no trust. Over the corpus nothing moves.

40. **2026-12-29, step 692, RFC 3339 ranges** (the second review after
    step 681, S4; on Maurice van Loon's word, 2026-12-28). A credential's
    `validFrom`, `validUntil` and a verified identity's `verifiedAt` are RFC
    3339 date-times (CAWG 1.4 §8.1.5.2.6, §8.1.2.5). The reader took an
    offset such as `+99:99` and a second 60 at any minute. Now an offset's
    hour is 00–23 and its minute 00–59 (RFC 3339 §5.6 `time-numoffset`),
    and second 60 is read only at a leap second (§5.6, §5.7): 23:59:60 UTC
    at the end of one of the 27 days on which IERS inserted one, 1972 to
    2016, the list equal to the system's own `zoneinfo/leapseconds`. It is
    read as its 59th second, as before. Should IERS insert another, a date
    at it is refused until the list is updated: a wrong `Invalid`, never a
    wrong `Valid`. Over the corpus nothing moves.

41. **2026-12-29, step 697, what is kept is keyed on what it came from**
    (the third review of the CAWG work, finding B3; on Maurice van Loon's
    word, 2026-12-29: "ja, bouw eerst de OCSP-fix en dan de rest"). Four
    things a check keeps between calls were keyed on something that only
    happened to be unique in the way the Verifier calls them today. Each
    gave a wrong answer once a check object is used again (measured, red
    first). (1) The envelope check kept a manifest's claim entries and hard
    bindings by its label. Two stores can hold manifests of one label (a
    file and an altered copy), and the copy was then judged by the
    original's claim: its broken reference passed. They are kept per
    Manifest object now (a `WeakMap`). (2) The status list reader kept a
    list read by whether keys were given, not by which. Another key for the
    same issuer (a did:web document can differ between callers) got the
    first key's `not_revoked`. The keys' SubjectPublicKeyInfo is part of
    the key now. (3) and (4) are the memos of step 695 (SPEC-066 amendment 4,
    SPEC-096 amendment 17). They were keyed by the number of the store's
    responses and the settings' object id, so another list of the same
    length got the first list's answer. A memo now holds for one list (and
    one settings object) and starts again when handed another. An array
    passed on unchanged compares as the same array at once, so this costs
    nothing.

42. **2026-12-29, step 700, a role is held to §5.3 by its writer only**
    (the third review of the CAWG work, finding C2; on Maurice van Loon's
    word, 2026-12-29: "ja, bouw eerst de OCSP-fix en dan de rest"). This
    takes back amendment 38 for roles. §5.1.2 lets roles other than CAWG's
    be used "subject to the restrictions described in" §5.3. That is a
    rule for whoever writes the role. The validator's rule is §9:
    `cawg.identity.cbor.invalid` reports an assertion that does not follow
    the CDDL `identity` rule, and there a role is any non-empty text
    string. Amendment 38 refused a role outside §5.3 as invalid CBOR,
    which the CBOR is not. A role is now kept as written: non-empty text
    still, as amendment 12 has it. The label rule for a verified
    identity's `type` and `method` (§8.1.2.5) is unchanged.

43. **2026-12-29, step 701, a listed issuer whose key cannot be had is
    untrusted** (the third review of the CAWG work, finding C3; on
    Maurice van Loon's word, 2026-12-29: "ja, bouw eerst de OCSP-fix en
    dan de rest"). Amendment 37 gave `cawg.ica.untrusted_issuer` to an
    issuer that cannot be verified at all (not a DID, a DID method not
    resolved), listed or not, because §8.1.5.2.3 issues it when "the
    issuer is not verifiably trusted". A listed `did:web` whose document is
    not given (`cawg.ica.did_unavailable`), and a listed issuer whose
    did:jwk or document gives no usable key (`cawg.ica.invalid_did_document`),
    cannot be verified either, yet they lacked the code that an unlisted
    one got. Now they get it, after the code that says why. An issuer
    whose key was read but does not fit the alg, or does not verify the
    signature, is unchanged: verification was possible and failed, and
    that has its own code. The verdicts do not change, as each was
    already a failure. Over the corpus only `ica-did-web.png` under the
    listed settings moves, by the one code.

44. **2026-12-29, step 703, `provider.name` as a natural language string**
    (open question 5; decided by Maurice van Loon, 2026-12-29: "ja,
    versoepel provider.name"). §8.1.2.5: `provider.name` "MUST be a
    natural language string". The glossary: either a single string, or "a
    JSON or CBOR map" read as VC data model §10.1 (2.0: §11.1, "Language
    and Base Direction"), and it "MUST resolve to a non-empty sequence of
    UTF-8 characters for all supported languages". Only a non-empty string
    was taken. Now two maps are taken as well. A language value object has
    only the keys `@value`, `@language` and `@direction`: `@value` a
    non-empty string, `@language` if present a well-formed BCP 47 tag,
    `@direction` if present `ltr` or `rtl`. A language map has one entry at
    least, each key a well-formed BCP 47 tag and each value a non-empty
    string. Anything else stays `cawg.ica.verified_identities.invalid`. That
    includes an array of language value objects, which §11.1 allows but
    which is no map, so the CAWG glossary does not name it. BCP 47 is
    checked by its `langtag` and `privateuse` productions; the irregular
    grandfathered tags are not taken. In `identities()` the provider's name
    is the `@value`, or for a language map the value of its first entry; the
    JSON report shows the credential as signed (amendment 1 of SPEC-097).

45. **2026-12-29, step 704, a data model 1.1 credential's dates as XML
    Schema reads them** (open question 6; decided by Maurice van Loon,
    2026-12-29: "ja, bouw de VC 1.1-datums zo"). VC data model 1.1 §4.6 and
    §4.8: `issuanceDate` and `expirationDate` are "[XMLSCHEMA11-2] combined
    date-time" strings, whose time zone is optional (XML Schema 1.1 §3.3.7),
    with an offset from -14:00 to +14:00, `24:00:00` for the end of a day,
    and no leap second. They were read as RFC 3339, so a date without a
    zone was `valid_from.invalid` or `valid_until.invalid`. They are read as
    XML Schema dateTime now, a year of four digits from 0001. A value
    without a zone is no single instant: XML Schema 1.1 §3.3.7.3 places it
    within 14 hours either way of the same value in UTC. It is read fail
    closed, at the instant least in its favour. `issuanceDate` is read at
    its latest possible instant (14 hours after UTC), `expirationDate` at
    its earliest (14 hours before), so no credential is held valid at a
    time some reading of the value puts outside its range. A data model 2.0
    credential's `validFrom` and `validUntil` are XML Schema `dateTimeStamp`
    values (VC 2.0 §4.9), whose zone is required; they and every
    `verifiedAt` (RFC 3339 by CAWG 1.4 §8.1.2.5) are read as before.

46. **2026-12-29, step 708, a year below 100 as written** (found by a
    review before 0.14.0; decided by Maurice van Loon, 2026-12-29: "ja,
    bouw 708"). Amendment 45 turned a data model 1.1 date into an epoch
    with PHP's `gmmktime()`, which reads a year from 0 to 69 as 2000–2069
    and from 70 to 100 as 1970–2000. XML Schema 1.1 §3.3.7 reads the year
    as written. Measured: `xmlDateTime('0050-01-01T00:00:00Z')` gave
    2050-01-01, so a credential whose `expirationDate` was in the year 50
    was not `valid_until.invalid` (VC data model 1.1 §4.8), and one issued
    then was `valid_from.invalid`. The year is read as written now, by
    `DateTimeImmutable` in UTC. Never released: amendment 45 is new in
    0.14.0. Data model 2.0 dates already went through `DateTimeImmutable`
    and do not change.

## Traceability

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 (amendment 6)    | `tests/Unit/Cawg/IcaEndToEndTest.php` / group SPEC-095 | `bin/make-ica-variants.php`, `src/Verifier/Verifier.php` |
| AC2 (amendments 4, 6, 25) | `tests/Unit/Cawg/IcaTrustTest.php`, `tests/Unit/Cawg/IcaEndToEndTest.php`, `tests/Unit/Cawg/IdentityVerifyTrustTest.php` / group SPEC-095 | `src/Cawg/IcaCredentialCheck.php`, `src/Report/ValidationResult.php`, `src/Trust/TrustSettings.php` |
| AC3 (amendments 3 and 6) | `tests/Unit/Cawg/IcaSignatureTest.php`, `tests/Unit/Cawg/IcaEndToEndTest.php` / group SPEC-095 | `src/Cawg/DidJwk.php`, `src/Cawg/IcaCredentialCheck.php` |
| AC4 (amendment 8)    | `tests/Unit/Cawg/IcaDidWebFileTest.php` / group SPEC-095 | `TrustSettings::withDidDocuments()`, `src/Verifier/Verifier.php`, `bin/make-ica-variants.php` |
| AC5 (amendments 3 and 8) | `tests/Unit/Cawg/IcaSignatureTest.php`, `tests/Unit/Cawg/IcaDidWebFileTest.php` / group SPEC-095 | `src/Cawg/IcaCredentialCheck.php` |
| AC6 (amendments 2, 3, 4 and 6; every code of the list, each made once; the `c2pa-rs` images carry `signer_payload.mismatch` beside their own code, amendment 2) | `tests/Unit/Cawg/IcaCredentialTest.php`, `tests/Unit/Cawg/IcaSignatureTest.php`, `tests/Unit/Cawg/IcaTrustTest.php`, `tests/Unit/Cawg/IcaEndToEndTest.php` / group SPEC-095 | `src/Cawg/IcaCredentialCheck.php`, `src/Verifier/Verifier.php` |
| AC7 (amendments 1, 12, 18 and 20) | `tests/Unit/Cawg/IdentityEnvelopeTest.php` / group SPEC-095 (since step 621) | `src/Cawg/IdentityEnvelopeCheck.php`, `src/Cawg/IdentityAssertion.php`, `src/Verifier/Verifier.php` |
| AC8 (amendments 5, 10, 13, 14, 17, 19 and 21) | `tests/Unit/Cawg/IdentityRefusalTest.php`, `tests/Unit/Cawg/IcaTimeStampTest.php`, `tests/Unit/Cawg/IcaRevocationTest.php` / group SPEC-095 | `src/Verifier/Verifier.php` |
| AC9 (amendments 3, 7 and 8: a did:jwk key, a given did:web document, the bound refused in the settings) | `tests/Unit/Cawg/IcaSignatureTest.php`, `tests/Unit/Cawg/IcaDidWebTest.php`, `tests/Unit/Cawg/IcaDidWebFileTest.php` / group SPEC-095 | `src/Cawg/DidJwk.php`, `src/Cawg/DidWebDocument.php`, `SignatureVerifier::verifyWith()` |
| AC10 (amendment 2; the DID document's bound is AC9's) | `tests/Unit/Cawg/IcaCredentialTest.php` / group SPEC-095 | `IcaCredentialCheck::MAX_*` |
| AC11 (amendments 6, 23, 24) | `tests/Unit/Cawg/IcaEndToEndTest.php`, `tests/Unit/Cawg/IdentityIngredientFailureTest.php`, `tests/Unit/Cawg/IdentityIngredientTimeStampTest.php` / group SPEC-095 | `IcaCredentialCheck::check()` (`$manifestFailed`), `src/Verifier/Verifier.php` |
| AC12 (amendment 9)   | `tests/Unit/Cawg/CawgVersionTest.php` / group SPEC-095 | `src/Cawg/IdentityEnvelopeCheck.php`, `src/Verifier/Verifier.php` |
| AC13 (amendment 9)   | `tests/Unit/Cawg/CawgVersionTest.php` / group SPEC-095 | `src/Cawg/` |
| AC14 (amendment 10)  | `tests/Unit/Cawg/IcaCredentialTest.php`, `tests/Unit/Cawg/IcaEndToEndTest.php` / group SPEC-095 | `bin/make-ica-variants.php` |
| AC15 (amendment 11)  | `tests/Unit/Cawg/IcaCredentialTest.php`, `tests/Unit/Cawg/IcaEndToEndTest.php` / group SPEC-095 | `IcaCredentialCheck::check()`, `src/Verifier/Verifier.php`, `bin/make-ica-variants.php` |
| AC16 (amendment 13)  | `tests/Unit/Cawg/IcaTimeStampTest.php`, `tests/Unit/Cawg/IcaTrustTest.php` / group SPEC-095 | `IcaCredentialCheck::timeStamp()`, `IcaCredentialCheck::check()`, `src/Verifier/Verifier.php`, `bin/make-ica-variants.php` |
| AC17 (amendment 14)  | `tests/Unit/Cawg/IcaRevocationTest.php`, `tests/Unit/Cawg/IcaTrustTest.php` / group SPEC-095 | `IcaCredentialCheck::revocation()`, `IcaCredentialCheck::check()`, `bin/make-ica-variants.php` |
| AC18 (amendment 15)  | `tests/Unit/Cawg/IcaStatusListTest.php` / group SPEC-095 | `src/Cawg/BitstringStatusList.php`, `IcaCredentialCheck::revocation()`, `IcaCredentialCheck::check()` |
| AC19 (amendment 16)  | `tests/Unit/Cawg/IcaStatusFileTest.php`, `tests/Unit/Cawg/IcaStatusListTest.php` / group SPEC-095 | `TrustSettings::withStatusLists()`, `src/Cli/Command.php`, `src/Verifier/Verifier.php`, `BitstringStatusList::status()`, `bin/make-ica-variants.php` |
| AC20 (amendment 17)  | `tests/Unit/Cawg/IcaIdentityReferenceTest.php` / group SPEC-095 | `src/Cawg/IdentityEnvelopeCheck.php`, `bin/make-ica-variants.php` |
| AC21 (amendment 19)  | `tests/Unit/Cawg/IcaIngredientReferenceTest.php`, `tests/Unit/Cawg/X509TrustTest.php` / group SPEC-095 | `src/Cawg/IdentityEnvelopeCheck.php`, `src/Verifier/Verifier.php`, `bin/make-ica-variants.php` |
| AC22 (amendment 20)  | `tests/Unit/Cawg/IcaHardBindingTest.php` / group SPEC-095 | `src/Cawg/IdentityEnvelopeCheck.php`, `src/Manifest/UpdateManifestCheck.php`, `src/Verifier/Verifier.php`, `src/Report/StatusCode.php`, `bin/make-ica-variants.php` |
| AC23 (amendment 21)  | `tests/Unit/Cawg/IdentityRefusalTest.php` / group SPEC-095 | `src/Cawg/IdentityEnvelopeCheck.php`, `src/Verifier/Verifier.php`, `src/Report/StatusCode.php` |
| AC6 (amendments 45, 46) | `tests/Unit/Cawg/IcaXmlDateTimeTest.php`, `tests/Unit/Cawg/IcaCredentialTest.php` / group SPEC-095 | `IcaCredentialCheck::xmlDateTime()` |
