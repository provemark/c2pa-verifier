# SPEC-092: ML-DSA claim signatures, opt-in

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-04 ("akkoord, goedgekeurd met beide voorstellen": open questions 1 and 4 as proposed) |
| Supersedes | SPEC-009 AC9, in part (ML-DSA when the option is on) |

## Problem

C2PA 2.5 §12.3.1 adds ML-DSA-44, ML-DSA-65 and ML-DSA-87 (FIPS 204,
registered for COSE in RFC 9964) to the allowed claim-signature algorithms,
with COSE identifiers −48, −49 and −50. These are the first post-quantum
signatures in C2PA. §12.3 says validators *shall* support the allowed list.
§13.5.1.1 adds `id-ml-dsa-44/65/87` to the signature algorithms a claim
signing certificate may carry, with the parameters field absent (RFC 9881 §3),
and an ML-DSA subjectPublicKey encoded as RFC 9881 §4.

This verifier answers `algorithm.unsupported` for all three (SPEC-009 AC9,
step 416). So does `c2pa` 0.92.5: it has no ML-DSA code, and there is no
issue or pull request for it (step 566). This verifier's verdict follows
`c2patool` (`docs/milestones.md`, the fixed design rules). Making ML-DSA
verify by default would give a verdict that `c2patool` does not give, with
nothing to measure it against.

Maurice chose a middle way on 2026-12-04: build it now, **off by default**,
behind an explicit option. A caller who turns it on gets 2.5 §12.3.1 as read
here, checked against public test vectors but not against `c2patool`. A
caller who does not sees no change. Once `c2patool` verifies ML-DSA, an
amendment measures this against it and decides whether it becomes the
default.

What makes it possible (step 566): PHP 8.5 with OpenSSL ≥ 3.5 verifies pure
ML-DSA with an empty context through `openssl_verify($message, $signature,
$key, 0)`. Over the 610 Wycheproof `mldsa_*_verify_test` cases with an empty
context, its answer matched the expected result in every case. PHP 8.3 cannot
(`false`, *"Unknown digest algorithm"*, for every valid case). PHP 8.4 was
not measured.

What goes wrong without care:
- a key of one parameter set accepted under another's identifier (§12.3.1
  *shall* refuse);
- a PHP or OpenSSL that cannot do ML-DSA answering in a way read as `true`;
- the option leaking into the default verdict.

## Scope

**In scope**

- A new option, off by default, that enables ML-DSA claim signatures.
- With the option on: COSE `alg` −48, −49 and −50 on a claim signature
  (active and ingredient manifests, wherever SPEC-009 verifies one).
- Reading an ML-DSA leaf key: the SubjectPublicKeyInfo algorithm OID
  2.16.840.1.101.3.4.3.17, .18 or .19, the parameters absent, and the key
  exactly 1,312, 1,952 or 2,592 bytes (RFC 9881 §4; FIPS 204 Table 2).
- Each identifier pairs with its own parameter set only (§12.3.1).
- The signature length exactly 2,420, 3,309 or 4,627 bytes (FIPS 204
  Table 2). Any other length is a mismatch, not an error.
- The certificate profile (SPEC-015, and the check above the leaf in
  SPEC-014): `ML-DSA-44`, `ML-DSA-65` and `ML-DSA-87` (OpenSSL's long names,
  measured) join the accepted signature algorithms, with the parameters
  absent. This applies only with the option on.
- An availability check: with the option on, ML-DSA counts as supported only
  if this PHP verifies a known-good vector as 1 and a known-bad one as 0. Any
  other answer leaves it `algorithm.unsupported`.

**Out of scope** (each needs its own spec before it may be built)

