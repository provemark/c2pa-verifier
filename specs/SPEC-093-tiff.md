# SPEC-093: TIFF — tag 52545 in the IFD chain → manifest store bytes, verified

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-08                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

C2PA 2.4 §A.3.6 puts the store of a TIFF in the value of one IFD entry,
tag 52545 (`0xCD41`), type 7 (`UNDEFINED`), in the last main IFD; 2.5
§14.5.2.7 allows the first or the last. 2.4 §18.5.5 (2.5 §16.3.1.5) says
the entry's count should be excluded from the data hash. A signed TIFF is
`unknown` here today: `Invalid`, `general.error`, *unsupported file type*.
No wrong verdict, but a digital asset management system that keeps its
masters as TIFF gets "not checked" for all of them, and cannot tell an
unsigned TIFF from a signed one.

Step 595 (`notes/step-595-tiff-measured.md`) measured `c2patool` 0.29.0
and 0.28.1 on seven TIFFs: little- and big-endian, BigTIFF, one and six
pages. Every one is `Trusted`. The binding is `c2pa.hash.data` with
**two** exclusions: the store, and the count field of the entry that
points at it (4 bytes, 8 in BigTIFF). On one page the tag is the last
entry of IFD0; on more pages `c2patool` appends an IFD holding only the
tag. The store is the last thing in the file. A store in IFD0 of a
multi-page file is still read by both versions.

In a BigTIFF whose C2PA entry is not the first in its IFD, `c2pa-rs`
places the second exclusion 4 bytes per preceding entry too early, on
another entry, and still says `Trusted` (step 595 §6; reported upstream,
`contentauth/c2pa-rs` issue 3181).

SPEC-012's check takes the store's exclusion unchanged once a reader
returns the store with its range. The count-field exclusion is a range
beyond the store, which SPEC-069 refuses unless the format allows it;
this spec adds the TIFF allowance.

## Scope

**In scope**

- A reader that walks the main IFD chain from the header (classic TIFF
  and BigTIFF, either byte order), entry counts and next-IFD offsets
  only, bounded and with cycle detection. Image data, strips, tiles and
  SubIFDs are never read.
- Tag 52545 taken from the last main IFD, else from the first, as
  `c2pa-rs` does; type 7 required; the value read at its offset, its
  length the count, checked as a JUMBF box whose LBox equals the count,
  within SPEC-024's store bound.
- The result as `ManifestStoreBytes`, its range the store.
- A TIFF `ExclusionAllowance` (SPEC-069): exactly one allowed region, the
  count field of the entry the store was read from (4 bytes, or 8 in
  BigTIFF). Every other exclusion beyond the store is refused, as
  SPEC-069 refuses it today.
- Detection: `II*\0`, `MM\0*` (TIFF) and `II+\0`, `MM\0+` (BigTIFF) are
  `tiff`.
- The verifier route, `format` `tiff`, the unknown-format message naming
  TIFF, and `has_manifest` from whether tag 52545 was found in the IFD
  the reader takes.
- Fixtures made by a script (`bin/make-tiff-variants.php`), small TIFFs
  written by the script itself and signed with `c2patool` 0.29.0 and the
  public test certificate, every `c2patool` answer in
  `tests/Fixtures/tiff/README.md`.

**Out of scope** (each needs its own spec before it may be built)

- Tag 52545 in a middle IFD, a SubIFD, the Exif IFD or the GPS IFD: not
  looked for, as in `c2pa-rs` (AC4).
- Checking that the store is at the end of the file: not checked; the
  data hash judges the bytes after it (AC7).
- Anything DNG-specific: a DNG is read as the TIFF it is (open question
  4). No DNG was measured.
- XMP in a TIFF (tag 700), and a remote manifest URL in it: not read.
- Box hashes (`c2pa.hash.boxes`) for TIFF: no writer uses them (step
  203); they stay refused.
- A release.

## Behavior

Variants are under `tests/Fixtures/tiff/` (`bin/make-tiff-variants.php`);
every `c2patool` 0.29.0 and 0.28.1 answer is in that directory's README.
Offsets in the criteria are filled in from the fixtures when they are
made; the shapes below are what step 595 measured.

