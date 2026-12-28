# SPEC-007: The claim and the manifest — boxes and CBOR given meaning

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

SPEC-005 gives a tree of boxes and SPEC-006 gives maps with keys. Neither
knows what a claim is. This spec does: it turns the tree into a
`ManifestStore` — its manifests, the active one, and for each manifest
the `Claim` (version 1 or 2, its fields typed), the assertions (label →
data, decoded by content type), and the signature box M3 will verify. It
resolves every JUMBF URI the claim carries to a box in the tree and
refuses a claim whose references point nowhere or at an `UnknownBox` —
which is exactly where c2patool failed on step 10's `unknown-uuid`.

It also renders the store as JSON in the shape c2patool emits, because
that is M2's "done when" (`docs/milestones.md`): the sister library's
`ManifestStoreParser::fromJson()` must accept it and give the same
accessor values it gives for c2patool's own JSON. From then on the three
readers of `provemark/content-credentials` share one contract, and
SPEC-019 AC2 there becomes the drift alarm the brief asks for.

Two measured facts shape it. The v2 claim's `claim_version` is not in the
CBOR; it comes from the box label (step 09). And the 2022 Adobe file — v1
— has no `claim_generator_info`, although the 2.4 CDDL lists it as
required for v1 too; c2patool validates that file. On that one point this
spec is deliberately more lenient than the 2.4 text (Scope), because
refusing the legacy corpus the oracle accepts would protect nobody.

Verifying the hashes in the hashed URIs is M4. Ingredients are M7. Nothing
here touches cryptography.

## Scope

**In scope**

- `ManifestStore::fromTree(Superbox $root)`: every child superbox of the
  root with UUID `c2ma` is a manifest; the **last** is the active one
  (C2PA 2.4 §11.1.4.2); a store with no manifest is an error.
- Per manifest: exactly one assertion-store superbox (`c2as`, label
  `c2pa.assertions`), exactly one claim superbox (`c2cl`), exactly one
  signature superbox (`c2cs`); each of the last two holds exactly one
  `cbor` content box (§11.1.4.4). Anything else — two claims, a claim
  with two content boxes, no assertion store — is an error.
- The claim's version from its box label: `c2pa.claim` → 1,
  `c2pa.claim.v2` → 2, anything else → error.
- The claim's fields per the CDDL of §10.2.1, typed and checked for
  presence:
  - v2: `instanceID` (text), `claim_generator_info` (one map with
    `name`), `signature` (text), `created_assertions` (≥ 1 hashed URI);
    optional `gathered_assertions`, `dc:title`, `redacted_assertions`,
    `alg`, `alg_soft`, `specVersion`.
  - v1: `claim_generator` (text), `signature`, `assertions` (≥ 1),
    `dc:format`, `instanceID`; optional `claim_generator_info` (a list of
    maps — **optional here, required in the 2.4 CDDL**: measured absent
    in `adobe-20220124-C.jpg`, which c2patool validates), `dc:title`,
    `redacted_assertions`, `alg`, `alg_soft`, `metadata`.
  - Unknown extra fields are kept, not refused (§10.2.3.2 allows
    namespaced fields).
- A hashed URI is `{url: text, hash: CborBytes, ?alg: text}`; a missing
  or mistyped `url` or `hash` is an error.
- JUMBF URI resolution: `self#jumbf=` prefix required; a path starting
  `/c2pa/` is absolute from the store root (`/c2pa/<manifest label>/…`),
  a path starting `c2pa/` is read as `/c2pa/` (SPEC-042, amendment 12),
  any other path is relative to the manifest; each segment is a superbox
  label. The `signature` URI must resolve to this manifest's signature
  box. Every assertion URI must resolve to a superbox inside this
  manifest's assertion store; resolving to nothing, to a box outside the
  assertion store, or to an `UnknownBox` is an error.
- Assertion data by content box: `cbor` → SPEC-006's value; `json` →
  `json_decode(assoc, JSON_THROW_ON_ERROR)`, an error on invalid JSON;
  `bfdb` + `bidb` → an embedded file (`format` from the `bfdb`
  description, the bytes); `uuid` → the raw bytes. More than one content
  box of one kind in an assertion is an error until a fixture says
  otherwise.
- The JSON view, c2patool's shape restricted to what M2 knows:
  `active_manifest`, `manifests` keyed by label with `label`,
  `claim_version`, `claim_generator_info` (always a list, as c2patool
  renders it; absent for a v1 claim without it), `claim_generator` (v1
  only), `title`, `format` (v1), `instance_id`, `thumbnail` (`format`,
  `identifier`) and `assertions` as `[{label, data}]` — every assertion
  the claim references **except** the hard-binding assertion
  (`c2pa.hash.data`, …) and the thumbnail, which c2patool also leaves out
  of that list. Labels as stored (`c2pa.actions` stays `c2pa.actions`;
  c2patool renders it `c2pa.actions.v2`, and the sister parser matches on
  the prefix, so both agree on every accessor). Byte strings inside
  assertion data as base64, as c2patool prints them. No `signature_info`,
  no `validation_*`: M3–M6 add them.

**Out of scope** (each needs its own spec before it may be built)

- Comparing a hashed URI's `hash` with the box's payload (M4).
- What any assertion means beyond decoding it — actions, ingredients,
  hash-data exclusions (M4, M7); `redacted_assertions` (M7).
- Compressed and update manifests (an error in SPEC-005 already).
- `signature_info` and `validation_*` in the JSON view (M3–M6).
- Multiple-instance assertion labels (`label__1`): kept as stored;
  interpreting the suffix is M7's concern.

