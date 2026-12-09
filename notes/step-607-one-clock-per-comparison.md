# Step 607 — Two reports compared byte for byte share one clock

*2026-12-09. Tests only; no change to `src/`.*

## What happened

CI on step 606 (run 48257615689) failed in one job, PHP 8.3, in SPEC-031 AC7
(`tests/Unit/Trust/TrustAnchorsTest.php`). AC7 verifies every corpus file
twice, with the old and the new shape of the same trust settings, and
requires the two JSON reports to be identical. The two reports differed in
one place only, the time in an explanation:

```
"signing certificate untrusted: the intermediate AndroidClaimSigningCA is not valid at 2026-12-09T08:06:43Z (…)"
"signing certificate untrusted: the intermediate AndroidClaimSigningCA is not valid at 2026-12-09T08:06:42Z (…)"
```

The intermediate of the three Truepic files in `public-testfiles/` was valid
until 2026-12-08T20:36:24Z. Since then their explanation names the time they
were checked at. The test verified on the clock, so two runs that straddled
a second differed. The verdict did not change: before and after the expiry
these files are `Invalid` with `signingCredential.expired`,
`signingCredential.untrusted` and `assertion.dataHash.mismatch`.

## Measured: it was never only Truepic

A scratch script verified each file that a byte-for-byte comparison test
uses at two instants one second apart, with `trust/full.settings.json` and
its twin:

| at | reports that differ |
|---|---|
| 2026-12-09T12:00:00Z | 26 of 140 (13 files: the three Truepic files, and ten others whose certificates expired earlier, among them `c2pa-rs/ocsp.jpg`, the Bing and Google writers' files) |
| 2040-01-01T00:00:00Z | 102 of 140, now including `fixture-signed.jpg`/`.png` (AC1), `revocation/ca-revoked.png` and `revocation/cs-parent.png` |

So AC7 could fail before last night too, just less often; step 540 met the
same thing in SPEC-086 AC6 and fixed it there with one shared time.

## The fix

- **SPEC-031:** `spec031Verify` takes an optional time and otherwise uses
  `spec031Now()`, one `DateTimeImmutable` captured once per run (held in a small `Spec031Clock` class, because PHPStan does not type a static variable). Every
  SPEC-031 test still checks "now", but no two calls can see a different
  second.
- **SPEC-087 AC6** (`ca-revoked.png`, with and without a source) and
  **SPEC-086 amendment 5** (`cs-parent.png`, three runs): one time per test,
  as SPEC-086 AC6 already does.
- Checked and left alone: SPEC-081 AC6 verifies at a fixed time; SPEC-073
  AC3 compares against fixed times on purpose (a trusted timestamp wins).

## Seen red, then green

With the shared time in place, AC7's legacy side was given
`spec031Now()->modify('+1 second')`: 1 failed, with exactly the CI
difference (`…10:34:59Z` against `…10:34:58Z`). Without the skew:
SPEC-031 12 passed, SPEC-086 52 passed, SPEC-087 25 passed.

## Not changed

No recording, no spec text, no code. The oracle comparisons compare status
codes, which the expiry did not move.
