# SPEC-021: Validating the ingredient manifests

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-09-22                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

SPEC-020 reads the ingredient assertions and walks the graph, but the
manifests it finds are still never looked at: a store with more than one
manifest is refused with `general.error` ("ingredient manifests are not
validated before M7"), because a fault in a manifest nobody examined must
not yield `Trusted` — `adobe-20220124-E-uri-CIE-sig-CA`, tampered only in
its ingredient, was `Trusted` here before SPEC-013 amendment 5 refused the
whole class. Eighteen corpus files are refused this way, and with them
every real editing history: a photograph opened in Lightroom and placed in
a composite carries two or three manifests, and this verifier says nothing
about any of them.

This spec validates them. For each manifest the graph reached: the hash
the referring assertion recorded over its box (C2PA 2.4 §15.11.3.3.2), and
then the manifest itself — its signature, certificate profile, chain and
trust, its timestamp, its hashed URIs, its actions — everything the active
manifest gets except the hard binding, which an ingredient cannot have
checked because its asset's bytes are not in this file (§15.11.3.3.1:
"content bindings are not evaluated"). The statuses are scoped to the
ingredient assertion that named the manifest, so they render in
`validation_results.ingredientDeltas` where SPEC-020 put the graph's.

One rule of the specification decides how this reads: an ingredient
assertion records what its writer found when it used the ingredient
(`validationStatus` in v1/v2, `validationResults` in v3, §18.16.12.4), and
a *failure* recorded there "is considered an explicit statement by the
claim generator that an actor has acknowledged validation errors in the
ingredient's C2PA Claim itself and has chosen to proceed". c2pa-rs
implements that by dropping, from the report, every status an ingredient
assertion already recorded — which is why `adobe-20220124-CIE-sig-CA`, an
ingredient whose *signature is genuinely broken*, is `Trusted` at
c2patool. The maintainer decided on 2026-09-22 (step 53 §4.2) to copy that
exactly, with c2pa-rs's guard against the obvious abuse: a status about
the **active** manifest is never dropped, so an attacker-authored
ingredient assertion cannot cancel a failure in the manifest that is
actually being verified (CAI-12751).

**What goes wrong without it.** Every multi-manifest file is `Invalid`,
which is a refusal, not a verdict — the caller cannot tell "we do not look
at this" from "this is broken". And the four corpora's most interesting
files, the ones with real ingredient histories, measure nothing.

**Measured before writing this spec** (step 53 and the simulation of
2026-09-22, `m7-validate.php` / `m7-state.php` in the scratch directory,
against c2patool 0.27.22 with `full.settings.json`):

- Of the seventeen readable multi-manifest files, **six** carry a
  reference whose hash matches the manifest box's payload (§8.4.2.3), and
  **eleven** a reference that matches the *claim's CBOR bytes* instead —
  the pre-1.3 form c2pa-rs still accepts (`verify_by_alg(alg, hash,
  ingredient.data())`). c2patool issues `ingredient.manifest.validated`
  only on the box-payload match, never on the legacy one, and neither is
  a failure.
- Running this verifier's existing checks on each referenced manifest and
  then dropping what the assertion recorded gives, per file, **exactly
  c2patool's delta failures** on fourteen of the seventeen; the three that
  differ (`ocsp`, `ocsp_with_assertion`, `exp-test1`) differ by
  `signingCredential.expired` only — their TSAs are not in the settings,
  so the signer is judged at *now*, which is the named leniency those
  three files already carry for their active manifest
  (`SPEC013_RS_TSA_NOT_CONFIGURED`, ADR-0004 decision 3).
- Simulating the whole verdict gives **c2patool's `validation_state` on
  sixteen of the eighteen** files; the two that differ are `ocsp` and
  `ocsp_with_assertion` for that same reason.
- Without the dropping rule, four files would report failures c2patool
  does not (`claimSignature.mismatch` on the two `CIE-sig-CA` files and
  `E-uri-CIE-sig-CA`, `assertion.hashedURI.mismatch` on
  `CACAE-uri-CA`) — the rule is not an optimisation, it is the
  specification's meaning of a recorded failure.