- ML-DSA on by default. That waits for `c2patool` (an amendment to this spec).
- RFC 3161 time-stamp tokens and OCSP responses signed with ML-DSA (2.5
  §14.8.2 points at the §12.3 list for time-stamps, but there is no oracle,
  and the TSA profile is SPEC-017's).
- HashML-DSA and any non-empty context string. RFC 9964 §5 and §7.2 register
  only pure ML-DSA with an empty `ctx`.
- ESP256/384/512 (RFC 9864), also new in 2.5.
- A pure-PHP ML-DSA implementation for hosts without OpenSSL ≥ 3.5.

## Behavior

- **AC1 — off by default: nothing changes**
  - Given a manifest signed with ML-DSA-65 (alg −49) and the default options
  - When it is verified
  - Then the claim signature gives `algorithm.unsupported`, exactly as
    SPEC-009 AC9 today. Over the whole corpus, the reports with the option
    off equal those before this spec (corpus before/after).

- **AC2 — on: each of the three parameter sets verifies**
  - Given the option on, a PHP that passes the availability check, and three
    fixtures signed with ML-DSA-44, -65 and -87 under a throw-away chain
    whose root is in the test trust settings
  - When each is verified
  - Then `claimSignature.validated` is reported, with no
    `algorithm.unsupported`. With the trust settings the result is
    `Trusted`; without them it is `Valid` with `signingCredential.untrusted`.

- **AC3 — on: the test vectors agree** *(the arithmetic)*
  - Given the Wycheproof `mldsa_44/65/87_verify_test` cases with an empty
    `ctx` (vendored with source and SHA-256, public keys only)
  - When each is run through the ML-DSA verification path
  - Then every `valid` case gives true and every `invalid` case gives false.
    A case whose key cannot be read counts as false.

- **AC4 — a changed claim byte** *(required: tampered input)*
  - Given an AC2 fixture with one byte of the claim changed
  - When it is verified with the option on
  - Then `claimSignature.mismatch`, never `validated`.

- **AC5 — the key does not fit the identifier** *(required: malformed input)*
  - Given alg −48 (ML-DSA-44) with an ML-DSA-65 key; and alg −49 with an
    EC P-256 key; and alg ES256 with an ML-DSA key
  - When verified with the option on
  - Then each is refused before any arithmetic, as SPEC-009's `requireFit()`
    refuses a mismatched key today, with the same status code.

- **AC6 — a malformed ML-DSA key** *(required: malformed input)*
  - Given an ML-DSA OID with parameters present, or a key one byte short or
    long
  - When the leaf key is read
  - Then `signingCredential.invalid`, as for any key the verifier cannot
    read.

- **AC7 — a signature of the wrong length is a mismatch**
  - Given a valid fixture whose COSE signature is one byte short, and one
    with a byte appended
  - When verified with the option on
  - Then `claimSignature.mismatch`, with no OpenSSL call needed.

- **AC8 — on, but this PHP cannot** *(required: fail closed)*
  - Given the option on, and an availability check that does not answer 1
    for the good vector and 0 for the bad one (simulated, and measured on
    PHP 8.3)
  - When an ML-DSA manifest is verified
  - Then `algorithm.unsupported`, as with the option off. Never
    `claimSignature.validated`.

- **AC9 — the profile accepts ML-DSA only with the option on**
  - Given a leaf and an intermediate whose signatureAlgorithm is `ML-DSA-65`
  - When the certificate profile is checked with the option off, then on
  - Then off: the same `signingCredential.invalid` fault as today. On: no
    algorithm fault. With the parameters present: a fault in both.

## References

- Specification: C2PA 2.5 §12.3, §12.3.1, §13.5.1.1, §14.7, §14.8.2
  (fetched 2026-12-04 from spec.c2pa.org); RFC 9964 §3, §5, §7.2, §8.1.1
  (COSE identifiers −48/−49/−50, pure ML-DSA, empty `ctx`); RFC 9881 §3, §4
  (X.509 algorithm identifiers and key encoding); FIPS 204 Table 2 (sizes).
- Oracle: **none for the C2PA verdict.** No `c2patool` verifies ML-DSA
  (`c2pa` 0.92.5, 2026-12-03). For the arithmetic: C2SP Wycheproof
  `testvectors_v1/mldsa_{44,65,87}_verify_test.json` (Apache-2.0; SHA-256
  `f70759c9…`, `1ca235f6…`, `54adffe1…` as fetched 2026-12-04). NIST ACVP
  `ML-DSA-sigVer-FIPS204` was looked at and has only 4 pure, empty-context
  cases (all invalid), so it is not used.
- Measured (step 566 and 2026-12-04): PHP 8.5.12 and 8.3.36 on OpenSSL
  4.0.3; the 610 Wycheproof cases; OpenSSL's long names `ML-DSA-44/65/87`;
  an ML-DSA SPKI is the OID with no parameters and a BIT STRING of the
  key's length plus one.
- Reasoned: that `openssl_verify(..., 0)` is pure ML-DSA with an empty
  context. It is consistent with the 610 cases and with RFC 9964 §5, but not
  read in OpenSSL's or PHP's source.

## API sketch

```php
// Provemark\C2paVerifier\Cose\SignatureVerifier
public function __construct(
    public bool $useSodium = true,
    public bool $useOpensslEd25519 = true,
    public bool $mlDsa = false,          // new, last: off is today's answer
) {}

// Provemark\C2paVerifier\Cose\PublicKey
public const KIND_ML_DSA = 'ml-dsa';    // with $parameterSet 44|65|87

// how a caller turns it on (shape to settle; see open question 1)
$verifier = new Verifier(signature: new ClaimSignatureCheck(new SignatureVerifier(mlDsa: true)), /* … */);
```

New public symbols change the contract, so this ships in a minor (0.12.0),
not a patch.

## Amendments

### Amendment 1 — an ingredient signed with ML-DSA (approved by Maurice, 2026-12-05)

Step 569 handed the option to the ingredient check (`IngredientManifestCheck::withMlDsa()`), but no test reached
it: in the mutation run of step 569, removing it stayed green. New fixture `mldsa44-ingredient.jpg`
(`bin/make-ml-dsa-ingredient-variant.php`): an ingredient manifest signed with ML-DSA-44 under an ML-DSA-44 root,
under an active manifest signed with ES256. New criterion: with the option off, the ingredient's signature is
`algorithm.unsupported` and the file `Invalid`; with it on, the ingredient verifies and the file is `Trusted`.
Where OpenSSL is older than 3.5, the settings holding the ML-DSA root are refused, as in AC1 (step 570).
No source change.

### Amendment 2 — FragmentedVerifier takes the option (approved by Maurice, 2026-12-05)

`FragmentedVerifier` builds its own `Verifier` for each call, so a caller could not turn ML-DSA on for a
fragmented stream. It gets a constructor, `new FragmentedVerifier(mlDsa: false)`, and hands the option to the
`Verifier` it builds. One contract symbol is added (`FragmentedVerifier::__construct`, 218); 0.12.0 is a minor
already. New fixture `mldsa44-fragmented-init.mp4` (`bin/make-ml-dsa-fragmented-variant.php`): the init segment of
`bmff-fragmented/` with its claim signed with ML-DSA-44; the fragments are the existing ones. New criterion: off by
default, `algorithm.unsupported` and `Invalid`; on, `Trusted` with the merkle tree intact.

### Amendment 3 — the command line, the explanation, and PHP 8.4 (approved by Maurice, 2026-12-05)

Open questions 2, 3 and 5, settled as proposed:

1. **`--ml-dsa`** on the command line (question 2). `--help` names it as C2PA 2.5 §12.3.1, "not measured
   against c2patool, off by default". It works as `--text` does (SPEC-019 amendment 3): the shim hands
   `Command` a verifier with ML-DSA on, and one with text and ML-DSA on. The two new constructor parameters
   are optional and last, so no contract symbol is added; `Command::USAGE` changes its text. Twice is a usage
   fault; a command made without the verifier refuses the flag (exit 2).
2. **The explanation** (question 3). `claimSignature.validated` on an ML-DSA signature adds "ML-DSA-44 (or
   -65, -87), C2PA 2.5 §12.3.1, verified because ML-DSA was turned on (SPEC-092), not measured against
   c2patool". The code stays the same, and other algorithms keep their explanation.
