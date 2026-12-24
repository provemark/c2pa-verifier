# Step 642 — SPEC-096, the X.509 identity, written as a draft

Date: 2026-12-24. A spec only: no code, no verdict changes.

## What and why

A CAWG identity assertion binds a named actor to assertions in a C2PA
manifest with one of two credentials. SPEC-095 validates the identity claims
aggregation credential. SPEC-096 is the other, `cawg.x509.cose`: the named
actor signs `signer_payload` with an X.509 certificate (CAWG Identity
Assertion 1.4 §8.2, pinned in step 638). Every such assertion is refused here
today, so the file is `Invalid` whatever it holds.

The draft covers the signature, trust (a `"cawg"` anchor, the
`documentSigning` EKU, and the interim S/MIME model of §8.2.4.1 to
31 December 2027), the identity's own `sigTst2` time stamp, revocation from
stapled OCSP responses only, and the outcome codes `cawg.identity.trusted`
and `.well-formed`. It proposes a build order of seven steps.

## Measured

`c2patool` 0.29.1 on `C_with_CAWG_data.jpg` and the nine images of
`tests/Fixtures/cawg-identity/validation_method/`, without trust settings
(table in the spec). Every `cawg.x509.cose` image is `Valid` there, even with
a failure of its envelope or `cawg.x509.algorithm.unsupported`, and gets
`cawg.identity.well-formed` beside an envelope failure; for an ICA failure
`c2patool` does lower the state. The same images are `Invalid` here
(`general.error`).

## Read

- CAWG 1.4 §8.2, §8.2.4 and §8.2.4.1 (the six S/MIME policies, the Mozilla
  and IPTC lists, the cut-off), §7.2 (`trusted`, `well-formed`,
  `sig_type.unknown`), §9.3.1 (trusted, well-formed, revoked).
- `c2pa-rs` 0.92.1 `identity/x509/x509_status_remap.rs`: its X.509 codes are
  the C2PA codes of its shared COSE check, remapped after the fact, citing
  CAWG 1.3; it issues `cawg.x509.credential.invalid`, which 1.3 and 1.4 do
  not define.

## Open questions for Maurice

Seven, two of them blockers: whether a certificate without trust keeps a
file at `Valid` (proposal: yes, as for an ICA issuer and a C2PA signer), and
whether a failure of the assertion makes the file `Invalid` (proposal: yes,
as for the ICA, where `c2patool` keeps `Valid`). The others: no
`credential.invalid`, stapled OCSP only, the interim model as written, the
signed bytes as they are in the file, no `well-formed` beside a failure.

Maurice took the proposals for both blockers (questions 1 and 5) the same
day; the spec stays a draft until he approves it.
