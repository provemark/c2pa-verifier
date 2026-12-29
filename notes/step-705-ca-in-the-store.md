# Step 705: a claim signer's CA against the store's certificate-status responses

**Date:** 2026-12-29. **Spec:** SPEC-066 amendment 5 (open question 4);
open question 3 decided. **Decided by:** Maurice van Loon, 2026-12-29.

## The gap

C2PA 2.4 §15.9 is about "the signer's certificate and all CA certificates
that are part of the trust chain". When later claim generators add
certificate-status assertions, "the validator shall use those OCSP
response(s)". A CA found revoked rejects the claim signature with
`signingCredential.untrusted`.

SPEC-066 read the store's certificate-status responses for the signer's
own certificate. The walk that checks the signer's CAs was handed the
signature's own stapled `rVals` only. So a CA revoked by a response in a
certificate-status assertion kept the signer `Trusted`. An X.509 identity's
CA walk already got the store's responses (SPEC-096 amendment 13).

## What changes

Every claim signer's walk now offers each CA of its path the store's
responses, after its own `rVals`. That covers the active manifest's signer,
every ingredient manifest's signer, and the second walk of a signer whose
only EKU is Time Stamping. The rules are those of SPEC-066 scope A: a
verified `revoked` (not `removeFromCRL`) at the judged time leaves the path
without an anchor, and the explanation names the CA and the assertion.

What the responses say about a path is kept once per path above the leaf,
and per time, for all signers of a store (the `OcspMemo` of amendment 4).
Signers under the same CAs share one reading.

## Open question 3: not built

An untrusted signer's CAs are still not read. §15.9 rejects a revoked CA
with `signingCredential.untrusted`, the code such a signer already has, so
the verdict would not change. Without an anchor the CA's issuer is often
not in the `x5chain` either, so no response could be verified. For an X.509
identity it does matter (step 696): there CAWG 1.4 §8.2.2.3 says
"rejected".

## Measured

| probe | `c2patool` 0.29.1 | here, before | here, after |
|---|---|---|---|
| `ca-store-parent` | `Trusted` | `Trusted` | `Trusted` |
| `ca-store-revoked` | `Trusted` | `Trusted` | `Valid` (U and P `signingCredential.untrusted`) |
| `ca-store-good` | `Trusted` | `Trusted` | `Trusted` |
| `ca-store-own` | `Trusted` | `Trusted` | `Valid` (U `signingCredential.untrusted`) |

- The probes are `bin/make-revocation-ca-store-variants.php`'s, made with
  `c2patool` 0.29.1; the keys were deleted after the run.
- Red first: 2 of the 7 cases. Green after.
- Cost: a file with 1,300 signers and 38,000 responses took 1.32 s before
  and 1.29 s after.
- The corpus before and after: 3,939 and 2,626 runs a side; nothing moves.
  Its settings do not anchor the probes' root, so the probes move only
  under their own settings, which the test reads.
- `pest --parallel`: 2,560 passed, 1 skipped; PHPStan clean.
- `c2patool` says `Trusted` on every probe: c2pa-rs uses certificate-status
  assertions only with `builder.certificate_status_should_override`, off by
  default. This verifier follows §15.9, as SPEC-066 already did for the
  signer's own certificate.
