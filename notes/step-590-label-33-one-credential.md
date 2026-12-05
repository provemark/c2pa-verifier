# Step 590 — Label 33 and "x5chain" with the same chain are one credential

*2026-12-05.* Builds SPEC-047 amendment 3 (approved by Maurice van Loon
on 2026-12-05), decision S2 of the C2PA 2.5 reading, in form (b).

## What changed

`CoseSign1::findChain()` now applies C2PA 2.5 §13.2 and §13.5:

| headers | before | now |
|---|---|---|
| 33 protected, the same chain under `"x5chain"` unprotected | refused | one credential, label 33 used |
| 33 and `"x5chain"` both protected, the same chain | label 33 used | label 33 used |
| 33 and `"x5chain"` both protected, different chains | label 33 used | refused: two credentials |
| 33 protected, a different chain under `"x5chain"` unprotected | refused | refused (new reason) |
| the same label in both buckets | refused | refused (new reason) |
| `"x5chain"` protected, 33 unprotected | refused | refused: an unsigned 33 never wins |

"The same chain" is compared byte for byte, certificate by certificate,
in order; a lone byte string and an array of that one certificate are
the same (`sameChain()`). A value of any other shape is never the same.

The third row changes an approved criterion of another spec: SPEC-008
AC11 ("33 wins over the string label", built on a synthetic variant with
the two chains in reverse order) is replaced by SPEC-008 amendment 4,
defined in SPEC-047 amendment 3, whose text refuses different chains
"wherever they sit".

## Fixture

`bin/make-x5chain-same-variant.php <c2patool-0.29.0>` copies the
protected label 33 value of `chain-constraints/plain.png` into the
unprotected header under `"x5chain"`, paid for from the COSE `pad`;
nothing is re-signed and no key is involved. Result:
`tests/Fixtures/chain-constraints/x5chain-same-unprotected.png`
(SHA-256 `81b750da1ca0b431…`). The shapes a file cannot carry without a
new signature (both labels protected; `"x5chain"` protected with 33
unprotected; 33 or `"x5chain"` in both buckets) are built as COSE bytes in
the test and read by `CoseSign1::fromBytes()`.

## Measured

- `c2patool` 0.29.0 with `chain-constraints/root.settings.json`:
  `x5chain-same-unprotected.png` `Trusted` (recorded beside the fixture);
  `plain.png` `Trusted`. Here: `Invalid` before, `Trusted` after, the same
  status list and signature info as `plain.png`.
- Tests seen red before the code: SPEC-047 AC7 and AC8 failed; AC9 and
  AC10 passed before and after (guards on what stays refused). The new
  SPEC-008 AC11 test failed on the old tree (run in a worktree) and passes
  now. Command: `vendor/bin/pest tests/Unit/Cose/X5chainPlacementTest.php`.
- Corpus before and after (`corpus-norm241.php`, the old tree in a
  worktree with `vendor/` copied): 2,294 shared runs; six moved, three
  files under both settings, all `Invalid` before and after:
  - `chain-constraints/x5chain-both.png` and
    `manifest-probes/x5chain-unprotected-too.png`: the same codes, the
    explanation now names the reason (different chains; the same label);
  - `cose/double-label.png` (different chains, both protected):
    `claimSignature.mismatch` and `signingCredential.untrusted` become
    `signingCredential.invalid`; the probe's signature was already broken.
  The new fixture adds two runs. No third-party file moved.
- `composer check` and `pest --parallel` green (counts in the commit's log
  entry).

## Reasoned

Only the protected label 33 chain is ever used when both labels are
present, so this step lets nothing unsigned choose the signer. The one
case 2.5 read literally would decide by an unsigned value (`"x5chain"`
protected, 33 unprotected) stays refused. Stricter than `c2patool`
0.29.0 for a different chain under an unprotected `"x5chain"`
(`x5chain-both.png`: `Trusted` there), recorded in `docs/comparison.md`.
