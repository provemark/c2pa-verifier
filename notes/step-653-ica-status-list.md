# Step 653: a bitstring status list, checked

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 15, AC18.

## What this step does

Since step 652 an identity claims aggregation credential (ICA) with a
`BitstringStatusListEntry` is `cawg.ica.revocation.unavailable`: the status
list it names is never fetched, so whether the credential was revoked is
not known. This step adds the check itself, for a status list the caller
gives. The way to give one, a method on `TrustSettings` and a command-line
option, is the next step. Until then the verifier gives none, so nothing
changes for a file yet.

The list is a *status list credential* (W3C Bitstring Status List 1.0,
a Recommendation of 15 May 2025): a verifiable credential holding a long
row of bits, one per credential the issuer gave out, GZIP-compressed and
base64url-encoded. The check follows §3.2 of that spec, and each part
fails closed:

1. **The entry.** `statusSize` is absent or 1. A larger size (several bits
   per credential, used for status messages) is `unsupported`, which §1.3
   allows. `statusListIndex` is a base-10 integer string.
2. **The list is given** for the entry's `statusListCredential` URL.
3. **Its proof.** It is a COSE_Sign1 with an alg of CAWG 1.4 §8.1.5.2.1 and
   the content type `application/vc`, as the ICA itself is (§3.6 asks for
   the same securing mechanism). Its signature verifies with a key of the
   credential's issuer.
4. **Its content.** A credential of data model 2.0 of type
   `BitstringStatusListCredential`, whose subject is a `BitstringStatusList`
   for `revocation` (alone or among other purposes), with an `encodedList`
   in Multibase base64url without padding of a GZIP stream.
5. **Its size.** At least 131,072 entries (the herd-privacy minimum of §3.2
   step 9), and the index inside the list.
6. **The bit**, index 0 being the left-most bit of the first byte. 0 is
   `cawg.ica.credential.not_revoked`, a success; 1 is
   `cawg.ica.credential.revoked`, a failure. After `revoked` validation
   stops, as CAWG 1.4 §8.1.5.2.7 says it "SHOULD NOT continue".

Any part that fails is `cawg.ica.revocation.unavailable`, because the status
cannot be established. `cawg.ica.credential_valid` needs every revocation
entry to be `not_revoked`.

## The three decisions (Maurice, 2026-12-28)

1. **GZIP through `ext-zlib`.** PHP's `gzdecode()` reads the bitstring,
   bounded. `ext-zlib` is now a suggested extension, as `ext-sodium` is.
   Without it a list cannot be read and is `unavailable`, so nothing passes
   unchecked. No own decompressor was written: a decompressor is a classic
   place for parser bugs and zip bombs.
2. **The same issuer only.** The W3C spec lets another party issue the list
   if the verifier trusts that party. Here the list's `issuer` must be the
   credential's own issuer DID, exactly, and the signature must verify with
   that issuer's key (the `did:jwk` key, or the key in a given `did:web`
   document). A list of anyone else is `unavailable`.
3. **A list outside its validity.** A `validFrom` after the validation time,
   a `validUntil` before it, or either one not an RFC 3339 date-time, makes
   the list `unavailable`. A revocation cannot be undone (§2.1), so a set bit
   in a list that is valid now means revoked.

## Measured

- Red before green: all 38 tests of `tests/Unit/Cawg/IcaStatusListTest.php`
  failed before the code. Two test faults were fixed on the way: a
  bitstring one byte too long, and a type in a helper.
- `gzdecode()`'s `max_length` is not exact (PHP 8.5.12):
  `gzdecode(gzencode(str_repeat("\0", 100)), 99)` returned all 100 bytes,
  and a limit of 50 returned `false`. So the length is checked again after
  decompression. The test with a bitstring one byte over the bound caught
  this before the fix.
- 13 mutations of `BitstringStatusList` and the stop after `revoked`. Twelve
  were caught at once. The thirteenth (the issuer check removed) was not:
  every list of another issuer in the test was also signed by another key,
  so the signature check failed first. A list signed with the issuer's key
  that names another issuer was added, and it catches the mutation.
- Corpus before and after (the tree of step 652 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,186 runs a side, no state moves.
  Only `tests/Fixtures/ica/ica-status.png` differs, in the wording of its
  `revocation.unavailable` explanation. The verifier gives no list yet, so
  nothing else could move.
- `composer check`: 2,294 passed, 1 skipped; the contract has 275 symbols.

## Reasoned

- `c2pa-rs` 0.92.1 checks no revocation ("TO DO (CAI-7993)"), so there is no
  reference to compare with. The lists in the tests are made by the tests,
  with a throw-away Ed25519 key.
- The validation time is the time the list is judged at. The W3C spec names
  none. A caller who wants a judgment at another moment passes another
  validation time, as for everything else.
