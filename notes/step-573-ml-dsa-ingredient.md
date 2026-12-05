# Step 573 — An ingredient signed with ML-DSA (SPEC-092 amendment 1)

*2026-12-05. Tests and a fixture; no source change.*

Step 569 passes the ML-DSA option to the ingredient check
(`IngredientManifestCheck::withMlDsa()`, applied in `Verifier::verify()`),
but nothing tested it. In step 569's mutation run, dropping that call
stayed green. A regression there would turn ingredients signed with ML-DSA
back into `algorithm.unsupported` with the option on, without a test
noticing.

## The fixture

`tests/Fixtures/ml-dsa/mldsa44-ingredient.jpg`, from the new
`bin/make-ml-dsa-ingredient-variant.php`. It starts from
`c2pa-rs/CACA.jpg`, whose first manifest is the active one's ingredient.

- The ingredient's claim is re-signed with an ML-DSA-44 leaf under a
  throw-away ML-DSA-44 root. The active claim is re-signed with a P-256
  leaf (ES256) under a throw-away P-256 root.
- Every hash between them is recomputed, the way step 56 did it:
  - the ingredient assertion's `activeManifest`, a hash over the manifest
    box;
  - its `claimSignature`, a hash over the signature box;
  - the active claim's hashed URI for that assertion.
- Each COSE keeps its length through its unprotected pad, so the store
  keeps its length and the data hash holds.
- The keys lived in a scratch directory and were deleted when the script
  ended.

SHA-256 `196dc89c7a64bd4043a6f6c00d37b658b4a1836b2d10729373eea413ff8a955e`.

A first version put the ingredient leaf under the P-256 root. The mutation
run then showed that the chain check's option was still untested: an
ML-DSA leaf signed by an EC root needs no ML-DSA in the chain. With an
ML-DSA root, the chain itself carries an ML-DSA signature.

## Measured

| | `c2patool` 0.29.0 | here, default | here, `mlDsa: true` |
|---|---|---|---|
| verdict | `Invalid` | `Invalid` | `Trusted` |
| ingredient | `algorithm.unsupported`, `claimSignature.mismatch` | `algorithm.unsupported`, `signingCredential.invalid` (twice), `signingCredential.untrusted` | `ingredient.manifest.validated`, `signingCredential.trusted` |

These are the same two codes the untouched `CACA.jpg` gets on its
ingredient (`ingredient.manifest.validated` and the trust code).

- Mutations (4, each reverted). Each one turns the "on" test red:
  - `Verifier` not passing the option to the ingredient check;
  - the ingredient's signature check without the option;
  - its profile check without the option;
  - its chain check without the option.
- Two tests, on three setups:

| setup | result |
|---|---|
| PHP 8.5, OpenSSL 4.0.3 | 11 passed |
| PHP 8.4 in `php:8.4-cli-trixie` (OpenSSL 3.5.9) | 11 passed |
| PHP 8.4 in `php:8.4-cli-bookworm` (OpenSSL 3.0.22) | 3 passed, 8 skipped; the "off" test expects the settings to be refused, as in AC1 |
| PHP 8.3 | 3 passed, 8 skipped |

- `c2patool`'s answer is saved under
  `tests/Fixtures/c2patool/ml-dsa/mldsa44-ingredient--0.29.0.json`.
