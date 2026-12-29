# SPEC-097: Who signed — the content of a CAWG identity assertion in the report

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-28                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

A CAWG identity assertion names an actor and binds them to the manifest
(CAWG Identity Assertion 1.4, pinned by SPEC-095 amendment 9). This verifier
validates both of its credentials in full: the identity claims aggregation
credential (SPEC-095) and an X.509 certificate (SPEC-096). The report says
whether an identity holds (`cawg.ica.credential_valid`,
`cawg.identity.well-formed`, `cawg.identity.trusted` or a failure). It does
not say whose identity it is.

Today the report renders the assertion as it renders any other: its CBOR,
decoded as is (SPEC-007). For an identity that is `signer_payload` and the
raw `signature` bytes in base64, so the name, the user name at a service,
the service that checked it and the role are in the report only as opaque
bytes. A WordPress site can show "verified creator", but not who.

CAWG 1.4 does not require a validator to show the content. §8.1.5.4 says the
validator MAY annotate the entries of `verifiedIdentities`, and RECOMMENDS an
out-of-band signal of which entry is not accepted; the latter is in place
(the failure names `verifiedIdentities[i]`, SPEC-095 amendment 2). This spec
is about use, and about the report meaning the same as `c2patool`'s
(the project's verdict rule extends to its shape where the reader library
compares accessors, SPEC-019 AC2 of the sister repository).

What `c2patool` 0.29.1 shows (measured, step 659):

- For `cawg.identity_claims_aggregation` it replaces the assertion's `data`
  with the verifiable credential, decoded from the COSE_Sign1 payload:
  `@context`, `c2paAsset`, `issuer`, `type`, `validFrom`, `verifiedIdentities`
  and whatever else the credential holds (`tests/Fixtures/c2patool/ica/
  ica-ed25519.png--ica-listed--0.29.1.json`).
- For `cawg.x509.cose` it replaces `data` with `signature_info` (`alg`,
  `cert_serial_number`, `common_name`, `issuer` of the identity's own leaf
  certificate, as for a claim signature) and `signer_payload` (`x509/
  x509-es256.png--x509-cawg--0.29.1.json`).
- It does so for an identity that fails too (`ica-ed25519-pixel.png`); that
  it fails shows only in the status codes.

What goes wrong without it: the verifier checks an identity thoroughly and
then cannot say whose it is; a caller who wants the name has to decode the
COSE and the credential again, without the bounds and checks of SPEC-095.

## Scope

**In scope**

- The JSON report (`VerificationReport::toArray()`, `toJson()`, the CLI's
  output, SPEC-019): the `data` of an identity assertion in `c2patool`'s
  shape, for both `sig_type`s, in every manifest the report lists.
- A typed view for PHP callers: `VerificationReport::identities()`, one
  read-only object per identity assertion, with a state that says whether
  its content may be shown as checked.

**Out of scope** (each needs its own spec before it may be built)

- crJSON (SPEC-075): its shape for an identity is the conformance
  programme's, not `c2patool`'s.
- Any text or HTML rendering, in this repository or downstream (the
  WordPress plugin, the demo).
- Other CAWG assertions (training and data mining, metadata).
- Fetching anything: a `did:web` document or a status list is still only
  what the caller gives (SPEC-095 amendments 7 and 16).

## Behavior

- **AC1 — an identity claims aggregation credential, shown as `c2patool`
  shows it**
  - Given `tests/Fixtures/ica/ica-ed25519.png` and `ica-es256.jpg`
  - When the report is made under `ica-listed.settings.json`
  - Then the `data` of `cawg.identity` is the verifiable credential, the JSON
    object of the COSE_Sign1 payload as decoded (its members, in its order,
    its values as JSON gives them), and nothing else
  - And (amendment 1) where `c2patool` 0.29.1 shows the credential, its
    content equals ours once ours is put in `c2pa-rs`'s form (the first
    `credentialSubject`'s members lifted beside the others, keys sorted,
    hashes as byte values); `ica-es256.jpg`, which `c2patool` shows raw, is
    shown here