3. **PHP 8.4** (question 5), measured in step 570: PHP 8.4.28 with OpenSSL 3.5.9 verifies ML-DSA (9 of 9 then),
   and since step 572 CI runs the SPEC-092 group on it (`php:8.4-cli-trixie`, `--fail-on-skipped`).

## Open questions

1. **How a caller turns it on** — *decided 2026-12-04: one `Verifier` option, as proposed.* Either through the existing
   constructor objects (`SignatureVerifier`, `CertificateProfileCheck`,
   `ChainCheck` each get the flag; the caller wires three), or one
   `Verifier` option that passes it on. Proposal: one `Verifier` option,
   last in the constructor like SPEC-060's text extractor, so the three
   checks cannot disagree.
   *Status 2026-12-04:* settled as proposed (Maurice): `Verifier(mlDsa: true)`, last in the constructor.

2. **CLI flag** (non-blocker). Proposal: `--ml-dsa`, named in `--help` as
   "C2PA 2.5, not measured against c2patool".
   *Status 2026-12-04:* open, not blocking; not built in this step. The command line has no flag yet.
   *Status 2026-12-05:* settled as proposed (Maurice), amendment 3: `--ml-dsa`.

3. **Saying so in the report** (non-blocker). An own status code is not
   allowed (no second vocabulary). Proposal: the explanation of
   `claimSignature.validated` names ML-DSA and that it is opt-in. Report
   codes stay as they are.
   *Status 2026-12-04:* open, not blocking; not built in this step. The explanation names the alg number, as for every algorithm.
   *Status 2026-12-05:* settled as proposed (Maurice), amendment 3: the explanation names ML-DSA.

