# Step 589 — SPEC-047 amendment 3 proposed: label 33 and "x5chain" as one credential

*2026-12-05.* Spec text only; no code. The amendment waits for approval.

## Why

C2PA 2.5 §13.5 says both labels are one credential, label 33 used and
`"x5chain"` ignored; §13.2 names the exception as "the same X.509
certificate chain" under both labels. This verifier refuses any second
chain beside a protected one (SPEC-047 amendment 2, on 2.4 §14.5).
`c2patool` 0.29.0 accepts label 33 protected beside a different chain
under `"x5chain"` unprotected (step 560). Maurice chose form (b): follow
2.5 where both sentences agree.

## What the amendment says

- The same chain under 33 and `"x5chain"` is one credential; 33 is used.
- Different chains under the two labels are two credentials, refused,
  wherever they sit. This also reaches a protected header holding both
  labels with different chains, which is read today (33 wins) and would
  now be refused; the corpus run of the build measures whether any file
  has that shape.
- Still refused: the same label in both buckets; `"x5chain"` protected
  with 33 unprotected (an unsigned 33 never wins); an unprotected chain in
  a v2 claim.
- AC7 to AC11, and a fixture maker that adds the header to
  `chain-constraints/plain.png` without re-signing.

## Measured and reasoned

- Measured earlier (step 560): `c2patool` 0.29.0 `Trusted` for 33
  protected with a different chain under `"x5chain"` unprotected; here
  `Invalid`.
- Read: C2PA 2.5 §13.2, §13.5; `CoseSign1::findChain()`.
- Not yet measured: `c2patool` on the same chain under both labels, and on
  33 in both buckets with the same chain; measured in the build.
