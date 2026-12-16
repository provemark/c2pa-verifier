# SPEC-094: The multi-asset hash — a file whose optional parts were removed

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                          |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-16 (step 612; the open questions as answered there) |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

Some files are several files in a row. A Pixel 10 photo is a JPEG, then an
Ultra HDR gain map, then, for a Motion Photo, a short video. Software that
does not know the extra parts drops them.

The manifest has a data hash over the whole file, so dropping a part breaks
it: `assertion.dataHash.mismatch`, `Invalid`. Yet the signer foresaw this.
Beside the data hash stands a `c2pa.hash.multi-asset` assertion that lists
the parts, where each lies, which hash assertion covers it, and whether it
may be missing. C2PA 2.4 §15.12.4: if the hard binding fails and that
assertion is there, the validator *shall* go on to validate it, and a match
means that no failure of the hard binding is recorded.

This verifier does not read it (`PRED-ASSE-021`, issue #7). Parked on
2026-10-23 for three reasons, none of which holds any more:

- *no oracle*: `c2patool` 0.29.1 (`c2pa` 0.92.8) reads it;
- *no writer*: the Pixel 10 writes it, also in the corpus's own
  `writers/google-20250919-pixel10-npld-picnic-table.jpg` (public domain);
- *the API is not given the other asset*: all parts are in the one file.

**This loosens a refusal.** A file that is `Invalid` today may become
`Trusted`. What must hold is that every byte still in the file was signed,
and that only what the signer marked optional is missing.

## Scope

**In scope**

1. **When.** Only when the manifest that holds the binding has exactly one
   hard binding, it was checked, and its only failure is
   `assertion.dataHash.mismatch`, `assertion.bmffHash.mismatch` or
   `assertion.boxesHash.mismatch`. Never when the binding matches, is
   missing, malformed, doubled, unsupported or redacted, and never for an
   active update manifest (out of scope below).
2. **Which assertion.** `c2pa.hash.multi-asset`, or an instance of it
   (`__1`), that the claim lists: among `created_assertions` for claim v2,
   in `assertions` for v1. None: the hard binding's failure stands, as
   today. More than one: `malformed`.
3. **The list.** `parts` is a list of 1 to 64 maps. Each has:
   - `location` with exactly `byteOffset` and `length`, integers, not
     negative, whose sum is an integer;
   - `hashAssertion`, a hashed URI;
   - `optional`, a boolean if present, else false.

   The parts are in file order and contiguous from byte 0: each starts
   where the one before it ends. Anything else is `malformed`.
4. **The reference**, for every part, also one that is missing. It names a
   `c2pa.hash.data.part` assertion (or an instance) in the same manifest,
   which the claim lists too; else `malformed`. Its hash matches the
   assertion's box; else `mismatch`. An `alg` that is the empty string
   counts as absent, so the claim's applies: the Pixel writes it so.
5. **Is the part there?** A part that starts at or after the end of the
   file is missing: skipped when optional, else `missingPart`. A part that
   starts before the end and runs past it is cut: `mismatch`, optional or
   not.
6. **The part's hash**, under every rule `DataHashCheck` has for a whole
   file, with offsets relative to the part:
   - the manifest store lies in one part, and that part's exclusions cover
     it exactly;
   - an exclusion beyond the store is allowed only in the first part, where
     SPEC-069 allows it for the file's format;
   - a part with bytes whose exclusions leave none of them to hash is
     refused (SPEC-068). A part of length 0 is allowed, as §15.12.4 has it
     ("non-negative"): it leaves no byte unchecked.

   Any fault there is `mismatch`.
7. **Every byte.** The parts that are there end exactly at the end of the
   file; bytes after the last listed part are `malformed`.
8. **The statuses.** All on the multi-asset assertion's url. Four new
   codes: `assertion.multiAssetHash.match`, `.malformed`, `.missingPart`,
   `.mismatch`.
   - On a match, the hard binding's mismatch is not recorded. Its
     informational codes stay. The explanation names each missing part, by
     place and length.
   - On a failure, the multi-asset code replaces the hard binding's
     mismatch, as in `c2patool`.
   - `checks_performed` gains `multiAssetHash` when the list was read.

**Out of scope** (each needs its own spec before it may be built)

- A `bmffBox` locator (`mpvd`, Motion Photo in HEIC), and parts bound by a
  box hash or a BMFF hash (`c2pa.hash.boxes.part`, `c2pa.hash.bmff.*.part`).
  Not in `c2patool` either, and no file is known. Such a list is
  `malformed`, as in `c2patool`, with an explanation that says this verifier
  does not support the form.
- The multi-asset hash under an update manifest. The store has grown, so
  the signed offsets no longer fit, and §15.12.4 does not say how to move
  them.
- Checking the list when the hard binding matches. §15.12.4 asks for it
  only after a failure, and `c2patool` does the same.
- Manifests of the parts themselves (§A.2), and showing which parts exist
  other than in the explanation.

## Behavior

The "Pixel file" is `writers/google-20250919-pixel10-npld-picnic-table.jpg`
under `trust/google-pixel-intermediates.settings.json`. It has two parts:
`[0, 5806823]`, required, and `[5806823, 30623]`, optional. Variants are
made in the test from its bytes; nothing is signed again.

- **AC1 — the optional part removed**
  - Given the Pixel file cut to its first 5,806,823 bytes
  - When verified
  - Then `assertion.multiAssetHash.match`, no `assertion.dataHash.mismatch`,
    `Trusted`, and an explanation that names the missing part; as
    `c2patool` 0.29.1. `multiAssetHash` is in `checks_performed`.

- **AC2 — the file as signed does not change**
  - Given the Pixel file
  - Then `assertion.dataHash.match`, `Trusted`, no `multiAssetHash` code,
    and no `multiAssetHash` in `checks_performed`.

- **AC3 — what is there must be what was signed** *(error path)*
  - Given the Pixel file with (a) the optional part cut in half, (b) one
    byte of the optional part changed, (c) the optional part removed and
    one byte of the image changed, (d) the optional part removed and ten
    other bytes in its place
  - Then each is `assertion.multiAssetHash.mismatch` and `Invalid`; as
    `c2patool` 0.29.1.

- **AC4 — nothing may be added** *(error path)*
  - Given the Pixel file with one byte after its last part
  - Then `assertion.multiAssetHash.malformed` and `Invalid`; as `c2patool`
    0.29.1.

- **AC5 — a required part is missing** *(error path)*
  - Given a list whose second part is required, and a file without it
  - Then `assertion.multiAssetHash.missingPart` and `Invalid`.

- **AC6 — a malformed list** *(error path; malformed input)*
  - Given, one at a time: no `parts`, `parts` empty or not a list, 65
    parts, a part that is no map, no `location`, no `hashAssertion`, a
    missing or negative or non-integer `byteOffset` or `length`, a sum
    beyond the largest integer, `optional` that is no boolean, a first part
    not at 0, a gap, an overlap, parts out of order, two multi-asset
    assertions, a reference to another manifest, to an assertion that is
    not there or not in the claim, to `c2pa.hash.data` itself
  - Then each is `assertion.multiAssetHash.malformed` and `Invalid`, before
    a byte of the file is hashed.

- **AC7 — a part's reference and its exclusions** *(error path)*
  - Given, one at a time: a reference whose hash does not match, also on a
    missing optional part; a part whose exclusion covers more than the
    store; an exclusion in the second part; exclusions that leave nothing
    of a part that has bytes
  - Then each is `assertion.multiAssetHash.mismatch` and `Invalid`.

- **AC8 — only after a mismatch** *(error path)*
  - Given a multi-asset hash that would match, beside a hard binding that
    is malformed, missing or doubled, or under an active update manifest;
    and one that a v2 claim lists only among `gathered_assertions`
  - Then the hard binding's own code stands, no `multiAssetHash.match` is
    given, and the file is `Invalid`.

- **AC9 — a form this verifier does not read** *(error path)*
  - Given a part with a `bmffBox` locator, or a reference to a
    `c2pa.hash.boxes.part`
  - Then `assertion.multiAssetHash.malformed`, `Invalid`, and an explanation
    that says the form is not supported here.

- **AC12 — a part of length 0 is allowed**
  - Given a list with a part of length 0 between two others, its hash that
    of no bytes
  - Then `assertion.multiAssetHash.match`, as `c2patool` 0.29.1.

- **AC10 — the vocabulary grows by four codes, verbatim**
  - Then `StatusCode` has the four codes of §15.2.2, `match` a success, the
    others failures, in the recorded public surface.

- **AC11 — nothing else moves**
  - Given the whole corpus, before and after
  - Then no state or code changes on any file, and the drift alarms pass.

AC5 to AC9 need lists that no real file has. They are made as the other
probes are, signed again under a throw-away root, and `c2patool` 0.29.1's
answer is recorded beside each.

## References

- Specification: C2PA 2.4 §18.9 (the assertion), §15.12.4 (its validation),
  §15.12.1.1, §15.12.2 and §15.12.3 (the failures that lead to it),
  §15.2.2 (the codes), §A.2 (multi-part assets).
- Oracle: `c2patool` 0.29.1 (`c2pa` 0.92.8), `multi_asset_hash.rs`.
- Measured (step 611), with the C2PA trust lists as anchors:

  | Pixel file | `c2patool` 0.29.1 | here today |
  |---|---|---|
  | as signed | `Trusted`, `dataHash.match` | the same |
  | optional part removed | `Trusted`, `multiAssetHash.match` | `Invalid`, `dataHash.mismatch` |
  | optional part cut in half | `Invalid`, `multiAssetHash.mismatch` | `Invalid`, `dataHash.mismatch` |
  | a byte of it changed | `Invalid`, `multiAssetHash.mismatch` | `Invalid`, `dataHash.mismatch` |
  | removed, ten other bytes added | `Invalid`, `multiAssetHash.mismatch` | `Invalid`, `dataHash.mismatch` |
  | removed, a byte of the image changed | `Invalid`, `multiAssetHash.mismatch` | `Invalid`, `dataHash.mismatch` |
  | one byte appended | `Invalid`, `multiAssetHash.malformed` | `Invalid`, `dataHash.mismatch` |

  The two samples of `c2pa-rs` issue 1890 (a Motion Photo of three parts)
  give the same answers there, also without the last two parts. Without the
  middle part only: `mismatch`. They have no stated licence and stay
  outside the repository.
- Reasoned: that a match cannot hide a change. The list, its references and
  the part hashes are all in the signed claim; the parts are contiguous
  from 0 and end at the end of the file, so each byte is in exactly one
  part, and each part that is there is hashed under the rules of a whole
  file. What an outsider can do is remove optional parts at the end, which
  is what the signer allowed.

## API sketch

```php
// namespace Provemark\C2paVerifier\Hash;

/** @internal */
final readonly class MultiAssetHashCheck
{
    /**
     * Null when the manifest lists no multi-asset hash: the hard binding's failure then stands.
     *
     * @param  resource  $stream
     */
    public function check(Manifest $manifest, $stream, ManifestStoreBytes $store, ExclusionAllowance $first): ?ValidationStatus;
}

// Verifier: after the hard binding's statuses, when their one failure is a mismatch.
// DataHashCheck: its rules run over a window of the stream (a start and a length), so that a
//   part is checked by the same code as a whole file, without a copy of it.
// Report\StatusCode: AssertionMultiAssetHashMatch, …Malformed, …MissingPart, …Mismatch.
```

## Open questions

*Answered by the maintainer on approval, 2026-12-16 (step 612).* The draft
proposed to differ from `c2patool` in questions 1 and 3 and on a part of
length 0. None of those differences prevents a wrong `Valid`, so by ADR-0005
none is kept. Wherever `c2patool` 0.29.1's answer on a probe differs from
this text, the difference goes to the maintainer before any code is written.

1. **What a failed list reports.**
   *Status 2026-12-16 (step 612):* The `multiAssetHash` code alone, as
   `c2patool` (measured on the Pixel variants).
2. **How a missing part is shown.**
   *Status 2026-12-16 (step 612):* In the explanation of
   `assertion.multiAssetHash.match`; no code of our own.
3. **A form we do not read.**
   *Status 2026-12-16 (step 612):* `assertion.multiAssetHash.malformed`, as
   `c2patool` (read, to be measured on the probes), the explanation saying
   that the form is not supported here.
4. **Which formats.**
   *Status 2026-12-16 (step 612):* All: the rules do not depend on the format. One probe
   is a PNG.
5. **The limit of 64 parts.**
   *Status 2026-12-16 (step 612):* Kept, though `c2patool` has none: every parser
   here has a hard limit, so that a hostile list is bounded.
6. **Release.**
   *Status 2026-12-16 (step 612):* A minor, 0.14.0, with step 610, on the maintainer's word.
   *Changed 2026-12-16 (step 614):* the patch 0.13.1, at the maintainer's
   request, as 0.10.1 did with a new status code.

## Amendments

1. **2026-12-16, step 612, found by measuring the probes** *(approved by the
   maintainer, 2026-12-16)* — 51 probes and seven Pixel variants, judged by `c2patool`
   0.29.1. On most it answers as this specification says. Where it does not:

   **Follow it: two changes.**
   - **A part of length 0 is refused**, `mismatch`. `c2patool` says "no data
     to hash". Scope item 6 and AC12 had it allowed, from reading the code.
     AC12 goes; the case joins AC7.
   - **Under an update manifest the list is read too.** `c2patool` gives
     `assertion.multiAssetHash.mismatch` there, where AC8 had the hard
     binding's own code. The store has grown, so the signed places no longer
     fit and the store is not covered: the list cannot match. The update
     manifest leaves AC8 and scope item 1, and joins AC7.

   **Stay stricter: no change to the text, named here.**
   - **Exclusions inside a part.** `c2patool` calls a file `Trusted` whose
     second part is excluded whole, and it stays `Trusted` after every byte
     of that part is changed. The same with four bytes of the image, or of
     the second part, excluded. It reports no informational code for it.
     Here each is `mismatch` (SPEC-068, SPEC-069): the reason ADR-0005 asks
     for, trust in bytes nobody signed. Only the signer can write such a
     list.
   - **65 parts, and a length whose end passes the largest integer**:
     `malformed` here, `Trusted` there. Bounds on the input.
   - **Two faults at once.** The whole list is read before anything is
     hashed, so a gap after a part with a wrong hash is `malformed` here and
     `mismatch` there. `Invalid` in both.

   No `c2patool` report at all, `Invalid` here: a malformed or missing hard
   binding, and an assertion that the claim does not list.

   **Weight A**: the first change turns a file this text would have called
   `Trusted` into `Invalid`.

2. **2026-12-16, step 613, found while building** *(confirmed by the
   maintainer, 2026-12-16)* —
   - **Never for a file with fragments.** `FragmentedVerifier` verifies an
     init segment together with fragments in other files. The list is of the
     parts of one file, so a match would excuse a fragment that was changed.
     With fragments given, the hard binding's mismatch stands (seen red: the
     first build said `match`). Joins AC8.
   - **The hash of a part is no hard binding.** A `c2pa.hash.boxes.part` was
     counted as one, so a file with it was `multipleHardBindings`, also
     untouched. `c2patool` 0.29.1 calls the untouched file `Trusted`. AC9
     needs this too.
   - **Bytes after the last part are looked for last**, as `c2patool` does.
     That gives `mismatch` under an update manifest (amendment 1).
   - **A list whose own hashed URI fails is not read**: the hard binding's
     mismatch stands beside `assertion.hashedURI.mismatch`.
   - **An exclusion in a part that is there is named** in the explanation of
     the match, with what is not covered.
   - **Four more probes**, for rules the first 51 did not reach. The store
     across two parts is `mismatch` here, by scope item 6, and `Trusted`
     there: a third bound where this verifier is stricter. An unknown field
     in `location` is `malformed` in both.

