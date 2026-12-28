# Step 663: who signed, with a state per identity

**Date:** 2026-12-28. **Spec:** SPEC-097 AC5, AC6; amendment 3.

## What this step does

`VerificationReport::identities()` returns one `IdentityReport` per CAWG
identity assertion the verifier checked. Each one holds:

- which assertion it is: the manifest label, the assertion label, and the
  `sig_type`;
- its own state: `Trusted`, `Valid` or `Invalid`;
- who it names:
  - an identity claims aggregation credential gives the issuer's DID,
    `validFrom` and `validUntil`, and one `VerifiedIdentity` per verified
    identity (type, name, username, address, uri, verifiedAt, method,
    provider id and name);
  - an X.509 identity gives its leaf's O, CN and serial;
- the roles from `signer_payload`.

A caller that shows a name can now show next to it whether that name was
checked. The JSON report from steps 661 and 662 shows the content, but leaves
the state to the status codes around it.

## The state

The state is built from the statuses of the identity's own checks (its
envelope and its credential) and from the outcome of the C2PA validation
before any CAWG code. That outcome is the flag the checks already take
under §9.4.6. The verifier holds both, so it builds the list, and the
report carries it.

- **ICA:**
  - `Trusted` with `cawg.ica.credential_valid` and no failure;
  - `Valid` when the only failure is `cawg.ica.untrusted_issuer`
    (SPEC-095 amendment 4);
  - otherwise `Invalid`.
- **X.509:**
  - `Trusted` with `cawg.identity.trusted` and no failure;
  - `Valid` with `cawg.identity.well-formed` when there is no failure, or
    when the only failure is `cawg.x509.credential.untrusted`;
  - otherwise `Invalid`.
- **Any other `sig_type`, or an envelope that cannot be read:** `Invalid`.
- **When the C2PA validation failed:** `Invalid`, always.

The X.509 `Valid` with only an untrusted certificate is amendment 3. AC5
said "no failure", but SPEC-096 Q1 (decided 2026-12-24) makes an
untrusted certificate a failure that leaves the file `Valid`. Read
literally, AC5 would call that identity `Invalid` in a `Valid` file.

The C2PA rule matters for a case that was measured.
`ica-ed25519-pixel.png` checked without settings shows only
`cawg.ica.untrusted_issuer` on the identity, although the content changed.
From its own codes alone the identity would be `Valid`; with the C2PA
outcome it is `Invalid`.

## Order and content (amendment 3)

The identities come in the order they are checked: the active manifest's
first, then those of each manifest the ingredient graph reaches. An
identity nothing reaches is not checked, so it is not listed.

For an identity this verifier cannot read (AC6), only `manifest`, `label`
and `sigType` are filled. `sigType` is empty when the envelope does not
parse. No content comes from bytes that were not read.

## Measured

- Red first: 17 new tests failed before the code.
- Six mutations, all caught:
  - the C2PA failure ignored;
  - an untrusted X.509 certificate not accepted as `Valid`;
  - the well-formed condition dropped;
  - `Trusted` without the outcome code;
  - only the envelope's statuses used;
  - no verified identities.
- Over the corpus, at clock 2030-01-01, with no settings, with the ICA
  list, and with the CAWG X.509 anchor: 276 identities.
  - X.509: 11 `Trusted`, 42 `Valid`, 43 `Invalid`.
  - ICA: 13 `Trusted`, 26 `Valid`, 123 `Invalid`.
  - 15 unread and 3 of another `sig_type`, all `Invalid`.
  - None is `Trusted` or `Valid` in a file whose C2PA validation failed,
    and none is `Trusted` with a failure of its own. The first run of that
    probe flagged four identities in `ica-two-hash.png` and
    `ica-two-cycle.png`. That was the probe's fault: it counted
    `signingCredential.untrusted` as a C2PA failure. The four are an
    identity whose only failure is an untrusted issuer, beside a second
    identity that fails.
- The JSON report before and after over 1,294 files: unchanged.
- The contract: 281 → 304. `IdentityReport` adds 12 members,
  `VerifiedIdentity` 10, and `VerificationReport::identities()` 1.
- `composer check`: 2,381 passed, 1 skipped.
