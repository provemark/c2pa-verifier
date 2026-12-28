# Step 659: no identity assertion refused any more

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 21, AC23 (AC8 changed);
SPEC-096 amendment 6; SPEC-013 amendment 30; SPEC-021 amendment 10.

## What this step does

Since step 502 this verifier refused a CAWG identity assertion it could not
judge in full with `general.error` ("not judged, so not trusted"). Step by
step the cases fell away:

- the identity claims aggregation credential (steps 628–654);
- the X.509 credential (steps 646–650);
- references to other identities (step 655) and into ingredients
  (step 657).

Two cases were left: an unknown `sig_type`, and an assertion that is not the
CBOR map of CAWG 1.4 §5.2. CAWG has its own code for both.

CAWG 1.4 §7.1 says the validator MUST keep a list of the `sig_type` values
it accepts, and "`cawg.identity.sig_type.unknown` … SHALL be used" for any
other. This verifier accepts `cawg.identity_claims_aggregation` and
`cawg.x509.cose`.

- **An unknown `sig_type`** is now `cawg.identity.sig_type.unknown`, a
  failure, named by the envelope check. The rest of the envelope (hard
  binding, references, padding) is still judged.
- **An assertion that is not the map of §5.2** was already
  `cawg.identity.cbor.invalid` (SPEC-095 amendment 1). The `general.error`
  beside it added nothing and is gone.

`IdentityRefusal` is removed. No CAWG identity assertion gives
`general.error` any more. Its unit tests of what was no longer refused
(amendments 10, 13, 14, 17 and 19) went with it; each of those cases is
tested on files.

Two older guards now hold through the CAWG codes instead of the refusal:
an identity under an instance label (`cawg.identity__1`, SPEC-013 AC20) and
one in an ingredient's manifest (SPEC-021 AC13). Each is judged, and its
failure is not scoped to an ingredient and cannot be acknowledged away.

## Not built: the JSON schema check

CAWG 1.4 §8.1.5.2.8 RECOMMENDS checking the identity claims aggregation
credential against a JSON schema. Maurice decided not to build it, to keep
the remaining CAWG work short. It is a recommendation, not a requirement,
and the fields it would cover are already checked one by one (SPEC-095
amendments 2, 3, 13 and 14).

## Measured

- `c2patool` 0.29.1 on `invalid_sig_type.jpg` (`sig_type`
  `INVALID.identity.naive_credential`): `cawg.identity.sig_type.unknown`,
  with the file kept `Valid`. Here it is `Invalid`, as for every identity
  failure (SPEC-095 AC6).
- In the corpus, 54 identity assertions have the ICA `sig_type` and 32 the
  X.509 one. One has an unknown `sig_type` (`invalid_sig_type.jpg`). Five do
  not parse: `malformed_cbor.jpg`, three older files under
  `tests/Fixtures/cawg/` and `ica-empty-role.png`.
- Red before green: four tests failed before the code.
- Two mutations were caught: the `sig_type` check removed, and
  `cawg.x509.cose` left off the list.
- Corpus before and after (the tree of step 658 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,298 runs a side, no state moves.
  Only those six files differ in text, where `general.error` gives way to
  the CAWG code.
- `composer check`: 2,324 passed, 1 skipped (eleven fewer than step 658: the unit tests of the removed class went, the AC23 tests came); one new status code, contract 281.
