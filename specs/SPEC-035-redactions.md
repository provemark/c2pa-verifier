# SPEC-035: redactions — a redacted ingredient assertion, and the claim-signature method

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-09-24                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

A claim may redact assertions of an ingredient's manifest (C2PA 2.4 §6.8).
The assertion's box is removed or zeroed, and the redacting claim records
the URI in its `redacted_assertions` (§10.2.2, §10.3.2.1). The redacted
manifest's own claim still lists the assertion. Its box hash, and so the
ingredient's hash of the whole manifest, no longer matches.

SPEC-021 refused every store holding a claim with a non-empty
`redacted_assertions`, *"until a fixture exists"*. Step 128 made one with
`c2patool` 0.28.0's builder. A child made with `-p parent.jpg` redacts
`com.example.secret` from its parent, and both `c2patool` versions call
it `Trusted`. The ingredient delta holds `ingredient.claimSignature.validated`
(informational in 0.28.0). This verifier calls it **`Invalid`**
(`assertion.missing`): its manifest reader refuses the parent's listed
assertion before any redaction is read. That is a valid file refused, on
a shape the reference tool writes today.

The specification's validation steps for redaction:

- **§15.10.3.1.** Before an assertion is resolved, the validator checks
  whether its URI is in the list of redacted assertions.
  - If it is, a `c2pa.actions`/`c2pa.actions.v2` assertion is rejected
    with `assertion.action.redacted`, and any other is *"considered
    valid"*.
  - A claim whose `redacted_assertions` points into its own manifest is
    rejected with `assertion.selfRedacted`.
- **§15.11.3.3 and §15.11.3.3.1** (the ingredient's claim-signature hash
  method). When an ingredient manifest's box hash does not match
  because of redaction, the ingredient assertion's `claimSignature` is
  compared with that manifest's signature box instead:
  `ingredient.claimSignature.validated`, `.mismatch`, or `.missing` if
  the field is absent.
  - A URI declared redacted whose assertion is still present with
    content other than zero bytes is `assertion.notRedacted`.

`c2pa` 0.91.0 (`store.rs` `ingredient_checks()`) takes the claim-signature
route only when the manifest hashes differ **and** the manifest has
redactions **and** the ingredient assertion is v2 or later. A difference
without a redaction stays `ingredient.manifest.mismatch`.

None of this lets a changed byte of the asset through. The hard binding
belongs to the active manifest, and redaction removes assertions from
ingredient manifests only. What is at stake is refusing a valid file, and,
on the other side, never accepting a redaction the specification forbids.

## Scope

**In scope**

1. **The reader.** An assertion listed by a claim but absent from its
   store is accepted when another manifest in the store declares that
   assertion's absolute URI (`self#jumbf=/c2pa/<label>/c2pa.assertions/<x>`)
   in its `redacted_assertions`. Otherwise `assertion.missing` stays, as
   today. The redaction set is collected from every claim in the store
   before any manifest's references are checked.
2. **The hashed-URI check (§15.10.3.1).** An entry whose URI is redacted
   is not hashed. If its label is an actions label, it is
   `assertion.action.redacted`. Otherwise it passes.
3. **Self-redaction (§15.10.3.1).** A claim whose `redacted_assertions`
   names an assertion of its own manifest is `assertion.selfRedacted`.
4. **Not redacted (§15.11.3.3.1).** A URI declared redacted whose box is
   still present, with any content box or padding holding a non-zero
   byte, is `assertion.notRedacted`.
5. **The ingredient's claim-signature method** (§15.11.3.3.1, as `c2pa-rs`
   applies it). When SPEC-021's box hash does not match, the ingredient
   manifest has redactions declared against it, and the ingredient
   assertion is v2 or v3:
   - its `claimSignature` must be present, else
     `ingredient.claimSignature.missing`;
   - it must hash-match the ingredient manifest's signature box, giving
     `ingredient.claimSignature.validated` (informational, as 0.28.0), else
     `ingredient.claimSignature.mismatch`.

   Without a redaction, a mismatch stays `ingredient.manifest.mismatch`.
6. **SPEC-021's refusal is lifted.** Its out-of-scope items for redaction
   (the claim-signature method and `assertion.notRedacted`) are brought in
   by this spec.
