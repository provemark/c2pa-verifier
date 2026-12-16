# Step 612 — SPEC-094 approved, its probes measured, its tests red

*2026-12-16. Specification, probes and tests; nothing under `src/`.*

## The approval

The draft proposed to differ from `c2patool` in what a failed list reports,
in the code for a form that is not read, and on a part of length 0. Maurice
asked why not follow it. None of the three prevents a wrong `Valid`, so by
ADR-0005 there was no reason, and the specification was approved with
`c2patool`'s behaviour. The limit of 64 parts stayed.

## Measured

`bin/make-multi-asset-variants.php` signs small files of an image and text
parts, each with one thing changed in the list. `c2patool` 0.29.1 judged the
51 probes and seven variants of the corpus's Pixel file.

Reading its code had given two wrong expectations: a part of length 0 is
refused, and under an update manifest the list is read. Both are in
SPEC-094 amendment 1, proposed, with the places where this verifier stays
stricter.

The one that matters: `c2patool` accepts any exclusion inside a part. A file
whose second part is excluded whole stays `Trusted` after every byte of that
part is changed (measured), without an informational code. Only the signer
can write such a list. It is the tolerance SPEC-068 and SPEC-069 already
name for the whole-file hash.

## Red

`tests/Unit/Hash/MultiAssetHashTest.php`, written for the text with
amendment 1: 53 of 59 fail, because the code is not there
(`assertion.dataHash.mismatch` where a `multiAssetHash` code is expected).
The six that pass guard what must not change: the files as signed (AC2), and
the list not being read when the hard binding did not simply mismatch or the
claim does not make the list (AC8).

`composer check` is red until the next step builds the check.
