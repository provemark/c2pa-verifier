# Step 619 — SPEC-095 approved

*2026-12-19.*

Maurice approved SPEC-095 with its four open questions answered as proposed:

1. `cawg.ica.untrusted_issuer` is informational, as in `c2patool` 0.29.1 and as
   verifieermij.nl shows it (a warning), although CAWG 1.2 calls it a failure.
   `Trusted` therefore says the C2PA signer is trusted, not the identity.
2. A `did:web` issuer whose document is not given is `Invalid` with
   `cawg.ica.did_unavailable`. `c2patool` and verifieermij.nl fetch it; this
   verifier never uses the network.
3. The 32 CAWG identity images come from `c2pa-rs`.
4. A minor version, released only on Maurice's word.

Before deciding he asked what Dawn Technology's verifier does; the answer,
read from their public code, is in the conversation of this step and agrees
with the first answer, not with the second.
