# Step 697: what is kept is keyed on what it came from

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 41. **Found by:** the
third review of the CAWG work (finding B3), and while building it, in this
work's own step 695.

## The fault

A check that keeps a result between calls must key it on everything the
result depends on. Four did not. Each was safe only because the Verifier
makes the check once per verification:

| kept | keyed on | depends also on | what a second use got |
|---|---|---|---|
| a manifest's claim entries, hard bindings | its label | the manifest itself | an altered copy of a file judged by the original's claim: its broken reference passed |
| a status list read | issuer, time, list, whether keys were given | which keys | another key of the same issuer got the first key's `not_revoked` |
| what the store's responses say about an X.509 identity's chain | chain, time, settings' object id, number of responses | the responses | another list of one length got the first list's answer: a revoked leaf or CA passed |
| what they say about a signer | certificate, issuer, number of responses | the responses | the same, for `signingCredential.ocsp.revoked` |

All four were measured with a test that uses one check object twice. Each
was red first.

## The fix

- Claim entries and hard bindings are kept per `Manifest` object, in a
  `WeakMap`: an entry goes when its manifest does.
- A status list read keys on a hash of the keys' SubjectPublicKeyInfo.
- A memo holds for one list of responses (and for X.509, one settings
  object) and empties itself when handed another. An array passed on
  unchanged is the same array, so the comparison costs nothing; 1,300
  comparisons of a 38,000-entry list took 0.000 s.

## Measured

- Red first: all six new cases.
- The corpus before and after: 3,927 and 2,618 runs a side; nothing moves.
- `pest --parallel`: 2,505 passed, 1 skipped; PHPStan clean.

## Found on the way

Timing the reviewer's file again (1,300 identities, 38,000 responses) gave
6.6 s, not the 1.2 s step 695 reports. Step 695 measured before its last
change to the OCSP reading. Since then, the X.509 path joins the reason of
every store response into each identity's explanation. That is fixed in
step 698.
