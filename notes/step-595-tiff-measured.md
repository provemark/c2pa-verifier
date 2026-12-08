# Step 595 — TIFF measured before a spec

*2026-12-08. `c2patool` 0.29.0, with 0.28.1 as a second reader and signer;
the TIFF fixtures of `c2pa-rs` (`sdk/tests/fixtures/`: `test.tiff`,
`TUSCANY.TIF`, `MultiPage.tif`) and variants made from them with libtiff's
`tiffcp`; the public `es256` test certificate and trust settings that
`c2patool`'s own `sample/` ships. Nothing in `src/` changed. No signed
file was kept.*

## Why

A downstream user, a digital asset management plugin, asked for TIFF:
museums and archives keep their masters as TIFF, and today every such
file is `Invalid` with `general.error` here. Step 262 decided that TIFF
waits until it is asked for; this is that request.

Before a spec, two things that step 203 left open or stated without a
check had to be measured:

1. **Which four bytes the second exclusion covers.** Step 203 named the
   IFD entry's *value-offset* field. C2PA 2.4 §18.5.5 (2.5 §16.3.1.5)
   says the entry's *count* should be excluded, and `c2pa-rs`
   (`tiff_io.rs`, `get_object_locations`) computes the count field. A
   reader that accepts the wrong field either refuses good files or
   leaves four bytes outside the hash.
2. **Where the store sits in a file of more than one page.** C2PA 2.4
   A.3.6 says the last main IFD; 2.5 §14.5.2.7 (new) says the first or
   the last. Step 203 saw only single-page files.

## How it was measured

In a scratch directory outside the repository:

- Sources: `test.tiff` (1 page), `TUSCANY.TIF` (1 page) and
  `MultiPage.tif` (5 pages), all little-endian (`49 49 2A 00`). From
  `test.tiff` and `MultiPage.tif`: big-endian copies (`tiffcp -B`) and
  BigTIFF copies (`tiffcp -8`). Seven sources in all.
- Each signed with `c2patool` 0.29.0 and one `c2pa.actions.v2` assertion
  (`c2pa.created`, `digitalCapture`), as in step 203. Four of them also
  signed with 0.28.1.
- Each signed file read with `c2patool --settings <trust file>
  --detailed`, and its main IFD chain walked with a scratch PHP script
  that prints, for tag 52545, the byte positions of the entry's count
  field and value-offset field.
- Then one byte flipped (XOR `0x01`) in each of: the count field, the
  value-offset field, the image data (offset 2000) and the middle of the
  store; each result read again.
- A multi-page file with the store moved into IFD0 and the store-only
  last IFD unlinked (a hand-edited file, so its hash no longer matches),
  and one with only the last IFD unlinked.
- Every file also read with this verifier, `v0.12.1`
  (`php bin/c2pa-verify --settings <trust file> <file>`).

## Measured

### 1. Every signed file is `Trusted`, in both versions

All seven 0.29.0-signed files are `Trusted` in 0.29.0 and in 0.28.1.
Both versions add the informational code
`assertion.dataHash.additionalExclusionsPresent` for the second
exclusion; it is not a failure.

### 2. The second exclusion is the count field, not the value-offset field

| file | count field | value-offset field | exclusions in `c2pa.hash.data` | store |
|---|---|---|---|---|
| LE, 1 page | 441330, 4 | 441334, 4 | (441330, 4), (441342, 151417) | 441342 |
| BE, 1 page | 425970, 4 | 425974, 4 | (425970, 4), (425982, 151417) | 425982 |
| LE, Tuscany | 206026, 4 | 206030, 4 | (206026, 4), (206038, 140054) | 206038 |
| LE, 6 pages | 141390, 4 | 141394, 4 | (141390, 4), (141402, 77014) | 141402 |
| BE, 6 pages | 141510, 4 | 141514, 4 | (141510, 4), (141522, 77014) | 141522 |

Offsets are for the 0.29.0-signed files; 0.28.1 writes the same first
exclusion. **Step 203's "value-offset field" was the wrong name for the
same four bytes**; the spec and `c2pa-rs` are right. The value-offset
field and the next-IFD field after it are hashed.

### 3. On more than one page, `c2patool` adds an IFD of its own

Signing the five-page file gives six main IFDs: the five originals and,
at the end of the chain, a new IFD with one entry, tag 52545. On one
page the tag goes into IFD0 among the other entries (as entry 25 of 25
in `test.tiff`). In both cases the store is in the last main IFD, and
it is the last thing in the file.

