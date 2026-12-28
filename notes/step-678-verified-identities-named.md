# Step 678: every bad `verifiedIdentities` entry named

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 30. **Found by:** the CAWG
review after step 666 (S6).

An ICA credential lists the identities its issuer verified
(`credentialSubject.verifiedIdentities`, CAWG 1.4 §8.1.2.5). An entry that
breaks a rule gives `cawg.ica.verified_identities.invalid`. That code is kept
once per identity assertion, so its explanation named only the first bad
entry. A reader fixing the credential saw one fault at a time.

The explanation now names each bad entry, joined with `;`. There are at
most 64 entries (`MAX_IDENTITIES`, refused before this point), so the text
stays bounded. The verdict is unchanged.

## Measured

- Red first: the new test (entries 1 and 3 bad, 0 and 2 sound) failed
  before the fix.
- The corpus before and after: 3,915 runs a side; nothing moves.
- `pest --parallel`: 2,424 passed, 1 skipped.
