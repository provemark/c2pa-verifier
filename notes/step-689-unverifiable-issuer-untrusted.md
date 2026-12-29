# Step 689: an issuer that cannot be verified is untrusted

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 37. **Found by:** the
second review after step 681 (S1).

CAWG 1.4 §8.1.5.2.3 ends: if the issuer is not verifiably trusted, the
validator MUST issue `cawg.ica.untrusted_issuer`. The verifier gave that
code only for a DID it could resolve that was not on the caller's list. An
issuer that is not a DID at all, or one of a method it does not resolve
(`did:key`, say), got only `cawg.ica.invalid_issuer` or
`cawg.ica.did_unsupported_method`, even though such an issuer can never be
verified, and so is never verifiably trusted.

Now both cases also give `cawg.ica.untrusted_issuer`, whether or not the
caller lists the string: a listed name that cannot be resolved is still
trust by name.

No verdict changes: both codes were already failures.

## Measured

- Red first: the new test (two c2pa-rs test images) failed on the old
  code; `IcaTrustTest` AC6 pinned the old codes and was changed with it.
- c2patool 0.29.1 gives only `cawg.ica.invalid_issuer` on both images,
  `unsupported_did_method.jpg` included: an absent check, not a deliberate
  choice, so the spec's letter is followed.
- The corpus before and after: 3,924 runs a side; the two images move under
  each of the three settings, by this one code; their state is `Invalid`
  before and after.
