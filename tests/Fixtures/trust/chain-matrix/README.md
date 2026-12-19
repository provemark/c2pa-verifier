# The trust matrix (SPEC-061)

Built by `bin/make-trust-matrix.php <scratch> <c2patool-0.28.1>
<c2patool-0.27.22> chain-matrix <probe>…` on 2026-10-08 (step 288). One
valid chain (leaf ← intermediate ← anchor: P-256, SHA-256, the C2PA leaf
profile) and 41 variants (44 since step 302, 53 since step 305, 56 since step 311), each one property of one certificate away from it.
Each PNG is `../../fixture-signed.png` with its claim re-signed by the
probe's throw-away leaf; x5chain holds the leaf and the intermediate, the
anchor is left out. The keys lived in a scratch directory while the script
ran and were deleted. No private key is here. `<probe>.anchor.pem` is each
probe's anchor; `<probe>.settings.json` holds it as the legacy
`trust.trust_anchors` string with `store.cfg`.

Certificates without fixed dates were made valid for ten years from the day
they were built, so most probes stop being `Trusted` around 2036. The
validity variants use 2020–2021 and 2090–2100.

The answers of both `c2patool` versions are under
`../../c2patool/chain-matrix/<probe>--<version>.json`. OpenSSL's answer
(`openssl verify -x509_strict -partial_chain`, 3.6) is recorded here only,
as information: it does not apply the C2PA profile. A state is followed by
its failure codes.