- **AC2 — an X.509 identity, shown as `c2patool` shows it**
  - Given `tests/Fixtures/x509/x509-es256.png` and `x509-ed25519.png`
  - When the report is made under `x509-cawg.settings.json`
  - Then the `data` of `cawg.identity` is `signature_info` (`alg`, `issuer`,
    `common_name`, `cert_serial_number` of the identity's own leaf, rendered
    as SPEC-015 renders a claim's) and `signer_payload` (as SPEC-007 renders
    CBOR), and nothing else; both equal `c2patool` 0.29.1's

- **AC3 — an identity that fails is shown too, its failure beside it**
  - Given `ica-ed25519-pixel.png`, `ica-ed25519-credential-signature.png`
    and `x509-es256-signature.png`
  - When the report is made
  - Then `data` has the shape of AC1 (as signed, amendment 1) or AC2, and the
    failure codes are on the assertion as today; the content says nothing
    about validity, the codes do

- **AC4 — what cannot be read stays as it is** *(error path)*
  - Given an identity assertion that is not the map of §5.2
    (`malformed_cbor.jpg`), an unknown `sig_type` (`invalid_sig_type.jpg`),
    and an ICA whose `signature` is not a COSE_Sign1, has no attached
    payload, a payload that is not one JSON object, or one over
    `IcaCredentialCheck::MAX_CREDENTIAL_BYTES`; an X.509 identity whose
    `x5chain` leaf cannot be read
  - When the report is made
  - Then its `data` is rendered as today (SPEC-007), nothing invented or
    half-filled, and the report does not fail

