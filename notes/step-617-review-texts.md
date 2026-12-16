# Step 617 — What a match does not say

*2026-12-16.* The rest of the review's findings (step 615). In three places
the verdict was right and the text let a reader believe too much:

- A match of the multi-asset hash now says that the hard binding itself
  failed, with its code and reason (SPEC-094 amendment 5).
- A match of a BMFF hash now names `free` and `skip` boxes that hold
  something and are not hashed. Anyone may append one (SPEC-038 amendment
  4).
- A preservation image named by its part's index says that this is about
  the index, not about the part being there (SPEC-065 amendment 1).

One point moves a verdict, in code never released: `FragmentedVerifier`
with an empty list of fragments let the list of parts decide over the init
segment alone. The review suspected it; a probe showed it (SPEC-094
amendment 5). The first idea, to refuse the list for every BMFF hash in the
form of a fragmented file, was dropped after measuring: `c2patool` 0.29.1
says `Trusted` for that file given alone, and rightly, as every byte of it
is covered.

Where a box hash and a list of parts meet, two answers differ from
`c2patool`'s. Both are in `docs/comparison.md` and stay: no unsigned byte is
accepted and no real file has both.

## Checks on steps 615 to 617

- 14 mutations over the new rules. Three were missed at first and have a
  test now. One showed that the bound of step 615 was one too wide for an
  absolute URI; corrected there.
- Against `v0.13.0`, as in step 614: 1,343 files (eleven are new), 8,710
  runs a side, no exception and no exit 2. Twelve files change verdict, all
  probes of this project: the five of step 614, the five of step 616, and
  the two of this step. Sixty-five BMFF files differ in text only: the code
  that SPEC-038 amendment 3 took away, and in one of them the new sentence
  about a `free` box.
- The reviewer's hostile files: none takes more than a quarter of a second.
