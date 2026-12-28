# Step 662: an X.509 identity in the JSON report

**Date:** 2026-12-28. **Spec:** SPEC-097 AC2, AC3, AC4 for `cawg.x509.cose`;
amendment 2.

## What this step does

The JSON report rendered a `cawg.x509.cose` identity assertion as raw CBOR:
`signer_payload`, the COSE signature in base64, and two pads of zeros. Now
its `data` holds two members:

- `signature_info`: the identity's own leaf certificate, named as
  `signature_info` names the claim signer's (`alg`, `issuer` as the
  certificate's O, `common_name`, `cert_serial_number` in decimal);
- `signer_payload`, as it was rendered before.

That is what `c2patool` 0.29.1 shows. The certificate is the named actor's,
not the claim signer's; a test pins that the two differ in the same file.

The code that builds `signature_info` moved from `Verifier` into an internal
class `SignatureInfo`, used for both. The claim signer's `signature_info`
comes out byte for byte as before, as the corpus run shows.

## A failing identity (amendment 2)

AC3 asks that a failing identity be shown too, its failure in the codes
beside it, and said "as in `c2patool`". Measured, `c2patool` shows an X.509
identity raw when the identity's own signature fails: a bit of the signature
flipped (`x509-es256-signature.png`), or `signer_payload` changed after
signing (`x509-es256-payload.png`). It shows it when only the content
changed (`x509-es256-pixel.png`). We show it in all three; whether the
signature holds is in `cawg.x509.signature.mismatch`. Amendment 2 records
this as a fact; the behaviour is AC3's.

What cannot be read keeps the old rendering: another `sig_type`, a signature
that is not a COSE_Sign1, no `x5chain`, or a leaf that is not a certificate.

## Measured

- Red first: 11 new tests failed before the code.
- Four mutations: the identity left raw (7 tests fail), the members in the
  other order (5), never shown (7), and any `sig_type` accepted. The last
  survived until a test was added with a sound X.509 signature under the ICA
  `sig_type`; it is caught now.
- The JSON report before and after over the corpus (the tree of step 661,
  the same fixtures, clock 2026-12-20T12:00:00Z) found a bug in this step's
  first version. A variable was reused, so in 41 files the whole manifest
  was replaced by the identity's data. A test now pins that only the
  identity's `data` changes; after the fix, with every identity's `data`
  blanked, all 1,294 files are byte-identical, and the identity `data`
  changed in 32 (the X.509 files).
- `composer check`: 2,355 passed, 1 skipped. The contract is unchanged.