| probe | c2patool 0.27.22 | c2patool 0.28.1 | OpenSSL | this verifier |
|---|---|---|---|---|
| `control` | Trusted | Trusted | OK | Trusted |
| `leaf-expired` | Invalid, signingCredential.expired | Invalid, signingCredential.untrusted,signingCredential.expired | refused: certificate has expired | Invalid, signingCredential.expired,signingCredential.untrusted (since step 558) |
| `leaf-not-yet-valid` | Invalid, signingCredential.expired | Invalid, signingCredential.untrusted,signingCredential.expired | refused: certificate is not yet valid or the system clock is incorrect | Invalid, signingCredential.expired,signingCredential.untrusted (since step 558) |
| `leaf-ca-true` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-no-basic-constraints` | Trusted | Trusted | OK | Trusted |
| `leaf-no-key-usage` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-ku-key-encipherment` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-ku-cert-sign` | Invalid, signingCredential.invalid,signingCredential.untrusted | Invalid, signingCredential.untrusted,signingCredential.invalid | refused: Key usage keyCertSign invalid for non-CA cert | Invalid, signingCredential.invalid |
| `leaf-no-eku` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-eku-any` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-eku-time-stamping` | Trusted | Trusted | OK | Valid, signingCredential.untrusted |
| `leaf-eku-server-auth` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-eku-unknown-oid` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-critical-unknown-ext` | Invalid, signingCredential.invalid,signingCredential.untrusted | Invalid, signingCredential.untrusted,signingCredential.invalid | refused: unhandled critical extension | Invalid, signingCredential.invalid,signingCredential.untrusted |
| `leaf-sha1` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-p384` | Trusted | Trusted | OK | Trusted |
| `leaf-rsa2048` | Trusted | Trusted | OK | Trusted |
| `leaf-rsa1024` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-ed25519` | Trusted | Trusted | OK | Trusted |
| `int-expired` | Trusted | Valid, signingCredential.untrusted | refused: certificate has expired | Valid, signingCredential.untrusted |
| `int-not-yet-valid` | Trusted | Valid, signingCredential.untrusted | refused: certificate is not yet valid or the system clock is incorrect | Valid, signingCredential.untrusted |
| `int-ca-false` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Intermediate (int-ca-false), O=c2pa-v | Valid, signingCredential.untrusted |
| `int-no-basic-constraints` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Intermediate (int-no-basic-constraint | Valid, signingCredential.untrusted |
| `int-no-key-usage` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: CA cert does not include key usage extension | Valid, signingCredential.untrusted |
| `int-ku-no-cert-sign` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Intermediate (int-ku-no-cert-sign), O | Valid, signingCredential.untrusted |
| `int-pathlen-0` | Trusted | Trusted | OK | Trusted |
| `int-eku-time-stamping` | Trusted | Trusted | OK | Trusted |
| `int-eku-email` | Trusted | Trusted | OK | Trusted |
| `int-critical-unknown-ext` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: unhandled critical extension | Valid, signingCredential.untrusted |
| `int-sha1` | Trusted | Trusted | OK | Valid, signingCredential.untrusted |
| `int-rsa1024` | Trusted | Trusted | OK | Valid, signingCredential.untrusted (since SPEC-014 amendment 8) |
| `int-rsa2048` | Trusted | Trusted | OK | Trusted |
| `int-no-aki` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: Missing Authority Key Identifier | Valid, signingCredential.untrusted |
| `int-secp256k1` | Trusted | Trusted | OK | Valid, signingCredential.untrusted |
| `int-no-ski` | Invalid, signingCredential.untrusted,signingCredential.invalid | Invalid, signingCredential.invalid,signingCredential.untrusted | refused: Missing Authority Key Identifier | Invalid, signingCredential.invalid |
| `anchor-expired` | Trusted | Valid, signingCredential.untrusted | refused: certificate has expired | Valid, signingCredential.untrusted |
| `anchor-not-yet-valid` | Trusted | Valid, signingCredential.untrusted | refused: certificate is not yet valid or the system clock is incorrect | Valid, signingCredential.untrusted |
| `anchor-ca-false` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Anchor (anchor-ca-false), O=c2pa-veri | Valid, signingCredential.untrusted |
| `anchor-no-basic-constraints` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Anchor (anchor-no-basic-constraints), | Valid, signingCredential.untrusted |
| `anchor-no-key-usage` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: CA cert does not include key usage extension | Valid, signingCredential.untrusted |
| `anchor-ku-no-cert-sign` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: invalid CA certificate CN=Matrix Anchor (anchor-ku-no-cert-sign), O=c2 | Valid, signingCredential.untrusted |
| `anchor-pathlen-0` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: path length constraint exceeded | Valid, signingCredential.untrusted |
| `anchor-critical-unknown-ext` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: unhandled critical extension | Valid, signingCredential.untrusted |
| `anchor-sha1-self-signed` | Trusted | Trusted | OK | Valid, signingCredential.untrusted (since SPEC-014 amendment 8) |
| `anchor-rsa1024` | Trusted | Trusted | OK | Valid, signingCredential.untrusted (since SPEC-014 amendment 8) |
| `anchor-no-ski` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: Missing Authority Key Identifier | Valid, signingCredential.untrusted |
| `leaf-serial-negative` | Trusted | Trusted | OK | Invalid, signingCredential.invalid |
| `leaf-serial-zero` | Trusted | Trusted | OK | Invalid, signingCredential.invalid |
| `int-serial-negative` | Trusted | Trusted | OK | Valid, signingCredential.untrusted |

The last three were added on 2026-10-09 (step 302, SPEC-061 amendment 2)
with the same command and these probe names. Their serials are set, not
random: `-0x0FDB19DB89FA0E`, `0`, and `-0x0FDB19DB89FA0F` on the
intermediate. This verifier refuses them by SPEC-015 amendment 7 (RFC 5280
§4.1.2.2).

| probe (step 305) | c2patool 0.27.22 | c2patool 0.28.1 | OpenSSL | this verifier |
|---|---|---|---|---|
| `leaf-pss-control` | Trusted | Trusted | OK | Trusted |
| `leaf-pss-sha384` | Trusted | Trusted | OK | Trusted |
| `leaf-pss-sha224` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-pss-sha1` | Trusted | Trusted | OK | Invalid, signingCredential.invalid |
| `leaf-pss-mgf1-sha1` | Trusted | Trusted | OK | Invalid, signingCredential.invalid |
| `leaf-pss-mgf1-sha384` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-pss-saltlen-20` | Trusted | Trusted | OK | Trusted |
| `leaf-pss-outer-mgf1-sha384` | Invalid, signingCredential.invalid, signingCredential.untrusted | Invalid, the same | refused: cert info signature and signature algorithm mismatch | Invalid, signingCredential.invalid, signingCredential.untrusted |
| `leaf-pss-outer-mgf1-unknown` | Invalid, the same | Invalid, the same | refused, the same | Invalid, the same |

In the `leaf-pss-*` probes the intermediate is RSA-2048 and signs the
leaf with `openssl x509 -sigopt rsa_padding_mode:pss` and the probe's
digest, MGF1 digest and salt length. The two `outer` probes then have the
last byte of the outer `signatureAlgorithm`'s MGF1 hash OID changed (to
`02`, SHA-384, and to `7F`, unknown), which no signature covers.

| probe (step 311) | c2patool 0.27.22 | c2patool 0.28.1 | OpenSSL | this verifier |
|---|---|---|---|---|
| `leaf-issuer-unique-id` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `leaf-subject-unique-id` | Invalid, signingCredential.invalid | Invalid, signingCredential.invalid | OK | Invalid, signingCredential.invalid |
| `int-subject-unique-id` | Trusted | Trusted | OK | Trusted |

OpenSSL issues these certificates without the field. The generator then
inserts an `issuerUniqueID` (`[1]`) or a `subjectUniqueID` (`[2]`) before
the extensions and signs the tbsCertificate again with the issuer's
throw-away key.

The four probes `int-no-aki`, `int-secp256k1`, `int-no-ski` and
`anchor-no-ski` were added on 2026-10-09 (step 327, SPEC-061 amendment 5).
They are built with `authorityKeyIdentifier=none` or
`subjectKeyIdentifier=none`, because OpenSSL 3 adds both by default. Below a
CA without a Subject Key Identifier, the next certificate gets no AKI
keyid, which is what `c2patool` and OpenSSL refuse.

Two probes were added on 2026-10-25 (step 434), for profile rules above
the leaf that no probe broke yet:

| probe | c2patool 0.27.22 | c2patool 0.28.1 | OpenSSL | this verifier |
|---|---|---|---|---|
| `int-pss-mgf1-sha384` | Trusted | Trusted | OK | Valid, signingCredential.untrusted |
| `int-version-2` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: Using cert extension requires at least X509v3 | Valid, signingCredential.untrusted |

In `int-pss-mgf1-sha384` the anchor is RSA-2048 and signs the intermediate
with RSASSA-PSS over SHA-256, with MGF1 over SHA-384. In `int-version-2`
the intermediate's version field is set to v2 with its extensions kept,
and the anchor's throw-away key signs the tbsCertificate again.

Step 557 (SPEC-014 amendment 11) recorded `c2patool` 0.29.0's answers for
`control` (`Trusted`) and `leaf-expired` (`Invalid`: `signingCredential.expired`
and `signingCredential.untrusted`, no `signingCredential.trusted`) as
`<probe>--0.29.0.json`. Since then this verifier withholds `trusted` beside
a profile fault as well, and since step 558 (SPEC-014 amendment 12) reports
`untrusted` on an expired leaf, as 0.28.1 and 0.29.0 do.

One probe was added on 2026-12-19 (step 624, SPEC-061 amendment 10), after
VPRO's published signing certificate was found to carry it. `c2patool`
0.29.1's answer is kept as `leaf-pathlen--0.29.1.json`; it says the same as
the other two.

| probe | c2patool 0.27.22 | c2patool 0.28.1 | OpenSSL | this verifier |
|---|---|---|---|---|
| `leaf-pathlen` | Valid, signingCredential.untrusted | Valid, signingCredential.untrusted | refused: Path length invalid for non-CA cert (and: Path length given without key usage keyCertSign) | Invalid, signingCredential.invalid (SPEC-015 amendment 13; `Trusted` before) |

The leaf's basicConstraints are `critical,CA:FALSE,pathlen:0`, which RFC 5280
§4.2.1.9 does not allow.
