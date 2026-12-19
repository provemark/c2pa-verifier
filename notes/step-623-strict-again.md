# Step 623 — An empty `gathered_assertions` is refused again (SPEC-007 amendment 14)

2026-12-19. Withdraws step 622 the same day.

## Why

The maintainer's rule for this verifier: follow the specification strictly,
and depart from it only where `c2patool` or `c2pa-rs` made a deliberate
choice that is better.

Step 622 departed without such a choice. `c2pa-rs` quotes the claim CDDL in
its own decoder (`sdk/src/claim/claim_core.rs` at `4851e617`), including
`? "gathered_assertions": [1* $hashed-uri-map]`, and then reads the field
without checking the `1*`; it does not check it for `created_assertions`
either. That is a check that is missing, not a decision. Step 622's other
argument, that no §15 validation step names the empty list, read the gaps
of §15 rather than the rule: the CDDL is normative, and `claim.malformed`
is "the data/fields of the referenced claim in the manifest are not
correct".

## What changed

`src/Manifest/Claim.php`, the AC9 test and both readings are as they were at
`e618adb2`; SPEC-007 amendment 13 is marked withdrawn and amendment 14 says
why; `docs/comparison.md` keeps the row, now as a place where this verifier
is stricter than `c2pa-rs`, with the real file that shows it.

## Measured

- The AC9 test with its "gathered empty" case restored, against step 622's
  `Claim.php`: red (`1 failed`); against the restored one: green.
- VPRO's published image (SHA-256 `03f0a15e…7eec`, not in this repository):
  `Invalid`, `claim.malformed`, as before step 622. `c2patool` 0.29.1 reads
  it (`Invalid` only for `signingCredential.untrusted`).
- The corpus: step 622 measured 2,550 runs a side with none moving; going
  back moves none either (the same two trees).

## For the record: what VPRO's file needs

Two things written by `c2pa-ts` keep it from this verifier, both writer
faults: the empty `gathered_assertions` and `redacted_assertions` (written
always, in the original `TrustNXT/c2pa-ts`, `src/manifest/Claim.ts`), and,
in the identity assertion, the three `expected_*` fields as CBOR `undefined`
(`Dawn-Technology/c2pa-ts` main at `850497b3`; the version in its open pull
request to the original, at `1907123c`, already leaves them out).
