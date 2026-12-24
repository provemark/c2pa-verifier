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
| `x509-smime-mailbox.png` | P-256, EKU emailProtection, policy Mailbox-validated Multipurpose (2.23.140.1.5.1.2) | `Valid` (`cawg.x509.credential.untrusted`) | `Valid` (the same: not one of the six policies) |

`x509-crossed.settings.json` has both roots as legacy `trust_anchors` and no
`"cawg"` entry: `c2patool` does not take a C2PA anchor for the identity
either (`Valid`, `credential.untrusted`). `x509-cawg-email.settings.json`
gives the `"cawg"` entry `trust_config` emailProtection, which `c2patool`
does not apply to the identity (step 646). `c2patool` gives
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