## Behavior

Acceptance criteria as Given/When/Then. Each is individually testable and will be
covered by a Pest test tagged `->group('SPEC-007')`. At least one criterion MUST
be an error / malformed-input path. Unknown input is an error, never an
assumption: this project fails closed.

The trees are those SPEC-005 yields from the four stores; the values are
step 09's and step 12's.

- **AC1 — the PNG store has one manifest, active, with a v2 claim**
  - Given the PNG store's tree
  - When `ManifestStore::fromTree()` runs
  - Then there is one manifest, labelled
    `urn:c2pa:488bf983-c973-465d-a0eb-1597392cc5d0`, and it is the active
    one; its claim has `version` 2, `instanceID`
    `xmp:iid:abc42c63-7d76-437d-b2bb-b8e473a93dba`, `claimGeneratorInfo`
    `[{name: "c2pa-verifier fixtures", version: "0.0.0",
    "org.contentauth.c2pa_rs": "0.90.22"}]` (a list of one), `title`
    `fixture-signed.png`, `alg` `sha256`, one created assertion
    (`self#jumbf=c2pa.assertions/c2pa.hash.data`, a 32-byte hash) and two
    gathered (`c2pa.thumbnail.claim`, `c2pa.actions.v2`), `claimGenerator`
    `null`

- **AC2 — the JPEG and WebP stores give the same claim shape**
  - Given the JPEG and WebP trees
  - When parsed
  - Then each has one active manifest with a v2 claim whose field set,
    assertion labels and generator info equal the PNG's; only the labels
    (`urn:c2pa:4e936c4e-…`, `urn:c2pa:233f5a78-…`), the titles and the
    hashes differ

- **AC3 — assertions are decoded by content type**
  - Given the PNG manifest
  - When its assertions are read
  - Then there are three, keyed `c2pa.thumbnail.claim`, `c2pa.actions.v2`,
    `c2pa.hash.data`; the actions assertion's data is the array
    `{actions: [{action: "c2pa.created", digitalSourceType: "…/algorithmicMedia"}]}`;
    the hash-data assertion's data has `exclusions` `[{start: 33, length:
    46037}]`, `name` `jumbf manifest`, `alg` `sha256`, `hash` a 32-byte
    `CborBytes`, `pad` 8 bytes; the thumbnail is an embedded file with
    format `image/jpeg` and 32,364 bytes

- **AC4 — URIs resolve to boxes, relative and absolute**
  - Given the PNG manifest
  - When the claim's `signature` URI
    (`self#jumbf=/c2pa/urn:c2pa:488bf983-…/c2pa.signature`) and its first
    created-assertion URI (`self#jumbf=c2pa.assertions/c2pa.hash.data`)
    are resolved
  - Then the first yields the superbox at offset 33,672 (the signature
    box; its `cbor` data is 12,297 bytes) and the second the superbox at
    offset 32,831; and the manifest exposes `signatureBytes()` as those
    12,297 bytes

- **AC5 — the Adobe store gives a v1 claim without claim_generator_info**
  - Given the Adobe tree
  - When parsed
  - Then the active manifest is
    `contentauth:urn:uuid:4d971750-1db4-4492-a87c-5c3e7ed33efc`; its claim
    has `version` 1, `claimGenerator` `make_test_images/0.16.1
    c2pa-rs/0.16.1`, `claimGeneratorInfo` `null`, `format` `image/jpeg`,
    `title` `C.jpg`, four assertions in one list (no created/gathered
    split); the assertions are `c2pa.thumbnail.claim.jpeg` (embedded file,
    `image/jpeg`, 31,608 bytes), `stds.schema-org.CreativeWork` (JSON,
    decoded to an array with keys `@context`, `@type`, `author`),
    `c2pa.actions` (two actions: `c2pa.created`, `c2pa.drawing`),
    `c2pa.hash.data`

- **AC6 — the JSON view is accepted by the sister library and agrees with c2patool**
  *(M2's "done when"; oracle: `c2patool 0.27.22 <fixture>` JSON, the
  sister library `provemark/content-credentials` as a dev dependency)*
  - Given the PNG, JPEG, WebP and Adobe stores, and for each the JSON
    c2patool prints for the fixture (recorded under
    `tests/Fixtures/c2patool/`)
  - When `ManifestStore::toJson()` is fed to
    `ManifestStoreParser::fromJson()`, and c2patool's JSON likewise
  - Then both parse, and `hasManifest()`, `isAiGenerated()`,
    `digitalSourceTypes()`, `softwareAgents()` and `declaredSpecVersion()`
    are equal for each fixture (for the PNG: `true`, `false`,
    `["http://cv.iptc.org/newscodes/digitalsourcetype/algorithmicMedia"]`,
    `[]`, `null`)

- **AC7 — the JSON view has c2patool's shape**
  - Given the PNG store
  - When rendered
  - Then `active_manifest` is the manifest label; `manifests[label]` has
    exactly the keys `claim_generator_info`, `title`, `instance_id`,
    `thumbnail`, `assertions`, `label`, `claim_version`; `assertions` is
    `[{label: "c2pa.actions.v2", data: {…}}]` — one entry, the hash-data
    assertion and the thumbnail left out; `thumbnail` is `{format:
    "image/jpeg", identifier: "self#jumbf=/c2pa/urn:c2pa:488bf983-…/c2pa.assertions/c2pa.thumbnail.claim"}`;
    for the Adobe store `manifests[label]` also has `claim_generator` and
    `format`, no `claim_generator_info`, and `assertions` lists
    `stds.schema-org.CreativeWork` and `c2pa.actions` (label as stored)