- **AC5 — `identities()`: who signed, and whether that is checked**
  - Given the files of AC1–AC3, and `ica-two.png` (two identities) and
    `ica-update-ingredient.png` (an identity in an ingredient's manifest)
  - When `identities()` is called
  - Then one `IdentityReport` per identity assertion, in the order of the
    manifests and their assertions, each with: the manifest label, the
    assertion label, the `sig_type`, the roles; for an ICA the issuer's DID,
    `validFrom`, `validUntil` and each verified identity (`type`, `name`,
    `username`, `address`, `uri`, `verifiedAt`, `method`, `provider.id`,
    `provider.name`, each null where absent); for X.509 the leaf's
    `common_name`, `issuer` and `cert_serial_number`
  - And a `state` of `Trusted`, `Valid` or `Invalid`:
    - ICA: `Trusted` with `cawg.ica.credential_valid` and no failure on the
      assertion; `Valid` when the only failure is `cawg.ica.untrusted_issuer`
      (SPEC-095 amendment 4); else `Invalid`;
    - X.509: `Trusted` with `cawg.identity.trusted`; `Valid` with
      `cawg.identity.well-formed` and no failure; else `Invalid`;
    - `Invalid` too wherever `credential_valid` is withheld because the
      C2PA manifest failed (§9.4.6, SPEC-095 AC11 and amendment 6)

- **AC6 — no identity, or none readable** *(error path)*
  - Given a file without an identity assertion, one without a manifest, and
    the files of AC4
  - When `identities()` is called
  - Then an empty list for the first two; for AC4's an `IdentityReport` with
    state `Invalid` and every content field null or empty, never content
    taken from bytes that were not read

## References

- Specification: CAWG Identity Assertion 1.4 §5.2, §8.1.2 (the credential,
  its verified identities), §8.1.5.4, §8.2 (X.509); C2PA 2.4 §14 (the
  certificate fields).
- Oracle: `c2patool` 0.29.1 (the version pinned since step 637), its
  answers already in `tests/Fixtures/c2patool/ica/` and
  `tests/Fixtures/c2patool/x509/`; regenerated by
  `bin/make-ica-variants.php` and `bin/make-x509-identity-variants.php`.
- Measured (step 659): `c2patool`'s `data` for an ICA is the credential, for
  X.509 `signature_info` plus `signer_payload`, also for a failing identity.
- Reasoned: that an identity's content without a state misleads a caller
  that shows only the name (hence AC5's `state`); that the JSON report may
  show it without one, as the status codes sit beside it.

## API sketch

```php
namespace Provemark\C2paVerifier\Verifier;

final readonly class IdentityReport
{
    public function __construct(
        public string $manifest,          // the manifest label
        public string $label,             // cawg.identity, cawg.identity__1, …
        public string $sigType,
        public ValidationState $state,    // Trusted | Valid | Invalid (AC5)
        /** @var list<string> */
        public array $roles,
        public ?string $issuer,           // ICA: the issuer's DID; X.509: the leaf's issuer (O)
        public ?string $commonName,       // X.509 only
        public ?string $serialNumber,     // X.509 only, decimal
        public ?string $validFrom,        // ICA only, as written
        public ?string $validUntil,       // ICA only, as written
        /** @var list<VerifiedIdentity> */
        public array $verifiedIdentities, // ICA only
    ) {}
}

final readonly class VerifiedIdentity
{
    public function __construct(
        public ?string $type, public ?string $name, public ?string $username,
        public ?string $address, public ?string $uri, public ?string $verifiedAt,
        public ?string $method, public ?string $providerId, public ?string $providerName,
    ) {}
}

// VerificationReport
/** @return list<IdentityReport> */
public function identities(): array;
```

## Open questions

1. **The hashes in `c2paAsset`** (non-blocker). The credential holds each
   referenced hash as base64 text; `c2patool` shows an array of byte values,
   because `c2pa-rs` parses the credential into its own types first.
   Proposal: show the credential as signed, the base64 text, and record the
   difference in `docs/comparison.md`. Turning text into numbers would be a
   rendering of our own, and the bytes it shows were not signed in that form.
   *Status 2026-12-28:* settled by amendment 1: the credential as signed, decided by Maurice.

2. **Key order of the X.509 `data`** (non-blocker). `c2patool` sorts
   `signature_info`'s keys (`alg`, `cert_serial_number`, `common_name`,
   `issuer`); this verifier's manifest `signature_info` keeps SPEC-015's
   order (`alg`, `issuer`, `common_name`, `cert_serial_number`). Proposal:
   SPEC-015's order, for one shape in one report; JSON objects are
   unordered, and the comparison is by member.
   *Status 2026-12-28:* as proposed, decided by Maurice with the spec's approval.

3. **Identities in ingredient manifests** (non-blocker). Proposal: in the
   JSON wherever the manifest is listed (as today), and in `identities()`
   for every manifest the report validates them in (the active one and
   those its ingredients reach, as SPEC-021 amendment 8), each with its
   manifest label.
   *Status 2026-12-28:* as proposed, decided by Maurice with the spec's approval.

4. **The contract** (non-blocker). Two new classes and one method; the
   count goes up by their public members (about 23). It is one more
   reason for the 0.14 minor, which is already a minor.
   *Status 2026-12-28:* as proposed, decided by Maurice with the spec's approval.

5. **The reader library** (non-blocker). Its SPEC-019 AC2 equivalence test
   compares accessors with the service's report; the identity `data` moves
   towards the service's (`c2pa-rs` writes the same shape). Checked when
   the library takes 0.14, not here.
   *Status 2026-12-28:* as proposed, decided by Maurice with the spec's approval.

## Amendments

1. **2026-12-28, step 661, measured: `c2patool` shows its own reading, not
   the credential** (AC1, AC3, Q1; decided by Maurice van Loon, 2026-12-28,
   "ja, toon de credential zoals ondertekend en bouw 661").
   - **Measured:** `c2pa-rs` 0.92.1 parses the credential into its own
     types (`IdentityClaimsAggregationVc`, `ica_credential.rs`) and writes
     those out again: the first `credentialSubject`'s members
     (`verifiedIdentities`, `c2paAsset`) lifted beside `@context`, `type`,
     `issuer`, `validFrom`, `credentialStatus`; keys sorted; hashes as byte
     values; members its types do not know left out. Where that parse
     fails, `c2patool` shows the raw bytes (`ica-es256.jpg`, an ES256
     `did:jwk` credential that is valid here; `ica-empty-role.png` the
     other way round). Over the run-time ICA files, ours put in that form
     equals `c2patool`'s in 18; the rest differ in members `c2pa-rs` drops,
     or where one of the two does not show the credential.
   - **Decided:** the credential as its issuer signed it, its
     `credentialSubject` kept, in its order, its hashes in the base64 it
     holds, every member kept. That is the content itself, not a reading of
     it; rebuilding `c2pa-rs`'s types would drop what an issuer adds. The
     difference is recorded in `docs/comparison.md`.
   - AC1's "equal to `c2patool`'s but for the hashes" is replaced by the
     comparison in `c2pa-rs`'s form above; Q1 is settled with it.

2. **2026-12-28, step 662, measured: `c2patool` does not show a failing
   X.509 identity** (AC3; a correction of fact, the behaviour unchanged).
   `c2patool` 0.29.1 shows `signature_info` with `signer_payload` only where
   the identity's own signature verifies: `x509-es256-signature.png` (a bit
   of the signature flipped) and `x509-es256-payload.png` (`signer_payload`
   changed after signing) it shows raw; `x509-es256-pixel.png` (the
   identity sound, the content changed) it shows. AC3 already asks that a
   failing identity be shown, its failure in the codes beside it, as for an
   ICA (amendment 1); its words "as in `c2patool`" do not hold for X.509
   and are read as "as AC2 describes". The certificate shown is the one the
   identity carries in its `x5chain`; whether its signature holds is in the
   codes (`cawg.x509.signature.mismatch`). The difference is recorded in
   `docs/comparison.md`.

