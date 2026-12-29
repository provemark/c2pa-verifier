# Step 685: the identity's x5chain in the protected header

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 14. **Found by:** the
second review after step 681 (W4).

## The fault

A COSE signature has two headers. The protected one is covered by the
signature; the unprotected one is not. C2PA 2.x puts the certificate chain
in the protected header, so that the signature also says which certificate
signed (C2PA 2.4 §13.2). SPEC-047 refuses a v2 claim whose chain is
unprotected.

CAWG 1.4 §8.2.1 has an X.509 identity signed the same way. But the
identity's COSE was read without SPEC-047's check, so a chain under the text
key `"x5chain"` in the unprotected header was taken and judged, up to
`cawg.x509.credential.trusted`. (Label 33 in the unprotected header was
already never read.) With an unprotected chain, anyone can put another
certificate for the same key beside a sound signature.

## The fix

Such a chain is now `cawg.x509.signature.mismatch`, a failure, and nothing
more is judged for it: no trust, no validity, no revocation.

`c2pa-rs` 0.92.1 reads the chain from either header
(`cert_chain_from_sign1`, read in its source, not measured), for the
identity too. That is its general reader, not a choice made for CAWG, so
this verifier follows the text.

## Measured

- Red first: the identity of `x509-es256.png` with its chain moved to
  `"x5chain"` in the unprotected header gave `cawg.x509.credential.trusted`
  beside the signature mismatch. The same move to label 33 was already
  refused.
- The corpus before and after: 3,918 and 2,612 runs a side; nothing moves.