- **AC8 — a claim label that is neither v1 nor v2 is an error** *(required:
  error / malformed input; oracle: `c2patool` → `claim version is too new,
  not supported`)*
  - Given the PNG store with the claim label `c2pa.claim.v2` → `c2pa.claim.v3`
  - When parsed
  - Then it throws `ManifestException` naming the label and offset 33,034

- **AC9 — a claim missing a required field is an error** *(oracle:
  `c2patool` → `claim could not be converted from CBOR` for all four)*
  - Given the PNG claim with, separately, `signature`, `created_assertions`,
    `instanceID` and `claim_generator_info` removed (the map's count
    lowered, the pair cut, every enclosing LBox adjusted)
  - When parsed
  - Then each throws `ManifestException` naming the field and the claim
    version

- **AC10 — a URI that resolves to nothing, to the wrong place, or to an unknown box is an error**
  *(oracle: `c2patool` → `assertion missing: url = c2pa.hash.data` for the
  first two, `could not create valid JUMBF for claim` for the third)*
  - Given the PNG claim with its hash-data `url` changed to
    `self#jumbf=c2pa.assertions/c2pa.hash.datb`; separately to
    `self#jumbf=c2pa.claim.v2`; and `tests/Fixtures/jumbf/unknown-uuid.bin`
    (step 10, where the thumbnail assertion is an `UnknownBox`)
  - When parsed
  - Then each throws `ManifestException` naming the URI and why (not
    found; not in the assertion store; an unknown box) — the third with
    the box's UUID `ffffffff-…`

- **AC11 — a hashed URI without a byte-string hash is an error** *(oracle:
  a missing `hash` → `claim could not be converted from CBOR`; a `hash`
  re-typed as text is **read** by c2pa-rs and fails only as
  `assertion.hashedURI.mismatch` — stricter here, safe direction)*
  - Given the PNG claim with the hash-data entry's `hash` replaced by the
    text `"abc"` (same map, the byte string re-typed); and with the `hash`
    pair removed
  - When parsed
  - Then each throws `ManifestException` naming `hash` and the URI

