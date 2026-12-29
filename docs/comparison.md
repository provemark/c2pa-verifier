# What this verifier does, does not do, and where it differs from `c2patool`

Measured against `c2patool` 0.27.22 (`c2pa/0.90.22`), last reviewed
2026-09-24, over the five fixture corpora — 22 own variants, 24 files of
`c2pa-org/public-testfiles`, 17 of `c2pa-rs`'s own fixtures, 7 from other
writers and 23 of the algorithm matrix, 93 in all — plus the signed
absence variants. Since step 609 (2026-12-16) the drift alarms compare
with `c2patool` 0.29.1's answers on the same 116 recordings
(`tests/Fixtures/c2patool/0.29.1/`); no file is more lenient there and no
named exception changed. The drift alarms run all of it on every `composer
check`: four of them from the lists in `tests/Pest.php`, the fifth in
`tests/Unit/Verifier/MatrixTest.php`. The exceptions below are those
lists, by name. "Stricter" means this verifier refuses
where `c2patool` accepts; the project allows that only for a named reason
and never the other way round. ADR-0005 says what counts as a reason: the
strictness must prevent a wrong `Valid` or trust in something unchecked.

**And against `c2patool` 0.28.0** (`c2pa` 0.91.0, released 2026-09-22),
measured on 2026-09-24 over the whole corpus (steps 107–118). The pinned
oracle, whose JSON the drift alarms compared with, stayed 0.27.22 until
step 554 moved it to 0.29.0 and step 609 to 0.29.1.
0.28.0's answers are recorded where a criterion rests on them, under
`tests/Fixtures/c2patool/anchors/`, `x5chain/` and `absence/`. Of the 14
files whose result 0.28.0 changed, every one has been examined:
- two were holes here and are closed (step 108, an exclusion wider than
  the store; step 118, a hard binding only gathered);
- one was a refusal here that 0.28.0 now shares (`webp/length-differs`);
- one is 0.28.0 dropping the claim-signing EKU, which this verifier keeps
  (step 112);
- the rest keep their state with other codes, or are places where this
  verifier was already stricter by name.

The settings shape 0.28.0 reads (`trust.anchors`) is read here too
(SPEC-031). Each remaining difference is a row below.

**And against `c2pa-web` 0.15.3**, the CAI's browser build (c2pa `=0.91.0`
in WebAssembly), measured on 2026-10-13 over the 92 distinct files of the
five corpora, with and without trust settings and with no network
(`tools/web-oracle/`, step 348). It agrees with `c2patool` 0.28.1 on the
state, the failure codes and every other code of every file. Every
difference with this verifier is therefore one of the rows below.

**And against `c2patool` 0.28.3** (`c2pa` 0.91.6, released 2026-10-24),
compared with 0.28.2 (`c2pa` 0.91.2) on 2026-10-25 over all 770 media
files under `tests/Fixtures/`, without settings and with
`trust/full.settings.json` (step 419). One file moved, the same way in
both: `jpeg/rst-before-sos.jpg`, from `Error: No claim found` to
`Invalid` with `assertion.dataHash.mismatch`. 0.28.3 reads the bare
`FF D0` as a marker without a length, finds the store and sees the two
inserted bytes; this verifier still refuses the container and names the
marker (SPEC-001 AC15). Neither says `Valid`. The other 769 files give
the same state and codes. The corpus holds no file for three of the
four validation changes in between (an Ed25519 certificate with
parameters, a SHA-1 time-stamp imprint, a crossed ECDSA curve), so their
not moving shows nothing.
One of the three was then probed (step 420, SPEC-062 amendment 3): a
time-stamp with a SHA-1 imprint keeps an expired signer `Trusted` in
0.28.2 and `Invalid` in 0.28.3, as here; this verifier reported
`timeStamp.malformed` where 0.28.3 says `timeStamp.untrusted`, and says
`timeStamp.untrusted` too since SPEC-088.
The second was probed too (step 421, SPEC-015 amendment 11): a signer
certificate signed with `id-Ed25519` and a parameter was `Trusted` here
and in 0.28.2, `Invalid` in 0.28.3; it is `Invalid` here now. An
intermediate with the parameter stays `Trusted`, as in 0.28.3, although
C2PA 2.4 §14.5.1.1 says *all certificates*: it prevents no wrong `Valid`.
The third (step 422, SPEC-009 amendment 5) found this verifier more
lenient than every `c2patool` measured: ES256 under a P-384 key, ES384
under P-256 and ES512 under P-384 were `Valid` and `Trusted` here, and
`Invalid` in 0.27.22 to 0.28.3 and in `c2pa-web` 0.15.3. C2PA 2.4 §13.2.1
said to accept them; 2.5 §12.3.1 lets a validator refuse them. They are
`Invalid` here now, with `signingCredential.invalid` only, where
`c2patool` adds `claimSignature.mismatch`.

