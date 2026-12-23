# Step 637 — CAWG Identity Assertion 1.3 and 1.4, read against 1.2

Date: 2026-12-23. Documentation only: no code, no verdict changes.

## Why

SPEC-095 cites CAWG Identity Assertion 1.2 (DIF ratified 2025-12-15).
cawg.io lists two later ratified versions. The CAWG parts still to build
(the X.509 credential, `sigTst2`, revocation, the `expected_*` fields,
references and cycles, the aggregator list, the identity in the report)
each get their own spec. Before writing them, this step finds out what the
later versions change, and which version to pin.

## What was read (measured)

The three versions as published on cawg.io on 2026-12-23. Each page was
turned into plain text and compared paragraph by paragraph (`difflib`,
Python). The texts stay outside the repository. SHA-256 of the HTML pages:

| version | ratified by DIF | URL | SHA-256 |
|---|---|---|---|
| 1.2 | 2025-12-15 | `https://cawg.io/identity/1.2/` | `66ba3e13…55ce9a` |
| 1.3 | 2026-08-17 | `https://cawg.io/identity/1.3/` | `403d4918…798832` |
| 1.4 | 2026-12-09 | `https://cawg.io/identity/1.4/` | `880fea74…64922d` |

cawg.io marks 1.4 as current. Its own summary: 1.3 "differs from version
1.2 primarily in the removal of `expected_countersigners` and similar
fields and in changes in how CAWG X.509 validation is reflected in status
codes"; 1.4 "differs from version 1.3 only in the extension of the interim
trust list additions to 31 December 2027 and two minor clerical
corrections". The comparison found more than that summary names (the
`url` of a status code, the X.509 trust outcome).

## The differences, and what each touches

### A. What is built (SPEC-095, the identity claims aggregation credential)

1. **The ICA rules did not change.** §8.1 (§8.1.2 to §8.1.5.6) is the same
   text in 1.2, 1.3 and 1.4, with the same section numbers. The only edits
   there are references to newer C2PA versions (§8.1.4.1 now names the
   algorithms of C2PA 2.4 §13.2 "or any subsequent version", where 1.2 named
   2.2) and, in 1.4, a corrected `cawg.crypto_wallet` entry in example 6.
   §5.1.1, §5.2, §6.2, §7.1 and §9.4.6 keep their numbers and rules; only
   the C2PA section numbers they cite moved (for instance the well-formed
   manifest is C2PA §14.3.4, was §14.3.2). Every check SPEC-095 builds holds
   in 1.4 as written. Reasoned from the comparison; the test suite is not
   affected.
2. **The `url` of a status code** (§7.2). 1.2: "MUST always be the label of
   the identity assertion". 1.4: "MUST be a JUMBF URI reference to the
   identity assertion", for example
   `self#jumbf=/c2pa/urn:c2pa:…/c2pa.assertions/cawg.identity__1`. This
   verifier already gives that form (`src/Cawg/IdentityEnvelopeCheck.php`;
   measured on `tests/Fixtures/ica/ica-ed25519.png`), as does `c2patool`
   0.29.1 (`tests/Fixtures/c2patool/c2pa-rs/C_with_CAWG_data.json`). Under
   1.2 that was a deviation; under 1.4 it is the rule.

### B. What is still to build

3. **The `expected_*` fields are gone** (1.3 §5.2, "Historical fields").
   `expected_partial_claim`, `expected_claim_generator` and
   `expected_countersigners` were "never adopted in practice", and
   "Validators and other consumers MUST ignore these fields if they are
   encountered". §6.1.1–§6.1.4, §7.1.1–§7.1.3 and their five
   `cawg.identity.*` codes are removed; §9 says no mitigation is defined
   now. This verifier refuses an identity assertion with any of them
   (`general.error`, `src/Cawg/IdentityRefusal.php`, SPEC-095 AC8). Under
   1.4 that is too strict: the fields must be ignored. `c2pa-rs` 0.92.1 never
   read them (`signer_payload.rs`: "TO DO: Add expected_* fields"). No
   fixture here carries them (measured, `grep -rl` over `tests/Fixtures`).
   So this item of the plan becomes a small change in SPEC-095, not a spec
   of its own.
