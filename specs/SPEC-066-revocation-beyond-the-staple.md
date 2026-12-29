# SPEC-066: Revocation beyond the signer's own staple — CA certificates and certificate-status assertions

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-10-09                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

SPEC-030 reads the OCSP responses a signer staples in the COSE `rVals`
header, about the signer's own certificate. C2PA 2.4 §15.9 asks for more,
and two parts of it need no network:

- **A. CA certificates.** *"Discovery of the revocation status of the
  signer's certificate and all CA certificates that are part of the trust
  chain is important."* The validator *should* use OCSP responses in the
  manifest about a CA. §14.5.2 says a claim generator *should* staple
  them for the intermediates it includes. *"If the validator determines
  that a CA certificate was revoked at the time indicated in a trusted
  time-stamp, or at the current time if no trusted time-stamp is present,
  then the claim signature shall be rejected with a failure status of
  `signingCredential.untrusted`."*
- **B. Certificate-status assertions.** *"If subsequent claim generators
  added certificate status assertions in other C2PA Manifests in the C2PA
  Manifest Store, the validator shall use those OCSP response(s)... If
  more than one OCSP response for the certificate is found, the validator
  shall try each one until one successfully passes validation."*
  (§18.19: `c2pa.certificate-status`, `{ "ocspVals": [1* bstr] }`.)

This verifier does neither (candidates P05-5, P05-6). `c2pa-rs` 0.91.1
matches stapled responses to the end-entity certificate only
(`cert_id_matches_signer`). It collects certificate-status assertions
(`store.rs`), but uses them only when `builder.certificate_status_should_override`
is set, and that setting defaults to off. So `c2patool` ignores both:
adopting them is stricter than `c2patool`, by the specification's rule.

## Scope

**In scope**

1. **A — a CA in the path.** For each CA certificate of the path the trust
   check built from the leaf towards the anchor, the anchor itself
   excluded (it is trusted by configuration), every stapled `rVals`
   response is offered with that CA as the subject and the next
   certificate of the path as its issuer. `OcspCheck`'s rules hold
   unchanged: the CertID must match, the response must verify under a
   responder tied to that issuer (RFC 6960 §4.2.2.2), the time window must
   hold. Then:
   - a verified `revoked` (not `removeFromCRL`) at the judged time makes
     the path reach no anchor: `signingCredential.untrusted` naming the CA;
   - anything else about a CA adds no status. §15.9 defines no success
     code for a CA, and an unverifiable response may never fail a file
     (SPEC-030 rule 2).
2. **B — certificate-status assertions.** The OCSP responses of every
   `c2pa.certificate-status` assertion the claim of any manifest in the
   store lists join the pool `OcspCheck` reads for a signer, after that
   signer's own `rVals`. A response applies to a certificate only when its
   CertID names it. The CertID is self-identifying, so it does not matter
   which manifest carries the response. As SPEC-030 already does, a
   verified `revoked` wins; otherwise the first verified `good` gives
   `signingCredential.ocsp.notRevoked`, with an explanation that names the
   assertion it came from. This holds for the active manifest's signer and
   for every ingredient manifest's signer this verifier validates. An
   assertion that does not decode adds nothing (step 322: its shape is not
   judged).
3. The same limits as SPEC-030 (`DEFAULT_MAX_RESPONSES`,
   `DEFAULT_MAX_RESPONSE_BYTES`), counted over the pool.
4. Probes from `bin/make-ocsp-variants.php`, grown: responses about an
   intermediate (good, revoked), and files carrying a certificate-status
   assertion, judged by both `c2patool` versions.

**Out of scope** (each needs its own spec before it may be built)

- Online OCSP, AIA lookups and CRLs (§15.9.2): no network in the
  verification path, by rule.
- The trust anchor's own revocation.
- The five `notRevoked`/`skipped` timing differences of candidate P05-7.

## Behavior

- **AC1 — a revoked intermediate leaves the path untrusted** *(error path)*
  - Given a chain leaf ← intermediate ← anchor, with a stapled response
    from the anchor's responder that the intermediate is revoked (reason
    keyCompromise) before the judged time
  - When verified with the anchor in the settings
  - Then `signingCredential.untrusted` naming the intermediate and OCSP,
    and the state is not `Trusted`

- **AC2 — a good, removed or unverifiable answer about a CA changes nothing**
  - Given the same chain with an intermediate `good`, `removeFromCRL`, a
    response with a broken signature, and one about another certificate
  - Then the state is as without the response, and no status names the CA

