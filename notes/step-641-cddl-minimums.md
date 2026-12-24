# Step 641 — the minimums of §5.2's CDDL (SPEC-095 amendment 12)

Date: 2026-12-24.

## What and why

CAWG Identity Assertion 1.4 §5.2 gives the identity assertion's shape in
CDDL. §7.1: an identity assertion "MUST contain a valid CBOR data structure
that contains the required fields as documented in the identity rule", and
`cawg.identity.cbor.invalid` reports one that does not. The envelope check
(`IdentityAssertion`) read the types but not the minimums. Step 640 found
that it accepted `"role": []`.

The CDDL, and what is checked now:

| field | CDDL | before | now |
|---|---|---|---|
| `sig_type` | `tstr .size (1..max-tstr-length)` | any text | one byte at least |
| `role` | `? [1* (tstr .size (1..max-tstr-length))]` | absent, `null` or any list of text | absent, or a list of one non-empty text at least |
| `pad2` | `? bstr` | absent, `null` or a byte string | absent, or a byte string |
| `referenced_assertions` | `[1* $hashed-uri-map]` | any list | unchanged: an empty list stays `hard_binding_missing` |

**No upper bound.** C2PA 2.5 names `max-tstr-length` 120 times, always as
`.size (1..max-tstr-length)`, and never gives it a value (measured in the
specification's HTML, 2026-12-24). The decoder's own bounds stay the limit.

**An empty `referenced_assertions`** breaks `[1* …]` as well. It stays
`cawg.identity.hard_binding_missing`: §7.1 gives `cbor.invalid` for "the
required fields", and `hard_binding_missing` for an assertion that "does not
reference a hard binding assertion", which an empty list is. `c2pa-rs` gives
that code on purpose: its test file `no_hard_binding.jpg` has an empty list
and `c2patool` 0.29.1 names it so. A deliberate choice of theirs, so
followed. The first version of this step made it `cbor.invalid`, and the
test against `c2patool`'s answer for that file caught it. Either way the
file is `Invalid`.

## The test file

`bin/make-ica-variants.php` adds `ica-empty-role.png`: a sound Ed25519
`did:jwk` credential whose `signer_payload` and `c2paAsset` both carry
`"role": []`, so only the envelope can tell. All ICA files were made again.

## Measured

- **Red first:** five cases (empty `sig_type`, `role` empty, `role` null, an
  empty role, `pad2` null) and the end-to-end test of the new file failed
  before the change; green after. One role of one byte, and no role, still
  pass.
- **Mutations:** each of the four new checks removed in turn; each is caught.
- **`c2patool` 0.29.1** on the new file: `Trusted` with
  `cawg.ica.credential_valid` (issuer listed). This verifier: `Invalid`,
  `cawg.identity.cbor.invalid`. Recorded in `docs/comparison.md`.
- **Corpus, before and after** (step 640's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON): 8,980 runs a side, no exception
  or exit 2. Four files differ, none in its state:
  - `ica/ica-empty-role.png`, the new file (`Invalid` at the run's clock,
    which lies before its throw-away certificates; `Invalid` at today's
    time too, now for `cbor.invalid`, where `c2patool` says `Trusted`);
  - `cawg/cawg-instance.png`, `cawg-ingredient.png` and
    `cawg-ingredient-instance.png`, the probes of step 502, whose
    placeholder assertion has an empty `sig_type`: they keep `Invalid` and
    their refusal, which now says the assertion does not parse, and gain
    `cawg.identity.cbor.invalid`.
- `composer check`: 2,125 passed, 1 skipped (PHPStan first asked for the
  datasets' own type checks and one `assert` less).
