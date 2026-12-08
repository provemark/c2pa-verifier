# Step 598 — The TIFF fixtures (SPEC-093)

*2026-12-08. `c2patool` 0.29.0 as signer, 0.29.0 and 0.28.1 as readers;
the public `es256` test certificate. Nothing in `src/` changed.*

## What was made

`bin/make-tiff-variants.php` writes five unsigned TIFFs byte by byte:
16×16 RGB, uncompressed, one strip per page, the twelve baseline tags of
TIFF 6.0 §8, in little-endian, big-endian, BigTIFF, three pages, and
BigTIFF with three pages. No file was copied from elsewhere (SPEC-093 open
question 5). They were signed with `c2patool` 0.29.0 with the thumbnail
turned off, so a signed fixture is 4.6 KB instead of 48 KB. The script
then derives 18 variants from the signed files. All 27 files under
`tests/Fixtures/tiff/` take 200 KB.

`tests/Fixtures/tiff/README.md` has the layout of every signed file, what
each variant changes, and the answers of both `c2patool` versions;
`tests/Fixtures/c2patool/tiff/` has the four recordings of the fixture for
AC13.

## Measured

- The five signed files have the layout step 595 found: on one page the
  tag is entry 12 of 13 in IFD0; on three pages `c2patool` adds a fourth
  IFD holding only the tag. The second exclusion is the count field,
  except in `big.tif`, where it is 48 bytes (12 × 4) early, as the
  upstream issue describes.
- 0.29.0 and 0.28.1 give the same answer for all 26 files they were
  asked about.
- Two variants were changed after the first reading, before anything was
  committed: `flip-count.tif` flipped the count's lowest byte, which made
  it byte for byte `count-minus-1.tif`, so it now flips the second-lowest;
  `flip-store.tif` flipped the middle of the store, which without a
  thumbnail is in the claim (`claimSignature.mismatch`), so it now flips a
  bit inside the actions assertion (`assertion.hashedURI.mismatch`, as
  AC9 says).
- `count-plus-1.tif` is `Invalid` with `assertion.dataHash.mismatch` in
  `c2patool`, not an error; SPEC-093 AC6 refuses it with `general.error`.
  The state is the same.
- `composer check`: 1,822 passed, 1 skipped; the new script passes Pint
  and PHPStan level max.

## Not made, and why

AC8 names `excl-offset-field.tif` and `excl-image.tif`, "signed with a
manifest definition that states it". `c2patool` cannot be told which
exclusions to write. Those two need either a re-signed file (a throw-away
key, as in step 349) or a check built in the test; that is put to Maurice
as an amendment before the tests are written.