## Scope

**In scope**

- `Manifest\IngredientManifestCheck` (name illustrative): for each entry of
  `ManifestGraph::$referenced`, in walk order, and scoped to the ingredient
  assertion's URI:
  1. **The box hash.** The referring hashed URI's `hash` compared with the
     hash of the referenced manifest's superbox payload (SPEC-020's
     `Superbox::payload()`, C2PA 2.4 §8.4.2.3) under the reference's `alg`
     or, absent that, the *referenced* claim's `alg` (SHA-256 when it has
     none). A match is `ingredient.manifest.validated` (success), url the
     reference's url **verbatim** (c2patool prints what the writer wrote:
     `self#jumbf=/c2pa/<label>` in most files, `…/c2pa.claim` in
     `update_manifest`). No match: the same hash over the referenced
     claim's CBOR bytes (the pre-1.3 form) — a match there is silent,
     neither success nor failure, as c2patool. Neither: a failure
     `ingredient.manifest.mismatch` with that url.
  2. **The manifest itself**, whatever the hash said (c2pa-rs validates
     the ingredient claim even after a box-hash match; a "short circuit"
     the code names but does not take): the timestamp check, the claim
     signature, the certificate profile, the chain and trust under the
     same `TrustSettings` as the active manifest, the hashed URIs, the
     actions assertion. **Not** the data hash: an ingredient has no hard
     binding to this file's bytes.
- **Dropping what the ingredient assertion recorded** (§18.16.12.4,
  c2pa-rs `ValidationResults::from_store`): a status produced under an
  ingredient assertion is left out of the report when the assertion's
  recorded list holds an entry with the same code *and* the same url,
  where a recorded url that is relative (`self#jumbf=c2pa.assertions/…`)
  is first made absolute against the manifest the assertion references.
  The guard: a status whose url names the **active** manifest is never
  dropped. v1/v2 read `validationStatus`; v3 reads
  `validationResults.activeManifest` (its three lists) and
  `validationResults.ingredientDeltas[].validationDeltas` (the same),
  since a v3 assertion records the whole tree it validated.
- **Lifting SPEC-013 amendment 5**: a store with more than one manifest is
  no longer refused for being multi-manifest. What still refuses, each for
  its own named reason: a `c2um` update manifest (the JUMBF parser,
  SPEC-005 AC13, until SPEC-022), a CAWG identity assertion (SPEC-013
  amendment 7), a claim with a non-empty `redacted_assertions` (new, see
  below), and the graph's bounds (SPEC-020).
- **Redactions refused.** A claim in the store whose `redacted_assertions`
  is non-empty is `general.error` on the store: the specification then
  requires the claim-signature-hash method (§15.11.3.3.1) and the
  `assertion.notRedacted` check, and no corpus file has one to measure
  against. Named in `docs/comparison.md`; the maintainer decided this on
  2026-09-22 (step 53 §4.3).
- `Report\StatusCode` gains `ingredient.manifest.validated` (a success) and
  `ingredient.manifest.mismatch` (a failure).
- `checks_performed` gains `ingredients` after `actions`, when the graph
  reached at least one manifest.
- The report's `manifests` map keeps every manifest in the store, as
  today; `ingredients[].validation_status` (what the *writer* recorded)
  stays what SPEC-020 renders — this spec adds no field to it.

**Out of scope** (each needs its own spec before it may be built)

- Update manifests (`c2um`): SPEC-022, which also brings §15.12's rule
  that the hard binding then lives in the `parentOf` chain.
- The claim-signature-hash method (§15.11.3.3.1) and
  `ingredient.claimSignature.validated` / `.mismatch` / `.missing`: they
  exist for redacted ingredient manifests, which this spec refuses. When
  a redaction fixture exists, that spec adds both.
- `assertion.notRedacted`, `assertion.selfRedacted` (§15.11.3.3): the same.
- Validating the *shape* of a recorded `validationResults` beyond what the
  dropping rule reads, or reporting a v3 assertion whose record disagrees
  with what this verifier finds (§15.11.3.3's "return it as part of the
  validation results" concerns a claim generator writing an assertion, not
  a verifier reporting).
