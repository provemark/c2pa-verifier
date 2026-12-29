# Step 698: an identity's explanation bounded

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 19. **Found:** while
building step 697, by timing the reviewer's file again.

## What went wrong

Step 695 had every response of the store's certificate-status assertions
read, once per leaf and issuer for all X.509 identities of the store. But
each identity then named, in its own `cawg.x509.ocsp.skipped` explanation,
the reason of every response it could not use. For 1,300 identities and
38,000 responses that is 1,300 lists of 38,000 reasons: 6.6 s. Step 695
reports 1.2 s because it measured before its last change to the reading.

## The fix

The memo keeps the first 16 reasons and the number of the rest. An
identity names those 16 and says "and N more", as a signer's explanation
already did (SPEC-066 amendment 4).

| file (the reviewer's) | before | after |
|---|---|---|
| 1,300 identities, no responses | 1.19 s | 1.19 s |
| 1,300 identities, 38,000 responses | 6.6 s | 1.34 s |
| 1 identity, 60,000 responses | 0.22 s | 0.22 s |

## What stays

What a usable response about the leaf says is still judged per identity,
because the judgement depends on the identity's own time stamp and on
whether it is trusted. That costs identities × usable responses about one
leaf. Only that leaf's issuer's responder can sign such responses. But for
an untrusted identity the issuer is the second certificate of the x5chain,
whose key the file's author may hold, so a file's author can still raise it.
It is left open; the size of the file bounds it.

## Measured

- Red first: 40 reasons named, not 16.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,506 passed, 1 skipped; PHPStan clean.
