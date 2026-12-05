# Step 580 — Reading C2PA 2.5: §12 and §13 (cryptography and trust)

*2026-12-05.* The second step of the 2.5 reading (plan in step 579). Docs
only: nothing in `src/` moves.

## What was read

2.5 §12 (hashing, binding to content, digital signatures; 2.4 §9 and §13)
and §13 (trust model; 2.4 §14), section by section against today's 2.4
page, through a scratch script that prints, per 2.5 section, the
paragraphs that differ once section numbers are taken out. 26 of the 42
sections differ. The 53 rows of the 2.4 reading in those sections that did
not carry over were read again; seven rules are new.

## What 2.5 changed, and what it means here

- **Text only** in most rows: RFC 8152 became RFC 9052, "live video"
  became "live media", "time-stamp" became "time stamp".
- **ECDSA curve pairing.** 2.4 required any curve under any ECDSA
  algorithm; 2.5 pairs them and lets a validator refuse other pairings.
  This verifier has refused crossed pairings since step 422: the *by
  design* row becomes *covered*.
- **New algorithms.** ESP256/384/512 (RFC 9864) and ML-DSA (RFC 9964).
  ML-DSA is SPEC-092 (opt-in). ESP is not supported here, and `c2pa-rs`
  0.92.1 has no ESP identifier either: stricter than 2.5, equal to
  `c2patool`. Recorded as *partial*.
- **TSA anchor dates** (§13.4.2) were already read in step 418 (SPEC-079
  amendment 4): covered for `notAfter`, `notBefore` by design as for
  signers.
- **New hard bindings and formats** (structured text, append-only text,
  multi-asset): the formats are not opened here, and how a validator
  treats them is §14 and §16, read in steps 581 and 582. The multi-asset
  hash now sits *beside* the hard binding rather than reading as a fallback
  after it fails: issue #7 is read again in step 582.

## Two candidates, both stricter than 2.5

- **S1.** §13.5.1.1 now limits the certificate profile to claim signing
  certificates ("does not apply to TSA, OCSP or CA certificates in
  certificate chains"). Since step 327 this verifier applies it to every
  certificate above the leaf too, on 2.4's "all certificates". `c2patool`
  trusts an RSA-1024 intermediate (step 434).
- **S2.** §13.2 and §13.5 treat label 33 and `"x5chain"` as one
  credential and use 33. With 33 protected and `"x5chain"` unprotected,
  `c2patool` 0.29.0 uses the protected chain (step 560) and this verifier
  refuses the signature as two credentials (SPEC-047 amendment 2). The
  reverse case would let an unsigned chain decide and stays refused.

Neither can produce a wrong `Valid` or `Trusted`. Each is a decision for
Maurice, not part of the reading.

## Measured and reasoned

- Measured: the section diff (scratch script over the two pages of
  2026-12-05); `c2pa-rs` 0.92.1's source searched for ESP identifiers
  (none); the existing tests named in the rows.
- Read: `CoseSign1::findChain()`, `PublicKey` (ML-DSA parameters),
  SPEC-079 amendment 4, step 560's table.
- Reasoned: that 2.5's sentence on time-stamp and OCSP signers inside a
  profile it says does not apply to them still applies, because it names
  them.

The line numbers of step 579's scratch list had shifted by one after the
pointer added to `docs/reading-c2pa-2.4.md`; the rows were looked up again
by content, and two that the shifted list had skipped (9.2.6, 13.2.5) are
in.
