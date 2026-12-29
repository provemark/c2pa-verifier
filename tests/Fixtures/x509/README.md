# CAWG identity assertions signed with an X.509 certificate (step 644)

Made by `bin/make-x509-identity-variants.php` with `c2patool` 0.29.1, which
writes the `cawg.x509.cose` identity assertion itself (its
`cawg_x509_signer` setting; CAWG Identity Assertion 1.4 §8.2). Two
throw-away hierarchies, root ← intermediate ← leaf: one for the C2PA claim
signer (P-256, EKU emailProtection), one for the named actor (EKU
id-kp-documentSigning, 1.3.6.1.5.5.7.3.36). The keys were deleted when the
script ended; only the two roots are here. The identity references
`c2pa.actions.v2` and the hard binding, with the role `cawg.creator`.

| file | named actor | `c2patool` 0.29.1, `x509-none` | `x509-cawg` |
|---|---|---|---|
| `x509-es256.png` | P-256, ES256 | `Valid` (`cawg.x509.credential.untrusted`) | `Trusted` |
| `x509-es256.jpg` | P-256, ES256 | `Valid` (`cawg.x509.credential.untrusted`) | `Trusted` |
| `x509-ed25519.png` | Ed25519 | `Valid` (`cawg.x509.credential.untrusted`) | `Trusted` |
| `x509-es256-signature.png` | P-256, ES256, one bit of the identity's signature flipped | `Valid` (`cawg.x509.signature.mismatch`, `.credential.untrusted`) | `Valid` (`cawg.x509.signature.mismatch`) |
| `x509-es256-payload.png` | P-256, ES256, the role changed after signing | `Valid` (`cawg.x509.signature.mismatch`, `.credential.untrusted`) | `Valid` (`cawg.x509.signature.mismatch`) |