3. **2026-12-28, step 663, reasoned: AC5's states read with SPEC-096
   Q1, and what "the order" and "content" are** (AC5, AC6; no new
   decision, each follows one taken).
   - **X.509 `Valid`.** AC5 says `Valid` "with `cawg.identity.well-formed`
     and no failure". SPEC-096 Q1 (decided 2026-12-24) makes a certificate
     without a chain to a `"cawg"` anchor a failure,
     `cawg.x509.credential.untrusted`, beside `well-formed`, with the file's
     state `Valid`. Read literally, AC5 would call that identity `Invalid`
     where the file is `Valid`. It is read as the ICA rule is written:
     `Valid` with `well-formed` when the only failure is
     `cawg.x509.credential.untrusted`.
   - **The C2PA validation.** An identity is `Invalid` wherever the C2PA
     validation failed before any CAWG code (§9.4.6, the flag the checks
     already take), also when its own codes show only an untrusted issuer
     (`ica-ed25519-pixel.png` without settings: `cawg.ica.untrusted_issuer`
     alone, the content changed). The verifier, which holds that flag,
     builds the list; the report carries it.
   - **The order.** The order the identities are checked in: the active
     manifest's first, then those of each manifest the ingredient graph
     reaches, each in the order of its assertions. An identity in a
     manifest nothing reaches is not checked and not listed.
   - **Content (AC6).** `manifest`, `label` and `sigType` say which
     assertion it is; `sigType` is the one the envelope names where the
     envelope parses, else empty. Every other field (roles, issuer, names,
     dates, verified identities) is filled only for a credential this
     verifier reads (an ICA or X.509 one, as AC1 and AC2 show it), else
     null or empty.

