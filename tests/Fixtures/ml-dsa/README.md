# ML-DSA claim signatures (SPEC-092)

Built by `bin/make-ml-dsa-variants.php <scratch> tests/Fixtures/ml-dsa
<c2patool-0.29.0>` on 2026-12-04 (step 569), with the OpenSSL 4.1.0 CLI. The
claim of `../fixture-signed.png` is re-signed with a throw-away ML-DSA key: pure
ML-DSA with an empty context (`openssl pkeyutl -sign -rawin`, RFC 9964 §5).
`x5chain` is the leaf and its root. `openssl pkeyutl -verify` accepts all five.
The keys lived in a scratch directory while the script ran and were deleted. No
private key is here.

| probe | COSE alg | leaf key | leaf signed by | `c2patool` 0.29.0 | here, default | here, `mlDsa: true` |
|---|---|---|---|---|---|---|
| `mldsa44` | −48 | ML-DSA-44 | P-256 root | `Invalid` | `Invalid` | `Trusted` |
| `mldsa65` | −49 | ML-DSA-65 | P-256 root | `Invalid` | `Invalid` | `Trusted` |
| `mldsa87` | −50 | ML-DSA-87 | P-256 root | `Invalid` | `Invalid` | `Trusted` |
| `mldsa44-chain` | −48 | ML-DSA-44 | ML-DSA-44 root | `Invalid` | `Invalid` | `Trusted` |
| `alg44-key65` | −48 | ML-DSA-65 | P-256 root | `Invalid` | `Invalid` | `Invalid` |

`c2patool` 0.29.0 gives `algorithm.unsupported` and `claimSignature.mismatch` on
every probe; its answers are under `../c2patool/ml-dsa/`. The default here gives
`algorithm.unsupported` (and `signingCredential.invalid`, for the ML-DSA key).
`alg44-key65` is `signingCredential.invalid` with the option on too: its key is
not of the alg's parameter set (C2PA 2.5 §12.3.1).

`<probe>.settings.json` holds the probe's root as the trust anchor with
`../trust/store.cfg`. Without settings every `Trusted` above is `Valid`. The
"`mlDsa: true`" column holds where this PHP can verify ML-DSA (OpenSSL 3.5 or
later, PHP 8.4 and 8.5 measured); elsewhere it stays `algorithm.unsupported`.
On an OpenSSL before 3.5, `mldsa44-chain.settings.json` cannot be read at
all: its anchor is an ML-DSA certificate, and trust settings with an
unreadable anchor are refused (`TrustException`, step 570). A rerun
makes new keys: the PNGs change byte for byte, the answers should not.

## `mldsa44-ingredient.jpg` (step 573, SPEC-092 amendment 1)

Built by `bin/make-ml-dsa-ingredient-variant.php <scratch> tests/Fixtures/ml-dsa`
on 2026-12-05, with the OpenSSL 4.1.0 CLI, from `../c2pa-rs/CACA.jpg`, whose
first manifest is the active one's ingredient. The ingredient's claim is
re-signed with an ML-DSA-44 leaf under a throw-away ML-DSA-44 root, the active
claim with a P-256 leaf (ES256) under a throw-away P-256 root. The hashes
between them are recomputed (the ingredient assertion's `activeManifest` and
`claimSignature`, the active claim's hashed URI for it), and each COSE keeps
its length through its pad, so the data hash holds. The settings file holds
both roots as anchors.

| | `c2patool` 0.29.0 | here, default | here, `mlDsa: true` |
|---|---|---|---|
| verdict | `Invalid` | `Invalid` | `Trusted` |
| ingredient | `algorithm.unsupported`, `claimSignature.mismatch` | `algorithm.unsupported`, `signingCredential.invalid`, `signingCredential.untrusted` | `ingredient.manifest.validated`, `signingCredential.trusted` |

On an OpenSSL before 3.5 the settings are refused, as `mldsa44-chain`'s.

SHA-256:

```
196dc89c7a64bd4043a6f6c00d37b658b4a1836b2d10729373eea413ff8a955e  mldsa44-ingredient.jpg
0193b43472a579e936a2b7b3643eaa36c7f42977c73b17760a460283d17c2851  alg44-key65.png
d51b2989a24d8bf8139cc492375c304f8a80fcca7ea8ad7ff881eff68f06693d  mldsa44-chain.png
ce01e20a7151330fc16332558db7876a695daaa4fa635c429f32aeb8eaf34319  mldsa44.png
a914ef8f69a304162932f4fd5886d440d766fd47d43eca2ce99de07664a8feea  mldsa65.png
357f6d92498bceb4bb54e79d99143e4a74ce1f0b62efd2c3b8d065e14188b9a4  mldsa87.png
```

## `wycheproof/`

`mldsa_{44,65,87}_verify_test.json` are C2SP Wycheproof's ML-DSA verify
vectors, unchanged, from `github.com/C2SP/wycheproof` `testvectors_v1/` at
commit `c0cfeee0654850a5f407628a00381e6e685227cd`, fetched 2026-12-04. They are
licensed under the Apache License 2.0; its text is `wycheproof/LICENSE`. They
hold public keys, messages and signatures only. SPEC-092 AC3 runs the 610 cases
with an empty context.

```
f70759c95146ff3057ae9708438f6e8d25ba822e3af11d2e87bb20d9a9c39d0e  mldsa_44_verify_test.json
1ca235f61928421a173a171780beb00264ae9155dc33c52a11e1766cc7979034  mldsa_65_verify_test.json
54adffe10f6dad7941ffd97f77ad4e5c85cb3a54d44cf5ce1c95cb1757b9ba14  mldsa_87_verify_test.json
```