### 4. The store in IFD0 of a multi-page file is still found

With the store moved into IFD0 and the last IFD unlinked, both versions
read the store and report `assertion.dataHash.mismatch` (the edit
changed hashed bytes), not "no manifest". With the last IFD unlinked and
no tag anywhere: `Error: No claim found`. So `c2pa-rs` looks in the last
main IFD and then in the first, as 2.5 §14.5.2.7 allows. A correctly
signed file with the store in IFD0 of a multi-page file could not be
made: `c2patool` never writes one.

Read in `tiff_io.rs` before measuring, and refuted: the exclusion
position is computed from the last IFD even when the store was found in
the first, which suggested such a file would not verify. Verification
uses the exclusions in the assertion, not that computation, which is
for signing.

### 5. One flipped byte

| flipped | 0.29.0 |
|---|---|
| image data | `Invalid`, `assertion.dataHash.mismatch` (all five files tried) |
| middle of the store | `Invalid`, `assertion.hashedURI.mismatch` (all five) |
| value-offset field | `Error: asset could not be parsed: TIFF/DNG out of range` (all five) |
| count field | the same error, or `Error: invalid CBOR box` where the flip made the count one byte shorter (low byte, little-endian) |

The count field is outside the hash, so its protection is that the
count must match the store: one byte more or less and the store does not
parse. `c2pa-rs` checks the count against the JUMBF superbox length
(C2PA 15.12.1 is cited in its comment).

### 6. BigTIFF

Both BigTIFF files sign and read `Trusted`. The count and value-offset
fields are eight bytes each, and an IFD entry is 20 bytes.

In the multi-page BigTIFF the C2PA entry is entry 0 of its own IFD, and
the eight-byte exclusion is on its count field (142132). In the
single-page BigTIFF it is entry 21 of 22 in IFD0 (IFD at 426076); its
count field is at 426508, but the exclusion is at 426424, 84 bytes
(21 × 4) earlier: the tag, type and half of the count of entry 17 (tag
`0x0129`). The C2PA entry's count field is then hashed, and those eight
bytes of entry 17 are not. 0.28.1 writes the same ranges.

`c2pa-rs` computes the position with 16 bytes per BigTIFF entry
(`tiff_io.rs`, `get_object_locations`), while its own IFD reader reads
20. Reported upstream on 2026-12-08:
<https://github.com/contentauth/c2pa-rs/issues/3181>. Its security policy
treats a malformed manifest from valid inputs as an ordinary bug.

For this verifier: a BigTIFF whose second exclusion is not on the count
field is refused (fail closed), so such a file reads `Invalid` here where
`c2patool` says `Trusted`. That difference goes into
`docs/comparison.md` with the spec.

### 7. This verifier today

All ten files read (seven signed, one unsigned source, two edited) are
`Invalid` with `general.error` "unsupported file type", `format:
unknown`, `has_manifest: false`, exit status 1. Fail closed; no wrong
verdict. An unsigned TIFF cannot be told from a signed one, which is
what the downstream request asks to change.

### 8. DNG: not measured

No DNG source: `c2pa-org/public-testfiles` holds JPEG, PDF, MP4 and a
font, no DNG or TIFF (listed with `gh api`), and `c2pa-rs` ships none.
`c2pa-rs` has DNG-specific code (SubIFDs, DNG big data), so DNG is not
covered by the TIFF results. Open.

## Reasoned, for the spec

- The store reader walks the main IFD chain (bounded, with cycle
  detection) and takes tag 52545 from the last IFD, else from the
  first; type 7 required.
- The data-hash check accepts exactly two exclusions for TIFF: the store
  itself (SPEC-012's rule) and the count field of the entry that points
  at it, at the position the reader computes, with the count's width (4,
  or 8 in BigTIFF). Anything else: refused.
- The count equals the store's JUMBF length.
- Edge cases to decide in the spec: the tag in a middle IFD or in two
  IFDs, the tag in a SubIFD, a store that is not at the end of the
  file, BigTIFF, DNG.
- A known `format` value for TIFF is a new value in the report; whether
  that is a contract change decides patch or minor.

## Correction

Step 203's table and its consequence paragraph name the value-offset
field; read *count field*. A line saying so is added to that note.