- **AC1 — the fixture yields the store, byte-exact, with the store as its range**
  - Given `tests/Fixtures/fixture-signed.tif` (little-endian, one page)
  - When the extractor runs
  - Then the bytes at the entry's value offset, as many as its count,
    first bytes a JUMBF box header (`jumb`), SHA-256 equal to the value
    measured when the fixture is made (in the test), one range
    `[offset, count]`; and the entry's count field position is known to
    the allowance

- **AC2 — every layout `c2patool` writes is read**
  - Given `tiff/be.tif` (big-endian), `tiff/big.tif` (BigTIFF, one page),
    `tiff/multi.tif` and `tiff/big-multi.tif` (six pages, the tag alone in
    the last IFD)
  - Then each store is read, byte-exact, with its range; verified, each
    is the same state and sorted codes as `c2patool` 0.29.0 says, except
    `tiff/big.tif` (AC8)

- **AC3 — no tag 52545 is no manifest**
  - Given `fixture-unsigned.tif` and `tiff/multi-unsigned.tif`
  - Then the extractor returns `null`; verified, `format` `tiff`,
    `hasManifest` false, no failure (*No claim found* in both versions)

- **AC4 — the last IFD, else the first; nowhere else**
  - Given `tiff/store-in-first.tif` (six pages, the tag in IFD0, none in
    the last), and `tiff/store-in-middle.tif` (the tag only in IFD 2)
  - Then the first is read (verified as `c2patool` says); the second is
    `null`, `hasManifest` false (*No claim found* in both versions)

- **AC5 — two stores are an error** *(required: malformed input; stricter
  than the oracle, named)*
  - Given `tiff/two-tags.tif` (tag 52545 in the first and the last IFD)
    and `tiff/two-in-one-ifd.tif` (the tag twice in one IFD)
  - Then `ContainerException` naming both; verified, `tiff`,
    `hasManifest` true, `Invalid`, one `general.error`. (`c2pa-rs` takes
    the last.) The rule of SPEC-003 AC7, SPEC-056 and SPEC-059 AC4 for a
    second store.

