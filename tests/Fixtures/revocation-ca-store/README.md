# A CA revoked in a certificate-status assertion (SPEC-066 amendment 5)

Built by `bin/make-revocation-ca-store-variants.php <scratch> <c2patool-0.29.1>`
on 2026-12-29 (step 705). The hierarchy is `throw-away-root.pem` ← an
intermediate ← signers P and U, all P-256. The OCSP responses come from
`openssl ocsp`, signed by the root, without certificates
(`-resp_no_certs`). Keys lived in a scratch directory and were deleted.
`throw-away-root.settings.json` holds the root and `store.cfg`.

`ca-store-parent.png` is `fixture-unsigned.png` signed by P. Each other
probe is signed by U with a `c2pa.certificate-status` assertion about the
intermediate: written by `c2patool` with a placeholder, which was then made
a byte string holding the response, the claim re-hashed and signed again.

| probe | parent | response | `c2patool` 0.29.1 | here |
|---|---|---|---|---|
| `ca-store-parent` | none | none | `Trusted` | `Trusted` |
| `ca-store-revoked` | `ca-store-parent` | the intermediate revoked (keyCompromise) | `Trusted` | `Valid`: U and P `signingCredential.untrusted` |
| `ca-store-good` | `ca-store-parent` | the intermediate good | `Trusted` | `Trusted` |
| `ca-store-own` | none | the intermediate revoked | `Trusted` | `Valid`: U `signingCredential.untrusted` |

Before step 705, `ca-store-revoked` and `ca-store-own` were `Trusted` here
as well. `c2pa-rs` uses certificate-status assertions only with
`builder.certificate_status_should_override`, which is off by default. The
answers are under `../c2patool/revocation-ca-store/<probe>--0.29.1.json`.
