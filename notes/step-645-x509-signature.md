# Step 645 — SPEC-096, the X.509 identity: its signature and its algorithm

Date: 2026-12-24. The second of SPEC-096's seven build steps (AC3, AC4).

## What

A CAWG identity assertion whose `sig_type` is `cawg.x509.cose` carries a
COSE_Sign1 in its `signature` field, signed by the named actor's own
certificate (CAWG Identity Assertion 1.4 §8.2.1). The new
`Cawg\X509IdentityCheck` reads it as a claim signature is read (SPEC-008, with
the same bounds) and, per §8.2.2.1:

- an algorithm outside the allowed or deprecated list of C2PA §13.2 is
  `cawg.x509.algorithm.unsupported`, and the signature is not checked;
- otherwise the signature is verified under the leaf of its `x5chain`
  (SPEC-009) over the bytes of `signer_payload` exactly as the assertion
  holds them (decision 6): `cawg.x509.signature.validated` or
  `cawg.x509.signature.mismatch`. What is not a COSE_Sign1, has no
  `x5chain`, or whose `signer_payload` bytes cannot be located is a mismatch
  that says why.

Both failures reject the identity assertion, so the file is `Invalid`
(decision 5). The refusal of SPEC-095 AC8 stays beside these codes: trust,
time and revocation are not checked yet, so a sound X.509 identity is still
`Invalid` here, by the refusal.

`signer_payload`'s bytes are found by walking the assertion's top-level CBOR
map: a definite map, text keys, the key once, nothing after it; else null and
a mismatch.

## Measured

- Before writing the check: on the three files of step 644 and the eight
  `cawg.x509.cose` images of `c2pa-rs` (`C_with_CAWG_data.jpg` and seven of
  `validation_method/`), the signature verifies over `signer_payload` as held
  (`c2pa-rs` writes it in core deterministic encoding); one bit flipped in
  those bytes breaks it. `x509_algorithm_unsupported.jpg` uses alg −257
  (RS256). The identity's COSE_Sign1 has a detached payload and its chain in
  the protected header, as a claim signature has.
- Two new run-time files (`x509-es256-signature.png`, a bit of the identity's
  signature flipped; `x509-es256-payload.png`, the role changed from
  `cawg.creator` to `cawg.sponsor` after signing), each with the assertion's
  hash and the claim's signature made again so that only the identity is
  wrong: `c2patool` 0.29.1 gives `cawg.x509.signature.mismatch` and keeps
  `Valid`; here `Invalid`.
- On `c2pa-rs`'s images the signature codes equal `c2patool`'s (seven
  `validated`, one `algorithm.unsupported`, none for `invalid_sig_type`).
- Red first: 15 of 18 failed (the three that passed are guards: the damaged
  files are sound on the C2PA side, and `invalid_sig_type.jpg` gets no
  signature code); green after. Step 644's test that no `cawg.x509.*` code
  is issued now says no trust or outcome code.
- Four mutations, each caught: a byte added to what is verified; the
  algorithm branch removed; the key accepted twice; bytes after the map
  accepted.
- Corpus, before and after (step 644's code in a worktree with its own
  `vendor/` copied, this code, one copy of the regenerated fixtures; four
  trust configurations, report and crJSON): 9,010 runs a side, no exception
  or exit 2. Thirteen files differ, none in its state: exactly the
  `cawg.x509.cose` files, five here (`tests/Fixtures/x509/`) and eight of
  `c2pa-rs`, each `Invalid` before (the refusal) and after (the refusal, and
  for the two damaged files and `x509_algorithm_unsupported.jpg` their
  failure too), now with their signature code.
- `composer check`: 2,176 passed, 1 skipped.
