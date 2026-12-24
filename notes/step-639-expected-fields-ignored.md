# Step 639 — the `expected_*` fields ignored (SPEC-095 amendment 10)

Date: 2026-12-24.

## What and why

CAWG Identity Assertion 1.2 defined three optional fields in
`signer_payload`: `expected_partial_claim`, `expected_claim_generator` and
`expected_countersigners`, each to be validated when present (§7.1.1 to
§7.1.3). This verifier did not validate them, so it refused an identity
assertion that carried one (`general.error`, SPEC-095 amendment 5). CAWG 1.3
removed them, "never adopted in practice", and 1.4, the version followed
since step 638, says in §5.2: "Validators and other consumers MUST ignore
these fields if they are encountered." Refusing them was stricter than the
specification, so the refusal goes.

**Ignored means not read, not left out.** Their content is not checked; any
CBOR value will do. Their bytes stay part of `signer_payload`, which §8.1.5.3
binds as a whole to the credential's `c2paAsset`. A field in one and not in
the other, or with another value, is still `cawg.ica.signer_payload.mismatch`,
so a field cannot be added to or taken from a signed assertion unseen.

## The change

- `src/Cawg/IdentityRefusal.php`: the check for the three fields is gone,
  and with it the last explanation that named CAWG 1.2.
- SPEC-095 amendment 10: AC8 no longer lists the fields; AC14 says they are
  ignored and still bound; AC13 loses its one exception.
- `bin/make-ica-variants.php` makes `ica-expected-fields.png`: an Ed25519
  `did:jwk` credential whose `signer_payload` and `c2paAsset` carry all three
  fields in their 1.2 shapes, throw-away values. All ICA files were made
  again (new throw-away keys); `c2patool` 0.29.1's answers were kept for the
  new file too.
- `CHANGELOG.md` (*Unreleased*, with step 638's change), `docs/comparison.md`,
  `docs/milestones.md`.

## Measured

- **Red first:** the nine refusal cases (each field with a hash map, text
  and null) and the end-to-end test of the new file failed before the code
  changed; green after.
- **The binding guard** (`IcaCredentialTest`, AC14) was green from the start,
  as it should be; a mutation that drops the three fields from
  `signer_payload` before the comparison makes all three cases fail.
- **`c2patool` 0.29.1** on the new file: `Trusted` with
  `cawg.ica.credential_valid` (issuer listed), `Trusted` with
  `cawg.ica.untrusted_issuer` informational (not listed). This verifier now:
  `Trusted`, and `Valid` without the listing, as for every unlisted issuer
  (step 627). `c2pa-rs` 0.92.1 never reads the fields
  (`signer_payload.rs`: "TO DO: Add expected_* fields").
- **Corpus, before and after** (step 638's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON): 8,964 runs a side, no exception
  or exit 2; only `ica/ica-expected-fields.png` differs (8 runs). The fixed
  clock of that run (2026-12-20) lies before the new throw-away certificates,
  so every ICA file is `Invalid` there; at 2026-12-24 the new file goes from
  `Invalid` to `Trusted` (listed) and `Valid` (not listed), and every other
  ICA file keeps its state.

## A finding for a later step (measured, not fixed here)

The first version of the new file had an empty list inside
`expected_countersigners` and came out `signer_payload.mismatch`. The cause
is older than this step: the CBOR decoder gives an empty array and an empty
map alike as PHP `[]`, and the binding turns that into a JSON object. So a
`signer_payload` with an empty array (for instance `"role": []`) does not
match a `c2paAsset` that has `[]` there, as §8.1.2.6 asks: a wrong
`Invalid`. And `{}` in the `c2paAsset` does match: an array and an object
taken for the same. Measured with a throw-away test (`role: []` against `[]`
gives `signer_payload.mismatch`, against `{}` none). Fail-closed in the first
case, too lenient in the second, and no fixture or known writer has an
empty container there. It needs the decoder to keep the two apart: its own
step. The new file avoids empty containers so that this step tests one
thing.
