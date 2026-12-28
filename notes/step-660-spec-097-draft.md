# Step 660: SPEC-097 drafted — who signed, in the report

**Date:** 2026-12-28. **Spec:** SPEC-097 (draft).

This verifier validates a CAWG identity assertion in full (SPEC-095,
SPEC-096), and the report says whether it holds. It does not say whose
identity it is. The assertion is rendered as any CBOR is, so the name, the
service and the role sit in the report as base64 bytes of the `signature`.

SPEC-097 proposes:

- the JSON report showing an identity as `c2patool` 0.29.1 does: the
  verifiable credential for an identity claims aggregation credential, and
  `signature_info` with `signer_payload` for an X.509 identity, a failing
  one included;
- a typed `VerificationReport::identities()` whose `state` (`Trusted`,
  `Valid`, `Invalid`) says whether the content may be shown as checked.

CAWG 1.4 does not require either. §8.1.5.4 says the validator MAY annotate
the verified identities. The spec is about use and about matching
`c2patool`'s report. That correction was made while reading for this step:
the earlier plan called it a SHOULD.

## Measured

`c2patool` 0.29.1's answers already in the repository
(`tests/Fixtures/c2patool/ica/`, `tests/Fixtures/c2patool/x509/`):

- for an ICA, `data` is the credential (`@context`, `c2paAsset`, `issuer`,
  `type`, `validFrom`, `verifiedIdentities`);
- for X.509, `data` is `signature_info` (`alg`, `cert_serial_number`,
  `common_name`, `issuer`) and `signer_payload`;
- `ica-ed25519-pixel.png`, which fails, has the same shape.

This verifier's report for `ica-ed25519.png` shows `signer_payload` and the
`signature` in base64.

No code; `php bin/spec-check.php` lists SPEC-097 as a draft.
