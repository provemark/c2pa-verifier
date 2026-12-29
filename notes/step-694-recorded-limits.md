# Step 694: two limits recorded

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 16, SPEC-008 amendment 5.
**Found by:** the second review after step 681 (S5, P1). Maurice asked for
both to be recorded, not changed.

## An unreadable certificate in an X.509 identity (S5)

When a certificate in an X.509 identity's `x5chain` cannot be read, or the
leaf breaks the certificate profile, the identity is
`cawg.x509.credential.untrusted`. (Corrected in step 702: under a leaf
that breaks the profile the signature is still checked, and
`cawg.x509.signature.validated` given; only an unreadable certificate stops
the signature check.) By
the decision on SPEC-096's first question that failure keeps the file at
`Valid`, as an untrusted claim signer does. The identity itself is shown as
`Invalid` in `identities()`, because nothing of it could be verified.

So the file's state does not tell an unreadable certificate apart from one
that is merely not on the trust list; the identity's state and the
explanation do. This was reasoned from the code and not measured: a file
with such a certificate cannot be made here without a key, because any byte
changed after signing breaks the claim's hash first.

## COSE `crit` (P1)

RFC 9052 §3.1 says a recipient must reject a COSE message whose `crit`
header names a label it does not understand. The COSE reader (SPEC-008)
leaves `crit` out of scope and reads only `alg`, the chain and the time
stamp, so such a message is not refused. That was so from the first version
and holds for the claim signature and for identities. `c2pa-rs` 0.92.1 does
not check `crit` either. No file in the corpus carries one. Refusing it
would be a step of its own.
