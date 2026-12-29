# SPEC-096: The identity of the signer — a CAWG identity assertion with an X.509 certificate

| Field      | Value                                             |
|------------|---------------------------------------------------|
| Status     | implemented                                       |
| Author     | Maurice van Loon                                  |
| Approved   | Maurice van Loon, 2026-12-24                      |
| Supersedes | —                                                 |

> Lifecycle: `draft` → maintainer approves → `approved` → tests-first →
> `implemented` (Traceability filled). No implementation code while `draft`.
> Only the Traceability section of an `approved` spec may change without a new
> approval; everything else needs a proposed amendment.

## Problem

A CAWG identity assertion names an actor (a person or an organisation) and
binds them to a list of assertions in a C2PA manifest. It does so with one of
two credentials. The identity claims aggregation credential is validated
since SPEC-095. The other is `cawg.x509.cose`: the named actor signs the
assertion's `signer_payload` with their own X.509 certificate, as a C2PA
claim generator signs a claim (CAWG Identity Assertion 1.4 §8.2, pinned by
SPEC-095 amendment 9).

This verifier refuses every `cawg.x509.cose` assertion today
(`general.error`, SPEC-095 AC8): the file is `Invalid` whatever the
assertion holds. It is the CAWG credential `c2pa-rs` writes in its own
examples (`C_with_CAWG_data.jpg`, seven of its `validation_method` images),
and the one CAWG 1.4 §8.2.4.1 opens to S/MIME certificates of news
publishers until 31 December 2027.

What goes wrong without it: a sound identity assertion cannot be told from a
broken one, and a verifier that would accept it without these checks would
call a forged identity valid.

## Scope

**In scope** (CAWG Identity Assertion 1.4)

- **The assertion** with `signer_payload.sig_type` `cawg.x509.cose` (§8.2),
  its envelope as SPEC-095 AC7 and amendment 12 check it, in the active
  manifest and every manifest the graph reaches, an `__n` instance included.
- **The COSE signature** (§8.2.1, §8.2.2.1): a `COSE_Sign1` whose payload is
  `signer_payload` in CBOR core deterministic encoding (RFC 8949 §4.2.1),
  detached or attached as C2PA §13.2 allows for a claim; the algorithm on the
  allowed or deprecated list of C2PA §13.2, else
  `cawg.x509.algorithm.unsupported`; the signature checked with the end-entity
  certificate of `x5chain`, `cawg.x509.signature.validated` or
  `cawg.x509.signature.mismatch`. The certificate profile of C2PA §14.5
  (SPEC-015 and its amendments) applies to the named actor's certificate.
- **Trust** (§8.2.2.1, §8.2.4): a chain from the certificate to an anchor of
  a `"cawg"` entry in the trust settings (SPEC-031), with the EKU
  `id-kp-documentSigning` (1.3.6.1.5.5.7.3.36), and the entry's `notBefore` /
  `notAfter` if it has them; `cawg.x509.credential.trusted` or
  `cawg.x509.credential.untrusted`.
- **The interim trust model** (§8.2.4.1): until 31 December 2027 23:59:59
  UTC, or for an assertion a trusted time stamp places on or before that
  moment, a certificate with `id-kp-emailProtection` and one of the six
  S/MIME certificate policies of §8.2.4.1 is accepted too, under a `"cawg"`
  anchor. The lists §8.2.4.1 names (Mozilla's S/MIME roots, IPTC's) are the
  caller's to give as `"cawg"` anchors; nothing is fetched.
- **Time** (§8.2.2.2): a `sigTst2` header in the identity assertion's
  `COSE_Sign1`, one token, validated as SPEC-016/SPEC-017 validate the claim's
  (TSA trust, imprint over the `COSE_Sign1` signature, validity), with the
  `cawg.x509.time_stamp.*` codes, every fault informational and the time
  stamp then ignored; otherwise the C2PA manifest's own trusted time stamp
  (§8.2.2.2.1, the time-stamp mapping; SPEC-064 for a time-stamp assertion); otherwise the validation time:
  `cawg.x509.signature.inside_validity` or `.outside_validity`. A `sigTst`
  (v1) is never accepted (§8.2.1, §8.2.2.2).
- **Revocation** (§8.2.2.3): OCSP responses stapled in the identity
  assertion's `rVals`, and those of certificate status assertions in the
  store, judged as SPEC-030 judges the claim signer's:
  `cawg.x509.ocsp.not_revoked`, `cawg.identity.credential_revoked`,
  `cawg.x509.ocsp.unknown`; none found: `cawg.x509.ocsp.skipped`, since this
  verifier never queries a responder.
- **The outcome** (§7.2, §9.3.1): `cawg.identity.trusted` for a sound
  assertion from a trusted certificate, `cawg.identity.well-formed` for a
  sound one without that trust; never either beside a failure of the
  assertion. A manifest that failed is not interpreted (§9.4.6, as SPEC-095
  amendment 6).
