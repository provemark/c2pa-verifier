# Step 650: SPEC-096 closed — bounds, the encoding of `signer_payload`, and the manifest's time stamp

**Date:** 2026-12-26. **Spec:** SPEC-096, build 7 of 7 (AC9, AC11),
amendment 1; status `implemented`.

## What this step does

The last of seven steps for CAWG's X.509 identity (`cawg.x509.cose`, CAWG
Identity Assertion 1.4 §8.2). It changes no code in `src/`. It pins what the
earlier steps already do, measures the two questions left open, and fills
the spec's Traceability.

- **AC11, bounds.** The identity's `COSE_Sign1` is read by the same
  `CoseSign1::fromBytes()` as a claim's, so the same limits hold:
  - 16 certificates in `x5chain`;
  - 16,384 bytes per certificate;
  - 65,536 bytes of protected header.

  Over any of them the identity is `cawg.x509.signature.mismatch`, the
  bound named, and nothing further is checked. Its `rVals` is read by
  SPEC-030's `OcspCheck`: 4 responses, 65,536 bytes each. Over either limit
  it is read as none: `cawg.x509.ocsp.skipped`, the limit named, as SPEC-030
  AC10 does for a claim. `tests/Unit/Cawg/X509BoundsTest.php` puts each
  bound in a crafted `COSE_Sign1`, or in the `rVals` of a real file. The
  identity's signature stays valid there, since that header is unprotected.
- **AC9, `c2pa-rs`'s images.** Pinned since step 646
  (`X509TrustTest`, `X509SignatureTest`); this step adds one assertion about
  their encoding (below).
- **Amendment 1**, from two measurements (below).

## Measured

**The encoding of `signer_payload`** (decision 6). §8.2.1 tells the
generator to serialize `signer_payload` in core deterministic encoding
(RFC 8949 §4.2.1). Decision 6 proposed refusing bytes that are not, as
`cawg.identity.cbor.invalid`, "to measure first on `c2pa-rs`'s images". A
scratch walker over the held bytes checked:
- shortest heads;
- no indefinite lengths;
- map keys in the bytewise order of their encodings.

Not one identity passes:
- `C_with_CAWG_data.jpg` and the seven `cawg.x509.cose` images of
  `validation_method/`;
- the 24 files of `tests/Fixtures/x509/`, made by `c2patool` 0.29.1.

The fault is the same in each: `referenced_assertions` (head `0x75`) comes
before `sig_type` (head `0x68`). That is the field order of `c2pa-rs`'s
`SignerPayload` struct. In `extra_assertion_claim_v1.jpg` a hashed URI also
has `url` before `alg`.

Read in `c2pa-rs` 0.92.1: it signs and verifies over its own re-encoding of
the decoded struct (`x509_credential_holder.rs`,
`x509_signature_verifier.rs`). It never looks at the held bytes, and nothing
in its code calls the order a choice.

Refusing these bytes would make every X.509 identity in existence
`Invalid`. Maurice decided not to refuse them, and SPEC-096 amendment 1
strikes that half of decision 6. The reasons:
- §8.2.1 is the generator's rule. For the validator, §8.2.2.1 asks only
  that `signer_payload` be unchanged. The signature over exactly the bytes
  that are read proves that.
- This verifier interprets those same bytes, so a second encoding has
  nothing to hide behind.
- The claim and standard assertions are treated the same way (C2PA 2.4
  §10.1, §18.1; SPEC-006).

`X509SignatureTest` now pins the order on `C_with_CAWG_data.jpg`, and pins
that no `cbor.invalid` follows from it. Under a mutation that refuses the
order, that test went red.

**The manifest's time stamp** (left open in step 648). `c2patool` 0.29.1
gives no `cawg.x509.time_stamp.*` code in two cases:
- `C_with_CAWG_data.jpg`, whose manifest has a validated time stamp
  (`timeStamp.validated`);
- any run-time file without the identity's own `sigTst2`.

It gives them only for an identity's own token. `c2pa-rs` remaps the C2PA
codes of the identity's own COSE check only (`x509_status_remap.rs`). The
claim in step 648's note, that `c2pa-rs` gives `.trusted` and `.validated`
for the manifest's time stamp, was reasoned and is wrong. There is no
difference to record.

**Correction to step 645's note.** It says `c2pa-rs` writes
`signer_payload` "in core deterministic encoding". It does not (above). The
signature does verify over the held bytes, as that note measured.

**Tests.**
- The seven bounds tests went green at once, since the bounds were
  inherited. Each was then seen red under a mutation of the identity's use
  of them:
  - the three `COSE_Sign1` limits lifted in `X509IdentityCheck` (three
    tests red);
  - `maxResponses: 100` (one red);
  - `maxResponseBytes: 200000` (one red).

  A first mutation of the size limit at the wrong line of `OcspCheck` (the
  certificate-status path) left all green. That showed the stapled path
  checks the limit in `responseBytes()`; the mutation was moved there.
- `composer check`: exit 0, 2,240 passed, 1 skipped; `php bin/spec-check.php`: 97 specs, 152 test files, SPEC-096 `implemented`.
- No code in `src/` changed, so no corpus run.

## Reasoned, not measured

From `c2pa-rs`'s re-encoding: an identity signed in true deterministic
order would be `cawg.x509.signature.mismatch` in `c2patool` and validate
here. So would one with a key in `signer_payload` that `c2pa-rs`'s struct
drops. No such file exists to measure; `docs/comparison.md` says so.

## Not done

The `c2pa-rs` writer's order is a fault against §8.2.1. It is noted for a
report and not reported (Maurice decides when).
