# Step 644 — SPEC-096, the X.509 identity: its status codes and its run-time files

Date: 2026-12-24. The first of SPEC-096's seven build steps. No verdict
changes: an identity assertion signed with an X.509 certificate is still
refused (`general.error`, SPEC-095 AC8).

## What

1. **The status codes.** `StatusCode` gains the twenty codes SPEC-096 will
   issue, each with the value and kind of CAWG Identity Assertion 1.4:
   - §7.2: `cawg.identity.trusted` and `.well-formed` (successes),
     `cawg.identity.credential_revoked` (a failure);
   - §8.2.2.4: seventeen `cawg.x509.*` codes; the successes are
     `credential.trusted`, `signature.validated`, `signature.inside_validity`,
     `time_stamp.trusted`, `time_stamp.validated` and `ocsp.not_revoked`; the
     five other `time_stamp.*` codes and `ocsp.skipped` and `ocsp.unknown` are
     informational, as 1.4 names them; the rest are failures.

   Left out on purpose: `cawg.x509.time_of_signing.*` (the `iat` header, a
   MAY, outside SPEC-096), `cawg.x509.ocsp.inaccessible` (this verifier never
   queries a responder) and `cawg.x509.credential.invalid`, which `c2pa-rs`
   issues but CAWG does not define (SPEC-096 decision 2). The contract grows
   by 20 symbols, to 269.

2. **Files made at run time.** `bin/make-x509-identity-variants.php` has
   `c2patool` 0.29.1 write the identity assertion itself: its settings take a
   `cawg_x509_signer` beside the `signer` (`c2pa` 0.92.1
   `settings/signer.rs`). Two throw-away hierarchies, so that a check which
   took the C2PA anchors for the CAWG ones would show: the claim signer's
   (EKU emailProtection) and the named actor's (EKU documentSigning). Three
   files: a PNG and a JPEG signed with ES256, a PNG with Ed25519. Two
   settings: the C2PA root only, and the same with a `"cawg"` entry holding
   the CAWG root. The keys are deleted when the script ends.

## Why first

The six steps that follow each need a file that is sound and a file with
exactly one fault; the `c2pa-rs` images carry no anchor, so without these
files the path to `cawg.x509.credential.trusted` could never be seen red.

## Measured

- `c2patool` 0.29.1 on the three files: `Trusted` under the `"cawg"` anchor
  (`cawg.x509.signature.validated`, `cawg.x509.credential.trusted`,
  `cawg.identity.well-formed`), `Valid` without it (the same with
  `cawg.x509.credential.untrusted` for `.trusted`). So `c2patool` keeps a
  file at `Valid` for an untrusted X.509 identity, as SPEC-096 decision 1
  does, and never issues `cawg.identity.trusted`, not even under the anchor,
  where CAWG 1.4 §7.2 and §9.3.1 name it. That difference is for the trust
  step (step 3 of SPEC-096) and `docs/comparison.md`.
- This verifier on the three files, under both settings: `Invalid`, the
  refusal naming `cawg.x509.cose`, no `cawg.x509.*` code.
- Red first: the code test (21 of 22 failed; the one that passed asserts that
  three codes are absent) and the file test (11 of 11 failed, no files);
  green after.
- No local path in the files or in `c2patool`'s answers.
- Five existing tests pin every code's kind or count (`ApiSurfaceTest` 249
  → 269, `CertificateProfileCheckTest` 103 → 123, and the kind loops of
  `DataHashCheckTest`, `HashedUriCheckTest`, `ReportTest`, which now leave
  SPEC-096's codes to `X509StatusCodeTest`, as they leave other specs'
  codes to their own tests).
- Mutation: `cawg.x509.ocsp.skipped` taken out of the informational codes is
  caught.
- `composer check`: 2,158 passed, 1 skipped; contract 269 symbols.