3. **2026-12-16, step 614, found while preparing the release** — no rule
   changes. Each box is hashed once per algorithm however many parts name it
   (SPEC-045 AC2), and a claim's references are looked up only where their
   URI holds the label sought. A hostile 12 MB file whose 64 parts name one
   large assertion took 1.86 s and takes 0.1 s (0.05 s in 0.13.0). Measured,
   not pinned by a test: a test on time would not be steady.

4. **2026-12-16, step 615, found by an independent review** — no rule
   changes. Amendment 3 bounded the references of the parts, not those of
   the claim: a 13 MB list named 1,000 times in `created_assertions` was
   hashed 1,000 times (30 s, and 376 s for 12,000). Now once: 0.08 s and
   0.23 s. Pinned by a test with room to spare (21 s before, under 2 s).

5. **2026-12-16, step 617, found by an independent review.**
   - *Text.* When a match replaces the hard binding's failure, the failure
     left the report. The match's explanation now ends with its code and
     reason. No code and no verdict changes.
   - *A stream without fragments.* Amendment 2 keeps the list away from an
     init segment given with its fragments. `FragmentedVerifier` with an
     empty list of fragments slipped past that: the list over the init
     segment made it `Trusted`. Now the list is never read there. The same
     file given to `Verifier` as one file stays `Trusted`, as in `c2patool`
     0.29.1: every byte of it is covered (`binding-kind/list-fragments.jpg`).

   **Weight B**: the second point moves a verdict of code that was never
   released.

   Confirmed by Maurice van Loon, 2026-12-16.