- **AC3 — a certificate-status assertion's `revoked` is a failure** *(error path)*
  - Given a later manifest whose `c2pa.certificate-status` holds a
    verified response that an earlier manifest's signer is revoked
  - Then `signingCredential.ocsp.revoked` for that manifest, `Invalid`

- **AC4 — a certificate-status assertion's `good` is notRevoked**
  - Given the same with a `good` response, and no `rVals` on the signer
  - Then `signingCredential.ocsp.notRevoked` whose explanation names the
    assertion, where SPEC-030 gave `signingCredential.ocsp.skipped`, and
    the state is unchanged

- **AC5 — several responses: each is tried**
  - Given an assertion with a response about another certificate, then
    one about the signer
  - Then the second is used

- **AC6 — the oracles, and never more lenient**
  - Both `c2patool` versions judge every probe. AC1 and AC3 are stricter
    than `c2patool`, named. No probe is more lenient than 0.28.1.

- **AC7 — nothing that passed stops passing**
  - The corpus, before and after: a file without such responses keeps its
    verdict and its codes.

- **AC8 — an ingredient's own stapled `revoked` is a failure** *(amendment 2; required: error path; oracle: `c2patool` 0.28.1 and 0.28.3)*
  - Given the six probes of `tests/Fixtures/ingredient-staple/`
  - When the Verifier runs under the probes' settings
  - Then `child-staple-revoked` is `Invalid`, with exactly one
    `signingCredential.ocsp.revoked`, under its ingredient;
    `child-control` and `child-staple-good` are `Trusted` with no OCSP code
    under the ingredient; `parent-staple-revoked` is `Invalid` (SPEC-030);
    and `c2patool` calls all six `Trusted`

## References

- Specification: C2PA 2.4 §15.9, §15.9.1, §14.5.2, §18.19; RFC 6960
  §2.2, §4.2.1, §4.2.2.2, §3.2.
- Oracle: `c2patool` 0.28.1 and 0.27.22 on the probes.
- Read: `c2pa-rs` 0.91.1 `crypto/ocsp/mod.rs` (`cert_id_matches_signer`),
  `store.rs` (the collection into `svi.certificate_statuses`),
  `settings/builder.rs` (`certificate_status_should_override`, off).

## API sketch

```php
namespace Provemark\C2paVerifier\Trust;

/** OcspCheck grows two seams; internal (SPEC-025). */
final readonly class OcspCheck
{
    /** @param list<string> $extra DER responses from certificate-status assertions, with their source urls */
    public function check(array $unprotected, array $chain, ?int $at, string $url, array $extra = []): array;

    /** @param list<Certificate> $path anchor first, leaf last @return ?string why a CA is revoked, or null */
    public function revokedCa(array $unprotected, array $path, ?int $at): ?string;
}
```

## Amendments

1. **2026-10-09, step 338, measured while building** *(confirmed by Maurice van Loon, 2026-10-09)* —
   For an ingredient manifest, the revocation check runs only where the
   store carries certificate-status responses. The signer's own stapled
   responses join them then. Without any, an ingredient's report stays as
   it was: SPEC-030 reads the active manifest's staple only. Running it
   for every ingredient with an `rVals` added a `signingCredential.ocsp.notRevoked`
   delta to `c2pa-rs/ocsp.jpg` that `c2patool` 0.28.1 does not report,
   with the same state. AC7 asks that nothing that passed change its
   codes, so that broader reading is left for its own spec.

   **Weight B: no verdict changes.**

