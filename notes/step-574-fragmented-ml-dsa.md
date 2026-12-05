# Step 574 — FragmentedVerifier takes the ML-DSA option (SPEC-092 amendment 2)

*2026-12-05. One contract symbol added (218).*

`FragmentedVerifier` verifies a DASH init segment and its fragments
(SPEC-028). It builds its own `Verifier` on every call, because that
`Verifier` must carry a check that knows the call's fragments. So the
ML-DSA option of step 569 could not reach it. A fragmented stream signed
with ML-DSA was `algorithm.unsupported` whatever the caller wanted.

## The change

- `FragmentedVerifier` gets a constructor, `new FragmentedVerifier(mlDsa:
  false)`, and passes the option to the `Verifier` it builds.
- The class had no constructor before, so `new FragmentedVerifier` still
  works unchanged.
- One contract symbol is added (`FragmentedVerifier::__construct`): 217
  becomes 218 in `tests/Fixtures/api/public-surface.txt` and
  `ApiSurfaceTest`. 0.12.0 is a minor already, so this fits.

## The fixture

`tests/Fixtures/ml-dsa/mldsa44-fragmented-init.mp4`, from the new
`bin/make-ml-dsa-fragmented-variant.php`. It is
`bmff-fragmented/init.mp4` with its claim re-signed by an ML-DSA-44 leaf
under a throw-away P-256 root.

- The claim itself is unchanged, so the merkle root over the existing
  `seg_1…5.m4s` still holds.
- The COSE keeps its length (12,297 bytes) through its pad.
- The C2PA box is excluded from the init segment's hash.

The keys were deleted when the script ended. SHA-256 `c7da119d477bbe675b1aca6350483e4e05d32bf62eac64561a3d311cc816db12`.

## Measured

| | `c2patool` 0.29.0 | default | `mlDsa: true` |
|---|---|---|---|
| init segment + 5 fragments | `algorithm.unsupported`, `claimSignature.mismatch` | `Invalid`, `algorithm.unsupported` | `Trusted`, `assertion.bmffHash.match` |

- Red first: `new FragmentedVerifier(mlDsa: true)` gave "Unknown named
  parameter $mlDsa". `ApiSurfaceTest` AC1 failed on the new symbol until
  the recorded surface was updated.
- SPEC-092 group, on four setups:

| setup | result |
|---|---|
| PHP 8.5 | 13 passed |
| `php:8.4-cli-trixie` (OpenSSL 3.5.9) | 13 passed |
| `php:8.4-cli-bookworm` (OpenSSL 3.0.22) | 4 passed, 9 skipped |
| PHP 8.3 | 4 passed, 9 skipped |

- `bin/api-check.php`: 218 symbols, and the recorded surface matches.
