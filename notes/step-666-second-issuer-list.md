# Step 666: the second issuer list of CAWG §8.1.5.1

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 22. **Docs only.**

## The question

CAWG 1.4 §8.1.5.1 has a validator keep two lists for the issuers of
identity claims aggregation credentials:

1. the direct issuers, aggregators the validator trusts;
2. trust anchors, the issuers of aggregators' credentials.

§8.1.5.2.3 then asks that the issuer's DID "is present or can be traced
to" that preconfigured list. If it is not, the validator issues
`cawg.ica.untrusted_issuer`.

Step 627 (SPEC-095 amendment 4) built the first list: the
`trusted_ica_issuers` of a `"cawg"` trust entry. The question was whether
it covers the second one too. It does not; SPEC-095 lists the second as
out of scope.

## Why it is not built

CAWG 1.4 defines no way to trace a DID to an anchor:

- no member of the credential carries the aggregator's own credential;
- a DID has no chain, as a certificate has;
- §8.1.5.1 itself notes that the working group has given no guidance on
  which aggregators to trust.

`c2pa-rs` 0.92.1 keeps the first list only: `check_issuer_trust` compares
the issuer with `trusted_ica_issuers` and nothing else.

Leaving the second list out makes fewer issuers trusted, never more. An
issuer that is not on the first list gets `untrusted_issuer`, a failure
that keeps the state at `Valid` at most. When CAWG defines a mechanism, it
gets its own spec.

## Noted for the CAWG review

`c2pa-rs` strips a `#fragment` from the issuer before it compares. Here an
issuer with a fragment is not a DID, since DID syntax has no `#`, and gets
`cawg.ica.invalid_issuer`. That reading is stricter, and it follows the
letter. No file in the corpus has such an issuer. Nothing is changed in
this step.
