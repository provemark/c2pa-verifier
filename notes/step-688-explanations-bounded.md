# Step 688: explanations bounded

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 36. **Found by:** the
second review after step 681 (T2).

The reviewer found text from the file reaching the identity checks'
explanations at any length the store allows:

- a DID method name of 60 KB gave a 60 KB explanation;
- an issuer DID of 60 KB, the same for `cawg.ica.untrusted_issuer`;
- an `alg` of any length;
- the lists of mismatched references and duplicates, joined whole;
- the certificate policies of an S/MIME certificate, joined whole.

Only the length was the problem; the characters were already limited or
cleaned. Rather than a bound at each of these places, every explanation of
the identity checks is now at most 4,096 bytes, in the same place where
step 687 cleans them. It is cut on a character boundary and ends with
`… (N bytes in all)`.

## Measured

- Red first: an explanation of 60,033 bytes passed through unchanged.
- The corpus before and after: 3,924 runs a side; nothing moves, no
  explanation in it is that long.