- **AC12 — structural faults in the manifest are errors** *(oracle:
  `"c2pa" multiple claim boxes found in manifest`; `more than one claim
  description box was found for c2pa.claim.v2`; the mislabelled assertion
  store → `Invalid`, `claim.multiple` (stricter here: an error, not a
  verdict); no manifest → `C2PA provenance not found in XMP`)*
  - Given the PNG store with, separately: a second `c2pa.claim.v2`
    superbox appended to the manifest; the claim superbox holding two
    `cbor` boxes; the assertion store superbox's label changed to
    `c2pa.assertionz`; and a store whose root has no `c2ma` child (the
    manifest superbox's UUID changed to a `c2as`)
  - When parsed
  - Then each throws `ManifestException` naming the fault and the
    manifest label (or, for the last, that the store holds no manifest)

- **AC13 — invalid JSON in a json box is an error** *(oracle: `c2patool`
  reports it as a **status code**, `assertion.json.invalid`, with
  `assertion.required.missing`, and the verdict `Invalid` — not a parse
  error. Here the parse layer errs; the Verifier layer's spec maps that
  error to `assertion.json.invalid`, so the verdicts agree)*
  - Given the Adobe store with one byte of the `stds.schema-org.CreativeWork`
    JSON changed to break it (a `{` → `[`)
  - When parsed
  - Then it throws `ManifestException` naming the assertion label and the
    JSON error, never printing the bytes raw

- **AC14 — a claim_generator_info without a name is an error** *(oracle:
  `c2patool` → `claim could not be converted from CBOR`)*
  - Given the PNG claim with the key `name` in `claim_generator_info`
    renamed to `nome`
  - When parsed
  - Then it throws `ManifestException` naming `name`

- **AC15 — an assertion label of digits only is a label like any other** *(amendment 10; required: malformed input)*
  - Given `tests/Fixtures/numeric-label/` (made by a script under `bin/`):
    PNGs signed by `c2patool` 0.28.3 under a throw-away root, one with an
    assertion labelled `5` beside `c2pa.actions.v2`, one with `0`, and a
    control without either, with `c2patool`'s answers recorded
  - When each is verified, and its report written as JSON, as cr-JSON and
    as evidence
  - Then no exception leaves the verifier; the state and failure codes
    are `c2patool`'s; and each document names the assertion by the string
    label `"5"` or `"0"`, never by a number

- **AC16 — a manifest label of digits only keeps every document's shape** *(amendment 11, corrected before it was built; required: malformed input)*
  - Given `databox/c2pasign-logo.png` (claim v1, signed by `c2patool`
    0.9.12) with its active manifest's label changed after signing to `5`,
    and to `0`: once in its description box only, and once in the claim's
    URIs too, every enclosing box length, CBOR text length and the caBX
    CRC recomputed; and, as controls, `numeric-label-control.png` (AC15,
    claim v2) relabelled the same way; all made by
    `bin/make-numeric-label-variants.php`, with `c2patool` 0.28.3's
    answers recorded
  - When each is verified and its report written as JSON, as cr-JSON and
    as evidence
  - Then no exception leaves the verifier or any of the three writers;
    every file is `Invalid` and carries the failure code `c2patool` gives
    (`claimSignature.missing` when the claim names the old label,
    `claimSignature.mismatch` when it names the new one, `claim.malformed`
    for claim v2); the evidence's manifests are a JSON object; and where
    the store is read (the claim naming the new label), the JSON and the
    evidence write the manifests as an object with the string key `"5"`
    or `"0"`, `active_manifest` is that string, and cr-JSON names it as
    the label

## References

- Specification: C2PA 2.4 §10.2.1 Schema (the two CDDL rules, quoted
  from the published text 2026-09-21), §10.2.2 Fields, §10.2.3 Claim
  Generator Info, §11.1.4.2 (the active manifest is the last), §11.1.4.3
  and §11.1.4.4 (assertion store, claim and signature boxes); the hashed
  URI map; ISO 19566-5 C.2 for JUMBF URIs (not read; both URI forms
  measured in the stores).
- Oracle: `c2patool 0.27.22` JSON for the four fixtures (recorded under
  `tests/Fixtures/c2patool/` in the measurement step) and its `--detailed`
  view (step 09); the sister library `provemark/content-credentials`
  v0.15.1, `ManifestStoreParser::fromJson()` and the accessors of
  `tests/Integration/ReaderEquivalenceTest.php :: spec019Accessors()`
  there; the fifteen variants of AC8–AC14 through c2patool, measured
  2026-09-21 (step 14; `bin/make-claim-variants.php`,
  `tests/Fixtures/claim/README.md`); `tests/Fixtures/jumbf/unknown-uuid.bin`
  (step 10: `could not create valid JUMBF for claim`).
- Reasoned: the leniency on v1 `claim_generator_info`; keeping labels as
  stored in the JSON view; "one content box of a kind per assertion".

## API sketch

```php
// namespace Provemark\C2paVerifier\Manifest;

declare(strict_types=1);

final class ManifestException extends \RuntimeException {}

final readonly class HashedUri
{
    public function __construct(public string $url, public CborBytes $hash, public ?string $alg) {}
}

final readonly class Claim
{
    public function __construct(
        public int $version,                       // 1 or 2, from the box label
        public string $instanceId,
        public ?string $claimGenerator,            // v1
        /** @var list<array<string, mixed>>|null */ public ?array $claimGeneratorInfo,  // list, as c2patool renders it
        public string $signatureUri,
        /** @var list<HashedUri> */ public array $createdAssertions,   // v1: the one list
        /** @var list<HashedUri> */ public array $gatheredAssertions,  // v1: []
        public ?string $title,
        public ?string $format,                    // v1
        public ?string $alg,
        /** @var array<string, mixed> */ public array $other,          // every field not modelled, as decoded
    ) {}
}

final readonly class Assertion
{
    public function __construct(
        public string $label,
        public Superbox $box,
        public mixed $data,          // decoded CBOR | decoded JSON | EmbeddedFile | CborBytes (uuid)
    ) {}
}

final readonly class EmbeddedFile
{
    public function __construct(public string $format, public string $bytes) {}
}

final readonly class Manifest
{
    public string $label;
    public Claim $claim;
    /** @var array<string, Assertion> */ public array $assertions;   // by label, in store order
    public Superbox $box;
    public function signatureBytes(): string;    // the signature box's cbor data, for M3
    public function claimBytes(): string;        // the claim box's cbor data, for M3
    public function resolve(string $uri): Superbox;   // throws ManifestException
}

final readonly class ManifestStore
{
    /** @var array<string, Manifest> */ public array $manifests;
    public Manifest $active;
    public static function fromTree(Superbox $root): self;
    /** @return array<string, mixed> c2patool's shape, restricted to what M2 knows */
    public function toArray(): array;
    public function toJson(): string;
}
```

`Manifest` is the Deptrac layer that may see `Jumbf`, `Cbor`, `Report`
and `Support`. The sister library enters only as a `require-dev`
dependency, for AC6; `src/` stays free of it (ADR-0001).

## Open questions

- Resolved before approval (step 14, 2026-09-21): the fifteen variants
  are built by `bin/make-claim-variants.php` and measured; c2patool's JSON
  for the four fixtures is recorded under `tests/Fixtures/c2patool/`.
  *Status 2026-10-08 (step 279):* answered in its own text (measured).
- Resolved (tests-first step, 2026-09-21): `provemark/content-credentials`
  `^0.15` in `require-dev` (v0.15.1 locked; four PSR/discovery packages
  with it); `src/` does not use it.
  *Status 2026-10-08 (step 279):* answered in its own text.
- **Whether `toArray()` should list the hard-binding assertion.** c2patool
  leaves it out of `assertions`; the sister parser never reads it. Kept
  out for equality with the oracle; M4 reads it from the `Manifest`, not
  from the JSON. Non-blocker.
  *Status 2026-10-08 (step 279):* about the report's shape; the hard binding is read from the `Manifest`, not from the JSON, so no verdict depends on it.

## Amendments

1. **2026-09-21, defined in SPEC-010 and approved with it** —
   `ManifestException` carries a `StatusCode` (C2PA 2.4 §15), set at
   every throw site: `claim.missing`, `claim.multiple`,
   `claim.cbor.invalid`, `claim.malformed`, `claimSignature.missing`,
   `assertion.missing`, `assertion.json.invalid`; `general.error` where
   §15 has no word. No criterion of this spec changed; the exception
   messages are as they were.
2. **2026-09-21, defined in SPEC-011 and approved with it** —
   `Manifest::$assertionStore` is public (`readonly` as the rest), so
   that a check can walk the store's children, `Superbox` and
   `UnknownBox` alike. No criterion of this spec changed.
3. **2026-09-21, defined in SPEC-013 and approved with it** —
   `ManifestException` carries an optional `url`, the absolute JUMBF URI
   of the box being read when the fault was found: the claim box for
   the claim's faults (label, CBOR, shape, `Claim::fromMap()`), the
   signature box for the signature's, `…/c2pa.assertions/<name>` for an
   assertion's data faults, the manifest for a missing assertion store or
   claim box. `Manifest::fromBox()` wraps each section with `at($url,
   …)`; `ManifestException::at()` adds the url only where none was set.
   No criterion of this spec changed; every message is as it was.
4. **2026-09-21, step 39, found by c2pa-rs's `ocsp.jpg`** *(confirmed by Maurice van Loon, 2026-09-22)* — a `claim_generator_info` whose value is CBOR `null` is treated as absent (c2pa-rs writes `null` in some v1 claims and reads it as none); before, `Claim::fromMap()` refused it as "not a non-empty list of maps". A v2 claim still requires the field (AC9). Test: ManifestStoreTest "AC5 (amendment 4)". No other criterion changed.

5. **2026-09-22, step 52b, found by SPEC-019 AC11 on the OpenAI file** —
   `claim_generator_info` is rendered through `ManifestStore::plain()` like
   every other value (bytes as base64, tags as their content). It was
   passed through as decoded, and OpenAI's generator entry carries an
   `icon` that is a hashed URI with a 32-byte hash, so `toJson()` threw
   `JsonException` ("Malformed UTF-8 characters") — an exception escaping
   the public API on a real writer's file, unseen because the writers
   drift alarm compares states and codes, not the rendering. No criterion
   of this spec changed; test "amendment 5: claim_generator_info with a
   byte string renders as JSON, the bytes as base64". (c2patool renders
   that icon as `{format, identifier}`; the rendering of assertion and
   generator *content* is not measured against c2patool — `docs/comparison.md`.)

