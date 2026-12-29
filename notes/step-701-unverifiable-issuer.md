# Step 701: a listed issuer whose key cannot be had is untrusted

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 43. **Found by:** the
third review of the CAWG work (finding C3).

## The inconsistency

CAWG 1.4 §8.1.5.2.3: "If the issuer is not verifiably trusted, the
validator MUST issue" `cawg.ica.untrusted_issuer`. Step 689 (amendment 37)
gave that code to an issuer that cannot be verified at all, listed or not:
one that is no DID, or of a DID method this verifier does not resolve.

Two more issuers cannot be verified, and they only got the code when they
were not listed:

- a `did:web` whose DID document the caller did not give
  (`cawg.ica.did_unavailable`);
- a `did:jwk` or `did:web` document that gives no usable key
  (`cawg.ica.invalid_did_document`).

## The fix

Both get `cawg.ica.untrusted_issuer` now, listed or not, after the code
that says why. The explanation of a listed one says it is listed but
cannot be verified. An issuer whose key was read but does not fit the alg,
or does not verify the signature, keeps its own codes: verification was
possible there, and failed.

The verdicts do not change, as each was already a failure.

## Measured

- Red first: 2 of the 3 new cases; the third, with the document given,
  is the guard.
- The corpus before and after, 3,927 and 2,618 runs a side: only
  `ica/ica-did-web.png` under the listed settings moves, by the one code;
  its state is `Invalid` before and after.
- `pest --parallel`: 2,509 passed, 1 skipped; PHPStan clean.
