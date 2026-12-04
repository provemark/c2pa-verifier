# Step 565 — `c2pa` 0.92.4 and 0.92.5, read against this verifier

*2026-12-04. Reading only: no code, test or verdict changes.*

Step 564 read `c2pa` 0.92.1–0.92.3. Since then two more patch releases
appeared: 0.92.4 (2026-12-02) and 0.92.5 (2026-12-03). `c2patool` 0.29.0
(2026-11-12, on `c2pa` 0.92.0) is still the latest stable `c2patool`, so
there is still nothing new to measure against.

Source: `gh release view c2pa-v0.92.4` and `c2pa-v0.92.5` on
`contentauth/c2pa-rs` for the list, and `gh api .../pulls/3158` for the one
pull request whose description was read in full. The rest is judged from
titles and from what this verifier reads. Nothing was run.

## The changes

| `c2pa` | change | here | effect |
|---|---|---|---|
| 0.92.4 | ZIP manifests are replaced in place, ZIP headers are normalised before hashing, and `[Content_Types].xml` is written for Office (OPC) files (pull requests 3155, 3163, 3164) | no ZIP or Office container: `src/Container/` has none, so such a file has no manifest here | none |
| 0.92.4 | `ed25519-dalek` 2.2 → 3.0, to clear RUSTSEC-2026-0620 (an AVX-512 backend bug in `curve25519-dalek` ≤ 5.0.0; pull request 3161) | Ed25519 is verified with `ext-sodium` or `sodium_compat`, or OpenSSL's `openssl_verify` (`SignatureVerifier::ed25519()`); no Rust code | none. The pull request itself says `c2pa` was probably not exposed |
| 0.92.4 | Emscripten cache logs suppressed; direct `nom` dependencies removed | build and dependencies | none |
| 0.92.5 | Asynchronous remote CAWG X.509 signers (pull request 3168) | signing; this verifier never signs | none |

## Still open from step 564

Fix 4 there (`/free` and `/skip` as BMFF exclusions no longer give
`assertion.bmffHash.additionalExclusionsPresent`) still waits for a
`c2patool` built on `c2pa` ≥ 0.92.3. None exists yet.

## Not done

- No corpus run, for the same reason as in step 564.
- The ZIP pull requests were not read: without a ZIP container here, they
  cannot reach a verdict here.
