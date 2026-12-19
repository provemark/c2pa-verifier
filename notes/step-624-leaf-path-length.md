# Step 624 — A signing certificate with a path length is refused (SPEC-015 amendment 13)

2026-12-19. Found while measuring VPRO's published image with the trust list
of verifieermij.nl.

## What was measured first

VPRO's image (SHA-256 `03f0a15e…7eec`, not in this repository) with the
roots of `Dawn-Technology/c2pa-mcnl-trust-list` (commit `a400d66a`) as
`trust_anchors`: `c2patool` 0.29.1 still answers `Invalid` with
`signingCredential.untrusted`, also with only the VPRO root, and with the
chain's own EKUs in `trust_config`. A control (this repository's
`fixture-signed.png` with `tests/Fixtures/trust/full.settings.json`) is
`Trusted`, so the settings are read.

The chain is leaf ← "VPRO Ondertekenings CA (Test)" ← "VPRO Root CA
(Test)", and the root on the list is the one that signed the intermediate.
`openssl verify` accepts it; `openssl verify -x509_strict` refuses the leaf:
"Path length invalid for non-CA cert" and "Path length given without key
usage keyCertSign". The leaf's basicConstraints are `CA:FALSE, pathlen:0`.

`c2pa` (at `4851e617`) sets `X509_STRICT` on purpose in its OpenSSL chain
check (`sdk/src/crypto/cose/certificate_trust/openssl.rs`); its native chain
check and its certificate profile check do not look at the path length of
a leaf (read, not run).

## What the specification says

C2PA 2.5 §13.5.1.1: "The Basic Constraints extension shall follow RFC 5280,
section 4.2.1.9", which allows `pathLenConstraint` only where `cA` is
asserted and the key usage asserts `keyCertSign`. A validator "shall verify
a certificate's compliance with the Certificate Profile, and reject
certificates that do not comply", with `signingCredential.invalid`.

## What changed

`Certificate` reads the path length on every certificate
(`$declaredPathLen`); `$pathLen`, the limit the chain check applies, stays
a CA's only. `CertificateProfileCheck::checkLeaf()` refuses a non-CA with a
path length as `signingCredential.invalid`, naming the value and the two
sections. It is in `checkLeaf()`, so it holds for a time-stamp signer too.

The trust matrix has a 64th probe, `leaf-pathlen` (throw-away keys, deleted
by the script; only the public certificates are kept).

| | `c2patool` 0.27.22 | 0.28.1 | 0.29.1 | OpenSSL strict | this verifier before | after |
|---|---|---|---|---|---|---|
| `leaf-pathlen`, its anchor | Valid, untrusted | Valid, untrusted | Valid, untrusted | refused | **Trusted** | Invalid, `signingCredential.invalid` |

So the verdict is now stricter than `c2patool`'s state (`Invalid` against
`Valid`), as the specification asks; the matrix names it in
`SPEC061_STRICTER`. The matrix's AC2 ("never above 0.28.1") failed on the
probe as soon as it existed, before any code changed.

## Measured

- `LeafPathLenTest` (three tests) and `TrustMatrixTest` red, then green;
  the rule removed again: red.
- Three mutations, all caught: `$pathLen` for every certificate, the rule
  only for a path length above 0, the path length read on a CA only.
- The corpus before (`096669f6` in a worktree, `vendor/` copied, the new
  probe copied in) and after, with and without
  `tests/Fixtures/trust/full.settings.json`, validation time
  2026-12-19T12:00:00Z: 2,552 runs a side; only `leaf-pathlen` changes its
  statuses (it gains `signingCredential.invalid`; at that time it is also
  not yet valid, since it was built that afternoon, so it is `Invalid` on
  both sides there).
- `composer check` and `pest --parallel`.

## Not done

VPRO's image stays refused here for other reasons (an empty
`gathered_assertions`, step 623). Nothing was reported to VPRO or Dawn
Technology.