- **AC6 — a malformed entry or chain is an error** *(required: malformed input)*
  - Given `tiff/type-1.tif` (the entry's type `BYTE`), `tiff/count-plus-1.tif`
    and `tiff/count-minus-1.tif` (the count does not equal the LBox),
    `tiff/offset-past-end.tif`, `tiff/not-jumbf.tif`, `tiff/ifd-cycle.tif`
    (a next-IFD offset pointing back), `tiff/ifd-past-end.tif`, and
    `tiff/bad-bigtiff-header.tif` (BigTIFF with an offset size other than 8)
  - Then each is a `ContainerException` naming what and where; verified,
    `tiff`, `Invalid`, one `general.error`. `hasManifest` is true for the
    first five (the tag was found) and false for the last three. Each is
    an error in both versions, or `Invalid`; recorded in the README.

- **AC7 — what the hash judges is read and left to the hash**
  - Given `tiff/flip-image.tif`, `tiff/trailing-bytes.tif` (bytes after
    the store) and `tiff/store-not-last.tif` (the store moved before the
    image data, offsets fixed, hash left as signed)
  - Then each store is read, and each verifies `Invalid` with
    `claimSignature.validated` and `assertion.dataHash.mismatch`, as both
    versions say

- **AC8 — beyond the store, only the count field may be excluded**
  - Given the fixture and `tiff/big.tif`, `tiff/big-multi.tif`
  - Then for the fixture and `tiff/big-multi.tif` the count-field
    exclusion is allowed, the hash matches, and
    `assertion.dataHash.additionalExclusionsPresent` is reported (both
    versions report it)
  - Given `tiff/big.tif` (signed by `c2patool`, its second exclusion on
    entry 17 instead of the C2PA entry's count field), and
    `tiff/excl-offset-field.tif` and `tiff/excl-image.tif` (an exclusion
    on the value-offset field, or on 4 bytes of image data, signed with a
    manifest definition that states it)
  - Then each is `Invalid` with `assertion.dataHash.mismatch` naming the
    exclusion and the rule, *stricter than `c2patool`, named*: 0.29.0 and
    0.28.1 say `Trusted` for `tiff/big.tif`. In `docs/comparison.md`.

- **AC9 — a flipped byte in the entry is caught**
  - Given `tiff/flip-count.tif` and `tiff/flip-offset.tif`
  - Then each is `Invalid`: the count no longer equals the LBox, or the
    offset no longer points at the store (`general.error`), as both
    versions refuse to parse them; `tiff/flip-store.tif` is `Invalid` with
    `assertion.hashedURI.mismatch`, as both versions say

- **AC10 — the bounds apply before memory is spent** *(as SPEC-024)*
  - Given a chain of more than 4,096 IFDs, an IFD with more than 4,096
    entries (classic and BigTIFF), and a store count above the store
    bound (each built in the test, the last with a small bound)
  - Then each is a `ContainerException` naming the bound, before the IFDs
    or the store are held; and a test that counts the stream's reads
    shows the extractor read only the header, the IFDs and the store

- **AC11 — a large file is streamed**
  - Given a TIFF of more than 100 MB of image data with a store (built in
    the test as a temporary file, signed bytes not needed: the extractor
    and the data hash's read path are measured)
  - Then the memory the verification holds stays under 16 MB

- **AC12 — detection: the four TIFF signatures are `tiff`, nothing else is guessed**
  - Given the fixture, `tiff/be.tif`, `tiff/big.tif`, a BigTIFF big-endian
    header built in the test, `fixture-signed.png`, and the bytes
    `II*\x01…`
  - Then `tiff` four times, `png`, `unknown`; the unknown-format message
    names TIFF

- **AC13 — the signed fixture verifies as `c2patool` says**
  - Given `fixture-signed.tif`, without settings and with
    `trust/full.settings.json`
  - Then `Valid` and `Trusted`, state and sorted codes equal to the four
    recordings under `tests/Fixtures/c2patool/tiff/` (0.29.0 and 0.28.1)

## References

- Specification: C2PA 2.4 §A.3.6 and §18.5.5; C2PA 2.5 §14.5.2.7 and
  §16.3.1.5; TIFF 6.0 (Adobe, 1992) §2 (header, IFD, entry) only to walk
  the chain; the BigTIFF design (header `0x2B`, 8-byte offsets, 20-byte
  entries) as `libtiff` writes it.
- Oracle: `c2patool` 0.29.0 and 0.28.1; step 595's measurement; the
  fixtures and recordings named above, made when the spec is approved.
- Upstream: `c2pa-rs` `sdk/src/asset_handlers/tiff_io.rs` (`get_cai_data`:
  last IFD, then first; `get_object_locations`: the count field);
  `contentauth/c2pa-rs` issue 3181 (the BigTIFF exclusion).
- Reasoned: that a DNG needs nothing beyond the TIFF reader, because the
  store is in a main IFD and the data hash covers everything else (open
  question 4); that 4,096 IFDs and 4,096 entries are far above real files
  (measured when built, as for GIF).

## API sketch

```php
/** @internal SPEC-093 */
final readonly class TiffManifestStoreExtractor
{
    public const DEFAULT_MAX_STORE_LENGTH = 16 * 1024 * 1024;   // SPEC-024's bound
    public const MAX_IFDS = 4096;
    public const MAX_ENTRIES = 4096;

    public function __construct(int $maxStoreLength = self::DEFAULT_MAX_STORE_LENGTH, MemoryBudget $budget = new MemoryBudget) {}

    /** @param resource $stream  @return ManifestStoreBytes|null  @throws ContainerException */
    public function extract($stream): ?ManifestStoreBytes;
}

/** @internal SPEC-093, SPEC-069 */
final readonly class TiffExclusionAllowance implements ExclusionAllowance
{
    // regions(): the C2PA entry's count field, allowed; nothing else.
}
```

`FormatDetector` returns `'tiff'`; `Verifier` gains the extractor as its
last constructor parameter; a fault before tag 52545 is found carries
`storeReached: false` (`ContainerException::withStoreReached()`).

## Open questions

1. **Two stores (AC5): refuse, stricter than `c2pa-rs`.** Proposal: yes,
   as for GIF, RIFF and ID3. `c2pa-rs` takes the last; the other one is
   then hashed, so a second store cannot hide content, but two stores are
   not one credential. Non-blocker. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); refuse, stricter than `c2pa-rs`, the state is the same.
2. **A store in a middle IFD (AC4): no manifest, as `c2pa-rs`.**
   Proposal: yes. It cannot give a wrong `Valid`; reading it would read a
   store `c2patool` does not see. Non-blocker. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); no manifest, as `c2pa-rs`.
3. **The misplaced BigTIFF exclusion (AC8): refuse.** Proposal: yes.
   Those 8 bytes are not the count field, so they are a range beyond the
   store in no allowed region; SPEC-069 refuses that in every format.
   Every BigTIFF that `c2patool` signs with the C2PA entry after another
   entry (every single-page BigTIFF measured) is then `Invalid` here and
   `Trusted` there, until issue 3181 is fixed and files are re-signed.
   **Blocker**: it decides whether this spec matches `c2patool` on
   BigTIFF at all. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); refuse; BigTIFF differs from `c2patool` until upstream issue 3181 is fixed.
