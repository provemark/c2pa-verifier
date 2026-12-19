# SPEC-015: The certificate profile — is the leaf a C2PA signing certificate? `signingCredential.invalid` / `.expired`, `signature_info`

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-09-21                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

SPEC-014 makes a leaf `Trusted` when its chain reaches an anchor. It
asks nothing of the leaf itself. C2PA 2.4 §14.5 does: a signing
certificate must be X.509 v3, an end-entity, within its validity at the
time of signing, signed with an allowed algorithm, carrying a key of an
allowed type and size, with a KeyUsage that permits signing and an
ExtendedKeyUsage from the accepted list — and without `anyExtendedKeyUsage`
or a meaningless combination. Step 33 measured what c2patool does with
twelve certificates that break exactly one of those rules: nine are
`signingCredential.invalid`, one `signingCredential.expired`, and three
`Trusted` — among them a leaf whose KeyUsage is `nonRepudiation` alone,
which c2pa-rs accepts in place of `digitalSignature` (its
`certificate_profile.rs`, read to the end). Maurice decided, as for the
EKU list in ADR-0003, to mirror c2pa-rs there ("optie a").

This spec is the profile as criteria, on what `ext-openssl` reports —
`openssl_x509_parse()` and `openssl_pkey_get_details()`, measured on
every variant in step 33 — plus the `signature_info` block c2patool
prints per manifest, which the sister library's `signer()` reads. With
it, M5's "done when" is measurable: verdicts equal to c2patool's with
and without the trust file; the test certificate without a trust file →
`signingCredential.untrusted`.

## Scope

**In scope**