- **The status codes** of §7.2 and §8.2.2.4 this needs, with the `url` of
  SPEC-095 AC12: a contract change (new `StatusCode` cases).

**Out of scope** (each needs its own spec or amendment)

- Querying an OCSP responder or fetching any list (§8.2.2.3.2): never.
- `cawg.x509.time_of_signing.*` (§8.2.2.2.3, the `iat` header): a MAY;
  proposed for later.
- `cawg.identity.sig_type.unknown` (§7.1) for a `sig_type` that is neither
  credential: today `general.error` only; `c2patool` 0.29.1 reports the code
  and keeps `Valid`. A separate, small amendment of SPEC-095.
- The named actor in the report beyond codes and explanations, and the
  logo of §8.2.3: the later spec for the identity in the report.

## Behavior

- **AC1 — a sound assertion from a trusted certificate**
  - Given a file made at run time whose identity assertion is signed by a
    throw-away certificate with `id-kp-documentSigning` under a `"cawg"`
    anchor
  - When it is verified with those settings
  - Then `cawg.x509.signature.validated`, `cawg.x509.credential.trusted`,
    `cawg.identity.trusted`, and the file's state as its C2PA validation
    gives it

- **AC2 — the same without the anchor** *(open question 1)*
  - Given AC1's file
  - When it is verified without a `"cawg"` anchor
  - Then `cawg.x509.credential.untrusted` and `cawg.identity.well-formed`,
    and a `Trusted` file is `Valid`

- **AC3 — a broken signature** *(error path)*
  - Given AC1's file with one bit of the identity signature flipped, and one
    whose `signer_payload` was changed after signing
  - When it is verified
  - Then `Invalid` with `cawg.x509.signature.mismatch`, and no
    `cawg.identity.trusted` or `.well-formed`

- **AC4 — an algorithm not allowed** *(error path)*
  - Given `x509_algorithm_unsupported.jpg`
  - When it is verified
  - Then `Invalid` with `cawg.x509.algorithm.unsupported`

- **AC5 — the certificate's profile and EKU** *(error path)*
  - Given run-time files whose certificate has no `documentSigning` EKU,
    breaks the profile of C2PA §14.5, or is outside its validity at the
    validation time without a time stamp
  - When it is verified
  - Then `cawg.x509.credential.untrusted` (EKU, profile) or
    `cawg.x509.signature.outside_validity` (time), each as its own case

- **AC6 — the interim S/MIME model**
  - Given a certificate with `id-kp-emailProtection` and one of §8.2.4.1's
    policies under a `"cawg"` anchor, and one with a Mailbox-validated policy
  - When it is verified before and after 31 December 2027 23:59:59 UTC, with
    and without a trusted time stamp before that moment
  - Then trusted only before that moment or with such a time stamp, and only
    with an accepted policy

- **AC7 — the time stamp** *(error path)*
  - Given run-time files with a sound `sigTst2`, one with two tokens, one
    whose imprint does not match, one from a TSA without trust, and one with
    a `sigTst` (v1)
  - When it is verified
  - Then `cawg.x509.time_stamp.trusted` and `.validated` for the sound one,
    and for the others the informational code of §8.2.2.2.2 (`.malformed`,
    `.mismatch`, `.untrusted`), the time stamp ignored, the validity judged
    at the validation time

- **AC8 — revocation** *(error path)*
  - Given run-time files with a stapled OCSP response `good`, `revoked`
    before the time stamp, `unknown`, and none
  - When it is verified
  - Then `cawg.x509.ocsp.not_revoked`; `Invalid` with
    `cawg.identity.credential_revoked`; `cawg.x509.ocsp.unknown`;
    `cawg.x509.ocsp.skipped`

- **AC9 — `c2pa-rs`'s images** *(error path)*
  - Given `C_with_CAWG_data.jpg` and the seven `cawg.x509.cose` images of
    `tests/Fixtures/cawg-identity/validation_method/`
  - When they are verified without a `"cawg"` anchor
  - Then their envelope codes as today (SPEC-095 AC7), and each failure of
    the assertion makes the file `Invalid` *(open question 5)*

- **AC10 — a manifest that failed is not interpreted** (§9.4.6)
  - Given AC1's file with one pixel byte changed
  - When it is verified
  - Then the C2PA failure, and no `cawg.identity.trusted` or `.well-formed`

