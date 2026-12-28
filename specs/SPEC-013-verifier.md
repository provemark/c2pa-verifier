# SPEC-013: The Verifier — one call from file to verdict, the checks in the order §15 prescribes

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

After M4 the repository holds four things that each answer one question
— three extractors (container → store bytes), `ClaimSignatureCheck`,
`HashedUriCheck`, `DataHashCheck` — and nothing that answers *the*
question: here is a file, what is the verdict? Only the tests string the
layers together, and every one of them does so slightly differently.
Two rules that belong to no single check have no home yet: the order
(§15.3's algorithm — locate, parse, signature, assertions, hard binding),
and SPEC-011 decision 1's second half — the data hash is not evaluated
when the claim's hashed URI for `c2pa.hash.data` did not match, because a
hash read from an assertion the claim does not vouch for proves nothing.
A consumer left to compose the checks itself can forget either, and the
forgetting yields a wrong `Valid`.

This spec adds the `Verifier` layer (reserved in `deptrac.yaml` from M0
as the one layer that may see every other): `Verifier::verify($stream)`
returns a `VerificationReport`. It is also the first end-to-end
comparison with the oracle: c2patool gives one `validation_state` and
one `validation_status` per *file*, not per check, and from now on so
does this verifier — measured against every JSON recorded in steps 14
through 26.

What the verdict still does not mean is stated by the report itself.
`Valid` after this spec says: the store is well-formed, the claim is
signed by the leaf certificate, every assertion is the one that was
signed, and the file is the one that was signed. It does not say the
certificate is trusted (M5) or that the signature was made in the
certificate's lifetime (M6). `checks_performed` names what was done, so
that no consumer mistakes this `Valid` for `Trusted`.

## Scope

**In scope**

- `Container\FormatDetector::detect($stream): ?string` — the format from
  the first bytes, nothing else read: `FF D8` → `jpeg`;
  `89 50 4E 47 0D 0A 1A 0A` → `png`; `RIFF` + 4 bytes + `WEBP` → `webp`;
  anything else, or fewer than twelve bytes, → `null`. The stream is
  rewound afterwards.
- `Verifier\Verifier::verify($stream): VerificationReport`, in this order,
  each step's outcome recorded:
  1. **Format** (`FormatDetector`). `null` → a report with `format`
     `unknown`, `hasManifest` false, one `general.error` on
     `self#jumbf=/c2pa` naming the first bytes, `Invalid`. Nothing else is
     read. (c2patool: `Error: Unsupported file type`, measured.)
  2. **Store** (the format's extractor). `null` → a report with
     `hasManifest` false, no statuses, `checksPerformed` `[]`, `Invalid` —
     an unsigned file is not a valid one, and not an error either.
     (c2patool: `Error: No claim found`, measured.) A
     `ContainerException` → `hasManifest` true (something was there),
     one `general.error` on `self#jumbf=/c2pa` with its message.
  3. **Parse** (`JumbfParser`, `ManifestStore::fromTree()`). A
     `JumbfException` or `CborException` → one `general.error` on
     `self#jumbf=/c2pa`; a `ManifestException` → its own `status`, on its
     own `url` where it carries one (amendment below), else
     `self#jumbf=/c2pa`. `Invalid`; no check runs.
  4. **Signature** (`ClaimSignatureCheck`), always; `checksPerformed`
     gains `signature`. The verdict does not stop here: c2patool goes on
     after `claimSignature.mismatch` and reports the hashed URIs and the
     data hash too (measured: `hashed-uri-truncated.json` carries all
     three failures), and every further status is a failure on top of a
     failure — more information, the same verdict.
  5. **Hashed URIs** (`HashedUriCheck`), always; `checksPerformed` gains
     `hashedUris`.
  6. **Data hash** (`DataHashCheck`) — only when step 5 returned
     `assertion.hashedURI.match` for the box labelled `c2pa.hash.data`
     (SPEC-011 decision 1, second half). When it ran, `checksPerformed`
     gains `dataHash`; when it was skipped, it does not, and nothing else
     says so: the absence is the statement.
  7. `ValidationResult::fromStatuses(all statuses in that order, checksPerformed)`.
- `Verifier\VerificationReport`, `final readonly`: `format` (`jpeg`,
  `png`, `webp`, `unknown`), `hasManifest`, `?ManifestStore $store`,
  `ValidationResult $result`. `toArray()` is c2patool's five keys —
  `active_manifest`, `manifests` (from `ManifestStore::toArray()`, or
  `null` and `[]` without a store), `validation_results`,
  `validation_state`, `validation_status` (from
  `ValidationResult::toArray()`) — plus `format`, `has_manifest`,
  `checks_performed`. `toJson()`. The sister library's
  `ManifestStoreParser::fromJson()` must accept it (SPEC-010 AC9's
  premise, now at the front door).
- **SPEC-007 amendment 3**: `ManifestException` gains `public readonly
  ?string $url` (default `null`), set where the box is known:
  `self#jumbf=/c2pa/<label>/c2pa.assertions/<name>` for an assertion's
  faults (`assertion.json.invalid`, the unknown-shape and
  embedded-file faults), `self#jumbf=/c2pa/<label>/c2pa.claim[.v2]` for
  the claim's, `self#jumbf=/c2pa/<label>/c2pa.signature` for the
  signature's. This is what SPEC-010 AC7 deferred to "the Verifier layer
  later": the absolute url for `assertion.json.invalid` where c2patool
  prints a bare label.
- `Verifier`'s constructor takes the four checks and the three
  extractors as optional dependencies with their defaults, so that
  limits (`maxPieces`, `maxExclusions`, `chunkSize`, …) pass through and
  tests can substitute.
- Deptrac: `Verifier` may already see everything; `FormatDetector` lives
  in `Container` (a leaf, `Support` only).

**Out of scope** (each needs its own spec before it may be built)

- Trust (M5: the chain, `signingCredential.trusted`/`.untrusted`,
  `Trusted`), the timestamp (M6), ingredients and manifest chains (M7:
  today only the active manifest is checked, as every check does), BMFF
  (M8). Their codes are the ones AC10 lists as *not yet emitted*.
- Assertion content rules (`assertion.required.missing`,
  `assertion.action.*`) — a later spec.
- A CLI, a PSR-7/PSR-18 façade, the sister-library adapter
  (`ReaderInterface`) — their own specs, on top of this one.
- Formats beyond the three: `FormatDetector` returns `null` for them
  until their container spec adds the magic bytes.
- Reading a path rather than a stream: the caller opens the file; this
  verifier never does I/O it was not handed.

## Behavior

Acceptance criteria as Given/When/Then. Each is individually testable and will be
covered by a Pest test tagged `->group('SPEC-013')`. At least one criterion MUST
be an error / malformed-input path. Unknown input is an error, never an
assumption: this project fails closed.

The oracle for every criterion is the c2patool 0.27.22 JSON already
recorded under `tests/Fixtures/c2patool/` (steps 14–26) and the exit
messages measured in step 28 (`No claim found`, `Unsupported file
type`). No new variant is needed; two throw-away streams (an empty one,
a short one) are made in the tests.

- **AC1 — the four fixtures, front door: `Valid`, three checks, and the report is c2patool's**
  - Given `fixture-signed.{jpg,png,webp}` and
    `public-testfiles/adobe-20220124-C.jpg`, opened `rb`
  - When `Verifier::verify()` runs
  - Then `format` is `jpeg`/`png`/`webp`/`jpeg`, `hasManifest` true,
    `state` `Valid`, `checksPerformed` `['signature', 'hashedUris',
    'dataHash']`, the statuses are `claimSignature.validated`, then one
    `assertion.hashedURI.match` per claim entry (3/3/3/4), then
    `assertion.dataHash.match`, every url equal to c2patool's for that
    code; c2patool's `validation_state` is `Valid`; and
    `ManifestStoreParser::fromJson(toJson())` gives `validationState()`
    `Valid`, `validationStatusCodes()` `[]`, `isSignatureValid()` true,
    and `activeManifestLabel()` equal to `active_manifest`

- **AC2 — one changed pixel byte, front door: `Invalid` with `assertion.dataHash.mismatch`** *(M4's "done when" through the public call)*
  - Given `binding/pixel-changed.png` and `binding/pixel-changed.jpg`
  - When verified
  - Then `state` `Invalid`, `checksPerformed` all three, the only failure
    `assertion.dataHash.mismatch` with c2patool's url, and
    `validationStatusCodes()` of the sister parser on `toJson()` is
    `['assertion.dataHash.mismatch']` — equal to c2patool's
    `validation_status` codes for `pixel-changed` minus
    `signingCredential.untrusted`

- **AC3 — a broken signature does not stop the verifier**
  - Given `cose/claim-title-changed.png` and `cose/signature-changed.png`
  - When verified
  - Then `state` `Invalid`, `checksPerformed` all three (the hashed URIs
    all match, so the data hash ran and matched), the only failure
    `claimSignature.mismatch`; c2patool's recorded failures minus
    `signingCredential.untrusted` are the same one code

- **AC4 — the data hash is skipped when the claim does not vouch for it** *(SPEC-011 decision 1)*
  - Given `binding/pad-nonzero.png`, `binding/exclusions-overlap.png`,
    `binding/exclusion-past-end.png`, `binding/alg-sha1.png` (the
    assertion changed, the claim not)
  - When verified
  - Then `checksPerformed` is `['signature', 'hashedUris']`, no status
    has a code starting `assertion.dataHash`, the failures are exactly
    `[assertion.hashedURI.mismatch]` on `c2pa.hash.data`, `Invalid`; and
    c2patool's recorded failures for `exclusions-overlap` are a strict
    superset (it evaluates the data hash anyway: `.mismatch`) — the
    divergence is this decision, and the verdict is the same

- **AC5 — no manifest: not valid, not an error**
  - Given `fixture-unsigned.{jpg,png,webp}`
  - When verified
  - Then `format` is right, `hasManifest` false, `store` null, no
    statuses, `checksPerformed` `[]`, `state` `Invalid`; `toArray()` has
    `active_manifest` `null`, `manifests` `[]`, `has_manifest` false;
    and `ManifestStoreParser::fromJson(toJson())` gives `hasManifest()`
    false (c2patool: `Error: No claim found`, exit 1)

- **AC6 — an unknown format is an error, and nothing is read past the magic bytes** *(required: error / malformed input)*
  - Given `jpeg/not-a-jpeg.bin` (`This is not a JP…`), an empty
    `php://memory` stream, and a stream of eight bytes `89 50 4E 47 0D
    0A 1A` + `00` (a PNG signature with its last byte wrong)
  - When verified
  - Then each gives `format` `unknown`, `hasManifest` false, exactly one
    status `general.error` on `self#jumbf=/c2pa` whose explanation shows
    the bytes found (hex, at most twelve), `Invalid`; and the stream's
    position afterwards is 0 (c2patool: `Error: Unsupported file type`)

- **AC7 — the parsers' faults become statuses with their codes and urls**
  - Given `jpeg/truncated-in-piece-2.jpg` (a `ContainerException`),
    `jumbf/lbox-zero.png` (a `JumbfException`),
    `cbor/claim-duplicate-key.png` (a `ManifestException` carrying
    `claim.cbor.invalid`; amendment 6), `claim/second-claim.png` (`claim.multiple`),
    `claim/claim-no-signature.png` (`claim.malformed`),
    `claim/no-manifest.png` (`claim.missing`) and `claim/json-broken.png`
    (`assertion.json.invalid`)
  - When verified
  - Then each gives `hasManifest` true, exactly one status, `Invalid`,
    `checksPerformed` `[]`: the first two `general.error` on
    `self#jumbf=/c2pa` with the exception's message; the others the
    `ManifestException`'s code, on `self#jumbf=/c2pa/<label>/c2pa.claim.v2`
    for the claim faults where the label is known, on
    `self#jumbf=/c2pa` for `claim.missing`, and for `json-broken` on
    `self#jumbf=/c2pa/contentauth:urn:uuid:4d971750-1db4-4492-a87c-5c3e7ed33efc/c2pa.assertions/stds.schema-org.CreativeWork`
    — the code equal to c2patool's `assertion.json.invalid` (SPEC-010
    AC7, closed)

- **AC8 — the report's shape, and the sister parser reads it**
  - Given the reports of AC1 (PNG) and AC2 (PNG)
  - When `toArray()` runs
  - Then its keys are exactly `active_manifest`, `manifests`,
    `validation_results`, `validation_state`, `validation_status`,
    `format`, `has_manifest`, `checks_performed`; the first five have
    the shape of `tests/Fixtures/c2patool/png.json` (same keys under
    `manifests.<label>` as `ManifestStore::toArray()` gives, same three
    lists under `validation_results.activeManifest`); and
    `ManifestStoreParser::fromJson(toJson())` returns, for the PNG, the
    same `softwareAgents()`, `digitalSourceTypes()`, `isAiGenerated()`,
    `validationState()` and `activeManifestLabel()` as it returns for
    `png.json` itself — and `isTrusted()` false on both

- **AC9 — end to end, the file is streamed**
  - Given the 48 MiB temporary file of SPEC-012 AC9 (the PNG fixture
    plus 48 × 1 MiB), and `memory_get_peak_usage()` read before the call
  - When verified with the default limits
  - Then `state` `Invalid` with `assertion.dataHash.mismatch` as the only
    failure, `checksPerformed` all three, and the peak grew by less than
    4 MiB

- **AC11 — a store with more than one manifest is refused until M7** *(amendment 5, decided by Maurice van Loon 2026-09-21 after step 36: fail closed)*
  - Given the official test files (`tests/Fixtures/public-testfiles/`,
    step 36) verified with `trust/full.settings.json`: the nine with two
    or more manifests (`CACA`, `CACAICAICICA`, `CAIAIIICAICIICAIICICA`,
    `CAICA`, `CAICAI`, `CICA`, `CICACACA`, `CIE-sig-CA`, `E-clm-CAICAI`,
    `E-uri-CIE-sig-CA`), and `C` with one
  - When verified
  - Then every multi-manifest file carries one `general.error` on
    `self#jumbf=/c2pa` whose explanation gives the manifest count and
    says that ingredient manifests are not validated before M7, the
    checks on the active manifest still run (`checksPerformed`
    complete), and `state` is `Invalid` — including the eight c2patool
    calls `Trusted` and `E-uri-CIE-sig-CA`, which is tampered only in
    its ingredient manifest and was `Trusted` here before this rule;
    `C` has no such status
  - And the whole official corpus (24 files with a c2patool JSON, and
    `A`/`I` without) is a second drift alarm: `state` equals c2patool's
    except where this rule (`Invalid` for the eight) or the missing
    timestamp (M6: the three `truepic-*` files `Invalid` with
    `signingCredential.expired` where c2patool says `Valid`) makes it
    stricter — each exception named in the test, to be removed by the
    milestone that closes it

- **AC12 — the oracle's own fixtures are a third drift alarm, and a CAWG identity assertion is refused until it is validated** *(amendments 5 and 7, step 39)*
  - Given the 17 c2pa-rs fixtures with a c2patool JSON
    (`tests/Fixtures/c2pa-rs/`, `tests/Fixtures/c2patool/c2pa-rs/`),
    verified with `trust/full.settings.json`
  - When verified
  - Then `state` equals c2patool's on every file except where this
    verifier is stricter on purpose, each named in the test: more than
    one manifest (`CACA`, `CACAE-uri-CA`, `CIE-sig-CA`,
    `legacy_ingredient_hash`, `update_manifest`, `ocsp`,
    `ocsp_with_assertion` — M7), validity judged at now (`ocsp`,
    `ocsp_with_assertion`: `signingCredential.expired` — M6), a remote
    manifest c2patool fetched over the network (`cloud`: `hasManifest`
    false here, by design, forever), and a `cawg.identity` assertion
    (`C_with_CAWG_data`: c2patool validates the identity's own credential
    and finds it untrusted, so `Valid`; this verifier does not validate
    it and, rather than say `Trusted` on a credential it has not looked
    at, adds a `general.error` naming the assertion and is `Invalid` — a
    later spec on CAWG identity assertions removes the name)

- **AC10 — the drift alarm: every recorded c2patool JSON, state and failures**
  - Given every file under `tests/Fixtures/c2patool/` with a JSON (the
    four fixtures and the eighteen variants), each with its carrier
    (`fixture-signed.*`, `public-testfiles/…`, `binding/*.png`,
    `cose/*.png`, `claim/json-broken.png`)
  - When each carrier is verified
  - Then, per file, `validation_state` equals c2patool's; and after
    *normalising both sides by the divergences already recorded* —
    theirs minus the codes this verifier does not emit yet
    (`signingCredential.untrusted`, M5; `assertion.required.missing`,
    `assertion.action.redacted`, later specs); ours with
    `assertion.dataHash.malformed` read as `assertion.dataHash.mismatch`
    (SPEC-012 AC5/AC6), `algorithm.unsupported` read as the
    `.mismatch` of its box (`assertion.hashedURI.mismatch` for an
    assertion entry, SPEC-011 AC7; `assertion.dataHash.mismatch` for the
    data hash, SPEC-012 AC7), and the codes c2patool cannot emit
    dropped (`general.error`; `assertion.undeclared`, where it exits) —
    our failure set is a **subset** of theirs for every file, and
    **equal** for every file where `checksPerformed` is complete and no
    status was dropped. The subset-only files are named in the test and
    are exactly the two decided divergences: the data hash skipped after
    a hashed-URI mismatch where c2patool's data hash *failed*
    (decision 1: `exclusions-overlap`, `hashed-uri-truncated`,
    `hash-as-text`, `exclusions-too-many`, `claim-alg-sha1` — on
    `hashed-uri-changed` and `hashed-uris-two-changed` c2patool's data
    hash matched, so the failure sets are equal although the check was
    skipped) and a parse fault that stops this verifier where c2patool
    goes on (`json-broken`). The
    test prints file, ours and theirs side by side on failure, so that a
    future c2patool version's drift is legible

- **AC19 — a hard binding listed only in `gathered_assertions` is none** *(amendment 13; C2PA 2.4 §10.2.2)*
  - Given `absence/hash-data-gathered.png` (step 48): a signed manifest
    whose `c2pa.hash.data` is referenced from `gathered_assertions` and
    not from `created_assertions`. Verified without settings and with its
    throwaway root as the anchor
  - When `Verifier::verify()` runs
  - Then both times: `Invalid`, exactly one `claim.hardBindings.missing`
    whose explanation names `gathered_assertions` and §10.2.2,
    `claimSignature.validated` (the signature is not the fault), and no
    `assertion.dataHash.*` (the binding is not read). Recorded next to
    it: `c2patool` 0.27.22 said `Trusted` under the root, and 0.28.0
    exits with *"claim missing hard binding"*. The control
    (`absence/no-thumbnail.png`, the same family with the binding in
    `created_assertions`) stays `Trusted`.

- **AC20 — a CAWG identity assertion is refused under an instance label too** *(amendment 24; required: error path)*
  - Given a signed PNG under a throw-away root whose active manifest
    carries an assertion labelled `cawg.identity__1`, and its control
    without that assertion, both verified with the root as the anchor
  - When `Verifier::verify()` runs
  - Then the first is `Invalid` with exactly one `general.error` on
    `self#jumbf=/c2pa/<label>/c2pa.assertions/cawg.identity__1`, not
    scoped to an ingredient, next to `claimSignature.validated` and
    `signingCredential.trusted`; the control is `Trusted`. Recorded next
    to it: `c2patool` 0.28.3 on the same file says `Invalid`

## References

- Specification: C2PA 2.4 §15.3 (the validation algorithm: locate the
  active manifest, validate the claim, its signature, its assertions,
  its hard binding — in that order), §15.2.1 (results as a consolidated
  set, one `validation_state`), §15.10.3 / §15.12.1 (the assertion and
  data-hash checks as SPEC-011/012 implemented them). Read 2026-09-21.
- Oracle: `c2patool 0.27.22` — every JSON under
  `tests/Fixtures/c2patool/` (steps 14, 21, 23, 24, 26); the drift alarms
  (AC10–AC13, AC17) compare with `c2patool` 0.29.1 since amendment 27,
  under `tests/Fixtures/c2patool/0.29.1/`; its exit
  messages on `fixture-unsigned.*` (`Error: No claim found`) and
  `jpeg/not-a-jpeg.bin` (`Error: Unsupported file type`), measured
  2026-09-21 in step 28's preparation; its behaviour after a signature
  failure (`hashed-uri-truncated.json`: `claimSignature.mismatch`,
  `assertion.hashedURI.mismatch`, `assertion.dataHash.mismatch`) and
  after a hashed-URI failure (`exclusions-overlap.json`: it evaluates
  the data hash anyway); the sister library's `ManifestStoreParser`
  (`provemark/content-credentials`, dev dependency since SPEC-010).
- Reasoned: continuing after a signature failure (the oracle does; a
  failure on top of a failure changes nothing; the reader learns more);
  the skip after a hashed-URI failure (SPEC-011 decision 1, Maurice,
  2026-09-21 — the one place this verifier reports *less* than c2patool,
  by design: a data hash from an unvouched assertion proves nothing
  either way); "no manifest" as `Invalid` without statuses rather than
  an error (the file was read and understood; it carries nothing); an
  unknown format as an error (the file was not understood).

## API sketch

```php
// namespace Provemark\C2paVerifier\Container;
final readonly class FormatDetector
{
    /** @param resource $stream  @return 'jpeg'|'png'|'webp'|null  the stream is rewound afterwards */
    public function detect($stream): ?string;
}

// namespace Provemark\C2paVerifier\Verifier;

final readonly class Verifier
{
    public function __construct(
        private FormatDetector $formats = new FormatDetector,
        private JpegManifestStoreExtractor $jpeg = new JpegManifestStoreExtractor,
        private PngManifestStoreExtractor $png = new PngManifestStoreExtractor,
        private WebpManifestStoreExtractor $webp = new WebpManifestStoreExtractor,
        private JumbfParser $jumbf = new JumbfParser,
        private ClaimSignatureCheck $signature = new ClaimSignatureCheck,
        private HashedUriCheck $hashedUris = new HashedUriCheck,
        private DataHashCheck $dataHash = new DataHashCheck,
    ) {}

    /** @param resource $stream  readable and seekable */
    public function verify($stream): VerificationReport;
}

final readonly class VerificationReport
{
    public function __construct(
        public string $format,          // jpeg | png | webp | unknown
        public bool $hasManifest,
        public ?ManifestStore $store,
        public ValidationResult $result,
    ) {}

    /** @return array<string, mixed>  c2patool's five keys plus format, has_manifest, checks_performed */
    public function toArray(): array;
    public function toJson(): string;
}

// namespace Provemark\C2paVerifier\Manifest;   (SPEC-007 amendment 3)
final class ManifestException extends \RuntimeException
{
    public function __construct(string $message, public readonly StatusCode $status = StatusCode::GeneralError, ?\Throwable $previous = null, public readonly ?string $url = null) {}
}
```

## Open questions

- Non-blocker: whether `verify()` should also accept a path. No: the
  caller opens the file, the verifier never does I/O it was not handed;
  a convenience wrapper can live in the CLI spec.
  *Status 2026-10-08 (step 279):* a design question, no verdict.
- Non-blocker: the name of the no-manifest outcome. `hasManifest` false
  with an `Invalid` result, rather than a third `ValidationState`: c2pa
  has no such state, and a consumer that only looks at
  `validation_state` must not see `Valid`.
  *Status 2026-10-08 (step 279):* about a verdict, fail closed: a file without a manifest is `Invalid`, never `Valid`.
- Non-blocker: AC10's list of "not yet emitted" codes will shrink with
  M5 and M6; each of those specs amends this criterion when it starts
  emitting one.
  *Status 2026-10-08 (step 279):* a process question, no verdict; done as M5 and M6 emitted the codes.

## Amendments

1. **2026-09-21, step 28, while writing the tests** — AC10's list of
   subset-only files named `hashed-uri-changed` and
   `hashed-uris-two-changed`; the recorded JSON shows c2patool's data
   hash *matched* on both (a match is not a failure), so their failure
   sets are equal to ours although the data hash was skipped. The list
   now holds the five files where c2patool's data hash failed, plus
   `json-broken`. Nothing else changed.
2. **2026-09-21, step 29, at implementation** — Deptrac: `Verifier` may
   see `Support` (`Bytes::hex()` for the unknown-format message). The
   Scope said "may already see everything"; the ruleset predated
   `Support` (SPEC-004 amendment 1) and did not list it. No criterion
   changed.
3. **2026-09-21, defined in SPEC-014 and approved with it** — `Verifier::verify($stream, ?TrustSettings $settings = null)`: with settings whose `verify_trust` is true, `ChainCheck` runs after the signature check and `checks_performed` gains `trust`; without, the report is what it was. `VerificationReport::toArray()` omits `validation_status` when there is no failure, as c2patool 0.27.22 does (measured in step 30: every `Trusted` JSON lacks the key); AC8's test asserts both key lists. No criterion changed in outcome.
4. **2026-09-21, step 35, with SPEC-014/015** — `checksPerformed` is now `['signature', 'certificate', 'trust', 'hashedUris', 'dataHash']` on a file verified without settings (the certificate profile always, the trust check with no anchors), and every such file carries `signingCredential.untrusted` — so AC1–AC4, AC8 and AC9's expectations gained that code and `validation_status` is always present without settings; AC10's not-yet-emitted list lost `signingCredential.untrusted`. Steps 6–7 of the Scope read with those two checks inserted after step 4. No verdict changed: `untrusted` alone keeps `Valid` (SPEC-014).
5. **2026-09-21, step 38b, decided by Maurice van Loon after step 36** *(confirmed by Maurice van Loon, 2026-09-22)* — until M7 validates ingredient manifests, a store holding more than one manifest is `Invalid` with a `general.error` on `self#jumbf=/c2pa` (AC11). The official test file `E-uri-CIE-sig-CA.jpg` is tampered only in an ingredient manifest and was `Trusted` here, `Invalid` at c2patool — the one direction the brief calls the risk that counts; eight correctly-`Trusted` multi-manifest files become `Invalid` for the interim, named in the test so that M7 must bring them back. The Scope's "today only the active manifest is checked" now fails closed instead of silently.
6. **2026-09-21, step 39, with SPEC-006 amendment 2 (indefinite lengths)** — AC7's CBOR-fault example is `cbor/claim-duplicate-key.png` instead of `claim-indefinite-array.png`, which decodes now. No outcome changed.
7. **2026-09-21, step 39, with the c2pa-rs corpus** *(confirmed by Maurice van Loon, 2026-09-22)* — a manifest whose assertion store holds a `cawg.identity` assertion is `Invalid` with a `general.error` on the assertion's URI until a spec validates CAWG identity assertions: c2pa-rs's `C_with_CAWG_data.jpg` carries one whose own X.509 credential c2patool checks and finds untrusted (`Valid`, not `Trusted`); this verifier saw only an assertion whose hashed URI matched and said `Trusted` — more lenient than the oracle on a credential it never examined, the same shape as the ingredient case of amendment 5 and treated the same way. AC12 added, with the third drift alarm. For Maurice's confirmation.
8. **2026-09-22, step 42b, with SPEC-017** — the timestamp check runs first on the active manifest and its statuses head the list, `timestamp` heads `checksPerformed` when a `sigTst`/`sigTst2` header is present (c2patool lists `timeStamp.*` before everything else; AC1's Adobe file now reports `timestamp, signature, certificate, trust, hashedUris, dataHash`); the certificate profile receives the trusted timestamp's time and a reason; `signature_info` carries `time` when the token validated. AC1's oracle-presence loop skips `timeStamp.untrusted`, the one divergence by design (ADR-0004: c2patool says `trusted` without an anchor). The drift-alarm lists `SPEC013_PUBLIC_NO_TIMESTAMP` and `SPEC013_RS_NO_TIMESTAMP` are `SPEC013_PUBLIC_TSA_NOT_CONFIGURED` (the three Truepic files) and `SPEC013_RS_TSA_NOT_CONFIGURED` (`ocsp`, `ocsp_with_assertion`, `exp-test1`): expired at now here because their TSAs reach no anchor in the settings the alarm runs with; SPEC-017 AC6/AC10 show the anchor removes it. AC12's comment "exp-test1 is expired at c2patool too" was wrong and is gone.
9. **2026-09-22, step 44, found by the writers corpus (step 43)** *(confirmed by Maurice van Loon, 2026-09-22)* — (a) A file that declares a *remote* manifest (C2PA 2.4 §11.4: XMP `dcterms:provenance` with the manifest's URL) and embeds none was reported as if it had no Content Credentials at all. The report now carries `remote_manifest` — the declared URL — next to `has_manifest: false` when the first 8 MiB of the file hold an XMP `dcterms:provenance="…"` whose value is an `http(s)` URL of printable ASCII (at most 2048 bytes; anything else is not reported: a note, not a verdict). Nothing is fetched, ever; the state stays what a store-less file gets. AC14 added (`cloud.jpg`, `cloudx.jpg`, the Photoshop file; the unsigned fixtures and `adobe-20220124-A` without the key). (b) `tests/Fixtures/writers/` is the fourth drift alarm (`SPEC013_WRITERS_CORPUS` in `tests/Pest.php`, AC13) with the named exceptions `_MULTI` (`c2pa-rs-cawg_ica`), `_REMOTE` (the Photoshop file) and `_TSA_NOT_CONFIGURED` (`amazon-20240925-titan-g1`: its signer expired 2025-08-14, its DigiCert TSA reaches no anchor without settings).
10. **2026-09-22, step 47, a wrong `Valid` found by reasoning in step 46** *(confirmed by Maurice van Loon, 2026-09-22)* — the data-hash check ran "only if `c2pa.hash.data`'s hashed URI matched". A manifest with *no* `c2pa.hash.data` has no such URI, so the check never ran and nothing said `claim.hardBindings.missing`: `binding/no-hard-binding.png` — the PNG fixture's manifest with the hard-binding assertion removed, `created_assertions` holding the actions assertion, and the claim re-signed with a throw-away hierarchy (`bin/make-no-hard-binding-variant.php`) — was **`Valid`** here, **`Trusted`** with its root as anchor; c2patool refuses it ("Error: claim missing hard binding", exit 1). No writer in any corpus omits the binding, which is why 68 real files and 70 870 fuzzed ones never showed it. The rule is now: the data-hash check runs *unless* the claim declares a `c2pa.hash.data` whose hashed URI is `assertion.hashedURI.mismatch` (the assertion is not what the signer saw and the file is already refused); absent, present, `algorithm.unsupported` or anything else → it runs, and `DataHashCheck` says `claim.hardBindings.missing`, `assertion.multipleHardBindings` or `general.error` (bmff) as SPEC-012 specifies. AC15 added (the new variant, with and without its anchor; the relabelled `hard-binding-missing` now names the code beside its broken signature; a hashed-URI mismatch still skips the data hash). One side effect measured: `variants/claim-alg-sha1` (`algorithm.unsupported` on its `hash.data` entry) now runs the data hash and reports `assertion.dataHash.mismatch` as c2patool does — its failure set equals the oracle's and it leaves `SPEC013_SUBSET_ONLY`.

11. **2026-09-22, step 56b, lifted by SPEC-021** *(confirmed by Maurice van Loon, 2026-09-22)* — amendment 5's refusal
    ("a store with more than one manifest is `Invalid` until M7") is
    removed: SPEC-021 validates the manifests an ingredient assertion
    names — their box hash and everything the active manifest gets except
    the data hash — so a fault in one of them is now seen and reported
    rather than refused unseen. What still refuses a store by name: a
    `c2um` update manifest (SPEC-005 AC13, until SPEC-022), a CAWG
    identity assertion (amendment 7), a claim with `redacted_assertions`
    (SPEC-011's rule, kept by SPEC-021), and the graph's bounds
    (SPEC-020). AC11 and AC12 change with it.

12. **2026-09-22, step 59, a fifth drift alarm** — the coverage matrix
    (`tests/Fixtures/matrix/`) joins the four corpora: the three unsigned
    fixtures signed with all seven signature algorithms in all three
    formats, plus two files whose data hash is sha384 and sha512. It was
    added because a measurement of what the corpora actually cover showed
    Es512, Ps384, Ps512 and Ed25519 in **no file at all**, sha384 in one
    variant and sha512 in none, and WebP in exactly one file — our own.
    AC16 asserts the coverage itself (every algorithm, every format),
    AC17 compares state, failure codes and `signature_info` with
    c2patool's JSON with and without the test roots, AC18 the two trust
    answers. No rule of this spec changed.

13. **2026-09-24, step 118, decided by Maurice van Loon** — a hard binding
    referenced only from `gathered_assertions` is not the manifest's own.
    C2PA 2.4 §10.2.2: `created_assertions` *"shall contain, at minimum, a
    reference to an assertion that represents a hard binding"*. Step 48 had
    built this file for the absence audit and accepted it, because `c2pa-rs`
    0.90.22 did not look at where the binding sat (*"placement is
    attribution, not validated"*). `c2pa` 0.91.0 does, and refuses the file
    outright. This verifier now reports `claim.hardBindings.missing` for
    it, the code §15.10.1.2 uses for a manifest without its own binding,
    and does not read the gathered one. A v1 claim has one list, read as
    created, so it is unaffected. So is the update-manifest path, which
    looks the binding up in the parent it finds.

    **Weight A: one variant goes from `Valid`/`Trusted` to `Invalid`.** No
    real file in the corpus lists its binding as gathered. Bytes were never
    at risk: the gathered binding was verified, and it matched. What was
    wrong was calling a manifest valid that the specification calls
    malformed.

    Confirmed by Maurice van Loon, 2026-09-24 (step 120).

14. **2026-09-24, step 129b, with SPEC-035's implementation** — AC10's
    list of *not yet emitted* codes loses `assertion.action.redacted`, as
    the non-blocker foresaw. `SPEC013_NOT_YET` keeps only
    `assertion.required.missing`. The drift alarm now compares
    `assertion.action.redacted` too. It passes on
    `variants/claim-redacted`, where both sides report it on the same URI.

    **Weight C: the alarm got stricter; no verdict changed.**

    Confirmed by Maurice van Loon, 2026-09-24 (step 129).

15. **2026-10-05, step 208, with SPEC-055's implementation** — the
    report's `format` gains the value `wav`: a stream that starts with
    `RIFF` and has the form type `WAVE` is read as a WAV (SPEC-055 AC14).
    The unknown-format explanation now reads *"not a JPEG, PNG, WebP, WAV
    or ISOBMFF signature"*. AC6's criterion is unchanged: it asserts the
    code, the URL and the bytes shown, not the list of formats. The
    `Verifier` constructor gains its WAV extractor as the **last**
    parameter, so a caller passing the others by position is not moved.
    One existing file changes verdict: `webp/riff-not-webp.webp` (form
    type `WAVE`) is now `wav`, `Invalid` with `assertion.dataHash.mismatch`,
    where it was `unknown` with `general.error`; `c2patool` 0.27.22 gives
    the same as now (SPEC-055 AC17).

    **Weight B: a new value in the report, and one verdict moved towards `c2patool`.**

    Confirmed by Maurice van Loon, 2026-10-05 (step 209).

16. **2026-10-05, step 214, proposed (review finding 3 of step 213)** —
    `hasManifest` is `true` after a container fault only when the
    extractor had reached the store. Today every `ContainerException`
    sets it, so a broken but unsigned file says it has a manifest.

    - The RIFF walk (WebP, WAV) reports whether it had read a `C2PA` chunk
      header before the fault (SPEC-003 amendment 3, AC18). When it had
      not, the report is `hasManifest` false, `Invalid`, one
      `general.error` naming the fault: the file is malformed, and
      `c2patool` errors on it too, so the fault stays visible; it is just
      not a fault in Content Credentials.
    - The other extractors (JPEG, PNG, ISOBMFF) keep reporting `true` on
      every fault, unchanged. Whether they have the same problem is not
      measured; it is named here as an open point, not fixed in passing.
    - Files whose report changes (`hasManifest` true → false, verdict and
      message unchanged): `webp/` and `wav/` `truncated-between-chunks`,
      `truncated-in-c2pa` and `riff-size-plus-one` (the size check runs
      before any chunk is read), and `wav-writers/c2pa-rs-sample3.invalid.wav`.

    **Weight B: a field in the report changes meaning for RIFF files.**

    Approved by Maurice van Loon, 2026-10-05 (step 215).

17. **2026-10-05, step 218, proposed** — a correction and a consequence
    of SPEC-003 amendment 4.

    - **Correction.** Amendment 16 said of a RIFF fault before the store
      that "`c2patool` errors on it too". For `riff-size-plus-one` that is
      false: `c2patool` reads the manifest there and reports `Invalid`
      with `assertion.dataHash.mismatch` (step 204, measured again in
      step 217). Step 214's note had it right; the amendment's sentence
      did not. Under amendment 4 this file reaches the store again, so
      the sentence no longer applies to it.
    - **Consequence.** `hasManifest` becomes `true` again for
      `riff-size-plus-one` and `truncated-in-c2pa` (WebP and WAV) and for
      any signed RIFF file cut short after its `C2PA` chunk header, with
      the same `Invalid` and `general.error`. `truncated-between-chunks`
      and `wav-writers/c2pa-rs-sample3.invalid.wav` stay `false`. AC7's
      amendment-16 test changes with it.

    **Weight B: a field in the report, for one more class of RIFF files.**

    Approved by Maurice van Loon, 2026-10-05 (step 219).

18. **2026-10-05, step 222, proposed** — amendment 16's rule for every
    container: after a container fault, `hasManifest` is the extractor's
    `storeReached`, for JPEG, PNG and ISOBMFF too (SPEC-001 amendment 5,
    SPEC-002 amendment 3, SPEC-026 amendment 3). Step 221 measured the
    open point amendment 16 named: an unsigned JPEG, PNG or MP4 with a
    container fault said it had a manifest; `c2patool` gives a parse error
    on each, or, for an MP4 cut short, finds no claim.

    Files whose report changes (`hasManifest` true → false, verdict and
    message unchanged): `jpeg/rst-before-sos.jpg`,
    `jpeg/truncated-between-segments.jpg`, `jpeg/truncated-in-app0.jpg`,
    `png/truncated-between-chunks.png`, `isobmff/largesize-missing.mp4`.
    A JUMBF, CBOR or manifest fault is not a container fault and keeps
    `hasManifest` true. The ISOBMFF walk's leniency for a truncated last
    box is not part of this amendment.

    **Weight B: a field in the report, for JPEG, PNG and ISOBMFF.**

    Held by AC7. Approved by Maurice van Loon, 2026-10-05 (step 223).

19. **2026-10-05, step 228, with SPEC-056's implementation** — the
    report's `format` gains `mp3`: an ID3v2 tag followed by MPEG audio, or
    MPEG audio from the first byte (SPEC-056 AC13). Detection reads past the
    twelve-byte probe for an ID3 tag: one seek to the tag's end and four
    bytes there; the stream is rewound afterwards, as AC6 requires. The
    unknown-format message names MP3. The `Verifier` constructor gains the
    MP3 extractor as its last parameter. No existing file changes verdict
    (the corpus, with the message normalised: identical).

    **Weight B: a new value in the report.**

    Confirmed by Maurice van Loon, 2026-10-05 (step 229).

20. **2026-10-05, step 237, with SPEC-057's implementation** — the
    report's `format` gains `flac` (SPEC-057 AC4); the unknown-format
    message names FLAC; `flac` is routed to the MP3 extractor, so the
    constructor does not change. No existing file changes verdict (the
    corpus against step 233: identical).

    **Weight B: a new value in the report.**

    Confirmed by Maurice van Loon, 2026-10-05 (step 238).

21. **2026-10-05, step 241, with SPEC-058's implementation** — the
    report's `format` gains `avi`; the unknown-format message names AVI;
    the `Verifier` constructor gains the AVI extractor as its last
    parameter. The RIFF walk's two-C2PA message takes its article from the
    form's name ("an AVI", "a WAV"). No existing file changes verdict.

    **Weight B: a new value in the report.**

    Confirmed by Maurice van Loon, 2026-10-05 (step 242).
22. **2026-10-06, step 259, with SPEC-059's implementation** — the
    report's `format` gains `gif`; the unknown-format message names GIF;
    the `Verifier` constructor gains the GIF extractor as its last
    parameter. No existing file changes verdict (the corpus has no GIF).

    **Weight B: a new value in the report.**

    Approved with SPEC-059 (its open question 4) by Maurice van Loon,
    2026-10-06.
23. **2026-10-07, step 268, with SPEC-060's implementation** — the
    `Verifier` constructor gains `?PlainTextManifestStoreExtractor $text`
    as its last parameter, `null` by default: text off, every report as
    before (SPEC-060 AC2). With text on, a stream `FormatDetector` does not
    claim and that is valid UTF-8 is read as text, and the report's
    `format` is `text`. The unknown-format message is unchanged. No
    existing file changes verdict.

    **Weight B: a new value in the report, only when the caller asks.**

    Approved with SPEC-060 (its open question 6) by Maurice van Loon,
    2026-10-07.
24. **2026-10-29, step 502, found by the security review before 0.10.0.**
    Amendment 7's refusal knew a CAWG identity assertion by its label
    only when that label was `cawg.identity` or began with
    `cawg.identity.`. C2PA 2.4 §6.2.2 and §6.4 let a further instance of
    an assertion type carry `__n` after its label, and every other check
    here strips it first (`HardBindings::baseLabel()`, `ActionsCheck`).
    `cawg.identity__1` was therefore not refused: a trusted signer's file
    carrying one, with a credential this verifier never looked at, was
    `Trusted`; `c2patool` 0.28.3 says `Invalid`
    (`assertion.required.missing`). The refusal now reads the base label,
    `__n` removed, and refuses `cawg.identity` and every label beginning
    with `cawg.identity.`, an instance of either included. Which
    manifests it covers besides the active one is SPEC-021 amendment 8.
    New criterion AC20.

    **Weight A.** Files that were wrongly `Trusted` become `Invalid`. The
    two corpus files with a CAWG identity assertion (`C_with_CAWG_data`,
    `c2pa-rs-cawg_ica`) are `Invalid` already and must not move.

    Approved by Maurice van Loon, 2026-10-29 (step 502).

25. **2026-11-22, step 554, the drift alarms move to `c2patool` 0.29.0**
    *(approved by Maurice van Loon, 2026-11-22)* — AC10 to AC13 and AC17
    compared with `c2patool` 0.27.22's answers, recorded in September. A
    change in later versions went unseen by them. Decided on 2026-11-10:
    move them in one step to the next stable version.
    - **The answers.** `c2patool` 0.29.0 (`c2pa` 0.92.0) was run on the
      116 recorded files, each with the settings its criterion verifies
      with: none for AC10 and AC13, `trust/full.settings.json` for AC11
      and AC12, none and `matrix/test-roots.settings.json` for AC17. The
      answers are under `tests/Fixtures/c2patool/0.29.0/`, with the same
      paths as the 0.27.22 answers. Those stay, because other criteria
      read them for what they recorded (a manifest's shape, a hash, a
      url). `DRIFT_ORACLE` in `tests/Pest.php` names the version.
    - **What moved.** 111 of 116 are the same in state and failure codes.
      - The three Truepic files (AC11) go from `Valid` to `Invalid` with
        `assertion.dataHash.mismatch`, the exclusion that holds the store
        and other bytes (SPEC-012 amendment 7). They were `Invalid` here
        already, with `signingCredential.expired` too.
      - `adobe-20260304-photoshop-remote-manifest` (AC13) goes from
        `Valid` to `Invalid`: `c2patool` fetches the remote manifest and
        finds the data hash broken. Nothing is fetched here.
      - `C_with_CAWG_data` (AC12) reports
        `cawg.x509.credential.untrusted` where it reported
        `signingCredential.untrusted`. Its state is unchanged.

      No file is more lenient in 0.29.0. No named exception is lifted,
      and none is added.
    - **AC11 and AC13 now say why.** For the Truepic files AC11 asserts
      the oracle's `Invalid` and its `assertion.dataHash.mismatch`. For the
      remote manifest AC13 asserts the oracle's `Invalid`. Both were red
      against the 0.27.22 answers and are green against 0.29.0's.
    - **Seen red.** In each alarm, one oracle state changed by hand
      turned it red; restored, it is green.

26. **2026-12-08, step 601, with SPEC-093's implementation** — the
    report's `format` gains `tiff` (TIFF and BigTIFF, either byte order;
    a DNG is a TIFF here); the unknown-format message names TIFF; the
    `Verifier` constructor gains the TIFF extractor as its last parameter.
    A TIFF's data hash is checked with the TIFF allowance (SPEC-069
    amendment 2). No existing file changes verdict (the corpus has no
    TIFF that was read before: every one was *unsupported file type*).

    **Weight B: a new value in the report.**

    Approved with SPEC-093 (its open question 7) by Maurice van Loon,
    2026-12-08.

27. **2026-12-16, step 609, the drift alarms move to `c2patool` 0.29.1**
    *(approved by Maurice van Loon, 2026-12-16)* — `c2patool` 0.29.1
    (`c2pa` 0.92.8) was run on the 116 recorded files of amendment 25, each
    with the same settings. The answers are under
    `tests/Fixtures/c2patool/0.29.1/`. They replace 0.29.0's, which nothing
    but the alarms read; `DRIFT_ORACLE` names the version.
    - **Control.** 0.29.0, run again the same way, gave 115 of its 116
      recorded answers byte for byte. The other one is the remote Photoshop
      file: its signing certificate has expired since, so its answer now has
      `signingCredential.expired`.
    - **What moved.** No state and no failure code. The three Truepic files
      and the remote Photoshop file lose `assertion.dataHash.match`, which
      0.29.0 reported beside `assertion.dataHash.mismatch`. This verifier
      never reported both.
    - No file is more lenient in 0.29.1, no named exception changes, and no
      criterion's expectation moves.

28. **2026-12-16, step 616, found by an independent review** *(approved by
    Maurice van Loon, 2026-12-16)* — amendment 13's rule, that a hard
    binding listed only in `gathered_assertions` is not one the claim makes
    (C2PA 2.4 §10.2.2), now holds for the box hash too. It named the data
    and BMFF hashes only, so a JPEG with a gathered `c2pa.hash.boxes` that
    matched was `Trusted`, in every release that reads the box hash up to
    `0.13.0`. `c2patool` 0.29.1 refuses the file (*"claim missing hard
    binding"*); here it is `claim.hardBindings.missing`. The bytes did match
    what the signer hashed; what was missing is the signer's word that this
    is the binding.

    There is now one answer to "is this label a hard binding",
    `HardBindings`, whoever asks. Pinned by
    `tests/Unit/Verifier/BindingKindTest.php`.

    **Weight A**: a verdict moves to `Invalid`, on one new probe.

29. **2026-12-20, step 628, with SPEC-095 amendment 5** — amendment 7's
    refusal (AC12, AC20) is lifted for a `cawg.identity` assertion that
    carries an identity claims aggregation credential this verifier
    validates in full (SPEC-095 amendments 1–4). It stays, with an
    explanation naming the reason, for every assertion SPEC-095 does not
    validate: an envelope that does not parse, another `sig_type`, an
    `expected_*` field, a reference to another identity assertion or to
    another manifest, a `sigTst2` or a `credentialStatus`. AC12's
    `C_with_CAWG_data` (`cawg.x509.cose`) and AC20's `cawg.identity__1`
    (not the map of §5.2) keep their refusal. The writers-corpus rule of
    AC13 lets a `cawg.ica.*` or `cawg.identity.*` failure stand where
    `c2patool` has none, since both are this verifier being stricter by
    name (SPEC-095 amendment 2).

    **Weight A**: verdicts keep their state but change their reason; a
    file whose only ICA failure is `untrusted_issuer` could now be
    `Valid` (none in the corpus).

    Approved with step 628 by Maurice van Loon, 2026-12-20 ("ja, bouw
    628").

30. **2026-12-28, step 659, with SPEC-095 amendment 21.** No CAWG identity
    assertion is refused any more: an unknown `sig_type` is
    `cawg.identity.sig_type.unknown`, one that is not the map of CAWG 1.4
    §5.2 `cawg.identity.cbor.invalid`, both failures from the envelope
    check. Amendment 24's rule holds through them: under an instance label
    (`cawg.identity__1`) the identity is judged as under the plain one, and
    AC20's file is `Invalid` with `cawg.identity.cbor.invalid` on
    `cawg.identity__1` where it had `general.error`. Confirmed by Maurice van
    Loon, 2026-12-28.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Verifier/VerifierTest.php :: AC1: the four fixtures, front door: Valid, three checks, and the report is c2patool's / SPEC-013 | src/Verifier/Verifier.php :: verify(), check(); src/Verifier/VerificationReport.php :: toJson() |
| AC2 | tests/Unit/Verifier/VerifierTest.php :: AC2: one changed pixel byte, front door: Invalid with assertion.dataHash.mismatch / SPEC-013 | src/Verifier/Verifier.php :: check() |
| AC3 | tests/Unit/Verifier/VerifierTest.php :: AC3: a broken signature does not stop the verifier / SPEC-013 | src/Verifier/Verifier.php :: check() (no early return after the signature) |
| AC4 | tests/Unit/Verifier/VerifierTest.php :: AC4: the data hash is skipped when the claim does not vouch for it / SPEC-013 | src/Verifier/Verifier.php :: check() ($vouched) |
| AC5 | tests/Unit/Verifier/VerifierTest.php :: AC5: no manifest: not valid, not an error / SPEC-013 | src/Verifier/Verifier.php :: verify() (step 2, null store); src/Verifier/VerificationReport.php :: toArray() |
| AC6 | tests/Unit/Verifier/VerifierTest.php :: AC6: an unknown format is an error, and nothing is read past the magic bytes / SPEC-013 | src/Container/FormatDetector.php :: detect(), head(); src/Verifier/Verifier.php :: verify() (step 1) |
| AC7 | tests/Unit/Verifier/VerifierTest.php :: AC7: the parsers' faults become statuses with their codes and urls / SPEC-013; AC7: a claim a real writer left with trailing bytes is claim.cbor.invalid (c2pa-rs 0.91.0, step 173) / SPEC-013 | src/Verifier/Verifier.php :: verify() (steps 2–3, the catch clauses); src/Manifest/ManifestException.php :: $url, at(); src/Manifest/Manifest.php :: fromBox(), at(), theOne() (SPEC-007 amendment 3); amendment 16: `hasManifest` from `ContainerException::$storeReached`, set around each extractor's walk by `withStoreReached()` (step 253; tests/Unit/Container/ContainerExceptionTest.php) |
| AC8 | tests/Unit/Verifier/VerifierTest.php :: AC8: the report's shape, and the sister parser reads it / SPEC-013 | src/Verifier/VerificationReport.php :: toArray(), toJson() |
| AC9 | tests/Unit/Verifier/VerifierTest.php :: AC9: end to end, the file is streamed / SPEC-013 | src/Verifier/Verifier.php :: verify() (the stream handed through, never read whole) |
| AC10 | tests/Unit/Verifier/VerifierTest.php :: AC10: the drift alarm: every recorded c2patool JSON, state and failures / SPEC-013 | src/Verifier/Verifier.php :: verify(), check() |
| AC11 | tests/Unit/Verifier/VerifierTest.php :: AC11: a store with more than one manifest is refused until M7 / SPEC-013 | src/Verifier/Verifier.php :: verify() (the manifest count) |
| AC12 | tests/Unit/Verifier/VerifierTest.php :: AC12: the oracle's own fixtures are a third drift alarm, and a CAWG identity assertion is refused until it is validated / SPEC-013 | src/Verifier/Verifier.php :: verify() (`cawg.identity`); tests/Pest.php :: SPEC013_RS_* |
| AC13 (amendment 9) | tests/Unit/Verifier/VerifierTest.php :: AC13: the writers corpus is a fourth drift alarm — c2patool's state unless stricter by name / SPEC-013 | tests/Pest.php :: SPEC013_WRITERS_CORPUS, _MULTI, _REMOTE, _TSA_NOT_CONFIGURED; src/Verifier/Verifier.php |
| AC14 (amendment 9) | tests/Unit/Verifier/VerifierTest.php :: AC14: a remote manifest is reported by its URL, never fetched / SPEC-013 | src/Container/RemoteManifestDetector.php :: detect(); src/Verifier/VerificationReport.php :: $remoteManifestUrl, toArray() (`remote_manifest`); src/Verifier/Verifier.php :: verify() (the store-less branch) |
| AC19 (amendment 13) | tests/Unit/Verifier/VerifierTest.php :: AC19: a hard binding listed only in gathered_assertions is claim.hardBindings.missing / SPEC-013 | src/Verifier/Verifier.php :: check(), hardBindingGatheredOnly() |
| AC20 (amendment 24) | tests/Unit/Verifier/VerifierTest.php :: AC20: a CAWG identity assertion is refused under an instance label too / SPEC-013 | src/Verifier/Verifier.php :: verify() (the CAWG refusal by base label); bin/make-cawg-variants.php; tests/Fixtures/cawg/ |
| AC16 (amendment 12) | tests/Unit/Verifier/MatrixTest.php :: AC16: the matrix covers every algorithm this verifier implements, in every format it reads / SPEC-013 | tests/Fixtures/matrix/; bin/make-matrix-fixtures.php |
| AC17 (amendment 12) | tests/Unit/Verifier/MatrixTest.php :: AC17: the matrix is the fifth drift alarm: c2patool's state and codes, with and without the test roots / SPEC-013 | src/Verifier/Verifier.php :: verify() |
| AC18 (amendment 12) | tests/Unit/Verifier/MatrixTest.php :: AC18: every matrix file is Trusted with the roots and untrusted without them / SPEC-013 | src/Trust/ChainCheck.php :: check() |
| AC15 (amendment 10) | tests/Unit/Verifier/VerifierTest.php :: AC15: a signed manifest with no hard binding is claim.hardBindings.missing and Invalid, never Valid / SPEC-013 | src/Verifier/Verifier.php :: check() (the data-hash gate); src/Hash/DataHashCheck.php :: check() (`claim.hardBindings.missing`); bin/make-no-hard-binding-variant.php; tests/Fixtures/binding/no-hard-binding.{png,bin}, no-hard-binding-root.{pem,settings.json} |
