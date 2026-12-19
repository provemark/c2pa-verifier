# Step 622 — An empty `gathered_assertions` is read as none (SPEC-007 amendment 13)

2026-12-19. Found while looking for a real file for SPEC-095.

## What happened

VPRO publishes one image with Content Credentials and an identity assertion
of the kind SPEC-095 is about: the header of its "Check onze plaatjes" article
(August 2026), served at `downloads.vpro.nl` (875,467 bytes, SHA-256
`03f0a15ef55b815166a82d33ad05f2c37521f0a9b781cfdce7ab957aa87f7eec`). It
holds two manifests: one by Adobe Photoshop 27.9.1, and the active one by
`c2pa-ts` 0.18.0 with a `cawg.identity` assertion whose issuer is
`did:web:www.vpro.nl`. The image is VPRO's; it is not in this repository.

Measured, without trust settings:

- `c2patool` 0.29.1: `Invalid` for one reason, `signingCredential.untrusted`
  (a test certificate on no list). The claim signature, the data hash and the
  time-stamp are good, and the identity assertion is read to the end
  (`cawg.ica.untrusted_issuer`, informational).
- this verifier at `e618adb2`: `Invalid` with `claim.malformed`,
  *"claim: gathered_assertions is not a non-empty list"*. Nothing after the
  claim was read.

The VPRO claim has `gathered_assertions` as an empty list: CBOR `0x80` right
after the key, at byte 276,231 of the file (the Photoshop claim's list, at
227,582, holds 15 entries).

## What the specification says

C2PA 2.5 §10.2.2: when present, the field "shall contain one or more URI
references", and the CDDL says the same (`? "gathered_assertions": [1*
$hashed-uri-map]`). That binds the claim generator. The validation steps in
§15 that refuse a claim as `claim.malformed` name missing required fields and
a `claim_generator_info` without a name, not an empty list, and §13.3.4
counts only the requirements "validated via the validation process". So
`c2pa-ts` breaks a rule for writers, and `c2pa-rs`, which reads the empty
list as none, breaks no rule for readers.

## What changed

`Claim::fromMap()` reads an empty `gathered_assertions` as an absent one.
Only the empty list: a map, null, text, or a list with something that is not
a hashed URI is still `claim.malformed`; `created_assertions` must still
hold one entry, and a v1 claim's `assertions` likewise. An empty list
references nothing, and a hard binding must be in `created_assertions`
either way (SPEC-013 amendment 13), so nothing can hide in it.

`docs/comparison.md` gains a row; the §10.2.2 rows of both readings move
from "covered (stricter than c2pa-rs)" to "by design".

## Measured

- The new test red first (`claim: gathered_assertions is not a non-empty
  list`), green after; `vendor/bin/pest tests/Unit/Manifest/ManifestStoreTest.php`.
- The corpus before (`e618adb2` in a worktree, `vendor/` copied) and after,
  every fixture with and without `tests/Fixtures/trust/full.settings.json`,
  validation time 2026-12-19T12:00:00Z: 2,550 runs a side, none moved.
- The VPRO image after the change: read past the claim, it now stops at its
  identity assertion, whose `signer_payload` writes `expected_partial_claim`
  (and further `expected_*` fields) as CBOR `undefined` (simple value 23),
  which this verifier's CBOR decoder refuses (SPEC-006). That is the next
  question, not this step.

## Not done

The writer's side is reported to the `c2pa-ts` maintainers by the maintainer
himself, if at all; nothing was posted from this step.
