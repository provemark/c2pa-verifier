# Step 682: a revoked CA from a certificate-status assertion

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 13. **Found by:** the
second review after step 681 (W1), by two of the three reviewers.

## The fault

An OCSP response can reach an X.509 identity two ways: stapled in its own
`rVals` header, or held by a `c2pa.certificate-status` assertion of the
store (C2PA 2.4 §18.19). For the leaf both were read. For a CA of the chain
only `rVals` was read, so a response revoking the intermediate that sat in
an assertion was reported as "answers about no certificate in this
chain", and the identity stayed `cawg.identity.trusted`.

CAWG 1.4 §8.2.2.3 asks the validator to use the relevant responses of the
manifest for every CA of the chain; §8.2.2.3.1 names the certificate-status
assertions.

## The fix

The CA walk is also offered the store's certificate-status responses. A
revoked CA then rejects the identity as one in `rVals` does since step 679:
`cawg.x509.credential.untrusted`, now naming the assertion that holds the
response, and `cawg.identity.credential_revoked`; the file is `Invalid`.

The claim signer's own CA check still reads `rVals` only (SPEC-066);
that is outside CAWG and unchanged.

## Measured

- Red first: the new test (the response revoking the intermediate, taken
  from `x509-ocsp-ca.png`, given as a certificate-status response to the
  identity of `x509-ocsp-nostamp.png`) failed on the old code.
- The corpus before and after: 3,915 and 2,610 runs a side; nothing moves,
  as no file holds such a response.