4. **DNG: read as TIFF, unmeasured.** Proposal: yes, named in
   `docs/comparison.md` as not measured. A DNG starts as a TIFF, its
   store is in a main IFD, and the reader trusts nothing DNG-specific;
   the alternative, refusing a TIFF with tag `0xC612` (DNGVersion), would
   make a DNG `unknown` again. Non-blocker. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); read as TIFF, named as unmeasured.
5. **Fixtures written by our own script, not copied.** Proposal: yes, as
   for GIF. Small TIFFs (a few KiB) keep the package small, and the
   script makes every variant reproducible. Non-blocker. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); own script.
6. **Patch or minor.** The `Verifier` constructor gains a parameter and
   `format` a value, so this is a minor (0.13.0), as GIF was 0.4.0.
   Proposal: build it, and decide the release with whatever else waits
   for a minor (few minors). Non-blocker. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); a minor; the release is decided later.
7. **Amendments this forces** (named now): SPEC-013 (the `format` value
   `tiff`, the message, the constructor parameter), SPEC-024 (the TIFF
   bounds in its list), SPEC-069 (the TIFF allowance, and an explanation
   for `additionalExclusionsPresent` that does not speak of Exif or XMP
   for a count field). Non-blocker: written with the build. **Decided by Maurice van Loon, 2026-12-08: as proposed.**
   *Status 2026-12-08 (step 597):* decided by Maurice van Loon (2026-12-08); a process note.

## Amendments

1. **2026-12-08, step 599, approved by Maurice van Loon** — AC8's two
   hand-made exclusions are built in the test, not signed. `c2patool`
   cannot be told which exclusions to write (step 598), so
   `excl-offset-field.tif` and `excl-image.tif` cannot be made with it.
   The rule AC8 tests runs before the hash is computed, so no signature
   is needed to reach it.

   - **AC8, second part, now reads:** given the signed fixture, its
     store, the TIFF allowance and a `c2pa.hash.data` built in the test
     whose exclusions are the store and (i) the C2PA entry's value-offset
     field, (ii) 4 bytes of pixel data, or (iii) the count field, the hash
     recomputed in the test over what the exclusions leave: (i) and (ii)
     are each `assertion.dataHash.mismatch` naming the exclusion and the
     rule; (iii) is `assertion.dataHash.match` with
     `assertion.dataHash.additionalExclusionsPresent`. The whole-verifier
     path is `tiff/big.tif`, as before. The files `excl-offset-field.tif`
     and `excl-image.tif` are not made.

   Approved by Maurice van Loon, 2026-12-08 (step 599).

