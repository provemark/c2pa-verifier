# Step 621 — the envelope of a CAWG identity assertion

*2026-12-19. SPEC-095 amendment 1, AC7.*

## What

A CAWG identity assertion (`cawg.identity`, CAWG Identity Assertion 1.2)
wraps a credential in an envelope: a CBOR map with `signer_payload` (the
assertions the credential signs, as hashed URIs, and the kind of credential),
the `signature`, and zero-filled padding. Before anything in the credential
can mean something, the envelope has to tie it to this claim. That is this
step:

| check | code | CAWG 1.2 |
|---|---|---|
| the map of §5.2 | `cawg.identity.cbor.invalid` | §5.2 |
| every reference is in the claim, with the claim's hash | `cawg.identity.assertion.mismatch` | §5.1.1, §7.1 |
| no reference twice | `cawg.identity.assertion.duplicate` | §7.1 |
| a hard binding among them | `cawg.identity.hard_binding_missing` | §5.1.1 |
| `pad1` and `pad2` zero | `cawg.identity.pad.invalid` | §6.2 |

New: `src/Cawg/` (`IdentityAssertion`, `IdentityEnvelopeCheck`,
`CawgException`), a Deptrac layer `Cawg`, five `StatusCode` cases (the
contract grows by five constants). `Verifier` runs the check on every
identity assertion it already refuses, whatever its `sig_type`.

**No verdict moves.** The refusal, `general.error`, stays beside the new
codes until the credential itself is validated (the next steps of SPEC-095).

## Amendment 1 (confirmed before building)

- The envelope is checked for every `sig_type`; `c2patool` 0.29.1 does the
  same.
- AC7's files are, for now, c2pa-rs's `cawg.x509.cose` images; the run-time
  ICA files AC7 names come when AC3's builder exists.
- Matching as c2pa-rs's `check_against_manifest` (read at `4851e617`): by
  absolute URI among created and gathered assertions, the hash compared and
  not the `alg`; any hard-binding label counts. Every failure is reported;
  c2pa-rs stops at its first.

## Measured

- Red first: 32 of 34 tests failed before `src/Cawg/` existed (the two
  controls, which expect no code, passed, as they must today).
- After: 34 passed. The codes for the five c2pa-rs images equal
  `c2patool` 0.29.1's, one by one; `success.jpg` and `extra_field.jpg` get
  none, as there.
- Thirteen mutations of the new code, each caught by the SPEC-095 group. A
  fourteenth (lists refused as maps) survived because it changes nothing: a
  list has no text keys, so it fails at the first field. The condition was
  removed.
- The corpus, 1,275 files with and without the full trust settings, one
  fixed validation time, before (HEAD) and after: no state and no other
  status moved. Nine files gain one envelope code: the six c2pa-rs images
  above and the three probes of step 502 (`tests/Fixtures/cawg/`), whose
  placeholder credential is no §5.2 map (`cawg.identity.cbor.invalid`).

- The two counters of the vocabulary move as meant: the contract surface
  from 222 to 227 symbols (SPEC-025 AC1), the status codes from 81 to 86
  (SPEC-015 AC10). The first full run showed three failures; two were these
  counters, the third did not come back in three later full runs.
- `composer check` exit 0; `pest --parallel` 1,988 passed, 1 skipped.

## Still open

`c2patool` 0.29.1 keeps a file `Valid` with an envelope failure listed. For
an ICA credential this is measured once a run-time ICA file can be made;
then Maurice decides whether this verifier follows (SPEC-095 says
`Invalid`).
