# Step 646 — SPEC-096, the X.509 identity: trust, validity and the outcome

Date: 2026-12-24. The third of SPEC-096's seven build steps (AC1, AC2, AC5,
AC10; decisions 1, 2, 5, 7). The first that moves verdicts.

## What

`Cawg\X509IdentityCheck` now goes on from the signature (step 645):

- **Trust** (CAWG Identity Assertion 1.4 §8.2.2.1, §8.2.4). The named actor's
  certificate must follow the C2PA certificate profile (SPEC-015,
  `checkLeaf`) with the EKU id-kp-documentSigning as the only accepted EKU,
  and its chain must reach an anchor of a `"cawg"` trust entry, walked by
  SPEC-014's `walk()` over those anchors alone (their dates kept, SPEC-079).
  A C2PA anchor never counts. A `"cawg"` entry's `trust_config` does not
  widen the EKU, as `c2patool` 0.29.1 (measured). Result:
  `cawg.x509.credential.trusted`, else `cawg.x509.credential.untrusted`, the
  reason named; a profile fault is `untrusted` too (decision 2).
- **The verdict.** `cawg.x509.credential.untrusted` is a failure that keeps
  the state at `Valid`, as `signingCredential.untrusted` and
  `cawg.ica.untrusted_issuer` do (decision 1; §8.2.2.1: it "does not, on its
  own, reject the identity assertion"). `ValidationResult` now names the
  three in one list.
- **Validity** (§8.2.2.2, §8.2.2.4). Every certificate of the `x5chain` must
  be valid at the active manifest's trusted time stamp, else at the
  validation time: `cawg.x509.signature.outside_validity`, a failure;
  without a trusted time stamp, `cawg.x509.signature.inside_validity`.
- **The outcome** (§7.2, §9.3.1). `cawg.identity.trusted` with a trusted
  credential, `cawg.identity.well-formed` without; neither beside a failure
  of the identity (its envelope, its signature, its validity; decision 7)
  nor when the C2PA validation failed (§9.4.6).
- **The refusal is lifted** for an X.509 identity, except one whose COSE
  carries a time stamp (`sigTst2`, or the v1 `sigTst`) or revocation values
  (`rVals`) of its own, which steps to come will check; a reference into
  another manifest stays refused as for the ICA.

## Measured

- `c2patool` 0.29.1 on four new run-time files and two new settings:
  `x509-email.png` (EKU emailProtection) untrusted even with a `"cawg"`
  entry's `trust_config` emailProtection; `x509-no-aki.png`
  `credential.untrusted` and `credential.invalid`; `x509-expired.png`
  `signature.outside_validity`; with both roots as legacy anchors and no
  `"cawg"` entry, `credential.untrusted`. Each `Valid`, each with
  `cawg.identity.well-formed`. `c2patool` signs with such certificates
  without a word.
- This verifier: the three sound files `Trusted` under the `"cawg"` anchor,
  `Valid` without it or with the crossed settings; `x509-email.png` and
  `x509-no-aki.png` `Valid`, well-formed, untrusted; `x509-expired.png`
  `Invalid`, no outcome; `x509-es256-pixel.png` `Invalid`, the credential
  read and no outcome.
- Red first: 24 of 26 failed (two guards passed, no outcome having been
  given yet); green after.
- Six mutations, each caught: the C2PA anchors used for the identity;
  `credential.untrusted` rejecting; §9.4.6 dropped; `trust_config` widening
  the EKU; the validity check dropped; the envelope gate dropped.
- Older tests that pinned the refusal moved with it: `VerifierTest` AC12
  (`C_with_CAWG_data` `Valid` now, as `c2patool`), the crJSON comparison
  (failure codes equal to `c2patool`'s in 49 of 59 files, was 48; the one
  more is `C_with_CAWG_data.jpg`, found by comparing the lists before and
  after), `IdentityEnvelopeTest` (no refusal beside the envelope codes),
  `IdentityRefusalTest` (`cawg.x509.cose` no longer among the refused),
  `X509FixturesTest`.
- Corpus, before and after (step 645's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON, validation time
  2026-12-20T12:00:00Z): 9,034 runs a side, no exception or exit 2.
  Seventeen files differ, two in their state, both `Invalid` → `Valid` as
  `c2patool` 0.29.1 says: `c2pa-rs/C_with_CAWG_data.jpg` and
  `validation_method/extra_field.jpg`. The other fifteen are the X.509 files
  that keep their state and gain codes: `c2pa-rs`'s with an identity fault,
  and the run-time files, whose throw-away certificates start on the day they
  were made (2026-12-24), so that at the run's fixed clock every one is
  `Invalid`; at today's time the tests give them `Trusted` or `Valid` as
  above.
- `composer check`: 2,202 passed, 1 skipped.