- `StatusCode` grows by six cases: `assertion.action.redacted`,
  `assertion.notRedacted`, `assertion.selfRedacted` (failures), and
  `ingredient.claimSignature.validated` (informational),
  `ingredient.claimSignature.mismatch` and
  `ingredient.claimSignature.missing` (failures). The surface grows by six
  (a SPEC-025 amendment).

**Out of scope**

- The `c2pa.redacted` action's own `redacted` parameter
  (`assertion.action.redactionMismatch`, §15.10.3.2.3; `c2pa-rs` 2.d). Step
  123 found no oracle that refuses a `c2pa.redacted` without it
  (open question 3).
- The generator rule that an update manifest must not redact the hard
  binding that applies to the asset (§6.8). No validator step or code for
  it was found in 2.4 (open question 4).
- Redaction of data boxes, which SPEC-034 does not read.

## Behavior

The fixtures are built by a `bin/make-*` script under a throwaway CA.

1. A parent is signed with an extra `com.example.secret` assertion.
2. Children are made from it with `c2patool` 0.28.0's `-p` and
   `redactions`.
3. Where the builder will not write a shape, it is made by the
   same-length patch and re-sign of SPEC-034.

Both `c2patool` versions judge every file.

- **AC1 — a redacted ingredient assertion is accepted**
  - Given the step-128 shape: a child redacting `com.example.secret` from
    its parent, with and without a `c2pa.redacted` action
  - When verified with the root
  - Then `Trusted`, as both oracles. The ingredient delta holds
    `ingredient.claimSignature.validated`, informational, as 0.28.0
    records it. No `assertion.missing` appears, and no
    `ingredient.manifest.mismatch`.

- **AC2 — an ingredient's claim signature that does not match** *(error path)*
  - Given AC1's child with its ingredient assertion's `claimSignature`
    hash changed by one byte (re-signed)
  - When verified
  - Then `ingredient.claimSignature.mismatch`, scoped to the ingredient,
    and the verdict `c2patool` 0.28.0 gives.

- **AC3–AC5 together: SPEC-021's `ingredient-manifest/redacted.png`** *(error path)*
  - Given the existing fixture, a claim whose `redacted_assertions` names
    **its own** `c2pa.actions.v2` while the box is still present
  - When verified with its root
  - Then `assertion.selfRedacted`, `assertion.action.redacted` and
    `assertion.notRedacted`, each on the actions assertion's url, and
    `Invalid`: the three codes `c2patool` 0.28.0 records (0.27.22 records
    the first two). Today this verifier refuses it with `general.error`.
    The three criteria below separate the rules where a probe can hold
    one alone.

- **AC3 — a redaction of an actions assertion** *(error path)*
  - Given a child whose `redacted_assertions` names the parent's
    `c2pa.actions.v2`, if the builder writes it
  - When verified
  - Then `assertion.action.redacted` and `Invalid`, as `c2patool` 0.28.0.

- **AC4 — self-redaction** *(error path)*
  - Given a child whose `redacted_assertions` names an assertion of its own
    manifest (by rewriting, if the builder refuses)
  - When verified
  - Then `assertion.selfRedacted` and `Invalid`.

- **AC5 — declared redacted but still there** *(error path)*
  - Given a child declaring the parent's `com.example.secret` redacted,
    while the parent's box still holds its content (built by redacting
    nothing and adding the declaration by rewriting)
  - When verified
  - Then `assertion.notRedacted` and `Invalid`.

- **AC6 — a mismatch without a redaction stays a mismatch**
  - Given SPEC-021's existing fixture where an ingredient manifest's hash
    does not match and nothing is redacted
  - When verified
  - Then `ingredient.manifest.mismatch`, exactly as today. The
    claim-signature route is not taken.

- **AC7 — nothing else moves**
  - Given the whole corpus under the three standard settings, before and
    after
  - Then no verdict and no failure code changes outside the new fixtures,
    and the drift alarms pass.

- **AC8 — the vocabulary grows by six codes, verbatim**
  - Then the six cases exist with the values above.
    `ingredient.claimSignature.validated` is informational and the other
    five are failures. Each new symbol is in the recorded surface.

