# Step 691: a time stamp only in the unprotected header

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 39, SPEC-096
amendment 15. **Found by:** the second review after step 681 (S3).

CAWG 1.4 §8.1.5.2.5 says an identity claims aggregation credential's time
stamp "will be stored in a COSE unprotected header named `sigTst2`". The
X.509 identity is signed as a C2PA claim is (§8.2.1), and C2PA 2.4
§10.3.2.5 puts `sigTst2` in the unprotected header too.

Both identity checks took a `sigTst2` from either header, and called one in
both headers invalid or malformed. The claim signature's own check reads
only the unprotected header, and so does c2pa-rs 0.92.1 (`sigtst.rs`).

## Now

- A `sigTst2` in the protected header is no time stamp in the sense of the
  spec: it is ignored, with no code and no time.
- With one in both headers, the unprotected one is judged as before.
- A v1 `sigTst` on an X.509 identity is still malformed, in either header.

Ignoring rather than refusing is the safe side: such a header adds no time,
so it adds no trust either. A credential whose protected header was
changed fails its signature anyway.

## Measured

- Red first: the old code judged a `sigTst2` moved, byte for byte, from
  the unprotected header of `ica-tst.png` and `x509-tst.png` into the
  protected one (`cawg.ica.time_stamp.invalid`,
  `cawg.x509.time_stamp.mismatch`); now it gives neither.
- The corpus before and after: 3,924 and 2,616 runs a side; nothing moves.
- `pest --parallel`: 2,466 passed, 1 skipped.