- **AC11 — bounds** *(error path)*
  - Given an identity `COSE_Sign1` over the bounds the claim's has
    (SPEC-008's `COSE_Sign1`, SPEC-014's chain, SPEC-047's `x5chain`), or an
    `rVals` over SPEC-030's
  - When it is verified
  - Then `Invalid` without parsing past the bound

## References

- Specification: CAWG Identity Assertion 1.4 (DIF ratified 2026-12-09)
  §5.2, §7.1, §7.2, §8.2, §8.2.1, §8.2.2.1–§8.2.2.4, §8.2.4, §8.2.4.1,
  §9.3.1, §9.4.6; C2PA 2.5 §13.2 (algorithms), §14.5 (certificate profile),
  §15.7–§15.9 (signature, time stamp, revocation of a claim, which §8.2.2
  adapts); RFC 8949 §4.2.1; RFC 9052; RFC 3161; RFC 6960.
- Oracle: `c2patool` 0.29.1. `c2pa-rs` 0.92.1 cites CAWG 1.3 for these codes
  (`identity/x509/x509_status_remap.rs`); 1.4 changed only the untrusted
  outcome and the interim date.
- **Measured (2026-12-24)**, `c2patool` 0.29.1, no trust settings, active
  manifest, `cawg.*` codes:

  | file | state | codes |
  |---|---|---|
  | `C_with_CAWG_data.jpg` | `Valid` | `x509.signature.validated`, `identity.well-formed`; failure `x509.credential.untrusted` |
  | `duplicate_assertion_reference.jpg` | `Valid` | the same, and failure `identity.assertion.duplicate` |
  | `extra_assertion_claim_v1.jpg` | `Valid` | the same, and failure `identity.assertion.mismatch` |
  | `extra_field.jpg` | `Valid` | `signature.validated`, `well-formed`; failure `credential.untrusted` |
  | `no_hard_binding.jpg` | `Valid` | the same, and failure `identity.hard_binding_missing` |
  | `pad1_invalid.jpg`, `pad2_invalid.jpg` | `Valid` | the same, and failure `identity.pad.invalid` |
  | `x509_algorithm_unsupported.jpg` | `Valid` | failure `x509.algorithm.unsupported` |
  | `invalid_sig_type.jpg` | `Valid` | failure `identity.sig_type.unknown` |
  | `malformed_cbor.jpg` | `Invalid` | (`assertion.required.missing`) |

  So `c2patool` never lowers the state for a `cawg.x509.cose` failure, and
  gives `well-formed` beside an envelope failure; for an ICA failure it does
  lower it (SPEC-095). This verifier today: every one of them `Invalid`
  (`general.error`).
- `c2pa-rs` 0.92.1 (read): the X.509 codes come from remapping the C2PA codes
  of its shared COSE check (`x509_status_remap.rs`), including
  `cawg.x509.credential.invalid` for a certificate profile violation, a code
  CAWG 1.3 and 1.4 do not define.
- Reasoned: that the C2PA machinery for a claim signature (chain, profile,
  RFC 3161, OCSP) can serve the identity signature with the substitutions of
  §8.2.1, since §8.2.2 is written as an adaptation of C2PA §15.7–§15.9.

## API sketch

No new public class. New `StatusCode` cases (the contract grows; gathered
into the next minor with SPEC-095's; SPEC-025 amendment):

```php
// Provemark\C2paVerifier\Report\StatusCode
case CawgIdentityTrusted = 'cawg.identity.trusted';
case CawgIdentityWellFormed = 'cawg.identity.well-formed';
case CawgIdentityCredentialRevoked = 'cawg.identity.credential_revoked';
case CawgX509AlgorithmUnsupported = 'cawg.x509.algorithm.unsupported';
case CawgX509CredentialTrusted = 'cawg.x509.credential.trusted';
case CawgX509CredentialUntrusted = 'cawg.x509.credential.untrusted';
case CawgX509SignatureValidated = 'cawg.x509.signature.validated';
case CawgX509SignatureMismatch = 'cawg.x509.signature.mismatch';
case CawgX509SignatureInsideValidity = 'cawg.x509.signature.inside_validity';
case CawgX509SignatureOutsideValidity = 'cawg.x509.signature.outside_validity';
// and the cawg.x509.time_stamp.* (7) and cawg.x509.ocsp.* (4) codes of §8.2.2.4
```

Internally a `Cawg\X509IdentityCheck`, beside `IcaCredentialCheck`, reusing
the claim signature's chain, profile, time-stamp and OCSP checks.

## Open questions

1. **A certificate without a chain to a `"cawg"` anchor** (blocker). 1.4
   §8.2.2.1: the validator issues `cawg.x509.credential.untrusted`, a failure
   code, which "does not, on its own, reject the identity assertion"; the
   outcome is `well-formed`. Proposal: as an ICA issuer not listed (SPEC-095
   amendment 4) and a C2PA signer not trusted (C2PA §13.3): the code is
   reported as a failure, and a file that would be `Trusted` is `Valid`.
   `c2patool` 0.29.1: the same code, state unchanged.
   *Status 2026-12-24:* as proposed, decided by Maurice.
2. **`cawg.x509.credential.invalid`** (non-blocker). `c2pa-rs` issues it for
   a certificate that breaks the profile; 1.4 does not define it, and gives
   `credential.untrusted` for any chain that "cannot be verified".
   Proposal: issue only the codes of 1.4; a profile violation is
   `credential.untrusted`, its explanation naming the rule; the difference in
   `docs/comparison.md`.
   *Status 2026-12-24:* as proposed, decided by Maurice with the spec's approval.
3. **Revocation without the network** (non-blocker). Proposal: stapled and
   store OCSP responses only; none found is `cawg.x509.ocsp.skipped`
   (informational), as §8.2.2.3.2 allows ("this query is optional").
   *Status 2026-12-24:* as proposed, decided by Maurice with the spec's approval.
4. **The interim S/MIME model** (non-blocker). Proposal: as 1.4 writes it,
   the cut-off 31 December 2027 23:59:59 UTC against the validation time or a
   trusted time stamp, and the six policies only; the anchors are the
   caller's `"cawg"` entries.
   *Status 2026-12-24:* as proposed, decided by Maurice with the spec's approval.
5. **A failure of a `cawg.x509.cose` assertion and the state** (blocker).
   `c2patool` 0.29.1 keeps `Valid` for every one (measured above), where for
   an ICA failure it gives `Invalid`. 1.4 calls them failure codes and says
   such an assertion "MUST be rejected" (§8.2.2.1, mismatch, algorithm,
   outside validity). Proposal: `Invalid`, as for the ICA (SPEC-095 AC6):
   treating the two credentials alike, and following the text, since no
   reason for `c2pa-rs`'s difference was found in its code; recorded in
   `docs/comparison.md`.
   *Status 2026-12-24:* as proposed, decided by Maurice.
6. **Which bytes are signed** (non-blocker). §8.2.1: `signer_payload` in
   core deterministic encoding. Proposal: verify over the bytes of
   `signer_payload` exactly as the assertion holds them, and treat bytes that
   are not core deterministic as `cawg.identity.cbor.invalid`; to measure
   first on `c2pa-rs`'s images.
   *Status 2026-12-24:* as proposed, decided by Maurice with the spec's approval.
7. **`cawg.identity.well-formed` beside an envelope failure** (non-blocker).
   `c2patool` gives both; 1.4 defines `well-formed` as "validated".
   Proposal: never beside a failure of the assertion.
   *Status 2026-12-24:* as proposed, decided by Maurice with the spec's approval.

## Build order (proposed, each its own step)

1. The status codes and the run-time file maker (a throw-away CA, a
   `documentSigning` signer, nothing kept), with `c2patool`'s answers.
2. The signature and the algorithm (AC3, AC4), with the refusal lifted for
   assertions that use none of what is not yet built.
3. Trust, EKU and profile (AC1, AC2, AC5), the outcome codes, §9.4.6 (AC10).
4. The interim S/MIME model (AC6).
5. `sigTst2` and the time-stamp mapping (AC7).
6. Revocation (AC8).
7. `c2pa-rs`'s images, bounds, the comparison and the closing measurement
   (AC9, AC11).

## Amendments

1. **2026-12-26, step 650, measured.** Decision 6 and AC11's `rVals`.
   - **Bytes that are not core deterministic are not refused.** Measured
     before building the refusal: the `signer_payload` of every
     `cawg.x509.cose` identity there is breaks RFC 8949 §4.2.1. That is
     `C_with_CAWG_data.jpg`, the seven images of `validation_method/` that
     carry one, and the 24 files `c2patool` 0.29.1 made for this spec. Their
     keys are in `c2pa-rs`'s struct order, `referenced_assertions` before
     `sig_type`, where §4.2.1 sorts by the encoded bytes (`0x68…` before
     `0x75…`). `c2pa-rs` 0.92.1 signs and verifies over its own
     re-encoding of the decoded struct (`x509_credential_holder.rs`,
     `x509_signature_verifier.rs`), so it never sees the held bytes. Refusing
     them would make every such file `Invalid`. §8.2.1 is a rule for the
     generator. For the validator, §8.2.2.1 asks only that `signer_payload`
     be unchanged, which the signature over exactly the bytes read proves.
     This verifier checks the signature over the bytes as held and reads
     the same bytes, so there is no second reading to exploit. This follows
     what this verifier does for a claim and for standard assertions (C2PA
     2.4 §10.1, §18.1; SPEC-006). The second half of decision 6 is struck:
     no `cawg.identity.cbor.invalid` for it. Decided by Maurice van Loon,
     2026-12-26.
   - **An `rVals` over SPEC-030's bounds is read as none.** AC11 said
     `Invalid` for it. The Scope says revocation is "judged as SPEC-030
     judges the claim signer's", and SPEC-030 AC10 reads a list or a
     response over its limit as a skip that names it, never a read. The
     header is unprotected, so anyone can remove it. Refusing it would
     protect nothing a skip does not, and the two signatures would then be
     treated differently. Here it is `cawg.x509.ocsp.skipped`, its
     explanation naming the limit. The identity's `COSE_Sign1` and `x5chain`
     over their bounds stay as AC11 says: `cawg.x509.signature.mismatch`,
     a failure, `Invalid`.
     Confirmed by Maurice van Loon, 2026-12-27.
   - **The manifest's time stamp gives no `cawg.x509.time_stamp.*` code,
     as in `c2pa-rs`.** Measured: `c2patool` 0.29.1 gives none for
     `C_with_CAWG_data.jpg`, whose manifest has a validated time stamp, and
     none for the run-time files without the identity's own. It gives them
     only for an identity's own `sigTst2`
     (`x509-ocsp-*.png`, `x509-tst-imprint.png`). `c2pa-rs` remaps the C2PA
     codes of the identity's own COSE check only (`x509_status_remap.rs`).
     The reading of step 648, that it gave them for the manifest's time
     stamp, was reasoned and is wrong; there is no difference.

2. **2026-12-28, step 655, with SPEC-095 amendment 17.** A `cawg.x509.cose`
   identity that references another identity assertion of its manifest is
   no longer refused: the refusal is shared with the identity claims
   aggregation credential, and is lifted for both. The reference is judged
   by the envelope check as any other (`cawg.identity.assertion.mismatch`
   when it is not listed so in the claim). A reference into another
   manifest stays refused. Confirmed by Maurice van Loon, 2026-12-28 ("ja,
   bouw 655").

3. **2026-12-28, step 656, with SPEC-095 amendment 18.** The envelope check
   shared with the identity claims aggregation credential now compares a
   reference's `alg` with the claim's entry as written, beside its `url`
   and `hash` (CAWG 1.4 §5.1.1); a difference is
   `cawg.identity.assertion.mismatch`. Confirmed by Maurice van Loon,
   2026-12-28.

4. **2026-12-28, step 657, with SPEC-095 amendment 19.** A `cawg.x509.cose`
   identity that references an assertion of a manifest reached through its
   own manifest's ingredients is no longer refused; the shared envelope
   check finds the reference in that manifest's claim (CAWG 1.4 §5.1.1).
   Confirmed by Maurice van Loon, 2026-12-28 ("ja, bouw 657").

5. **2026-12-28, step 658, with SPEC-095 amendment 20.** The shared envelope
   check now asks for the specific hard binding of C2PA §15.12, applied to
   the identity's own manifest, and names
   `cawg.identity.hard_binding_incorrect` for another one or one beside it
   (CAWG 1.4 §5.1.1, §7.1). This holds for `cawg.x509.cose` alike.
   Confirmed by Maurice van Loon, 2026-12-28 ("ja, bouw 658").

6. **2026-12-28, step 659, with SPEC-095 amendment 21.** The shared refusal
   is removed; an unknown `sig_type` is `cawg.identity.sig_type.unknown`
   from the shared envelope check (CAWG 1.4 §7.1). Confirmed by Maurice van
   Loon, 2026-12-28.

7. **2026-12-28, step 667, with SPEC-095 amendment 23** (AC10). The
   §9.4.6 flag is judged per manifest for an X.509 identity too: its
   outcome (`cawg.identity.trusted`, `.well-formed`) is withheld when its
   own manifest has a failure, acknowledged or not, besides the file being
   `Invalid`. Files: `x509-ingredient.png` (sound, the control),
   `x509-ingredient-failed-signature.png`,
   `x509-ingredient-changed-reference.png`
   (`bin/make-x509-identity-variants.php`).

8. **2026-12-28, step 668, with SPEC-095 amendment 24** (AC3). An X.509
   identity in an ingredient manifest is judged at that manifest's trusted
   time stamp when it has no stamp of its own (§8.2.2.2), not at the
   validation time. Files: `x509-ingredient-stamped.png`, and
   `x509-ingredient-unstamped.png` as the control
   (`bin/make-x509-identity-variants.php`).

9. **2026-12-28, step 671, `signer_payload` found in linear time** (AC11;
   review finding 4; on Maurice van Loon's word, 2026-12-28, "doe F2 tm
   F6"). `signerPayloadBytes` copied the rest of the assertion's content
   for each key and each value it walked past: 8,000 pairs before an 8 MB
   value took about 7 s, within every bound an assertion has. The map is
   now walked in place (`CborDecoder::decodePrefix` takes a start offset):
   0.014 s on the same input. What it returns is unchanged.

10. **2026-12-28, step 677, no success code in a manifest that failed**
    (AC10; CAWG review S5; decided by Maurice van Loon, 2026-12-28, "ja,
    neem de voorstellen over"). §9.4.6 asks a validator not to interpret
    an identity in a manifest whose validation failed. The outcome was
    withheld (AC10, amendment 7), but `cawg.x509.signature.validated`,
    `credential.trusted` and `signature.inside_validity` still stood, read
    from a manifest nothing vouches for; an ICA there gets none. Now an
    X.509 identity in such a manifest keeps only its failures and its
    informational codes (`cawg.x509.ocsp.skipped`): a fault is never
    hidden, nothing is vouched for. `c2patool` 0.29.1 interprets it all the
    same (`cawg.identity.well-formed` on `x509-es256-pixel.png`). Over the
    corpus only the three files with an X.509 identity in a failed manifest
    move, and only their codes.

11. **2026-12-28, step 679, a revoked CA is a revoked credential** (AC8;
    CAWG review A3; decided by Maurice van Loon, 2026-12-28, "ja, neem de
    voorstellen over": `Invalid`). A stapled response revoking a CA of the
    identity's chain rejected the identity with
    `cawg.x509.credential.untrusted` only: a failure that keeps the state at
    `Valid` at most (decision 5, Q1), while a revoked leaf was
    `cawg.identity.credential_revoked` and `Invalid`. A revoked CA revokes
    what it vouched for, so the identity now gets
    `cawg.identity.credential_revoked` beside `credential.untrusted` (which
    says why), and the file is `Invalid` (§7.2, §8.2.2.3). `c2patool`
    0.29.1 checks no CAWG revocation (`Trusted` with `x509-cawg`). Over the
    corpus one run moves: `x509-ocsp-ca.png` with `x509-cawg`, `Valid` to
    `Invalid`; its identity was `Invalid` in `identities()` already.

12. **2026-12-28, step 681, a time-stamp assertion's token coded** (AC7;
    decided by Maurice van Loon, 2026-12-28, "ja, bouw 681"). Amendment 1
    found that the manifest's time stamp gives no `cawg.x509.time_stamp.*`
    code. That holds for the claim signature's own token: CAWG 1.4 §8.2.2.2
    names it a source, but §8.2.2.2.1 and §8.2.2.2.2 give it no code, and
    neither does `c2pa-rs`. It does not hold for a token a time-stamp
    assertion holds for the identity's manifest: §8.2.2.2.1 says the
    validator must use it when the identity has no sound token of its own,
    and §8.2.2.2.2 that one that passes gets `cawg.x509.time_stamp.trusted`
    and `.validated`, one that fails the informational code of its fault,
    and is ignored. Measured: `c2patool` 0.29.1 gives the two success codes
    on `tests/Fixtures/x509/x509-ingredient-stamped.png` under
    `x509-cawg-tsa` ("using the associated manifest timestamp"), and no code
    without a TSA anchor. Now the identity gets the two success codes for
    the token that gave its manifest the time, and for each token tried and
    refused `.mismatch`, `.untrusted`, `.outside_validity` or `.malformed`;
    nothing when the claim signature's token gave the time, nothing when
    the identity's own `sigTst2` passed. Over the corpus five runs of that
    one file move, no state: the two success codes with a TSA anchor,
    `.untrusted` without one (where `c2patool` gives none).

13. **2026-12-29, step 682, a revoked CA from a certificate-status assertion** (AC8;
    the second review after step 681, W1; decided by Maurice van Loon,
    2026-12-28, "ja, bouw alles van W1 tot en met P2"). A response revoking
    a CA of the identity's chain was read from the identity's own `rVals`
    only; one held by a `c2pa.certificate-status` assertion was read for the
    leaf alone, so the identity stayed `Trusted`. CAWG 1.4 §8.2.2.3 asks for
    the relevant responses of the manifest for each CA, and §8.2.2.3.1 names
    those assertions as a source. The CA walk is now also offered the
    store's certificate-status responses: a revoked CA rejects the identity
    as amendment 11 says (`cawg.x509.credential.untrusted`, naming the
    assertion, and `cawg.identity.credential_revoked`). The claim signer's
    CA check reads `rVals` only, as before (SPEC-066). Over the corpus
    nothing moves: no file holds such a response.

14. **2026-12-29, step 685, the identity's x5chain in the protected header**
    (AC3; the second review after step 681, W4; on Maurice van Loon's word,
    2026-12-28). CAWG 1.4 §8.2.1 has the identity signed as a C2PA claim
    is (C2PA 2.4 §10.3.2.4), and §8.2.2.1 validated by C2PA §13.2: the
    x5chain in the protected header, so that the signature covers which
    certificate signed. SPEC-047 refuses an unprotected chain for a v2
    claim; the identity's COSE was read without that check, so an
    `"x5chain"` in the unprotected header was taken and judged, up to
    `cawg.x509.credential.trusted` (label 33 there was already never read).
    Anyone could then put another certificate for the same key beside a
    sound signature. Now such a chain is `cawg.x509.signature.mismatch`,
    and no trust, validity or revocation is judged for it. Reasoned from
    `c2pa-rs` 0.92.1, not measured: `cert_chain_from_sign1` takes the chain
    from either header, for the identity too; a general reader, not a
    choice made for CAWG. Over the corpus nothing moves: every identity
    measured has its chain protected.

15. **2026-12-29, step 691, a time stamp only in the unprotected header**
    (the second review after step 681, S3). The X.509 identity is signed
    as a C2PA claim is (CAWG 1.4 §8.2.1), whose `sigTst2` is an
    unprotected header (C2PA 2.4 §10.3.2.5). AC7 took one from either
    header, and one in both as `cawg.x509.time_stamp.malformed`. One in
    the protected header is now ignored, as for the ICA (SPEC-095
    amendment 39), the claim signature and c2pa-rs. A v1 `sigTst` in
    either header is still malformed, as before. Over the corpus nothing
    moves.

16. **2026-12-29, step 694, recorded: an unreadable certificate is
    untrusted, not invalid** (the second review after step 681, S5; on
    Maurice van Loon's word, 2026-12-28, record only). A certificate in the
    identity's `x5chain` that cannot be read, or a leaf that breaks the
    certificate profile, is `cawg.x509.credential.untrusted` (AC5), the
    code CAWG 1.4 §8.2.2.1 names for a credential that cannot be trusted,
    and no signature is checked under it. By decision Q1 that failure keeps
    the file's state at `Valid`, as an untrusted claim signer does, while
    the identity's own state in `identities()` is `Invalid` when the
    certificate could not be read, because nothing of it was verified.
    Reasoned from the code (`X509IdentityCheck::checked`), not measured: a
    file whose identity holds such a certificate cannot be made here
    without a key, as every byte changed after signing breaks the claim's
    hash first. Nothing is changed.

17. **2026-12-29, step 695, every certificate-status response read**
    (the third review of the CAWG work; on Maurice van Loon's word,
    2026-12-29). Amendment 13 offered the store's certificate-status
    responses to the walk about each CA as a stapled `rVals`, whose bound of
    four (SPEC-030) then refused them all: with five or more, a revoked CA
    of the identity's chain was never read, and the identity was
    `cawg.identity.trusted` (measured: one revoking response and four
    others). The leaf read only the first four of them, so a revoking
    response from the fifth on was not read either. Now every one is read,
    for the CA through `ChainCheck::walk`'s own list, as SPEC-066 amendment
    4 does for a claim signer, and the CA's explanation names the assertion
    that holds the revoking response. What they say is worked out once per
    chain and per leaf and issuer for all identities of the store
    (`X509RevocationMemo`, one `X509IdentityCheck` per verification): 1,300
    identities against 38,000 responses took 6.4 s with every one read and
    no memo, and take 1.2 s, as without responses.

18. **2026-12-29, step 696, a revoked CA without a trust anchor** (the
    third review of the CAWG work, finding B2; approved by Maurice van
    Loon, 2026-12-29: "ja, akkoord, bouw B2 met de CA-controle zonder
    anker"). §8.2.2.3 says that when the validator determines that a CA
    certificate was revoked, the identity assertion MUST be rejected with
    `cawg.x509.credential.untrusted`; it does not make that depend on a
    trust anchor. The CA check ran only inside the walk to a "cawg"
    anchor, so an identity whose chain reached none kept its state `Valid`
    (SPEC-096 Q1) beside a verified response revoking its intermediate.
    Now, when the identity is untrusted for any reason (no "cawg" anchor,
    a walk that reaches none, a leaf that breaks the profile), every CA
    certificate of its x5chain whose issuer is in the x5chain too is read
    against the same responses as with an anchor: its own `rVals`, then
    every response of the store's certificate-status assertions. A
    `revoked` that verifies under that issuer's responder rejects the
    identity as with an anchor: `cawg.x509.credential.untrusted` saying so,
    and `cawg.identity.credential_revoked`, a failure, so the identity and
    the manifest are `Invalid`. A good one proves nothing without an
    anchor, as for the leaf (SPEC-030 amendment 6). The x5chain is the
    signer's own, in the protected header: a revoked found through it can
    harm only whoever signed. A CA whose issuer is not in the x5chain
    cannot be read; the explanation says so when responses were there to
    read. And a response about another certificate than the one asked
    about is named as such, no longer as one "about no certificate in this
    chain", which was wrong when it was about the identity's CA.

19. **2026-12-29, step 698, an identity's explanation bounded** (found
    while building step 697; under Maurice van Loon's word of 2026-12-29
    for the third review's fixes). Amendment 17 read every response of the
    store once per leaf and issuer, but each identity still named the
    reason of every one it could not use. With 1,300 identities and
    38,000 responses that cost 6.6 s, against 1.2 s with no responses.
    The memo keeps the first 16 reasons and how many more, and an
    identity names those, as a signer's explanation does (SPEC-066
    amendment 4): 1.34 s now. What a usable response says is still
    judged per identity, because the judgement depends on the identity's
    own time stamp and trust. That costs the number of identities times
    the number of usable responses about one leaf. Only that leaf's
    issuer's responder can sign those, but for an untrusted identity the
    issuer is the x5chain's second certificate, whose key the file's author
    may hold. That cost is open; the size of the file bounds it.

20. **2026-12-29, step 699, an X.509 identity's sigTst2 in either bucket**
    (the third review of the CAWG work, finding C1; on Maurice van Loon's
    word, 2026-12-29: "ja, bouw eerst de OCSP-fix en dan de rest"). This
    takes back amendment 15. For the X.509 identity, CAWG 1.4 §8.2.1 says
    that "headers" are "the union of the set of protected and unprotected
    header parameters", and that unless otherwise specified "a header MAY
    appear in either bucket". Nothing in §8.2 specifies otherwise for
    `sigTst2`. Amendment 15 had read the ICA rule of §8.1.5.2.5 ("a COSE
    unprotected header") into the X.509 identity, which has its own rule.
    The `sigTst2` is read from either bucket again, as before step 691, and
    one in both is `cawg.x509.time_stamp.malformed`. A v2 token covers the
    signature's protected header (C2PA 2.4 §10.3.2.5), so a token stored
    there covers itself and cannot match: it is judged, and it is
    `cawg.x509.time_stamp.mismatch`, informational, no longer silent.
    c2pa-rs reads `sigTst2` from the unprotected header only, in its
    general time-stamp code. That is not a choice made for CAWG, so it is
    not followed. The ICA rule (SPEC-095 amendment 39) stands.

## Traceability

| Acceptance criterion | Test (file :: name / group) | Source (file/symbol) |
|----------------------|-----------------------------|----------------------|
| AC1 | `tests/Unit/Cawg/X509TrustTest.php`, `tests/Unit/Cawg/X509FixturesTest.php` / group SPEC-096 | `src/Cawg/X509IdentityCheck.php` (`trust()`), `src/Verifier/Verifier.php`, `bin/make-x509-identity-variants.php` |
| AC2 | `tests/Unit/Cawg/X509TrustTest.php` / group SPEC-096 (decision 1) | `X509IdentityCheck::trust()`, `src/Report/ValidationResult.php` (`UNTRUSTED`) |
| AC3 | `tests/Unit/Cawg/X509SignatureTest.php` / group SPEC-096 (decision 6, amendment 1) | `X509IdentityCheck::signature()`, `X509IdentityCheck::signerPayloadBytes()` |
| AC4 | `tests/Unit/Cawg/X509SignatureTest.php` / group SPEC-096 | `X509IdentityCheck::signature()` |
| AC5 | `tests/Unit/Cawg/X509TrustTest.php`, `tests/Unit/Cawg/X509StatusCodeTest.php` / group SPEC-096 (decision 2) | `X509IdentityCheck::trust()`, `X509IdentityCheck::validity()` |
| AC6 | `tests/Unit/Cawg/X509InterimTest.php` / group SPEC-096 (decision 4) | `src/Cawg/X509IdentityCheck.php` (the interim S/MIME model) |
| AC7 | `tests/Unit/Cawg/X509TimeStampTest.php` / group SPEC-096 (amendment 1: the manifest's time stamp) | `X509IdentityCheck::timeStamp()` |
| AC8 | `tests/Unit/Cawg/X509RevocationTest.php` / group SPEC-096 (decision 3) | `X509IdentityCheck::revocation()`, `X509IdentityCheck::trust()`, `OcspCheck::readings()`, `src/Verifier/Verifier.php` |
| AC9 | `tests/Unit/Cawg/X509TrustTest.php`, `tests/Unit/Cawg/X509SignatureTest.php` / group SPEC-096 (decision 5) | `src/Cawg/X509IdentityCheck.php`, `src/Verifier/Verifier.php` |
| AC10 | `tests/Unit/Cawg/X509TrustTest.php` / group SPEC-096 (decision 7) | `X509IdentityCheck::check()` (`$manifestFailed`), `src/Verifier/Verifier.php` |
| AC11 | `tests/Unit/Cawg/X509BoundsTest.php` / group SPEC-096 (amendment 1) | `CoseSign1::fromBytes()` (its `DEFAULT_MAX_*`), `OcspCheck::DEFAULT_MAX_RESPONSES`, `DEFAULT_MAX_RESPONSE_BYTES` |
