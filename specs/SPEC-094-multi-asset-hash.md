# SPEC-094: The multi-asset hash — a file whose optional parts were removed

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | draft                                             |
| Author     | Maurice van Loon                                  |
| Approved   | —                                                 |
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
   - a hash over nothing binds nothing (SPEC-068), so a part of length 0 is
     refused too.

   Any fault there is `mismatch`.
7. **Every byte.** The parts that are there end exactly at the end of the
   file; bytes after the last listed part are `malformed`.
8. **The statuses.** All on the multi-asset assertion's url. Four new
   codes: `assertion.multiAssetHash.match`, `.malformed`, `.missingPart`,
   `.mismatch`.
   - On a match, the hard binding's mismatch is not recorded. Its
     informational codes stay. The explanation names each missing part, by
     place and length.
   - On a failure, see open question 1.
   - `checks_performed` gains `multiAssetHash` when the list was read.

**Out of scope** (each needs its own spec before it may be built)

- A `bmffBox` locator (`mpvd`, Motion Photo in HEIC), and parts bound by a
  box hash or a BMFF hash (`c2pa.hash.boxes.part`, `c2pa.hash.bmff.*.part`).
  Not in `c2patool` either, and no file is known. The file stays `Invalid`:
  open question 3.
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
    of a part; a part of length 0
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
  - Then the file is `Invalid`, with the codes of open question 3.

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

1. **What a failed list reports** *(blocking)*. §15.12.4 forbids the hard
   binding's failure codes only on a match. `c2patool` drops them on a
   failure too and gives the `multiAssetHash` code alone. Options: (a) both
   codes; (b) the `multiAssetHash` code alone. Proposal: (a). Both are
   true, a caller that looks for `assertion.dataHash.mismatch` today keeps
   finding it, and the verdict is the same.
2. **How a missing part is shown** *(blocking)*. A `Trusted` file of which a
   part is gone is right by the specification, but a reader may want to
   know. Proposal: in the explanation of `assertion.multiAssetHash.match`,
   and no code of our own, because the project has no own vocabulary.
3. **A form we do not read** *(blocking)*. Proposal: the hard binding's
   mismatch stands and `general.error` beside it says which form is not
   supported, as for other unsupported bindings. `c2patool` says
   `malformed` for a `bmffBox` (read, not measured), which would blame the
   file for what the verifier lacks.
4. **Which formats** *(non-blocking)*. Only JPEG is measured. Proposal: all
   formats, because the rules do not depend on it; AC8's and AC9's probes
   include one PNG or MP4.
5. **The limit of 64 parts** *(non-blocking)*. The real files have two and
   three. `c2patool` has no limit. Proposal: 64, so that a hostile list is
   bounded.
6. **Release** *(non-blocking)*. Four codes are added to the public
   contract, so by the rule so far this is a minor, 0.14.0, together with
   step 610.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1–AC11             | —                           | —                    |
