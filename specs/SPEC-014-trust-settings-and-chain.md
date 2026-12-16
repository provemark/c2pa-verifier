# SPEC-014: Trust — the settings read, the allowed list, the chain walk to an anchor; `Trusted`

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

After SPEC-013 the verifier says `Valid` when the mathematics hold: the
claim is signed by the key in the leaf certificate, and the assertions
and the asset are what that signer saw. It says nothing about *who* that
signer is. A self-signed certificate made a minute ago passes every
check so far. C2PA 2.4 §14.4.1 gives the validator the two lists that
turn "a signer" into "a signer I trust": trust anchors (roots and, by
c2pa-rs's `PARTIAL_CHAIN`, intermediates) that the leaf's chain must
reach, and an allowed list of end-entity certificates accepted outright.
§15.7 names the outcome: `signingCredential.trusted` or `.untrusted`, and
c2patool's `validation_state` becomes `Trusted` — the third state, and
the one a consumer actually wants.

Step 30 measured all of it: the two test hierarchies with identical
names, the fixtures' chains without their root, c2patool under nine
settings, c2pa-rs's trust code line by line, and `ext-openssl`'s reach.
ADR-0003 decided the shape: an own chain walk on `openssl_x509_verify`,
the allowed list first, no files, no `phpseclib`. This spec is that
decision as criteria. The certificate *profile* (§14.5 — is the leaf a
C2PA signing certificate at all?) is SPEC-015; this spec asks only
"does the chain reach an anchor?".

## Scope

**In scope**

- `Trust\TrustSettings` — the shared settings format, read from JSON or
  built in code, every value *contents*, never a path:
  `trust.trust_anchors` (PEM, zero or more certificates),
  `trust.allowed_list` (PEM), `trust.trust_config` (the EKU list; read
  here, used by SPEC-015), `verify.verify_trust` (bool, default true).
  `fromJson(string)`, `fromArray(array)`, and named constructors for
  tests. Every PEM block is decoded to DER once; a block that does not
  decode, a non-boolean `verify_trust`, an unknown top-level key, a
  value of the wrong type → `TrustException` (a `TrustSettings` is
  either whole or absent). Bounded: at most `maxCertificates` (default
  256) per list.
- `Trust\Certificate` — one DER certificate with what the walk needs:
  `der`, `sha256`, `subject` and `issuer` as `openssl_x509_parse()` gives
  them (the whole array, compared as a whole), `publicKey` (an
  `OpenSSLAsymmetricKey`), `isCa` (basicConstraints), plus
  `signedBy(Certificate $issuer): bool` = `openssl_x509_verify() === 1`.
  A DER `openssl_x509_read()` refuses → `TrustException`.
- `Trust\ChainCheck::check(Manifest $manifest, TrustSettings $settings): list<ValidationStatus>`,
  the same shape as the other checks, url the signature box's:
  1. `verify_trust` false → `[]` (no code at all; measured:
     `png-verify-off.json`).
  2. The chain from `CoseSign1::fromBytes(signatureBytes())->chain`, leaf
     first (SPEC-008 bounded it at 16). A `CoseException` → its status,
     as `ClaimSignatureCheck` does.
  3. **Allowed list**: the leaf's SHA-256 among the allowed list's →
     `signingCredential.trusted`, explanation naming the list ("found in
     the allowed list") — no chain walked (c2pa-rs: `EndEntity`).
  4. **Anchors**: the walk, from the leaf, at most `chain length`
     steps: the current certificate is *trusted* when its DER equals an
     anchor's, or when it is `signedBy()` an anchor (an intermediate on
     the anchor list, or the root supplied by the validator — the EC
     fixtures' case). Otherwise the next certificate in `x5chain` must
     have `subject === current.issuer` and `current.signedBy(next)`;
     then it becomes current. The chain exhausted, a name that does not
     match, or a link that does not verify → `signingCredential.untrusted`
     with the reason (which link, which names) — never a guess at a
     certificate the chain did not carry. No anchors and no allowed hit
     → `signingCredential.untrusted` ("no trust anchors configured").
  5. The explanation of `.trusted` names the anchor's subject CN and
     the depth; of `.untrusted`, the step that failed.
- `Report\ValidationState` gains `Trusted`, and
  `ValidationResult::fromStatuses()` gains the rule, measured on
  c2patool in steps 14 and 30: **`Trusted`** = at least one
  `signingCredential.trusted` success and no failure; **`Valid`** = at
  least one success and every failure, if any, is
  `signingCredential.untrusted` (c2patool: `untrusted` is a failure and
  the state stays `Valid`, `png.json` of step 14); **`Invalid`**
  otherwise, the empty report included. `validation_status` is omitted
  from `toArray()` when empty (SPEC-013 amendment 3; measured: every
  `Trusted` JSON of step 30 lacks the key).
- `StatusCode` gains `signingCredential.trusted` (success) and
  `signingCredential.untrusted` (failure), verbatim.
- **SPEC-013 amendment 3**: `Verifier::verify($stream, ?TrustSettings
  $trust = null)`: with settings, `ChainCheck` runs after the signature
  check and `checksPerformed` gains `trust`; without, nothing changes
  (the report is what it was, and `checksPerformed` says so).
  `VerificationReport::toArray()` omits `validation_status` when empty.
- Deptrac: `Trust` may see `Cose` (the chain) and `Support`.

**Out of scope** (each needs its own spec before it may be built)

- The certificate profile (§14.5): version, validity, algorithms, key
  sizes, EKU (with the list `trust_config` adds to, ADR-0003 item 4),
  KU — `signingCredential.invalid` / `.expired` — SPEC-015. Until then a
  chain of otherwise unsuitable certificates that reaches an anchor is
  `Trusted` here; SPEC-015 is the spec that makes `Trusted` mean what
  §14 means, and M5's "done when" is measured when both are in.
- The signing *time*: the walk and (in SPEC-015) the validity are
  judged at *now* until M6 supplies the timestamp; the report says so
  in the explanation.
- `signature_info` (alg, issuer, CN, serial) in the report — SPEC-015,
  which reads the leaf's fields anyway.
- Revocation (OCSP, CRL), the C2PA Trust List itself (fetched from the
  network — never in the verification path; an operator supplies it as
  `trust_anchors` contents), ingredient manifests' signers (M7).
- Trust settings from a *path*: the caller reads the file. As SPEC-013:
  no I/O this verifier was not handed.

## Behavior

Acceptance criteria as Given/When/Then. Each is individually testable and will be
covered by a Pest test tagged `->group('SPEC-014')`. At least one criterion MUST
be an error / malformed-input path. Unknown input is an error, never an
assumption: this project fails closed.

The oracle is `tests/Fixtures/c2patool/trusted/*.json` (step 30, c2patool
0.27.22 under `tests/Fixtures/trust/*.settings.json`), and — ADR-0003's
second oracle — `openssl_x509_checkpurpose()` with the same anchors
written to a temporary file in the test. Three variants are made and
measured in the tests-first step (Open questions).

- **AC1 — the four fixtures with the full settings: `Trusted`, and the words are c2patool's** *(the first `Trusted`)*
  - Given `fixture-signed.{jpg,png,webp}` and
    `public-testfiles/adobe-20220124-C.jpg`, and
    `TrustSettings::fromJson(tests/Fixtures/trust/full.settings.json)`
  - When `Verifier::verify($stream, $settings)` runs
  - Then `checksPerformed` is `['signature', 'trust', 'hashedUris',
    'dataHash']`, the statuses hold exactly one `signingCredential.trusted`
    with url `self#jumbf=/c2pa/<label>/c2pa.signature` — equal to the
    entry under `success` in `trusted/{jpg,png,webp,adobe-20220124-C}.json`
    — and no failure; `state` is `Trusted`, equal to the oracle's
    `validation_state`; `toArray()` has no `validation_status` key, as
    the oracle; and the sister parser's `isTrusted()` is true

- **AC2 — the wrong root: `untrusted`, and the state is `Valid`, not `Invalid`** *(c2patool's nuance, measured)*
  - Given the PNG with `rsa-root-only.settings.json` and the Adobe JPEG
    with `ec-root-only.settings.json`
  - When verified
  - Then each has exactly one failure, `signingCredential.untrusted`
    with the signature url, whose explanation names the link that found
    no anchor (the intermediate's subject CN for the PNG, the root's for
    the Adobe file); `state` is **`Valid`**, equal to
    `trusted/png-untrusted-rsa-root-only.json` and
    `trusted/adobe-untrusted-ec-root-only.json`; `validation_status`
    holds that one entry; the sister parser's `isTrusted()` is false and
    `validationState()` `Valid`

- **AC3 — the allowed list: trusted without a chain**
  - Given the PNG with `allowed-only.settings.json` (no anchors) and,
    in code, `TrustSettings` with the allowed list *and* an anchor set
    that does not reach the PNG (the RSA root)
  - When checked
  - Then both give `signingCredential.trusted` whose explanation says
    the leaf was found in the allowed list (the oracle:
    `trusted/png-allowed-only.json`, "EndEntity"); the second proves the
    allowed list wins before the anchors are tried

- **AC4 — the walk needs the intermediate the chain carries, and an intermediate may be the anchor**
  - Given the new `binding/x5chain-leaf-only.png` (the PNG store with
    the intermediate removed from `x5chain`, which sits in the
    *protected* header — measured: labels `[1, 33]` — so the signature
    breaks with it) with the full settings, and the untouched PNG with
    the new `intermediate-anchor.settings.json` (anchors = the EC
    intermediate alone; `PARTIAL_CHAIN`: an intermediate on the anchor
    list ends the walk)
  - When checked
  - Then the first gives `signingCredential.untrusted` whose explanation
    says the chain ends at `C2PA Signer`, issued by `Intermediate CA`,
    which the chain does not carry and no anchor signs — next to the
    `claimSignature.mismatch` the edit causes, both measured on c2patool
    in the tests-first step; the second gives `signingCredential.trusted`
    at depth 1 with `Intermediate CA` named as the anchor

- **AC5 — no trust by name** *(the brief's rule, measured on the two hierarchies)*
  - Given the PNG (EC chain) with `rsa-root-only.settings.json` — an
    anchor whose subject is *byte for byte* the EC root's subject
    (`C=US, ST=CA, L=Somewhere, O=C2PA Test Root CA, OU=FOR TESTING_ONLY,
    CN=Root CA`) but whose key is RSA-PSS
  - When checked
  - Then `signingCredential.untrusted`: the intermediate's issuer name
    matches the anchor's subject and `signedBy()` is false — the
    explanation says the name matched and the signature did not

- **AC6 — `verify_trust` off: no credential code at all**
  - Given the PNG with `verify-off.settings.json`
  - When verified
  - Then no status has a code starting `signingCredential`,
    `checksPerformed` is `['signature', 'hashedUris', 'dataHash']`
    (`trust` absent — nothing was checked), `state` `Valid`, equal to
    `trusted/png-verify-off.json`; and the same call with no settings at
    all gives the same report

- **AC7 — the settings are whole or absent** *(required: error / malformed input)*
  - Given `full.settings.json` with (a) a PEM block whose base64 is
    truncated, (b) `verify_trust: "yes"`, (c) an extra top-level key
    `trusts`, (d) `trust_anchors` as a list instead of a string, (e) 257
    certificates in `allowed_list` with `maxCertificates` 256, and (f)
    a `trust_anchors` PEM whose block holds a private key
  - When `TrustSettings::fromJson()` runs
  - Then each throws `TrustException` naming the field and the fault;
    no partial settings object exists; (f)'s message does not echo the
    key material

- **AC8 — the second oracle: OpenSSL agrees with the walk**
  - Given the four fixtures, the anchors of `full.settings.json` written
    to a temporary file and each chain's intermediates to another
  - When `openssl_x509_checkpurpose($leaf, X509_PURPOSE_ANY, [$anchors],
    $untrusted)` runs next to `ChainCheck`
  - Then both say trusted for all four; with the RSA root alone both say
    untrusted for the three EC fixtures and trusted for the Adobe file

- **AC9 — the three states are told apart by the rule, on paper and on files**
  - Given `ValidationResult::fromStatuses()` with: one
    `signingCredential.trusted` + `claimSignature.validated`; one
    `claimSignature.validated` + one `signingCredential.untrusted`; the
    same plus `assertion.dataHash.mismatch`; only informational
    statuses; nothing
  - When the state is read
  - Then `Trusted`, `Valid`, `Invalid`, `Invalid`, `Invalid`; and on
    files: `binding/pixel-changed.png` with the full settings is
    `Invalid` with both `signingCredential.trusted` (success) and
    `assertion.dataHash.mismatch` (failure) present — trust does not
    rescue a tampered file
  - And *(amendment 6)* `fromStatuses()` with `claimSignature.validated`
    for the active manifest and `signingCredential.trusted` only for an
    ingredient (`ingredientUri` set) is `Valid`, not `Trusted`; the same
    with the active manifest's own `signingCredential.trusted` added is
    `Trusted`

- **AC10 — the codes are verbatim, and the drift alarm grows**
  - Given `StatusCode::cases()` and SPEC-013 AC10's corpus
  - When read and re-run with the full settings
  - Then the enum has exactly twenty-three cases, the two new ones
    character for character, `isSuccess()` true for
    `signingCredential.trusted`; and for the 22 files of the corpus
    verified *with* the full settings, `validation_state` equals the
    oracle's *unsettled* JSON only after the rule of AC9 is applied to
    it — the test spells out the four files where `Valid` becomes
    `Trusted` (the fixtures) and asserts the rest unchanged; the
    `SPEC013_NOT_YET` list loses `signingCredential.untrusted`

- **AC11 — only a certificate authority may issue** *(amendment 4; required: error path)*
  - Given the probes of `tests/Fixtures/trust/issuer/`, each
    `fixture-unsigned.jpg` signed by a throwaway leaf, under
    `probe-root.settings.json` (the probe root as the one anchor):
    - `good-chain`: leaf ← intermediate (`CA:TRUE`, `keyCertSign`,
      `pathlen:0`) ← root;
    - `ee-as-issuer`: a leaf issued by another *end-entity* certificate
      (`CA:FALSE`) that the root issued;
    - `ca-without-keycertsign`: an intermediate with `CA:TRUE` whose
      keyUsage lacks `keyCertSign`;
    - `pathlen-exceeded`: two intermediates under one with `pathlen:0`;
    - `expired-intermediate`: an intermediate valid only in 2020;
  - and `ee-as-issuer` under `honest-as-anchor.settings.json`, where the
    end-entity issuer itself is the anchor
  - When verified
  - Then `good-chain` is `Trusted`, and every other case is
    `signingCredential.untrusted` with `validation_state` `Valid`, as
    `c2patool` 0.28.0 says for each. The explanation names the
    certificate and the rule it breaks. `c2patool` 0.27.22 says the
    same, except `Trusted` for `expired-intermediate`.
  - And `ChainCheck::checkCertificates()` on the `ee-as-issuer` chain
    under the legacy `trust.trust_anchors`, which anchors timestamp
    authorities too, is untrusted. The timestamp check walks the same
    code.

- **AC12 — an anchor outside its validity vouches for no one** *(amendment 5; required: error path)*
  - Given the probes of `tests/Fixtures/trust/anchor/`, each
    `fixture-unsigned.jpg` signed by a throwaway leaf, with no timestamp:
    - `control`: leaf ← intermediate ← a root valid now, under that root;
    - `expired-anchor`: leaf ← intermediate ← a root valid only in 2020,
      under that root;
    - `expired-anchor-direct`: the leaf issued by that root itself;
    - `expired-anchor-in-x5chain`: as `expired-anchor`, the root also
      carried in x5chain;
    - `future-anchor`: leaf ← intermediate ← a root valid from 2090
      (2030 in the measurement; moved so the fixture does not turn
      valid);
    - `expired-int-as-anchor`: leaf ← an intermediate valid only in 2020,
      with that intermediate as the one anchor
  - When verified
  - Then `control` is `Trusted`, and every other case is
    `signingCredential.untrusted` with `validation_state` `Valid`, as
    `c2patool` 0.28.1 says for each. The explanation names the anchor,
    the time judged and its validity period. `c2patool` 0.27.22 says
    `Trusted` for all six.
  - And `expired-int-as-anchor` under `root-valid` (the expired
    intermediate in x5chain, not an anchor) stays untrusted, as today.
  - And `ChainCheck::checkCertificates()` on the `expired-anchor-direct`
    chain (the leaf alone, so no intermediate's validity enters) with an
    explicit time inside the root's validity (2020-06-01) is
    trusted: the anchor is judged at the time it is given, not now.
  - And `checkCertificates()` on the same chain under the legacy
    `trust.trust_anchors`, which anchors timestamp authorities too, at
    now, is untrusted. The timestamp check walks the same code.

- **AC13 — a certificate that issues must carry keyUsage** *(amendment 7; required: error path)*
  - Given the probes of `tests/Fixtures/trust/key-usage/`, each the PNG
    fixture's store re-signed by a throw-away leaf, without a timestamp,
    each under settings holding only its own anchor:
    - `control`: leaf ← intermediate ← anchor, every CA with
      `keyCertSign`;
    - `int-no-key-usage`: the intermediate without a keyUsage extension;
    - `anchor-no-key-usage`: the anchor without a keyUsage extension
  - When verified
  - Then `control` is `Trusted`, and the other two are
    `signingCredential.untrusted` with `validation_state` `Valid`, as
    both `c2patool` versions say; the explanation names the certificate
    and says it carries no keyUsage
  - And `ChainCheck::checkCertificates()` on the `int-no-key-usage` chain
    under the legacy `trust.trust_anchors`, which anchors timestamp
    authorities too, is untrusted. The timestamp check walks the same
    code.

- **AC14 — every certificate above the leaf meets the profile** *(amendment 8; required: error path)*
  - Given the trust matrix's `int-rsa1024`, `int-secp256k1`, `int-no-aki`,
    `anchor-rsa1024` and `anchor-sha1-self-signed`, each under its own
    settings
  - When verified
  - Then each is `Valid` with `signingCredential.untrusted` naming the
    certificate and the rule of §14.5.1.1 it breaks

- **AC15 — a profile fault takes trusted away** *(amendment 11)*
  - Given `profile/eku-any.png` under `profile/throw-away-root.settings.json`
    (`signingCredential.invalid`) and `trust/chain-matrix/leaf-expired.png`
    under its own settings (`signingCredential.expired`)
  - When verified
  - Then the profile fault is reported, `signingCredential.trusted` is
    not, and the verdict is `Invalid`, as `c2patool` 0.29.0's recorded
    reports show

- **AC16 — a revoked signer alike** *(amendment 11)*
  - Given `revocation/cs-own.png` under its own root
  - When verified
  - Then `signingCredential.ocsp.revoked` is reported and
    `signingCredential.trusted` is not, as `c2patool` 0.29.0's recorded
    report shows

- **AC17 — ingredient manifests alike** *(amendment 11)*
  - Given `ingredient-staple/child-staple-revoked.png` under its own root
    (an ingredient signer revoked by its own staple), and the
    multi-manifest corpus files of SPEC-021 under `trust/full.settings.json`
  - When verified
  - Then the ingredient delta holds `signingCredential.ocsp.revoked` and
    not `signingCredential.trusted`, as `c2patool` 0.29.0's recorded
    report shows; and no delta of the corpus files holds
    `signingCredential.trusted` beside `signingCredential.invalid`,
    `.expired` or `.ocsp.revoked`

- **AC18 — a sound signer keeps it** *(amendment 11, the control)*
  - Given `trust/chain-matrix/control.png` under its own settings
  - When verified
  - Then `signingCredential.trusted` is reported and the verdict is
    `Trusted`, as `c2patool` 0.29.0 says

- **AC19 — only the profile's own faults count** *(amendment 11)*
  - Given a list with `signingCredential.trusted` on two signature urls,
    and on one of them a `signingCredential.invalid` that did not come
    from the certificate profile
  - When the rule runs with the profile's faults and the revocation
    statuses given separately
  - Then `signingCredential.trusted` stays on both urls; given a profile
    fault or an `ocsp.revoked` on one url, it is withdrawn on that url only

- **AC20 — a leaf outside its validity makes the chain untrusted** *(amendment 12)*
  - Given `trust/chain-matrix/leaf-expired.png` under its own settings,
    and `profile/expired.png` under `profile/throw-away-root.settings.json`
  - When verified
  - Then `signingCredential.expired` and `signingCredential.untrusted`
    are reported, `signingCredential.trusted` is not, and the verdict is
    `Invalid`, as `c2patool` 0.29.0's recorded reports show

- **AC21 — a leaf kept in time stays trusted** *(amendment 12, the control)*
  - Given `timestamp/tsa-matrix/expired-signer-trusted-tsa.png` under its
    own settings (the signer expired after a trusted time-stamp)
  - When verified
  - Then `signingCredential.trusted` is reported, no
    `signingCredential.untrusted`, and the verdict is `Trusted`

- **AC22 — no trust check, no trust code** *(amendment 12)*
  - Given `profile/expired.png` under `trust/verify-off.settings.json`
  - When verified
  - Then `signingCredential.expired` is reported and neither
    `signingCredential.trusted` nor `signingCredential.untrusted`, as
    `c2patool` 0.29.0 says

- **AC23 — the rule, per signature** *(amendment 12)*
  - Given a list with `signingCredential.trusted` on two signature urls,
    and a profile `signingCredential.expired` on one of them
  - When the rule runs
  - Then that url carries `signingCredential.untrusted` in the place of
    `trusted`, naming the leaf's validity; the other url keeps `trusted`;
    a profile `signingCredential.invalid` withdraws `trusted` without an
    `untrusted`

## References

- Specification: C2PA 2.4 §14.4.1 (the validator's lists: trust anchors,
  additional anchors, allowed EKUs; "some of these lists can be empty"),
  §14.4.2 / §15.7 (validate the signer: `signingCredential.trusted`,
  `.untrusted`), §15.2.2 (the codes), §15.2.1 (`validation_state`:
  Trusted / Valid / Invalid). Read 2026-09-21 (step 30).
- Oracle: c2patool 0.27.22, `tests/Fixtures/c2patool/trusted/` (nine
  files, step 30) and `tests/Fixtures/c2patool/png.json` (step 14:
  `untrusted` as a failure with `validation_state` `Valid`); c2pa-rs
  `main` `58eac79`: `certificate_trust_policy.rs:186–232` (allowed list
  first, SHA-256 of the DER), `certificate_trust/openssl.rs:22–80`
  (`X509_STRICT | PARTIAL_CHAIN`, anchors as trusted, `x5chain[1..]` as
  untrusted, time = timestamp else now); PHP 8.4 / OpenSSL 3.6.3:
  `openssl_x509_verify` 1 / 1 / −1 on the three links (step 30);
  `openssl_x509_checkpurpose` as the second oracle (ADR-0003).
- Reasoned: the walk's termination rule (DER-equal to an anchor, or
  signed by one) as the reading of `PARTIAL_CHAIN`; the subject/issuer
  comparison as whole arrays (OpenSSL's own order and normalisation);
  "no anchors configured" as `untrusted` rather than an error (c2pa-rs:
  `CertificateNotTrusted`); the `Valid`-with-`untrusted` rule from the
  measured JSON, not from the spec text.
- Divergence, none intended: on every settings variant of step 30 the
  state and the credential code must equal c2patool's. Where SPEC-015
  is not yet in, a chain of unsuitable certificates reaching an anchor
  is `Trusted` here and would be `invalid` there — stated in Scope, and
  closed by SPEC-015 before M5 is called done.

## API sketch

```php
// namespace Provemark\C2paVerifier\Trust;

final readonly class TrustSettings
{
    public const DEFAULT_MAX_CERTIFICATES = 256;

    /** @param list<Certificate> $trustAnchors  @param list<Certificate> $allowedList  @param list<string> $trustConfig  EKU OIDs */
    public function __construct(
        public array $trustAnchors,
        public array $allowedList,
        public array $trustConfig,
        public bool $verifyTrust = true,
    ) {}

    public static function fromJson(string $json, int $maxCertificates = self::DEFAULT_MAX_CERTIFICATES): self;
    /** @param array<string, mixed> $settings */
    public static function fromArray(array $settings, int $maxCertificates = self::DEFAULT_MAX_CERTIFICATES): self;
    /** @return list<Certificate> */
    public static function certificatesFromPem(string $pem, string $what, int $max): array;
    /** @return list<string> the OIDs, comments (//) and blank lines dropped */
    public static function ekusFromConfig(string $config): array;
}

final readonly class Certificate
{
    public function __construct(public string $der) {}   // parses; TrustException if OpenSSL refuses
    public string $sha256;              // raw 32 bytes
    /** @var array<string, mixed> */ public array $subject;
    /** @var array<string, mixed> */ public array $issuer;
    public bool $isCa;
    public function signedBy(self $issuer): bool;         // openssl_x509_verify(...) === 1
    public function sameAs(self $other): bool;            // DER equality
    public function subjectCn(): string;
}

final class TrustException extends \RuntimeException {}

final readonly class ChainCheck
{
    /** @return list<ValidationStatus> */
    public function check(Manifest $manifest, TrustSettings $settings): array;
}

// namespace Provemark\C2paVerifier\Report;
enum ValidationState: string { case Trusted = 'Trusted'; case Valid = 'Valid'; case Invalid = 'Invalid'; }
enum StatusCode: string { /* … */ case SigningCredentialTrusted = 'signingCredential.trusted'; case SigningCredentialUntrusted = 'signingCredential.untrusted'; }

// namespace Provemark\C2paVerifier\Verifier;   (SPEC-013 amendment 3)
final readonly class Verifier
{
    public function verify($stream, ?TrustSettings $trust = null): VerificationReport;
}
```

Deptrac: `Trust` → `Manifest`, `Report` (already), plus `Cose`, `Support`.

## Open questions

- Non-blocker: the variants to make in the tests-first step —
  `binding/x5chain-leaf-only.png` (AC4; the protected header rewritten
  with a one-element chain, every enclosing length adjusted, the
  signature therefore broken as AC4 states) and two settings variants
  (`intermediate-anchor.settings.json` for AC4;
  `allowed-plus-wrong-root.settings.json` for AC3), written under
  `tests/Fixtures/trust/` and run through c2patool; a verdict that
  contradicts a criterion amends it before the tests.
  *Status 2026-10-08 (step 279):* answered: the variants were made and measured in step 31 (`notes/step-31-trust-variants.md`).
- Non-blocker: whether `Certificate` should live in `Trust` or in a
  new `X509` layer that SPEC-015 and M6 (the TSA certificate) share.
  `Trust` now; a move is a Deptrac line when M6 needs it.
  *Status 2026-10-08 (step 279):* a design question, no verdict.
- Non-blocker: `subject`/`issuer` compared as whole arrays — if a real
  chain shows OpenSSL rendering the same DN differently on two
  certificates, the comparison moves to the DER of the Name; measured
  then.
  *Status 2026-10-08 (step 279):* about a verdict, fail closed: a link counts only when the name matches *and* the issuer's key verifies the signature (`signedBy()`, AC5), so two names that compare equal cannot make a wrong `Trusted` without the anchor's key; the worst case is a wrong `untrusted`. Reasoned from the code.
- ~~Non-blocker (amendment 4): whether an anchor that is itself out of its
  validity still anchors.~~ Answered by amendment 5 (step 273): it does
  not, as `c2patool` 0.28.1 measures it.

## Amendments

1. **2026-09-21, step 35, found by SPEC-015 AC9** *(confirmed by Maurice van Loon, 2026-09-22)* — without settings the trust check runs with no anchors and no allowed list and says `signingCredential.untrusted` ("no trust anchors configured"), as c2patool does on every file without a trust file (`png.json` of step 14, `good-no-settings.json` of step 34a); only `verify_trust: false` keeps it silent. AC6's "the same call with no settings at all gives the same report" was wrong against the oracle and now reads: no settings → `untrusted` and `trust` in `checksPerformed`; `verify-off` → nothing. `checksPerformed` also carries SPEC-015's `certificate` before `trust` (AC1). The exact enum count in AC10's test is left to SPEC-015 AC10.
2. **2026-09-22, step 42b, with SPEC-017** — `ChainCheck::checkCertificates(array $chain, TrustSettings $settings, string $url)`: the allowed list and the walk on a list of certificates, leaf first, without a `Manifest` — the seam the timestamp check uses for a TSA's certificates ordered from the token. `check()` calls it after reading `x5chain`; no outcome changed.
3. **2026-09-24, step 111b, with SPEC-031** — two criteria change with it.
   - **AC3** (the allowed list trusts without a chain) keeps its point, and
     its files change shape. `allowed-only` and `allowed-plus-wrong-root`
     are refused now (SPEC-031 AC4, the maintainer's decision). The test
     moves their certificates into one `"manifest"` entry
     (`spec014AllowedInEntry()`) and asserts the same outcome:
     `signingCredential.trusted` on "allowed list", tried before the walk.
     The recorded `c2patool` 0.27.22 JSON for those two files stays the
     oracle for the certificates.
   - **AC7** (the settings are whole or absent) grows. `trust.anchors` is
     a known key, and a top-level `trust.allowed_list` is refused with a
     message naming `trust.anchors[].allowed_list`.

   **Weight A: a settings file that gave `Trusted` yesterday now exits 2.**
   That is deliberate. `c2patool` 0.28.0 ignores such a file silently,
   and the two tools would otherwise disagree about it without a word.

   Confirmed by Maurice van Loon, 2026-09-24 (step 120).

4. **2026-09-25, step 148, found by the security review.** The walk counted a link when the issuer's name
   matched and its key verified the signature. It never asked whether the
   issuer may issue certificates. Any holder of an end-entity certificate
   under a configured anchor could therefore issue a leaf on any name, for
   example "Adobe Inc", and this verifier said `Trusted` under that name.
   Both `c2patool` versions say `signingCredential.untrusted`. The flaw is
   present in 0.1.0, 0.2.0 and 0.2.1.

   The rule, for every certificate that acts as an issuer in the walk (an
   x5chain certificate that signed the one before it, and an anchor that
   signed the last one) (RFC 5280 §4.2.1.9, §4.2.1.3, §6.1.4):
   - basicConstraints `CA:TRUE`;
   - when keyUsage is present, `keyCertSign` in it; *(amendment 7: keyUsage must be present)*
   - its `pathlen`, when present, is not smaller than the number of
     intermediate CA certificates between it and the leaf;
   - an x5chain intermediate is valid at the time the leaf is judged: a
     trusted timestamp's `genTime`, else now.

   A leaf that is itself an anchor, and a leaf on the allowed list, are
   unchanged: neither issues anything. A broken rule is
   `signingCredential.untrusted`, the code both `c2patool` versions give,
   not `.invalid`. The timestamp authority's chain goes through the same
   walk (SPEC-017), so it gets the same rule.

   Not in the rule: the validity of the anchor itself. RFC 5280 treats a
   trust anchor as input, not as a certificate to check, and no probe
   measures it. It is left as an open question.

   New criterion AC11. **Weight A**: files whose chain breaks the rule go
   from `Trusted` to `Valid`. Under ADR-0005 this is strictness that
   prevents a wrong `Trusted`. It is stricter than 0.27.22 on the expired
   intermediate only, where it agrees with 0.28.0.

   Confirmed by Maurice van Loon, 2026-09-25 (step 148).

5. **2026-10-08, step 273, reported privately from a security review of a
   downstream module.** An anchor is not judged against its own validity.
   When the walk reaches an anchor that issued the current certificate,
   `issuerFault()` is called without a time, so the anchor's `notBefore`
   and `notAfter` are skipped. A chain under a root that expired years
   ago, or that is not valid until 2030, is `Trusted`. So is a chain
   under an expired intermediate configured as the anchor, and a chain
   that also carries the expired root in x5chain: the walk meets the
   anchor at the intermediate's issuer and never reaches the copy. The
   flaw is present in every release up to 0.5.0.

   Measured 2026-10-08 on six throwaway probes (step 273): `c2patool`
   0.28.1 says `signingCredential.untrusted` for each, 0.27.22 says
   `Trusted` for each, and this verifier `Trusted`. Read, not measured:
   `c2pa-rs` 0.91.1's OpenSSL trust check (`certificate_trust/openssl.rs`)
   lets OpenSSL check every certificate on the path it builds, the anchor
   included, at the trusted timestamp's time, else now.

   The rule, added to amendment 4's: an anchor that issues a certificate
   in the walk is valid at the time the leaf is judged, the same time an
   x5chain intermediate is judged at (a trusted timestamp's `genTime`,
   else now; `genTime` for a timestamp authority's chain). Otherwise
   `signingCredential.untrusted`, naming the anchor, the time and its
   validity period, and the walk tries the next anchor, as it does for
   amendment 4's other anchor faults.

   Unchanged: a leaf that is itself an anchor, and a leaf on the allowed
   list. Neither issues anything, and the leaf's own validity is SPEC-015's
   `signingCredential.expired`. RFC 5280 §6.1.1 leaves a trust anchor's
   validity to the relying party; the relying party here follows
   `c2patool` 0.28.1.

   New criterion AC12. **Weight A**: files whose anchor is outside its
   validity at the judged time go from `Trusted` to `Valid`. Under
   ADR-0005 this prevents a wrong `Trusted`; it agrees with 0.28.1 and
   is stricter than 0.27.22. Before the build, the corpus, the writers
   and the fuzz seed are measured under every trust settings file the
   tests use, and every verdict that moves is named.

   Not in the rule, not measured: an anchor valid at a timestamp's
   `genTime` and expired since. The rule judges it at `genTime`, as
   `c2pa-rs` is read to do; no probe has a timestamp from a time in the
   past.

   Confirmed by Maurice van Loon, 2026-10-08 (step 273).

6. **2026-10-08, step 276, reported privately with amendment 5.** The
   state rule of AC9 counted a `signingCredential.trusted` from any
   scope. A status found while walking an ingredient (its `ingredientUri`
   set, SPEC-020) counted as much as the active manifest's own. Read in
   `c2pa-rs` 0.91.1 (`validation_results.rs`, `validation_state`):
   `Trusted` needs `signingCredential.trusted` in the active manifest's
   success list; an ingredient's does not count.

   Not reachable today, reasoned from the code: with `verify_trust` on,
   the active manifest's trust check always reports `trusted`,
   `untrusted` or a failure, and `untrusted` or a failure keeps the
   state from `Trusted`; with it off, neither the active manifest nor an
   ingredient reports trust. The rule depended on that, not on itself.

   The rule: only a `signingCredential.trusted` without an
   `ingredientUri` makes the state `Trusted`. Everything else in AC9 is
   unchanged. AC9 gains one case (`ValidationResult::fromStatuses()`, an
   ingredient's `trusted` alone: `Valid`).

   **Weight C, expected**: no file's verdict should move; the corpus is
   measured under every trust settings file before and after, and any
   verdict that moves is named.

   Confirmed by Maurice van Loon, 2026-10-08 (step 276).

7. **2026-10-08, step 284, found by the trust matrix (step 283).** Amendment
   4 asked an issuing certificate for `keyCertSign` only *when keyUsage
   is present*. A certificate authority without a keyUsage extension could
   therefore issue. Measured on throw-away probes, each one property away
   from a valid chain: an intermediate without keyUsage, and an anchor
   without keyUsage, are `Trusted` here; `c2patool` 0.27.22 and 0.28.1
   say `Valid` with `signingCredential.untrusted` for both; `openssl
   verify -x509_strict -partial_chain` refuses both with *"CA cert does
   not include key usage extension"*. RFC 5280 §4.2.1.3: a conforming CA
   MUST include the extension in a certificate whose public key verifies
   signatures on other certificates. Read: `c2pa-rs` 0.91.1's OpenSSL
   trust check sets `X509_V_FLAG_X509_STRICT`
   (`certificate_trust/openssl.rs`), which is where that refusal comes
   from.

   The rule, replacing amendment 4's "when keyUsage is present": every
   certificate that issues another in the walk, an x5chain intermediate
   and an anchor alike, carries keyUsage with `keyCertSign` in it.
   Otherwise `signingCredential.untrusted`, naming the certificate, and
   for an anchor the walk tries the next one. A leaf that is itself an
   anchor, and a leaf on the allowed list, are unchanged: neither issues
   anything. The timestamp authority's chain gets the same rule.

   New criterion AC13. **Weight A**: chains with such a CA go from
   `Trusted` to `Valid`, as in both `c2patool` versions; a wrong
   `Trusted` against both oracles. Present since amendment 4 (0.2.2).
   Measured before the build: none of the 53 anchors the plugin bundles
   (the C2PA signer and TSA lists of 2026-08-14 and DigiCert Trusted Root
   G4) lacks keyUsage. The corpus, the writers and the fuzz seed are
   measured under every trust settings file before and after, and every
   verdict that moves is named.

   Confirmed by Maurice van Loon, 2026-10-08 (step 284).

8. **2026-10-09, steps 309, 324 and 327, decided by Maurice van Loon (candidate C4)** *(confirmed by Maurice van Loon, 2026-10-09)* —
   C2PA 2.4 §14.5.1.1 says *"All certificates shall fulfill"* the
   profile: the signature algorithm from its list, the RSASSA-PSS
   parameters, a curve from P-256/384/521, RSA of at least 2048 bits, X.509
   version 3, and an Authority Key Identifier in any certificate that is
   not self-signed. This verifier, like `c2pa-rs`, held only the leaf to
   it. Above the leaf it refused MD5 and SHA-1 (SPEC-048), an unreal RSA
   exponent (SPEC-049) and unknown critical extensions. Measured in step 324
   with the rule switched on in a scratch copy, over the corpus under
   every settings file: only crafted fixtures move, no real file. Now
   `ChainCheck::pathFault()` holds every certificate above the leaf, the
   anchor included, to the profile (`profileFault()`), after the SPEC-048
   and SPEC-049 checks so those keep their reasons. A path that fails
   reaches no anchor: `signingCredential.untrusted`.

   Four probes join the trust matrix (SPEC-061 amendment 5). `int-secp256k1`
   is stricter than `c2patool`, as are the existing `int-rsa1024`,
   `anchor-rsa1024` and `anchor-sha1-self-signed`. `int-no-aki` is refused
   by both `c2patool` versions and OpenSSL too, so it is no difference.

   **Weight A: stricter than `c2patool` on purpose, by the
   specification's own rule.**

9. **2026-10-27, step 475, with SPEC-086 (ADR-0007)** *(approved by Maurice van Loon, 2026-10-27)* —
   *Out of scope* names revocation and the C2PA Trust List as fetched
   from the network, "never in the verification path". ADR-0007 (accepted
   2026-10-27) keeps the trust list there and changes the rule for
   revocation: this package still makes no network request, but a caller
   may inject a revocation source that the verifier asks for a trusted
   signer whose stored OCSP responses prove nothing (SPEC-086). The line
   is read as: *revocation from outside the file only through a source the
   caller injects (SPEC-086), off by default; CRLs and the C2PA Trust List
   itself are never fetched — an operator supplies the list as
   `trust_anchors` contents.* No acceptance criterion of this spec
   changes.

10. **2026-11-22, step 554, with SPEC-013 amendment 25** *(approved by
    Maurice van Loon, 2026-11-22)* — AC10 runs SPEC-013 AC10's corpus
    again with the full settings. It reads the `c2patool` 0.29.0 answers
    under `tests/Fixtures/c2patool/0.29.0/` instead of 0.27.22's. The 22
    states are the same in both versions. A state changed by hand in a
    0.29.0 answer turned it red.

11. **2026-11-23, step 557, found while building SPEC-010 amendment 7
    (step 556)** *(approved by Maurice van Loon, 2026-11-23)* —
    `signingCredential.trusted` is not reported on a refused credential.
    `c2pa` 0.92.0 (`c2patool` 0.29.0) removes it in two places, even when
    the chain reaches an anchor:
    - `crypto/cose/verifier.rs`: when the certificate profile check fails
      (*"A certificate that fails the profile check is not a trusted
      signing credential, even when it chains to a trust anchor"*). Its
      faults are `signingCredential.invalid` and
      `signingCredential.expired`.
    - `claim/claim_verify.rs`: when OCSP finds the credential revoked
      (*"That outranks the certificate chain reaching a trust anchor"*).

    C2PA 2.4 §15.7 assigns `signingCredential.trusted` within a claim
    that has not been rejected.

    - **The rule.** `signingCredential.trusted` is withdrawn on a
      signature url where `CertificateProfileCheck` reported a fault, or
      where `signingCredential.ocsp.revoked` is reported. It runs after the
      revocation check, for the active manifest and every ingredient
      manifest.
    - **Only the profile's own faults count**, as in `c2pa`. A
      `signingCredential.invalid` from another check (a key that does not
      fit the algorithm, a broken chain) does not take trusted away there,
      and does not here.
    - **The evidence follows the report** (Maurice's decision,
      2026-11-23). Where `trusted` is withdrawn, `evidence()`'s `signer`
      is null too, so SPEC-082 AC7 (*signer set exactly when the
      signature has `signingCredential.trusted`*) holds unchanged. The
      revocation source (SPEC-086) still gets the anchor the walk reached:
      the lookup comes before the refusal it may produce.
    - **Other criteria follow.** SPEC-015 amendment 12 (AC2, AC10) and
      SPEC-031 amendment 6 (AC2, AC8).
    - **AC15–AC19 are new.**
    - **Not here.** On a leaf outside its validity, 0.29.0 also reports
      `signingCredential.untrusted`: its chain check refuses the expired
      leaf. This walk judges the chain differently and does not. That is
      a difference in the walk, not a code withheld, and is left for its
      own look.

    Measured: `c2patool` 0.29.0 on the 127 probes with their own
    settings. In 26 runs this verifier reported `trusted` where 0.29.0
    did not, each with a profile fault: 16 with `invalid` and 8 with
    `expired` in the trust and time-stamp matrices, plus the two PSS-SHA1
    probes that are `Valid` there. Under `trust/full.settings.json` and
    without settings nothing differs, because these probes are not
    anchored there. No verdict depends on the code here: each file is
    `Invalid` already.

12. **2026-11-23, step 558, found with SPEC-014 amendment 11 (step 557)**
    *(approved by Maurice van Loon, 2026-11-23)* — a leaf outside its
    validity at the time judged makes the chain untrusted. `c2pa` 0.92.0
    checks every certificate of the chain at that time (a trusted
    time-stamp's `genTime`, else now) in `check_certificate_trust`
    (`crypto/cose/certificate_trust/rust_native.rs`; the OpenSSL path
    sets the same time). A leaf that is not valid gives
    `CertificateNotTrusted`, so `signingCredential.untrusted`, even when
    the chain reaches an anchor. The profile check reports
    `signingCredential.expired` beside it. The recorded answers show the
    move since 0.28.1: for `trust/chain-matrix/leaf-expired`, 0.27.22
    reported `expired` only, while 0.28.1 and 0.29.0 report `untrusted`
    and `expired`.

    - **The rule.** This walk leaves the leaf's validity to the profile
      check (SPEC-015). Where the profile check reported
      `signingCredential.expired` and the walk gave
      `signingCredential.trusted`, the trusted status is replaced in place
      by `signingCredential.untrusted`. The explanation names the leaf's
      validity at the time judged. Where the walk reached no anchor,
      `untrusted` is there already. With `verify_trust` false there is no
      walk and no trust code, as in `c2pa`.
    - A leaf kept in time by a trusted time-stamp is not `expired`, so
      it stays `trusted`.
    - **The verdict does not move.** `expired` is a failure already. The
      evidence names no signer since amendment 11.
    - **AC20–AC23 are new.** AC19's revoked and `invalid` cases are
      unchanged: they withdraw `trusted` without an `untrusted`, as in
      `c2pa`. AC19's profile fault is read as `invalid` only; its
      `expired` case is AC23's now.
    - **Not here.** A CA certificate outside its validity is
      `claimSignature.outsideValidity` plus `untrusted` in `c2pa`. Here it
      is `untrusted` (AC12). Three probes that 0.29.0 calls `untrusted`
      for other reasons (`leaf-ku-cert-sign`, `int-no-ski`,
      `profile-ed25519/leaf-spki-params`) are differences in the walk,
      left for their own look.

    Measured: under the probes' own settings, 8 runs had `expired`
    without `untrusted` here where 0.29.0 had both (`leaf-expired` and the
    `expired-signer-*` probes of the time-stamp matrices). Under
    `trust/full.settings.json` and without settings nothing differs.

13. **2026-12-16, step 609, with SPEC-013 amendment 27** *(approved by
    Maurice van Loon, 2026-12-16)* — AC10 reads the `c2patool` 0.29.1
    answers under `tests/Fixtures/c2patool/0.29.1/`. The 22 states are the
    same as in 0.29.0.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Trust/ChainCheckTest.php :: AC1: the four fixtures with the full settings: Trusted, and the words are c2patool's / SPEC-014 | src/Trust/ChainCheck.php :: check() (the walk); src/Verifier/Verifier.php :: verify(), check() (`trust`); src/Report/ValidationResult.php :: fromStatuses(), toArray() |
| AC2 | tests/Unit/Trust/ChainCheckTest.php :: AC2: the wrong root: untrusted, and the state is Valid, not Invalid / SPEC-014 | src/Trust/ChainCheck.php :: check() (chain exhausted); src/Report/ValidationResult.php :: fromStatuses() (the Valid-with-untrusted rule) |
| AC3 | tests/Unit/Trust/ChainCheckTest.php :: AC3: the allowed list: trusted without a chain / SPEC-014 | src/Trust/ChainCheck.php :: check() (the allowed list, hash_equals on sha256) |
| AC4 | tests/Unit/Trust/ChainCheckTest.php :: AC4: the walk needs the intermediate the chain carries, and an intermediate may be the anchor / SPEC-014 | src/Trust/ChainCheck.php :: check() (next === null; signedBy an anchor) |
| AC5 | tests/Unit/Trust/ChainCheckTest.php :: AC5: no trust by name / SPEC-014 | src/Trust/Certificate.php :: signedBy(), sameAs(), $subject/$issuer; src/Trust/ChainCheck.php :: anchorWithSubject() |
| AC6 | tests/Unit/Trust/ChainCheckTest.php :: AC6: verify_trust off: no credential code at all / SPEC-014 | src/Trust/ChainCheck.php :: check() (verifyTrust); src/Verifier/Verifier.php :: check() |
| AC7 | tests/Unit/Trust/ChainCheckTest.php :: AC7: the settings are whole or absent / SPEC-014 | src/Trust/TrustSettings.php :: fromJson(), fromArray(), certificatesFromPem(), ekusFromConfig(), section(), text(); src/Trust/TrustException.php; src/Trust/Certificate.php :: __construct() |
| AC8 | tests/Unit/Trust/ChainCheckTest.php :: AC8: the second oracle: OpenSSL agrees with the walk / SPEC-014 | src/Trust/ChainCheck.php :: check() |
| AC9 | tests/Unit/Trust/ChainCheckTest.php :: AC9: the three states are told apart by the rule, on paper and on files; AC9: only the active manifest's own trusted makes the state Trusted (amendment 6) / SPEC-014 | src/Report/ValidationResult.php :: fromStatuses(); src/Report/ValidationState.php :: Trusted |
| AC10 | tests/Unit/Trust/ChainCheckTest.php :: AC10: the codes are verbatim, and the drift alarm grows / SPEC-014 | src/Report/StatusCode.php :: SigningCredentialTrusted, SigningCredentialUntrusted, isSuccess(); tests/Pest.php :: SPEC013_CORPUS |
| AC11 | tests/Unit/Trust/IssuerConstraintsTest.php :: AC11: a proper intermediate still leads to Trusted; AC11: a certificate that may not issue breaks the chain; AC11: the walk the timestamp check shares refuses the same chain / SPEC-014 | src/Trust/ChainCheck.php :: checkCertificates(), issuerFault(); src/Trust/Certificate.php :: $pathLen; the judged time from src/Verifier/Verifier.php, src/Verifier/IngredientManifestCheck.php and src/Timestamp/TimestampCheck.php (genTime) |
| AC12 | tests/Unit/Trust/AnchorValidityTest.php :: AC12: an anchor valid now still leads to Trusted; AC12: an anchor outside its validity breaks the chain; AC12: the same expired intermediate under a valid root stays untrusted; AC12: the anchor is judged at the time it is given, and the timestamp walk refuses it at now / SPEC-014 | src/Trust/ChainCheck.php :: checkCertificates(), issuerFault() (the anchor judged at the leaf's time); the fixtures from bin/make-anchor-variants.php |
| AC13 | tests/Unit/Trust/KeyUsageIssuerTest.php :: AC13: a chain whose CAs carry keyCertSign still leads to Trusted; AC13: a certificate authority without keyUsage issues nothing; AC13: the walk the timestamp check shares refuses the same chain / SPEC-014 | src/Trust/ChainCheck.php :: issuerFault() (keyUsage required); the fixtures from bin/make-trust-matrix.php (set key-usage) |
| AC14 (amendment 8) | tests/Unit/Trust/TrustMatrixTest.php :: AC1, AC2, AC3 (SPEC061_STRICTER) / SPEC-061; tests/Unit/Trust/WeakHashTest.php :: AC4 / SPEC-048 | src/Trust/ChainCheck.php :: pathFault(), profileFault(); src/Trust/CertificateProfileCheck.php :: SIGNATURE_ALGORITHMS, CURVES |
| AC15 | tests/Unit/Trust/TrustedRefusalTest.php :: AC15: a profile fault takes trusted away / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused(); src/Verifier/Verifier.php :: check() (amendment 11) |
| AC16 | tests/Unit/Trust/TrustedRefusalTest.php :: AC16: a revoked signer alike / SPEC-014 | src/Verifier/Verifier.php :: check() (withoutRefused() after the revocation check) |
| AC17 | tests/Unit/Trust/TrustedRefusalTest.php :: AC17: ingredient manifests alike / SPEC-014 | src/Verifier/IngredientManifestCheck.php :: manifest() (withoutRefused()) |
| AC18 | tests/Unit/Trust/TrustedRefusalTest.php :: AC18: a sound signer keeps it / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() (nothing refused, nothing withdrawn) |
| AC19 | tests/Unit/Trust/TrustedRefusalTest.php :: AC19: only the profile's own faults count / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() |
| AC20 | tests/Unit/Trust/TrustedRefusalTest.php :: AC20: a leaf outside its validity makes the chain untrusted / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() (amendment 12) |
| AC21 | tests/Unit/Trust/TrustedRefusalTest.php :: AC21: a leaf kept in time stays trusted / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() (no expired, nothing replaced) |
| AC22 | tests/Unit/Trust/TrustedRefusalTest.php :: AC22: no trust check, no trust code / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() (no trusted to replace) |
| AC23 | tests/Unit/Trust/TrustedRefusalTest.php :: AC23: the rule, per signature / SPEC-014 | src/Trust/ChainCheck.php :: withoutRefused() |