6. **2026-10-05, step 247, approved by Maurice van Loon** — found by the
   review of the whole of `src/` before 0.3.0 and measured: a CBOR float
   that is NaN or an infinity, anywhere in a decoded assertion, reached
   `json_encode()` as a PHP float, and `JSON_THROW_ON_ERROR` made the report
   throw (`Inf and NaN cannot be JSON encoded`). JSON has no such numbers
   (RFC 8259 §6). The assertion need not be signed or declared. `c2patool`
   0.27.22 and 0.28.1 stop with a decode error on the same file.

   - **AC15 (new) — a float JSON cannot hold is rendered as its name.**
     Given `fixture-signed.jpg` with the text `c2pa.created` replaced, at
     the same length, by the half-floats NaN, +Infinity, −Infinity, NaN
     (built in the test): the report's JSON holds the list
     `["NaN", "Infinity", "-Infinity", "NaN"]`, and `toJson()` does not
     throw. Finite floats are unchanged.

   Approved by Maurice van Loon, 2026-10-05 (step 247).

7. **2026-10-09, steps 312, 313, 315 and 318, found by reading C2PA 2.4 §8.1 and §11.2.2** *(confirmed by Maurice van Loon, 2026-10-09)* —
   Four rules about the manifest, each measured with a probe that
   `bin/make-manifest-probe-variants.php` builds under
   `tests/Fixtures/manifest-probes/`, judged by both `c2patool` versions:

   - **AC16 (new) — a `c2md` manifest is a manifest.** §11.2.2: consumers
     shall accept a manifest box of type `c2md` as a standard manifest.
     It was an unknown box here, so `type-c2md.png` was `Invalid`
     (`claim.missing`), where `c2patool` says `Trusted`. Now `Trusted`.
   - **AC17 (new) — one label, one manifest.** §8.1: a URN identifies one
     manifest. A store with two manifests of one label kept the first's
     place and the later one's content. `[X, Y, X']` validated `Y` where
     `c2patool` makes `X'` active (`Invalid`); `[X, X', Y]` is `Trusted`
     in `c2patool`. Both are now `claim.malformed`. For the second shape
     this is stricter than `c2patool` on purpose: which manifest an
     ingredient's URI means is a guess.
   - **AC18 (new) — a version 2 manifest is labelled with a C2PA URN.**
     §8.1's ABNF: `urn:c2pa:`, a UUID, an optional generator of up to 32
     visible ASCII characters, an optional `<version>_<reason>`.
     `label-not-urn.png` (`urx:c2pa:…`) was `Trusted` here and is
     `claim.malformed` in both `c2patool` versions ("claim box label
     invalid"). A version 1 label is not checked, as in `c2pa-rs`.
   - **AC19 (new) — a version 2 `claim_generator_info` has a name.** An
     empty map was read as the empty list amendment 4 allows in version 1,
     so `cgi-empty.png` was `Trusted`. `c2patool` cannot read the claim
     ("claim_generator_info is missing or invalid"). Now `claim.malformed`;
     version 1 keeps amendment 4.

   The same builder writes `x5chain-unprotected-too.png` (the signer's
   chain under label 33 in both headers, §14.5) for candidate C1; both
   `c2patool` versions and this verifier call it `Trusted`, and it is not
   decided here.

   **Weight A: three probes move from `Trusted` to `Invalid`, one from
   `Invalid` to `Trusted`, each towards `c2patool` except
   `duplicate-label-middle`.**

8. **2026-10-09, step 330, found by reading Appendix C (candidate C.1), decided by Maurice van Loon** *(confirmed by Maurice van Loon, 2026-10-09)* —
   Amendment 7 (AC18) refused a version 2 label that is not a C2PA URN,
   reading §8.1 (*"URN identifier (urn:c2pa): REQUIRED"*). Appendix C.1
   marks the `urn:uuid` namespace DEPRECATED from 2.1 on: *"validators are
   encouraged to accept it"*. `c2pa-rs` accepts it on a version 2 claim
   (`manifest_label_to_parts()` reads it as the version 1 form). Measured with
   `manifest-probes/label-urn-uuid.png` (the label of `control.png` with
   `urn:c2pa:` made `urn:uuid:`): `Trusted` in both `c2patool` versions,
   `Invalid` here since step 318. A version 2 label may now also be
   `urn:uuid:<UUID>`, optionally after a claim generator's prefix, as in
   version 1; anything else stays `claim.malformed`.

   - **AC20 (new) — the deprecated form is accepted.** `label-urn-uuid.png`
     is `Trusted`; `label-not-urn.png` stays `Invalid` (AC18).

   **Weight A: one probe moves from `Invalid` to `Trusted`, as in
   `c2patool`; AC18 stays for every other form.**

9. **2026-10-23, step 403, noted by the review of 2026-10-23 (outside its scope; the low items, "doe 1 nog", Maurice van Loon).** Two assertion boxes with one label: `resolve()` returns the first, which the claim's hash covers, while `$manifest->assertions` kept the last, which the data hash, actions, ingredient and other checks read. Not a wrong `Valid`: the second box is undeclared (`assertion.undeclared`, a failure), so the file is `Invalid`; but the checks read bytes no hash covered. The first box with a label is now the one kept; a later one is neither decoded nor used, and is still reported as undeclared.
   - **AC21 — one label, the box the reference resolves to**: `fixture-signed.png` with a second `c2pa.actions.v2` after the store's last box (`c2pa.created` changed to `c2pa.opened_`, lengths fixed): the kept assertion is the box `resolve()` returns, holds `c2pa.created`, and `HashedUriCheck` still reports `assertion.undeclared`.

10. **2026-10-29, step 511, found by the security review before 0.10.0; measured** *(approved by Maurice van Loon, 2026-10-29)* —
   `Manifest::$assertions` is keyed by the assertion's label. PHP turns
   an array key made only of decimal digits (`"5"`, `"0"`) into an
   integer, so every check that passed the key on as a string threw a
   `TypeError`: first `ManifestGraph` through
   `IngredientAssertion::isIngredientLabel()`, then `IconReferenceCheck`,
   `UpdateManifestCheck`, the `Verifier` and `ManifestStore` (the review's
   list). Measured: `c2patool` 0.28.3 signs a PNG with an assertion
   labelled `5` beside `c2pa.actions.v2` without complaint and reads it
   as `Valid`; this verifier's `verify()` throws on it. Nothing in C2PA
   2.4 §6.2 forbids such a label to the verifier, and refusing it would
   call `Invalid` a file `c2patool` itself writes and calls `Valid`.

   Now the label is a label wherever it is read: the type of
   `$assertions` says what PHP makes of it (`array<int|string,
   Assertion>`), so PHPStan at level max names every place that takes the
   key as a string, and each turns it back with `(string)`; a place that
   forgets fails `composer check`. The JSON, cr-JSON and evidence
   documents name the assertion by the string. A manifest label of digits
   only (finding V4) has the same cause one level up and is the next step.
   New criterion AC15.

   **Weight A.** A file that threw now gets `c2patool`'s verdict. Nothing
   else moves: a label with any other character was a string key already.

11. **2026-10-29, step 512, found by the security review before 0.10.0; measured** *(approved by Maurice van Loon, 2026-10-29)* —
   The same cause as amendment 10, one level up. `ManifestStore::$manifests`
   is keyed by the manifest's label, the label of its JUMBF description
   box, which no signature covers. A label of digits only (`5`, `0`)
   became an integer key. Such a label is not a manifest label (C2PA 2.4
   §8.1), and a claim v2 manifest carrying one was already refused
   (`claim.malformed`, as `c2patool` 0.28.3 does). A claim v1 manifest is
   not held to the URN form (c2pa-rs does not hold it either), and there
   it reached the code: measured, `verify()` itself threw a `TypeError`
   (`IngredientAssertion::fromAssertion()` given an integer label, from
   `ManifestGraph::fromStore()`), on `databox/c2pasign-logo.png` with its
   active manifest relabelled. The review's probes also showed
   `evidenceToJson()` throwing (`EvidenceDocument::text()`), and
   `toJson()` and the evidence writing `manifests` as a JSON list when
   the only key was `0`.

   *Correction before it was built (approved by Maurice van Loon,
   2026-10-29):* AC16 first named the claim v2 control as its fixture;
   measured, that path never crashed, so AC16 now names the claim v1
   file that does, and keeps claim v2 as a control.

   Now the type of `$manifests`, and of the keys of
   `VerificationReport::evidence()`, says what PHP holds (`array<int|string,
   Manifest>`); PHPStan, run without its result cache, names every place
   that takes the key as a string, and each turns it back with `(string)`.
   The graph casts the label back where it walks the store; the JSON and
   evidence writers write the manifests as a JSON object whatever keys
   PHP holds (cr-JSON already writes a list of manifests, each with its
   label as a string). `toJson()` without a store keeps its empty `[]`.
   New criterion AC16.

   **Weight A.** A `verify()` that threw now returns `Invalid` with
   `c2patool`'s failure code, and a caller's document that threw or
   changed shape is written in its shape. No verdict of a file that was
   read before moves.

12. **2026-11-12, step 531, from SPEC-042** *(approved by Maurice van Loon, 2026-11-12)* —
   The scope read every path that does not start with `/c2pa/` as
   relative to the manifest, and step 441 pinned it: a URI written
   `self#jumbf=c2pa/<label>/…` failed with *"does not resolve to a box
   (no c2pa)"*. SPEC-042 (ADR-0005) reads that form as `c2pa-rs`'s
   `to_normalized_uri` does, from the store's root. The scope now says
   so, and step 441's assertion now asks that such a URI resolves to the
   same box as its absolute form. Every check after resolution is
   unchanged: a slash-less URI naming another manifest is refused as the
   slashed one is.

   **Weight B.** The behaviour this spec pinned changes, by another
   approved spec. Measured over the corpus in step 531: two files carry
   the form; neither changes its verdict.