- **AC9 — only a manifest the graph reaches may redact** *(amendment 5; required: error path)*
  - Given a store whose active manifest lacks a box its claim lists, and a
    manifest that nothing references declaring that box redacted
  - When the store is read
  - Then the redaction does not count: the result is `Invalid` with
    `assertion.missing`, the same as without the redaction, as both
    `c2patool` versions say. Only the active manifest's and the reached
    manifests' `redacted_assertions` are collected.

## References

- Specification: C2PA 2.4 §6.6, §6.8 (*Redaction of Assertions*), §10.2.2,
  §10.3.2.1, §15.10.3.1, §15.11.3.3, §15.11.3.3.1. Read in the 2.4 HTML of
  `c2pa-org/specifications` at `4eb2c67`.
- Oracles: `c2patool` 0.28.0 and 0.27.22 on step 128's child (both
  `Trusted`; 0.28.0's ingredient delta holds
  `ingredient.claimSignature.validated`, informational). `c2pa` 0.91.0
  `store.rs` `ingredient_checks()` (the conditions for the claim-signature
  route) and `claim.rs` (the redaction checks around its
  `redacted_assertions`), read.
- Measured: step 128. Also, for this draft: SPEC-021's
  `ingredient-manifest/redacted.png` under both oracles (0.27.22:
  `selfRedacted`, `action.redacted`; 0.28.0: `notRedacted` as well, all on
  the actions assertion's url).

## API sketch

Illustrative.

```php
// Report\StatusCode (contract): six cases more
case AssertionActionRedacted = 'assertion.action.redacted';
case AssertionNotRedacted = 'assertion.notRedacted';
case AssertionSelfRedacted = 'assertion.selfRedacted';
case IngredientClaimSignatureValidated = 'ingredient.claimSignature.validated';   // informational
case IngredientClaimSignatureMismatch = 'ingredient.claimSignature.mismatch';
case IngredientClaimSignatureMissing = 'ingredient.claimSignature.missing';

// Manifest\ManifestStore::fromTree(): collect every claim's redacted_assertions first, and give
// each Manifest the set that names its own assertions; Manifest::checkReferences() accepts those.
```

## Open questions

*Answered on approval, 2026-09-24:* question 1 by the maintainer (the
proposal: the union of every claim's `redacted_assertions` in the store).
Questions 2, 3 and 4 were settled by adopting their proposals.

1. **Where the redaction set comes from.** §15.10.3.1 speaks of *"the list
   of redacted assertions"* without saying whose. Proposal: the union of
   every claim's `redacted_assertions` in the store, because the redacting
   claim is not the redacted one. That is what `c2pa-rs`'s `has_redactions`
   reads, as far as the code shows. *(blocker: your call)*
   *Status 2026-10-08 (step 279):* answered: SPEC-035 amendment 5 (step 158) takes the redactions only from the manifests the graph reaches from the active one, measured; it closed a wrong `Trusted`.
2. **`ingredient.claimSignature.validated` as informational.** 0.28.0
   records it informational. In 2.4's status table it is not among the
   success codes as far as read. Proposal: informational, as the oracle
   does. *(not a blocker)*
   *Status 2026-10-08 (step 279):* about the report (informational), no verdict.
3. **The `c2pa.redacted` action.** §15.10.3.2.3 wants its `redacted`
   field present and resolvable (`assertion.action.redactionMismatch`),
   but no oracle refused a bare `c2pa.redacted` (step 123). Proposal:
   leave it out of this spec and name it. *(not a blocker)*
   *Status 2026-10-08 (step 279):* about a verdict, equal to both oracles (SPEC-037 question 1), named in `docs/comparison.md`.
4. **Hard-binding redaction.** §6.8 forbids redacting the hard binding in
   an update manifest, as a generator rule. Proposal: out of scope until a
   validation step or an oracle's behaviour is found. *(not a blocker)*
   *Status 2026-10-08 (step 279):* answered by SPEC-036.

5. **Another UUID with only zeros (amendment 8).** Is a `uuid` content box
   with an ID other than the C2PA Redaction UUID, holding only zeros, a
   redacted placeholder? 2.5 §14.10.3 names the Redaction UUID; `c2patool`
   0.29.0 accepts any ID. Proposed: no (the 2.5 letter).
   *Status 2026-12-05 (step 588):* answered by Maurice: the letter of 2.5.
   Such a box is not a placeholder and stays `assertion.notRedacted`,
   stricter than `c2patool` (`docs/comparison.md`).

## Amendments

1. **2026-09-24, step 129a, measured before the tests.**
   `c2patool` 0.28.0's builder refuses the shapes AC3 and AC4 asked for:
   - a child redacting its parent's `c2pa.actions.v2`: *"assertion could
     not be redacted"*;
   - a child redacting its own assertion: *"could not find the assertion to
     redact"*.

   It also **removes** a redacted box rather than zeroing it, so AC5's
   *still there* shape cannot be made from a builder file at the same
   length. Surgery that inserts boxes is not done here (as SPEC-033 open
   question 4).

   All three rules are therefore covered by the combined criterion on
   `ingredient-manifest/redacted.png`, where `c2patool` 0.28.0 records
   `assertion.notRedacted`, `assertion.selfRedacted` and
   `assertion.action.redacted` on the same url. The tests assert each of
   the three codes there, one by one. AC3, AC4 and AC5 stand as the
   rules; their evidence is that fixture.

   Weight C: how the rules are evidenced, not what they say.

   Confirmed by Maurice van Loon, 2026-09-24 (step 129).

2. **2026-09-24, step 129a, measured and read before the tests.**
   A second existing fixture carries a redaction: SPEC-010's
   `binding/claim-redacted.png`. Its claim names its own actions
   assertion by a **relative** URI, `self#jumbf=c2pa.assertions/c2pa.actions.v2`.
   Both `c2patool` versions record `assertion.action.redacted` on that
   URI as written, and nothing else from these rules. 0.28.0 is
   re-measured here and 0.27.22 is recorded in step 21. This verifier says
   `general.error` today.

   `c2pa` `claim.rs` and `store.rs` (read at `6c92bc3`) explain the
   difference with `redacted.png`:
   - the three claim-level codes carry the `redacted_assertions` entry
     **verbatim** as their url;
   - `assertion.selfRedacted` applies when the entry contains the claim's
     own label, so a relative entry never gives it;
   - `assertion.action.redacted` applies when the entry contains
     `c2pa.actions`;
   - `assertion.notRedacted` applies when the entry resolves to a box that
     is still present and whose content is not all zero bytes. A relative
     entry does not resolve.

   The rules of AC3–AC5 are read that way. `claim-redacted.png` is AC3's
   evidence on its own, and it is the one existing file outside the new
   fixtures whose result AC7 lets move: `general.error` becomes
   `assertion.action.redacted`, still `Invalid`.

   The same code also refuses a redaction of a hard-binding assertion
   (`c2pa.hash.data`, `.boxes`, `.bmff`, `.collection`) with
   `assertion.hardBinding.redacted`. That is open question 4, left out of
   scope. Fail closed: a claim whose `redacted_assertions` names a
   hard-binding label keeps SPEC-021's refusal (`general.error`), so
   lifting the refusal never lets that case through. Adding the seventh
   code is a later choice.

   Weight B: one existing file changes its failure code, and one refusal
   stays.

   Confirmed by Maurice van Loon, 2026-09-24 (step 129).

3. **2026-09-24, step 129b, read while building.** `c2pa`'s
   `ingredient_checks()` takes the claim-signature route on the
   ingredient **claim's** version (2 or later), not the ingredient
   assertion's version. `has_redactions` means that an entry names that
   manifest. When the manifest has redactions but a v1 claim, `c2pa-rs`
   checks neither the box hash nor the claim signature, and says nothing.
   Here that manifest stays with the box hash, which then fails
   (`ingredient.manifest.mismatch`): a manifest that nothing binds is not
   passed on trust. No file has one.

   Also: `assertion.notRedacted` for a redacted box that is still present
   in an **ingredient** manifest is reported under that ingredient's delta
   here. `c2pa-rs` reports it at store level. The verdict is `Invalid`
   either way, and no fixture holds the case; `redacted.png`'s own box
   sits in the active manifest.

   **Weight B: a divergence that fails closed, and a difference of scope.**

   Confirmed by Maurice van Loon, 2026-09-24 (step 129).

4. **2026-09-24, step 130b, with SPEC-036's implementation** — amendment
   2's last paragraph is superseded. An entry naming a hard-binding label
   is no longer refused with `general.error`. It is
   `assertion.hardBinding.redacted`, as `c2pa-rs` reports it (SPEC-036).
   The verdict stays `Invalid`.

   **Weight C: a code where a refusal stood; no verdict changed.**

   Confirmed by Maurice van Loon, 2026-09-24 (step 130).

5. **2026-09-27, step 158, found by the review of step 157.** Scope
   item 1 collected the redaction set from every claim in the store,
   including manifests that nothing references and that are therefore
   never validated. Such a manifest, unsigned, could declare an assertion
   of the **active** manifest redacted. The box could then be removed, and
   the file stayed `Valid`, or `Trusted` with a trust file. Measured on
   `fixture-signed.png` with its thumbnail removed: `Trusted` under
   `trust/full.settings.json`, where both `c2patool` versions say
   `Invalid` (`assertion.missing`).

   `c2pa` `store.rs` (read at `main`, 2026-09-27) fills the redaction
   list in `get_claim_referenced_manifests_impl()`, that is, during the
   walk from the active claim over the claims it references. This reader
   now does the same: only the active manifest and the manifests that
   SPEC-020's graph reaches from it count. If the graph cannot be built,
   only the active manifest counts, and the verifier reports the graph's
   error.

   Considered and left out: a separate rule that no manifest may redact
   the active one. A reached manifest can only redact the active manifest
   if the active claim references it, and whoever signs the active claim
   already decides which assertions it lists. So that rule prevents no
   wrong `Valid` and would only be stricter than `c2patool`
   (ADR-0005). The active claim's own self-redaction stays
   `assertion.selfRedacted` (AC4). New criterion AC9.

   **Weight A.** Files that were wrongly `Valid` or `Trusted` become
   `Invalid`.

   Confirmed by Maurice van Loon, 2026-09-27 (step 158).

6. **2026-10-23, step 390, found by the review of 2026-10-23; the rule approved by Maurice van Loon ("akkoord").** Amendment 5 counts the redactions of every manifest the graph reaches, and `withRedactions()` applies each to whichever manifest its URI names, the active one included. C2PA 2.4 §6.8 makes a redaction something a manifest does to an ingredient it takes; nothing lets a manifest redact the one that takes it, or one beside it. So an ingredient B of the active manifest A could declare one of A's assertions redacted, and `HashedUriCheck` would skip that assertion's missing box. Reasoned from the code: to use it, B must carry the redaction when A takes it (A's hash of B covers B's claim, and since SPEC-070 amendment 3 B can no longer acknowledge its own mismatch), so B's author must know A's label beforehand. Fixed anyway, by the same ancestor rule as SPEC-070 amendment 3.
   - **The rule.** A redaction declared by manifest R applies to an assertion of manifest T only when R is a proper ancestor of T in the ingredient graph. The active manifest's assertions are never redactable; a redaction of R's own assertions is already AC4's self-redaction. When the graph cannot be built, no redaction applies (the graph's error is reported; a missing box is then `assertion.missing`).
   - **AC10 — a redaction reaches only below the manifest that declares it** *(required: error path)*: with A taking B and B taking C, a redaction by A of a B or C assertion applies; one by B of a C assertion applies; one by B of an A assertion, by C of a B assertion, or by any manifest of an A assertion does not. Tested on the function that scopes the redactions, over a graph built by `ManifestGraph::fromIngredients()`.
   - **AC11 — nothing else moves**: the redaction fixtures (`tests/Fixtures/redactions/`, `redaction-scope/`) and every corpus file, before and after.
7. **2026-10-24, step 409, found by the graph fuzzer (step 407); confirmed by Maurice van Loon ("akkoord, keuze 1").** Amendment 6's rule says the active manifest's assertions are never redactable, but `scopedRedactions()` enforced it only through `ManifestGraph::below()`, which follows a cycle. A reached ingredient B whose references lead back to the active manifest A has A below it, so B could declare one of A's assertions redacted and its box be removed. The cycle's own `assertion.ingredient.malformed` can be acknowledged by a record in A (SPEC-070), so the store came out `Trusted` with an assertion of the active manifest gone. `c2patool` 0.28.2 refuses such a store ("cyclic ingredient found in path"). Measured on `graph-fuzz-cycle/redaction-of-the-active-through-a-cycle.png`. Like amendment 6, it needs B's author to know A's label beforehand.
   - **The rule, now held as written.** The active manifest is taken out of every declaring manifest's set before a redaction is matched, so no redaction of an active-manifest assertion applies, through a cycle or not; the removed box is then `assertion.missing` and the store is refused. A redaction of a non-active manifest reached only through a cycle is unchanged (amendment 6 lets it stand, since the declaring manifest is still above it).
   - Considered and left for a step of its own: whether a cyclic reference's `assertion.ingredient.malformed` may be acknowledged at all, given that `c2patool` refuses every cyclic store.
   - **AC12 — the active manifest stays out of reach through a cycle** *(required: error path)*: over graphs built by `ManifestGraph::fromIngredients()` in which the declaring manifest has A below it only through a cycle, a redaction of an A assertion applies to nothing, and one of a non-active manifest still applies; end to end, `graph-fuzz-cycle/redaction-of-the-active-through-a-cycle.png` is `Invalid` with `assertion.missing` on `self#jumbf=/c2pa`, and `graph-fuzz-cycle/redaction-by-the-parent.png` stays `Trusted`, as at `c2patool`.

   **Weight A.** Files that were wrongly `Trusted` become `Invalid`. No corpus file moves (0 of 1,854 runs).
8. **2026-12-05, step 587, from the reading of C2PA 2.5 (candidate S3, measured in step 586; Maurice decided to follow 2.5). Approved by Maurice van Loon ("akkoord, letter van 2.5"), 2026-12-05; built in step 588.** C2PA 2.5 §14.10.3 gives a redacted assertion two representations: removed entirely, or "its labelled assertion container retained with the JUMBF Content boxes within it replaced by a single UUID Content box whose ID field has a value of CAA98EEE-9D4D-F80E-86AD-4DFFCA263973 (called the C2PA Redaction UUID) and whose DATA field contains only zeros", and "a validator shall accept either representation". §14.10.4.1 says the redacted assertion "is considered valid"; the zero-content rule of `assertion.notRedacted` (2.5 §14.11.3, as 2.4 §15.11.3.3.1) stands. This spec reads only the first form. A box of the second form is hashed against the claim's entry, which fails, and its UUID's sixteen bytes count as content, so the store is `Invalid` with `assertion.hashedURI.mismatch` and `assertion.notRedacted`. Measured in step 586 on a probe built from `redactions/redacted-with-action.png` (the box planted at the redacted label; the store's length kept by shortening the child's unprotected COSE `pad`, so nothing is re-signed): `c2patool` 0.29.0 `Trusted`, here `Invalid`. `c2pa-rs` has a test that plants this box and requires that neither `assertion.notRedacted` nor `assertion.missing` follows (`store.rs`, "a validly zeroed box left in the redacted slot").
   - **The rule.** An assertion box whose URI is redacted (in effect, as amendments 5 to 7 scope it) and that holds exactly one content box, of type `uuid`, whose sixteen-byte ID is the C2PA Redaction UUID and whose remaining data is zero or more `0x00` bytes, optionally beside padding boxes holding only `0x00` bytes, is a **redacted placeholder**. A redacted placeholder is treated everywhere as a removed box: its claim entry is not hashed (scope item 2); it raises no `assertion.notRedacted` (scope item 4); it is not `assertion.undeclared`; and no check reads it as the assertion its label names (an ingredient, a thumbnail or any other label is as absent as a removed box).
   - **What stays refused.** A box at a redacted URI that is not a redacted placeholder is judged as today: it is hashed against its entry, and any non-zero byte in a content or padding box is `assertion.notRedacted` (AC5). This includes a `uuid` content box with another ID and only zeros (open question 5), a second content box, and a placeholder whose data holds a non-zero byte. A box of the placeholder shape at a URI that is not redacted is an ordinary assertion box: hashed, and failing its entry. A placeholder at a redacted actions label is still `assertion.action.redacted`, and a placeholder of the active manifest's own assertion is still self-redaction or `assertion.missing` as amendments 6 and 7 rule; the placeholder changes how a redaction is represented, never which redactions apply.
   - **AC13 — a redacted placeholder is a redaction**
     - Given `redaction-uuid/zeroed.png`: `redactions/redacted-with-action.png` with a redacted placeholder (the Redaction UUID, four zero bytes) planted at the parent's redacted `com.example.secret`
     - When verified with `redactions/probe-root.settings.json`
     - Then `Trusted`, the same status list as the fixture without the box, as `c2patool` 0.29.0.
   - **AC14 — anything else at a redacted URI stays refused** *(required: error path)*
     - Given `redaction-uuid/non-zero.png` (the placeholder with its last data byte 1) and `redaction-uuid/other-uuid.png` (a `uuid` box with another ID and only zeros)
     - When verified as AC13
     - Then each is `Invalid` with `assertion.notRedacted` on the redacted URI. `c2patool` 0.29.0 says `Invalid` (`assertion.notRedacted`) for the first and `Trusted` for the second (open question 5).
   - **AC15 — a placeholder where nothing is redacted is an ordinary box** *(required: error path)*
     - Given a store in which the placeholder shape replaces the content of an assertion that no manifest declares redacted
     - When verified
     - Then `assertion.hashedURI.mismatch` on that assertion and `Invalid`, as for any changed assertion.
       *Measured in step 588:* `c2patool` 0.29.0 refuses the file ("required JUMBF box not found"): a refusal in both tools.
   - **AC16 — nothing else moves**: the redaction fixtures (`redactions/`, `redaction-scope/`, `redacted-action/`, `hard-binding-redacted/`, `graph-fuzz-cycle/`) and every corpus file, before and after (`vendor/` copied, not linked).
   - **Fixtures.** `bin/make-redaction-uuid-variants.php` builds the three AC13/AC14 files and the AC15 file from `redactions/redacted-with-action.png` by the same-length plant of step 586 and records what `c2patool` 0.29.0 says of each. No key is involved.
   - **Open question 5 — another UUID with only zeros.** `c2pa-rs` checks only that the data is zero, so `c2patool` 0.29.0 trusts a `uuid` box with any ID (measured in step 587: an ID of fifteen zero bytes and a 1, four zero bytes after it, `Trusted`). 2.5 names the Redaction UUID. Proposed: the 2.5 letter, stricter than `c2patool`: such a box is not a placeholder and stays `assertion.notRedacted`. It hides no content either way; the choice is between the letter of the specification and the verdict of `c2patool`.

   **Weight B.** Files that were wrongly `Invalid` become `Trusted`, for one shape only; nothing that was `Valid` or `Trusted` changes.

## Traceability

Filled when status becomes `implemented`.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Manifest/RedactionTest.php :: AC1: a redacted ingredient assertion is accepted / SPEC-035 | src/Manifest/Manifest.php :: redactionsOf(), withRedactions(), checkReferences(); src/Manifest/ManifestStore.php :: fromTree(); src/Hash/HashedUriCheck.php :: check() (a redacted entry that is gone); src/Verifier/IngredientManifestCheck.php :: hash(), claimSignature() |
| AC2 | tests/Unit/Manifest/RedactionTest.php :: AC2: an ingredient's claim signature that does not match / SPEC-035 | src/Verifier/IngredientManifestCheck.php :: claimSignature() |
| AC3 | tests/Unit/Manifest/RedactionTest.php :: AC3: a redaction of an actions assertion / SPEC-035; AC3–AC5 together / SPEC-035; tests/Unit/Hash/HashedUriCheckTest.php :: AC8 / SPEC-011 | src/Hash/HashedUriCheck.php :: redactions() |
| AC4 | tests/Unit/Manifest/RedactionTest.php :: AC4: self-redaction / SPEC-035; AC3–AC5 together / SPEC-035 | src/Hash/HashedUriCheck.php :: redactions() |
| AC5 | tests/Unit/Manifest/RedactionTest.php :: AC5: declared redacted but still there / SPEC-035; AC3–AC5 together / SPEC-035 | src/Hash/HashedUriCheck.php :: notRedacted() |
| AC6 | tests/Unit/Manifest/RedactionTest.php :: AC6: a mismatch without a redaction stays a mismatch / SPEC-035 | src/Verifier/IngredientManifestCheck.php :: hash() (the route only when the manifest has redactions and a v2 claim) |
| AC7 | tests/Unit/Manifest/RedactionTest.php :: AC7: nothing else moves / SPEC-035; the drift alarms (SPEC-013 AC10–AC13); the before/after run of step 129b | — |
| AC8 | tests/Unit/Manifest/RedactionTest.php :: AC8: the vocabulary grows by six codes, verbatim / SPEC-035 | src/Report/StatusCode.php (six cases; isInformational()); tests/Fixtures/api/public-surface.txt |
| AC9 | tests/Unit/Manifest/RedactionTest.php :: AC9: only a manifest the graph reaches may redact (amendment 5) / SPEC-035 | src/Manifest/ManifestStore.php :: fromTree(), redacting() |
| AC10 (amendment 6) | tests/Unit/Manifest/RedactionScopeTest.php :: AC10: a redaction reaches only below the manifest that declares it (7 datasets); AC10: a redaction whose URI names no manifest, or a cycle back to the declaring one, applies to nothing / SPEC-035 | src/Manifest/ManifestStore.php :: redacting(), scopedRedactions(); src/Manifest/ManifestGraph.php :: below(); src/Manifest/Manifest.php :: withRedactions(), $declared; src/Hash/HashedUriCheck.php :: notRedacted() |
| AC11 (amendment 6) | the corpus before and after (notes/step-390-redaction-scope.md); tests/Unit/Manifest/RedactionTest.php, tests/Unit/Hash/HardBindingRedactedTest.php unchanged and green | — |
| AC12 (amendment 7) | tests/Unit/Manifest/RedactionScopeTest.php :: AC12 (three tests, five cases) / SPEC-035 | src/Manifest/ManifestStore.php :: scopedRedactions() |
| AC13 (amendment 8) | tests/Unit/Manifest/RedactedPlaceholderTest.php :: AC13: a redacted placeholder is a redaction / SPEC-035 | src/Manifest/Manifest.php :: withRedactions(), withoutPlaceholders(), isPlaceholder(); src/Jumbf/Superbox.php :: withChildren() |
| AC14 (amendment 8) | tests/Unit/Manifest/RedactedPlaceholderTest.php :: AC14: anything else at a redacted URI stays refused (2 datasets) / SPEC-035 | src/Manifest/Manifest.php :: isPlaceholder(); src/Hash/HashedUriCheck.php :: notRedacted() |
| AC15 (amendment 8) | tests/Unit/Manifest/RedactedPlaceholderTest.php :: AC15: a placeholder where nothing is redacted is an ordinary box / SPEC-035 | src/Manifest/Manifest.php :: withoutPlaceholders() (only redacted URIs) |
| AC16 (amendment 8) | the corpus before and after (notes/step-588-redacted-placeholder.md): 2,286 shared runs, none moved | — |

Amendment 6 (step 390): the new tests were run red first (the scoping
function did not exist). The first build applied the scope to every use
of a redaction and lost `assertion.notRedacted` where the active manifest
declares one of its own assertions redacted that is still present:
`RedactionTest` AC3–AC5 and `HardBindingRedactedTest` AC2, which compare
with `c2patool`, failed. A manifest now keeps two lists: the redactions in
effect (`$redacted`, which may excuse a missing box) and every one a
reached claim declares (`$declared`, checked for content still there).
Mutations, each failing: redactions applied wherever their URI points (5
tests); a manifest below itself in a cycle (3). The corpus before and
after: 0 of 1,854 runs moved. `Manifest::fromBox()`, used only by
`bin/make-spec035-variants.php`, still applies a lone manifest's own
redactions to itself; it is not on the verification path.
