# Step 640 — lists and maps kept apart in the binding (SPEC-095 amendment 11)

Date: 2026-12-24.

## What and why

The identity claims aggregation credential carries a copy of the identity
assertion's `signer_payload` as `credentialSubject.c2paAsset`, converted to
JSON with byte strings as base64 text (CAWG 1.4 §8.1.2.6); the validator
checks that the two are the same (§8.1.5.3). A CBOR map is a JSON object and
a CBOR array a JSON array.

Step 639 found (measured) that this verifier could not tell them apart when
empty: its CBOR decoder gives both as PHP `[]`, and the binding read that as
an object. An empty array in `signer_payload` then failed against `[]`, a
wrong `cawg.ica.signer_payload.mismatch`, and matched `{}`, an array taken
for an object.

## The change

- `IcaCredentialCheck::keptSignerPayload()` decodes the identity assertion's
  CBOR content box (its bytes found by `Verifier`, since the `Cawg` layer does
  not see JUMBF) again with the decoder's `keepMaps` (SPEC-006 amendment
  3, which crJSON uses for the same reason), within its default bounds; any
  failure gives null, which the binding reports as a mismatch. `Verifier`
  passes that to the check instead of the plainly decoded value.
- The conversion to JSON: a `CborMap` is an object (every key text, or no
  match), an array is an array, empty or not.
- Nothing else in the reading of the assertion changes.
- SPEC-095 amendment 11 and AC15; `CHANGELOG.md` (*Unreleased*, Fixed).

## The test file

`bin/make-ica-variants.php` adds `ica-empty-containers.png`: an Ed25519
`did:jwk` credential whose `signer_payload` and `c2paAsset` both carry an
extra field `x-step-640` with an empty array and an empty map (the bytes
`a2 646c697374 80 636d6170 a0`). An extra field is ignored by the envelope
(§7.1) and bound all the same. All ICA files were made again.

The first version put the empty array in `role`. That would have pinned a
non-conforming file as good: the CDDL of §5.2 reads
`? "role": [1* (tstr .size (1..max-tstr-length))]`, one role at least. Our
envelope check accepts `"role": []`, and `c2patool` 0.29.1 gave that file
`Trusted` too.

## Measured

- **Red first:** the unit test (`IcaCredentialTest`, AC15: `[]`/`[]`, `[]`/`{}`,
  `{}`/`{}`, `{}`/`[]`, `{0:…, 1:…}`/a list, a list/a list) and the
  end-to-end test of the new file failed before the change; green after.
- **Mutations:** `Verifier` passing the plainly decoded value again fails
  the end-to-end test (its empty map is read as an array); the conversion
  reading an empty array as an object again fails two tests. Each restored.
- **`c2patool` 0.29.1** on the new file: `Trusted`, `cawg.ica.credential_valid`
  (issuer listed). `c2pa-rs` 0.92.1 (read, not measured) compares two typed
  `SignerPayload` values (`ica_signature_verifier.rs`, `signer_payload !=
  subject.c2pa_asset`): fields it does not know are dropped when read, so an
  extra or `expected_*` field does not count in its comparison. Here every
  field counts, as §8.1.5.3 asks.
- **Corpus, before and after** (step 639's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON): 8,972 runs a side, no exception
  or exit 2; only `ica/ica-empty-containers.png` differs (8 runs). At today's
  time it moves from `Invalid` to `Trusted` (listed) and `Valid` (not
  listed); every other ICA file keeps its state.
- `composer check`: 2,118 passed, 1 skipped; Deptrac first refused a
  dependency of `Cawg` on `Jumbf`, so `Verifier` hands over the bytes.

## Found for a later step (measured, not fixed here)

The envelope check (`IdentityAssertion`) does not hold the CDDL's minimums
of §5.2: `role` may be empty there, where `[1* tstr]` asks for one at least,
and the `.size (1..…)` of `sig_type` and of each role is not checked. Strict
reading: such an assertion is malformed, `cawg.identity.cbor.invalid`. It
needs its own step and spec text.
