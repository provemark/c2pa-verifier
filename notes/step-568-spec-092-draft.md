# Step 568 — SPEC-092 drafted: ML-DSA claim signatures, opt-in

*2026-12-04. A draft spec only; no code.*

After step 566 showed that PHP can verify ML-DSA, Maurice chose a middle
way: build it now, off by default, behind an explicit option, and make it
the default only once `c2patool` verifies ML-DSA too. SPEC-092 is that
spec, as a draft for his approval.

## What was read and measured for it

- **C2PA 2.5** §12.3, §12.3.1, §13.5.1.1, §14.7 and §14.8.2 (fetched
  2026-12-04). ML-DSA-44/65/87 are on the allowed list with COSE
  identifiers −48, −49 and −50, and validators *shall* support the allowed
  list. The signing certificate profile accepts `id-ml-dsa-*` with the
  parameters absent. Nothing is said about a context string or HashML-DSA.
  Appendix D (status codes) was not read.
- **RFC 9964** (May 2026): pure ML-DSA (FIPS 204 Algorithm 2); `ctx` MUST
  be empty; HashML-DSA not registered. Key and signature sizes are given in
  a table, without a MUST to reject other lengths.
- **NIST ACVP** `ML-DSA-sigVer-FIPS204`: of its cases, only 4 are pure with
  an empty context (all invalid). The rest use a context or the internal
  interface, which PHP's `openssl_verify` cannot call. Not usable as the
  main check.
- **Wycheproof** `mldsa_{44,65,87}_verify_test.json` (C2SP, Apache-2.0):
  610 cases with an empty context, valid and invalid, each with the public
  key as DER. Run through `openssl_verify(..., 0)`:
  - PHP 8.5.12 / OpenSSL 4.0.3: 610 of 610 agree (173 + 203 + 234; the 4
    keys per set with a wrong length are refused, as expected);
  - PHP 8.3.36: every invalid case false, every valid case false too, so
    no wrong true and no working ML-DSA.
- OpenSSL's long names for the certificate signature algorithms are
  `ML-DSA-44/65/87`; an ML-DSA SubjectPublicKeyInfo is the OID without
  parameters and a BIT STRING of the key length plus one byte.

## What the draft decides, and leaves open

Nine acceptance criteria: off changes nothing (corpus before/after), on
verifies all three parameter sets, the Wycheproof vectors agree, and
tampered, mismatched, malformed and unavailable cases fail closed. Out of
scope: ML-DSA by default, time-stamps and OCSP signed with ML-DSA,
HashML-DSA, ESP256/384/512, and a pure-PHP ML-DSA.

Five open questions, two of them blocking: how a caller turns it on (one
`Verifier` option is proposed), and how the signed fixtures are made
without this repository ever signing (a throw-away script outside it,
keys deleted, as for the existing probe fixtures).

New public symbols make it a minor (0.12.0).