4. **2026-12-28, step 670, a credential no report can encode** (AC1;
   review finding 3, a crash; on Maurice van Loon's word, 2026-12-28, "doe
   F2 tm F6"). A number past a float's range (`1e400`) is valid JSON (RFC
   8259 §6 sets no range) and decodes to `INF`, which `json_encode`
   refuses: `toJson()` threw, and the CLI ended with exit code 2 on such a
   file. Such a credential is now shown as the assertion holds it, its
   bytes, as one that does not decode; `identities()` then names no
   issuer or verified identities for it. Its verdict is unchanged. A CBOR
   float was already safe (SPEC-007: `Infinity` as text).

## Build order (proposed, each its own step)

1. AC1, AC3 (ICA part), AC4 (ICA part): the JSON for an ICA.
2. AC2, AC3 (X.509 part), AC4 (X.509 part): the JSON for X.509.
3. AC5, AC6: `identities()`.
4. Closing: `implemented`, Traceability, README, comparison.

5. **2026-12-29, step 693, the dates of a data model 1.1 credential**
   (the second review after step 681, P2; on Maurice van Loon's word,
   2026-12-28). A credential of the W3C VC data model 1.1 names its dates
   `issuanceDate` and `expirationDate`, where 2.0 says `validFrom` and
   `validUntil`; the check reads each model's own names (SPEC-095), but
   `IdentityReport::$validFrom` and `$validUntil` read only the 2.0 names,
   so a 1.1 credential showed none. They now follow the model as the check
   does, by the first `@context`; a 2.0 credential's `issuanceDate` is not
   shown. The verdict is unchanged. Over the corpus nothing moves: no
   identity in it is of data model 1.1.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 (am. 1)          | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC1 (amendment 1): the credential is shown as signed…", "…an ES256 credential that c2patool shows raw…", "…members keep its order…", "…every identity is shown, an instance label and one in an ingredient's manifest…" / `SPEC-097` | `src/Cawg/IcaCredentialCheck.php` `shownCredential()`; `src/Verifier/VerificationReport.php` `withIdentities()` |
| AC2                  | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC2: an X.509 identity is shown as signature_info and signer_payload…", "…the identity's own leaf, not the claim signer's", "…the manifest around it is as rendered before" / `SPEC-097` | `src/Verifier/SignatureInfo.php`; `VerificationReport::withIdentities()` |
| AC3 (am. 2)          | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC3: an identity that fails is shown too…", "AC3 (amendment 2): an X.509 identity that fails is shown too…", "AC3: an X.509 identity on changed content is shown…" / `SPEC-097` | as AC1, AC2 |
| AC4                  | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC4: an identity that is not the map of §5.2…", "AC4: a signature that is not a COSE_Sign1…", "AC4: a JSON object as payload is shown…", "AC4: an X.509 identity is not an identity claims aggregation credential…", "AC4: an X.509 signature that is not a COSE_Sign1…", "AC4: an identity claims aggregation credential is not shown as X.509", "AC4: a sound X.509 signature under another sig_type…" / `SPEC-097` | `IcaCredentialCheck::shownCredential()`; `SignatureInfo::ofIdentity()` |
| AC5 (am. 3)          | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC5: an identity claims aggregation credential's state…", "AC5 (amendment 3): an X.509 identity's state…", "AC5: every identity, in the order checked…", "AC5: … content: issuer, dates, each verified identity", "AC5: an X.509 identity's content…", "AC5: a verified identity's members that are not text…", "AC5: the state rests on the outcome code…"; `tests/Unit/ApiSurfaceTest.php` (304) / `SPEC-097` | `src/Verifier/IdentityReport.php`, `src/Verifier/VerifiedIdentity.php`, `src/Verifier/IdentityReports.php`, `VerificationReport::identities()`, `Verifier::verify()` |
| AC6 (am. 3)          | `tests/Unit/Verifier/IdentityReportTest.php` :: "AC6: no identity, and no manifest, give an empty list", "AC6 (amendment 3): an identity not read is listed Invalid…" / `SPEC-097` | `IdentityReports::of()` |
