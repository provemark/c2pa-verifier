# Step 649 — the X.509 identity's revocation (SPEC-096 build 6)

**What.** The certificate that signs an X.509 identity can be revoked by its
issuer. CAWG Identity Assertion 1.4 §8.2.2.3 asks the validator to find out,
for the named actor's certificate and for every CA certificate of its chain.
This verifier never asks an OCSP responder (decision 3). It reads only the
responses the file holds: those stapled in the identity's own `rVals` header,
and those of certificate-status assertions in the store. The codes:

- the named actor revoked: `cawg.identity.credential_revoked`, a failure,
  the file `Invalid`;
- good: `cawg.x509.ocsp.not_revoked`;
- unknown: `cawg.x509.ocsp.unknown`;
- nothing that settles it: `cawg.x509.ocsp.skipped` ("the validator chose
  not to perform an online OCSP check", §8.2.2.3.2). It is given beside
  `unknown` too, and on every X.509 identity with nothing stapled;
- a CA of the chain revoked: `cawg.x509.credential.untrusted`, and the
  identity is rejected, so it gets no outcome.

Without this step, a revoked certificate would give a wrong
`cawg.identity.trusted`.

**How.**
- `OcspCheck::readings()` reads and verifies the stored responses, without
  judging them:
  - the stapled ones, then at most four of the certificate-status
    assertions';
  - each is matched to the certificate and its issuer by CertID, and its
    signature is verified under that issuer's responder. Those are
    SPEC-030's own `usable()` checks, and they cover RFC 6960 §3.2's four
    requirements and §4.2.2.2's authorized responder.
  - It returns the usable responses and the reason for each one that is not.
  - The claim signer's check (`stored()`) is untouched.
- `X509IdentityCheck::revocation()` judges those responses by §8.2.2.3.1:
  - **Which issuer.** For a trusted certificate, the issuer the chain walk
    verified; otherwise x5chain's second certificate. This is how SPEC-030
    reads a signer's (amendment 5). An issuer that only its own signature on
    the actor proves gives no good (amendment 6).
  - **Revoked.** A revocation at or before the attested time (or the
    validation time without one) rejects the identity. That holds in any
    order of responses and however old the response is, and not for
    removeFromCRL.
  - **Good** (or removeFromCRL) needs three things:
    - the identity's trusted time stamp (its own `sigTst2`, else the
      manifest's, as step 648 determines);
    - a validation time no earlier than thisUpdate;
    - an attested time before nextUpdate (or producedAt + 24 hours).
- `trust()` walks the chain a second time when the identity has `rVals`,
  this time offering it the header. SPEC-066 reads a response about a CA
  that way. If the second walk is no longer trusted, a CA is revoked: the
  identity is rejected.
- `rVals` is taken from the unprotected header, else from the protected one.
- The Verifier passes `OcspCheck::assertionResponses()` to the identity
  check.
- The refusal for `rVals` is lifted. `X509IdentityCheck::unvalidated()` is
  gone, because nothing in an X.509 identity's signature is refused any more.

**Three readings of the text, each in the fail-closed direction.**
1. §8.2.2.3.1 asks a revoked response to meet the same time conditions as a
   good one, and it has no rule for a stapled response without a time stamp.
   Here a revocation counts as SPEC-030 counts it for a signer:
   - once made, it stands;
   - without a time stamp, it is judged at the validation time;
   - and §8.2.2.3.2 likewise says "considered revoked" for a revoked
     response without a valid time stamp.

   The alternative, `skipped`, would let a certificate that a verified
   response says is revoked give `cawg.identity.trusted`.
2. §8.2.2.3.1 says a good response that meets its conditions establishes
   "not revoked", and only "otherwise" a revoked one revokes. Here a revoked
   response wins over a good one, whatever the order.
3. A revocation after the attested time is not one "at the time of signing".
   §8.2.2.3.2 says so explicitly. With the time stamp such a response settles
   nothing (`skipped`); without the time stamp it revokes (the same file,
   `x509-ocsp-later.png`).

Maurice confirmed all three readings on 2026-12-25.

**The files.** `bin/make-x509-identity-variants.php` makes eight more files.
- **The responses:** made with `openssl ocsp`, signed by the issuer itself,
  without certificates, valid for ten years. They are put in the identity's
  unprotected header the way step 648 puts in the token, in the room of
  `pad1` and the claim signature's `pad`.
- **With `x509-tst.png`'s token:**
  - good;
  - revoked a second before the time stamp;
  - unknown;
  - revoked a day after the time stamp;
  - removeFromCRL.
- **Without a time stamp:**
  - good;
  - revoked;
  - the intermediate revoked by the root.
- `x509-ocsp-good.der` is the good response alone, for the test of a
  certificate-status assertion.

**Measured.**
- `c2patool` 0.29.1 on the eight files under five settings: `Trusted` under
  `x509-cawg` and `x509-cawg-tsa`, the revoked ones included, and no
  `cawg.x509.ocsp.*` code. `c2pa-rs` 0.92.1 reads no revocation for a CAWG
  identity: `rVals` is read only in `crypto/cose/ocsp.rs`, for the claim.
  That is an absent check, not a deliberate choice, so this verifier follows
  the text.
- The well-formedness of the files is confirmed independently: `c2patool`
  gives `assertion.hashedURI.match` for the identity and
  `cawg.x509.signature.validated`.
- All files were made again with one run of the generator. On the 16 older
  files `c2patool` gives the same state and the same codes as before (80 of
  80 runs).
- Tests:
  - red before green: 9 of 9;
  - three tests added after the code, each seen red under its mutation;
  - eight mutations, all caught (one only after a test was sharpened).
- Corpus before/after (`tests/Fixtures`, the clock 2026-12-20): 9,130 runs
  a side, no state moves. Thirty-one files differ in their report: every
  X.509 identity gains `cawg.x509.ocsp.skipped`, and nothing else changes
  (checked on `C_with_CAWG_data.jpg`, `pad1_invalid.jpg`, `x509-es256.png`).
  At that clock the new files are `Invalid` on both sides: their
  certificates begin on 24 December.
- `composer check`: 2,232 passed, 1 skipped.

**Not covered by a file.** The Verifier passing the store's
certificate-status responses is tested only through `check()` directly:
no file here has an X.509 identity and a certificate-status assertion
together. The same holds for a good response from an issuer that only its
signature proves. Online OCSP (`cawg.x509.ocsp.inaccessible`) is out by
decision 3.
