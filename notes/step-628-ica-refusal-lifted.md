# Step 628 — The refusal is lifted where the credential is validated (SPEC-095 amendment 5)

2026-12-20.

## What it is

Since step 39 every file with a CAWG identity assertion was `Invalid` with a
`general.error` on that assertion: the credential inside it was not
validated, and the verifier would not call trusted what it had not looked
at. Steps 625–627 validate one kind of credential, the identity claims
aggregation credential (`sig_type` `cawg.identity_claims_aggregation`),
against CAWG Identity Assertion 1.2 §8.1.5: its COSE_Sign1, the verifiable
credential, the issuer's key and signature, the issuer's trust, the validity
range, the binding and the identities. Their codes stood beside the
refusal, so they changed nothing.

This step lifts the refusal for that credential. The verdict is then what
the checks find: a failure makes the file `Invalid`, an untrusted issuer
keeps it at most `Valid` (step 627), and a credential without a failure gets
`cawg.ica.credential_valid` (§8.1.5.5).

## What stays refused

Fail closed: the refusal stays, with its reason named in the explanation,
for everything this verifier does not validate yet:

- an envelope that does not parse as the map of §5.2: its `sig_type` is not
  known, so it may hold a credential that is not checked here;
- any `sig_type` other than `cawg.identity_claims_aggregation`, `cawg.x509.cose`
  (§8.2) included;
- `expected_partial_claim`, `expected_claim_generator` or
  `expected_countersigners` in the `signer_payload`: §7.1.1–§7.1.3 say each
  MUST be validated, and nothing here reads them;
- a reference to another identity assertion, or to an assertion in another
  manifest (§5.1.1 allows both). The envelope check looks in the
  assertion's own claim only, as `c2pa-rs` does, so it cannot tell a right
  reference there from a wrong one;
- a `sigTst2` in the credential's COSE header (§8.1.5.2.5) or a
  `credentialStatus` (§8.1.5.2.7).

A COSE_Sign1 or credential that does not parse is no reason to refuse: the
check stops there with its own failure, which is a complete answer.

## What changed

- `src/Cawg/IdentityRefusal.php` decides, per identity assertion, whether
  the refusal stays and why.
- `IcaCredentialCheck::unvalidated()` names a `sigTst2` or a
  `credentialStatus`; the same rule withholds `credential_valid`.
- `Verifier` adds the `general.error` only when there is a reason, and the
  reason is in the explanation.
- The writers-corpus rule (SPEC-013 AC13) and the multi-manifest rule
  (SPEC-021 AC3) accept the file's own `cawg.ica.*` failures where
  `c2patool` has none, as this verifier being stricter by name (SPEC-095
  amendment 2). SPEC-013 amendment 29.

## Measured

- `tests/Unit/Cawg/IdentityRefusalTest.php` (34 cases): all red before,
  green after.
- Thirteen mutations of the new rule, all caught.
- The corpus before (step 627) and after, with no settings and with
  `tests/Fixtures/trust/full.settings.json`, one validation time for both:
  2,124 runs a side, **no state moved**. 22 files lose the `general.error`
  and nothing else: the 20 ICA images of `c2pa-rs` (`success` and the
  failure cases), `ims_multiple_manifests`, `adobe_connected_identities`
  and `writers/c2pa-rs-cawg_ica`. Each stays `Invalid` on its own
  `cawg.ica.*` failures. The three images with a `sigTst2`, the
  `cawg.x509.cose` images, `invalid_sig_type` and the `tests/Fixtures/cawg/`
  variants keep the refusal.
- `composer check`: exit 0, 2,051 passed, 1 skipped.

## Reasoned

No file in the corpus reaches `credential_valid`, because every ICA image
there has a failure under a strict reading (the `c2pa-rs` writer puts the
hash in `c2paAsset` as byte values, not base64 text; step 625). A file that
does reach it needs to be signed at run time (SPEC-095 AC1, AC3), which is a
later step.
