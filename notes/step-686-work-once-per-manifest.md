# Step 686: work done once per manifest

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 34. **Found by:** the
second review after step 681 (R1).

## The fault

For every identity assertion the verifier did again work that does not
depend on that identity:

- the claim entries its references are looked up in, made absolute, for
  its own manifest and every manifest below;
- the manifests below its own, from the ingredient graph;
- the specific hard binding of its manifest;
- the store's certificate-status responses (for an X.509 identity);
- whether a manifest failed (fixed in step 684).

So a file with many identities and a large claim cost their product. The
reviewer built such a file without a key: 1,300 copies of a minimal
identity and 8,000 more claim entries, 944 KB. `0.13.2` refused every
identity at once and took 1.06 s; `main` took 5.3 s.

## The fix

Each of these is worked out once per manifest, or once per file, and
reused. A status list is now also read once for all credentials of the same
issuer judged at the same time (its keys follow from the issuer's DID),
where step 672 read it once per credential.

## Measured (`/usr/bin/time`, this machine)

| file | `0.13.2` | before | after |
|---|---|---|---|
| `many-identities.png` (1,300 identities) | 0.12 s | 0.89 s | 0.12 s |
| `many-identities-claim.png` (and 8,000 claim entries) | 1.06 s | 5.3 s | 1.07 s |

What remains is the C2PA checks' own share, as in `0.13.2`. The time
before the fix was split with temporary timers in a throw-away worktree:
0.74 s for the manifests below and the hard binding, 1.36 s for the claim
entries of the envelope check (on a file with 3,000 extra entries).

- Red first: both new tests failed on the old code (the envelope checks
  4.3 s against a bound of 0.5 s, now 0.007 s; the whole file 0.81 s
  against 0.6 s, now 0.06 s in the test).
- The corpus before and after: 3,924 and 2,616 runs a side; nothing moves.
- `pest --parallel`: 2,441 passed, 1 skipped.

Both files are made by `bin/make-many-identities.php`; it rebuilds them
byte for byte.
