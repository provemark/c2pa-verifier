# Step 566 — Can PHP verify ML-DSA? A feasibility measurement

*2026-12-04. Measurement only: no code, test or verdict changes.*

C2PA 2.5 §12.3.1 adds ML-DSA-44/65/87 (RFC 9964), the post-quantum
signature algorithms, to the list a claim signer may use. This verifier
answers `algorithm.unsupported` for them (SPEC-009 AC9, step 416), as it
does for every algorithm outside its seven. `c2pa` does not support them
yet either: 0 hits for `MlDsa` or `ML-DSA` in the 0.92.0 source (step 549),
and today no issue or pull request in `contentauth/c2pa-rs` matches
`ML-DSA`, `mldsa`, `PQC` or `post-quantum` (`gh search issues`,
`gh search prs`).

That support cannot be built yet: the verdict follows `c2patool`, and there
is no `c2patool`, nor any signed file, to measure against. This step asks
an earlier question: once it can be built, can *pure PHP* do it, on the
hosts this verifier is for?

## What was run

Throw-away keys and self-signed certificates for each of the three
parameter sets, made in a scratch directory and never added to the
repository (`openssl genpkey -algorithm ML-DSA-65`, `openssl req -x509`,
`openssl pkeyutl -sign -rawin`, OpenSSL 4.1.0 CLI). Then a short PHP
script on each available PHP:

- `openssl_x509_read()` and `openssl_x509_parse()` on the certificate;
- `openssl_pkey_get_public()` and `openssl_pkey_get_details()` on its key;
- `openssl_verify($message, $signature, $key, 0)`, plus the same with one
  signature bit flipped and with one byte appended to the message;
- `openssl_verify(..., OPENSSL_ALGO_SHA256)` as a wrong-use control;
- `openssl_x509_verify($certificate, $key)`, the call `ChainCheck` uses
  for every link.

## What was measured

| | PHP 8.3.36 (OpenSSL 4.0.3) | PHP 8.5.12 (OpenSSL 4.0.3) |
|---|---|---|
| certificate read and parsed | yes; `signatureTypeSN` `id-ml-dsa-44/65/87` | the same |
| key details | `type` −1 (no `OPENSSL_KEYTYPE_*` for it), `bits` 10,496 / 15,616 / 20,736 | the same |
| `openssl_verify(..., 0)`, good signature | `false` with the warning *"Unknown digest algorithm"* | `1` for all three |
| one signature bit flipped | `false` (the same warning) | `0` |
| one byte appended to the message | `false` (the same warning) | `0` |
| `OPENSSL_ALGO_SHA256` | −1 | −1 |
| `openssl_x509_verify()` on the self-signed certificate | `1` | `1` |

Signatures are 2,420, 3,309 and 4,627 bytes. A COSE signature over a
claim, a certificate in `x5chain` and a time-stamp token all get several
kilobytes larger. Nothing in the parsers' limits was measured against that.

PHP 8.4 was not available here and was not measured. The Ed25519 path
(`SignatureVerifier::ed25519()`) uses the same `openssl_verify(..., 0)`
call where `sodium` is absent. That suggests the "no digest" meaning of `0`
arrived after 8.3, but this was not checked.

## What it means (reasoned)

1. **The claim signature can be verified with PHP's own OpenSSL**, from
   some PHP version after 8.3 and with OpenSSL ≥ 3.5 (the first release
   with ML-DSA, according to OpenSSL's release notes; not measured here). On
   PHP 8.3 the signature cannot be checked through `ext-openssl`. On 8.3 it
   would stay `algorithm.unsupported`, the way Ed25519 needs `sodium` there.
2. **The key type cannot be recognised from `openssl_pkey_get_details()`**
   (−1). It has to come from the certificate's own OIDs (2.16.840.1.101.3.4.3.17
   to .19), read from the DER. The verifier already does this for Ed25519 on
   PHP 8.3 (SPEC-015 amendment 5).
3. **Certificate signatures already verify on 8.3** through
   `openssl_x509_verify()`. Today such a certificate is still refused,
   because `CertificateProfileCheck::SIGNATURE_ALGORITHMS` lists only RSA,
   ECDSA, Ed25519 and RSASSA-PSS. A chain signed with ML-DSA is refused
   there, as it should be until a spec says otherwise.
4. **On shared hosting, OpenSSL is the limit, not PHP.** A host on OpenSSL
   3.0 or 1.1.1 has no ML-DSA at any PHP version. What OpenSSL versions
   shared hosts actually run was not measured. A pure-PHP ML-DSA verifier
   (verify only, so no secret key and no timing side channel) is possible in
   principle, but it is large and would need its own known-answer test
   vectors. That is a decision for later, not a proposal now.
5. **Fail closed holds today.** Every path in this measurement that could
   not verify gave `false` or −1, never 1. The verifier treats anything other
   than 1 as not verified (`opensslVerify()`).

## Not done

- No COSE structure was built. The message was a stand-in, not a
  Sig_structure. Which COSE `alg` values and ML-DSA context string C2PA
  uses was not read for this step.
- PHP 8.4 was not measured; nor was OpenSSL 3.5/3.6, nor any host.
- No spec, no amendment: this waits until `c2patool` supports ML-DSA. Then
  it becomes a SPEC-009 amendment, measured against `c2patool` and a signed
  file.