2. **2026-12-08, step 602, approved by Maurice van Loon** — found by the
   review of steps 595–601, before anything was pushed. Two of its
   findings were reproduced:

   - **A — an entry count that reads as negative is a fault, not a
     crash.** A BigTIFF entry count of 2^63 or more read as −1, passed the
     4,096 bound and asked for a negative read: an uncaught
     `LogicException` from `Verifier::verify()` on a 96-byte file. A count
     outside 0 to 4,096 is now a `ContainerException`.
     - **AC6 now also** — given that file (built in the test): a
       `ContainerException`; verified, `tiff`, `Invalid`, one
       `general.error`, `hasManifest` false.
   - **B — IFDs may not overlap.** Cycle detection knew only exact
     offsets, so 4,096 IFDs 4 bytes apart, each declaring 4,096 entries,
     made a 65,550-byte file cost 3.0 s to walk (measured), twice with a
     store. An IFD whose bytes overlap an IFD already read is now a fault,
     so the walk reads each byte at most once and costs no more than the
     file is long. TIFF 6.0 §2 gives each IFD its own bytes; no writer
     measured overlaps them. Stricter than `c2pa-rs`, which was not
     measured on such a file; in `docs/comparison.md`.
     - **AC10 now also** — given that file (built in the test): a
       `ContainerException` naming the overlap, within 0.5 s.
   - **C — a store small enough to sit in the entry is named.** A count
     of 4 or less (8 or less in BigTIFF) means the value field holds the
     data itself, not an offset; it was read as an offset and reported as
     a store past the end. It is now refused with that cause.
     - **AC6 now also** — given a BigTIFF whose tag 52545 has count 8
       (built in the test): a `ContainerException` naming the inline value.
   - Also, outside this spec's criteria: `bin/fuzz.php` takes `.tiff` and
     `.dng` too, and the README and `docs/comparison.md` name the TIFF
     signatures among those that make a text be read as another format
     (SPEC-060 AC16), a change for a caller with text on.

   Approved by Maurice van Loon, 2026-12-08 (step 602).

3. **2026-12-08, step 603, approved by Maurice van Loon** — found by a
   second review, of step 602's fixes. Amendment 2 B bounded the bytes the
   walk reads, not the memory it keeps: every tag-52545 entry of every IFD
   was kept, middle IFDs included, at about 33 times its size in the file.
   A 9.8 MB classic TIFF of 200 IFDs, each holding 4,096 such entries, took
   326 MB (measured) and ended in a fatal out-of-memory error under PHP's
   default 128 MB, which no caller can catch.
   - **The walk now keeps the entries of the first IFD and of the IFD it
     is in, and at most two of each**: only those two IFDs are ever read
     (AC4), and two entries already make AC5's fault. No verdict changes;
     AC5's message names at most two entries per IFD.
   - **AC10 now also** — given that file (built in the test): a report,
     `tiff`, `Invalid`, one `general.error`, with the verifier's peak
     memory growing by less than 16 MiB.
   - Also: `claim()`'s docblock states that a span is never empty (the
     smallest IFD is 6 bytes, 16 in BigTIFF), which its overlap test
     relies on.

   Approved by Maurice van Loon, 2026-12-08 (step 603).

