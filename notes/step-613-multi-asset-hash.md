# Step 613 — the multi-asset hash, built

*2026-12-16. SPEC-094, its 53 red tests of step 612 made green.*

## What it does

A Pixel photo is a JPEG with a gain map behind it. Software that does not
know the gain map drops it, and the hash over the whole file then fails.
The signer foresaw that: the manifest lists the parts, with a hash for each
and a mark on those that may be missing. When the hard binding mismatches,
and only then, `Hash\MultiAssetHashCheck` reads that list. A match replaces
the mismatch and names the missing part.

The parts run from byte 0 without a gap to the end of the file, so each byte
still there is in exactly one part. Each part is judged by the code that
judges a whole file: `DataHashCheck` now works on a window of the stream.

## Found while building

- **A wrong `match`, before any release.** With `FragmentedVerifier` the
  fragments are other files. The first build read the list of the init
  segment and said `match` while the fragments were no part of it. The list
  is not read when fragments are given (amendment 2). Seen red first.
- **A wrong `Invalid` that was there already.** `c2pa.hash.boxes.part`, the
  hash of one part, was counted as a second hard binding.
- **Four rules without a probe**, found by breaking the code on purpose.
  Four probes were added and judged by `c2patool` first. All probes were
  signed again under a new root; the 58 earlier verdicts and codes did not
  change.

## Measured

- `MultiAssetHashTest`: 68 passed.
- 23 mutations, 22 caught. The one left drops the rule that the mismatch is
  the only failure; the binding checks never report two.
- The corpus before and after, 1,017 files under two trust settings, the
  reports compared whole, explanations included: nothing outside
  `multi-asset/` moves. There five files go from `Invalid` to `Valid`, the
  five whose list holds.

## Reasoned

That an outsider gains nothing but what the signer allowed: removing
optional parts from the end. The list, its references and the part hashes
are all under the signature.