| `x509-email.png` | P-256, EKU emailProtection | `Valid` (`cawg.x509.credential.untrusted`) | `Valid` (the same, also with `x509-cawg-email`) |
| `x509-no-aki.png` | P-256, no AuthorityKeyIdentifier | `Valid` (`.credential.untrusted`, `.credential.invalid`) | `Valid` (the same) |
| `x509-expired.png` | P-256, valid 2020-01-01 to 2021-01-01 | `Valid` (`.signature.outside_validity`, `.credential.untrusted`) | `Valid` (`.signature.outside_validity`) |
| `x509-es256-pixel.png` | `x509-es256.png`, one pixel byte changed | `Invalid` (`assertion.dataHash.mismatch`) | `Invalid` |
| `x509-smime.png` | P-256, EKU emailProtection, policy Sponsor-validated Multipurpose (2.23.140.1.5.3.2) | `Valid` (`cawg.x509.credential.untrusted`) | `Trusted` (the interim model, CAWG 1.4 §8.2.4.1; step 647) |
| `x509-tst.png` | P-256, ES256, a sound `sigTst2` from a throw-away TSA (step 648) | `Valid` (`.time_stamp.untrusted`) | `Trusted` (`.time_stamp.untrusted`); with `x509-cawg-tsa` `Trusted` (`.time_stamp.trusted`, `.validated`) |
| `x509-tst-short.png` | P-256, a certificate that ended two minutes after signing, a sound `sigTst2` from inside that time | `Valid` (`.signature.outside_validity`, `.time_stamp.untrusted`) | `Valid` (the same); with `x509-cawg-tsa` `Trusted` |
| `x509-tst-two.png` | `x509-tst.png`'s identity with two tokens in `sigTst2` | `Valid` (`.time_stamp.malformed`) | `Trusted` (`.time_stamp.malformed`), also with `x509-cawg-tsa` |
| `x509-tst-imprint.png` | one token over other bytes than the signature | `Valid` (`.time_stamp.mismatch`) | `Trusted` (`.time_stamp.mismatch`), also with `x509-cawg-tsa` |
| `x509-tst-v1.png` | the sound token under the v1 header `sigTst` | `Valid` (`.time_stamp.malformed`) | `Trusted` (`.time_stamp.malformed`), also with `x509-cawg-tsa` |
| `x509-ocsp-good.png` | `x509-tst.png`'s identity and token, a stapled OCSP response: good (step 649) | `Valid` | `Trusted`, also with `x509-cawg-tsa` |
| `x509-ocsp-revoked.png` | the same, revoked (keyCompromise) a second before the time stamp | `Valid` | `Trusted`, also with `x509-cawg-tsa` |
| `x509-ocsp-unknown.png` | the same, unknown (the responder's index lacks the serial) | `Valid` | `Trusted`, also with `x509-cawg-tsa` |
| `x509-ocsp-later.png` | the same, revoked a day after the time stamp | `Valid` | `Trusted`, also with `x509-cawg-tsa` |
| `x509-ocsp-removed.png` | the same, revoked with the reason removeFromCRL | `Valid` | `Trusted`, also with `x509-cawg-tsa` |
| `x509-ocsp-nostamp.png` | `x509-es256.png`'s identity, a stapled good response, no time stamp | `Valid` | `Trusted` |
| `x509-ocsp-revoked-nostamp.png` | the same, revoked | `Valid` | `Trusted` |
| `x509-ocsp-ca.png` | the same, a stapled response revoking the intermediate (from the root); here `Invalid` with `x509-cawg` (`cawg.identity.credential_revoked`, step 679) | `Valid` | `Trusted` |
| `x509-ingredient.png` | `x509-es256.png` as the `parentOf` ingredient of a plain manifest: the identity in an ingredient manifest (step 667) | `Valid` | `Trusted` |
| `x509-ingredient-failed-signature.png` | the same, the ingredient's claim signature broken; `c2patool` records that failure in the ingredient assertion, so it is acknowledged | `Valid` | `Trusted` |
| `x509-ingredient-changed-reference.png` | the same, the hash inside the ingredient's `c2pa.hash.data` changed, an assertion the identity references | `Valid` | `Trusted` |
| `x509-ingredient-stamped.png` | `x509-tst-short.png`'s actor (ended two minutes after signing) in a `parentOf` ingredient, a token from the throw-away TSA for that manifest in the active manifest's `c2pa.time-stamp` assertion (step 668) | `Valid` | `Valid`; `Trusted` with `x509-cawg-tsa` (`cawg.x509.time_stamp.trusted`) |
| `x509-ingredient-unstamped.png` | the same without the assertion, the control | `Valid` | `Valid` (`cawg.x509.signature.outside_validity`) |
| `x509-smime-mailbox.png` | P-256, EKU emailProtection, policy Mailbox-validated Multipurpose (2.23.140.1.5.1.2) | `Valid` (`cawg.x509.credential.untrusted`) | `Valid` (the same: not one of the six policies) |

`ca-chain/` (step 696, SPEC-096 amendment 18) holds the parts of an identity,
not a file: `bin/make-x509-ca-chain.php` makes a throw-away hierarchy of its
own (named actor ← intermediate ← root, P-256), signs the `signer_payload` of
`x509-es256.png` (`payload.cbor`) as a detached COSE_Sign1 with the x5chain
`[actor, intermediate, root]` (`identity-3.cose`) and `[actor, intermediate]`
(`identity-2.cose`) in the protected header, and has the root's responder
answer about the intermediate: revoked (keyCompromise, `ca-revoked.der`) and
good (`ca-good.der`); `root.pem` is that root. Then the keys are deleted. The
unprotected header is empty, so a test staples a response there itself.
With the response revoking the intermediate, `identity-3.cose` is rejected
without any trust anchor (`cawg.identity.credential_revoked`); with the root
left out, `identity-2.cose` is not, and says the intermediate's revocation
is not established.

`x509-crossed.settings.json` has both roots as legacy `trust_anchors` and no
`"cawg"` entry: `c2patool` does not take a C2PA anchor for the identity
either (`Valid`, `credential.untrusted`). `x509-cawg-email.settings.json`
gives the `"cawg"` entry `trust_config` emailProtection, which `c2patool`
does not apply to the identity (step 646). `x509-cawg-tsa.settings.json` is
`x509-cawg` with `x509-tsa-root.pem` as a `"tsa"` entry (step 648).

`c2patool` 0.29.1 writes no time stamp into the identity (its CAWG signer
drops `tsa_url`), so the five `x509-tst*` files get theirs afterwards: a
token from a throw-away TSA (`openssl ts -reply`, P-256, EKU timeStamping,
short names so that it fits) over the identity's signature, in its
unprotected header. The room comes from `pad1` and then from the `pad` of
the claim signature's unprotected header, so the manifest store keeps its
length and the hard binding, the identity's references and its signature
stay as they were; the boxes' lengths and the identity's hash in the claim
are made right and the claim is signed again. `c2patool` validates each
token as the table says.

The eight `x509-ocsp*` files staple OCSP responses (`openssl ocsp`, signed
by the issuer itself, without certificates, valid for ten years) in the
identity's unprotected `rVals` header (`{"ocspVals": [bstr]}`), put in the
same way, beside `x509-tst.png`'s token where the table says so.
`c2patool` 0.29.1 checks no revocation of the identity: every one of them
is `Trusted` under `x509-cawg`, the revoked ones included, and no
`cawg.x509.ocsp.*` code is given. `x509-ocsp-good.der` is the good response
alone, which a test offers as a certificate-status assertion's. `c2patool` gives
`cawg.identity.well-formed` beside every identity failure above.

The two altered files (step 645) are `x509-es256.png` altered afterwards at the same
length: the assertion's hash recomputed in the claim, the claim signed again
with the C2PA signer's key, the caBX CRC recomputed, so only the identity is
wrong.

`x509-none.settings.json` anchors the C2PA root only;
`x509-cawg.settings.json` adds a `"cawg"` entry with the CAWG root. Under
either, `c2patool` gives `cawg.identity.well-formed` and never
`cawg.identity.trusted`. The certificates' validity starts on the day the
files were made, so a validation time before that makes every file
`Invalid`. The answers are in `../c2patool/x509/`.