4. **2026-12-09, step 606, decided by Maurice van Loon** — the question
   step 601 left open: a tag 52545 in a middle IFD **beside** one in the
   last or the first IFD. The build counts only the first and the last
   IFD for AC5, so such a tag is ignored, as in `c2pa-rs`, and the file
   is read from the tag in the last (or first) IFD.
   - **Decision: keep it so; it is not refused.** Open question 2 already
     decided that a middle IFD is not looked at. Refusing a tag there
     only when another one exists would look at it after all.
   - **Why it cannot give a wrong `Valid`:** the middle IFD and the store
     its tag points to are bytes like any other. The data hash covers
     them, and changing them breaks the binding.
   - **Measured:** no file has the case. No tool measured writes it:
     `c2patool` 0.29.0 and 0.28.1 put the tag in IFD 0 or in an IFD of
     its own at the end (step 595).
   - Nothing changes in the code or the tests. The out-of-scope line on
     middle IFDs above covers this case too.

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Verifier/TiffTest.php :: AC1: the fixture yields the store, byte-exact, with the store as its range / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find(), read() |
| AC2 | tests/Unit/Verifier/TiffTest.php :: AC2: every layout c2patool writes is read (four datasets); AC2: every layout c2patool writes verifies as c2patool 0.29.0 says (three datasets) / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (byte order, version 42 and 43, widths); src/Verifier/Verifier.php :: inspect() (the `tiff` arm) |
| AC3 | tests/Unit/Verifier/TiffTest.php :: AC3: no tag 52545 is no manifest (five datasets) / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (null) |
| AC4 | tests/Unit/Verifier/TiffTest.php :: AC4: the last IFD, else the first; nowhere else / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (the last IFD, else the first) |
| AC5 | tests/Unit/Verifier/TiffTest.php :: AC5: two stores are an error (stricter than c2pa-rs, named) (two datasets) / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (more than one tag 52545) |
| AC6 | tests/Unit/Verifier/TiffTest.php :: AC6: a malformed entry or chain is an error (eight datasets) / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (type, cycle, IFD past the end, BigTIFF header), read() (count against LBox, `jumb`, past the end); extract() (`withStoreReached()`) |
| AC7 | tests/Unit/Verifier/TiffTest.php :: AC7: what the hash judges is read and left to the hash, as c2patool says (three datasets) / SPEC-093 | src/Hash/DataHashCheck.php (unchanged) |
| AC8 | tests/Unit/Verifier/TiffTest.php :: AC8: the count-field exclusion is allowed, as c2patool writes it (four datasets); AC8: a BigTIFF exclusion that misses the count field is refused (stricter than c2patool, named) / SPEC-093 | src/Hash/TiffExclusionAllowance.php :: regions(), rule(), unsigned(); src/Verifier/Verifier.php :: exclusionAllowance() |
| AC8 (amendment 1) | tests/Unit/Verifier/TiffTest.php :: AC8 (amendment 1): beyond the store only the count field may be excluded, built in the test (three datasets) / SPEC-093 | src/Hash/TiffExclusionAllowance.php :: regions(); src/Hash/DataHashCheck.php :: check() (`unsigned()`) |
| AC9 | tests/Unit/Verifier/TiffTest.php :: AC9: a flipped byte in the entry or the store is caught / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: read() |
| AC10 | tests/Unit/Verifier/TiffTest.php :: AC10: the bounds apply before memory is spent; AC10: the extractor reads the header, the IFDs and the store, not the image / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: `MAX_IFDS`, `MAX_ENTRIES`, `DEFAULT_MAX_STORE_LENGTH`, read() (the budget) |
| AC11 | tests/Unit/Verifier/TiffTest.php :: AC11: a large file is streamed / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (reads only the IFDs); src/Hash/DataHashCheck.php :: hashExcept() (unchanged) |
| AC12 | tests/Unit/Verifier/TiffTest.php :: AC12: detection: the four TIFF signatures are tiff, nothing else is guessed / SPEC-093 | src/Container/FormatDetector.php :: detect(); src/Verifier/Verifier.php :: inspect() (the message) |
| AC13 | tests/Unit/Verifier/TiffTest.php :: AC13: the signed fixture verifies as c2patool 0.29.0 and 0.28.1 say (four datasets) / SPEC-093 | src/Verifier/Verifier.php :: __construct() (`$tiff`) |
| AC6 (amendment 2) | tests/Unit/Verifier/TiffTest.php :: AC6 (amendment 2 A): an entry count that reads as negative is a fault, not a crash; AC6 (amendment 2 C): a store small enough to sit in the entry is named / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (`$n < 0`), read() (the inline value) |
| AC10 (amendment 2) | tests/Unit/Verifier/TiffTest.php :: AC10 (amendment 2 B): IFDs may not overlap, and the walk costs no more than the file / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: claim() |
| AC10 (amendment 3) | tests/Unit/Verifier/TiffTest.php :: AC10 (amendment 3): the walk keeps no more than the two IFDs it reads / SPEC-093 | src/Container/TiffManifestStoreExtractor.php :: find() (`$firstTags`, `$lastTags`, at most two each) |
