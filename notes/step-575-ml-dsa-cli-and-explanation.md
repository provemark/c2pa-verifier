# Step 575 — `--ml-dsa`, the explanation, and PHP 8.4 (SPEC-092 amendment 3)

*2026-12-05. SPEC-092's last three open questions, settled as proposed.*

## `--ml-dsa` (open question 2)

`bin/c2pa-verify --ml-dsa <file>` verifies ML-DSA claim signatures, as
`Verifier(mlDsa: true)` does. `--help` names the flag as C2PA 2.5 §12.3.1,
"not measured against c2patool, off by default".

It is built the way `--text` is (SPEC-019 amendment 3). `Command` never
builds a verifier itself: the shim hands it one per combination. There
are now four, from the shim:

- default;
- text on;
- ML-DSA on;
- text and ML-DSA on.

The two new constructor parameters are optional and last. No contract
symbol is added (still 218), though `Command::USAGE` has new text. The flag
given twice is a usage fault. A command made without the matching verifier
refuses the flag with exit 2, as it refuses `--text`.

## The explanation (open question 3)

A verified ML-DSA signature keeps the code every algorithm gets,
`claimSignature.validated`; an own code would be a second vocabulary. Its
explanation now adds, for example:

```
…(alg -49, 2 certificates in x5chain); ML-DSA-65, C2PA 2.5 §12.3.1, verified because ML-DSA was turned on (SPEC-092), not measured against c2patool
```

Other algorithms keep their explanation word for word. The test checks
that an ES256 signature's explanation has no "ML-DSA".

## PHP 8.4 (open question 5)

Answered by measurement. Step 570 showed that PHP 8.4.28 with OpenSSL 3.5.9
verifies ML-DSA, and since step 572 CI runs the SPEC-092 group on it. The
README and the CHANGELOG said so from step 570; the spec now does too.

## Measured

- One existing test changed: SPEC-019's usage-fault test pins the usage
  line, which now reads `[--settings <path>] [--text] [--ml-dsa] [--]
  <file>`. The first full run caught it, failing in parallel and serially
  alike.
- Red first: six tests failed (unknown option `--ml-dsa`, the usage text,
  the executable, the explanation). Then 19 passed in the SPEC-092 group.
- `php bin/c2pa-verify --ml-dsa --settings … mldsa65.png` prints the
  explanation above.
- What is not tested: with `--text --ml-dsa` the shim's verifier with both
  options is chosen, but no plain-text file signed with ML-DSA exists. So
  the test shows that ML-DSA is on in that combination (a PNG, `Trusted`).
  It does not show that text is on as well.
- No corpus run. The default path is unchanged by reading: the default
  command still uses `new Verifier`, and the explanation changes only for
  alg −48, −49 and −50, which are `algorithm.unsupported` by default.
