# Step 586 — C2PA 2.5: S3 and S4 measured, the four decisions

*2026-12-05.* Docs only. The reading of 2.5 (steps 579 to 585) left four
open points. Two needed a measurement first; this step records it, and
the decisions taken on all four.

## S3 — a redacted assertion kept as a zeroed box

C2PA 2.5 §14.10.3 allows a redacted assertion to stay in the store, its
content replaced by one UUID content box holding the C2PA Redaction UUID
(`CAA98EEE-9D4D-F80E-86AD-4DFFCA263973`) and only zero bytes, and says a
validator shall accept it.

The probe: in `tests/Fixtures/redactions/redacted-with-action.png`, an
80-byte assertion box of that shape was planted at the redacted label in
the parent manifest. To keep the store's length, and so every hash and
signature, the child's COSE `pad` (an unprotected header, outside the
signature) was shortened by the same 80 bytes. A control plants the same
box with one non-zero byte. Probe files (SHA-256): zeroed `11e94815…`,
control `8ada1767…`; not committed. A fixture maker comes with the
amendment that builds S3.

`c2patool` 0.29.0 says `Trusted` for the zeroed box and
`assertion.notRedacted` for the control. This verifier says `Invalid` for
both: it hashes a box declared redacted, and it counts the UUID's sixteen
bytes as content.

## S4 — several stores, several text wrappers

The existing fixtures were run through `c2patool` 0.29.0 (containers) and
the text-enabled `c2patool` 0.28.1 (text). For containers neither tool
says "no manifests", as 2.5 would: `c2patool` refuses the file or reads
one store and fails its hash; this verifier refuses it. For text,
`c2patool` says "No claim found" for two wrappers and for every wrapper
that does not decode, as 2.5 does; this verifier says `Invalid`. A length
field one byte too long is `Valid` in `c2patool`, `Invalid` here, and no
manifests in 2.5.

## The decisions (Maurice, 2026-12-05, as advised)

- S1: keep the certificate profile above the signer (stricter, by design).
- S2: follow 2.5 for label 33 protected beside an unprotected `"x5chain"`.
- S3: follow 2.5: accept the zeroed Redaction UUID box.
- S4: containers unchanged; text with two wrappers or a wrapper that does
  not decode becomes "no manifests"; the length-too-long case stays
  `Invalid`.

S2, S3 and the text part of S4 are each built in a step of their own,
with a spec amendment and tests seen red.

## Measured and reasoned

- Measured: both tools on the S3 probe and its control, with
  `tests/Fixtures/redactions/probe-root.settings.json`; both tools on the
  two-store container fixtures and the text fixtures.
- Read: `c2pa-rs` `store.rs` (the zero-content check and its test of a
  zeroed box), `HashedUriCheck::notRedacted()`.