4. **The `cawg.x509.cose` credential is now written out** (1.3 §8.2.2).
   1.2 said only "follow C2PA §15.5–§15.7 with adaptations". 1.3 spells out
   the signature, the time stamp (§8.2.2.2: only `sigTst2`, one token; its
   faults are informational and the time stamp is ignored), the "claimed
   time of signing" (`iat`, MAY), and revocation by OCSP (§8.2.2.3), with
   its own codes: `cawg.x509.algorithm.unsupported`,
   `cawg.x509.credential.trusted` / `.untrusted`,
   `cawg.x509.signature.validated` / `.mismatch` / `.inside_validity` /
   `.outside_validity`, eight `cawg.x509.time_stamp.*` and
   `cawg.x509.time_of_signing.*` codes, and four `cawg.x509.ocsp.*` codes.
   `c2patool` 0.29.1 uses these names (measured with `strings` on the
   binary). It also has `cawg.x509.credential.invalid`, which 1.3 and 1.4 do
   not define.
5. **An X.509 signer without a chain of trust is no longer rejected** (1.4
   §8.2.2.1). 1.3: "the identity assertion MUST be rejected with …
   `cawg.x509.credential.untrusted`". 1.4: the validator issues that code,
   it "does not, on its own, reject the identity assertion", validation
   continues, and an otherwise sound assertion gets `cawg.identity.well-formed`
   beside it. This matches how this verifier treats an ICA issuer that is
   not listed (`cawg.ica.untrusted_issuer`, the state stays `Valid`, step
   627).
6. **The interim X.509 trust rules** (§8.2.4.1, an S/MIME certificate with
   `id-kp-emailProtection` accepted): valid for assertions made on or before
   31 March 2027 in 1.2 and 1.3, 31 December 2027 23:59:59 UTC in 1.4.
7. **Network traffic** (1.3 §7.2 and a new non-normative section). A new
   failure code for a credential that can only be validated by fetching
   material, when the validator is configured not to. The text is not
   consistent: the table names it `cawg.identity.network_traffic_blocked`,
   the prose says a validator "SHOULD use the status code
   `cawg.identity.network_traffic_required`" (both still so in 1.4,
   measured with `grep`). This verifier never fetches, so the code applies
   to a `did:web` without a given document (now `cawg.ica.did_unavailable`)
   and to revocation by `credentialStatus`, which needs the network.
   `c2patool` 0.29.1 has neither name (it fetches).
8. **"Archival-quality credential"** (1.3 §3.3.1), a new definition with a
   "TO DO: Open questions" note. It sets a duty for whoever specifies a
   credential, not a check for a validator. Nothing to build.

## Proposal (reasoned)

- **Pin CAWG Identity Assertion 1.4** for every CAWG spec from now on. It is
  the current ratified version, `c2patool` 0.29.1 already uses its X.509
  codes, and for the ICA it changes no rule.
- **SPEC-095 gets an amendment** to cite 1.4, record that the ICA rules and
  section numbers are unchanged, and that the `url` form is now the rule.
  Explanations that name "CAWG 1.2 §…" (32 places in `src/Cawg/`) would then
  name 1.4; the section numbers stay.
- **The `expected_*` fields are ignored** (point 3), in a step of its own
  with tests, since a file that was `Invalid` can then be `Valid`.
- **Two choices for Maurice**, each when its spec comes:
  the name of the network code (point 7: `_blocked` from the table or
  `_required` from the prose, and whether it replaces or joins
  `cawg.ica.did_unavailable`); and what to do with `c2patool`'s
  `cawg.x509.credential.invalid` (point 4), which the specification does not
  define.

The plan after this step, in order: the 1.4 amendment to SPEC-095; the
`expected_*` fields ignored; then `cawg.x509.cose` (now with its own codes,
the 1.4 trust outcome and the interim date of 1.4); `sigTst2` for the ICA;
revocation; references and cycles; the aggregator list and the schema
check; the identity in the report; the other CAWG assertions.

## Decision

Maurice, 2026-12-23: CAWG Identity Assertion 1.4 is pinned for all CAWG
work from here on.
