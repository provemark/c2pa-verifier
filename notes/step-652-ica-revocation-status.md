# Step 652: the revocation status of CAWG's identity claims aggregation credential

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 14, AC17 (AC8 changed).

## What this step does

An identity claims aggregation credential (ICA) is a statement by an
identity service about who made the content. The service can revoke it
later. The credential then names a status list in a `credentialStatus`
field: a list on the web, one bit per credential the service issued, the
bit set when it is revoked. CAWG Identity Assertion 1.4 §8.1.5.2.7 asks the
validator to inspect that field and to check each entry whose
`statusPurpose` is `revocation` by the procedure of its `type`. The type
1.4 recommends is the W3C `BitstringStatusListEntry`.

Until now this verifier refused any ICA with a `credentialStatus`
(`general.error`). This verifier fetches nothing, and there is no way yet to
give it a status list, so the check can never be completed. Now the field
is read, and the codes of §8.1.5.2.7 for a check that cannot be completed
are given:

- An entry for `revocation` of type `BitstringStatusListEntry`: the list is
  supported but not reached, so `cawg.ica.revocation.unavailable`.
- An entry for `revocation` of any other type: `cawg.ica.revocation.unsupported`.
- A `credentialStatus` with no entry whose `statusPurpose` is exactly
  `revocation`, or one that is not a JSON object or a non-empty list of
  objects (VC data model 2.0 §4.10): it holds no revocation list that can be
  checked, so also `unsupported`.

Both codes are failures in §8.1.5.6. The file is then `Invalid` and
`cawg.ica.credential_valid` is not given. That is the fail-closed reading: a
credential that may have been revoked is never reported as passing.
Validation goes on after the code ("MAY continue"), so other failures in
the same credential are still reported.

With this step nothing in an ICA credential is refused any more, so
`IcaCredentialCheck::unvalidated()` is gone. What still keeps the refusal is
outside the credential: an envelope that does not parse, an unknown
`sig_type`, and references to other identity assertions or other
manifests (§5.1.1).

The codes `cawg.ica.credential.not_revoked` and `cawg.ica.credential.revoked`
are not added here. They can only be given once a status list can be read,
which is the next step: the caller hands the list in, as with `did:web`
documents (step 631) and OCSP responses (ADR-0007).

## Why it matters

Without this step a file with a revocable identity could not be judged at
all. Lifting the refusal without the check would have been worse: a revoked
identity would have passed.

## Measured

- `c2patool` 0.29.1 on the two new run-time files (`bin/make-ica-variants.php`,
  `tests/Fixtures/ica/ica-status.png` with a `BitstringStatusListEntry`,
  `ica-status-other.png` with a `StatusList2021Entry`), under all three
  settings: `Trusted` with `cawg.ica.credential_valid`. It ignores the
  `credentialStatus` entirely. Here both are `Invalid`, with `unavailable`
  and `unsupported`. The status list URL is at `example.org` (RFC 2606) and
  is fetched by neither.
- Red before green: 11 tests failed before the code (the nine of
  `tests/Unit/Cawg/IcaRevocationTest.php`, and one each in
  `IdentityRefusalTest.php` and `IcaTrustTest.php`).
- Six mutations of `IcaCredentialCheck::revocation()` and its call. Five
  were caught at once. The sixth (an empty list treated as a list of
  objects) gives the same code with another explanation. The test now
  checks the explanation too and catches it.
- Corpus before and after (the tree of step 651 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,186 runs a side, no state moves.
  Only the two new files differ in text. At that clock both are `Invalid` on
  both sides, because their certificates start on 2026-12-28. At a 2030
  clock under `ica-listed` they go from `general.error` to
  `revocation.unsupported` and `.unavailable`, and no other ICA file moves.
- All ICA fixtures and `c2patool` answers were regenerated (new throw-away
  keys). The 36 earlier answers keep the same state and the same `cawg.*`
  codes.
- `composer check`: 2,256 passed, 1 skipped; the contract has 273 symbols.

## Reasoned

- From `c2pa-rs` 0.92.1 (`identity/claim_aggregation/ica_signature_verifier.rs`):
  "TO DO (CAI-7993): CAWG SDK should check ICA issuer revocation status." It
  makes no check, so this is an absent check, not a deliberate choice, and
  the text of 1.4 is followed. The difference is in `docs/comparison.md`.
- A `credentialStatus` holding only, say, a `suspension` entry is read as
  "does not contain a revocation list supported by the validator". 1.4
  defines no other purpose, and treating it as no status at all would let a
  credential pass whose status was never checked.
