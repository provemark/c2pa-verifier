# Step 627 — The issuer's trust (SPEC-095 amendment 4)

2026-12-19.

## What it is

After the key and the signature (step 626), CAWG Identity Assertion 1.2
§8.1.5.2.3 ends with one more check: is the issuer one the validator trusts?
§8.1.5.1 asks a validator to keep a list of trusted identity claims
aggregators. If the issuer is not on it, the code is
`cawg.ica.untrusted_issuer`, a failure (§8.1.5.6). If the whole process ran
without a failure, the validator gives `cawg.ica.credential_valid`
(§8.1.5.5).

## The decision

The spec calls `untrusted_issuer` a failure, but does not say what that does
to the asset's state; C2PA 2.5 §13.3 does. There an untrusted signer
(`signingCredential.untrusted`) is also a failure code, and the manifest is
`Valid`, not `Trusted`, and not `Invalid`. The maintainer chose to treat an
untrusted issuer the same way:

- it is listed among the failures, and no `credential_valid` is given;
- the state is at most `Valid`, never `Trusted`;
- it does not make the state `Invalid`, which stays for broken or forged
  credentials.

`c2patool` 0.29.1 makes `untrusted_issuer` informational and can report
`Trusted` for a file whose issuer nobody listed; this verifier cannot. The
earlier decision (SPEC-095 open question 1, informational as `c2patool`)
predates the rule to follow the specification strictly and is superseded.

## What changed

- `TrustAnchorSet::$icaIssuers` keeps the `trusted_ica_issuers` of a
  `"cawg"` entry (a new contract property; SPEC-031 amendment 7). A
  non-empty list on another kind now refuses the settings instead of being
  dropped.
- `IcaCredentialCheck` compares the issuer DID as the exact string, last in
  §8.1.5.2.3 (after the key, before the signature), for every DID of a
  supported method, `did:web` included. The explanation names the issuer,
  so a user knows what to list.
- `credential_valid` only when there is no ICA failure, no failure on the
  assertion's envelope, and nothing this verifier does not validate yet (a
  `sigTst2`, a `credentialStatus`).
- `ValidationResult` treats `untrusted_issuer` as it treats
  `signingCredential.untrusted`.

The `general.error` refusal stays: no verdict moves in this step. Lifting it
is the next step.

## Measured

- `tests/Unit/Cawg/IcaTrustTest.php` (7 tests): all red before, green
  after. A first version of the verifier test passed without the verifier
  passing the list on; it was rewritten to read the issuer from the
  explanation and list it.
- Twelve mutations, all caught.
- The step-625 and step-626 tests leave the two new codes out; three older
  tests that enumerate the success codes take `credential_valid` in.
- The corpus before (step 626) and after, with and without
  `tests/Fixtures/trust/full.settings.json`: 2,552 runs a side, no state
  moved; 20 files gained `untrusted_issuer` (every ICA image whose issuer is
  a DID of a supported method), with both settings.
- `composer check` (exit 0) and `pest --parallel`: 2,017 passed, 1 skipped.