13. **2026-12-19, step 622, found by a real file** *(approved by Maurice van Loon, 2026-12-19; withdrawn by amendment 14 the same day)* —
   A v2 claim whose `gathered_assertions` is an empty list is read as one
   without the field; before, `Claim::fromMap()` refused it as
   `claim.malformed` ("gathered_assertions is not a non-empty list").
   C2PA 2.5 §10.2.2 and its CDDL (`? "gathered_assertions": [1*
   $hashed-uri-map]`) ask the claim generator for one or more entries,
   but no validation step in §15 refuses an empty list, and §13.3.4
   counts only the requirements "validated via the validation process".
   `c2pa-rs` reads the empty list as none. Found on VPRO's published
   header image (`c2pa-ts` 0.18.0 writes `gathered_assertions: []`,
   CBOR `0x80`), which `c2patool` 0.29.1 reads to the end and this
   verifier refused at the claim. An empty list references nothing, so
   nothing can hide in it; a hard binding must be in
   `created_assertions` either way (SPEC-013 amendment 13). Only the
   empty list changes: any other value that is not a list of hashed URIs
   is still malformed, `created_assertions` must still hold one entry,
   and a v1 claim's `assertions` likewise. Test: ManifestStoreTest
   "AC9 (amendment 13)"; step 436's "gathered empty" case is removed
   from the AC9 test.

   **Weight B.** A refusal is lifted. Measured over the corpus in step
   622: 2,550 runs a side, none moved (no fixture has an empty list).