2. **2026-10-25, steps 426 and 430, found by sorting the open rows of the C2PA 2.4 reading; measured** *(confirmed by Maurice van Loon, 2026-10-25)* —
   Amendment 1 left an ingredient manifest's own stapled responses unread
   when the store carries no certificate-status responses. An ingredient
   whose signer stapled a verified `revoked` therefore left the file
   `Trusted`, while the same response on the active manifest makes it
   `Invalid` (SPEC-030). C2PA 2.4 §15.11.3.3.1 asks for an ingredient's
   revocation to be validated as §15.9 describes. Measured with
   `bin/make-ingredient-staple-variants.php`: `c2patool` 0.28.1 and 0.28.3
   emit no OCSP code for these responses, on the active manifest or on an
   ingredient, and call all six probes `Trusted` (as SPEC-030's open
   question 2 found for the active manifest).

   Without certificate-status responses, an ingredient manifest's own
   staple is now read, and **only a `signingCredential.ocsp.revoked`** is
   kept, under that ingredient; `notRevoked` and `skipped` are not
   reported for it, so the `c2pa-rs/ocsp.jpg` delta amendment 1 avoided
   does not appear and no file that passed changes its codes. A revoked
   ingredient signer makes the file `Invalid`, as an ingredient's failure
   does (SPEC-021). Stricter than `c2patool`, in line with SPEC-030 for the
   active manifest (Maurice's choice, 2026-10-25). New AC8.

   **Weight A: a file wrongly `Trusted` becomes `Invalid`.**

3. **2026-10-27, step 483, found by the review of step 482; measured** *(approved by Maurice van Loon, 2026-10-27)* —
   AC1 holds for a path found by the second walk of a signer whose only
   EKU is Time Stamping (SPEC-031 amendment, step 159) as well: that walk
   got no unprotected header, so a stapled `revoked` about a CA of its
   path was not read, and the file stayed `Trusted` (since 0.6.0, when
   AC1 was built). Measured with `bin/make-revocation-issuer-variants.php`
   (`tsa-signer-staple.png`: the intermediate's revocation stapled). The
   second walk now reads the staple as the first does; the file is
   `Valid`, `signingCredential.untrusted` naming the intermediate.
   `c2patool` 0.28.3 calls it `Trusted` (it checks no CA's revocation).

   **Weight A: a file wrongly `Trusted` becomes `Valid` (untrusted).**

4. **2026-12-29, step 695, found by the third review of the CAWG work; measured** *(on Maurice van Loon's word, 2026-12-29: "ja, bouw eerst de OCSP-fix")* —
   rule 3 is replaced. The responses of certificate-status assertions are
   signed with their manifests: a file can gain them (a manifest added by
   whoever re-wraps it, an ingredient placed anywhere in the store), never
   lose them. Counting them against `DEFAULT_MAX_RESPONSES` turned responses
   that were added into evidence that was lost: from the fifth response of
   the pool on, a revoking one was never read, so a revoked signer of an
   ingredient manifest kept its `signingCredential.trusted` behind four
   other responses. Now every response of the store's certificate-status
   assertions is read, after the signer's own `rVals`, in the same order
   and by the same rules (a verified `revoked` wins and ends the reading;
   else the first usable one is chosen). The stapled `rVals` keep SPEC-030's
   bounds: that header is unsigned, so its author can always take a
   response out. What the store's responses say about a certificate is read
   once per certificate and issuer for all signers of the store (an
   `OcspMemo` per store), and a response once per certificate and issuer in
   the process. The evidence (SPEC-085) lists the first 16 responses of the
   pool and the chosen one, and an explanation names the first 16 reasons
   and how many more. Measured: red first (the leaf behind 4 and 5 others,
   and behind 40); 1,000 signers against 38,000 responses 0.13 s; the
   corpus before and after, 3,924 and 2,616 runs a side, nothing moves.

5. **2026-12-29, step 705, found by the third review of the CAWG work; measured** *(on Maurice van Loon's word, 2026-12-29: "ja, bouw 705")* —
   scope A also reads the store's certificate-status responses. §15.9:
   *"If subsequent claim generators added certificate status assertions in
   other C2PA Manifests in the C2PA Manifest Store, the validator shall use
   those OCSP response(s)"*, in a section about *"the signer's certificate
   and all CA certificates that are part of the trust chain"*. Scope B gave
   those responses to the signer's own certificate only; the walk read a CA
   against the stapled `rVals` alone. So a CA revoked by a response in a
   certificate-status assertion kept the signer `Trusted`. Now the walk of
   every claim signer (the active manifest's and every ingredient
   manifest's, and the second walk of a time-stamping signer) offers each CA
   of its path the store's responses after its own `rVals`, by the same
   rules: a verified `revoked` (not `removeFromCRL`) at the judged time
   makes the path reach no anchor, `signingCredential.untrusted`, the
   explanation naming the CA and the assertion. What they say about a path
   is read once per path and time for all signers of the store (the
   `OcspMemo` of amendment 4). `c2patool` 0.29.1 says `Trusted` on every
   probe: c2pa-rs uses these assertions only with a setting that is off by
   default. Measured: before, `ca-store-revoked.png` and `ca-store-own.png`
   (`tests/Fixtures/revocation-ca-store/`) were `Trusted` here.

## Open questions

- 1. **The anchor.** Excluded: an anchor is trusted by configuration, and
  its revocation is the operator's to manage. Proposal: as written.
  *Status 2026-10-09 (step 338):* decided by Maurice van Loon with the approval: as proposed.
- 2. **A response in a certificate-status assertion about the manifest's
  own signer.** §15.9 speaks of *"other C2PA Manifests"*. `c2pa-rs` binds
  the assertion to its own manifest's signer. Matching by CertID covers
  both readings. Proposal: as written.
  *Status 2026-10-09 (step 338):* decided by Maurice van Loon with the approval: as proposed.
- 3. **A signer's CA without a trust anchor** (step 702, from the third review
  of the CAWG work). The walk checks a CA's revocation only on the way to an
  anchor, so an untrusted signer's CAs are not read; SPEC-096 amendment 18
  reads them for an X.509 identity (CAWG 1.4 §8.2.2.3). *Agreed with Maurice
  van Loon on 2026-12-29 as a later step of its own.*
  *Status 2026-12-29 (step 702):* agreed as a later step; not built.
  *Status 2026-12-29 (step 705):* decided by Maurice van Loon: not built.
  §15.9 rejects a claim signature whose CA is revoked "with a failure status
  of `signingCredential.untrusted`", the code an untrusted signer already
  has, so the verdict does not change; and without an anchor the CA's issuer
  is often not in the `x5chain`, so no response can be verified.
- 4. **The signer's CA walk gets no certificate-status responses** (step 702).
  `ChainCheck::check` offers the walk the signature's own `rVals` only, not
  the responses of the store's certificate-status assertions that the leaf
  is read against; an X.509 identity's CA walk gets them (SPEC-096
  amendment 13). *Open.*
  *Status 2026-12-29 (step 702):* open, for Maurice van Loon to decide.
  *Status 2026-12-29 (step 705):* decided by Maurice van Loon: built as
  amendment 5.

## Traceability

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC1: a revoked intermediate leaves the path untrusted / SPEC-066 | src/Trust/OcspCheck.php :: revokedCa(); src/Trust/ChainCheck.php :: checkCertificates() |
| AC2 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC2: a good, removed, unverifiable or foreign answer about a CA changes nothing / SPEC-066 | src/Trust/OcspCheck.php :: revokedCa(), usable() |
| AC3 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC3: a certificate-status assertion's revoked is a failure / SPEC-066 | src/Trust/OcspCheck.php :: assertionResponses(), check() ($extra); src/Verifier/IngredientManifestCheck.php :: manifest() |
| AC4 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC4: a certificate-status assertion's good is notRevoked / SPEC-066 | src/Trust/OcspCheck.php :: statusOf() ($from) |
| AC5 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC5: several responses: each is tried; open question 2 / SPEC-066 | src/Trust/OcspCheck.php :: check() (the pool) |
| AC6 | tests/Unit/Trust/RevocationBeyondStapleTest.php :: AC6: both c2patool versions ignore all of it / SPEC-066 | bin/make-revocation-variants.php |
| AC7 | the corpus before and after (notes/step-338-revocation-beyond-the-staple.md); tests/Unit/Trust/OcspCheckTest.php (SPEC-030) unchanged | src/Verifier/IngredientManifestCheck.php (amendment 1) |
| AC8 (amendment 2) | tests/Unit/Trust/IngredientStapleTest.php :: AC8 / SPEC-066 | src/Verifier/IngredientManifestCheck.php :: manifest() (the staple without certificate-status responses); bin/make-ingredient-staple-variants.php |
| AC1 (amendment 3) | tests/Unit/Verifier/RevocationIssuerTest.php :: a time-stamping signer's second walk reads a stapled response about a CA of its path / SPEC-066 | src/Trust/ChainCheck.php :: timeStampingSigner(); bin/make-revocation-issuer-variants.php |
| amendment 5 | tests/Unit/Verifier/CaInStoreRevocationTest.php / SPEC-066 | src/Trust/ChainCheck.php :: checkWithAnchor(), revokedCa(); src/Trust/OcspMemo.php (`cas`); src/Verifier/Verifier.php, src/Verifier/IngredientManifestCheck.php; bin/make-revocation-ca-store-variants.php |
