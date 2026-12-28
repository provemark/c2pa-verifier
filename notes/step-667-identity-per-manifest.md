# Step 667: the C2PA validation judged per manifest for its identities

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 23, SPEC-096 amendment
7. **Found by:** the CAWG review after step 666 (a wrong `Trusted`).

## The fault

CAWG 1.4 §9.4.6 says that when the validation of a C2PA manifest has
failed, a consumer should not interpret the identity assertions in that
manifest. The verifier asked that question once, for the whole file:
"is the state `Invalid` before any CAWG code?" That was enough while
identities were only checked in the active manifest. Since step 657 they
are also checked in ingredient manifests.

An ingredient manifest's failure that the active manifest's ingredient
assertion records is acknowledged (SPEC-070; C2PA 2.4 §18.16.12.4: the
writer saw it and chose to proceed). It then counts for nothing in the
file's state. The identity inside that broken manifest was interpreted all
the same: `cawg.ica.credential_valid` or `cawg.identity.trusted`, and
`Trusted` in `identities()`. That held even when the identity vouched for
an assertion whose bytes no longer matched its hash.

Anyone could build such a file. Take a manifest with an identity, change an
assertion it references, and sign a new file with the broken one as an
ingredient. `c2patool` records the failure itself, so it is acknowledged,
and any outer signer will do.

## The fix

An identity in manifest M is not interpreted when either of these holds:

- the file is `Invalid` before any CAWG code, as before;
- M has a failure of its own among the C2PA statuses, at a URL under
  `self#jumbf=/c2pa/M/`, acknowledged or not.

`signingCredential.untrusted` does not count, as it does not for the active
manifest: an untrusted signer has not failed. The acknowledgment still
decides the file's state. It never vouches for the identity in the
manifest it excuses.

## Files

`bin/make-ica-variants.php` now makes four more files:

- `ica-ingredient-failed-signature.png`: the parent is `ica-ed25519.png`
  with one byte of its claim signature flipped.
- `ica-ingredient-changed-reference.png`: one byte of the hash inside its
  `c2pa.hash.data` is changed. That is an assertion the identity
  references, so the identity vouches for changed bytes.
- `ica-active-beside-failed.png`: a sound identity in the active manifest,
  beside the broken ingredient. It stays `Trusted`; this is the control
  for "only the identity's own manifest counts".
- `ica-ingredient-pixel.png`: the file is `Invalid` while the identity's
  own manifest is sound. The identity is still not interpreted.

`bin/make-x509-identity-variants.php` makes three:

- `x509-ingredient.png`: sound, the control;
- `x509-ingredient-failed-signature.png`;
- `x509-ingredient-changed-reference.png`.

`c2patool` 0.29.1 signs each new file and records the parent's failure in
the ingredient assertion. It calls them all `Trusted` (or `Valid` without
a CAWG anchor) and leaves the acknowledged failure out of its report.

## Measured

- The reviewer's probe was re-run here, and the fault was rebuilt with
  repository files before the fix. Both ICA files gave an acknowledged
  failure with the identity `Trusted`, and both X.509 files gave
  `cawg.identity.trusted`.
- All fixtures were regenerated with new throw-away keys. The 198 earlier
  `c2patool` answers (78 ICA, 120 X.509) keep their state and their
  `cawg.*` codes.
- Red first: four tests failed before the fix. One control expectation of
  mine was wrong (`ica-update-ingredient.png` with the list is `Trusted`,
  not `Valid`) and was corrected.
- Four mutations, all caught:
  - the old file-wide flag;
  - `signingCredential.untrusted` counted as a failure;
  - any manifest's failure counted;
  - the "file is `Invalid`" clause dropped.
- The corpus before and after: the tree of step 666 and this one, the same
  fixtures, clock 2030-01-01, with no settings, the ICA list and the CAWG
  X.509 anchor. 3,903 runs a side. No state moves. Only the new files'
  identities move (15 runs), and their text (9).
- `composer check`: 2,391 passed, 1 skipped.

## Next

An identity in an ingredient manifest is compared with the active
manifest's time stamp only. Comparing it with its own manifest's is step
668.
