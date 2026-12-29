# Step 695: every certificate-status response read

**Date:** 2026-12-29. **Spec:** SPEC-066 amendment 4, SPEC-096 amendment
17. **Found by:** the third review of the CAWG work (robustness).

## The fault: a wrong `Trusted`

A store can carry OCSP responses in `c2pa.certificate-status` assertions
(C2PA 2.4 §15.9, §18.19). They are signed with their manifests, so a file
can gain such responses (whoever re-wraps it adds a manifest; an ingredient
manifest may sit anywhere in the store) but never lose them.

The verifier counted them against the bound of four that SPEC-030 sets for
the stapled `rVals` header:

- for a manifest's signer, and for an X.509 identity's leaf, only the
  first four responses of the pool were read; a revoking one from the
  fifth on was not;
- for a CA of an X.509 identity's chain (step 682), all of them were
  handed over as one stapled header, which with five or more was refused
  as a whole: no CA was checked at all.

Measured on the reviewer's probe: the response revoking the intermediate of
`x509-ocsp-ca.png`, with four responses of no use beside it, gave
`cawg.identity.trusted`; with one to four, `cawg.identity.credential_revoked`.
More evidence meant less checking.

## The fix

- Every response of the store's certificate-status assertions is read,
  after the signer's own `rVals`, by the same rules as before: a verified
  `revoked` wins and ends the reading, else the first usable one is chosen.
- The stapled `rVals` keep SPEC-030's bounds. That header is unsigned, so
  its author can always take a response out of it; a bound there loses
  nothing an attacker could not remove anyway.
- For an X.509 identity's CA the responses go to the chain walk as a list
  of their own, and the explanation names the assertion that holds the
  revoking one.

## Cost

Reading every response for every signer and identity would cost their
product. So what the store's responses say is kept once per store: per
certificate and issuer for signers (`OcspMemo`), per chain and per leaf and
issuer for identities (`X509RevocationMemo`, one `X509IdentityCheck` per
verification). A response is read once per certificate and issuer in the
process. The evidence lists the first 16 responses and the chosen one; an
explanation names the first 16 reasons and how many more.

| case | without the memo | with it |
|---|---|---|
| 1,300 X.509 identities, 38,000 responses (3.2 MB) | 6.4 s | 1.2 s (as with no responses) |
| 1,000 signers, 38,000 responses | 2.4 s per 20 | 0.13 s |

## Measured

- Red first: 9 of the 12 new cases failed (the signer, the CA and the leaf
  behind 4, 5 and 40 other responses).
- The corpus before and after: 3,924 and 2,616 runs a side; nothing moves.
- `pest --parallel`: 2,493 passed, 1 skipped.