4. **Fixtures** — *decided 2026-12-04: a throw-away script, as proposed.* They need a signed C2PA file, and this
   repository never signs. Proposal: a throw-away script outside the
   repository builds three JPEGs with a key and chain made for the occasion.
   The keys are deleted, and only the files and the public certificates are
   committed, as for the existing probe fixtures. The README under
   `tests/Fixtures/ml-dsa/` records the commands.
   *Status 2026-12-04:* settled as proposed (Maurice): `bin/make-ml-dsa-variants.php`, keys deleted after the run.

5. **PHP 8.4** (non-blocker). It was not measured. The availability check
   (AC8) decides at runtime, so 8.4 needs no rule. Measuring it once in CI
   tells the README what to promise.
   *Status 2026-12-04:* open, not blocking. The availability check decides at runtime; CI on 8.4 will show what it answers.
   *Status 2026-12-05:* measured (amendment 3): PHP 8.4 with OpenSSL 3.5 verifies ML-DSA (step 570), and CI runs it (step 572).

## Traceability

Filled when status becomes `implemented`. Every acceptance criterion maps to at
least one test; every source file maps back to this spec.

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | tests/Unit/Cose/MlDsaTest.php :: AC1: off by default … / SPEC-092; the corpus before and after, 2,268 runs equal (notes/step-569-ml-dsa-opt-in-built.md) | src/Cose/SignatureVerifier.php :: mlDsaClaim() (off); src/Verifier/Verifier.php :: `$mlDsa` |
| AC2 | tests/Unit/Cose/MlDsaTest.php :: AC2: on — ML-DSA-44, -65 and -87 verify … / SPEC-092 | src/Verifier/Verifier.php :: verify() (the four `withMlDsa()` calls); src/Cose/SignatureVerifier.php :: verifyMlDsa(); src/Trust/CertificateProfileCheck.php :: signatureAlgorithms(), keyFaults(); src/Trust/ChainCheck.php :: profileFault(); src/Trust/Certificate.php :: mlDsaKeyType() |
| AC3 | tests/Unit/Cose/MlDsaTest.php :: AC3: on — every Wycheproof ML-DSA verify case … (610) / SPEC-092 | src/Cose/SignatureVerifier.php :: verifyMlDsa(); src/Cose/PublicKey.php :: fromSubjectPublicKeyInfo(), classify() |
| AC4 | tests/Unit/Cose/MlDsaTest.php :: AC4: on — one changed claim byte is claimSignature.mismatch … / SPEC-092 | src/Cose/SignatureVerifier.php :: verifyMlDsa() |
| AC5 | tests/Unit/Cose/MlDsaTest.php :: AC5: on — a key that does not fit the identifier … / SPEC-092 | src/Cose/SignatureVerifier.php :: verifyMlDsa() (parameter set), requireFit() (ES256 over ML-DSA) |
| AC6 | tests/Unit/Cose/MlDsaTest.php :: AC6: a malformed ML-DSA key is signingCredential.invalid … / SPEC-092 | src/Cose/PublicKey.php :: classify() (`ML_DSA`); OpenSSL refuses the parameters-present key first (a mutation of the own check stays green) |
| AC7 | tests/Unit/Cose/MlDsaTest.php :: AC7: on — a signature one byte short or one byte long … / SPEC-092 | src/Cose/SignatureVerifier.php :: verifyMlDsa() (length); OpenSSL answers 0 too (a mutation of the own check stays green) |
| AC8 | tests/Unit/Cose/MlDsaTest.php :: AC8: on, but this PHP cannot … / SPEC-092; measured on PHP 8.3.36 | src/Cose/MlDsa.php :: available(), probe(); src/Cose/SignatureVerifier.php :: mlDsaClaim() |
| AC9 | tests/Unit/Cose/MlDsaTest.php :: AC9: the profile accepts an ML-DSA certificate signature only with the option on … / SPEC-092 | src/Trust/CertificateProfileCheck.php :: signatureAlgorithms(), keyFaults(); src/Trust/CertificateExtensions.php :: algorithmFaults() (`mlDsaParameters`); src/Trust/ChainCheck.php :: pathFault(), profileFault() |
| Amendment 1 | tests/Unit/Cose/MlDsaTest.php :: amendment 1: off — an ingredient manifest signed with ML-DSA is algorithm.unsupported on the ingredient, and the file Invalid; amendment 1: on — the same ingredient manifest verifies, and the file is Trusted / SPEC-092 | src/Verifier/Verifier.php :: verify() (the ingredient check's option); src/Verifier/IngredientManifestCheck.php :: withMlDsa() |
| Amendment 2 | tests/Unit/Cose/MlDsaTest.php :: amendment 2: FragmentedVerifier, off by default — an init segment signed with ML-DSA is algorithm.unsupported; amendment 2: FragmentedVerifier(mlDsa: true) — the same stream is Trusted, its merkle tree intact / SPEC-092; tests/Unit/ApiSurfaceTest.php (218) | src/Verifier/FragmentedVerifier.php :: __construct(), verify() |
| Amendment 3 | tests/Unit/Cli/CommandTest.php :: SPEC-092 amendment 3: --ml-dsa verifies an ML-DSA claim signature; without it the file is Invalid (alone, with --text); --ml-dsa twice is a usage fault, and a command made without the ML-DSA verifier refuses it; --help names --ml-dsa as C2PA 2.5, not measured against c2patool; the executable verifies ML-DSA with --ml-dsa; tests/Unit/Cose/MlDsaTest.php :: amendment 3: claimSignature.validated on an ML-DSA signature says it is ML-DSA, turned on, and not measured against c2patool / SPEC-092 | src/Cli/Command.php :: USAGE, __construct(), run(); bin/c2pa-verify; src/Cose/ClaimSignatureCheck.php :: mlDsaNote() |

Not covered by a test at step 569: ingredient manifests signed with ML-DSA
(`IngredientManifestCheck::withMlDsa()`); a mutation that dropped the option there
stayed green. Covered since amendment 1 (step 573). Fragmented BMFF
(`FragmentedVerifier`) did not take the option; it does since amendment 2 (step 574).
