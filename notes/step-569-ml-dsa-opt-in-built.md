# Step 569 — SPEC-092 built: ML-DSA claim signatures, opt-in

*2026-12-04. For the next minor (0.12.0).*

Maurice approved SPEC-092 on 2026-12-04 with both proposals: one `Verifier`
option, and fixtures from a throw-away script. `new Verifier(mlDsa: true)`
now verifies ML-DSA-44, -65 and -87 claim signatures (C2PA 2.5 §12.3.1, RFC
9964). The default is unchanged: `algorithm.unsupported`, as `c2patool`
0.29.0 answers.

## What was built

- `Cose\MlDsa`: measures whether this PHP can verify ML-DSA. A good
  signature must give 1 and the same signature with one bit flipped must
  give 0. The vector is the project's own: a throw-away ML-DSA-44 key, used
  once and deleted, and only its public key and the signature in the source.
- `Cose\PublicKey`: ML-DSA keys by OID (2.16.840.1.101.3.4.3.17–.19), with
  the parameters absent and the key exactly its set's length; and
  `fromSubjectPublicKeyInfo()` for bare keys, as test vectors give them.
- `Cose\SignatureVerifier`: COSE −48/−49/−50. Off, or on where the PHP
  cannot, they are `algorithm.unsupported`. On, the key must be ML-DSA of
  the alg's parameter set, a signature of another length is a mismatch, and
  OpenSSL verifies pure ML-DSA with an empty context (`openssl_verify(...,
  0)`).
- `Trust\CertificateProfileCheck`, `Trust\ChainCheck`: with the option on,
  ML-DSA keys and the signature algorithms `ML-DSA-44/65/87` pass the
  profile, the leaf's and those above it. `Trust\CertificateExtensions`
  refuses an ML-DSA certificate signature with parameters (RFC 9881 §3),
  option or not.
- `Verifier`: `mlDsa` as the last constructor argument. It reaches the
  claim signature, the profile, the chain and ingredient manifests, but not
  time-stamps (out of scope).
- `bin/make-ml-dsa-variants.php` and five probes under
  `tests/Fixtures/ml-dsa/`, with `c2patool` 0.29.0's answers (all
  `algorithm.unsupported`). Wycheproof's ML-DSA verify vectors under
  `tests/Fixtures/ml-dsa/wycheproof/` (Apache-2.0, licence included).
- `README.md` (an opt-in section) and `CHANGELOG.md` (*Unreleased*).

## Measured

- Red first: the 9 tests failed before any source change, because `MlDsa`
  and the options did not exist. Then 9/9 on PHP 8.5.12 (OpenSSL 4.0.3).
  On PHP 8.3.36: AC1 and AC8 pass and the 7 that need ML-DSA are skipped.
  `MlDsa::available()` answers true on 8.5 and false on 8.3.
- AC3: 610 of 610 Wycheproof cases with an empty context agree.
- Probes: with the option on, `mldsa44`, `mldsa65`, `mldsa87` and
  `mldsa44-chain` are `Trusted` under their own root and `Valid` without
  it. `alg44-key65` stays `Invalid` (`signingCredential.invalid`).
- Corpus before and after with the option off (`corpus-norm241.php`, a
  worktree at `c297a46` with its own copy of `vendor/`): 2,268 runs equal;
  only the new fixture files are added.
- Mutations (11, each reverted): 8 turn their test red (the availability
  check, the option itself, the parameter-set fit, the profile key, the
  chain profile, the chain wiring in `Verifier`, the certificate
  parameters, the probe's bad vector). 3 stay green:
  - the signature length check: OpenSSL answers 0 for those anyway;
  - the key parameter check: OpenSSL already refuses that key when reading
    it;
  - the ingredient wiring: no fixture has an ML-DSA-signed ingredient.
    That path is **not tested**.
- `composer check`: exit 0, 1,799 passed, 1 skipped; PHPStan 2.4.0 clean.
  The contract symbols are unchanged (`ApiSurfaceTest` records methods,
  not parameters); the new argument is a contract change for the minor.

## Not done

- PHP 8.4 is not measured. CI's OpenSSL version is not known; where it is
  older than 3.5, CI skips the 7 criteria that need ML-DSA, and AC8 shows
  the fallback.
- No command-line flag and no word in the explanation (open questions 2
  and 3).
- `FragmentedVerifier` does not take the option.
- ML-DSA by default waits until `c2patool` verifies it; then an amendment
  measures this against it.
