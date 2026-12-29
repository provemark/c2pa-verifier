# Step 702: what the third review found and this work does not build

**Date:** 2026-12-29. Docs only. **Found by:** the third review of the CAWG
work, and while building steps 695 and 696.

These points are recorded as open questions, each for Maurice van Loon to
decide. None is a wrong `Valid` or `Trusted`: the first three can make a
file `Invalid` that the specification would let pass, and the last two leave
a revoked CA of a C2PA signer unread.

## In SPEC-095 (the ICA credential)

5. **`provider.name` as a language map.** CAWG 1.4 §8.1.2.5: it "MUST be a
   natural language string", which the glossary defines as one string or a
   map of language-tagged strings (VC §10.1). Only a non-empty string is
   taken; a map is `cawg.ica.verified_identities.invalid`. c2pa-rs takes a
   plain string only too (`NonEmptyString`), an absent case rather than a
   choice.
6. **A data model 1.1 credential's dates without a time zone.**
   `issuanceDate` and `expirationDate` are XML Schema dateTime values,
   where the time zone is optional. They are read as RFC 3339 here, which
   requires it, so such a date is `valid_from.invalid` or
   `valid_until.invalid`.
7. **The spec's own `uri` example.** §8.1.2.5.2 shows a `cawg.web_site`
   identity with `"uri": "named-actor-site.example"`, which is no URI. The
   text ("a valid URI") supports refusing it, as this verifier does; a
   writer who copies the example gets `verified_identities.invalid`.

## In SPEC-066 (revocation beyond the staple)

3. **A C2PA signer's CA without a trust anchor.** Step 696 reads an
   untrusted X.509 identity's CAs against the responses (CAWG 1.4
   §8.2.2.3). An untrusted claim signer's CAs are not read: the walk checks
   a CA only on the way to an anchor. Agreed with Maurice on 2026-12-29 as a
   later step of its own.
4. **A C2PA signer's CA walk gets no certificate-status responses.** The
   claim signer's walk is offered the signature's own `rVals` only
   (`ChainCheck::check`), not the responses of the store's
   certificate-status assertions that the leaf is read against (C2PA 2.4
   §15.9). An X.509 identity's CA walk gets them (SPEC-096 amendment 13).

## Note 694 corrected

Note 694 said that when a leaf breaks the certificate profile "no
signature is checked under it". The identity's signature is still checked
under that leaf, and `cawg.x509.signature.validated` is given. What is not
judged is the trust of the chain. Only an unreadable certificate stops the
signature check. The note now says so.
