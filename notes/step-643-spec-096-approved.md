# Step 643 — SPEC-096 approved

Date: 2026-12-24. A spec only: no code, no verdict changes.

Maurice approved SPEC-096 (the `cawg.x509.cose` identity, CAWG Identity
Assertion 1.4 §8.2) and decided its seven open questions, each as proposed:

1. A certificate without a chain to a `"cawg"` anchor: reported as
   `cawg.x509.credential.untrusted`, and a file that would be `Trusted` is
   `Valid`, as for an unlisted ICA issuer and an untrusted C2PA signer.
2. No `cawg.x509.credential.invalid` (a `c2pa-rs` code CAWG does not define);
   a profile violation is `credential.untrusted`.
3. Revocation from stapled and store OCSP responses only; none found is
   `cawg.x509.ocsp.skipped`.
4. The interim S/MIME model as 1.4 writes it, to 31 December 2027
   23:59:59 UTC.
5. A failure of the assertion makes the file `Invalid`, as for the ICA.
   `c2patool` 0.29.1 keeps these files `Valid` (measured in step 642); no
   reason for that was found in `c2pa-rs`, so this is a deliberate deviation,
   to be recorded in `docs/comparison.md`.
6. The signature checked over the bytes of `signer_payload` as the file holds
   them; bytes that are not core deterministic CBOR are refused.
7. Never `cawg.identity.well-formed` beside a failure of the assertion.

Questions 1 and 5 were decided before step 642 was pushed; the rest with the
approval. The build follows the spec's order of seven steps, each with its
own explanation first.