- `Trust\Certificate` grows (SPEC-014's class, no amendment needed: it
  is this spec's to extend): `version` (X.509, 1-based: OpenSSL's
  `version` + 1), `validFrom` / `validTo` (epoch), `signatureAlgorithm`
  (OpenSSL's long name, e.g. `ecdsa-with-SHA256`, `rsassaPss`),
  `keyType` (`EC` / `RSA` / `Ed25519` / other), `keyBits`, `curve`
  (OpenSSL's name, `prime256v1` / `secp384r1` / `secp521r1` / …),
  `extendedKeyUsage` as a list of **OIDs** (OpenSSL's long names mapped
  through a table for the eight it names — E-mail Protection, Time
  Stamping, OCSP Signing, Code Signing, TLS Web Server/Client
  Authentication, Any Extended Key Usage, Document Signing — and a
  dotted string taken as an OID; absent → `null`), `keyUsage` as a list
  of OpenSSL's names (absent → `null`), `hasAuthorityKeyIdentifier`,
  `hasSubjectKeyIdentifier`, `organization` (subject O), `serialDecimal`
  (from `serialNumberHex`, a base-16 → base-10 conversion on strings —
  no `gmp`, no `bcmath`).
- `Trust\CertificateProfileCheck::check(Manifest $manifest, ?TrustSettings $settings = null, ?int $at = null): list<ValidationStatus>`,
  url the signature box's, on the **leaf** of the x5chain; `$at` the
  epoch to judge validity at — `null` = now (M6 will pass the
  timestamp). One `signingCredential.invalid` status **per fault found**,
  each naming the fault (c2patool stops at the first; the reader here
  gets them all; the codes compare as a set); validity is its own code.
  The rules, in this order, every one measured in step 33 unless noted:
  1. **End-entity**: basicConstraints `CA:TRUE` → `.invalid`
     (`ca-as-leaf`).
  2. **Version 3** (`v1`-style certificates → `.invalid`; reasoned:
     step 33's intended v1 came out v3, see Open questions).
  3. **Validity**: `$at` before `validFrom` or after `validTo` →
     `signingCredential.expired`, explanation naming both dates and the
     time used and that no timestamp was consulted (`expired`).
  4. **Signature algorithm** one of `sha256WithRSAEncryption`,
     `sha384WithRSAEncryption`, `sha512WithRSAEncryption` (the last two
     added by amendment 3), `ecdsa-with-SHA256`, `ecdsa-with-SHA384`,
     `ecdsa-with-SHA512`, `ED25519`, `rsassaPss` (c2pa-rs's list; OpenSSL's names, the PSS
     parameters left to OpenSSL when it verified the link); else
     `.invalid` (reasoned; no variant — OpenSSL will not sign with an
     algorithm outside its own).
  5. **Key**: EC on `prime256v1` / `secp384r1` / `secp521r1`; RSA ≥ 2048
     bits; Ed25519; else `.invalid` (`rsa-1024`, `curve-secp256k1` —
     both already refused by SPEC-009 at the signature; this check
     names the certificate's fault as well).
  6. **KeyUsage** present, and `Digital Signature` or `Non Repudiation`
     or `Certificate Sign` among its names; `Digital Signature` together
     with `Certificate Sign` on an end-entity → `.invalid`; absent →
     `.invalid` (c2pa-rs's rule verbatim, Maurice's option a:
     `no-digital-signature` is *not* a fault; `v1`'s missing KU is).
  7. **ExtendedKeyUsage** present (absent on an end-entity → `.invalid`,
     `no-eku`); `anyExtendedKeyUsage` → `.invalid` (`eku-any`); at least
     one OID on the accepted list → else `.invalid` (`eku-outside-list`);
     the accepted list = emailProtection `1.3.6.1.5.5.7.3.4`,
     documentSigning `…3.36`, timeStamping `…3.8`, OCSPSigning `…3.9`,
     MS C2PA Signing `1.3.6.1.4.1.311.76.59.1.9`, C2PA Signing
     `1.3.6.1.4.1.62558.2.1` (c2pa-rs's `valid_eku_oids.cfg`), plus
     `TrustSettings::$trustConfig` — additive, never narrowing (ADR-0003
     item 4); the combinations c2pa-rs refuses → `.invalid`: OCSPSigning
     with timeStamping, or either of them with any of emailProtection,
     codeSigning, serverAuth, clientAuth or an OID outside those
     (`eku-mixed`).
  8. **AuthorityKeyIdentifier** present → else `.invalid` (c2pa-rs's
     `aki_good`; reasoned — every variant carries one, OpenSSL 3 adds
     it; a hand-built parse array proves the rule in the test).
- `Verifier`: `CertificateProfileCheck` runs **always**, right after
  `ClaimSignatureCheck` and before `ChainCheck`, with or without settings
  and whatever `verify_trust` says — measured in step 34a: c2patool
  reports `signingCredential.expired` / `.invalid` on `expired.png` and
  `no-eku.png` with no settings at all and with `verify_trust: false`
  (amendment 1). The profile is a property of the signature's
  certificate, not of the operator's trust. `checksPerformed` gains
  `certificate`. With settings, the EKU list is the built-in six plus
  `trust_config`; without, the built-in six.
- **`signature_info`** in `VerificationReport::toArray()`, per manifest,
  as c2patool prints it: `{alg: "Es256"|"Es384"|"Es512"|"Ps256"|"Ps384"|"Ps512"|"Ed25519", issuer: <leaf O>, common_name: <leaf CN>, cert_serial_number: <decimal>}` —
  read from the active manifest's leaf whether or not a trust check ran
  (c2patool prints it without settings too; `png.json` of step 14).
  When the chain cannot be read, the block is absent. The sister
  library's `signer()` must read it.
- `StatusCode` gains `signingCredential.expired` (failure), verbatim;
  `signingCredential.invalid` already exists (SPEC-010).

**Out of scope** (each needs its own spec before it may be built)

- **Unknown critical extensions** (c2pa-rs's `handled_all_critical`):
  `ext-openssl` does not expose an extension's criticality. A leaf with
  an unknown critical extension is `.invalid` there and passes here —
  the one place M5 accepts more than the oracle, named as a risk;
  closed when M6's ASN.1 reader exists (ADR-0003 item 5).
- The signing *time* from the timestamp — M6 passes `$at`; until then
  *now*, and the explanation says so.
- The profile of the *intermediates* and of the TSA certificate (M6).
- OCSP / CRL, the C2PA Trust List, the CAWG identity assertion's
  certificates.
- `mandatory_ekus` (c2pa-rs's unset-by-default "must have one of
  these") — a later spec if an operator asks.

## Behavior

Acceptance criteria as Given/When/Then. Each is individually testable and will be
covered by a Pest test tagged `->group('SPEC-015')`. At least one criterion MUST
be an error / malformed-input path. Unknown input is an error, never an
assumption: this project fails closed.

The oracle is `tests/Fixtures/c2patool/profile/*.json` (step 33, c2patool
0.27.22 with `tests/Fixtures/profile/throw-away-root.settings.json`) and
the `trusted/` and step-14 JSONs for `signature_info`. Two measurements
are still to be taken before the tests (Open questions).

- **AC1 — the control: `good` and `eku-c2pa` pass the profile, and the four fixtures with the full settings stay `Trusted`**
  - Given `profile/good.png` and `profile/eku-c2pa.png` with the
    throw-away settings, and the four fixtures with `trust/full.settings.json`
  - When verified
  - Then no status has a code starting `signingCredential.invalid` or
    `.expired`, `signingCredential.trusted` is present, `state` is
    `Trusted` — equal to the oracle's for each; and `eku-c2pa`'s leaf
    has `extendedKeyUsage` `['1.3.6.1.4.1.62558.2.1']` as the OID list

- **AC2 — one departure, one `signingCredential.invalid`, the state `Invalid`, as c2patool**
  - Given `profile/{ca-as-leaf, eku-outside-list, eku-any, eku-mixed, no-eku, v1, rsa-1024, curve-secp256k1}.png` with the throw-away settings
  - When verified
  - Then each has at least one `signingCredential.invalid` whose
    explanation names the departure (`CA`, `Code Signing`, `any`,
    `Time Stamping`, `no ExtendedKeyUsage`, `no KeyUsage`, `1024`,
    `secp256k1` respectively), no `signingCredential.trusted` though the
    chain is intact (amendment 12), `state` `Invalid`; and the oracle's
    `validation_status` codes are `['signingCredential.invalid']` for
    each, its state `Invalid`

- **AC3 — expired: its own code, and the time used is named**
  - Given `profile/expired.png` with the throw-away settings, verified
    at now and, through `CertificateProfileCheck::check(…, at: <2024-06-01>)`,
    at a time inside its validity
  - When checked
  - Then at now: `signingCredential.expired` whose explanation carries
    `2024-01-01`, `2025-01-01`, the time used and the words "no
    timestamp"; `state` `Invalid`; the oracle's codes
    `['signingCredential.expired']`. At 2024-06-01: no `.expired`

- **AC4 — KeyUsage as c2pa-rs keeps it** *(decision: option a)*
  - Given `profile/no-digital-signature.png` (KU `Non Repudiation` only)
    with the throw-away settings, and hand-built `Certificate` cases:
    KU `Digital Signature, Certificate Sign` on `CA:FALSE`; KU absent
  - When checked
  - Then the variant passes the profile and is `Trusted`, equal to the
    oracle (`no-digital-signature.json`); the two hand-built cases give
    `signingCredential.invalid` naming `Certificate Sign` and `no
    KeyUsage`

- **AC5 — the EKU list is the built-in six plus `trust_config`, never fewer** *(ADR-0003 item 4)*
  - Given `profile/eku-outside-list.png` (Code Signing) with (a) the
    throw-away settings and (b) the same settings whose `trust_config`
    adds `1.3.6.1.5.5.7.3.3` (codeSigning), and `fixture-signed.png`
    with `trust/anchors-wrong-eku.settings.json` (`trust_config` =
    documentSigning only; the leaf has emailProtection)
  - When verified
  - Then (a) `.invalid`, (b) no `.invalid` and `Trusted`, and the PNG
    under the narrowed config `Trusted` — equal to
    `trusted/png-anchors-wrong-eku.json`

- **AC6 — the rules the variants cannot show, on hand-built parse data** *(required: error / malformed input)*
  - Given `Certificate` cases built from a parse array (a seam the
    implementation provides for tests): version 1; signature algorithm
    `sha1WithRSAEncryption`; an EC key on `brainpoolP256r1`; no
    AuthorityKeyIdentifier; EKU `OCSP Signing` + `Time Stamping`
  - When checked
  - Then each gives `signingCredential.invalid` naming the rule (`v1`,
    `sha1WithRSAEncryption`, `brainpoolP256r1`, `AuthorityKeyIdentifier`,
    `OCSP Signing`); none escapes as an exception

- **AC7 — `signature_info` is c2patool's**
  - Given the four fixtures verified *without* settings, and `profile/good.png`
    with the throw-away settings
  - When `toArray()` runs
  - Then `manifests.<active>.signature_info` equals the oracle's block
    for that file (`c2patool/{jpg,png,webp,adobe-20220124-C}.json`,
    `c2patool/profile/good.json`): `alg` `Es256` (Adobe: `Ps256`),
    `issuer` the leaf's O (`C2PA Test Signing Cert`; for `good`: `C2PA
    Verifier throw-away hierarchy`), `common_name`, and
    `cert_serial_number` as the decimal string — the PNG's
    `640229841392226413189608867977836244731148734950` from hex
    `7024E6247605F1D65F1B477551D4FAFCB5ED91E6`; and the sister parser's
    `signer()` returns a `SignerInfo` with those values

- **AC8 — the profile is checked always; the two checks are independent**
  - Given `profile/expired.png` verified (a) with settings whose anchor
    is the *EC test root* (not the throw-away one), (b) with no settings,
    (c) with `trust/verify-off.settings.json`; and `profile/no-eku.png`
    with no settings
  - When verified
  - Then (a) and (b) give both `signingCredential.untrusted` and
    `signingCredential.expired`, (c) gives `.expired` alone, `no-eku`
    without settings gives `.invalid` and `.untrusted`; every state
    `Invalid`; `checksPerformed` holds `certificate` in all four and
    `trust` only in (a); and c2patool's recorded codes are the same
    (`profile/expired-wrong-anchor.json`, `expired-no-settings.json`,
    `expired-verify-off.json`, `no-eku-no-settings.json` — step 34a)

- **AC9 — M5's "done when": with and without the trust file, the verdicts are c2patool's**
  - Given the four fixtures, verified without settings, with
    `trust/full.settings.json`, and with `trust/verify-off.settings.json`
  - When compared with `c2patool/{name}.json`, `c2patool/trusted/{name}.json`
    and `trusted/png-verify-off.json`
  - Then `validation_state` equals in all cases (`Valid` /
    `Trusted` / `Valid`), the credential codes equal (`untrusted` /
    `trusted` / none), and the test certificate without a trust file
    gives `signingCredential.untrusted` — the brief's M5 line, measured

- **AC10 — the codes are verbatim, and the drift alarm grows**
  - Given `StatusCode::cases()`, and SPEC-013's corpus with the full
    settings and the twelve profile variants with the throw-away
    settings
  - When read and verified
  - Then the enum has twenty-four cases, `signingCredential.expired`
    character for character and a failure; for the 22 + 12 files the
    state equals the oracle's and the credential-code set equals the
    oracle's — no normalisation needed for `signingCredential.*`; the
    subset rule of SPEC-013 AC10 holds for the rest

- **AC11 — a certificate serial of up to 256 octets reads as `c2patool` reads it; a longer one is a bound** *(amendment 6; limits)*
  - Given `integer-bound/serial-200.jpg`, `serial-256.jpg` and
    `serial-257.jpg`, signed by `c2patool` 0.28.0 with leaves of a
    throw-away hierarchy whose serial numbers have 200, 256 and 257
    octets, verified with `root.settings.json`
  - When the Verifier runs
  - Then the first two are `Trusted` with `cert_serial_number` equal to
    `c2patool`'s. The third is `Invalid` with `signingCredential.invalid`
    naming the bound, where both `c2patool` versions say `Trusted`: a
    resource bound, recorded in `docs/comparison.md`.

- **AC12 — a serial number is a positive integer** *(amendment 7; stricter than the oracle: both `c2patool` versions and OpenSSL say `Trusted`)*
  - Given the trust matrix's probes (SPEC-061 amendment 2): a leaf with
    serial `-0x0FDB19DB89FA0E`, a leaf with serial `0`, an intermediate
    with serial `-0x0FDB19DB89FA0F`, and the control
  - When the Verifier runs under each probe's settings, with every PHP
    notice turned into a failure
  - Then the two leaves are `Invalid` with `signingCredential.invalid`
    naming the serial (`-4463028754577934`, `0`); the intermediate's chain
    is `signingCredential.untrusted` naming it, the file `Valid`; the
    control stays `Trusted`; and `Bytes::hexToDecimal('-0FDB19DB89FA0E')`
    is `-4463028754577934`, without a notice

- **AC13 — a leaf signed with RSASSA-PSS names SHA-256, SHA-384 or SHA-512, MGF1 over the same hash, and one algorithm** *(amendment 8; oracle: `c2pa-rs` 0.91.1 `certificate_profile.rs`, both `c2patool` versions measured in step 304)*
  - Given the trust matrix's PSS probes (SPEC-061 amendment 3), in which an
    RSA intermediate signs the leaf with the named parameters
  - When the Verifier runs under each probe's settings
  - Then PSS SHA-256/SHA-256, SHA-384/SHA-384, and SHA-256 with a 20-byte
    salt stay `Trusted`. SHA-224 is `Invalid` with `signingCredential.invalid`
    naming "RSASSA-PSS over SHA-224". An MGF1 over SHA-384 or over the
    default SHA-1 with a SHA-256 PSS hash is `Invalid`, naming "MGF1 over
    …, not over the PSS hash SHA-256". A leaf whose outer
    `signatureAlgorithm` was changed after signing is `Invalid`, naming the
    difference from tbsCertificate's `signature` (RFC 5280 §4.1.1.2)

- **AC14 — a signer certificate carries no unique IDs** *(amendment 9; oracle: both `c2patool` versions measured in step 310)*
  - Given the trust matrix's probes (SPEC-061 amendment 4): a leaf with an
    `issuerUniqueID`, a leaf with a `subjectUniqueID`, an intermediate with
    a `subjectUniqueID`, and the control
  - When the Verifier runs under each probe's settings
  - Then the two leaves are `Invalid` with `signingCredential.invalid`
    naming the field. The intermediate and the control stay `Trusted`, as
    in `c2patool`

## References

- Specification: C2PA 2.4 §14.5 (the certificate profile: v3,
  end-entity, validity, algorithms, keys, KU, EKU), §14.4.1 (the EKU
  list), §15.7 / §15.2.2 (`signingCredential.invalid`, `.expired`,
  verbatim). Read 2026-09-21 (step 30).
- Oracle: c2patool 0.27.22 on the twelve step-33 variants
  (`tests/Fixtures/c2patool/profile/`), on the fixtures with and without
  settings (steps 14, 30, 31); c2pa-rs `main` `58eac79`
  `sdk/src/crypto/cose/certificate_profile.rs:37–520` (the rules, in
  order: not CA, v3, validity at timestamp else now, signature
  algorithm list, PSS parameters, EC curves, RSA ≥ 2048, EKU rules, KU
  rules, AKI/SKI, unknown critical extensions) and
  `valid_eku_oids.cfg`; `openssl_x509_parse()` /
  `openssl_pkey_get_details()` on every variant (step 33: the names
  OpenSSL 3.6 prints — `E-mail Protection`, `Any Extended Key Usage`, a
  dotted OID for the C2PA one, `Digital Signature, Non Repudiation`,
  `CA:TRUE`, `version` 2 for v3, `serialNumberHex`).
- Reasoned: rules 2, 4 and 8 rest on c2pa-rs's code and hand-built
  data, not on a re-signed file (Open questions); the OpenSSL-name →
  OID table for EKUs; the hex → decimal serial.
- Divergences, kept: none intended on the twelve variants. Accepted
  more than the oracle: unknown critical extensions (Out of scope).

## API sketch

```php
// namespace Provemark\C2paVerifier\Trust;

final readonly class Certificate
{
    // SPEC-014's fields, plus:
    public int $version;                     // X.509 version, 1-based
    public int $validFrom;                   // epoch
    public int $validTo;
    public string $signatureAlgorithm;       // OpenSSL's long name
    public string $keyType;                  // EC | RSA | Ed25519 | other
    public int $keyBits;
    public ?string $curve;
    /** @var list<string>|null */ public ?array $extendedKeyUsage;   // OIDs
    /** @var list<string>|null */ public ?array $keyUsage;           // OpenSSL's names
    public bool $hasAuthorityKeyIdentifier;
    public bool $hasSubjectKeyIdentifier;
    public ?string $organization;
    public string $serialDecimal;

    /** @param array<string, mixed> $parsed  @param array<string, mixed> $key  a seam for tests: what openssl_x509_parse() and openssl_pkey_get_details() would give */
    public static function fromParsed(string $der, array $parsed, array $key): self;
}

final readonly class CertificateProfileCheck
{
    /** The built-in EKU list (c2pa-rs valid_eku_oids.cfg); trust_config adds. */
    public const BUILT_IN_EKUS = ['1.3.6.1.5.5.7.3.4', '1.3.6.1.5.5.7.3.36', '1.3.6.1.5.5.7.3.8', '1.3.6.1.5.5.7.3.9', '1.3.6.1.4.1.311.76.59.1.9', '1.3.6.1.4.1.62558.2.1'];

    /** @return list<ValidationStatus>  $at: epoch to judge validity at; null = now */
    public function check(Manifest $manifest, ?TrustSettings $settings = null, ?int $at = null): array;
}

// namespace Provemark\C2paVerifier\Report;
enum StatusCode: string { /* … */ case SigningCredentialExpired = 'signingCredential.expired'; }

// namespace Provemark\C2paVerifier\Verifier;
// VerificationReport::toArray(): manifests.<label>.signature_info = {alg, issuer, common_name, cert_serial_number}
```

## Open questions

- Measured in step 34a (amendment 1): c2patool runs the profile check
  without settings and with `verify_trust: false`; `expired.png` with
  the EC test root as anchor gives `.expired` and `.untrusted` together.
  *Status 2026-10-08 (step 279):* answered in its own text (measured, amendment 1).
- Non-blocker: the `v1` variant of step 33 is *not* v1 — OpenSSL 3's
  `x509 -req -CA` adds SKI/AKI and so v3 — it stands as the "no KU, no
  EKU" variant (which is why c2patool refused it) and is documented as
  such; the version rule is tested on hand-built data (AC6).
  *Status 2026-10-08 (step 279):* about a verdict, fail closed: documentation of a variant; the version rule is tested (AC6).
- Non-blocker: OpenSSL's EKU long names could differ between OpenSSL
  versions (CI runs 8.3/8.4/8.5 on one distribution); the table is
  checked against the eight names measured, and an unknown name that is
  not a dotted OID is `.invalid` with the name in the message — fail
  closed, and visible.
  *Status 2026-10-08 (step 279):* about a verdict, fail closed: an unknown name is `.invalid`.

## Amendments

1. **2026-09-21, step 34a, before the tests (per the Open question)** *(confirmed by Maurice van Loon, 2026-09-22)* —
   the profile check runs always, after the signature check, whatever
   the settings: c2patool 0.27.22 reports `signingCredential.expired` on
   `expired.png` and `.invalid` on `no-eku.png` with no settings and
   with `verify_trust: false` (`tests/Fixtures/c2patool/profile/
   expired-no-settings.json`, `expired-verify-off.json`,
   `no-eku-no-settings.json`). The Verifier bullet, the `check()`
   signature (settings optional), `checksPerformed` (`certificate`) and
   AC8 changed accordingly.
2. **2026-09-21, step 35, at implementation** — (a) AC7 compares the
   four fields `alg`, `issuer`, `common_name`, `cert_serial_number`;
   c2patool's block also carries `time` when the manifest has a
   timestamp (the Adobe file: `2023-01-24T14:48:56+00:00`), which is
   M6's field. (b) AC8's `trust` entry: with SPEC-014 amendment 1 the
   trust check runs without settings too (no anchors → `untrusted`), so
   `trust` is in `checksPerformed` for (a), (b) and the `no-eku` case,
   and absent only for `verify_trust: false`. (c) An RSASSA-PSS key
   reports type −1 to `openssl_pkey_get_details()`; `Certificate`
   recognises it as RSA by the SPKI algorithm OID (1.2.840.113549.1.1.10)
   in the public key's DER — a byte search, not ASN.1 parsing; without
   it the Adobe fixture's leaf was `.invalid` ("key of type other"). No
   criterion's outcome changed.
3. **2026-09-21, step 37, found by the Truepic test files** *(confirmed by Maurice van Loon, 2026-09-22)* — rule 4's list lacked `sha384WithRSAEncryption` and `sha512WithRSAEncryption`; c2pa-rs's `certificate_profile.rs:181–188` has both (my step-30 reading stopped at the first line of the condition), and the three `truepic-20230212-*.jpg` leaves are signed with SHA-384/RSA — `signingCredential.invalid` here, a clean profile at c2patool. Both added; AC6's test gains the Truepic leaf as a positive case. No other criterion changed.
4. **2026-09-22, step 42b, with SPEC-017** *(confirmed by Maurice van Loon, 2026-09-22)* — (a) `check()` and `checkLeaf()` take the epoch a trusted timestamp supplies (`$at`) and a `$reason`; the `.expired` explanation ends "checked at now (no timestamp)", "checked at now (the timestamp's TSA is not trusted)", "checked at now (the timestamp did not validate)" or "checked at the timestamp's time (from the trusted timestamp)" — the M6 placeholder text is gone. (b) `checkLeaf()` takes `?array $ekus`: non-null replaces the accepted EKU list (built-in + `trust_config`) — a TSA is judged with `timeStamping` alone. (c) AC7 compares the whole `signature_info` block again, `time` included (amendment 2's exclusion lifted). (d) AC10's enum count is 30. No rule of the profile changed.

5. **2026-09-22, step 59, found by the coverage matrix on PHP 8.3** — the
   key's kind is read from the SubjectPublicKeyInfo's algorithm OID where
   PHP's own key type does not say it. Before PHP 8.4 an Ed25519 key has
   no `ed25519` details and `openssl_pkey_get_details()` reports type
   "other", so `Certificate::keyFacts()` fell through and the profile
   said `signingCredential.invalid` ("key of type other") — **every
   Ed25519-signed file was `Invalid` on PHP 8.3 and `Trusted` on 8.4 and
   8.5**, a verdict that depended on the runtime. The RSASSA-PSS OID was
   already read this way; Ed25519 (1.3.101.112) joins it. No criterion of
   this spec changed — §14.5 has always allowed Ed25519 — and the bug
   could not be seen before the matrix, because no fixture carried an
   Ed25519 signature. Test: AC11 in
   `tests/Unit/Trust/CertificateProfileCheckTest.php`.
   Confirmed by Maurice van Loon, 2026-09-22 (step 68).


6. **2026-09-25, step 154, with SPEC-016 amendment 5** *(confirmed by Maurice van Loon, 2026-09-25)* —
   `serialDecimal` goes through the same conversion and the same bound.
   A certificate from an `x5chain` or from a timestamp token's
   `certificates` is converted when it is read, before any signature is
   checked, so a long serial was the same denial of service without a
   key. RFC 5280 §4.1.2.2 forbids serials over 20 octets, but both
   `c2patool` versions accept a 200-octet serial as `Trusted`. The bound
   is therefore set at 256 octets rather than 20 or 64, and a 257-octet
   serial is `signingCredential.invalid` here where `c2patool` reads it:
   a stated difference, like the 16 MiB store bound of SPEC-024. No real
   file comes near it (at most 20 octets, measured over the fixtures and
   the 78 current-writer files). Decided by Maurice van Loon: 256 with
   the faster conversion. New criterion AC11.

7. **2026-10-09, steps 299–302, found by fuzzing ISOBMFF** *(confirmed by Maurice van Loon, 2026-10-09, choice A)* —
   RFC 5280 §4.1.2.2: the serial number "MUST be a positive integer".
   OpenSSL writes a negative one as `-0F…`. `Bytes::hexToDecimal()` did
   not know the sign: a PHP deprecation, and `cert_serial_number` without
   its minus. Worse, `Der::integer()` refuses a negative INTEGER, so a
   stapled OCSP response about such a certificate could not be read and
   was skipped: a revoked certificate with a negative serial stayed
   `Trusted` (measured in step 301 at `OcspCheck`'s seam). Both `c2patool`
   versions and OpenSSL accept negative and zero serials (`Trusted`).

   Maurice van Loon chose to refuse them rather than read them signed.
   The conversion keeps a leading minus sign. A leaf whose serial is not
   positive is a profile fault (`signingCredential.invalid`; for a version
   2 claim's TSA leaf, also through SPEC-017 amendment 8). Any other
   certificate of a path that reached an anchor with such a serial makes
   the chain untrusted (`ChainCheck::pathFault()`, beside SPEC-048 and
   SPEC-049). The revocation gap closes with it. A leaf that cannot carry
   a usable serial is no longer trusted at all. New AC12; the three probes
   join SPEC-061's stricter list.

   **Weight A: three probes move from `Trusted` to `Invalid` or `Valid`;
   stricter than both `c2patool` versions.**

8. **2026-10-09, steps 303–305, found by fuzzing with trust settings** *(confirmed by Maurice van Loon, 2026-10-09: refuse in both open cases)* —
   The profile allowed `rsassaPss` by name and refused a weak PSS hash,
   but did not read the rest of the parameters. Measured in step 304, with
   certificates issued that way: a leaf signed with RSASSA-PSS over SHA-224,
   or with an MGF1 hash other than the PSS hash, was `Trusted` here and
   `Invalid` (`signingCredential.invalid`) in both `c2patool` versions. A
   leaf whose outer `signatureAlgorithm` was changed after signing was
   `Valid` here and `Invalid` there. `c2pa-rs` 0.91.1 reads the outer
   algorithm's parameters and requires a hash of SHA-256, SHA-384 or
   SHA-512 and the same hash for MGF1.

   Now `CertificateExtensions` also reads the MGF1 hash (SHA-1 when
   absent, RFC 4055 §3.1) and whether the outer algorithm is byte-equal to
   tbsCertificate's `signature`. `algorithmFaults()` names each fault, and
   `checkLeaf()` reports it as `signingCredential.invalid`. For a version 2
   claim's TSA leaf this happens too, through SPEC-017 amendment 8.

   Two cases are stricter than `c2patool`, by Maurice van Loon's choice.
   (a) A SHA-256 PSS hash with the default MGF1 (SHA-1) is refused. `c2pa-rs`
   means to refuse it, but cannot parse the defaulted field and logs no
   status, so it says `Trusted`. (b) A difference between the two copies
   of the algorithm is refused for any algorithm, as RFC 5280 §4.1.1.2 and
   OpenSSL require. `c2pa-rs` does not compare them. New AC13; the probes
   join SPEC-061 (amendment 3).

   **Weight A: four probes move from `Trusted` or `Valid` to `Invalid`, as
   in `c2patool`; one more is stricter than it.**

9. **2026-10-09, steps 309–311, found by reading C2PA 2.4 §14.5.1.1** *(confirmed by Maurice van Loon, 2026-10-09)* —
   §14.5.1.1 says the optional `issuerUniqueID` and `subjectUniqueID`
   fields of the tbsCertificate (RFC 5280 §4.1.2.8) shall not be present.
   `c2pa-rs` 0.91.1 refuses them on the end-entity certificate ("certificate
   issuer/subject unique ids are not allowed"). This verifier did not look
   at them. Measured in step 310: a leaf with either field was `Trusted`
   here and `Invalid` in both `c2patool` versions.

   `CertificateExtensions` now records which of the two fields the
   tbsCertificate carries, and `checkLeaf()` reports each as
   `signingCredential.invalid`. For a version 2 claim's TSA leaf this
   happens too, through SPEC-017 amendment 8. Certificates above the leaf
   are left as `c2patool` leaves them (candidate C4 in
   `docs/reading-c2pa-2.4.md`). New AC14; the probes join SPEC-061
   (amendment 4).

   **Weight A: two probes move from `Trusted` to `Invalid`, as in
   `c2patool`.**

10. **2026-10-09, steps 309, 324 and 326, decided by Maurice van Loon (candidate C6)** *(confirmed by Maurice van Loon, 2026-10-09)* —
    AC4 followed `c2pa-rs` (option a): a signer's KeyUsage with
    `Non Repudiation` alone passed. C2PA 2.4 §14.5.1.1: *"Certificates used
    to sign C2PA manifests shall assert the digitalSignature bit."* Measured
    in step 324 with the rule switched on in a scratch copy, over the
    corpus under every settings file: only `profile/no-digital-signature.png`
    changes its verdict (`Trusted` → `Invalid`); no real file moves.
    `CertificateProfileCheck::checkLeaf()` now requires `Digital Signature`
    of a manifest signer (`signingCredential.invalid`). A TSA is not a
    manifest signer: `TimestampCheck` passes `manifestSigner: false` and
    keeps the old rule (Digital Signature or Non Repudiation).

    - **AC4 (changed):** `profile/no-digital-signature.png` is `Invalid`
      with one `signingCredential.invalid` naming Digital Signature; both
      `c2patool` versions say `Trusted`, a named difference. The same leaf
      checked as a TSA's has no KeyUsage fault. AC10's equality with the
      oracle leaves this variant out.

    **Weight A: stricter than `c2patool` on purpose, by the
    specification's own rule.**

11. **2026-10-25, step 421, approved by Maurice van Loon ("akkoord, amendement voor alleen de ondertekenaar")** —
    C2PA 2.4 §14.5.1.1 lists `id-Ed25519` as a certificate signature
    algorithm by RFC 8410 §3, which says *"For all of the OIDs, the
    parameters MUST be absent."* `c2pa` 0.91.3 (`c2pa-rs` PR 2785, in
    `c2patool` 0.28.3) refuses an end-entity certificate whose Ed25519
    `signatureAlgorithm` or `subjectPublicKeyInfo` carries parameters.
    Measured in step 421 on four probes (`bin/make-ed25519-params-variants.php`,
    an Ed25519 root, intermediate and signer): a signer certificate
    signed with `id-Ed25519` and a NULL parameter was `Trusted` here and in
    0.28.2, `Invalid` in 0.28.3. A signer key with the parameter was
    already `Invalid` here (OpenSSL cannot read it) and in both versions.
    An intermediate signed with the parameter is `Trusted` in both
    versions and stays so here: the letter says *"All certificates"*, but
    a parameter in a certificate above the signer prevents no wrong
    `Valid` (ADR-0005).

    `CertificateExtensions` records whether the outer signatureAlgorithm
    is `id-Ed25519` with parameters (the two copies are compared already,
    amendment 8), and `checkLeaf()` reports it as `signingCredential.invalid`
    for the manifest signer. A TSA's leaf is not checked for it: no probe
    measured what `c2pa-rs` does there.

    - **AC15 (new) — a signer certificate signed with `id-Ed25519` carries
      no parameters.** Given the probes under
      `tests/Fixtures/profile-ed25519/` with their settings and without:
      `leaf-signature-params` is `Invalid` with `signingCredential.invalid`
      naming `id-Ed25519 with parameters`, as `c2patool` 0.28.3;
      `control` and `intermediate-signature-params` are `Trusted`, as
      0.28.3; `leaf-spki-params` is `Invalid`, as 0.28.3.

    **Weight A: one new probe moves from `Trusted` to `Invalid`, as in
    `c2patool` 0.28.3. Nothing in the corpus moves.**

12. **2026-11-23, step 557, with SPEC-014 amendment 11** *(approved by
    Maurice van Loon, 2026-11-23, with that amendment)* — a profile fault
    now takes `signingCredential.trusted` away, as `c2pa` 0.92.0 does.
    AC2's *"still `signingCredential.trusted` as a success"* becomes *"no
    `signingCredential.trusted`"*. AC10 compares the signer codes with
    answers recorded before 0.29.0, so it applies the same rule to them:
    beside a profile fault or a revocation, the recorded `trusted` is left
    out, and beside `expired` it becomes `untrusted` (SPEC-014 amendment 12,
    step 558). The `eku-any` answer of 0.29.0 under the throw-away root shows the
    rule directly (`c2patool/profile/eku-any--0.29.0.json`).

    Weight C: criteria follow another spec's amendment; no rule of the
    profile changed.

13. **2026-12-19, step 624, found on a real certificate** *(approved by
    Maurice van Loon, 2026-12-19: "ja, laat hem die pas afkeuren")* — a
    signing certificate that is not a CA and carries a `pathLenConstraint`
    is `signingCredential.invalid`. C2PA 2.5 §13.5.1.1 has Basic
    Constraints "follow RFC 5280, section 4.2.1.9", which allows the path
    length only beside `cA` and `keyCertSign`, and §14 has a validator
    reject a certificate that does not comply with the profile, with
    `signingCredential.invalid`. Up to now the path length was read on a CA
    only, so such a leaf was `Trusted` under an anchor.

    Found on VPRO's published signing certificate (`CA:FALSE, pathlen:0`,
    issued under "VPRO Root CA (Test)"); OpenSSL's `-x509_strict` refuses it
    ("Path length invalid for non-CA cert"). `c2pa` refuses such a chain in
    its OpenSSL chain check, which sets `X509_STRICT` on purpose
    (`certificate_trust/openssl.rs`), and reports `signingCredential.untrusted`
    with the state `Valid`; its native chain check and its profile check do
    not look at it. This verifier follows the specification's code, as it
    does for the other `X509_STRICT`-only refusals (SPEC-061 amendment 8):
    stricter than `c2patool` in the state (`Invalid` here, `Valid` there).

    `Certificate::$declaredPathLen` holds the path length as written, on any
    certificate; `$pathLen` stays the CA's limit (null on a non-CA). The
    check sits in `checkLeaf()`, so it holds for a time-stamp signer too.
    Test: `LeafPathLenTest` (three tests); the trust matrix's new probe
    `leaf-pathlen` (SPEC-061 amendment 10).

    Weight A: one new probe moves from `Trusted` to `Invalid`. Nothing in
    the corpus moves.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC1: the control: good and eku-c2pa pass the profile, and the four fixtures with the full settings stay Trusted / SPEC-015 | src/Trust/CertificateProfileCheck.php :: check(), checkLeaf(); src/Trust/Certificate.php :: $extendedKeyUsage (ekuOids); src/Verifier/Verifier.php :: check() (`certificate`) |
| AC2 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC2: one departure, one signingCredential.invalid, the state Invalid, as c2patool / SPEC-015 | src/Trust/CertificateProfileCheck.php :: checkLeaf(), keyFaults(), ekuFaults() |
| AC3 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC3: expired: its own code, and the time used is named / SPEC-015 | src/Trust/CertificateProfileCheck.php :: checkLeaf() (rule 3, $at); src/Report/StatusCode.php :: SigningCredentialExpired |
| AC4 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC4: KeyUsage as c2pa-rs keeps it / SPEC-015 | src/Trust/CertificateProfileCheck.php :: checkLeaf() (rule 6); src/Trust/Certificate.php :: $keyUsage, fromParsed() |
| AC5 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC5: the EKU list is the built-in six plus trust_config, never fewer / SPEC-015 | src/Trust/CertificateProfileCheck.php :: BUILT_IN_EKUS, ekuFaults() |
| AC6 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC6: the rules the variants cannot show, on hand-built parse data / SPEC-015 | src/Trust/Certificate.php :: fromParsed(), $version, $signatureAlgorithm, $curve, $hasAuthorityKeyIdentifier; src/Trust/CertificateProfileCheck.php :: checkLeaf() (rules 2, 4, 5, 7, 8) |
| AC7 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC7: signature_info is c2patool's / SPEC-015 | src/Verifier/Verifier.php :: signatureInfo(); src/Verifier/VerificationReport.php :: $signatureInfo, toArray(); src/Trust/Certificate.php :: $organization, $serialDecimal, hexToDecimal() |
| AC8 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC8: the profile is checked always; the two checks are independent / SPEC-015 | src/Verifier/Verifier.php :: check() (certificate always; trust without settings → no anchors) |
| AC9 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC9: M5's "done when": with and without the trust file, the verdicts are c2patool's / SPEC-015 | src/Verifier/Verifier.php :: check(); src/Trust/ChainCheck.php; src/Trust/CertificateProfileCheck.php |
| AC11 (amendment 5) | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC11: an Ed25519 signer is recognised on every PHP, from the SPKI algorithm OID / SPEC-015 | src/Trust/Certificate.php :: keyFacts() (the SPKI algorithm OID) |
| AC10 | tests/Unit/Trust/CertificateProfileCheckTest.php :: AC10: the codes are verbatim, and the drift alarm grows / SPEC-015 | src/Report/StatusCode.php :: SigningCredentialExpired; tests/Pest.php :: SPEC013_CORPUS |
| AC11 | tests/Unit/Asn1/IntegerBoundTest.php :: AC11 / SPEC-015 | src/Trust/Certificate.php (the serial bound); bin/make-integer-bound-variants.php; docs/comparison.md |
| AC1 (amendment 13) | tests/Unit/Trust/LeafPathLenTest.php :: AC1 (amendment 13) (three tests) / SPEC-015; tests/Unit/Trust/TrustMatrixTest.php :: SPEC061_STRICTER / SPEC-061 | src/Trust/Certificate.php :: \$declaredPathLen, \$pathLen; src/Trust/CertificateProfileCheck.php :: checkLeaf() |
| AC12 (amendment 7) | tests/Unit/Trust/SerialNumberTest.php :: AC12 (four tests) / SPEC-015; tests/Unit/Trust/TrustMatrixTest.php :: SPEC061_STRICTER / SPEC-061 | src/Support/Bytes.php :: hexToDecimal(), decimalOctets(); src/Trust/Certificate.php :: \$serialPositive; src/Trust/CertificateProfileCheck.php :: checkLeaf(); src/Trust/ChainCheck.php :: pathFault() |
| AC13 (amendment 8) | tests/Unit/Trust/PssParametersTest.php :: AC13 (four tests) / SPEC-015; tests/Unit/Trust/TrustMatrixTest.php :: SPEC061_STRICTER / SPEC-061 | src/Trust/CertificateExtensions.php :: fromDer() (\$pssMgf1HashOid, \$algorithmMatchesTbs), algorithmFaults(); src/Trust/CertificateProfileCheck.php :: checkLeaf() |
| AC14 (amendment 9) | tests/Unit/Trust/UniqueIdTest.php :: AC14 (two tests) / SPEC-015; tests/Unit/Trust/TrustMatrixTest.php / SPEC-061 | src/Trust/CertificateExtensions.php :: fromDer() (\$uniqueIds); src/Trust/CertificateProfileCheck.php :: checkLeaf() |
| AC15 (amendment 11) | tests/Unit/Trust/Ed25519ParametersTest.php :: AC15 (two tests) / SPEC-015 | src/Trust/CertificateExtensions.php :: fromDer() ($ed25519Parameters); src/Trust/CertificateProfileCheck.php :: checkLeaf(); bin/make-ed25519-params-variants.php |