- CAWG identity assertions in an ingredient manifest: refused as in the
  active manifest.
- OCSP and revocation, in any manifest: never in the verification path.

## Behavior

Acceptance criteria as Given/When/Then. Each is individually testable and will be
covered by a Pest test tagged `->group('SPEC-021')`. At least one criterion MUST
be an error / malformed-input path. Unknown input is an error, never an
assumption: this project fails closed.

The oracle is c2patool 0.27.22's recorded JSON over the corpora
(`--settings full.settings.json`, and without settings for the writers
corpus), plus signed variants made in the tests-first step from the
multi-manifest files.

- **AC1 — the box hash: validated, legacy, mismatch**
  - Given `c2pa-rs/CACA.jpg` (a v3 reference matching the box payload),
    `public-testfiles/adobe-20220124-CACA.jpg` (a v1 reference matching
    the claim's CBOR bytes) and a variant of the first with one byte of
    the ingredient manifest's box changed after signing
  - When the ingredient manifests are checked
  - Then the first reports `ingredient.manifest.validated` (success) with
    url `self#jumbf=/c2pa/urn:c2pa:5259041e-…:contentauth` — c2patool's
    code, url and place in the delta; the second reports neither that
    code nor a failure; the third reports `ingredient.manifest.mismatch`
    (failure) with the reference's url, and the file is `Invalid`.

- **AC2 — the manifest is validated, not just hashed** *(the rule that matters)*
  - Given a variant of `c2pa-rs/CACA.jpg` in which the ingredient
    manifest's *signature* is broken while the referring hashed URI is
    re-computed so that the box hash still matches
  - When `Verifier::verify()` runs
  - Then the report holds `claimSignature.mismatch` scoped to the
    ingredient assertion **next to** `ingredient.manifest.validated`, and
    the state is `Invalid` — a matching box hash never stands in for
    validating the manifest.

- **AC3 — every corpus file: the state and the delta failures are c2patool's**
  - Given the seventeen `_MULTI` files this verifier's JUMBF parser reads
    (`update_manifest` is a `c2um` box) with `full.settings.json`
  - When the Verifier runs
  - Then `validation_state` equals c2patool's on all but `ocsp` and
    `ocsp_with_assertion`, which are `Invalid` here for
    `signingCredential.expired` (their TSAs are not configured — the
    existing `SPEC013_RS_TSA_NOT_CONFIGURED` leniency, now visible in an
    ingredient as well); and for every file the set of failure codes in
    `validation_status` equals c2patool's, except those two and
    `signingCredential.expired`. The `_MULTI` exception lists in
    `tests/Pest.php` shrink to the files still refused by name
    (`update_manifest`, `cawg_ica`), and SPEC-013 AC11's "more than one
    manifest is `general.error`" criterion is replaced by this one.

- **AC4 — what the ingredient assertion recorded is dropped, and only that** *(the specification's rule)*
  - Given `public-testfiles/adobe-20220124-CIE-sig-CA.jpg` (the ingredient
    assertion records `claimSignature.mismatch` for a signature that is
    genuinely broken), `c2pa-rs/CIE-sig-CA.jpg` (the same in v2) and
    `c2pa-rs/CACAE-uri-CA.jpg` (a recorded `assertion.hashedURI.mismatch`)
  - When the Verifier runs
  - Then all three are `Trusted`, exactly as c2patool, and the dropped
    statuses appear nowhere in the report; and the *recorded* list is
    still visible to the caller in `manifests[<label>].ingredients[].validation_status`
    (SPEC-020's rendering), so nothing is hidden — only re-reported.
  - And given `public-testfiles/adobe-20220124-E-uri-CIE-sig-CA.jpg`,
    where one fault (the ingredient's `c2pa.actions` hashed URI) is *not*
    in the recorded list
  - Then that one is reported, the state is `Invalid`, and the codes equal
    c2patool's.

- **AC5 — the guard: a recorded status never cancels the active manifest's** *(required: error path)*
  - Given a signed variant of the PNG fixture whose ingredient assertion
    records `claimSignature.mismatch` with the url of the **active**
    manifest's signature box, and whose active manifest's signature is
    then broken
  - When the Verifier runs
  - Then `claimSignature.mismatch` is reported for the active manifest and
    the state is `Invalid`: a status whose url names the active manifest
    is never dropped, whatever any ingredient assertion claims
    (c2pa-rs's CAI-12751 guard, copied).

- **AC6 — a redaction is refused** *(error path)*
  - Given a signed variant whose claim carries a non-empty
    `redacted_assertions`
  - When the Verifier runs
  - Then the report is `Invalid` with one `general.error` on the store
    naming redactions and the spec that will validate them, and no
    ingredient status is produced for that store.

- **AC7 — the data hash never runs on an ingredient**
  - Given `public-testfiles/adobe-20220124-CACA.jpg`
  - When the Verifier runs
  - Then `assertion.dataHash.match` appears exactly once, for the active
    manifest, and no `assertion.dataHash.*` status is scoped to an
    ingredient assertion — even though every ingredient manifest in that
    file carries a `c2pa.hash.data` of its own (they bind *their* asset,
    which is not this file).

- **AC8 — `checks_performed` and the report's shape**
  - Given a multi-manifest file and a single-manifest file
  - When the Verifier runs
  - Then the first lists `['timestamp', 'signature', 'certificate',
    'trust', 'hashedUris', 'actions', 'ingredients', 'dataHash']` and the
    second the same without `ingredients`; the deltas hold the ingredient
    statuses grouped by assertion URI in walk order (SPEC-020 AC9's
    shape); and `validation_status` lists the active manifest's failures
    before the deltas'.

- **AC9 — one ingredient manifest, two references** *(a graph, not a tree)*
  - Given `public-testfiles/adobe-20220124-CAIAIIICAICIICAIICICA.jpg`,
    where one manifest is named by more than one assertion
  - When the Verifier runs
  - Then that manifest is validated once, its statuses are scoped to the
    assertion that named it first (the walk order of SPEC-020), and the
    state and failure codes equal c2patool's.

- **AC10 — the corpora and the fuzzer stay green** *(the drift alarms)*
  - Given the four corpora, the own variants and `bin/fuzz.php` with its
    recorded seed
  - When the alarms run
  - Then no single-manifest verdict changes; the writers, official and
    c2pa-rs alarms hold with the shrunken exception lists; and no
    exception escapes the verifier on a mutated multi-manifest file.

- **AC11 — only a validated manifest on the graph may acknowledge a fault** *(amendment 6; required: error path)*
  - Given a store whose ingredient graph reaches some manifests and not
    others, where an unreached manifest's ingredient assertion records a
    fault that a reached manifest really has
  - When the recorded set is built and the statuses are weighed against it
  - Then only the active manifest's and the reached manifests' ingredient
    assertions contribute to the set, and the fault stays in the report.
    A fault of the manifest that supplies an update manifest's hard binding
    is never dropped, whoever recorded it.

- **AC12 — every reference's hash is checked** *(amendment 7; required: error path)*
  - Given `graph-fuzz/ingredient-second-reference-wrong-hash.png`, whose
    active manifest names one ingredient manifest in two assertions, the
    first with the right hashes and the second with wrong ones, and
    `graph-fuzz/redacted-ingredient-second-reference-wrong-hash.png`, the
    same with that manifest redacted from (so the claim-signature hash
    decides, C2PA 2.4 §15.11.3.3.1)
  - When the Verifier runs with `graph-fuzz/graph-fuzz-root.settings.json`
  - Then the first assertion carries `ingredient.manifest.validated`
    (`ingredient.claimSignature.validated`), the second
    `ingredient.manifest.mismatch` (`ingredient.claimSignature.mismatch`),
    the manifest's own statuses appear once, under the first assertion
    (AC9), and the state is `Invalid` with `c2patool` 0.28.2's failures
    delta by delta.

- **AC13 — a CAWG identity assertion in a reached manifest is refused** *(amendment 8; required: error path)*
  - Given a signed PNG under a throw-away root whose active manifest names
    one ingredient manifest (v3 ingredient assertion, right hashes) that
    carries a `cawg.identity` assertion, a second whose ingredient
    manifest carries `cawg.identity__2`, and the control whose ingredient
    manifest carries neither, all verified with the root as the anchor
  - When the Verifier runs
  - Then the first two are `Invalid`, each with exactly one
    `general.error` on
    `self#jumbf=/c2pa/<ingredient label>/c2pa.assertions/<that label>`
    that is not scoped to an ingredient and not acknowledged, while
    `ingredient.manifest.validated` still stands under the ingredient
    assertion; the control is `Trusted`. Recorded next to it: `c2patool`
    0.28.3 on the first says `Invalid`

- **AC14 — many references to one manifest cost one hash** *(amendment 9; required: malformed input)*
  - Given a PNG built in the test, unsigned (no key is needed: the
    ingredient check runs whatever the signatures say): an ingredient
    manifest (claim v1) carrying one assertion of 2 MB, and an active
    manifest naming it in 255 ingredient assertions with the right box
    hash; and the same with one ingredient assertion
  - When each is verified
  - Then each of the 255 assertions carries its own
    `ingredient.manifest.validated`, under its own URL, as before; and
    the file with 255 references returns within three times the time of
    the file with one, plus 0.1 s
  - And AC12 stays as it is: a second reference with a wrong hash is
    still `ingredient.manifest.mismatch` under that reference

## References

- Specification: C2PA 2.4 §15.11.2 (validate each ingredient, whatever its
  relationship), §15.11.3.3 (the recursive algorithm, the two validation
  methods, "if the ingredient assertion contains a validationResults
  field …"), §15.11.3.3.2 (the manifest hash method,
  `ingredient.manifest.validated` / `.mismatch` / `.missing`),
  §15.11.3.3.1 (the claim-signature method — out of scope here),
  §8.4.2.3 (hashing a JUMBF box), §18.16.12.4 (what a recorded failure
  means), §15.12 (the asset's content is bound by the active manifest).
  Read 2026-09-22 (step 53).
- Oracle: c2patool 0.27.22 on the eighteen multi-manifest corpus files
  (`tests/Fixtures/c2patool/`), the delta contents of `CACA`,
  `CACAE-uri-CA`, `CIE-sig-CA`, `ocsp_with_assertion` read code by code;
  the simulation of 2026-09-22 (step 55's note) that measured, with this
  verifier's own checks: six box-payload hashes, eleven legacy hashes,
  fourteen of seventeen files' delta failures equal, sixteen of eighteen
  states equal, and the two exceptions named above.
- Reasoned (from c2pa-rs 0.90.22 `store.rs` `ingredient_checks`,
  `validation_results.rs` `from_store` and `validation_state`): that the
  ingredient claim is validated even when the box hash matched; that the
  dropping compares code and url (and `kind`, which follows from the
  code here); that the active-manifest guard is two independent tests in
  c2pa-rs, of which this verifier keeps the one it can apply (the url
  names the active manifest — this verifier has no "logged outside an
  ingredient scope" signal beyond the scope it sets itself).

## API sketch

Illustrative only — not binding implementation.

```php
// namespace Provemark\C2paVerifier\Manifest;

final readonly class IngredientManifestCheck
{
    public function __construct(
        private ClaimSignatureCheck $signature = new ClaimSignatureCheck,
        private CertificateProfileCheck $certificate = new CertificateProfileCheck,
        private ChainCheck $trust = new ChainCheck,
        private HashedUriCheck $hashedUris = new HashedUriCheck,
        private ActionsCheck $actions = new ActionsCheck,
        private TimestampCheck $timestamp = new TimestampCheck,
    ) {}

    /**
     * Every manifest the graph reached, in walk order, each scoped to the assertion that named it.
     *
     * @return list<ValidationStatus>
     */
    public function check(ManifestStore $store, ManifestGraph $graph, ?TrustSettings $settings): array;

    /** The box hash of one reference: validated, legacy (silent), or mismatch. */
    public function hash(Manifest $ingredient, HashedUri $reference, string $scope): ?ValidationStatus;

    /**
     * The statuses an ingredient assertion already recorded, as "code url" keys with relative
     * urls made absolute against the manifest it references (v1/v2 validationStatus, v3
     * validationResults — activeManifest and every ingredientDelta).
     *
     * @return list<string>
     */
    public static function recorded(IngredientAssertion $ingredient): array;
}
```

`StatusCode` gains `ingredient.manifest.validated` (success) and
`ingredient.manifest.mismatch` (failure). The Verifier calls the check
after `actions` and before `dataHash`, adds `ingredients` to
`checks_performed`, and drops the multi-manifest refusal of SPEC-013
amendment 5 (which that spec records as amended by this one). Deptrac:
`Manifest` would need `Cose`, `Trust`, `Hash` and `Timestamp`, which
inverts today's arrows — so the check lives in the `Verifier` layer
instead, beside the orchestration that already holds those collaborators.

## Open questions

- **Where the check lives.** `Manifest` may not depend on `Cose`, `Trust`,
  `Hash` or `Timestamp` (Deptrac, and the layering is deliberate: the
  parsers know nothing of cryptography). The check therefore belongs in
  `src/Verifier/` — `Verifier\IngredientManifestCheck` — which already
  depends on everything it needs. *Non-blocker; decided in the
  tests-first step, named here so the reader is not surprised.*
  *Status 2026-10-08 (step 279):* decided, a design question.
- **The timestamp of an ingredient.** `TimestampCheck` supplies the time a
  signer's validity is judged at. An ingredient manifest's own timestamp
  is used for its own signer, exactly as for the active manifest; the
  active manifest's time is never borrowed. *Decided; measured in AC3
  (the DigiCert-timestamped Adobe ingredients are `Trusted` this way).*
  *Status 2026-10-08 (step 279):* decided, and measured in SPEC-021 AC3.
- **`ingredient.manifest.missing` twice.** c2patool reports it once
  scoped and once unscoped; SPEC-020 reports it once. Unchanged here.
  *Non-blocker.*
  *Status 2026-10-08 (step 279):* about the report's shape, no verdict.
- **A v3 record that disagrees with what this verifier finds.** The
  specification would have a claim generator merge both; a verifier that
  re-validates finds its own answer, and the dropping rule only removes
  what both say. Nothing is added for a record that claims a *success*
  this verifier does not find: the verifier's own failure stands.
  *Decided.*
  *Status 2026-10-08 (step 279):* decided; about a verdict, fail closed: the verifier's own failure stands.

## Amendments

1. **2026-09-22, step 56b, measured** — AC2's "one scope" was written for
   the variant and is wrong for the report: the *ingredient* manifest of
   `CACA` has an ingredient assertion of its own, so SPEC-020's
   `ingredient.unknownProvenance` gives the report a second delta. The
   criterion holds for the statuses this spec adds, which is what it was
   about; the test says so.
2. **2026-09-22, step 56b, measured** — AC8's `checks_performed` list
   holds `ingredients` only where the graph actually reached a manifest,
   which the Scope already said: `adobe-20220124-E-clm-CAICAI` names a
   manifest that is not in the store, so there is nothing to validate and
   the key is absent. The criterion's example is narrowed to the files
   that do reach one.
3. **2026-09-22, step 56b, consequences in the existing alarms** — three
   criteria of earlier specs had to change with this one, which AC3
   foresaw for the first: SPEC-013 AC11 no longer expects a refusal for a
   multi-manifest store (it expects c2patool's state and
   `checks_performed` with `ingredients`), SPEC-013 AC12's "stricter"
   list keeps only `update_manifest` of the `_MULTI` names, and SPEC-017's
   test helper reads the **active** manifest's statuses only, since an
   ingredient's timestamp is now checked too and its statuses are scoped.
   The `_MULTI` lists in `tests/Pest.php` stay as the enumeration of
   multi-manifest files, no longer as "expected `Invalid`".

4. **2026-09-22, step 57b, measured on `update_manifest.jpg` (SPEC-022
   amendment 5)** *(confirmed by Maurice van Loon, 2026-09-22)* — the drop set is the union of what **every** ingredient
   assertion in the store recorded, not only the assertion a status was
   found under, and it covers the graph's scoped statuses (SPEC-020's
   `ingredient.unknownProvenance` and friends) as well as this spec's. A
   v3 assertion records the whole tree it validated, so c2patool drops a
   parent's statuses on the strength of the active manifest's record.
   `IngredientManifestCheck::recordedInStore()`; the active-manifest guard
   is unchanged.

5. **2026-09-24, step 129b, with SPEC-035's implementation** — AC6's
   refusal is lifted, as scope item *"Redactions refused"* foresaw
   (*"when a redaction fixture exists"*). The fixture now exists (step 128),
   and SPEC-035 validates it. `ingredient-manifest/redacted.png` is still
   `Invalid`. Its reason is now `c2patool` 0.28.0's, code for code:
   `assertion.selfRedacted`, `assertion.action.redacted` and
   `assertion.notRedacted` instead of `general.error`. AC6's test asserts
   that no `general.error` remains. A redacted hard binding keeps the
   refusal (SPEC-035 amendment 2).

   **Weight B: one fixture's failure codes change; its verdict does not.**

   Confirmed by Maurice van Loon, 2026-09-24 (step 129).

6. **2026-09-25, step 149, found by the security review.** Amendment 4
   built the set of acknowledged faults from every ingredient assertion in
   the store, including manifests the graph never reaches and never
   validates. Such a manifest could therefore cancel a real fault of a
   manifest that is validated, including the fault that shows an update
   manifest's asset no longer matches its binding. The set now comes only
   from the active manifest and from the manifests the graph reaches. A
   fault of the binding manifest of an update manifest is never dropped.
   New criterion AC11.

   **Weight A.** Files that were wrongly `Valid` or `Trusted` become
   `Invalid`.

   Confirmed by Maurice van Loon, 2026-09-25 (step 149).

7. **2026-10-24, step 408, found by the graph fuzzer (step 407).**
   `check()` validated each referenced manifest once, through the first
   assertion that names it, and compared only that assertion's hash. A
   second assertion naming the same manifest with a wrong hash was never
   compared, so such a file was `Trusted`; `c2patool` 0.28.2 says
   `Invalid`, `ingredient.manifest.mismatch` under the second assertion.
   C2PA 2.4 §15.11.3.3.2 checks the box hash per ingredient assertion. Now
   the hash of every assertion that names a manifest is checked, each under
   that assertion, by the box hash or, for a manifest redacted from, the
   claim-signature hash. The manifest itself is still validated once, under
   the first assertion (AC9); `c2patool` validates it again under each one,
   which repeats statuses but changes no verdict (`docs/comparison.md`).
   New criterion AC12.

   **Weight A.** Files that were wrongly `Trusted` become `Invalid`. No
   corpus file moves (0 of 1,854 runs).

   Confirmed by Maurice van Loon, 2026-10-24 (step 408, choice A).

8. **2026-10-29, step 502, found by the security review before 0.10.0.**
   The Scope names a CAWG identity assertion among what still refuses,
   and the out-of-scope list says one in an ingredient manifest is
   "refused as in the active manifest". The code looked at the active
   manifest only (`Verifier::verify()`): an ingredient manifest the graph
   reaches and validates could carry a `cawg.identity` assertion with a
   credential this verifier never examined, and the file was `Trusted`;
   `c2patool` 0.28.3 says `Invalid` (`assertion.required.missing`, listed
   under the active manifest's failures). Now every manifest the graph
   reaches is held to SPEC-013 amendment 24's rule, as the active one is.
   The refusal is a `general.error` on that manifest's assertion URI and
   is **not** scoped to an ingredient, so no recorded `validationResults`
   can acknowledge it away (amendment 4's dropping rule matches scoped
   statuses only). A manifest no assertion reaches is not validated and
   stays outside this rule, as it stays outside every other. New
   criterion AC13.

   **Weight A.** Files that were wrongly `Trusted` become `Invalid`. No
   corpus file is expected to move.

   Approved by Maurice van Loon, 2026-10-29 (step 502).

9. **2026-10-29, step 514, found by the security review before 0.10.0; measured** *(approved by Maurice van Loon, 2026-10-29)* —
   Amendment 7 made `check()` compare the hash of every assertion that
   names a manifest, each under that assertion (C2PA 2.4 §15.11.3.3.2).
   Each comparison hashed the manifest's box again. Measured on the
   review's probe (an ingredient manifest with an assertion of 15 MB,
   named by 255 ingredient assertions, MAX_ASSERTIONS being 256): 9.4 s,
   some 3.8 GB hashed; with one reference, 0.11 s. The verdict is right;
   the time grows with the number of references times the size of the
   manifest, from a file of 15 MB.

   Now `check()` computes each digest once per manifest, route (the box
   or, pre-1.3, the claim bytes) and algorithm, and compares every
   reference against it. Each reference is still compared, and reported,
   under its own assertion; nothing is compared that was not compared
   before. The digests live for one `check()` call only: kept across
   calls, one file's digest could meet another file's manifest, which is
   the way to a wrong `Valid`. `ActionsCheck::claimLabels()` of the
   store, the same for every reached manifest, is computed once before
   the loop instead of once per manifest. New criterion AC14.

   **Weight A.** No status and no verdict moves; a file that took
   seconds per reference takes one hash per manifest.

10. **2026-12-28, step 659, with SPEC-095 amendment 21.** Amendment 8's
    rule holds through CAWG's own codes now that no identity assertion is
    refused: an identity assertion in a reached manifest is judged, its
    failure (AC13's files: `cawg.identity.cbor.invalid`) not scoped to an
    ingredient and never acknowledged away, where it was `general.error`.
    Confirmed by Maurice van Loon, 2026-12-28.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC1 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`hash()`); src/Report/StatusCode.php |
| AC2 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC2 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`check()`, `manifest()`) |
| AC3 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC3 / SPEC-021; tests/Unit/Verifier/VerifierTest.php :: AC11, AC12 / SPEC-013 | src/Verifier/Verifier.php (the refusal of SPEC-013 amendment 5 removed) |
| AC4 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC4 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`recorded()`, `drop()`) |
| AC5 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC5 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`drop()`, the active-manifest guard) |
| AC6 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC6 / SPEC-021 | src/Hash/HashedUriCheck.php :: redactions(), notRedacted() (amendment 5: SPEC-035's rules) |
| AC7 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC7 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`manifest()`: no data hash) |
| AC8 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC8 / SPEC-021 | src/Verifier/Verifier.php (`checks_performed`); src/Report/ValidationResult.php |
| AC9 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC9 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`check()`: the first assertion that named it) |
| AC10 | tests/Unit/Verifier/VerifierTest.php :: AC10–AC13 / SPEC-013; tests/Unit/Cli/CommandTest.php :: AC11 / SPEC-019; bin/fuzz.php | the whole verification path |
| AC11 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC11 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`recordedInStore()`, `drop()`); src/Verifier/Verifier.php (the binding manifest passed to `drop()`) |
| AC12 | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC12 / SPEC-021 | src/Verifier/IngredientManifestCheck.php (`check()`: the hash of every reference) |
| AC13 (amendment 8) | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC13 / SPEC-021 | src/Verifier/Verifier.php :: verify() (the CAWG refusal over the manifests the graph reaches, unscoped); bin/make-cawg-variants.php; tests/Fixtures/cawg/ |
| AC14 (amendment 9) | tests/Unit/Verifier/IngredientManifestCheckTest.php :: AC14: many references to one manifest cost one hash, each still reported under its own assertion (amendment 9) / SPEC-021 | src/Verifier/IngredientManifestCheck.php :: check(), hashOnce(), digest(), claimSignature() |

`src/Verifier/IngredientManifestCheck.php` maps to this spec; `StatusCode`'s two new cases are its. Measured 2026-09-22: 7 red (2 already true) → 9 green, `composer check` exit 0, 336 tests, 312 fuzz runs with no fault.
