# TIFF variants (step 598, SPEC-093)

Made by `bin/make-tiff-variants.php`. `sources` writes the unsigned files:
`../fixture-unsigned.tif` (16×16 RGB, little-endian, one strip, the twelve
baseline tags of TIFF 6.0 §8), `unsigned-be.tif` (big-endian),
`unsigned-big.tif` (BigTIFF), `multi-unsigned.tif` (three pages) and
`unsigned-big-multi.tif` (BigTIFF, three pages). Each was signed with
`c2patool` 0.29.0, `../fixture-signed-tif.manifest.json` and settings
that turn the thumbnail off, to keep the files small:

```
echo '{"builder":{"thumbnail":{"enabled":false}}}' > nothumb.json
c2patool --settings nothumb.json <unsigned> -m <manifest with key paths> -o <signed> -f
```

giving `../fixture-signed.tif`, `be.tif`, `big.tif`, `multi.tif` and
`big-multi.tif`. The key lived outside the repository. `variants` then
derives everything else from the signed files; each variant changes one
field or moves one entry.

Where `c2patool` put the store, and the exclusions of its `c2pa.hash.data`
(start, length):

| file | C2PA entry | count field | exclusions |
|---|---|---|---|
| `../fixture-signed.tif` | IFD0, entry 12 of 13 | 1098, 4 | (1098, 4), (1110, 3523) |
| `be.tif` | IFD0, entry 12 of 13 | 1098, 4 | (1098, 4), (1110, 3523) |
| `big.tif` | IFD0, entry 12 of 13 | 1292, 8 | **(1244, 8)**, (1316, 3523) |
| `multi.tif` | IFD 3 (added by `c2patool`), entry 0 of 1 | 2834, 4 | (2834, 4), (2846, 3523) |
| `big-multi.tif` | IFD 3 (added by `c2patool`), entry 0 of 1 | 3100, 8 | (3100, 8), (3124, 3523) |

In `big.tif` the first exclusion is 48 bytes (12 × 4) before the count
field: the last four bytes of entry 9's value (XResolution) and the tag
and type of entry 10. `c2pa-rs` counts 16 bytes per BigTIFF entry instead
of 20 (`contentauth/c2pa-rs` issue 3181). SPEC-093 AC8 refuses this file.

What each variant changes:

| file | what changed |
|---|---|
| `type-1.tif` | the C2PA entry's type 7 → 1 (`BYTE`) |
| `count-plus-1.tif` | the count + 1, and one byte appended so the store's end stays inside the file |
| `count-minus-1.tif` | the count − 1 |
| `offset-past-end.tif` | the value offset past the end of the file |
| `not-jumbf.tif` | the store's first box type `jumb` → `junk` |
| `flip-image.tif` | one byte of pixel data (strip offset + 100) |
| `trailing-bytes.tif` | 16 zero bytes after the store |
| `store-not-last.tif` | IFD0 copied after the store and the header pointed at it |
| `flip-count.tif` | the count's second-lowest byte, one bit |
| `flip-offset.tif` | the value offset's lowest byte, one bit |
| `flip-store.tif` | one bit inside the actions assertion's `digitalSourceType` |
| `two-in-one-ifd.tif` | IFD0 rewritten with the C2PA entry twice, appended, the header pointed at it |
| `store-in-first.tif` | from `multi.tif`: the C2PA entry added to a rewritten IFD0, the store-only IFD unlinked |
| `store-in-middle.tif` | from `multi.tif`: the C2PA entry added to a rewritten IFD 1 only, the store-only IFD unlinked |
| `two-tags.tif` | from `multi.tif`: the C2PA entry added to a rewritten IFD0, the store-only IFD kept |
| `ifd-cycle.tif` | from `multi.tif`: IFD 1's next-IFD offset pointed back at IFD0 |
| `ifd-past-end.tif` | from `multi.tif`: IFD 1's next-IFD offset past the end |
| `bad-bigtiff-header.tif` | from `big.tif`: the header's offset size 8 → 4 |

Answers of `c2patool` 0.29.0 and 0.28.1, recorded 2026-12-08 without
settings (state and sorted failure codes, or the error):

| file | 0.29.0 | 0.28.1 |
|---|---|---|
| `bad-bigtiff-header.tif` | Error: asset could not be parsed: invalid header signature: expected first IFD offset for BigTiff to be "8", found "4" | the same |
| `be.tif` | `Valid`, `signingCredential.untrusted` | the same |
| `big-multi.tif` | `Valid`, `signingCredential.untrusted` | the same |
| `big.tif` | `Valid`, `signingCredential.untrusted` | the same |
| `count-minus-1.tif` | Error: invalid CBOR box | the same |
| `count-plus-1.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `flip-count.tif` | Error: invalid CBOR box | the same |
| `flip-image.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `flip-offset.tif` | Error: asset could not be parsed: TIFF/DNG out of range | the same |
| `flip-store.tif` | `Invalid`, `assertion.hashedURI.mismatch`, `signingCredential.untrusted` | the same |
| `ifd-cycle.tif` | Error: asset could not be parsed: Cyclic IFD chain detected | the same |
| `ifd-past-end.tif` | Error: failed to fill whole buffer | the same |
| `multi-unsigned.tif` | Error: No claim found | the same |
| `multi.tif` | `Valid`, `signingCredential.untrusted` | the same |
| `not-jumbf.tif` | Error: invalid JUMBF header | the same |
| `offset-past-end.tif` | Error: asset could not be parsed: TIFF/DNG out of range | the same |
| `store-in-first.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `store-in-middle.tif` | Error: No claim found | the same |
| `store-not-last.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `trailing-bytes.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `two-in-one-ifd.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `two-tags.tif` | `Invalid`, `assertion.dataHash.mismatch`, `signingCredential.untrusted` | the same |
| `type-1.tif` | Error: asset could not be parsed: Ifd entry for C2PA must be type UNDEFINED(7) | the same |
| `unsigned-be.tif` | Error: No claim found | the same |
| `unsigned-big-multi.tif` | Error: No claim found | the same |
| `unsigned-big.tif` | Error: No claim found | the same |
