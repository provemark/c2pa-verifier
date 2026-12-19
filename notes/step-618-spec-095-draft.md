# Step 618 — SPEC-095 drafted: the identity of the publisher

*2026-12-19. A draft only: no test or code changed.*

## Why

Every file with a `cawg.identity` assertion is refused here (SPEC-013 AC12,
AC20). Media Campus Nederland and VPRO now publish such files, with an
identity claims aggregation (ICA) credential, and the sister project
`provemark/c2pa-signer` will write them (its ADR-0007). It reads back what it
signs with this verifier, so the refusal would stop it.

## Measured

`c2patool` 0.29.1 on the 32 identity images of the CAWG test set (from
`c2pa-rs`, as copied by `c2pa-ts`; one is already in this corpus as
`writers/c2pa-rs-cawg_ica.jpg`, byte for byte):

- With a `trust.anchors` entry of `trust_kind: "cawg"` whose
  `trusted_ica_issuers` lists the issuer: `cawg.ica.credential_valid`.
  Without it: `cawg.ica.untrusted_issuer`, **informational**, and the state
  stays `Trusted`.
- Every ICA failure makes the file `Invalid` with one code of its own. In
  0.28.0 (step 127) a CAWG failure never changed the state.
- Failures of `cawg.x509.cose` assertions and an unknown `sig_type` are listed
  but leave the state `Valid`.
- For `did:web` issuers `c2patool` fetched the DID documents over the network.

## Read

CAWG Identity Assertion 1.2 §5, §7 and §8.1, read in full for §8.1.4 and
§8.1.5. It calls `untrusted_issuer` a failure; `c2patool` does not. That is
open question 1 of the spec.

## For the maintainer

Two blocking questions: how to treat an unlisted issuer, and whether a
`did:web` file without its document is `Invalid` here.