## Traceability

Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Hash/MultiAssetHashTest.php :: AC1: the optional part removed; AC1: the same in a probe of three parts… / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: check(), compare(); DataHashCheck::checkPart() |
| AC2 | tests/Unit/Hash/MultiAssetHashTest.php :: AC2: the file as signed does not change / SPEC-094 | src/Verifier/Verifier.php :: onlyMismatched() |
| AC3 | tests/Unit/Hash/MultiAssetHashTest.php :: AC3, AC4: what is there must be what was signed… / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: compare() |
| AC4 | tests/Unit/Hash/MultiAssetHashTest.php :: AC3, AC4: what is there must be what was signed… / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: compare() |
| AC5 | tests/Unit/Hash/MultiAssetHashTest.php :: AC5, AC6, AC7, AC9: a list that does not hold / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: compare() |
| AC6 | tests/Unit/Hash/MultiAssetHashTest.php :: AC5, AC6, AC7, AC9: a list that does not hold / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: parts() |
| AC7 | tests/Unit/Hash/MultiAssetHashTest.php :: AC5, AC6, AC7, AC9: a list that does not hold / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: compare(); DataHashCheck::judge() |
| AC8 | tests/Unit/Hash/MultiAssetHashTest.php :: AC8: only after a mismatch, and only a list the claim makes; AC8: never for a stream of several files…; AC8: a list that is not the one the signer saw is not read / SPEC-094 | src/Verifier/Verifier.php :: check(), onlyMismatched(); src/Hash/MultiAssetHashCheck.php :: check(); BmffHashCheck::hasFragments() |
| AC9 | tests/Unit/Hash/MultiAssetHashTest.php :: AC5, AC6, AC7, AC9: a list that does not hold; AC9: a form that is not read says so / SPEC-094 | src/Hash/MultiAssetHashCheck.php :: parts(); HardBindings::isHardBinding() |
| AC10 | tests/Unit/Hash/MultiAssetHashTest.php :: AC10: the vocabulary grows by four codes, verbatim / SPEC-094 | src/Report/StatusCode.php |
| AC11 | the corpus before and after, and the drift alarms | step 613: 1,017 files, two settings |
| AC12 | amendment 1 moves it to AC7 | src/Hash/DataHashCheck.php :: judge() |
