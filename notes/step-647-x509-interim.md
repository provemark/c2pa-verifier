# Step 647 — the interim S/MIME trust model for the X.509 identity (SPEC-096 build 4)

**What.** CAWG Identity Assertion 1.4 §8.2.4.1 opens the X.509 identity to
S/MIME certificates for a while. Until 31 December 2027 23:59:59 UTC, or for
an identity assertion a trusted time stamp places on or before that moment,
a certificate is trusted when it has the EKU id-kp-emailProtection
(1.3.6.1.5.5.7.3.4), one of six CA/Browser Forum S/MIME certificate policies
(organization-, sponsor- or individual-validated, multipurpose or strict:
2.23.140.1.5.{2,3,4}.{2,3}) and a chain to a trust anchor. Mailbox-validated
and legacy policies are left out on purpose. The anchors stay the caller's
`"cawg"` entries (decision 4): the Mozilla S/MIME and IPTC lists §8.2.4.1
names are to be given as such, nothing is fetched.

**How.**
- `CertificateExtensions::policiesOf()` reads the certificatePolicies
  extension (RFC 5280 §4.2.1.4). An extension that is empty, appears twice or
  does not read throws, so it can never grant trust; `c2pa-rs` 0.92.1 refuses
  the same (`crypto/cose/cawg.rs`).
- `X509IdentityCheck::trust()`: a leaf with emailProtection and without
  documentSigning is held to the interim model. When it qualifies, the C2PA
  profile and the walk to a `"cawg"` anchor are run with emailProtection as
  the EKU and `cawg.x509.credential.trusted` names the policy and the moment
  that admitted it. When it does not, the documentSigning check stands and its
  `credential.untrusted` adds why the interim model did not apply (the
  validation time and the time stamp after the cut-off, no policy, a policy
  outside the six, a broken extension). A leaf with documentSigning follows
  the normal path, also when it has emailProtection, as `c2pa-rs`.
- The times: the validation time, and the manifest's trusted time stamp
  (the one SPEC-096 already uses for validity). The identity's own `sigTst2`
  comes in build 5 (AC7) and will count here too.

**Measured.**
- `c2patool` 0.29.1, signing two new files itself
  (`tests/Fixtures/x509/x509-smime.png`, policy 2.23.140.1.5.3.2, and
  `x509-smime-mailbox.png`, policy 2.23.140.1.5.1.2) and judging them:
  the first `Trusted` with `cawg.x509.credential.trusted` under `x509-cawg`,
  the second `Valid` with `credential.untrusted` ("certificate does not
  satisfy the CAWG X.509 trust model"); both `Valid` and untrusted under
  `x509-none` and `x509-crossed`. This verifier gives the same states (at a
  validation time inside the certificates' validity).
- Red before green: `tests/Unit/Cawg/X509InterimTest.php`, 7 of 9 failed
  before the code; the 2 that passed are the guards that a C2PA anchor gives
  the interim model nothing. Green after, with `X509TrustTest` (36 passed).
- Seven mutations, all caught: the cut-off one second early, the policy
  ignored, the time stamp ignored, no time limit, a doubled extension
  accepted, an empty one accepted, the interim model never applied.
- Corpus, before and after (step 646's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON, validation time
  2026-12-20T12:00:00Z): 9,046 runs a side, no exception or exit 2. No state
  moves. Ten files differ in their report: `c2pa-rs`'s images with an X.509
  identity, whose certificates have emailProtection without a policy, now
  say why the interim model does not apply; and `x509-email.png`,
  `x509-smime.png`, `x509-smime-mailbox.png`, whose throw-away certificates
  start on the day they were made (2026-12-24), so at the run's fixed clock
  they are `Invalid` (`outside_validity`) on both sides.
- `composer check`: 2,211 passed, 1 skipped.

**Reasoned.**
- `c2pa-rs` 0.92.1 ends the interim model at 31 March 2027 (its
  `INTERIM_TRUST_END`), the date of CAWG 1.3. This verifier is pinned to 1.4
  (decided 2026-12-23), which moved it to 31 December 2027 23:59:59 UTC; the
  difference is recorded in `docs/comparison.md`. From 1 April 2027 to the
  end of 2027 `c2patool` will call such an identity untrusted and this
  verifier trusted.
- "On or before" is read as including 23:59:59 itself; the test checks that
  second and the one after it.
- A trusted time stamp "establishes that the identity assertion was issued"
  by then: the manifest's time stamp covers the claim, which binds the
  identity assertion by hash, so it does; `c2pa-rs` uses it the same way.
