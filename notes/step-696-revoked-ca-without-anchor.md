# Step 696: a revoked CA without a trust anchor

**Date:** 2026-12-29. **Spec:** SPEC-096 amendment 18. **Found by:** the
third review of the CAWG work (finding B2).

## The rule

CAWG 1.4 §8.2.2.3: if the validator determines that a CA certificate was
revoked at the trusted time (else now), the identity assertion MUST be
rejected with `cawg.x509.credential.untrusted`. The rule does not depend on
a trust anchor.

## What went wrong

The CA check ran inside the chain walk, and a walk only reaches a CA check
when it reaches an anchor. Without a `"cawg"` anchor an identity is
untrusted, which by SPEC-096 Q1 leaves its state `Valid`; a verified
response revoking its intermediate was then not read at all. Measured on
`x509-ocsp-ca.png` with `x509-none`: `Valid`, and the leaf's explanation
said "response 0 answers about no certificate in this chain", which was
wrong: it answered about the identity's intermediate.

The leaf was already read without an anchor, against the second
certificate of the x5chain, where a revoked counts and a good proves
nothing (SPEC-030 amendment 6). The CAs were not: an absent check, not a
choice. c2pa-rs checks no revocation for CAWG at all.

## The fix

When the identity is untrusted for any reason (no `"cawg"` anchor, a walk
that reaches none, a leaf that breaks the profile), each CA certificate of
the x5chain whose issuer is in the x5chain too is read, that issuer as the
responder's, against the identity's `rVals` and every response of the
store's certificate-status assertions:

- a verified `revoked` rejects the identity as with an anchor:
  `cawg.x509.credential.untrusted` says so, `cawg.identity.credential_revoked`
  is added, and the identity and the manifest are `Invalid`;
- a `good` proves nothing without an anchor;
- a CA whose issuer is not in the x5chain cannot be read; when responses
  were there to read, the explanation says its revocation is not
  established.

The x5chain is in the identity's protected header, so a revoked found
through it can only harm whoever signed it.

## Test parts

No fixture had an identity whose x5chain carries its root. The
full generator makes new keys on every run, so running it again would
rewrite every X.509 fixture. A small generator, `bin/make-x509-ca-chain.php`,
makes a hierarchy of its own and writes only the parts a unit test needs
(`tests/Fixtures/x509/ca-chain/`): the `signer_payload` of
`x509-es256.png`, two detached COSE_Sign1 signatures over it (x5chain with
and without the root), and the root's responses about the intermediate
(revoked, good). The keys are deleted at the end. The unprotected header is
unsigned, so the test staples a response there itself.

## Measured

- Red first: 5 of the 7 new cases failed; the two that passed are the
  guards (a good response, and the case with the root as anchor).
- The corpus before and after: 3,927 and 2,618 runs a side, no state moves.
  The 56 moved runs of the main set were inspected: explanation text only
  (the new wording for a response about another certificate, and the
  "not established" sentence). The 35 in the TSA set are the same files.
- `pest --parallel`: 2,499 passed, 1 skipped; PHPStan clean.
