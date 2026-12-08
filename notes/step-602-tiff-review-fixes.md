# Step 602 — The review of the TIFF work, and its fixes (SPEC-093 amendment 2)

*2026-12-08. A review of steps 595–601 (`7215532..134d65a`), before
anything was pushed. Five findings; all five fixed here.*

## The findings

| # | what | weight | reproduced |
|---|---|---|---|
| 1 | A BigTIFF entry count of 2^63 or more read as −1, passed the 4,096 bound and asked for a negative read: `Verifier::verify()` threw an uncaught `LogicException` on a 96-byte file | a crash where the verifier must answer `Invalid` | yes |
| 2 | IFDs could overlap: 4,096 IFDs 4 bytes apart, each declaring 4,096 entries, made a 65,550-byte file cost 3.0 s to walk, and twice that with a store | a resource bound SPEC-024 is meant to give | yes, 3.03 s |
| 3 | A count small enough to sit inline in the entry (≤ 4, ≤ 8 in BigTIFF) was read as an offset: a misleading error | the message, not the verdict | read |
| 4 | `bin/fuzz.php` took `.tif` but not `.tiff` or `.dng` | tooling | read |
| 5 | With text on, a UTF-8 text beginning with a TIFF signature is now read as TIFF; the README and `docs/comparison.md` did not say so | documentation of a change | read |

Every other place where a value above `PHP_INT_MAX` reads as −1 (the
first IFD offset, the next-IFD offset, the store's offset and count) was
checked by hand: each already ends in a `ContainerException`.

## The fixes

- An entry count outside 0 to 4,096 is a `ContainerException`
  (amendment 2 A).
- An IFD whose bytes overlap an IFD already read is a
  `ContainerException` (amendment 2 B). The IFDs read are kept sorted,
  and each new one is checked against its two neighbours, so the check
  costs a binary search per IFD. Each byte of the chain is then read at
  most once.
- A count that fits the value field is refused with that cause
  (amendment 2 C).
- `bin/fuzz.php` takes `.tiff` and `.dng`; README, `docs/comparison.md`
  (the text row, and a new row for the overlap rule) and `CHANGELOG.md`
  name the change.

## Measured

- Three new tests, red first: `vendor/bin/pest --group=SPEC-093` gave 3
  failed, 44 passed (the `LogicException`; a message without "inline";
  3.12 s and no fault). After the fixes: 47 passed.
- The review's two scripts: the 96-byte BigTIFF is now `tiff`, `Invalid`,
  no exception; the overlapping file is refused in 0.00 s.
- `composer check`: 1,869 passed, 1 skipped; `vendor/bin/pest --parallel`
  the same.
- The corpus against step 601's run: 0 of 2,352 runs differ.