14. **2026-12-19, step 623, withdraws amendment 13** *(decided by Maurice van Loon, 2026-12-19)* —
   An empty `gathered_assertions` is `claim.malformed` again, as it was
   up to step 621. The rule this verifier keeps: follow the
   specification strictly, and depart from it only where `c2patool` or
   `c2pa-rs` made a deliberate choice that is better. Amendment 13 had no
   such choice behind it: `c2pa-rs` quotes the CDDL in its own claim
   decoder (`? "gathered_assertions": [1* $hashed-uri-map]`,
   `sdk/src/claim/claim_core.rs` at `4851e617`) and then reads the field
   without checking the `1*`; that is an absent check, not a decision.
   And the argument that no §15 step names the empty list was a reading
   of the gaps: the CDDL is normative, and `claim.malformed` is "the
   data/fields of the referenced claim in the manifest are not correct".
   The writer's side belongs with the writer (`c2pa-ts` writes the empty
   list in `src/manifest/Claim.ts`). The AC9 test has its "gathered
   empty" case back; amendment 13's test is removed.

   **Weight B.** A refusal comes back. The corpus does not move (step
   622 measured none either way); VPRO's published image is refused at
   its claim again, where `c2patool` 0.29.1 reads it.

15. **2026-12-28, step 664, from SPEC-097** *(approved with SPEC-097 by Maurice van Loon, 2026-12-28)* —
   The JSON view's "byte strings inside assertion data as base64" no
   longer holds for a CAWG identity assertion in the report. In
   `VerificationReport::toArray()` and `toJson()` (and so the command
   line), the `data` of an identity assertion with an identity claims
   aggregation credential is that verifiable credential as signed, and of
   a `cawg.x509.cose` one `signature_info` of its own leaf beside
   `signer_payload` (SPEC-097 AC1–AC4, amendments 1 and 2). Every other
   assertion, and one that cannot be read, keeps this spec's rendering.
   `ManifestStore::toArray()`, which this spec defines, is unchanged; the
   report replaces the data afterwards. Measured over 1,294 corpus files:
   apart from identity `data`, the report is byte-identical (steps
   661–662).

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Manifest/ManifestStoreTest.php :: AC1: the PNG store has one manifest, active, with a v2 claim / SPEC-007 | src/Manifest/ManifestStore.php :: fromTree(); src/Manifest/Manifest.php :: fromBox(); src/Manifest/Claim.php :: fromMap(), generatorInfo(), hashedUris() |
| AC2 | tests/Unit/Manifest/ManifestStoreTest.php :: AC2: the JPEG and WebP stores give the same claim shape / SPEC-007 | src/Manifest/ManifestStore.php :: fromTree() |
| AC3 | tests/Unit/Manifest/ManifestStoreTest.php :: AC3: assertions are decoded by content type / SPEC-007 | src/Manifest/Manifest.php :: assertionData(), mediaType(); src/Manifest/Assertion.php, EmbeddedFile.php |
| AC4 | tests/Unit/Manifest/ManifestStoreTest.php :: AC4: URIs resolve to boxes, relative and absolute / SPEC-007 | src/Manifest/Manifest.php :: resolve(), signatureBytes(), claimBytes() |
| AC5 | tests/Unit/Manifest/ManifestStoreTest.php :: AC5: the Adobe store gives a v1 claim without claim_generator_info / SPEC-007 | src/Manifest/Claim.php :: fromMap() (v1 required fields; claim_generator_info optional) |
| AC6 | tests/Unit/Manifest/ManifestStoreTest.php :: AC6: the JSON view is accepted by the sister library and agrees with c2patool / SPEC-007 | src/Manifest/ManifestStore.php :: toJson(), toArray(), manifestArray(), plain() |
| AC7 | tests/Unit/Manifest/ManifestStoreTest.php :: AC7: the JSON view has c2patool's shape / SPEC-007 | src/Manifest/ManifestStore.php :: manifestArray() |
| AC8 | tests/Unit/Manifest/ManifestStoreTest.php :: AC8: a claim label that is neither v1 nor v2 is an error / SPEC-007 | src/Manifest/Manifest.php :: fromBox() (the version match) |
| AC9 | tests/Unit/Manifest/ManifestStoreTest.php :: AC9: a claim missing a required field is an error naming the field and the version / SPEC-007 | src/Manifest/Claim.php :: fromMap() |
| AC10 | tests/Unit/Manifest/ManifestStoreTest.php :: AC10: a URI that resolves to nothing, to the wrong place, or to an unknown box is an error / SPEC-007 | src/Manifest/Manifest.php :: resolve(), checkReferences() |
| AC11 | tests/Unit/Manifest/ManifestStoreTest.php :: AC11: a hashed URI without a byte-string hash is an error / SPEC-007 | src/Manifest/Claim.php :: hashedUris(); src/Manifest/HashedUri.php |
| AC12 | tests/Unit/Manifest/ManifestStoreTest.php :: AC12: structural faults in the manifest are errors / SPEC-007 | src/Manifest/Manifest.php :: fromBox(), theOne(), singleCbor(); src/Manifest/ManifestStore.php :: fromTree() |
| AC13 | tests/Unit/Manifest/ManifestStoreTest.php :: AC13: invalid JSON in a json box is an error naming the assertion, never the bytes / SPEC-007 | src/Manifest/Manifest.php :: assertionData() (json) |
| AC14 | tests/Unit/Manifest/ManifestStoreTest.php :: AC14: a claim_generator_info without a name is an error / SPEC-007 | src/Manifest/Claim.php :: generatorInfo() |
| AC16 (amendment 11) | tests/Unit/Manifest/ManifestStoreTest.php :: AC16: a claim v1 manifest labelled with digits only is read, and every document keeps its shape (amendment 11) (4 files); AC16: a claim v2 manifest labelled with digits only is refused, as c2patool refuses it (amendment 11) (2 files) / SPEC-007 | src/Manifest/ManifestStore.php :: \$manifests (its type); src/Manifest/ManifestGraph.php :: fromStore(); src/Manifest/UpdateManifestCheck.php; src/Verifier/VerificationReport.php :: toJson(); src/Verifier/EvidenceDocument.php :: of(), json(); bin/make-numeric-label-variants.php |
| AC15 (amendment 10) | tests/Unit/Manifest/ManifestStoreTest.php :: AC15: an assertion label of digits only is a label like any other (amendment 10) (3 files) / SPEC-007 | src/Manifest/Manifest.php :: \$assertions (its type); src/Manifest/ManifestGraph.php :: assertionLabels(); src/Manifest/ManifestStore.php; src/Manifest/IconReferenceCheck.php; src/Manifest/UpdateManifestCheck.php; bin/make-numeric-label-variants.php |
| AC15 | tests/Unit/Manifest/ManifestStoreTest.php :: AC15: a float JSON cannot hold is rendered as its name, and the report encodes (amendment 6, step 247) / SPEC-007 | src/Manifest/ManifestStore.php :: plain() |
| AC16 | tests/Unit/Manifest/ManifestProbesTest.php :: AC16: a manifest box of type c2md is read as a standard manifest (SPEC-007 amendment 7) / SPEC-007 | src/Jumbf/JumbfParser.php :: UUID_MANIFEST_C2MD; src/Manifest/ManifestStore.php :: fromTree() |
| AC17 | tests/Unit/Manifest/ManifestProbesTest.php :: AC17: two manifests with one label make the store malformed / SPEC-007 | src/Manifest/ManifestStore.php :: fromTree() (the label) |
| AC18 | tests/Unit/Manifest/ManifestProbesTest.php :: AC18: a version 2 manifest whose label is not a C2PA URN is claim.malformed / SPEC-007 | src/Manifest/Manifest.php :: read(), C2PA_URN |
| AC19 | tests/Unit/Manifest/ManifestProbesTest.php :: AC19: a version 2 claim whose claim_generator_info is an empty map is claim.malformed / SPEC-007 | src/Manifest/Claim.php :: fromMap() |
| AC20 (amendment 8) | tests/Unit/Manifest/ManifestProbesTest.php :: AC20: a version 2 manifest labelled in the deprecated urn:uuid form is accepted / SPEC-007 | src/Manifest/Manifest.php :: read(), UUID_URN |
| AC21 (amendment 9) | tests/Unit/Manifest/ManifestStoreTest.php :: AC21: of two assertion boxes with one label, every check reads the one the claim's reference resolves to / SPEC-007 | src/Manifest/Manifest.php :: read() |

Amendment 9 (step 403): the test red first (the kept box was the second),
green after. The corpus before and after: 0 of 1,854 runs moved.