**And against `c2patool` 0.28.6** (`c2pa` 0.91.11, released 2026-11-06),
compared with 0.28.3 on 2026-11-10 over all 897 media files under
`tests/Fixtures/`, without settings and with `trust/full.settings.json`
(step 521). The state moved on three files. `icons/agents-icon.png`, an
icon in `softwareAgents` left as a resource reference, went from `Valid`
to `Invalid` (`hashedURI.missing`); it was `Valid` here, the one file on
which this verifier was more lenient (SPEC-034 amendment 2 followed
`c2pa` 0.91.0, which did not check such an icon), and is `Invalid` with
the same code and url since step 522 (SPEC-034 amendments 3 and 4). `profile/no-digital-signature.png`
went from `Valid` to `Invalid`, as here since SPEC-015 amendment 10, so
that named difference is gone. `mdat-merkle/two-mdat.mp4` is
now `Valid` (`Trusted` with its own root) on every run, where 0.28.3
varied; this verifier refuses its two merkle maps (SPEC-080 AC8). The
time-stamp of `writers/trustnxt-20260113-icon-signed-timestamp.jpg` is
now `timeStamp.untrusted` in `c2patool` too, as here. Three code changes move no
state: `claimSignature.validated` is no longer reported when the
credential is refused (55 files; reported here on 52 then, and since step
556 no longer either: SPEC-010 amendment 7),
`claimSignature.insideValidity` no longer when it is not inside (12; here
on 12 then, and since step 555 no longer either: SPEC-039 amendment 3), and `signingCredential.ocsp.skipped` is added for a staple that
cannot be used (27; here on 15).
Two upstream changes the corpus has no file for were probed or read
afterwards (step 523). A trusted signer's stapled `good`, signed by the
issuing CA without certificates, with `nextUpdate` one minute after
`thisUpdate` and no time-stamp, is `ocsp.notRevoked` here inside that
minute and `ocsp.skipped` after it (CAI-13263's rule, SPEC-030);
`c2patool` 0.28.6 reports `ocsp.skipped` and 0.28.3 no OCSP code, both
before and after, so neither uses that staple. A redacted ingredient
manifest takes the claim-signature route here only when its claim is v2,
where `c2pa` 0.91.11 decides by the ingredient assertion's version
(upstream #3006, #3021); read in the code, every combination is as
strict here or stricter, never more lenient.

**And against `c2patool` 0.29.0** (`c2pa` 0.92.0, released 2026-11-12),
compared with 0.28.6 on 2026-11-22 over all 930 media files under
`tests/Fixtures/`, without settings and with `trust/full.settings.json`
(step 549). The state moved on 20 files, in four groups, each traced to
one upstream change. No file is `Valid` or `Trusted` here where 0.29.0
says `Invalid` or gives no report.
- **The C2PA EKU** (`c2pa` #2854, #2755): a leaf with only the
  claim-signing or the documentSigning EKU is accepted again, as here.
  That row and the conformance programme's exception below are now
  agreements.
- **A TSA certificate off the profile** (`c2pa` #3031): the time-stamp is
  untrusted and ignored, no longer an `Invalid` file. This verifier
  follows since 0.11.4 (SPEC-017 amendment 12, step 550).
- **Where the chain may be** (`c2pa` #2895): label 33 is now read in
  both COSE headers. An unprotected chain, and the swap of its
  certificate for another of the same key, are `Trusted` there and
  `Invalid` here; the same chain under 33 in both headers gives no report
  there and is `Invalid` here. The two rows below say how.
- **A revocation staple signed by the issuer** (`c2pa` #3019):
  `revocation/cs-own.png` is `Invalid` there too, as here.

Several codes move without a verdict: `claimSignature.validated` is
reported again where a refusal fell away, and `signingCredential.invalid`
is gone from eight files that stay `Invalid` for another reason. Since
step 555 `claimSignature.insideValidity` is withheld here beside
`signingCredential.expired`, as there (SPEC-039 amendment 3). Where this
verifier judges a signer at now because it does not trust the TSA that
`c2patool` trusts without an anchor (the Truepic, Bing, Amazon and
Lightroom files), it reports `expired` and so withholds the code where
`c2patool` keeps it; that follows from the time-stamp difference in the
table below (a timestamp authority is trusted only through the configured
anchors), not from a new one. Since step 556 `claimSignature.validated` is
withheld on a refused credential (`signingCredential.invalid`,
`ocsp.revoked`, `expired`, `algorithm.unsupported`), as there (SPEC-010
amendment 7). Where this verifier refuses a credential that `c2patool`
accepts (the rows below on the time-stamp, the certificate profile,
`x5chain` and revocation), the code follows that refusal. Since step 557
`signingCredential.trusted` is withheld beside a certificate-profile fault
or `ocsp.revoked`, as there, even when the chain reaches an anchor
(SPEC-014 amendment 11); `evidence()` then names no signer either. On a
leaf outside its validity `c2patool` (since 0.28.1) reports
`signingCredential.untrusted` beside `signingCredential.expired`, because
its chain check refuses the leaf at the time judged; since step 558 this
verifier does the same (SPEC-014 amendment 12), and the trust and
time-stamp matrices no longer name it as a difference. Three probes
keep `untrusted` in `c2patool` alone (`leaf-ku-cert-sign`, `int-no-ski`,
`profile-ed25519/leaf-spki-params`): the leaf has keyCertSign without
being a CA, lacks an AuthorityKeyIdentifier, or carries Ed25519 key
parameters. `c2pa` refuses them in its OpenSSL chain check only: the
first two by `X509_STRICT`, the third because OpenSSL cannot decode the
key (step 563). Its native chain check does not look at them (read, not
run). Here
they are profile faults (`signingCredential.invalid`), and every one of
them is `Invalid` on both sides (step 559, SPEC-061 amendment 8). From
step 554 to step 609 the drift alarms compared with 0.29.0. Over their 116
recordings, only the three Truepic files and the remote Photoshop file
move, to `Invalid`, as here.

**And against `c2patool` 0.29.1** (`c2pa` 0.92.8, released 2026-12-11),
compared with 0.29.0 on 2026-12-16 over all 962 media files under
`tests/Fixtures/`, without settings and with the test certificates' trust
settings (step 609). No state moved and no failure code moved. Three
things differ:
- `assertion.bmffHash.additionalExclusionsPresent` is no longer reported
  for an excluded `/free` or `/skip` (72 of 1,924 runs), as C2PA 2.4
  §15.12.2 says. This verifier follows (SPEC-038 amendment 3, step 610).
- `assertion.dataHash.match` is no longer reported beside
  `assertion.dataHash.mismatch` (18 runs). It never was here.
- The error text for an incomplete JPEG manifest is clearer (8 runs).

It also reads `c2pa.hash.multi-asset` when the hard binding mismatches: a
Pixel photo whose trailing part was removed is `Trusted` there. Since step
613 here too (SPEC-094). Over 55 signed probes and seven variants of the
Pixel file the two agree, except on the rows in the table of differences.

**Since 0.2.0** (SPEC-033 to SPEC-040), every new rule was measured on
signed probes under **both** versions before it was built. Their answers
are recorded beside the probes, under `tests/Fixtures/c2patool/`:
`actions-rules/`, `icons/`, `redactions/`, `hard-binding-redacted/`,
`redacted-action/`, `bmff-shape/`, `outside-manifest/` and
`inside-validity/`.

Where the two versions differ, this verifier follows 0.28.0:
- it checks `relatedAssertions` and a watermark's soft binding (SPEC-033),
  which 0.27.22 did not;
- it reports a redacted hard binding as `assertion.hardBinding.redacted`
  (SPEC-036), where 0.27.22 says the deprecated
  `assertion.dataHash.redacted`;
- it reports `assertion.bmffHash.additionalExclusionsPresent` (SPEC-038),
  which 0.27.22 never emits (since step 610 not for `/free` and `/skip`,
  as 0.29.1);
- it reports `assertion.notRedacted` beside the other two codes on a
  self-redacted actions assertion (SPEC-035), where 0.27.22 reports only
  those two.

The drift alarms compared with 0.27.22's recorded JSON until step 554,
then with 0.29.0's, and since step 609 with 0.29.1's. None of these rows
moves an alarm in any of them.

## Where `c2patool` can do more

| what | `c2patool` | this verifier | until |
|---|---|---|---|
| A box hash (`c2pa.hash.boxes`, C2PA 2.4 §18.7) in a container other than JPEG | verified for PNG, GIF, RIFF, fonts and the other box formats `c2pa-rs` maps | refused by name, `general.error` ("not supported yet in this container"): verified for JPEG only since SPEC-090 (step 533), because only a JPEG writer has been seen (Microsoft Bing Image Creator). `binding/hard-binding-boxes.png` holds the refusal | one spec per container, when a writer appears |
| Time-stamp manifests (`c2tm`), compressed manifests (`c2cm`) | `c2tm` ignored, `c2cm` decompressed | refused with a message of their own — deprecated (§11.2.5) and Brotli, which PHP does not carry | — |
| SVG, PDF | yes | JPEG, PNG, GIF, TIFF, WebP, WAV, AVI, MP3, FLAC and ISOBMFF only (`unsupported file type`); RF64 (WAV over 4 GB) is refused by both | later, one spec per format (`notes/step-203-format-survey.md`) |
| A JPEG whose first APP11 piece carries a packet sequence number Z other than 1, or whose later pieces skip a number | read: `c2pa-rs` does not check the first piece's Z, and a later Z only has to exceed the pieces already taken | **Z = 0 on the first piece is read** (SPEC-041: Microsoft Bing Image Creator writes every store this way); any other first Z and any gap stay refused (`general.error`), measured on synthetic variants only | — |
| An external reference whose `location` carries `alg` without `hash`, or `hash` without `alg` | read as unhashed and accepted (both versions) | `assertion.external-reference.malformed` (SPEC-032 AC5, C2PA 2.4 §15.10.3.2.2). The strictness protects nothing: an unhashed external reference is allowed anyway (ADR-0005, step 145) | a file that carries it; none has so far |
| A timestamp token whose `signingTime` attribute differs from `genTime` | `signingTime` used | `malformed` (ADR-0004 decision 5). The strictness protects nothing: both times are inside the TSA's signature (ADR-0005, step 145) | a file that carries it; none has so far |
| A `c2pa.redacted` reference to a data box that the claim's own `redactions` lists | passes | `assertion.notRedacted` (SPEC-037 open question 3). The reason was a missing fixture, not a protection (ADR-0005, step 145) | a file that carries it; none has so far |
| A COSE header with both `sigTst` and `sigTst2` | `sigTst2` used | `malformed` (SPEC-016 AC8). The strictness protects nothing: the token used must still match the signature and reach a trusted TSA (ADR-0005, step 145) | a file that carries it; none has so far |
| A certificate serial number longer than 256 octets (RFC 5280 allows 20; no file measured carries more than 20) | read: both versions call a 257-octet serial `Trusted` | `signingCredential.invalid`, naming the bound (SPEC-015 amendment 6). A resource bound, not a protection of the verdict: without gmp or bcmath the decimal conversion is quadratic, and an unbounded serial is a denial of service with no key (step 154) | a real certificate that needs more |
| A certificate serial number that is negative or zero (RFC 5280 §4.1.2.2: "MUST be a positive integer") | read: both versions, and OpenSSL, call a leaf or an intermediate with serial `-0x0FDB…` or `0` `Trusted` | the leaf `signingCredential.invalid`, any other certificate of the path `signingCredential.untrusted`, naming the serial (SPEC-015 amendment 7). The strictness protects a verdict: this verifier's DER reader refuses a negative INTEGER, so a stapled OCSP response about such a certificate could not be read and a revocation was skipped (step 301) | a real certificate authority that issues such serials |
| A leaf signed with RSASSA-PSS over SHA-256 whose MGF1 is left at its default, SHA-1 | `Trusted` in both versions: `c2pa-rs` means to refuse an MGF1 hash that differs from the PSS hash, but cannot parse the defaulted field and logs no status | `signingCredential.invalid`, naming MGF1 over SHA-1 (SPEC-015 amendment 8). The strictness keeps the rule `c2pa-rs` states, and fails closed | a real certificate authority that issues such certificates |
| A certificate whose outer `signatureAlgorithm` differs from tbsCertificate's `signature` (RFC 5280 §4.1.1.2), for a non-PSS algorithm | not compared by `c2pa-rs`; OpenSSL refuses it | the leaf `signingCredential.invalid` (SPEC-015 amendment 8). For RSASSA-PSS both versions refuse the measured cases on their own ground | — |
| An ISOBMFF `uuid` box that announces C2PA but whose purpose cannot be read | "no claim found" | an error (SPEC-026 AC5). Neither answer is `Valid`; only what the report says differs (ADR-0005, step 145) | a file that carries it; none has so far |
| A Merkle tree over the `mdat` of a non-fragmented file with `variableBlockSizes`, with neither block field, over two `mdat` boxes, or with a stored row between the root and the leaves (C2PA 2.4 §15.12.2.1) | `variableBlockSizes` `Trusted`, no block field `Invalid`, two `mdat` boxes `Trusted` or `Invalid` from one run to the next on the same file, a middle row `Invalid` without proof boxes (both versions; `tests/Fixtures/mdat-merkle/`, steps 446 and 448) | refused by name, `assertion.bmffHash.mismatch` (SPEC-080 AC8). The one form measured, `fixedBlockSize` over one `mdat` with the root stored, is read. A file of more than 4,096 top-level boxes is refused as before (SPEC-043), and with one proof box per block that bounds such a file at about 4,000 blocks | a writer that writes them; `c2pa-rs` writes none of them by a setting |
| A Merkle tree over the `mdat` of a non-fragmented file with a `fixedBlockSize` under 1,024 bytes (C2PA 2.4 §18.6.3) | `Trusted` with the right root (blocks of 512, both versions; `tests/Fixtures/mdat-merkle/block-size-512.mp4`, step 513) | refused by name before any block is read, `assertion.bmffHash.mismatch` (SPEC-080 amendment 4): each block is a read and a hash of its own, and blocks of 2 bytes over a 4 MB `mdat` took 4.6 s where SHA-256 over it takes 0.01 s | a writer that writes such blocks; `c2pa-rs` writes whole KiB (`merkle_tree_chunk_size_in_kb`) |
| A JPEG with more than 4,096 segments before SOS, or a PNG with more than 65,536 chunks | read: 2,000,000 empty COM segments (8 MB) in 0.10 s, 2,000,000 empty PNG chunks (24 MB) in 6.2 s (0.28.3, step 518) | refused by name, `general.error` (SPEC-001 amendment 6, SPEC-002 amendment 4): each segment or chunk is a read and a skip, and a 64 MB JPEG of empty segments took 22.5 s; the most measured in a real file is 35 segments and 98 chunks | a real file that needs more |
| ISOBMFF | validated, hard binding included | **MP4, MOV, AVIF and HEIC** read and verified, hard binding included, each held by a fixture (SPEC-026, SPEC-027). **A Merkle tree over the `mdat` of a non-fragmented file too**, as `c2patool` writes it under `core.merkle_tree_chunk_size_in_kb`: the blocks, the stored root or leaves, and the proof boxes (SPEC-080). **Fragmented streams verified too** (SPEC-028): the init segment against `initHash` and every fragment against the Merkle root. **`c2pa.hash.bmff.v2` is verified too** (SPEC-029), nested exclusion paths and `subset` filters included — `c2pa-rs`'s own `video1.mp4` carries one, and under the same trust anchors this verifier and `c2patool` agree status for status. The `length`/`version`/`flags`/`exact` filters and an assertion with more than one `merkle` map are refused by name | a stream with several renditions |
| CAWG identity assertions | validated (their own X.509 credential) | refused until step 659 (`general.error` on the assertion, an `__n` instance included, in the active manifest and every manifest the graph reaches; step 502) — `C_with_CAWG_data`, `cawg_ica`, `tests/Fixtures/cawg/`. **Since step 621 the envelope is checked too** (SPEC-095 amendment 1), whatever the `sig_type`: `cawg.identity.cbor.invalid`, `.pad.invalid`, `.assertion.mismatch`, `.assertion.duplicate` and `.hard_binding_missing` beside the refusal, as `c2patool` 0.29.1 names them. `c2patool` 0.29.1 keeps such a file `Valid`; c2pa-rs's `malformed_cbor` it refuses as a whole manifest (`assertion.required.missing`), here `cawg.identity.cbor.invalid`. **Since step 625 the ICA credential is read too** (SPEC-095 amendment 2), up to its key and signature, strictly by CAWG 1.4: the twelve `cawg.ica.*` codes of §8.1.5.6 it reaches, beside the refusal. Where `c2patool` 0.29.1 says otherwise this verifier follows the text: the `c2paAsset` hash must be base64 text (§8.1.2.6), which `c2pa-rs` writes as an array of byte values, so every `c2pa-rs` identity image is `signer_payload.mismatch` here; `success.jpg`'s crypto wallet lacks the `address` §8.1.2.5.4 requires (`verified_identities.invalid`); an unsupported DID method is `did_unsupported_method` (`c2patool`: `invalid_issuer`); data model 1.1 and all seven algorithms are accepted (`c2pa-rs`: 2.0 and Ed25519 only). **Since step 626 the signature is checked** (amendment 3) with the key a `did:jwk` carries: OKP Ed25519, EC P-256/384/521 and RSA (`c2pa-rs`: Ed25519 only), refused as `invalid_did_document` when the JWK holds private members, a `use` other than `sig`, a non-canonical encoding or a key that does not fit the `alg`; `signature_mismatch` as `c2patool` names it. A `did:web` is `did_unavailable` here, its document never fetched; `c2patool` fetches it. **Since step 627 the issuer's trust is checked** (amendment 4) against the `trusted_ica_issuers` of the `"cawg"` entries: an issuer not listed is `cawg.ica.untrusted_issuer`, a failure as CAWG 1.4 §8.1.5.6 says, that keeps the state at `Valid` as an untrusted signer does (C2PA 2.5 §13.3); `c2patool` 0.29.1 makes it informational and can say `Trusted` with no issuer listed. `cawg.ica.credential_valid` only for a process completed without a failure (no `sigTst2`, no `credentialStatus`, which are not validated here yet). **Since step 628 the refusal is lifted** (amendment 5) for an identity claims aggregation credential validated in full: its verdict is what those checks find, so each `c2pa-rs` ICA image is `Invalid` on its own `cawg.ica.*` failures, where `c2patool` 0.29.1 calls `success.jpg` `Trusted`. The refusal stays, its reason named, for an envelope that does not parse, any other `sig_type` (`cawg.x509.cose` included), a reference to another identity assertion or another manifest (§5.1.1), a `sigTst2` and a `credentialStatus`. **Since step 651** (SPEC-095 amendment 13) an identity claims aggregation credential's own `sigTst2` is validated, not refused: one token from a TSA under a `"tsa"` anchor is `cawg.ica.time_stamp.validated`, anything else `cawg.ica.time_stamp.invalid` and the file `Invalid`. Where `c2patool` 0.29.1 differs: it trusts any TSA there (`c2pa-rs` 0.92.1 validates the token with a pass-through trust policy), so `tests/Fixtures/ica/ica-tst.png` without a `"tsa"` anchor is `Trusted` there and `Invalid` here, and `c2pa-rs`'s `valid_time_stamp.jpg` gets `.validated` there and `.invalid` here; and it gives `.invalid` for a v1 `sigTst` (`ica-tst-v1.png`), which CAWG 1.4 §8.1.5.2.5 says a validator should ignore, as this verifier does. **Since step 652** (SPEC-095 amendment 14) a credential's `credentialStatus` is no longer refused but read by CAWG 1.4 §8.1.5.2.7, with nothing fetched: a `BitstringStatusListEntry` for `revocation` is `cawg.ica.revocation.unavailable`, any other revocation type, or a `credentialStatus` with no revocation entry, `cawg.ica.revocation.unsupported`; both are failures, so the file is `Invalid` and `credential_valid` is not given. `c2pa-rs` 0.92.1 checks no revocation ("TO DO (CAI-7993)"), so `c2patool` 0.29.1 calls `tests/Fixtures/ica/ica-status.png` and `ica-status-other.png` `Trusted` with `cawg.ica.credential_valid`. **Since step 653** (amendment 15) a bitstring status list given for the entry is checked by W3C Bitstring Status List 1.0 §3.2 (signed by the credential's own issuer, valid at the validation time): `cawg.ica.credential.not_revoked` or `.revoked`, which `c2patool` 0.29.1 never gives; **since step 654** such a list is given through `TrustSettings::withStatusLists()` or `--status-list <url>=<path>` (`tests/Fixtures/ica/ica-status-good.list.cose`, `ica-status-revoked.list.cose`). **Since step 655** (amendment 17) an identity assertion that references another identity assertion of its manifest is no longer refused: `tests/Fixtures/ica/ica-two.png` is `Trusted` with a `credential_valid` for each identity, as in `c2patool` 0.29.1; a reference with another hash (`ica-two-hash.png`) or a cycle (`ica-two-cycle.png`) is `cawg.identity.assertion.mismatch` on `cawg.identity__1` and the file `Invalid`, where `c2patool` names the same failure under the url of `cawg.identity` and keeps `Valid`. **Since step 661** (SPEC-097) the JSON report shows an identity claims aggregation credential's content: the verifiable credential as signed. `c2patool` 0.29.1 shows `c2pa-rs`'s reading of it instead: the first `credentialSubject`'s members lifted beside the others, keys sorted, hashes as byte values, members its types do not know left out, and the raw bytes where its parse fails (`tests/Fixtures/ica/ica-es256.jpg`). Put in that form, the content is the same (SPEC-097 amendment 1). A `cawg.x509.cose` identity is shown as `signature_info` of its own leaf with `signer_payload`, as `c2patool` shows it; where the identity's own signature fails, `c2patool` shows it raw and we still show it, the failure in the codes (SPEC-097 amendment 2). **The outcome of an ICA identity (step 675).** Here `cawg.identity.trusted` or `cawg.identity.well-formed` beside the ICA codes (CAWG 1.4 §7.2), as for X.509; `c2patool` 0.29.1 gives an ICA neither. **`verify_trust: false` and the CAWG lists (step 669).** Here no identity is trusted then (`cawg.ica.untrusted_issuer`, `cawg.x509.credential.untrusted`); `c2patool` 0.29.1 applies `trusted_ica_issuers` and the `"cawg"` anchors regardless (`cawg.ica.credential_valid`, `cawg.x509.credential.trusted` on `tests/Fixtures/ica/ica-ed25519.png`, `tests/Fixtures/x509/x509-es256.png`). **An identity in an ingredient manifest with a trusted time stamp of its own (step 668).** Both judge it at that stamp (`tests/Fixtures/ica/ica-ingredient-stamped.png`, `tests/Fixtures/x509/x509-ingredient-stamped.png`). **Since step 681** (SPEC-096 amendment 12) a token a time-stamp assertion holds for an X.509 identity's manifest gives the identity `cawg.x509.time_stamp.trusted` and `.validated`, as `c2patool` 0.29.1 gives them (CAWG 1.4 §8.2.2.2.1, §8.2.2.2.2); one from a TSA that is not trusted is `cawg.x509.time_stamp.untrusted` here, informational, where `c2patool` gives no code. The claim signature's own stamp gives no such code in either. **An identity in an ingredient manifest whose failure is acknowledged (step 667).** Here it is not interpreted (no `credential_valid` or `cawg.identity.trusted`, `Invalid` in `identities()`), as §9.4.6 asks for the manifest it sits in; the file's state is the acknowledgment's, as before (SPEC-095 amendment 23). `c2patool` 0.29.1 calls such files `Trusted` and drops the acknowledged failure from its report (`tests/Fixtures/ica/ica-ingredient-failed-signature.png`, `…-changed-reference.png`, `tests/Fixtures/x509/x509-ingredient-failed-signature.png`, `…-changed-reference.png`). **The second issuer list of CAWG §8.1.5.1 (step 666).** Only the first list, the trusted aggregators named in `trusted_ica_issuers`, is kept, as `c2pa-rs` 0.92.1 keeps it; the second, trust anchors that aggregators trace to, is not built, because CAWG 1.4 defines no way to trace a DID to one (SPEC-095 amendment 22). An issuer with a `#fragment` is compared without it in `c2pa-rs` and is `cawg.ica.invalid_issuer` here. **CAWG training-mining and metadata (step 665).** `cawg.training-mining` (CAWG Training and Data Mining Assertion 1.1) and `cawg.metadata` (CAWG Metadata Assertion 1.1) define a shape and no validation: neither has a validation section or a status code of its own. Here, as for every assertion, the hashed URI is checked and the content is shown as decoded; `c2patool` 0.29.1 shows the same content with its keys sorted (`C_with_CAWG_data.jpg`). `c2pa-rs` 0.92.1 checks nothing in a training-mining assertion. It decodes every assertion whose label ends in `.metadata`, `cawg.metadata` included, and stops the validation of a version 2 claim when `@context` is missing (`Claim::verify_metadata`); here that is not judged, as for `c2pa.metadata` (SPEC-063 amendment 2, decided 2026-10-09). `identities()` (SPEC-097 AC5) has no counterpart in `c2patool`, which gives no state per identity; the state is built from the same codes the report carries, plus the C2PA validation's outcome (§9.4.6). **Since step 659** (amendment 21) no identity assertion is refused: an unknown `sig_type` is `cawg.identity.sig_type.unknown`, as `c2patool` 0.29.1 names it on `cawg-identity/validation_method/invalid_sig_type.jpg` (there `Valid`, here `Invalid`). **Since step 658** (amendment 20) the specific hard binding of C2PA §15.12 is asked for, its own for a standard manifest and the parent's for an update manifest, and `cawg.identity.hard_binding_incorrect` is named for another one or one beside it; `c2pa-rs` 0.92.1 looks only for a reference with a hard binding label and never names it, so `tests/Fixtures/ica/ica-binding-ingredient.png` and `ica-binding-both.png` are `Invalid` here and `Valid` in `c2patool` 0.29.1 (with `assertion.mismatch`, as their ingredient reference is outside the own claim). `c2pa-rs` also does not match a reference written absolute against a claim entry written relative (`ica-update-none.png`), where this verifier resolves both. **Since step 657** (amendment 19) a reference into an ingredient's manifest, at any depth, is looked up in that manifest's claim (CAWG 1.4 §5.1.1); `c2pa-rs` 0.92.1 looks in the identity's own claim only, so `tests/Fixtures/ica/ica-ingredient.png` and `ica-ingredient-deep.png` are `Trusted` here and `Valid` with `cawg.identity.assertion.mismatch` ("referenced assertion not in claim") in `c2patool` 0.29.1; with another hash or into a manifest the store does not hold both name the mismatch. **Since step 656** (amendment 18) a reference's `alg` must be the claim's entry's as written (CAWG 1.4 §5.1.1), else `cawg.identity.assertion.mismatch`; `c2pa-rs` 0.92.1 has that comparison commented out, so a file differing only there would be `Valid` in `c2patool` and `Invalid` here (none in the corpus). **Since step 650** (SPEC-096 amendment 1) a `signer_payload` that is not in core deterministic encoding (RFC 8949 §4.2.1) is read as held, not refused: every `cawg.x509.cose` identity measured, `C_with_CAWG_data` and the files `c2patool` 0.29.1 makes, has its keys in `c2pa-rs`'s struct order (`referenced_assertions` before `sig_type`), and the verdicts are `c2patool`'s. Reasoned from `c2pa-rs` 0.92.1, not measured: it verifies over its own re-encoding of the decoded `signer_payload`, so an identity a writer signed in true deterministic order, or with a key `c2pa-rs` does not know, would be `cawg.x509.signature.mismatch` there and validate here. An identity's `COSE_Sign1` or `x5chain` over the claim's bounds is `cawg.x509.signature.mismatch`, and an `rVals` over SPEC-030's is `cawg.x509.ocsp.skipped`, as a claim's. The claim signature's own time stamp gives no `cawg.x509.time_stamp.*` code, as in `c2patool` (measured); a time-stamp assertion's does since step 681. **Since step 649** (SPEC-096 AC8) the named actor's revocation is read from OCSP responses stapled in the identity's `rVals` or held by certificate-status assertions, never from a responder: a revocation at or before the identity's time stamp is `cawg.identity.credential_revoked` and the file `Invalid`, good `cawg.x509.ocsp.not_revoked` only under the identity's trusted time stamp (§8.2.2.3.1), unknown `cawg.x509.ocsp.unknown`, else `cawg.x509.ocsp.skipped`; a revoked CA is `cawg.x509.credential.untrusted` and, since step 679, `cawg.identity.credential_revoked`, the file `Invalid`. `c2patool` 0.29.1 reads none of it: it calls every `tests/Fixtures/x509/x509-ocsp*.png` `Trusted` under the `"cawg"` anchor, the revoked ones included, and gives no `cawg.x509.ocsp.*` code. **Since step 648** (SPEC-096 AC7) the identity's own `sigTst2` is validated, with the codes `c2patool` 0.29.1 gives on the same files (`tests/Fixtures/x509/x509-tst*.png`: `.time_stamp.trusted` and `.validated`, `.untrusted` without a TSA anchor, `.malformed` for two tokens and for a v1 `sigTst`, `.mismatch` for another imprint); a trusted one keeps a certificate valid that has since ended, as there. `c2patool` writes none itself (its CAWG signer drops `tsa_url`). **Since step 647** (SPEC-096 AC6) an emailProtection certificate with one of the six S/MIME policies of CAWG 1.4 §8.2.4.1 is trusted under a `"cawg"` anchor, as `c2patool` 0.29.1 does (`tests/Fixtures/x509/x509-smime.png` `Trusted`, `x509-smime-mailbox.png` `Valid`), up to 31 December 2027 23:59:59 UTC as 1.4 says; `c2pa-rs` 0.92.1 ends it at 31 March 2027, the date of 1.3. **Since step 646** (SPEC-096) a `cawg.x509.cose` identity is no longer refused (one with its own `rVals` was, until step 649): its certificate is trusted only through a `"cawg"` anchor with the EKU documentSigning and the C2PA profile, as `c2patool` 0.29.1 does, but where `c2patool` gives `cawg.identity.well-formed` beside every identity failure and keeps the file `Valid`, this verifier gives no outcome beside a failure, and an expired certificate (`cawg.x509.signature.outside_validity`) or a broken envelope makes the file `Invalid` (decisions 5 and 7; `tests/Fixtures/x509/x509-expired.png`, `c2pa-rs`'s `pad1_invalid`, `pad2_invalid`, `no_hard_binding`, `duplicate_assertion_reference`); a trusted identity is `cawg.identity.trusted` (CAWG 1.4 §7.2), which `c2patool` never gives; a certificate that breaks the profile is `cawg.x509.credential.untrusted`, where `c2patool` adds `cawg.x509.credential.invalid`, a code CAWG does not define (decision 2). `C_with_CAWG_data` is `Valid` as `c2patool` says. **Since step 645** (SPEC-096 AC3, AC4) the signature of a `cawg.x509.cose` credential is checked,: over the bytes of `signer_payload` as held, under the leaf of its `x5chain`, `cawg.x509.signature.validated` or `.mismatch`, and `cawg.x509.algorithm.unsupported` for an algorithm outside C2PA §13.2, as `c2patool` 0.29.1 names them on `c2pa-rs`'s images; a mismatch is a failure that makes the file `Invalid` (SPEC-096 decision 5), where `c2patool` keeps `Valid` (`tests/Fixtures/x509/x509-es256-signature.png`, `x509-es256-payload.png`). **Since step 641** (amendment 12) an identity assertion that breaks a minimum of §5.2's CDDL (an empty `sig_type`, a `role` present but empty or holding an empty text, a `pad2` that is not a byte string) is `cawg.identity.cbor.invalid` and the file `Invalid`; `c2patool` 0.29.1 gives `ica-empty-role.png` `Trusted`. An empty `referenced_assertions` stays `hard_binding_missing`, as `c2pa-rs` names it on purpose. **Since step 639** (amendment 10) an `expected_*` field is ignored, as CAWG 1.4 §5.2 asks (refused before; `c2pa-rs` never reads them, and `c2patool` 0.29.1 gives the step's file `Trusted` as this verifier does), its bytes still bound to the credential's `c2paAsset`. **Since step 629** (amendment 6) `credential_valid` is withheld when the C2PA validation failed (CAWG 1.4 §9.4.6); `c2patool` 0.29.1 gives it beside `assertion.dataHash.mismatch` (`tests/Fixtures/ica/ica-ed25519-pixel.png`). **Since step 630** (amendment 7) a `did:web` document can be read when given (**since step 631** through `TrustSettings::withDidDocuments()` or `--did-document`, amendment 8; `tests/Fixtures/ica/ica-did-web.png`, not run through `c2patool`, which would fetch it from `example.org`): every assertion method must be sound, of type `JsonWebKey2020` or `JsonWebKey` and of this document, and any of them whose key fits the `alg` may have signed; `c2pa-rs` fetches the document and tries the first assertion method only | SPEC-095 (the identity claims aggregation credential); a CAWG spec for the rest |
| Remote manifests (`dcterms:provenance` URL) | fetched over the network | reported as `remote_manifest`, never fetched — `cloud.jpg`, the Photoshop file. Only the first 8 MiB are searched: XMP that sits later (a WAV's `_PMX` chunk after the audio, an MP4's metadata at the end) is not reported. For WAV, `c2patool` 0.27.22 and 0.28.1 report no remote manifest at all (measured in step 213 on a 1 kB and a 9 MB WAV) | never (by design) |
| OCSP staples, certificate revocation | checked; with `verify.ocsp_fetch` on (default off) it also queries the CAs' and the signer's responders | **the responses stapled into the signature are checked** (SPEC-030): a verified `revoked` makes the file `Invalid`, and every file reports whether revocation was checked at all. c2patool 0.27.22 emits no OCSP code of its own on the two fixtures that carry a stapled response, so this verifier says more here, not less. The online queries — the CAs of the path, then the signer — go through a source the caller injects (SPEC-086, SPEC-087, ADR-0007); this package opens no connection | a CRL |
| Assertion content beyond the actions rules of SPEC-018, SPEC-032, SPEC-033 and SPEC-034 — `assertion.required.missing` | validated | not read (`SPEC013_NOT_YET`) — no corpus file shows a difference | M7 / a spec |
| `c2pa.hash.multi-asset` and its `c2pa.hash.data.part`s (a file of several parts, e.g. Ultra HDR) | validated since 0.29.1, when the hard binding mismatches | the same | SPEC-094 |
| JSON report | assertions rendered, thumbnails, ingredient tree | `c2patool`'s five keys, `format`, `has_manifest`, `remote_manifest`, `checks_performed`; assertions rendered as decoded (byte strings as base64, a NaN or infinity as `"NaN"`, `"Infinity"`, `"-Infinity"`), no thumbnails | — |
| Command line | `c2patool <file>` with `--detailed`, `--info`, signing, trust sub-commands, fragments | `bin/c2pa-verify <file> [--settings <path>]`: the JSON report, nothing else (SPEC-019) | — |

## Where the verdicts are equal (measured, code for code)

**A store that can be hidden, here as in `c2patool`** (WebP, WAV; steps
214–218, both versions): a header size that ends before the `C2PA` chunk,
an earlier chunk whose length runs to or past the end of the RIFF chunk,
or stray bytes that misalign the walk before the `C2PA` chunk all make the
file read as having no manifest. Deleting the chunk does the same; C2PA
cannot prevent stripping. "No manifest" never proves that a file had none.

Container extraction (byte-exact by hash), JUMBF, CBOR (floats, indefinite
lengths), claim v1/v2, COSE ES256/384/512, PS256/384/512, Ed25519, hashed
URIs, the data hash with the *cover* rule, certificate profile, chain and
trust under nine settings variants, the timestamp (35 corpus tokens
`validated` with `signature_info.time` byte-equal), the actions opening
rule, the ingredient graph and the ingredient manifests (SPEC-020/021:
seventeen multi-manifest files, sixteen verdicts exactly c2patool's, the
two others by the TSA leniency below) — on every corpus file that is not in an exception list, and on every
own variant, the state and the failure codes with their URLs are
`c2patool`'s. Nothing is more lenient.

A claim whose `alg` is outside §13.1 (`sha224`) while every hashed-URI
entry and the hard binding name their own is `Trusted` here and in
`c2patool` 0.28.1 and 0.28.3: the claim's algorithm is a fallback, and
nothing falls back on it (`claim-alg/entries-alg-claim-sha224.mp4`, step
428). Where something does fall back on it, both say `Invalid` (the
divergence on `binding/claim-alg-sha1.png` below is a code, not a state).

Since step 247 three more are equal. An unknown critical X.509 extension
is `signingCredential.invalid` on the signer and makes an intermediate
`signingCredential.untrusted`, as both versions say (SPEC-046, measured
on `tests/Fixtures/chain-constraints/`). A hard binding under an instance
label (`c2pa.hash.data__1`, C2PA 2.4 §6.4) is verified, and beside another
is `assertion.multipleHardBindings` (SPEC-012 amendment 9; `c2patool`
also runs both hashes). A name constraint over a name that is not UTF-8
is judged byte for byte, as `c2patool` 0.28.1 judges it; 0.27.22 calls
both such files `Invalid` with `claimSignature.mismatch` (SPEC-046
amendment 1).

One case is equal on purpose, and recorded because an upstream fix sits
next to it (step 192). Two fragments of a fragmented stream exchange their
contents, each keeping its own Merkle proof (`seg_2` ↔ `seg_3`). The set
is `Trusted` here and in `c2patool` 0.27.22 and 0.28.1 (step 193). `c2pa-rs` #2702 (on main
since 2026-09-28, in no release yet) makes `location` follow the
physical order of Merkle boxes *inside one file*. This verifier refuses
such a file outright (two C2PA `uuid` boxes, `general.error`). A check of
order across separate fragment files would need the caller's order to be
the playback order, and is left until `c2pa-rs` adds one.

## Where a second implementation disagrees

Measured on 2026-09-22 (step 61) by running `richardwooding/c2pa`
v0.22.0 — an independently written pure-Go verifier — over the same 257
files with the same trust anchors.

| what | here and at `c2patool` | the Go verifier |
|---|---|---|
| A signer whose KeyUsage is `nonRepudiation` alone | `Trusted` (`c2pa-rs`'s rule, mirrored by SPEC-015 on the maintainer's decision) | `signingCredential.invalid` |
| A signer whose EKU is the C2PA signing OID `1.3.6.1.4.1.62558.2.1` | `Trusted` (the OID is on `c2pa-rs`'s accepted list) | `signingCredential.invalid` |
| `c2pa-rs/update_manifest.jpg`: the stale exclusion of a binding written before an update manifest was appended (C2PA 2.4 §15.12.1.1) | `assertion.dataHash.match` — and the digest the assertion records matches the *adjusted* exclusion, measured both ways | `assertion.dataHash.mismatch` |
| Thirteen container-, JUMBF- and claim-level malformations this verifier refuses (`png/crc-wrong`, `jumbf/root-label`, …) | refused here, accepted by `c2patool` | accepted |

## Where this verifier differs by design

| difference | why | where named |
|---|---|---|
| The JPEG box hash: boxes out of order (SPEC-090 AC5) | C2PA 2.4 §15.12.3: *"If the boxes appear out of order, then the manifest shall be rejected with a failure code of `assertion.boxesHash.mismatch`"*. `c2pa-rs` matches names position by position and says `unknownBox` (0.28.6; 0.27.22 says `mismatch`). Both fail the file | SPEC-090 open question 2 |
| The JPEG box hash: a `c2pa.after` box the list names and hashes correctly (data after EOI) | `c2pa` 0.91.11 (#2949) accepts it; here it is `assertion.boxesHash.unknownBox`. §18.7.2 defines `c2pa.after` for multi-part assets only, which this verifier does not read, and a listed trailer is where a polyglot would hide. An unlisted trailer is `unknownBox` in both (0.27.22, older than #2949, calls it `Valid`) | SPEC-090 open question 4 |
| The JPEG box hash: `C2PA` sharing a box-hash-map with another box | `assertion.boxesHash.malformed` here (§18.7.1: the store *"shall also be listed in its own array"*); `c2pa-rs` says `mismatch`. Both fail the file | SPEC-090 AC7 |
| The JPEG box hash: a box-hash-map without `pad`, a box-map without `boxes`, a box-hash-map without `names`, or no `alg` anywhere | `c2patool` (both versions) cannot load the manifest at all (*"missing field `pad`"*, *"unknown algorithm"*). Here `pad` is optional, as the CDDL says, so `box-hash/written-no-pad.jpg` is `Valid` with the root as anchor; the others are `assertion.boxesHash.malformed` or `algorithm.unsupported` on the assertion | step 533 |
| The JPEG box hash: an APP11 `JP` piece of another JUMBF box (another En, as JPEG 360 writes) | `c2pa-rs` skips it while collecting the store and then requires it in the box list (`unknownBox`). This verifier's extractor refuses a second En as a container error (SPEC-001 AC11), so such a file never reaches its box hash; no file carrying one has been seen. An APP11 that is no `JP` piece is passed over by the extractor and is `unknownBox` here as there | SPEC-090 amendment 1 |
| The JPEG box hash: an exclusion inside APP13 or `COM` | `c2pa-rs` allows exclusions in APP1 (Exif, XMP), APP13 and `COM` payloads. Here only SPEC-069's APP1 Exif and XMP payloads; anything else is `mismatch` | SPEC-090 Scope 3, SPEC-069 |
| A redacted assertion kept as a `uuid` box with an ID other than the C2PA Redaction UUID, holding only zeros | `c2pa-rs` checks only that the data is zero, so `c2patool` 0.29.0 says `Trusted`. C2PA 2.5 §14.10.3 names the Redaction UUID; this verifier keeps to it: `assertion.notRedacted`, `Invalid`. Nothing can hide in such a box either way | SPEC-035 amendment 8, open question 5; `redaction-uuid/other-uuid.png` |
| A `redacted_assertions` entry spelled with or without the leading slash, against a reference spelled the other way | `c2pa-rs` compares the entry as written with the reference as written (`store.rs` `is_uri_redacted`, `to_absolute_uri()` keeps a slash-less URI as it is). This verifier compares the normalised reference with slashed entries only: stricter for a slash-less entry, more lenient for a slash-less reference. Both spellings denote the same box; no file carries either | SPEC-090 open question 5 |
| The JPEG box hash: restart markers | Each `RSTn` is its own box here, with the entropy-coded data after it, as §18.7.3.1 and its example list them; `c2pa-rs` counts restart markers as entropy data inside `SOS` (`in_entropy`). No box-hash file with restart markers has been seen, so which one writers follow is not measured | step 533 |
| Plain text (C2PA 2.4 §A.8) is read only when the caller turns it on (`Verifier(text: …)`, `--text`); stock `c2patool` does not read text at all, and the oracle is `c2patool` 0.28.1 built with `unstable_plain_text` | experimental upstream, and Unicode's L2/26-042 objects to the scheme: a verdict format a caller chose, not one that appears under them (step 265) | SPEC-060 open question 1 |
| ML-DSA claim signatures (C2PA 2.5 §12.3.1) are verified only when the caller turns them on (`Verifier(mlDsa: true)`, `FragmentedVerifier(mlDsa: true)`, `--ml-dsa`); `c2patool` 0.29.0 answers `algorithm.unsupported` and `claimSignature.mismatch`, which is the default here too | C2PA 2.5 lets validators support it, and the arithmetic is checked against the Wycheproof vectors; but no `c2patool` verdict exists to measure against, so a caller chooses it (step 569) | SPEC-092 open question 1, amendments 2 and 3 |
| Plain text: a length field that differs from the store's LBox is refused (`manifest.text.corruptedWrapper`, SPEC-060 amendment 3); the oracle says `Valid` (`text/length-too-long.txt`), reading the store with a padding byte after it. Two valid wrappers, and a candidate whose run does not hold its store (cut short, or broken by a letter), are no manifest here as in the oracle (*No claim found*) since SPEC-060 amendment 4 (step 592); they were refused from 0.6.0 | C2PA 2.5 A.8.4.2 ignores a candidate that does not decode, and §14.5.2.6 makes none or more than one valid wrapper no manifest. The frame of `length-too-long` decodes, so its store is judged as a store, and a store that does not match its length field is refused; none can make a `Valid` here that the oracle does not give (step 265) | SPEC-060 AC5, AC6, amendments 1 B and 4 |
| Plain text: a candidate of the magic and version 1 whose store does not fit counts as a wrapper — before a good wrapper it is AC6's error, after one it makes two wrappers — where the oracle skips it and reads the good one. A length field under 8, and a store with an extended LBox (`1`), are refused; the oracle fails in its JUMBF reader or reads the extended size | a frame of this text's own magic that contradicts itself is not passed over in silence (step 269) | SPEC-060 amendment 2 B, D |
| Plain text, with text on: an empty file is `text` without a manifest, and a text that begins with another format's signature (`GIF89a`, `RIFF…WEBP`, `ID3`, `ftyp` at offset 4, and since SPEC-093 the TIFF signatures `II*\0`, `MM\0*`, `II+\0`, `MM\0+`) is read as that format; the oracle picks its reader by the `.txt` extension | this verifier is given a stream, not a file name (SPEC-060 open question 2) | SPEC-060 AC16 (amendment 2) |
| MP3: a C2PA GEOB frame that is compressed, encrypted or under unsynchronisation, that runs past its tag, whose LBox differs from its object, or that appears twice, is refused (`general.error`); `c2patool` finds no claim, or reads the first and judges by the hash, or (LBox) says `Valid` | strict about the store, as for RIFF: each makes the store's bytes or extent uncertain (step 225, both versions) | SPEC-056 AC6–AC10 |
| A `c2pa.opened` whose references are not exactly the one `parentOf` ingredient is `assertion.action.ingredientMismatch`, whatever the order. `c2pa-rs` lets the last reference decide: `c2patool` 0.28.1 and 0.28.3 say `Invalid` to a good reference followed by an unresolvable one or by one to a `componentOf` ingredient, and `Trusted` to the same two the other way round (`opened-references/opened-unresolvable-good.jpg`) and to the good reference twice (`opened-good-twice.jpg`). For `c2pa.placed`, `removed`, `transcoded` and `repackaged`, "at least one good reference" is kept, as in `c2patool` (`placed-*.jpg`, `Trusted` in both) | C2PA 2.4 §15.10.3.2.3 asks for exactly one valid reference to a `parentOf` ingredient, and §15.10.3.3 makes a reference without a destination a failure; an order-dependent verdict is not one to copy (Maurice's choice, step 429) | SPEC-033 amendment 3 |
| A version 2 claim without `alg` whose hashed-URI entries and hard binding each name their own (`claim-alg/entries-alg.mp4`) is judged: `Trusted` under its root. `c2patool` 0.28.1 and 0.28.3 refuse any claim without `alg` (*"unknown algorithm"*, no report). Where no algorithm is named at all, for an entry or the binding, this verifier says `algorithm.unsupported` too (`entries-alg-bmff-no-alg.mp4`: `Invalid`) | C2PA 2.4 §15.4.1 and §15.4.2 let each hash name its own algorithm, the claim's being the fallback; every byte is still hashed with the algorithm the signer named (Maurice's decision, step 427) | SPEC-027 amendment 9 |
| An assertion holding a CBOR NaN or infinity: `c2patool` stops with a decode error; here the file gets its report, the value named `"NaN"`, `"Infinity"` or `"-Infinity"` | JSON has no such numbers (RFC 8259 §6), and a report that cannot be written was a crash (step 247) | SPEC-007 amendment 6, SPEC-019 amendment 2 |
| A store whose ingredient references form a cycle: `c2patool` 0.28.2 refuses it ("cyclic ingredient found in path", no report); here it is read, the reference that closes the cycle is `assertion.ingredient.malformed`, and no ingredient record can acknowledge that (SPEC-070 amendment 4), so the file is `Invalid` | the same verdict family as a refusal, with a report that names the assertion (step 410) | SPEC-020, SPEC-070 amendment 4 |
| A FLAC cut short inside its ID3 tag is reported as `mp3`; `c2patool` errors | what follows a tag that runs past the end of the file cannot be seen; the verdict, `Invalid`, holds (step 243) | a known limit, CHANGELOG 0.3.0 |
| A JPEG with a non-C2PA JUMBF in APP11, then a broken segment, reports `has_manifest: true` | the store is taken as reached at an APP11 JUMBF piece, before its label is read; rare (step 243) | a known limit, SPEC-001 amendment 5 |
| FLAC: an ID3 tag followed by neither `fLaC` nor MPEG audio (a damaged marker, another stream) is `unknown`; `c2patool` reads the tag by the file extension and judges the hash | this verifier never reads a file extension; both say `Invalid` (step 234) | SPEC-057 AC4 |
| MP3: an ID3 tag size that is not syncsafe, or a tag whose size leaves no MPEG audio after it, is `unknown` or `general.error`; `c2patool` finds no claim | the tag header contradicts itself, or the file is not recognisably MP3 | SPEC-056 AC4, AC13, amendment 1 |
| MP3: the grouping flag on a GEOB that still reads as C2PA (no group byte where the flag says one is) is refused; `c2patool` finds no claim | the flag says the body's first byte is something else; reading it as C2PA anyway let a signer get `Valid` here where `c2patool` finds nothing (step 232) | SPEC-056 AC22 |
| MP3: free-format MPEG audio without an ID3 tag is `unknown` | its header gives no frame length to find a second header by (AC17), and accepting one header lets text files through; a known limit | SPEC-056 AC25 |
| MP3: a frame id that is not four capitals or digits, and unsynchronisation with `FF 00` inside the tag, are refused (`general.error`); `c2patool` reads past the first and finds no claim in the second | a walk that has lost its place, or bytes that unsynchronisation changes, could hide a store; the fault keeps that visible (step 230) | SPEC-056 AC18, AC19 |
| MP3 signed by c2pa-ts (an independent writer): its data-hash exclusion covers the whole ID3 tag, not the store; `Invalid` here and in `c2patool` 0.28.1, `Valid` in 0.27.22 | an exclusion wider than the store leaves bytes unhashed that the store does not need (SPEC-012's rule; 0.28.1 now checks the same) | SPEC-056 AC15 |
| A RIFF header size below 4 (WebP, WAV) is refused (`general.error`); `c2patool` finds no claim | the header cannot hold its own form type: it contradicts itself (step 218) | SPEC-003 amendment 4, AC19 |
| A RIFF header size larger than the file (WebP, WAV) is refused (`general.error`) after a scan of the chunk headers; `c2patool` reads `riff-size-plus-one` and calls it `Invalid` with a hash mismatch | reading it would mean walking past the end the header declares; both say `Invalid`, and the report says a manifest was there | SPEC-003 AC5, AC16 and amendment 4 |
| GIF: more than 4,096 extensions before the first image are refused (`general.error`); `c2patool` reads past them (a signed GIF with 5,000 comments: `Trusted` in 0.27.22 and 0.28.1) | a bound on every walk, as ISOBMFF's boxes, RIFF's chunks and ID3's frames (SPEC-024); a real GIF carries a handful | SPEC-059 AC10, amendment 1 D |
| GIF: two `C2PA_GIF` blocks are refused (`general.error`); `c2patool` reads the first and the data hash catches the second (`Invalid`, `assertion.dataHash.mismatch`), or, when the first is empty, says *No claim found* (amendment 1 C). A malformed block (a block size that is not 11, a payload that is not JUMBF, stray bytes after the store, a store cut short) is `Invalid`, `general.error`; `c2patool` stops with an error | a GIF carries one store (C2PA 2.4 §A.3.8: "Quantity: One"); the same verdict state, another code (step 256) | SPEC-059 AC4, AC5, AC6 |
| TIFF: a BigTIFF whose second `c2pa.hash.data` exclusion is not on the count field of tag 52545's entry is `Invalid`, `assertion.dataHash.mismatch`; `c2patool` 0.29.0 and 0.28.1 say `Valid`/`Trusted`. `c2pa-rs` counts 16 bytes per BigTIFF entry instead of 20, so in every BigTIFF where the C2PA entry is not the first in its IFD (every single-page BigTIFF `c2patool` signs) the exclusion lands on another entry, whose 8 bytes are then not hashed, and the count field is | the exclusion is beyond the store and outside the one region TIFF allows (C2PA 2.4 §18.5.5); reported upstream, `contentauth/c2pa-rs` issue 3181 (step 595) | SPEC-093 AC8, open question 3 |
| TIFF: tag 52545 twice (in the first and the last IFD, or twice in one IFD) is refused (`general.error`); `c2pa-rs` reads the one in the last IFD and the data hash catches the other (`Invalid`, `assertion.dataHash.mismatch`) | a TIFF carries one store; the same verdict state, another code (step 598) | SPEC-093 AC5, open question 1 |
| TIFF: a count that does not equal the store's LBox (one more, the store left intact) is refused (`general.error`); `c2patool` reads the count's bytes and the data hash catches it (`Invalid`, `assertion.dataHash.mismatch`) | the count field is outside the hash, so its only protection is that it equals the store's length; the same verdict state, another code (step 598) | SPEC-093 AC6 |
| TIFF: more than 4,096 IFDs in the main chain, or more than 4,096 entries in one IFD, are refused (`general.error`); not measured against `c2patool` | a bound on every walk, as GIF's blocks and RIFF's chunks (SPEC-024 amendment 7); a real TIFF has a handful of IFDs and a few dozen entries | SPEC-093 AC10 |
| TIFF: an IFD whose bytes overlap an IFD already read is refused (`general.error`); not measured against `c2patool`, which detects only a chain that returns to the same offset | IFDs that overlap let a 64 KB file cost seconds to walk (measured, 3.0 s); TIFF 6.0 §2 gives each IFD its own bytes, and no writer measured overlaps them | SPEC-093 amendment 2 B |
| DNG: read as the TIFF it is; no DNG was measured | a DNG's store is in a main IFD and the data hash covers everything else, so nothing DNG-specific is trusted (reasoned) | SPEC-093 open question 4 |
| A RIFF `C2PA` chunk (WebP, WAV, AVI) whose length and the LBox of the box inside it disagree is refused (`general.error`); `c2patool` 0.27.22 and 0.28.1 call `webp/lbox-differs` and `wav/lbox-differs` `Valid`. With the chunk length one too long instead, 0.28.1 now refuses too (`length-differs`, its new location check) | the container disagrees with itself about where the store ends; SPEC-003 refused it from the start (decided 2026-09-20) and SPEC-055 holds WAV to the same rule. Measured on both versions in step 204 | SPEC-003 AC9–AC10, SPEC-055 AC8–AC9 |
| A `c2pa.hash.data` whose exclusions leave no byte of the file to hash (`exclusion-coverage/all-but-store.png`: `[0, 33]`, the store, the rest) is `assertion.dataHash.mismatch`; `c2patool` 0.28.1 and 0.28.2 call it `Trusted`, with the informational `additionalExclusionsPresent`, also after a pixel changed. One exclusion over the whole file is refused by all three (SPEC-012 amendment 7 here) | a hash over nothing binds nothing: the wrong `Trusted` of D. Buchanan's "How to Hack Time, With C2PA" in its three-range form (step 349). A floor; SPEC-069 below answers the rest | SPEC-068 |
| A `c2pa.hash.data` exclusion that holds no part of the store is allowed only inside the payload of a JPEG APP1 Exif or XMP segment of the primary image (what the Google Pixel 10 excludes); anywhere else, and in any other format, it is `assertion.dataHash.mismatch`. `c2patool` 0.28.1 and 0.28.2 honour such an exclusion wherever it lies: `exclusion-coverage/idat-excluded-pixel-edited.png` (PNG image data excluded, a pixel changed) and the JPEG variants over scan data, the ICC profile and a whole Exif segment are `Trusted` there | an allow-list of what a measured writer does fails closed, where a list of what changes the image would miss an entry (step 352). The extra ranges of `binding/exclusion-extra.png` and `exclusions-unsorted.png` are now refused too; both files stay `Invalid` | SPEC-069, SPEC-012 amendment 11 |
| A multi-asset hash: an exclusion inside a part that a whole file may not have (`multi-asset/exclusion-of-whole-part.jpg`, `exclusion-in-second-part.jpg`, `exclusion-in-image.jpg`, `exclusion-at-exif-place.jpg`) is `assertion.multiAssetHash.mismatch`; `c2patool` 0.29.1 calls them `Trusted`, the first also after every byte of the excluded part was changed | the two rows above, for a part: trust in bytes nobody signed. Only the signer can write such a list | SPEC-094 amendment 1 |
| A multi-asset hash: more than 64 parts, or a part that ends past the largest integer, is `malformed`; a store that lies across two parts is `mismatch`; a gap after a part with a wrong hash is `malformed`, where `c2patool` 0.29.1 says `mismatch`. The first three are `Trusted` there (`multi-asset/parts-65.jpg`, `sum-too-large.jpg`, `store-in-two-parts.jpg`) | bounds on the input, and the store must be covered whole by one part's hash; the list is read whole before anything is hashed | SPEC-094 amendments 1 and 2 |
| A box hash beside a multi-asset hash, with data after the image: when the box list names that data as `c2pa.after`, the complete file is `assertion.boxesHash.unknownBox` here and `Trusted` in `c2patool` 0.29.1. Without its optional last part the file is `Trusted` here, by the list of parts, and `Invalid` there. No real file with both is known | the box hash does not read data after EOI (the `c2pa.after` row above); and after a mismatch §15.12.4 reads the list whatever the kind of hard binding. Every byte that is in the file is covered by the list | SPEC-090, SPEC-094 |
| A multi-asset hash is never read by `FragmentedVerifier`, with fragments or without any; not measured against `c2patool` | the list covers one file; a fragment that was changed would be excused by it | SPEC-094 amendment 2 |
| A `c2pa.hash.bmff` exclusion is allowed only for what `c2pa-rs` writes: the C2PA `uuid` box, `ftyp`, `mfra`, `free`, `skip` and `mfra/tfra`. Any other path, matching a box or not, is `assertion.bmffHash.mismatch`; so, since SPEC-071 amendment 1, is an offset table (`stco`, `co64`, `meta/iloc`, `tfhd`, `trun`), which an older `c2pa-rs` (v2) excluded and today's hashes (C2PA 2.4 §18.6.2). `c2patool` 0.28.1 and 0.28.2 honour `/mdat` and `/moov`, also after a byte of the excluded box changed (`bmff-exclusion-coverage/*-edited.mp4`: `Trusted`) | the BMFF twin of SPEC-069: an allow-list fails closed (step 358). Since SPEC-072, Pixel Camera's own exclusions are on the list too | SPEC-071, SPEC-072 |
| A track excluded by index (`/moov[1]/trak[n]`, as Pixel Camera writes it) is allowed only when its handler is `meta` (timed metadata). A video or audio track excluded that way is `assertion.bmffHash.mismatch`; `c2patool` 0.28.1 and 0.28.2 call `pixel-shape/pixel-shape-video-track.mp4` `Trusted`. Pixel videos themselves verify here since SPEC-072, as in `c2patool` (the QuickTime-style `meta` and indexed paths are read) | a video track's sample table says which `mdat` bytes are frames; excluding it could unbind the picture (step 360) | SPEC-072 |
| Beside a Merkle tree over the `mdat`, an `/mdat` exclusion is allowed only with subsets that start at offset 16 or later, where the leaves begin. The whole box excluded is `assertion.bmffHash.mismatch`; `c2patool` 0.28.3 and 0.28.1 call `mdat-merkle/mdat-whole.mp4` `Trusted`, also with byte 12 of the `mdat` changed | with the whole box excluded, the bytes between the `mdat` header and the first leaf are under neither the hash nor a leaf (step 446) | SPEC-080 amendment 1 |
| A merkle map whose `hashes` is no row of the tree (`mdat-merkle/hashes-four.mp4`: four copies of the root for six leaves) is `assertion.bmffHash.mismatch`; both `c2patool` versions call it `Trusted` | C2PA 2.4 §15.12.2.1 defines `hashes` as a row of the tree; a structure that is not what the specification defines is refused rather than read some other way (ADR-0005). A changed byte in that file is `Invalid` in `c2patool` too | SPEC-080 amendment 1 |
| A failure an ingredient assertion recorded about its ingredient (C2PA 2.4 §18.16.12.4: the writer "acknowledged" it) is reported under that ingredient's `validationDeltas.informational`, with its own code, marked `acknowledged` and explained as *"acknowledged by the signer of … not counted in the verdict"*. `c2patool` drops it from the report. The state is the same in both, and `validation_status` (failures only) is unchanged | a signer can hide a tampered ingredient by recording its failure (N. Krawetz, "Malicious nested manifest alteration"). The rule stays the specification's; the fact is no longer silent (step 355). Over the corpus: 31 files gain such lines, mostly `signingCredential.untrusted` | SPEC-070 (amending SPEC-021 AC4) |
| In a v3 ingredient assertion, a failure counts as acknowledged only when it was recorded under `failure`. Recorded under `success` or `informational`, it is not: it stays a failure and the file is `Invalid`. `c2patool` 0.27.22 and 0.28.2 drop it wherever it was filed: `acknowledged-kind/recorded-success.jpg` and `recorded-informational.jpg` (an ingredient whose claim signature is broken) are `Trusted` there. A v1/v2 `validationStatus` has no lists, and is compared on code and url as before | C2PA 2.4 §18.16.12.4.3: the comparison "shall consider the status type (success, informational, or failure), code, and url"; `c2pa-rs` replaces the recorded type with one derived from the code (`validation_results.rs`, `from_store`). No file in the corpus files a failure in another list (step 363) | SPEC-070 amendment 2 |
| An icon that names a data box (earlier versions' mechanism, C2PA 2.4 §10.2.3.2 and §18.12.1) is read and its hash checked: a box that is not there is `assertion.missing`, changed bytes are `assertion.hashedURI.mismatch`. `c2pa-rs` accepts such an icon without a hash check: `c2patool` 0.28.1 reads a changed byte, a renamed box and a child that is not a superbox all as `Trusted` | trust in an unchecked reference (ADR-0005). Data boxes were refused outright until a real file had one (C2PA Sign 1.4.11 with `c2patool` 0.9.12, a site logo) | SPEC-067 (replacing SPEC-034 amendment 1). Since then a redaction that names a data box is checked too: a box that still holds bytes is `assertion.notRedacted`, where the redaction used to be skipped (SPEC-067 amendment 1) |
| An icon that is not a hashed URI (a resource reference `{format, identifier}`) is `hashedURI.missing` on the claim or the actions assertion that holds it, as in `c2patool` 0.28.6 (`c2pa` 0.91.11); 0.27.22 to 0.28.3 did not check it and say `Trusted` | C2PA 2.4 §10.2.3.2: the value of an icon *"shall be a hashed URI"* | SPEC-034 amendment 3 (step 522) |
| An icon that is a text is `hashedURI.missing` on the claim (`Invalid`); `c2patool` 0.28.6 and 0.28.3 cannot decode such a claim and give no report | one rule for every icon that is not a hashed URI, and the rest of the report kept | SPEC-034 amendment 4 (step 522) |
| `relatedAssertions` and the watermark's soft binding are checked; `c2patool` 0.27.22 did not check them (0.28.0 does) | C2PA 2.4 §15.10.3.2.3 | SPEC-033 AC6–AC7 |
| An ingredient manifest whose claim `alg` is outside `sha256`/`sha384`/`sha512` (`crc32b`): its own hashed URIs are `algorithm.unsupported`; `c2patool` 0.27.22 reports `assertion.hashedURI.mismatch` for them. Same state (`Invalid`), and the ingredient check's own code is `c2patool`'s | `HashedUriCheck` names the reason (C2PA 2.4 §13.1) where `c2pa-rs` computes no hash and compares | SPEC-052 amendment 1, AC5 |
| The same for the active manifest: a claim `alg` outside `sha256`/`sha384`/`sha512` (`binding/claim-alg-sha1.png`) makes every hashed URI `algorithm.unsupported`, where `c2patool` 0.27.22 and 0.28.1 and `c2pa-web` 0.15.3 report `assertion.hashedURI.mismatch` (*"hash does not match assertion data"*). Same state (`Invalid`); the drift alarm maps the code to `c2patool`'s | as above: the reason is named, not a digest that cannot match (C2PA 2.4 §13.1, §15.4.2) | SPEC-011 AC7 and its kept divergences (step 347) |
| A second assertion box under a label the claim already names (`binding/hard-bindings-two.png`, a duplicated `c2pa.hash.data`) is also `assertion.undeclared`, beside the `assertion.multipleHardBindings` all three report; `c2patool` 0.27.22 and 0.28.1 and `c2pa-web` 0.15.3 do not name the second box. Same state (`Invalid`); the drift alarm leaves the code out | the claim's entry resolves to the first box, so the second is vouched for by nobody, and a box nobody vouches for must not pass unnoticed | SPEC-011 decision 2, AC5 (step 347) |
| A signer certificate whose validity is a UTCTime without seconds (`2401010000Z`, BER that RFC 5280 §4.1.2.5.1 and DER forbid) is `signingCredential.invalid`; both `c2patool` versions read it (`Valid`, `untrusted` with the anchor supplied) | OpenSSL 3.6 refuses to read the certificate, and the verifier's own DER reader refuses the time where an older OpenSSL reads it; no real certificate is known to carry one | SPEC-044 AC4 |
| A validity time with a fraction of a second (`20500101000000.5Z`, which RFC 5280 §4.1.2.5.2 forbids) is read with the fraction dropped, as `c2patool` 0.27.22 does; 0.28.0 does not trust such a certificate, for a reason not measured | ADR-0005: refusing would protect no verdict. An expired certificate with a fraction is `signingCredential.expired` in all three | SPEC-044 amendment 1 |
| An action's ingredient reference is resolved by its label, as `c2pa-rs` does, not by its hash; a `c2pa.removed` reference is looked up in the current claim, as `c2pa-rs` does, where §15.10.3.2.3 says *another manifest* | maintainer's decision (open question 2); no fixture shows either reading | SPEC-033 open questions 2–3 |
| The external-reference checks themselves (a `location` with a `url`, the forbidden labels) are `c2patool` 0.28.0's; 0.27.22 accepted all of them | §15.10.3.2.2 | SPEC-032 AC4–AC5 |
| `c2pa.created` without `digitalSourceType` is refused in v2 claims only, as `c2pa-rs` does; C2PA 2.4 states it for the claim generator (§18.15.2), not among §15's validation steps | the verdict follows `c2patool` (maintainer's decision) | SPEC-032 AC1–AC2 |
| A signing certificate that is not a CA but carries a `pathLenConstraint` is `signingCredential.invalid`, so `Invalid`; `c2patool` 0.29.1 says `Valid` with `signingCredential.untrusted` (its OpenSSL chain check, `X509_STRICT`), and its profile check does not look at it. VPRO's published signing certificate has it | C2PA 2.5 §13.5.1.1 (Basic Constraints follow RFC 5280 §4.2.1.9) and the profile's "reject certificates that do not comply", `signingCredential.invalid` | SPEC-015 amendment 13; trust matrix `leaf-pathlen` |
| An empty `gathered_assertions` is `claim.malformed`; `c2pa-rs` reads it as none, quoting the CDDL's `1*` in its decoder without checking it. `c2pa-ts` 0.18.0 writes it, so its files (VPRO's among them) are refused here and read by `c2patool` 0.29.1 | C2PA 2.5 §10.2.2 and its CDDL: when present, one or more entries | SPEC-007 amendment 14 |
| A hard binding referenced only from `gathered_assertions` is `claim.hardBindings.missing`; `c2patool` 0.27.22 accepted it (0.28.0 refuses it too, without a report) | C2PA 2.4 §10.2.2: `created_assertions` shall reference the hard binding | SPEC-013 amendment 13, AC19 |
| The allowed list never trusts a timestamp authority; `c2pa-rs` 0.91.0 checks its end-entity set for TSAs too (read, not measurable through `c2patool`, which trusts these TSAs without anchors) | C2PA 2.4 §14.4.3: the private credential store *"shall not apply to validating time-stamps"*; step 114 showed a TSA on the list excusing an expired signer | SPEC-017 amendment 5, AC13 |
| Neither this verifier nor `c2patool` ties trust anchors to EKUs (C2PA 2.4 §14.5.1.2): a certificate without the claim-signing EKU under a C2PA Trust List anchor is `Trusted` in both — with one exception measured in SPEC-078: a leaf whose only EKU is id-kp-documentSigning (the conformance programme's test certificate) is `Invalid` in `c2patool` 0.28.x unless a `trust_config` lists that EKU, and `Trusted` here, whose built-in list always holds it. `c2patool` 0.29.0 accepts it too: `conformance-test/signed.{jpg,png,webp}` are `Trusted` in both under the test root (step 553) | the shared settings format cannot express the association; named rather than invented | `docs/conformance.md`, *Outside the catalogue*; `notes/step-113-anchors-and-ekus.md` |
| A leaf whose only EKU is the C2PA claim-signing OID (`1.3.6.1.4.1.62558.2.1`), or documentSigning, is accepted by default; `c2patool` 0.28.x calls it `signingCredential.invalid` unless `trust_config` lists it, and 0.27.22 and 0.29.0 accept it, as here (step 549: `profile/eku-c2pa.png` and the conformance files move to `Valid` in 0.29.0) | C2PA 2.4 §14.4.1 makes claim-signing *the* C2PA signer EKU; 0.28.0 no longer applies its own `valid_eku_oids.cfg` by default (step 112). It shows on real files too: OpenAI signers issued by Trufo carry only these two EKUs, and 0.28.0 calls six GPT Image 2 and 2.5 files from September 2026 `Invalid` that both this verifier and 0.27.22 call `Valid` (step 141) | SPEC-015; `notes/step-112-claim-signing-eku.md`; ADR-0005, addendum |
| A `trust.anchors` entry counts only for its own `trust_kind`: a `"tsa"` or `"cawg"` entry anchors no signer, a `"manifest"` entry anchors no timestamp authority; `c2patool` 0.28.0 lets every entry anchor everything | C2PA 2.4 §14.4.1–§14.4.2 keep the lists separate; the `"cawg"` list is the Mozilla S/MIME root store, and copying `c2patool` would let an ordinary S/MIME certificate sign C2PA content as `Trusted` | SPEC-031 AC6 |
| Under the legacy `trust.trust_anchors`, a signer whose only EKU is Time Stamping is `signingCredential.untrusted` unless a `"manifest"` entry or the allowed list vouches for it; both `c2patool` versions call it `Trusted` | the legacy field anchors time-stamping authorities too, so a TSA key would otherwise sign manifests as `Trusted` (ADR-0005: it prevents unchecked trust) | SPEC-031 AC9 |
| A name constraint of a form other than `directoryName` or `rfc822Name` (`dNSName`, URI, IP address, …) makes every certificate below it `signingCredential.untrusted`; both `c2patool` versions, through OpenSSL, evaluate those forms and can call such a chain `Trusted` | ADR-0005: a constraint this verifier cannot evaluate is not taken as met; no signing chain measured carries name constraints at all | SPEC-046 AC5 |
| In a claim v2 or later, a signer's `x5chain` outside the protected header is `signingCredential.invalid`; every `c2patool` measured reads an unprotected `"x5chain"` for every claim version and calls such a file `Trusted`, and 0.29.0 reads an unprotected label 33 too (`c2pa` #2895). Under their own root, `chain-constraints/x5chain-unprotected`, `x5chain-both` (label 33 protected, another certificate under `"x5chain"` unprotected: two credentials here since SPEC-047 amendment 3), `x5chain-text-unprotected` are `Trusted` in 0.29.0, and `x5chain-swapped` and `x5chain-text-swapped`, whose unprotected certificate was swapped after signing for one of the same key naming `O=Adobe Inc`, are `Trusted` with issuer "Adobe Inc"; all five are `Invalid` here | the unprotected header is not signed (RFC 9052 §3), so the certificate shown as the signer could be swapped for another for the same key, as the two swapped probes show; C2PA 2.5 §13.2 says the credential shall be in the protected header, and §13.5's *accept either label* does not say where. A claim v1 keeps the older form (maintainer's decision, ADR-0005). Measured in step 560: the swap works only where the signer put the chain in the unprotected header alone. On a file whose chain is protected, a chain added afterwards gives no report in 0.29.0 (label 33), or 0.29.0 keeps the protected chain (`"x5chain"`); both are `Invalid` here. Of the 51 third-party files in the corpus whose signature box is readable, none has the chain unprotected under label 33; 30, all claim v1, carry it only unprotected under `"x5chain"`, swappable in every `c2patool` measured (recounted in step 563). A swap needs a second certificate that a trusted CA issued for the same key | SPEC-047 AC1–AC3; steps 549, 560, 563 |
| A certificate between the anchor and the leaf signed over MD5 or SHA-1 (RSASSA-PSS included, whose default hash is SHA-1) makes the path `signingCredential.untrusted`, and a leaf signed with RSASSA-PSS over SHA-1 is `signingCredential.invalid`; OpenSSL and both `c2patool` versions accept all of them | chosen-prefix collisions on SHA-1 and MD5 let a certificate be forged that its CA never issued (ADR-0005: it prevents unchecked trust); RSA keys of 1024 bits stay as the oracles judge them | SPEC-048 |
| An RSA key whose public exponent is below 3 or even (read from its subjectPublicKeyInfo, so `id-RSASSA-PSS` keys included) is `signingCredential.invalid` in the leaf and makes the path `signingCredential.untrusted` between the anchor and the leaf; `c2patool` 0.27.22 and 0.28.0 call an `e = 1` leaf `Trusted`, c2pa-rs 0.91.1 refuses it in the leaf only | with `e = 1` a signature needs no private key, so the leaf's claim, or anything an intermediate issued, could be made by anyone (ADR-0005: it prevents a wrong `Trusted`); RFC 8017 §3.1 requires an odd exponent of at least 3 | SPEC-049 |
| A top-level `trust.allowed_list` is refused (exit 2, a message naming `trust.anchors[].allowed_list`); `c2patool` 0.28.0 drops it without a word, 0.27.22 honoured it | the same settings file would otherwise mean `Trusted` here and `Valid` there, silently; it prevents no wrong `Valid`, but a shared settings file whose meaning differs without a word is a trust fault for whoever shares it (step 145) | SPEC-031 AC4 |
| An unknown key inside a `trust.anchors` entry, or an `allowed_list` on a `"tsa"` entry, is refused; `c2patool` 0.28.0 ignores both | settings are whole or absent (SPEC-014 AC7): a mistyped key would otherwise drop a restriction silently and widen trust; §14.4.3 keeps the allowed list away from time-stamps | SPEC-031 AC5, AC6 |
| The legacy `trust.trust_anchors` string anchors signers *and* timestamp authorities, as in `c2patool` — which §14.4.2 (*"shall be separate"*) does not want | kept for compatibility: every existing settings file keeps its meaning; `trust.anchors` is the conformant way | SPEC-031 open question 5 |
| A `c2pa.hash.data` exclusion that holds the store **and** other bytes is `assertion.dataHash.mismatch`; `c2patool` 0.27.22 accepts it and calls the three `truepic-20230212-*` files `Trusted` under their root | C2PA 2.4 VAL-ASSE-0043/0044, and a changed EXIF date stayed `Trusted` under 0.27.22's rule (step 108); `c2patool` 0.28.0 agrees with this verifier | SPEC-012 amendment 7 |
| A timestamp authority is trusted **only** through the configured anchors; `c2patool` reports `timeStamp.trusted` for DigiCert and Truepic TSAs with no anchor configured and `untrusted` for a 2025 DigiCert responder. Step 40 §5 found this not derivable from the 0.90.22 source; `c2pa-rs` at `ada3e4a` says why: for a **claim v1** it switches `verify_timestamp_trust` off (`claim.rs`), and `c2patool` 0.28.0 reports such a stamp as *"legacy timestamp cert trusted"* (step 146) | C2PA 2.4 §15.8.2: a *trusted* timestamp; trust by observation is not trust. It prevents a wrong `Valid`: an unanchored TSA can place an expired or stolen signer's signature inside its validity (ADR-0005) | ADR-0004 decision 3; `_TSA_NOT_CONFIGURED` (Truepic ×3, `ocsp*`, `exp-test1`, Amazon, Pixel — `expired` at now here, `Valid` there; with the anchor configured they are equal, measured in SPEC-017 AC6/AC11/AC12) |
| `claimSignature.validated` is kept beside `signingCredential.untrusted`; C2PA 2.4 §15.7 says an untrusted chain rejects the claim, and the code is assigned only *"if the claim has not yet been rejected"* | `c2pa` withholds it on every other refusal but not on this one (*"An untrusted credential does not count here"*); following the text would take it from every file without trust settings, and the reports would no longer compare (the maintainer's choice, 2026-11-23) | SPEC-010 amendment 7 |
| A timestamp authority's leaf that fails the certificate profile (no keyUsage, `CA:TRUE`, SHA-1, an extended key usage other than timeStamping alone) makes the time-stamp `timeStamp.untrusted`, and it is ignored: the signer is judged at the validation time. This is what `c2patool` 0.29.0 does; 0.28.x made the file `Invalid` with `signingCredential.invalid`, and this verifier followed that from SPEC-017 amendment 8 until amendment 12. With `verify_trust: false` this verifier checks no TSA at all, where `c2patool` still does (its separate `verify_timestamp_trust`) | C2PA 2.4 §15.8.2 (2.5 §14.8.2): an invalid TSA certificate is an untrusted time-stamp, not a fault in the signer; equal verdicts with 0.29.0 on the eleven probes (step 550). The `verify_trust: false` case is more lenient here, and only when the caller turns trust off | SPEC-017 amendments 8 and 12, AC14, AC15 |
| `timeStamp.*` is informational, as at `c2patool`; the timestamp's one effect is the time the signer's validity is judged at | c2pa-rs logs every timestamp fault informational | SPEC-017 |
| A failing fragmented stream says **which file** failed; `c2patool` gives the same code for a changed init segment, a changed fragment and a foreign one | a stream is many files, and a verdict that names none leaves the caller to bisect by hand | SPEC-028 AC2–AC4 |
| An ingredient manifest with a **v1 claim** whose assertions the store redacts is judged by its box hash, which then fails (`ingredient.manifest.mismatch`); `c2pa-rs` skips both the box hash and the claim-signature method and says nothing | a manifest that nothing binds is not passed on trust; no file has one | SPEC-035 amendment 3 |
| A `c2pa.redacted` action **without `parameters`** passes, as in both `c2patool` versions; C2PA 2.4 §15.10.3.2.3 would reject it with `assertion.action.redactionMismatch` | the maintainer's choice (SPEC-037 open question 1): verdicts equal to `c2patool`'s; no asset byte is involved | SPEC-037 |
| A `c2pa.redacted` reference to a manifest's label it does not list is `assertion.notRedacted`, as `c2pa-rs` names it; 2.4 says `redactionMismatch` | the codes compare with `c2patool` | SPEC-037 open question 4 |
| A BMFF hash assertion without an `exclusions` key is `assertion.bmffHash.malformed`; `c2patool` gives no report at all (*"missing field `exclusions`"*) | a report that says why | SPEC-038 open question 2 |
| A `subset` entry of length 0 that is not the last is `malformed` (it runs to the end of the box, so it overlaps what follows); `c2pa-rs` does not check it | C2PA 2.4: only the last entry may run to the end; otherwise the bytes after it could escape the hash (reasoned, not measured against `c2pa-rs`'s hashing) | SPEC-038 open question 3 |
| A signer outside its certificate's validity is `signingCredential.expired`, as `c2patool` 0.27.22, 0.28.0, 0.28.1 and 0.28.3 report it (stored answers under `tests/Fixtures/`); C2PA 2.4 §15.8.2 and 2.5 name that case `claimSignature.outsideValidity`. `signingCredential.expired` was a standard code in C2PA 1.0, 1.4 and 2.0, stood beside `outsideValidity` in the 2.1 table (whose validation text already prescribes `outsideValidity`), and is gone from 2.2 on | the codes compare with `c2patool`; the verdict is the same (`Invalid`). Whether `claimSignature.outsideValidity` is added waits for the minor that gathers the codes of §15.2.2 reported under another name | SPEC-015; `docs/conformance.md` `PRED-CRYP-016` |
| A relative entry in `redacted_assertions` excuses no missing assertion; `c2pa-rs` does not resolve it either, and reports it verbatim | measured on `binding/claim-redacted.png` | SPEC-035 amendment 2 |
| A CAWG identity assertion was `Invalid` until validated (up to `0.13.2`); since `0.14.0` every one is validated, and a failure of the identity makes the file `Invalid` (the CAWG row above) | no `Trusted` on a credential never examined (`C_with_CAWG_data`); CAWG 1.4 §7.2 makes a failed identity a failure | SPEC-013 amendment 7, SPEC-095, SPEC-096 |
| The data hash is not read after a hashed-URI *mismatch* on `c2pa.hash.data` (four own variants report a strict subset of `c2patool`'s failures) | the assertion is not what the signer saw | SPEC-011 decision 1, `SPEC013_SUBSET_ONLY` |
| A parse fault stops this verifier where `c2patool` goes on (`json-broken`) | a report, not a guess | `SPEC013_SUBSET_ONLY` |
| Some faults `c2patool` reports with a hard exit (no JSON) are a report here: `claim missing hard binding`, `No Action array in Actions`, undecodable assertions | the caller gets a verdict and a reason either way | SPEC-012, SPEC-018 |
| A hash assertion in an update manifest is `manifest.update.invalid`; `c2patool` reports nothing and validates the assertion as the asset's binding (`Trusted`) — its rule for this sits in unreachable code (`c2pa-rs claim.rs verify_internal`) | C2PA 2.4 §11.2.3: "An Update Manifest shall not contain assertions of types `c2pa.hash.data` …"; otherwise an update manifest could rebind the asset to other bytes | SPEC-022 amendment 2 |
| A standard manifest with two `parentOf` ingredients that name no manifest is `manifest.multipleParents` (`Invalid`); `c2patool` 0.27.22 agrees, 0.28.0 to 0.28.2 say `Trusted`, because c2pa 0.91 counts only a parent that names a manifest | C2PA 2.4 §15.10.1.2 counts the ingredient assertions whose relationship is `parentOf`, with no condition on a manifest reference | SPEC-022 amendment 7 (step 346) |
| A manifest in the store that **no ingredient assertion names** is never validated — its signature may be broken and the file is still `Trusted` — while both this verifier and `c2patool` still render it under `manifests` | C2PA 2.4 §15.11.3.3: "Validators should ignore any additional C2PA Manifests that appear in the C2PA Manifest Store but are not in the list of ingredient manifests"; §15's vocabulary has no code for one, and this project invents none | step 60, `tests/Fixtures/m7-absence/unreferenced-broken.png` |
| A v3 ingredient assertion **without `claimSignature`** is read, though §18.16.12.3 says both hashed URIs shall be stored (`c2patool` reads it too) | the second URI is needed only for the claim-signature method, which redactions force; when they do and it is absent, the ingredient is `ingredient.claimSignature.missing` (SPEC-035) | step 60, `no-claim-signature.png` |
| A signer's chain under label 33 in both COSE headers is refused (`signingCredential.invalid`); `c2patool` 0.27.22 to 0.28.6 call it `Trusted`, and 0.29.0 gives no report (`Error: COSE verifier failure`, `manifest-probes/x5chain-unprotected-too.png`), so neither says `Valid` now | C2PA 2.4 §14.5: the same label in both buckets is two credentials, and *"a validator shall reject the claim signature as malformed"* | SPEC-047 amendment 2 (0.6.0) |
| Label 33 and `"x5chain"` holding the same chain are one credential and label 33 is used, as C2PA 2.5 §13.2 and §13.5 say and `c2patool` 0.29.0 does (`chain-constraints/x5chain-same-unprotected.png`: `Trusted` in both). Different chains under the two labels are refused here (`signingCredential.invalid`); 0.29.0 uses label 33 and calls `x5chain-both.png` (another certificate under `"x5chain"` unprotected) `Trusted` | stricter by decision (form (b)): §13.2 names the exception as *"the same X.509 certificate chain"*; a different chain beside the signed one is a second credential, and accepting it would let a file carry an unsigned second signer. Nothing unsigned decides either way. `"x5chain"` protected beside label 33 unprotected stays refused: 2.5 read literally would use the unsigned 33 | SPEC-047 amendment 3, step 590 |
| Every certificate above the signer, the trust anchor included, is held to the certificate profile (algorithm, RSASSA-PSS parameters, curve, RSA of 2048 bits or more, version 3, an Authority Key Identifier unless self-signed); `c2pa-rs` holds only the signer's to it, so an RSA-1024 or secp256k1 intermediate, or an RSA-1024 or SHA-1-signed anchor, is `Trusted` there and `Valid` (untrusted) here | C2PA 2.4 §14.5.1.1: *"All certificates shall fulfill"* the profile; no real file in the corpus moves | SPEC-014 amendment 8 (0.6.0) |
| A manifest signer's KeyUsage must assert Digital Signature; Non Repudiation alone is `Trusted` in `c2patool` up to 0.28.3, `signingCredential.invalid` here (a timestamp authority keeps the old rule); 0.28.6 agrees, the same exception included (step 521) | C2PA 2.4 §14.5.1.1: certificates that sign C2PA manifests *"shall assert the digitalSignature bit"* | SPEC-015 amendment 10 (0.6.0) |
| A store with two manifests of one label is `claim.malformed`; `c2patool` takes the last box as active, so `[X, X', Y]` is `Trusted` there | C2PA 2.4 §8.1: a label identifies one manifest; which one an ingredient means is a guess | SPEC-007 amendment 7 (0.6.0) |
| The original preservation image of a `c2pa.alternative-content-representation` is checked (count, shape, part index, embedded hash); `c2pa-rs` has no code for it, so `c2patool` is `Trusted` on every probe | C2PA 2.4 §15.10.3.2.7 | SPEC-065 (0.6.0) |
| An ingredient manifest whose signer stapled a verified `revoked` response makes the file `Invalid` (`signingCredential.ocsp.revoked` under that ingredient), also when the store carries no certificate-status assertion; a `good` or no response adds nothing under the ingredient. `c2patool` 0.28.1 and 0.28.3 report no OCSP code for these responses, on an ingredient or on the active manifest: `ingredient-staple/child-staple-revoked.png` is `Trusted` there | C2PA 2.4 §15.11.3.3.1 validates an ingredient's revocation as §15.9 does; a revoked signer counts the same in the history as on the active manifest (SPEC-030; Maurice's choice, step 430) | SPEC-066 amendment 2 |
| With a revocation source, an online lookup changes the `signingCredential.ocsp.*` status only. `c2patool` 0.28.3 with `verify.ocsp_fetch` on validates the time-stamp a second time on its fetch path and can add failures that have nothing to do with revocation: `writers/trustnxt-20260113-icon-signed-timestamp.jpg` falls from `Valid` to `Invalid` there (`signingCredential.invalid`, "certificate missing mandatory EKU") with nothing fetched; here it stays `Valid` | an exception beside ADR-0005, more lenient than `c2patool` on the opt-in path only: a revocation lookup that adds an unrelated failure would make the verdict depend on whether the caller asked online. With the default source nothing differs from `c2patool`'s default | ADR-0007, SPEC-086 |
| With a revocation source, the signer is asked about with the issuer the chain walk verified: the anchor itself when it issued the signer, whatever `x5chain` carries second; for a signer on the allowed list or itself an anchor, `x5chain[1]` only when its subject is the signer's issuer and its key verifies the signer's signature. `c2pa-rs` 0.91.1 takes `x5chain[1]` when its subject matches the signer's issuer, by name only, else the first signing anchor with that subject (read: `crypto/cose/ocsp.rs`, `ocsp_signing_chain()`, not measured) | a certificate that only shares a name builds a question no responder answers about the right issuer, and the signer escapes the lookup (ADR-0005) | SPEC-086 amendment 2 |
| A trusted signer's stored OCSP responses (stapled, or from certificate-status assertions) are read against the issuer the chain walk verified, not against `x5chain[1]`; without a verified issuer none is read. `revocation-stored-issuer/leaf-alone-revoked.png` (`x5chain` [L], L issued by the anchor R, R's `revoked` stapled) is `Invalid` here, `Trusted` with no OCSP code in `c2patool` 0.28.3; a stapled `good` signed by a certificate carrying R's name and another key (`leaf-twin-forged.png`) is not believed here, and `c2patool` reports no OCSP code for it either | a certificate merely carried in `x5chain` is chosen by the file's author; reading the staple against it let a forged `good` keep a revocation source from being asked (ADR-0005) | SPEC-030 amendment 5 |
| A stapled OCSP response that answers `unknown` about the signer is reported as `signingCredential.ocsp.unknown` (informational); `c2patool` 0.28.3 reports no OCSP code for it (`revocation-unknown/leaf-unknown.png`, `Trusted` in both). With a revocation source the source is asked after it, as `c2pa-rs` 0.91.1 fetches when a staple is neither revoked nor not-revoked; only a decisive answer replaces the `unknown` | C2PA 2.4 §15.9.2 records `unknown`; an unsigned header must not block the lookup | SPEC-030, SPEC-086 amendment 3 |
| With a revocation source, the CAs of the path are asked about also when the signer's stapled response proves `notRevoked`; `c2pa-rs` 0.91.1 asks them only when the signer's staple proved nothing (`check_ocsp_status` returns first). `writers/openai-20260826-c2pa_2x.png` at 2026-08-26T12:00:00Z: its CA is asked here, not there | a current `good` about the signer says nothing about its issuer; asking prevents a `Trusted` under a revoked CA (ADR-0005) | SPEC-087 AC5 |
| With a revocation source, the responder urls passed to it are only those whose every byte is visible ASCII (0x21–0x7E): a url from the AIA with CR, LF, NUL, a space, a tab, DEL or a non-ASCII byte is dropped. `c2pa-rs` 0.91.1 passes the url to `url::Url::parse`, whose WHATWG parsing strips tab, CR and LF and uses the rest (read: `crypto/ocsp/fetch.rs`, not measured) | RFC 3986 §2 allows none of these bytes in a URI; a caller building its own HTTP request must not receive them (ADR-0005; no verdict changes) | SPEC-086 amendment 4 |
| A stapled OCSP response that verifiably reports a CA of the path revoked leaves the signer untrusted, and `c2pa.certificate-status` assertions in the store are used for the signers they name; `c2pa-rs` matches the end-entity only and leaves the assertions off by default. Since 0.29.0 (`c2pa` #3019) it reads a response signed by the issuer, so `revocation/cs-own.png` is `Invalid` there too; `cs-revoked` and `cs-two` stay `Trusted` there and `Invalid` here, `ca-revoked` `Trusted` there and `Valid` here (`tests/Fixtures/revocation/README.md`) | C2PA 2.4 §15.9 | SPEC-066 (0.6.0) |
| An earlier manifest whose signer has expired is judged again here, and kept alive only by a trusted timestamp (its header's, or since 0.6.0 a later manifest's `c2pa.time-stamp` assertion); `c2patool` 0.28.1 does not judge it again once the ingredient recorded its validation | C2PA 2.4 §15.8.1.2, §15.11; a token from an assertion replaces a passed header token in `c2pa-rs`, not here | SPEC-021, SPEC-064 (0.6.0) |
| A data hash without `pad`, and four assertion shapes `c2pa-rs` cannot decode (metadata without `@context`, certificate status without `ocspVals`, soft binding without `blocks`, an action's `when` as an integer), are not refused here; `c2patool` stops or says `Invalid` | C2PA 2.4 §15.12.1.1 (*"ignore the presence and contents of pad and pad2"*) and §15.10.3.2 (no validation for unlisted assertions); none of them feeds a verdict | SPEC-012 amendment 10, SPEC-063 amendment 2 (0.6.0) |
| `assertion.action.malformed` on the manifest carries the bare manifest label as its url — `c2patool`'s inconsistency, copied so that code and url compare | drift-alarm equality | SPEC-018 amendment 2 |
| The command's exit status carries the verdict (0 `Trusted`/`Valid`, 1 `Invalid`, 2 no report); `c2patool` exits 0 on an `Invalid` report and 1 only when it prints no JSON. A `--settings` file that cannot be read is a refusal (exit 2); `c2patool` ignores it and reports without trust | fail closed: `c2pa-verify "$f" && publish "$f"` must not publish a tampered file, and a mistyped settings path must not turn `Trusted` into an unexamined `Valid` | SPEC-019 (exit status measured 2026-09-22) |

## Same verdict, different informational code

A claim whose URIs are written `self#jumbf=c2pa/<manifest>/…`, without the
leading slash (the spec's own examples from 1.0 to 2.1; Microsoft Bing
Image Creator): both read them from the store's root, as `c2pa-rs`'s
`to_normalized_uri` does (SPEC-042, step 531; until then this verifier
read them as relative, ADR-0005). `c2patool` reports an
`assertion.hashedURI.*` status on the url as the claim writes it; this
verifier writes the absolute form, as it does for every relative URI
(SPEC-042 open question 1). Codes and verdicts are equal.

`timeStamp.untrusted` here where `c2patool` says `timeStamp.trusted`
without an anchor — 34 corpus files, informational, no verdict changes.

A manifest named by more than one ingredient assertion: `c2patool` 0.28.2
validates it again under every assertion that names it, so each of those
deltas repeats its signature, trust and hashed-URI statuses. Here it is
validated once, under the first assertion (SPEC-021 AC9), and each further
assertion carries only the check of its own hash (SPEC-021 amendment 7).
The verdict and the failures are the same (`graph-fuzz/` fixtures, step 408).

With a revocation source, an untrusted signer is not looked up (SPEC-086):
its file keeps `signingCredential.ocsp.skipped`, where `c2patool` with
`verify.ocsp_fetch` on queries anyway and writes
`signingCredential.ocsp.inaccessible` when no answer comes (the Bing writer
file, step 471). Revocation changes nothing about an untrusted verdict, and
asking only for a trusted signer means the url comes from a CA the caller
trusts, not from whoever made the file.

A time-stamp token whose `certificates` hold the TSA's intermediate but not
the TSA certificate itself (`timestamp/tsa-matrix/tsa-cert-absent-chain-only.png`):
`timeStamp.untrusted` here, as C2PA 2.4 §15.8.2 names it; `c2patool`
0.28.3 and 0.28.1 drop the token without any time-stamp code. With no
certificates at all, both say `timeStamp.untrusted`. The token is ignored
either way (SPEC-088, step 481).

An assertion that is not well-formed CBOR (`claim/assertion-cbor-break.png`,
`assertion-cbor-reserved.png`): `assertion.cbor.invalid` here, the store
refused; `c2patool` 0.28.3 refuses the file with an error and no report
(`c2pa-rs` logs `assertion.cbor.invalid` before it stops). Until SPEC-088
this verifier said `general.error`. Since its amendment 1 (step 485) only
CBOR that is not well-formed or not valid is `assertion.cbor.invalid`
(also bytes after the item and a duplicate key, which `c2patool` 0.28.3
lets through to the actions schema); a limit of this decoder or an item
outside its subset (depth 33, `undefined`, 2^64 − 1) stays `general.error`,
where `c2patool` decodes the CBOR and refuses the schema.

Codes that stay where C2PA 2.4 names another (SPEC-088, measured in step
479): a CMS signature that does not verify is `timeStamp.untrusted`, the
rule says `timeStamp.mismatch` — as both `c2patool` versions; a BMFF hash
whose `alg` is outside §13.1 is `assertion.bmffHash.mismatch`, the rule
says `algorithm.unsupported` — as both `c2patool` versions.

## Trust anchors with dates (SPEC-079)

Given the conformance programme's JSON lists (ETSI TS 119 602 LoTE), this
verifier does not count an anchor inside a stretch the list has it
`untrusted` (C2PA 2.4 §14.4.1's `notAfter`, §15.7), and not at all where
an entry could hide such a removal (an unknown status, an `untrusted`
status without a usable time). A `trusted` status's date is not a
`notBefore` here, and an entry without a status is read as the PEM bundle
reads it (amendment 1). `c2pa-rs` 0.91.1 reads neither the JSON form nor
any anchor dates, so the verdicts differ only once the programme untrusts
an anchor: a file signed after the removal is `Trusted` there and
`signingCredential.untrusted` here. No anchor is untrusted in the lists
at `conformance-public` `da71a72`, and no fixture is affected.

## crJSON values (SPEC-074)

Not a verdict: how a CBOR value is written when crJSON is asked for.
Measured against `c2patool` 0.28.2 `--crjson` (`c2pa-rs` 0.91.2) on 298
CBOR assertions of 59 files (`tests/Fixtures/c2patool/crjson/`).

- **Byte strings** are `b64'…'` with a closing quote, as `c2pa-rs` writes
  them and as CBOR diagnostic notation does (RFC 8610 Appendix G.2). The
  crJSON page (C2PA 2.4, Table 1 and §3.6.3.1) writes only the prefix
  (`"b64'<base64>"`); the schema says nothing.
- **Every** byte string is written so, by Table 1. `c2pa-rs` does it only
  for fields named `hash`, `pad`, `pad2` and `signature`; elsewhere (BMFF
  exclusion values, `ocspVals`, time-stamp tokens, `cawg.identity`'s
  `pad1`) it leaves an array of integers.
- An array of integers stays an array. `c2pa-rs` turns one named `hash`
  into a byte string (old Adobe `c2pa.actions`).
- No `"pad": "b64''"` is added beside a hash the CBOR holds without one;
  `c2pa-rs` adds it (147 of the 298 assertions).
- A single-precision float is written as the double PHP holds
  (`2.319999933242798`); `c2pa-rs` writes its shortest single form
  (`2.32`). The same value.
- A tag other than 0, NaN and the infinities are refused, not written.
  None occurs in the corpus.

## Ingredient failures in the report and in crJSON (SPEC-020, SPEC-091)

The report holds `ingredient.manifest.missing` once, in the ingredient's
delta (SPEC-020 AC6). `c2patool` lists it twice, in the delta and under
`activeManifest`, and twice more in `validation_status`. It repeats no
other delta code there: over the 60 delta failures of the `c2patool`
reports under `tests/Fixtures/c2patool/`, only this code, 5 of 5. The
drift alarms compare unique codes, and the verdict is the same.

crJSON follows `c2patool` since SPEC-091. A delta failure with
`ingredient.manifest.missing` or `assertion.ingredient.malformed` is also
written in the `validationResults` of the manifest that holds the delta,
once per code and url. The second code is this verifier's stricter answer
where `c2patool` says `ingredient.manifest.missing` (step 54). The reason
is the C2PA Conformance Program's integrity rubric, which reads only
`manifests[0].validationResults`. Every other delta code stays in the
delta, as in `c2patool`. In 953 fixture files this changes 13 documents.
Against `c2patool`'s 59 crJSON answers, the first manifest's failure codes
are equal in 48 files, up from 46.

## What "works" rests on

- One pinned oracle (`c2patool` 0.27.22), and its successor 0.28.0
  compared file by file (steps 107–118). A second independent
  implementation (Go, `richardwooding/c2pa`) was run over 257 files in
  step 61.
- Test anchors and anchors cut from tokens. The production C2PA trust
  lists were used once, as a measurement (step 113): two corpus files
  reach an official anchor. The project does not bundle or fetch them.
- Fuzzing before 0.6.0 (step 339): the same fuzzer and the same fixtures,
  once in a worktree at `v0.5.3` and once at 0.6.0. Seed 20261005, 60
  rounds, over 287 files: 15 036 and 15 015 runs (the store mutations of
  a text file that now stops at a corrupted wrapper fall away), 0 faults
  in both, the same 238 files `Valid`. With trust settings, 0.6.0 has 0
  faults and 0 raised states over 276 pairs, and none of its suspects is
  more lenient than `c2patool` 0.28.1 (judged in every step from 316 to
  338). The corpus under every settings file, 0.5.3 against 0.6.0: 38
  files change their verdict, all probes made for the new rules; no real
  file does.
- Fuzzing before 0.5.3 (step 306): the same fuzzer (per-file seeds since
  step 297, ISOBMFF since step 299) and the same fixtures, once in a
  worktree at `v0.5.2` and once at 0.5.3. Seed 20261005, 60 rounds, over
  287 files: 15 036 runs, the same 238 files `Valid`, and 1 fault under
  0.5.2 (the negative serial number's PHP notice, SPEC-015 amendment 7),
  0 under 0.5.3. With trust settings (`--trust`, 233 file and settings
  pairs, 160 `Trusted` unmutated), 0.5.3 has 0 faults and 0 raised states,
  and none of its suspects is more lenient than `c2patool` 0.28.1 (steps
  303 and 305). Under 0.5.2 that run stops at the negative serial.
- The trust matrix since step 327: 61 chains. This verifier differs from
  0.28.1 on eleven, all stricter by design (SPEC-061 `SPEC061_STRICTER`).
- Fuzzing before 0.5.2 (step 285): the same seed over the same 249 files,
  12 903 runs, once in a worktree at `v0.5.1` and once at 0.5.2: 0 faults
  in both, the same 122 files `Valid`, each confirmed by the oracles as
  before 0.5.1.
- The trust matrix (step 283, `bin/make-trust-matrix.php`): 42 chains,
  each one property of one certificate away from a valid one, judged by
  both `c2patool` versions and OpenSSL. Under 0.5.2 this verifier differs
  from 0.28.1 on two, both stricter by design: a leaf whose only extended
  key usage is Time Stamping, and a SHA-1 signature between the anchor and
  the leaf.
- Fuzzing before 0.5.1 (step 277): the same seed (20261005, 60 rounds)
  over every format's corpus files, 12 903 runs over 249 files, once in a
  worktree at `v0.5.0` and once at 0.5.1: 0 faults in both, **the same 122
  files `Valid` in both**, 120 of them `Valid` in `c2patool` 0.27.22 and
  0.28.1 and the 2 texts `Valid` in 0.28.1 built with
  `unstable_plain_text`.
- Fuzzing before 0.5.0 (step 270): the same seed (20261005, 60 rounds)
  over the formats 0.4.0 read, 11 733 runs over 226 files, once under 0.4.0
  and once under 0.5.0: 0 faults in both, **the same 128 files `Valid` in
  both**, and all 128 `Valid` in `c2patool` 0.27.22 and 0.28.1. Plain text:
  three seeds of 400 rounds over the 23 text fixtures, 23 100 runs, 0
  faults, the 23 that stayed `Valid` (a bit flipped in the padding) `Valid`
  in the oracle too (step 269).
- Fuzzing before every release (`bin/fuzz.php`): before 0.4.0, 17 109
  randomly mutated files over 317 corpus files, GIF included, every report
  also written as JSON, without an escaping exception (step 261); the 127
  mutations that stayed `Valid` were confirmed `Valid` by `c2patool`
  0.27.22 and 0.28.1, as were the 471 of 47 340 GIF-focused runs. The same
  seed over the formats 0.3.0 already read leaves exactly the same 118
  files `Valid` under 0.3.0 and 0.4.0 (step 262); between 0.2.9 and 0.3.0
  it was 66 (step 243). Before 0.2.8, the same check found SPEC-052's fixed fault again on
  its own (step 194).
- Two wrong `Valid`s found by the absence audit and closed (see
  `SECURITY.md`); the method is now part of every spec.
- Every signature algorithm and every hash algorithm exercised by a file
  a writer produced, not only by a vector (`tests/Fixtures/matrix/`,
  step 59) — which is how a wrong `Invalid` on PHP 8.3 for every
  Ed25519-signed file was found and fixed (SPEC-015 amendment 5).
