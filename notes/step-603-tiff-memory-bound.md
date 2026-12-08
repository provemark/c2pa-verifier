# Step 603 — The TIFF walk keeps two IFDs, not all of them (SPEC-093 amendment 3)

*2026-12-08. A second review, of step 602's fixes only, and a fuzz run
over the TIFF fixtures after step 602.*

## The second review

It found step 602's three fixes sound, among them:
- `claim()` fuzzed against a brute-force overlap test, 10,000 sequences of
  40 spans, no difference;
- no overflow of a span's end;
- 4,095 IFDs in either order walked in 0.025 s;
- every value that can read as −1 refused;
- the allowance and the extractor using the same count field.

It also found one issue beside them, in code from step 601:

| what | weight | reproduced |
|---|---|---|
| The walk kept every tag-52545 entry of every IFD, middle IFDs included, at about 33 times its size in the file. A 9.8 MB classic TIFF of 200 IFDs, each holding 4,096 such entries, took 326 MB, and under PHP's default 128 MB ended in a fatal out-of-memory error that no caller can catch | an uncatchable crash on a file of 10 MB | yes |

Step 602's overlap rule bounded the bytes read; it did not bound the
memory kept.

There was also a nit, now fixed in the docblock: `claim()`'s overlap test
relies on no span being empty, which holds because the smallest IFD is 6
bytes, 16 in BigTIFF.

## The fix

The walk keeps the entries of the first IFD and of the IFD it is in, and
at most two of each. Only those two IFDs are read for a store (AC4), and
two entries already make AC5's fault. No verdict changes. AC5's message
now says "appears more than once" and names at most two entries per IFD.

## Measured

- The new test, red first: `Failed asserting that 327460984 is less than
  16777216`. After the fix: 48 of 48 in group SPEC-093.
- The review's scripts: no fatal error at 128 MB. The 2.5 MB and 9.8 MB
  files now take 2.1 MB each.
- Step 602's reproductions still hold: the 96-byte BigTIFF is an
  `Invalid` report; the overlapping file is refused in 0.00 s.
- `composer check`: 1,870 passed, 1 skipped. `vendor/bin/pest --parallel`
  gives the same.
- The corpus against step 602: 4 of 2,352 runs differ, all of them
  `tiff/two-tags.tif` and `tiff/two-in-one-ifd.tif` in both modes. They
  are still `Invalid` with `general.error`; only the message's wording
  changed.

## Fuzzing after step 602

`php bin/fuzz.php 604 400 <out> tests/Fixtures/fixture-signed.tif
tests/Fixtures/tiff`, and the same with seed 605 and `--trust`:

| run | runs | faults | raised | slowest | peak memory |
|---|---|---|---|---|---|
| without trust | 8,250 | 0 | — | 0.01 s | 8 MiB |
| with trust | 6,600 | 0 | 0 | 0.00 s | 8 MiB |

There were 136 suspects (75 Valid, 61 Trusted after a mutation):

- In all 136 every changed byte lies inside a COSE `pad` byte string,
  which the signature leaves unsigned by design. This was checked by
  diffing each against its original.
- c2patool 0.29.0 and 0.28.1 give the same state as this verifier on all
  136: Valid without trust, Trusted with
  `tests/Fixtures/trust/full-plus-digicert-g4.settings.json`.
