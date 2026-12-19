# Reading C2PA 2.5 against the verifier

This document does for C2PA 2.5 what `docs/reading-c2pa-2.4.md` did for 2.4:
every rule a validator has to meet, beside the place where this verifier
meets it, and how that is known. It is built as a difference on the 2.4
reading rather than from scratch, because most of the text did not change.
Steps 579 to 584 build it; this is the first.

The text was read from
<https://spec.c2pa.org/specifications/specifications/2.5/specs/C2PA_Specification.html>
(SHA-256 of the page as fetched on 2026-12-05: `9a6f89ce…c7d6`), and compared
with the 2.4 page fetched the same day (`46b1fab9…f7f0`; the 2.4 reading's
copy of 2026-10-09 hashed differently, `d55caebd…d26d`, so the 2.4 page has
been edited since, and the comparison uses today's copy).

**Why it is needed.** Between October and December 2.5 was read only where
its own change list pointed (steps 416 to 418). Step 578 showed what that
misses: the rule behind gap #8 had moved and its context changed, and the
first estimate for it was wrong because the reading had not been checked.

## How to read the tables

The verdicts are those of the 2.4 reading: **covered**, **partial**, **by
design**, **n/a** and **candidate**; *how known* is **measured** or
**read**. A row carried over keeps its 2.4 verdict and evidence word for
word. Its first column is the 2.5 section, its second the 2.4 section.

## How the rows were carried over (step 579)

Both pages were turned into text by a script, section by section. A
section's text includes its subsections, and before comparing, the
section numbers in it, its punctuation and its case are taken out, so a
cross-reference that only moved does not count as a change. A row of the
2.4 reading is carried over only if the text of its section is identical
to the text of exactly one section of 2.5. A row whose section changed in
any word, here or in a subsection, is read again.

**Measured** (the scripts ran on 2026-12-05):

- 2.4 has 609 numbered sections; 221 of them reappear word for word in 2.5,
  none ambiguously.
- The 2.4 reading has 566 rows with a section number. 147 carry over;

  417 are to be read again; 2 name a section that has no heading of its own
  (a probe description and `18.28.2`), and are read again too.

- As a second view, the sentences that hold *shall*, *should*, *must* or
  *required*: 1,237 in 2.4 and 1,597 in 2.5. 1,005 reappear unchanged, 152
  changed a little (80% or more alike), 440 are new, and 80 of 2.4's are
  gone. The count is coarse (a reworded sentence counts as new), and it is
  not the measure for carrying rows: it only shows where the new text is.
  Most of it sits in Appendix A (embedding, 122 sentences), validation
  (§14.10 and §14.12, 84), live media (§15.5, 35), standard assertions
  (§16.3 to §16.5, 63) and the CDDL of Appendix G (26).
- Ten carried rows, drawn at random, were compared by hand with the 2.5
  text of their section: all ten say the same there.

**What the method cannot see.** Stripping section numbers hides a
cross-reference that now points at a different rule. A rule stated in
another section that changed, but applied in an unchanged one, is not
caught here either; the chapters read again in steps 580 to 583 cover it
from the other side.

**The chapters moved.** Measured from the sections that reappear word for
word:

| 2.4 | 2.5 | what |
|---|---|---|
| §6 | §8 | assertions |
| §8 | §9 | unique identifiers |
| §9 | §12 | binding to content |
| §13 | §12 | cryptography |
| §14 | §13 | trust model |
| §15 | §14 | validation |
| §17 | Appendix B | user experience |
| §18 | §16 | standard assertions |
| §19 | §15 | live media |
| Appendix B, C | Appendix C, E | |

## Where the reading stands

| | rows |
|---|---|
| carried, covered | 99 |
| carried, by design | 21 |
| carried, n/a | 20 |
| carried, partial | 7 |
| §12 and §13, read in step 580: 53 rows (merged where nothing between them changed), plus 7 new rules | see that section |
| §14.1 to §14.9, read in step 581: 55 rows (merged where nothing between them changed), plus 10 new rules | see that section |
| §14.10 to §14.12, read in step 582: 94 rows (merged where nothing between them changed), plus 13 new rules | see that section |
| §16, read in step 583: 98 rows (grouped where 2.5 changed nothing a validator meets) | see that section |
| Appendix A, chapters 5 to 11 and the rest, read in step 584: 119 rows (grouped where 2.5 changed nothing a validator meets) | see that section |
| to be read again | 0 |

Step 601 (TIFF, SPEC-093) moved one carried row, §16.3.1.5 (the count
field excluded), from n/a to covered, and the new §14.5.2.7 (the first or
the last IFD) to covered.
| the rules 2.4 had and 2.5 dropped, read in step 585 | see that section |

The plan, as revised in step 581 when §14 proved too large for one step:
580 reads §12 and §13 (cryptography, trust), 581 §14.1 to §14.9, 582
§14.10 to §14.12 (assertions, ingredients, the asset's content), 583 §16
(standard assertions), 584 Appendix A, §15 (live media, as one block that
belongs with live video) and the rest, 585 the rules 2.4 had and 2.5
dropped, and the tally. A rule this verifier does not meet, where the gap
could give a verdict more lenient than `c2patool`'s, is a candidate,
probed as in the 2.4 reading.

## Rows carried over from the 2.4 reading

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 5.2 | 5.2 | Implementations should tolerate unknown data, keep the manifest intact, and report partial interpretation instead of rejecting the manifest. | as above: what affects the verdict and is not understood makes the file `Invalid` with a status code | by design: fail closed (README, "Fail closed") | read |
| 8.4 | 6.4 | Assertion labels are unique within a manifest. | `Manifest::resolve()` resolves an entry to the first box of that label; `HashedUriCheck::check()` reports the second box `assertion.undeclared`, a failure. `c2patool` refuses the same file outright (`tests/Fixtures/binding/README.md`, `assertion-duplicate-label`) | covered | measured: `HashedUriCheckTest` "AC5: a box the claim does not name: assertion.undeclared" |
| 8.5 | 6.5 | Validators should not validate input against the published schemas. | no CDDL or JSON schema is used. The shape checks that exist are the §15 rules for the fields the verifier reads (e.g. SPEC-012 step 2), failing closed | covered | read |
| 8.7 | 6.7 | Externally hosted data (cloud data, external references) is neither retrieved nor validated during manifest validation. | no network in the verification path; `ExternalReferenceCheck` reads the `url` as data only (SPEC-032); a `c2pa.cloud-data` assertion is only hash-checked as an assertion | covered by construction | measured: `IconReferenceTest` "AC5: an external icon resolves to nothing, and is not fetched"; the rest read |
| 9.2 | 8.2, 8.3 | Re-labelling a conflicting manifest (`:n_1`); identifiers for assets without a manifest. | — | n/a (generator) | read |
| 10.1 | 10.1 | The claim's CBOR follows RFC 8949 core deterministic encoding. | `CborDecoder` also decodes indefinite lengths; the encoding of the claim is not checked | by design: c2pa-rs's own fixtures break the rule and `c2patool` reads them (SPEC-006 amendment 2) | read; SPEC-006 AC6 |
| 10.1 | 10.1 | Validators should still accept the deprecated `c2pa.claim` label and its claim-map. | `Manifest::read()` maps `c2pa.claim` to version 1; `Claim::fromMap()` has the v1 field set | covered | measured: `ManifestStoreTest` AC5 (the Adobe v1 store) |
| 10.2.2 | 10.2.2 | The claim's `alg`, when present, is one of the §13.1 algorithms. | `HashedUriCheck::check()`, `DataHashCheck` and `BmffHashCheck` refuse it (`algorithm.unsupported`, or a mismatch for BMFF) when they fall back on it. A claim `alg` outside the list that no entry and no binding falls back on is not refused, as in `c2patool` 0.28.1 and 0.28.3 (step 428) | by design (equal to `c2patool`, measured) | measured: `HashedUriCheckTest` AC7, `DataHashCheckTest` AC7; `ClaimAlgTest` "AC10: a claim alg outside §13.1 that no entry and no binding falls back on…" (`claim-alg/entries-alg-claim-sha224.mp4`, `Trusted` in both) → P02-5 |
| 10.2.2 | 10.2.2 | Without a claim `alg`, every hashed URI and hard binding names its own. | the entry's `alg`, else the claim's, else `algorithm.unsupported` | covered | measured: `HashedUriCheckTest` AC7, `DataHashCheckTest` AC7; `c2pa-rs/no_alg.jpg` is `Invalid` with `algorithm.unsupported` (ran `bin/c2pa-verify`) |
| 10.2.2 | 10.2.2 | `signature` is present and names the claim signature of the same manifest by absolute URI. | `Manifest::checkReferences()`: the URI must resolve to this manifest's own signature box, else `claim.signature.missing`. A relative URI is also resolved, the form the spec's own example writes | covered | measured: `ManifestStoreTest` AC9, AC10 |
| 10.2.2 | 10.2.2, 10.3.2.1 | `created_assertions` is present and holds at least one reference. | `Claim::hashedUris()` refuses an empty or non-list value | covered | measured: `ManifestStoreTest` AC9; empty: `ManifestStoreTest` "AC9: an empty assertion list, a null claim_generator_info and a name that is not text are malformed…", in a file too (`absence/created-empty.png`, step 436) |
| 10.2.2 | 10.2.2, 10.3.2.1 | In a standard manifest, `created_assertions` includes a hard binding. | `Verifier::check()` with `hardBindingGatheredOnly()`: a binding listed only in `gathered_assertions` is `claim.hardBindings.missing` (SPEC-013 amendment 13) | covered | measured: `VerifierTest` AC15, AC19 |
| 10.2.2 | 10.2.2 | `gathered_assertions`, when present, holds at least one reference. | `Claim::hashedUris()` | covered (stricter than c2pa-rs, which quotes the `1*` in its decoder and does not check it; SPEC-007 amendment 14) | measured: `ManifestStoreTest` "AC9: an empty assertion list, a null claim_generator_info and a name that is not text are malformed…" (step 436); real file: `c2pa-ts` 0.18.0 writes the empty list, `c2patool` 0.29.1 reads it (step 622) |
| 10.2.2 | 10.2.2 | `redacted_assertions`, when present, holds at least one URI. | `Manifest::redactionsOf()` reads only absolute string entries; an empty or malformed list excuses nothing, so it can only add refusals | covered in effect | read; under the mutation that reads relative entries too (step 436) no file moves, and `ManifestStore::scopedRedactions()` applies absolute entries only, so a relative one can add a refusal and excuse nothing |
| 10.2.3.1 | 10.2.3.1 | `claim_generator_info` is present. | required in v2 (absent or null refused); an empty list is read as present and silent (SPEC-007 amendment 4, SPEC-022 AC8) | covered; by design for the empty list (as `c2patool` renders it) | measured: `ManifestStoreTest` AC9, `UpdateManifestTest` AC8; an empty map in v2: `ManifestProbesTest` AC19 (step 436) |
| 10.2.3.1 | 10.2.3.1 | A manifest consumer uses `claim_generator_info` to present the generator. | `ManifestStore::toArray()` renders it in `c2patool`'s shape | covered | measured: `ManifestStoreTest` AC6, AC7 |
| 10.3.2.4 | 10.3.2.4 | The Sig_structure payload is the serialized claim, in detached mode. | `CoseSign1::fromBytes()` refuses a present payload; `sigStructure()` takes the claim box's bytes | covered | measured: `CoseSign1Test` AC5, AC8 |
| 12.2.1 | 9.1 | A manifest has at most one hard binding. | `DataHashCheck::check()` and `Verifier` (via `HardBindings::in()`): two boxes, also `c2pa.hash.data` beside `c2pa.hash.data__1`, → `assertion.multipleHardBindings` | covered | measured: `DataHashCheckTest` "AC8: exactly one hard binding", "AC11: c2pa.hash.data beside c2pa.hash.data__1 is two hard bindings…" |
| 12.2.2.7 | 9.2.5 | A collection is bound with the collection data hash. | `c2pa.hash.collection.data` refused by name (`DataHashCheck::check()` → `general.error`) | n/a (refused) | read |
| 12.2.3.1 | 9.3.1 | A soft binding is never used as a hard binding. | `HardBindings::isHardBinding()` knows only `c2pa.hash.*` labels; a manifest with a soft binding and no hard binding gets `claim.hardBindings.missing` | covered by construction | measured: a soft binding counted as a hard binding fails `ActionsContentTest` AC7, `CloudDataCheckTest` AC9, `DataHashCheckTest` AC6 (step 441) |
| 12.2.3.2 | 9.3.2 | The soft-binding `alg` should come from the published list. | generator rule; the verifier does not evaluate soft bindings | n/a (generator) | read |
| 12.3.7 | 13.2.7 | A consumer that shows a signer icon takes it from the certificate's logotype (RFC 9399), else from elsewhere. | the library shows no icon and reports none | n/a | read |
| 13.3.2 | 14.3.2 | A manifest is Well-Formed, Valid or Trusted; Trusted implies Valid, Valid implies Well-Formed. | `ValidationResult`: `Invalid`, `Valid`, `Trusted`, the vocabulary of `c2patool`; Well-Formed is not reported as a state of its own | by design: `c2patool`'s `validation_state` is the only vocabulary (README, "`c2patool`'s verdict, verbatim") | read |
| 13.3.3 | 14.3.3 | An asset is Valid when the bytes its content bindings cover are unchanged and its active manifest is Valid or Trusted. | the hard binding's failure codes make the file `Invalid` (SPEC-012 for `c2pa.hash.data`, SPEC-027 and SPEC-029 for ISOBMFF, and each format's reader for the bytes it excludes) | covered | measured: those specs' tests |
| 13.3.4 | 14.3.4 | Well-Formed: the normative requirements, the assertions allowed for the manifest's type, the assertion rules, the ingredient rules. | each through its own spec; §15.10 and §15.11 will be read in their own steps | covered, as far as those chapters are | read |
| 13.3.5 | 14.3.5 | Valid: Well-Formed; unmodified since signing; `claimSignature.validated`; `claimSignature.insideValidity`; not `signingCredential.ocsp.revoked`. | `ValidationResult` reads it the other way round, as `c2pa-rs` does: `Valid` is at least one success and no failure but `signingCredential.untrusted`. `ocsp.revoked` is a failure (SPEC-030) | covered in effect | measured: of 29,915 `Valid` or `Trusted` reports (every fixture under no settings and each settings file, 103,796 runs), none lacks `claimSignature.validated` or `claimSignature.insideValidity`; `OcspCheckTest` AC3 → candidate C2 for a positive check |
| 13.3.6 | 14.3.6 | Trusted: Valid, and `signingCredential.trusted`. | `ValidationResult`: the active manifest's own `signingCredential.trusted` and no failure (SPEC-014 amendment 6) | covered | measured: the same run, none `Trusted` without it; an untrusted ingredient signer beside it: `IngredientDeltasTest` AC9 (step 434) |
| 13.4.1 | 14.4.1 | A validator keeps a list of accepted EKUs and, for each, a list of trust anchor configurations. | `trust_config` (the EKUs) and `trust.anchors` (the anchors) are kept, but not tied together per EKU | by design: gap recorded in `docs/conformance.md` (which names it §14.5.1.2; see C3) | read |
| 13.4.1 | 14.4.1 | A trust anchor configuration holds the anchor's certificate; it should hold a `notBefore` and, once trust ended, a `notAfter`; when present, the configuration is not used outside them. | the programme's JSON trust lists (`--trust-list`, `TrustSettings::fromTrustLists()`, SPEC-079) carry per anchor a history of statuses: an `untrusted` stretch is a `notAfter`, and the anchor does not count inside it at the judged time. A `trusted` date is not read as a `notBefore`: the list's schema calls it the date the certificate was added (amendment 1; issue #9). The PEM settings (`c2patool`'s format) carry no dates. An anchor's own validity is judged (SPEC-014 amendment 5) | covered (SPEC-079 with amendment 1); the `trusted` date by design | measured: `TrustListDatesTest` "AC3: a signer anchor untrusted after the signature still counts; untrusted before, it does not" |
| 13.4.1 | 14.4.1 | For `c2pa-kp-claimSigning` the anchors include the C2PA Trust List. | the library bundles no list and fetches none (`docs/trust-settings.md`); the caller's settings hold the anchors. The OID is accepted (`CertificateProfileCheck::BUILT_IN_EKUS`). The WordPress plugin bundles the list | by design (a library; its users bundle the list) | read |
| 13.4.1 | 14.4.1 | A validator should let the user add anchors, for that EKU and others. | settings files, `trust_config` | covered | measured: SPEC-014, SPEC-031 tests |
| 13.4.3 | 14.4.3 | A private credential store applies to claim signatures only, never to timestamps. | the `allowed_list`: refused in a non-`"manifest"` entry (`TrustAnchorSet`); empty in the TSA's settings (`TimestampCheck::tsaSettings()`) | covered | measured: `TrustAnchorsTest` AC3, AC4 for its place; `TimestampCheckTest` "SPEC-017 AC13: a TSA certificate on the allowed list does not make the timestamp trusted" (step 434) |
| 13.4.3 | 14.4.3 | Its entries are trusted only as signers; they issue nothing and are not anchors. | `ChainCheck::checkCertificates()` compares the leaf with the list; `anchorsOf()` never includes it | covered | measured: `ChainCheckTest` AC3; the issuing side: `ChainCheckTest` "AC3: a CA certificate in the allowed list trusts no certificate it issued" (step 434; `c2patool` 0.28.1 and 0.28.3 the same) |
| 13.4.3 | 14.4.3 | Not pre-configured; entries added and removed only at the user's request. | the library holds no store of its own; it reads the caller's settings | covered by construction | read |
| 13.5.1.2 | 14.5.1.2 | A certificate in the private credential store is accepted; that store is not used for timestamps. | as in §14.4.3 | covered | as there |
| 13.5.1.2 | 14.5.1.2 | Otherwise the chain is built and validated by RFC 5280 §6 for the purpose and that purpose's anchors; any failure rejects it. | `ChainCheck` (SPEC-014, SPEC-046, SPEC-048, SPEC-049); separate TSA anchors (SPEC-031) | covered | measured: the trust and timestamp matrices (SPEC-061, SPEC-062) |
| 13.5.1.2 | 14.5.1.2 | A certificate is authorised for a purpose only by that purpose's EKU. | `ekuFaults()` with the settings' `trust_config` | covered | measured: SPEC-015 |
| 13.5.1.2 | 14.5.1.2 | A claim signer has an EKU the validator holds anchors for, and only those anchors are used. | anchors are not tied to EKUs (as §14.4.1) | by design | read |
| 13.5.1.2 | 14.5.1.2 | Every certificate but the private store's complies with the profile; at most one of the three purposes. | the leaf always, an allowed-list leaf included (stricter than §14.5.1.2, read); the purposes by `ekuFaults()` | covered for the leaf | measured: SPEC-015 → C4 for the others |
| 13.5.1.2 | 14.5.1.2 | A CA's EKU, if present, is ignored. | the chain walk does not read an issuer's EKU | covered | read |
| 14.3 | 15.3 | A consumer should not show data of a manifest or asset that is not Valid; if it does, it warns that it is not valid and is not to be attributed to the signer (nor, for an ingredient, to the asset's signer). | the report carries `validation_state` and every failure beside the manifest data, in `c2patool`'s shape; it states no non-attribution warning. Display is the caller's (the WordPress plugin) | **partial** | read (`Cli\Command`, `VerificationReport`) → P04-6 |
| 14.4.1 | 15.4.1 | A hard binding's hash algorithm is its own `alg`, else the claim's; with neither, `algorithm.unsupported`. | `DataHashCheck::check()` and `BmffHashCheck::assertionOf()`: the assertion's own `alg`, else the claim's (SPEC-027 amendment 8); with neither, `algorithm.unsupported` (SPEC-027 amendment 9, step 427). A claim without `alg` whose entries and binding name their own is judged; `c2patool` refuses it (`docs/comparison.md`) | covered (SPEC-027 amendment 9) | measured: `DataHashCheckTest` AC7 (with neither, `binding/alg-missing-everywhere.png`, step 431), `BmffProbesTest` "AC9: a BMFF hash without alg uses the claim's…", `ClaimAlgTest` "AC10: a BMFF hash with no algorithm named…" |
| 14.4.2 | 15.4.2 | A hashed URI's algorithm is its own `alg`, else the nearest enclosing one, else the claim's; with none, `algorithm.unsupported`. | `HashedUriCheck` for the claim's assertion lists: entry, else claim, else `algorithm.unsupported`. `c2pa-rs` is stricter: its loader refuses any claim without `alg` (`store.rs`, `from_jumbf_impl`) | covered | measured: `HashedUriCheckTest` AC7 → P04-3 |
| 14.4.2 | 15.4.2 | (the same, for an ingredient's `c2pa_manifest` and `claimSignature` references) | the ingredient claim's `alg` is used, never the reference's own, as `c2pa-rs` does | by design: SPEC-052 amendment 1 | measured: `IngredientHashAlgorithmTest` AC1 |
| 14.4.3 | 15.4.3 | A `hashed_ext_uri` uses its own `alg`; without one, `algorithm.unsupported`. | `ExternalReferenceCheck::fault()`: a `hash` without `alg` is `assertion.external-reference.malformed`, a failure under another code. Nothing is fetched, so the `alg` is never used | **partial** | measured: `AssertionRulesTest` AC5 (`reference-hash-without-alg`) → P04-5 |
| 14.4.4 | 15.4.4 | The algorithm must be on §13.1's allowed or deprecated list, else `algorithm.unsupported`. | data hash and hashed URIs: `algorithm.unsupported`. BMFF assertion and merkle map: refused as `assertion.bmffHash.mismatch` (`BmffHashCheck::check()` catches the `HashException`) | **partial** | measured: `DataHashCheckTest` AC7, `HashedUriCheckTest` AC7, `BmffHashCheckTest` AC6 → P04-5 |
| 14.4.4 | 15.4.4 | A deprecated algorithm earns `algorithm.deprecated` (informational). | 2.4's deprecated list is empty (§13.1, pack p03), so there is nothing to report | n/a | read |
| 14.5.2.2 | 15.5.2.2 | PDF: one store per update section; several in one section are invalid. | PDF is not a format here: `general.error`, "unsupported file type" (`Verifier::verify()`, step 1) | n/a | read |
| 14.5.4 | 15.5.4 | A compressed manifest is decompressed first; a failure, or contents that are no manifest, is `manifest.compressed.invalid`. | closed: `JumbfParser::refuseUnreadable()` refuses `c2cm`, and a `brob` box is refused by name (`general.error`) | n/a | measured: `JumbfParserTest` AC13, `UpdateManifestTest` AC7 |
| 14.6.1 | 15.6.1 | The claim is the `c2cl` superbox labelled `c2pa.claim.v2` (or `c2pa.claim`); exactly one; more is `claim.multiple`. | `Manifest::read()`: counts the `c2cl` boxes (`claim.missing`, `claim.multiple`); another label is `claim.malformed` | covered | measured: `ReportTest` AC6 (`claim/second-claim`), `VerifierTest` AC7 (`claim/second-claim.png`) |
| 14.6.2 | 15.6.2 | Claim CBOR that is not well-formed (RFC 8949 Appendix C) is `claim.cbor.invalid`. | `Manifest::read()` → `decodeCbor()` with `ClaimCborInvalid`; a claim that is not a map too. (`c2pa-rs` says `claim.malformed` here) | covered | measured: `ReportTest` AC6 (`claim-duplicate-key`), `VerifierTest` "AC7: a claim a real writer left with trailing bytes is claim.cbor.invalid" |
| 14.6.2 | 15.6.2 | A v2 claim lacking `instanceID`, `signature`, `created_assertions` or `claim_generator_info` is `claim.malformed`. | `Claim::fromMap()` (a `null` counts as absent) | covered | measured: `ManifestStoreTest` AC9 |
| 14.6.2 | 15.6.2 | A `claim_generator_info` without `name` is `claim.malformed`. | `Claim::generatorInfo()` refuses a map without `name`. A version 2 claim whose `claim_generator_info` is an empty map is `claim.malformed` too (SPEC-007 amendment 7, step 318); only a version 1 claim may carry an empty list (amendment 4) | covered (SPEC-007 amendment 7) | measured: `ManifestStoreTest` AC14; `ManifestProbesTest` "AC19: a version 2 claim whose claim_generator_info is an empty map is claim.malformed…" |
| 14.6.2 | 15.6.2 | An `icon` in the generator info is validated as §15.10.3.3 says. | `IconReferenceCheck` (SPEC-034) | covered | measured: `IconReferenceTest` AC2, AC3 |
| 14.8.1.1 | 15.8.1.1 | More than one token in `tstTokens`: `timeStamp.malformed`, and the time-stamps are ignored. | `TimestampCheck::checkHeader()`: more than one token is `timeStamp.malformed` and gives no time | covered (SPEC-017 amendment 9, step 316) | measured: `TimestampCheckTest` "SPEC-017 AC8" (amendment 9: a doubled header is malformed and gives no time) → P05-1 |
| 14.8.1.1 | 15.8.1.1 | `sigTst`: the value is a `TimeStampResp`; a status other than 0 or 1 is `timeStamp.malformed` and ignored. | `TimeStampToken::status()` refuses, `checkHeader()` turns it into `timeStamp.malformed` | covered | measured: `TimeStampTokenTest` SPEC-016 AC6 (status 1 accepted, status 2 refused) |
| 14.8.1.1 | 15.8.1.1 | `sigTst`: take the `timeStampToken` from the response. | `TimeStampToken::fromHeaderValue()` | covered | measured: `TimeStampTokenTest` SPEC-016 AC6 (both wrappers) |
| 14.8.1.1 | 15.8.1.1 | `sigTst2`: the value is a bare `TimeStampToken`. | the same reader; either shape is read from either header, told apart by the first child | covered | measured: the same test |
| 14.8.1.2 | 15.8.1.2 | Skip the time-stamp assertion step when a header token passed; follow it otherwise. | `TimestampAssertions::collect()` reads every manifest's `c2pa.time-stamp`; `TimestampCheck::forManifest()` uses a token when the header's did not pass (SPEC-064, step 333) | covered (SPEC-064) | read → P05-2 |
| 14.8.1.2 | 15.8.1.2 | Look the manifest up in the map built from time-stamp assertions; try each token until one passes. | `TimestampAssertions::collect()` reads every manifest's `c2pa.time-stamp`; `TimestampCheck::forManifest()` uses a token when the header's did not pass (SPEC-064, step 333) | covered (SPEC-064) | read → P05-2 |
| 14.8.3 | 15.8.3 | A validator may check the `iat` header against the signer's validity and the time-stamp; if it does, `timeOfSigning.insideValidity` / `outsideValidity`. | `iat` is not read; `c2pa-rs` defines the two codes but issues neither | n/a (the option is not taken) | read |
| 14.9.2 | 15.9.2 | A validator may query the OCSP responder online. | through a revocation source the caller injects, for a trusted signer whose stored responses prove nothing (an `unknown` included, SPEC-086 amendment 3); off by default, and this package opens no connection (ADR-0007) | covered (SPEC-086) | measured: `RevocationSourceTest` AC1, AC5, AC6, AC10 |
| 14.9.2 | 15.9.2 | No online check: issue `signingCredential.ocsp.skipped`. | issued whenever no stapled response gives an answer, with the reason | covered | measured: `OcspCheckTest` AC5, AC6, AC7 |
| 14.9.2 | 15.9.2 | A query without a response: `signingCredential.ocsp.inaccessible`. | issued when the source returns nothing, fails, or returns a response that cannot be used, with the reason | covered (SPEC-086) | measured: `RevocationSourceTest` AC3, AC4 |
| 14.9.2 | 15.9.2 | The rules for an online response: the window, `good` or `removeFromCRL`, an authorized responder, a revocation after the stamped time, `unknown` recorded, else revoked. | a fetched response is read and judged by the same code as a stapled one (SPEC-030, SPEC-066) | covered (SPEC-086) | measured: `RevocationSourceTest` AC1, AC2, AC3 |
| 14.10.1.1 | 15.10.1.1 | Check the assertions a manifest type requires and forbids. | the rows of §15.10.1.2 and §15.10.1.3 below | covered, as far as those rows are | read |
| 14.10.2 | 15.10.2 | Gather the redacted assertions of each ingredient manifest from `redacted_assertions`. | `Manifest::redactionsOf()`, `ManifestStore::redacting()`: the active manifest and the manifests the graph reaches (SPEC-035 amendment 5), each redaction only where it names an assertion of a manifest below the one declaring it, and never one of the active manifest, cycles included (amendments 6 and 7) | covered | measured: `RedactionTest` "AC1", "AC9: only a manifest the graph reaches may redact (amendment 5)"; `RedactionScopeTest` "AC10: a redaction reaches only below the manifest that declares it", "AC12: a redaction of the active manifest never applies…" |
| 14.10.4.2.5 | 15.10.3.2.4 | No validation for `c2pa.metadata`; unlisted fields should not be rejected. | nothing checks it | covered by construction | read |
| 14.10.4.2.6 | 15.10.3.2.5 | `c2pa.session-keys`: verify `signerBinding` with the session key over the signer's certificate. | not read: session keys sign live-video segments only (§18.25.1, chapter 19), which this verifier does not validate; the only code is `livevideo.sessionkey.invalid`, part of segment validation; `c2pa-rs` 0.91.1 does not read the assertion either | by design (live video, as chapter 19; step 334, decided by Maurice) | read (`PRED-CRYP-024`) → P06-8 |
| 14.10.4.2.7 | 15.10.3.2.6 | `c2pa.time-stamp` is one CBOR map with at least one pair, else `assertion.timestamp.malformed`. | `TimestampAssertions::collect()` reads every manifest's `c2pa.time-stamp`; `TimestampCheck::forManifest()` uses a token when the header's did not pass (SPEC-064, step 333) | covered (SPEC-064) | read → P06-2 |
| 14.10.4.2.7 | 15.10.3.2.6 | Keep the token for §15.8.2. | `TimestampCheck::forManifest()`: a token of a later manifest's `c2pa.time-stamp` gives the manifest it names a trusted time when the manifest's own header token is absent or failed (§15.8.1.2; SPEC-064, step 333) | covered (SPEC-064) | measured: `TimestampAssertionTest` "AC1: a later token keeps an earlier manifest alive…", "AC3: an untrusted or mismatched token does not help" |
| 14.10.4.2.8 | 15.10.3.2.7 | At most one `exif.originalPreservationImage` representation, else `alternativeContentRepresentation.malformed`. | `Hash\AlternativeContentCheck` (SPEC-065, step 336); the index is checked in the active manifest only (§18.14.2.1) | covered (SPEC-065) | read (`PRED-ASSE-013`) → P06-8 |
| 14.10.4.2.8 | 15.10.3.2.7 | Exactly one of `multiAssetPartIndex` / `embeddedOriginalPreservationImage`; the index needs a multi-asset hash and must be in bounds. | `Hash\AlternativeContentCheck` (SPEC-065, step 336); the index is checked in the active manifest only (§18.14.2.1) | covered (SPEC-065) | read (`PRED-ASSE-026`) → P06-8 |
| 14.10.4.2.8 | 15.10.3.2.7 | The embedded image's hashed URI has a hash that matches, else `.hashMismatch`; otherwise record `.match`. | `Hash\AlternativeContentCheck` (SPEC-065, step 336); the index is checked in the active manifest only (§18.14.2.1) | covered (SPEC-065) | read (`PRED-ASSE-014`) → P06-8 |
| 14.11.1 | 15.11.1 | Validate the active manifest; reject it on any failing step. | `Verifier::check()` | covered | measured: `VerifierTest` "AC10: the drift alarm" |
| 14.11.2.1 | 15.11.2.1 | Validate every ingredient of a standard manifest, whatever its relationship. | `ManifestGraph::descend()` follows every reference, `inputTo` too; `IngredientManifestCheck::check()` | covered | measured: `ManifestGraphTest` "AC5", `IngredientManifestCheckTest` "AC3"; an `inputTo` ingredient's manifest: "AC3: an inputTo ingredient's manifest is validated as any other" (step 432) |
| 14.11.2.2 | 15.11.2.2 | An update manifest's `parentOf` ingredient is validated. | the same walk | covered | measured: `UpdateManifestTest` "AC1" |
| 14.11.2.3 | 15.11.2.3 | Time-stamp manifests in an ingredient are ignored. | `JumbfParser::refuseUnreadable()` refuses a `c2tm` box | by design: fail closed, stricter | measured: `UpdateManifestTest` "AC7: c2cm and c2tm stay refused; only c2um was opened" |
| 14.11.3.3.2 | 15.11.3.3.2 | `activeManifest` url absent or unresolvable: `ingredient.manifest.missing`. | `descend()`: a label not in the store is `.missing`; a reference without url is `assertion.ingredient.malformed` | covered (one code differs) | measured: `IngredientDeltasTest` "AC6"; `IngredientAssertionTest` "AC2" |
| 14.11.3.3.2 | 15.11.3.3.2 | Box hash per §15.4; differ or absent: `ingredient.manifest.mismatch`; equal: `.validated`. | `hash()`, for every assertion that names the manifest (SPEC-021 amendment 7); an absent hash is `assertion.ingredient.malformed` | covered | measured: `IngredientManifestCheckTest` "AC1", "AC12" |
| 14.12.1.1 | 15.12.1.1 | Exclusions that overlap or are negative: `assertion.dataHash.malformed`. | `DataHashCheck::check()`; the list is sorted first, as `c2pa-rs` sorts it | covered | measured: `DataHashCheckTest` "AC5", "AC6" → P06-7 for unsorted lists |
| 14.12.1.1 | 15.12.1.1 | After update manifests, widen the store exclusion and shift the later ones. | `DataHashCheck::check()` with `$adjustForUpdate`; the cover rule still applies afterwards | covered | measured: `UpdateManifestTest` "AC3: the stale exclusion is adjusted to the store, and no further". The shift of exclusions after the store has no file; without it they would no longer line up and fail as `mismatch`, stricter, never a wrong `Valid` (step 432) |
| 14.12.1.1 | 15.12.1.1 | Hash all bytes but the exclusions; an exclusion past the end: `assertion.dataHash.mismatch`. | `DataHashCheck::check()`, `hashExcept()` | covered | measured: `DataHashCheckTest` "AC2"; past the end: the cover and allowance rules refuse the same exclusion with the same code, so the check changes only the explanation (step 432) |
| 14.12.1.1 | 15.12.1.1 | An `alg` outside §13.1: `algorithm.unsupported`; no `hash`: `assertion.dataHash.mismatch`. | `DataHashCheck::check()` | covered | measured: `DataHashCheckTest` "AC6", "AC7" |
| 14.12.1.1 | 15.12.1.1 | The store's exclusion holds only the store and padding, else `mismatch`. | `DataHashCheck::check()` (SPEC-012 amendment 7) | covered | measured: `DataHashCheckTest` "AC3: the store's exclusion holds the store and nothing else"; exclusions over the whole file: `DataHashCoversNothingTest` (step 432) |
| 14.12.1.1 | 15.12.1.1 | Other exclusions: `assertion.dataHash.additionalExclusionsPresent`. | `DataHashCheck::check()`: an exclusion beyond the store is allowed only where a measured writer puts one, the APP1 Exif and XMP payloads of a JPEG's primary image, wholly inside one payload, and is then reported as `additionalExclusionsPresent`; anywhere else, and in every other format, it is `assertion.dataHash.mismatch` (SPEC-069, step 352). Stricter than `c2pa-rs` | covered (stricter, SPEC-069) | measured: `DataHashCheckTest` "AC4", `ExclusionAllowanceTest` "keeps the Pixel 10 file as it was…", "reports a PNG exclusion over the image data as a mismatch…" |
| 14.12.1.1 | 15.12.1.1 | Ignore `pad` and `pad2`. | never read | covered by construction | read |
| 14.12.1.1 | 15.12.1.1 | No error: `assertion.dataHash.match`. | `DataHashCheck::check()` | covered | measured: `DataHashCheckTest` "AC1" |
| 14.12.1.1 | 15.12.1.1 | On a mismatch, try a multi-asset hash; without one, `mismatch`. | `Hash\MultiAssetHashCheck` (SPEC-094, step 613) | covered (SPEC-094) | measured: `MultiAssetHashTest` AC1, AC8 |
| 14.12.1.2 | 15.12.1.2 | JPEG: the exclusion's length equals all C2PA APP11 segments together. | `DataHashCheck::check()`: the range holds exactly its pieces | covered | measured: `DataHashCheckTest` "AC3" |
| 14.12.2.1 | 15.12.2.1 | Non-fragmented Merkle tree: leaves from `mdat` by fixed or variable block sizes; both present, or wrong sums: malformed. | `checkMdatMerkle()` (SPEC-080): `fixedBlockSize` splits the one `mdat` from offset 16 into leaves; both fields, neither, or `variableBlockSizes` alone are refused by name. Both present is `assertion.bmffHash.mismatch` where the letter says malformed, as `c2patool` 0.28.3 says (`fixed-and-variable`); a block size that is not an integer is malformed | covered for `fixedBlockSize`; `variableBlockSizes` by design (SPEC-080 AC8: `c2pa-rs` writes none by a setting) | measured: `MdatMerkleTest` AC1, AC6, AC8 (step 448) |
| 14.12.2.1 | 15.12.2.1 | `count` against `hashes` and auxiliary boxes; fewer than the leaves: malformed; a leaf that differs: mismatch. | Fragmented: `checkMerkle()` needs an integer `count` of at least 1 (SPEC-028 amendment 2, step 317), complete over the fragments, each `location` inside it (amendment 1). Non-fragmented: `checkMdatMerkle()` needs `count` equal to the blocks of the `mdat`, `hashes` a row of the tree (the root or the leaves; a middle row refused, as `c2patool` refuses it), one proof box per block when the row is not the leaves, each `location` inside the count and none twice; a block that differs is a mismatch naming it. A wrong count is mismatch where the letter says malformed, as `c2patool` says (`count-five`) | covered | measured: `BmffProbesTest` AC9; `MdatMerkleTest` AC3, AC4, AC6 (step 448) |
| 14.12.2.2 | 15.12.2.2 | Fragmented: no auxiliary box: malformed; a leaf that differs: mismatch. | `FragmentedVerifier`, `checkFragment()`: both are `mismatch` | covered (code differs) | measured: `FragmentedVerifierTest` "AC1"–"AC5"; no merkle box: "AC3: a fragment with no merkle box…" (`broken/seg_3-no-merkle.m4s`, step 432; `c2patool` 0.28.1 and 0.28.3 the same code) |
| 14.12.3.3 | 15.12.3.3 | Font box hash. | fonts are not read | n/a | read |
| 14.12.5.1 | 15.12.5.1 | Collection data hash. | `c2pa.hash.collection.data` refused by name, `general.error` | by design: closed | read |
| 16.3.1.1 | 18.5.1 | The data hash's `alg`, when present, is an allowed algorithm (§13.1) and is the one used. | `DataHashCheck::check()`: `sha256`, `sha384`, `sha512`, else `algorithm.unsupported` | covered | measured: `DataHashCheckTest` AC7; an `alg` that is not text: "AC6, AC7, AC11: an alg that is not text, a hash of the wrong length, every hard binding of the table" (step 439) |
| 16.3.1.1 | 18.5.1 | Without `alg`, the claim's `alg` decides. | `DataHashCheck::check()` (`$data['alg'] ?? claim alg`; neither → `algorithm.unsupported`) | covered | measured: `DataHashCheckTest` AC7 |
| 16.3.1.1 | 18.5.1 | The hash value is in `hash`. | `DataHashCheck::check()`: none → `assertion.dataHash.mismatch`, as `c2patool`'s hard error | covered | measured: `DataHashCheckTest` AC6; a hash whose length is not the algorithm's: "AC6, AC7, AC11: an alg that is not text, a hash of the wrong length, every hard binding of the table" (step 439) |
| 16.3.1.1 | 18.5.1 | Exclusions are in increasing order of `start`. | `DataHashCheck::check()` sorts them first, as `c2pa-rs` does (`hash_utils.rs`) | by design: SPEC-012 AC5 (`exclusions-unsorted.png` gives the same statuses as the sorted file) | measured: `DataHashCheckTest` AC5 |
| 16.3.1.1 | 18.5.1 | Exclusions do not overlap. | `DataHashCheck::check()`: `assertion.dataHash.malformed` (`c2patool` says `.mismatch`) | covered | measured: `DataHashCheckTest` AC5 |
| 16.3.1.1 | 18.5.1 | An exclusion stays inside one logical unit, does not cover header or length fields (free or pad data apart), and holds only the manifest store or asset metadata. | the exclusion holding the store may hold only the store (SPEC-012 amendment 7); exclusions that leave no byte to hash are a mismatch (SPEC-068); any other exclusion must lie wholly inside an APP1 Exif or XMP payload of a JPEG's primary image, else `assertion.dataHash.mismatch` (SPEC-069). Stricter than `c2pa-rs`, which judges none of this | covered (stricter, SPEC-068 and SPEC-069) | measured: `DataHashCheckTest` AC3, AC4; `DataHashCoversNothingTest` "reports a data hash whose exclusions cover every byte as a mismatch…"; `ExclusionAllowanceTest` "refuses a JPEG exclusion outside the allowed payloads…" |
| 16.3.1.1 | 18.5.1 | Consumers ignore a deprecated `url`, which still counts in the assertion's hashed URI. | `DataHashCheck` never reads `url`; `HashedUriCheck` hashes the whole assertion box | covered by construction | read |
| 16.3.1.1 | 18.5.1 | The data hash's label is `c2pa.hash.data`. | `HardBindings` (instances `__n` by base label, SPEC-012 amendment 9) | covered | measured: `DataHashCheckTest` AC11; every label of the §18.4 table: "AC6, AC7, AC11: an alg that is not text, a hash of the wrong length, every hard binding of the table" (step 439) |
| 16.3.1.1 | 18.5.1 | A data hash is not used with a compressed manifest. | compressed manifests (`c2cm`) and boxes (`brob`) are refused before any assertion is read | covered by construction | measured: `JumbfParserTest` AC13 |
| 16.3.1.3 | 18.5.3 | JPEG: the APP11 marker and `Lp` of every C2PA segment are inside the exclusion; the segments are contiguous, so one range is enough. | `ManifestStoreBytes::$ranges` include each segment's framing; every piece must sit inside an exclusion that holds only the store | covered | measured: `DataHashCheckTest` AC3 |
| 16.3.1.4 | 18.5.4 | PNG: the chunk's length and `caBX` type are inside the exclusion. | as above (PNG ranges start at the length field) | covered | measured: `DataHashCheckTest` AC3 |
| 16.3.1.5 | 18.5.5 | TIFF: the IFD entry's count should be excluded. | `TiffExclusionAllowance`: the count field is the one exclusion beyond the store allowed (SPEC-093, step 601) | covered | measured: `TiffTest` AC8 and its amendment 1 |
| 16.3.2.1 | 18.6.1 | The BMFF hash's label is `c2pa.hash.bmff.v3`; `.v2` is deprecated. | `BmffHashCheck::LABELS` verifies both | covered | measured: `BmffHashCheckTest` AC1, `BmffV2ExclusionsTest` AC1 |
| 16.3.2.1 | 18.6.1 | Merkle trees are balanced binary trees of minimum depth, NULL padding only on the right. | `BmffHashCheck::path()`: the largest power of two below the leaf count on the left, as `c2pa-rs` builds it (SPEC-028, measured in step 82). Whether a level is more than half full is not checked; a tree of another shape fails to reach the root | covered | measured: `FragmentedVerifierTest` AC1, AC8 |
| 16.3.2.1 | 18.6.1 | Validators ignore a `c2pa.hash.bmff` (no version), as if absent. | not ignored: alone it gets `general.error` (verdict `Invalid`, as the spec's `claim.hardBindings.missing` would be); beside a v3 it counts as a second hard binding. `c2pa-rs` counts it and verifies it as version 1 | partial | read: `HardBindings::FAMILIES`, `DataHashCheck::check()`; `labels.rs` `is_hard_binding_label`; → P07-4 |
| 16.3.2.1 | 18.6.1 | Consumers ignore a deprecated `url`, which still counts in the hashed URI. | `BmffHashCheck` never reads `url` | covered by construction | read |
| 16.3.2.4 | 18.6.4 | The basic exclusion profile. | — | n/a (writer guidance) | — |
| 16.3.7.1 | 18.10.1 | Consumers ignore the deprecated `url` field, and should ignore the deprecated `extent` field, of a soft binding (the hash over them still counts). | no code reads a soft binding's fields; the assertion's hashed URI is checked as for every assertion (`HashedUriCheck`) | covered by construction | read |
| 16.3.7.3.1 | 18.10.3.1 | A validator should not use `bindingMetadata` when validating a soft binding. | nothing reads it | covered by construction | read |
| 16.4.1.2 | 18.15.2 | A standard manifest has at least one actions assertion in `created_assertions`. | required (`checkAssertions()` rule 1), but one in `gathered_assertions` counts too, as in `c2pa-rs` (SPEC-018 AC4) | partial | measured: `ActionsCheckTest` "SPEC-018 AC3", "SPEC-018 AC4" → P08-4 |
| 16.4.1.2 | 18.15.2 | The first action of the first actions assertion is `c2pa.created` or `c2pa.opened`. | `checkAssertions()` rule 1 | covered | measured: `ActionsCheckTest` "SPEC-018 AC1", "SPEC-018 AC3" |
| 16.4.1.2 | 18.15.2 | `c2pa.created` carries a `digitalSourceType`. | `checkAssertions()` (SPEC-032 rule A), version 2 claims; version 1 by decision (`docs/comparison.md`) | covered; by design for v1 | measured: `AssertionRulesTest` "AC1", "AC2" |
| 16.4.1.2 | 18.15.2 | An asset created with no content uses the `…/digitalsourcetype/empty` value. | cannot be judged from the bytes | n/a | — |
| 16.4.1.2 | 18.15.2 | `c2pa.opened` references its `parentOf` ingredient assertion through `parameters.ingredients`. | `contentRules()` (SPEC-033): exactly one reference of relationship `parentOf`, resolved by label as `c2pa-rs` does | covered (by label; by design: `docs/comparison.md`) | measured: `ActionsContentTest` "AC2", "AC3"; exactly one reference: `OpenedReferencesTest` AC10 (step 438) |
| 16.4.1.2 | 18.15.2 | Update manifests are exempt from the opening rule. | `checkAssertions()` (`$isUpdateManifest`) | covered | measured: `UpdateManifestTest` "AC4: an update manifest that breaks §11.2.3" |
| 16.4.1.2 | 18.15.2 | No more than one `c2pa.created` or `c2pa.opened` across all actions assertions. | `contentRules()`: the opening count | covered | measured: `ActionsContentTest` "AC1: one opening" |
| 16.4.1.4.2 | 18.15.4.2 | `reason` is one of four `c2pa.` values or a namespaced custom value. | not checked | **by design** (§15.10.3.2: a validator checks no more than it lists; a rule for the claim generator; step 328) | read → P08-6 |
| 16.4.1.4.2 | 18.15.4.2 | A `c2pa.redacted` action carries a `reason`. | not checked | by design: SPEC-037 *Out of scope* (no validation step names it, no oracle checks it) | read |
| 16.4.1.4.4 | 18.15.4.4 | An action has at most one of `softwareAgent` and `softwareAgentIndex`; the index points into `softwareAgents`. | not checked | **by design** (§15.10.3.2: a validator checks no more than it lists; a rule for the claim generator; step 328) | read → P08-5 |
| 16.4.1.4.7 | 18.15.4.6 | In v2, `changes` is a list of region maps. | not checked | **by design** (§15.10.3.2: no validation listed; SPEC-063 amendment 2) | read → P08-3 |
| 16.4.1.5 | 18.15.5 | `c2pa.watermarked.bound` (and the deprecated `c2pa.watermarked`) needs a soft binding assertion in the manifest. | `contentRules()` → `assertion.action.softBindingMissing` | covered | measured: `ActionsContentTest` "AC7: watermarks"; the deprecated `c2pa.watermarked`: "AC6, AC7: … at the seam" (step 438) |
| 16.4.1.6.3 | 18.15.6.3 | A template icon is a hashed URI to an embedded data (`c2pa.icon`) or cloud data assertion, and appears only in templates of entity-specific actions. | `IconReferenceCheck`: the URI must name an assertion the claim lists, with the claim's hash. Its target type and the entity-specific restriction are not checked; an icon naming a data box of this manifest is read and its hash checked (SPEC-067) | partial | measured: `IconReferenceTest` "AC1"–"AC5"; the rest read → P08-5 |
| 16.4.5.1 | 18.27.1 | A repository receipt appears only in an update manifest. | not checked: `UpdateManifestCheck` checks what an update manifest may not carry, not where this assertion may appear | **by design** (§15.10.3.2: a validator checks no more than it lists; a rule for the claim generator; step 328) | read → P09-6 |
| 16.5.1 | 18.16.1 | Ingredient labels `c2pa.ingredient`, `.v2`, `.v3` with `__n` instances; v3 is current. | `IngredientAssertion::labelVersion()`; a version above 3 is `assertion.ingredient.malformed` | covered | measured: `IngredientAssertionTest` "AC2: nine malformed ingredient assertions…" (`v4`) |
| 16.5.2 | 18.16.2 | The ingredient's identifier comes from its manifest label, or from `instanceID`. | | n/a (writer) | — |
| 16.5.12 | 18.16.11–18.16.12.2 | Which ingredient manifests are copied, deduplicated or relabelled. | | n/a (writer) | — |
| 16.6.1.1.1 | 18.13.1.1 | At most one `c2pa.thumbnail.claim` per manifest. | `ManifestStore` renders a claim thumbnail; the count is not checked | **by design** (§15.10.3.2: a validator checks no more than it lists; a rule for the claim generator; step 328) | read → P08-8 |
| 16.6.5.1 | 18.22.1 | Label starts `c2pa.depthmap.`; captured optically, not inferred from one 2D image. | the label is a writer rule; how a depth map was made cannot be checked from the file | n/a | read |
| 16.6.6.1 | 18.12.1 | An embedded data assertion's label starts with `c2pa.embedded-data` (instances as usual). | not checked | **by design** (§15.10.3.2: a validator checks no more than it lists; a rule for the claim generator; step 328) | read → P08-8 |
| 16.6.6.2 | 18.12.2 | Its description box holds an IANA media type and does not set the External toggle; the data matches that type. | `Manifest::mediaType()` requires a NUL-terminated type and reads it; the toggles byte and an empty type are not judged | partial | read → P08-8 |
| 16.6.8.1 | 18.17.1 | Descriptive: why metadata lives in a signed assertion. | — | n/a | read |
| 16.6.8.4 | 18.17.4 | Partial redaction by an update manifest; the new assertion is shown with the update manifest's signer. | descriptive and a user-experience rule; the verifier has no user interface. Update manifests themselves: SPEC-022 | n/a | read |
| 16.7.1.1 | 18.19.1 | A validator may need to go online for revocation status. | no network in the verification path; stapled responses (SPEC-030) and the responses in certificate-status assertions (SPEC-066) are read | by design (`docs/comparison.md`, the OCSP row) | read |
| 16.7.2.1 | 18.18.1 | Descriptive: a later time-stamp keeps a manifest valid after its certificate expires. | — | n/a | read |
| A.2 | A.2 | A multi-part asset keeps its store in the primary part. That active manifest carries a multi-asset hash for every part. | the store is found in the primary part, and the parts are checked when the hard binding mismatches: `Hash\MultiAssetHashCheck` (SPEC-094, step 613) | covered (SPEC-094) | measured: `MultiAssetHashTest` AC1–AC4 |
| A.3.7 | A.3.5 | Ogg Vorbis: its own logical bitstream, first packet `\x00c2pa`. | not read: *unsupported file type* | n/a | measured: probe `j.ogg` |
| A.3.10 | A.3.8 | GIF: Application Extension `C2PA_GIF`, block size 11, the store in sub-blocks of at most 255 bytes, then a terminator. | `GifManifestStoreExtractor`: identifier, block size and sub-blocks; the range is the whole block | covered | measured: `GifTest` AC1, AC5, AC8 |
| A.3.10 | A.3.8 | The authentication code is a version, 1.0 = `01 00 00`. | Only version 1.0 is a store. A block with another version is skipped as an unknown extension | covered | measured: `GifTest` AC3 |
| A.3.10 | A.3.8 | Quantity: one. | A second `C2PA_GIF` block is refused, also when the first is empty (stricter than `c2patool`, named) | covered | measured: `GifTest` AC4, AC4 (amendment 1) |
| A.3.10 | A.3.8 | The block sits after the header and before the first image descriptor. | The walk stops at the first `0x2C` or the trailer. A block after it is not read | covered | measured: `GifTest` AC9 |
| A.5.4 | A.5.5, A.5.7–A.5.9 | Dynamic streams, non-AV timed tracks, external references, 32-bit offsets past 4 GB. | rules for the generator. Externally referenced boxes are hashed like any other box | n/a | read |
| A.8.3.2 | A.8.3.2 | Variation selector to byte: `U+FE00`–`U+FE0F` → 0–15, `U+E0100`–`U+E01EF` → 16–255. | `SelectorReader::selectors()` | covered | measured: `PlainTextTest` AC1 (byte-exact), AC9 (amendment 2, any piece size) |

## §12 and §13 — Cryptography and the trust model (step 580)

2.5 moved the binding to content (2.4 §9) and cryptography (2.4 §13) into
one chapter, §12, and the trust model from §14 to §13. The rows below are
the 53 rows of those sections that did not carry over, read again against
the 2.5 text, and the rules 2.5 added there. What changed is in the second
column's note where it matters; a row with "text only" changed in wording
or references (RFC 8152 became RFC 9052, "live video" became "live
media"), not in what it asks.

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 12.1 | 13.1 | Only SHA2-256, SHA2-384 and SHA2-512 are allowed; the deprecated list is empty; any other algorithm is forbidden and not supported, not even optionally. 2.5 splits who does what: generators *should* use the allowed list, validators *shall* support it. | `DataHashCheck`, `HashedUriCheck`, `BmffHashCheck` (`ALGORITHMS`), `IngredientManifestCheck::implemented()`: anything else is `algorithm.unsupported` or a refusal | covered | measured: `DataHashCheckTest` AC7, `HashedUriCheckTest` AC7, `BmffHashCheckTest` AC6, `IngredientHashAlgorithmTest` AC1 |
| 12.1 | 13.1 | The same list for the timestamp's hashes. | `TstInfo::DIGEST_LENGTHS`, `TimestampCheck` | covered | measured: `TsaMatrixTest` AC1, AC4, AC5, AC8 |
| 12.1 | 13.1 | A hash value is a CBOR byte string. | `Claim::hashedUris()`, `DataHashCheck`, `BmffHashCheck::assertionOf()` | covered | measured: `ManifestStoreTest` AC11, `ReportTest` AC6, `DataHashCheckTest` AC6, `BmffHashCheckTest` AC6 |
| 12.1 | 13.1 | The algorithm is the nearest identifier: a sibling of the hash, then each enclosing structure, then the claim's `alg`. | as in the 2.4 reading; an ingredient's `c2pa_manifest` hash uses the ingredient claim's `alg` (SPEC-052 amendment 1) | covered; by design for an ingredient's reference | measured: as in the 2.4 reading |
| 12.1 | 13.1 | With no identifier anywhere, the claim's `alg` is used. | when the claim has none either, `algorithm.unsupported` | covered | measured: `HashedUriCheckTest` AC7 |
| 12.1 | 13.1 | Generating hashes; keeping software current with the lists. | rules for writers and implementers | n/a | — |
| 12.2.1 | 9.1 | A manifest has at most one hard binding. (Text unchanged; listed here because §12.2 changed around it.) | `HardBindings::in()` → `assertion.multipleHardBindings` | covered | measured: `DataHashCheckTest` AC8, AC11 |
| 12.2.2.1, 12.2.2.2 | 9.2.1, 9.2.2 | Prefer a general box hash where the format supports one; byte ranges otherwise. New in 2.5: for live media over Enhanced RTMP, a data hash binds the manifest to the codec configuration. | `BoxHashCheck` in a JPEG (SPEC-090), refused by name elsewhere; RTMP is live media | **partial** (unchanged); n/a for RTMP | measured: `BoxHashCheckTest` |
| 12.2.2.3 | 9.2.3 | A monolithic BMFF asset is bound with a box-exclusion hash. | `BmffHashCheck` | covered | measured: `BmffHashCheckTest` AC1–AC3 |
| 12.2.2.3 | 9.2.3 | A fragmented MP4 combines the assertion with per-fragment hashing information. | `FragmentedVerifier` (SPEC-028) | covered | measured: `FragmentedVerifierTest` AC1–AC5 |
| 12.2.2.3 | 9.2.3 | Live media segments. | not supported | n/a | read |
| 12.2.2.4 | 9.2.4 | Unstructured text with a variation-selector manifest is bound with a data hash; new in 2.5, its hashing follows the text normalisation rules of §14.12 ("Validating a text data hash"). | `PlainTextManifestStoreExtractor`, `DataHashCheck` (SPEC-060, opt-in) | covered for the binding; the normalisation rules are read in step 581 | measured: `PlainTextTest` AC8 |
| 12.2.2.5 | — | **New.** Structured text with an armour-delimited manifest (A.9) is bound with a data hash whose exclusion covers the manifest block. | structured text is not read: such a file is not a format this verifier opens | n/a (format not read; Appendix A in step 583) | read |
| 12.2.2.6 | — | **New.** Append-only text files (logs, JSON Lines; A.3.17) are bound with a chain of segment hash assertions. | not read; the format is not opened. What an unknown hard binding does in a format that is read is §14's question (step 581) | n/a (format not read) | read |
| 12.2.2.7 | 9.2.5 | A collection is bound with the collection data hash. | refused by name (`general.error`) | n/a (refused) | read |
| 12.2.2.8 | — | **New.** Files of several parts (CIPA MPF, Android Ultra HDR) carry a multi-asset hash beside the hard binding, a hash per part; it changes how the hard binding is validated and is not itself a hard binding. | `Hash\MultiAssetHashCheck` (SPEC-094, step 613), beside the hard binding and never counted as one | covered (SPEC-094) | measured: `MultiAssetHashTest` AC1, AC2 |
| 12.2.2.9 | 9.2.6 | Include asset metadata in the hard binding; copy it into `c2pa.metadata`. | generator rules | n/a (generator) | read |
| 12.3 | 13.2 | Only the listed signature algorithms; the hash inside a signature scheme is the scheme's own. 2.5: validators *shall* support the allowed list, *should* support the deprecated one; the section does not govern time-stamps. | `SignatureVerifier::NAMES`, `SignatureVerifier::HASHES` | covered, except ESP (next rows) | measured: `SignatureVerifierTest` AC1, AC6, AC9 |
| 12.3.1 | 13.2.1 | A claim signature uses ES256, ES384, ES512, PS256, PS384, PS512, EdDSA, and since 2.5 also ESP256, ESP384, ESP512 (RFC 9864) and ML-DSA-44/65/87 (RFC 9964). | the 2.4 seven: covered. ML-DSA: verified with `Verifier(mlDsa: true)` (SPEC-092), `algorithm.unsupported` by default. ESP256/384/512 (COSE −9, −51, −52): `algorithm.unsupported`. `c2pa-rs` 0.92.1 knows none of the three ESP identifiers either (its source has no `ESP256`), so the verdict equals `c2patool`'s | **partial**: ESP not supported, ML-DSA opt-in; stricter than 2.5, equal to `c2patool` | measured: `SignatureVerifierTest` AC9, `MlDsaTest`; read for ESP |
| 12.3.1 | 13.2.1 | EdDSA means Ed25519 only. | `requireFit()` | covered | measured: `SignatureVerifierTest` AC5, AC8 |
| 12.3.1 | 13.2.1 | Keys are checked against the algorithm (RFC 9053 §2.1, §2.2; RFC 8230; for ML-DSA RFC 9964 §7.3, §7.4). | `requireFit()`; ML-DSA: the parameter set must match the alg (SPEC-092) | covered | measured: `SignatureVerifierTest` AC5; `alg44-key65` (`MlDsaTest`) |
| 12.3.1 | 13.2.1 | **Changed.** 2.4: any of the three curves under any ECDSA algorithm shall be accepted. 2.5: P-256 with ES256 or ESP256, P-384 with ES384 or ESP384, P-521 with ES512 or ESP512; validators *may* reject other pairings. | `requireFit()` (`PAIRED_CURVES`) refuses a crossed pairing as `signingCredential.invalid` since step 422 (SPEC-009 amendment 5) | covered (the 2.4 *by design* is now the 2.5 rule) | measured: `SignatureVerifierTest` AC6, `EcdsaPairingTest` AC13 |
| 12.3.1 | — | **New.** The algorithm list governs the claim signature, not how a CA signed a certificate; a certificate signed with RSASSA-PKCS1-v1_5 may hold a key that signs claims with RSASSA-PSS. | the certificate profile accepts the three PKCS#1 v1.5 algorithms for a certificate's own signature, and `SignatureVerifier` never verifies a claim with them | covered | measured: `SignatureVerifierTest` AC7; the profile's list as in the 2.4 reading |
| 12.3.1 | 13.2.1 | RSA keys above 16,384 bits may be refused. | `RSA_MAX_BITS` | covered | measured: `SignatureVerifierTest` AC5 |
| 12.3.1 | 13.2.1 | RSASSA-PSS as RFC 8230: MGF1 over the same hash, salt the hash's length; never PKCS#1 v1.5. | `RsaPss::verify()` | covered | measured: `SignatureVerifierTest` AC7, AC12 |
| 12.3.1 | 13.2.1 | Deterministic signatures for live media. | a rule for writers | n/a | — |
| 12.3.2, 12.3.6 | 13.2.2, 13.2.6 | The Sig_structure's payload is never nil; for a manifest it is the claim box's contents. Text only. | `CoseSign1::sigStructure()` | covered | measured: `CoseSign1Test` AC5 |
| 12.3.2 | 13.2.2 | The signature follows RFC 9052 §4.2 and §4.4 (2.4: RFC 8152). | as in the 2.4 reading: `crit` is not read | **partial** (unchanged) | read |
| 12.3.3 | 13.2.3 | Context `Signature1`; `external_aad` empty; `alg` protected under label 1; COSE_Sign1_Tagged; a detached payload is nil only. Text only. | `CoseSign1::fromBytes()`, `sigStructure()` | covered | measured: `CoseSign1Test` AC5–AC9, `CborDecoderTest` AC8 |
| 12.3.4 | 13.2.4 | A claimed time of signing is the signer's word, not used for certificate validity. Text only. | `iat` is not read | covered (not used); by design (not shown) | read |
| 12.3.5 | 13.2.5 | A generator that can validate should check its own credential. | a rule for writers | n/a | — |
| 13.2 | 14.2 | The credential is in the protected header; none is rejected. | `CoseSign1::ofManifest()`, `findChain()` | covered | measured: `X5chainPlacementTest` AC1, AC3 |
| 13.2, 13.5 | 14.2, 14.5 | Exactly one credential; two are rejected. **Changed:** 2.5 adds that the same chain under both `"x5chain"` and label 33 is one credential, and §13.5 says that whenever both labels are present they are one credential, label 33 used and `"x5chain"` ignored. Both labels in the protected header: 33 is used here, as 2.5 says. Label 33 protected with `"x5chain"` unprotected: refused here as two credentials (SPEC-047 amendment 2); 2.5 would use the protected 33, and so does `c2patool` 0.29.0 (step 560, `prot33-unprottext-swapped`: `Trusted`). `"x5chain"` protected with 33 unprotected: refused here; 2.5 read literally would use the unprotected, unsigned chain | covered (S2, step 590: the same chain under both labels is one credential, label 33 used; different chains refused, stricter than `c2patool` by decision) | measured: `X5chainPlacementTest` AC2, AC6; step 560 |
| 13.4.2 | 14.4.2 | TSA anchors are a list of their own. | `trust_kind: "tsa"` (SPEC-031) | covered; partial for the legacy single string | measured: `TrustAnchorsTest` AC6 |
| 13.4.2 | — | **New.** A TSA trust anchor configuration holds the certificate and should hold a `notBefore` and, once trust ended, a `notAfter`; it is not used for time-stamps asserting a time outside them. | SPEC-079 AC5: a TSA anchor removed before the token's `genTime` does not vouch for it (read against 2.5 already in SPEC-079 amendment 4, step 418). A `trusted` date is not read as a `notBefore` (amendment 1, issue #9), as for signers | covered for `notAfter`; by design for `notBefore`, as §13.4.1 | measured: `TrustListDatesTest` AC5 |
| 13.4.2 | 14.4.2 | The list includes the C2PA TSA Trust List; a validator should let users add stores, and *may* (2.4: should) offer default lists. | the caller's settings; no list bundled | by design (a library), as §13.4.1 | read |
| 13.5 | 14.5 | Certificates in the chain are untrusted input; one or several as byte strings; the first certificate's key verifies the signature. | `ChainCheck`, `CoseSign1::chain()`, `SignatureVerifier` | covered | measured: SPEC-008, SPEC-009, SPEC-014 amendment 5 |
| 13.5 | 14.5 | Claim generators *shall* (2.4: should) use label 33 only; `"x5chain"` is deprecated (H.2). | a rule for writers; both labels are still read | n/a (generator) | — |
| 13.5 | 14.5 | Validators accept the header from either bucket, for older versions. | label 33 is not read from the unprotected header; a version 2 claim's chain must be protected (SPEC-047) | by design: stricter, as `c2patool` | measured: `X5chainPlacementTest` AC1, AC3 |
| 13.5 | 14.5 | The same label in both buckets is two credentials: rejected as malformed. | SPEC-047 and amendment 2 | covered | measured: `X5chainPlacementTest` AC2, AC6 |
| 13.5.1.1 | 14.5.1.1 | **Changed scope.** 2.4: "all certificates shall" meet the profile. 2.5: the profile is for claim signing certificates and "does not apply to TSA, OCSP or CA certificates in certificate chains". This verifier applies the signature-algorithm list, the key sizes and curves, version 3 and the Authority Key Identifier to every certificate above the leaf as well, anchor included, since step 327 (SPEC-014 amendment 8), on 2.4's wording | the leaf: `CertificateProfileCheck`; above it: `ChainCheck::profileFault()` | covered for the signer; above it **by design** (S1, decided 2026-12-05: stricter than 2.5; both `c2patool` versions trust an RSA-1024 intermediate, measured in step 580) | measured: trust matrix `int-rsa1024`, `anchor-rsa1024`, `int-version-2`, `int-pss-mgf1-sha384` |
| 13.5.1.1 | 14.5.1.1 | The signer's signature algorithm is one of the listed ones, since 2.5 including id-ml-dsa-44/65/87, whose parameters must be absent (RFC 9881 §3). | `CertificateProfileCheck::SIGNATURE_ALGORITHMS`; ML-DSA with the option on, parameters refused (SPEC-092 AC9) | covered | measured: SPEC-015, SPEC-048, `MlDsaTest` AC9 |
| 13.5.1.1 | — | **New.** An ML-DSA subject public key has no parameters and is encoded as RFC 9881 §4. | `PublicKey::fromSubjectPublicKeyInfo()`: parameters refused, the key's length checked against FIPS 204 | covered (with the option on) | measured: `MlDsaTest` |
| 13.5.1.1 | — | **New.** The certificate's `signatureAlgorithm` is the CA's, distinct from the claim's; RSASSA-PKCS1-v1_5 is allowed there and not for claims. | as §12.3.1 above | covered | measured: `SignatureVerifierTest` AC7 |
| 13.5.1.1 | 14.5.1.1 | For RSASSA-PSS: the hash present and SHA-256/384/512, MGF1 over the same hash. | the leaf (SPEC-015 amendment 8); above it since step 327 | covered for the signer; above it see S1 | measured: `PssParametersTest`; trust matrix `int-pss-mgf1-sha384` |
| 13.5.1.1 | 14.5.1.1 | `id-Ed25519` without parameters (RFC 8410 §3). | the signer: `checkLeaf()` (SPEC-015 amendment 11) | covered (above the signer the profile no longer applies in 2.5, so the 2.4 *by design* is moot) | measured: `Ed25519ParametersTest` AC15 |
| 13.5.1.1 | 14.5.1.1 | EC keys on P-256, P-384 or P-521; RSA keys of at least 2048 bits. | the leaf (`keyFaults()`); above it since step 327 | covered for the signer; above it see S1 | measured: `CertificateProfileCheckTest` AC2; trust matrix |
| 13.5.1.1 | 14.5.1.1 | Version 3. | the leaf; above it since step 327 | covered for the signer; above it see S1 | measured: SPEC-015; trust matrix `int-version-2` |
| 13.5.1.1 | 14.5.1.1 | No `issuerUniqueID` or `subjectUniqueID`. | the leaf (SPEC-015 amendment 9); not checked above it, which 2.5 no longer asks | covered | measured: `UniqueIdTest` |
| 13.5.1.1 | 14.5.1.1 | A key that signs claims, time stamps or OCSP responses asserts neither `cA` nor `keyCertSign`; only end entities sign those. A key that signs certificates has `cA`. (2.5 keeps the time-stamp and OCSP part inside a section it says does not apply to TSA or OCSP certificates; read as still applying, since it names them.) | issuers: `ChainCheck::issuerFault()`; the signer and the TSA signer: `checkLeaf()` | covered | measured: trust matrix `leaf-ca-true`, `leaf-ku-cert-sign`, `int-ca-false`; SPEC-017 amendment 8 |
| 13.5.1.1 | 14.5.1.1 | Authority Key Identifier in every certificate that is not self-signed. | the leaf; above it since step 327 | covered for the signer; above it see S1 | measured: SPEC-015; trust matrix |
| 13.5.1.1 | 14.5.1.1 | Subject Key Identifier where a certificate acts as a CA. | through the AKI rules (step 328) | covered through the AKI rules; above the signer see S1 | measured: `int-no-ski`, `anchor-no-ski` |
| 13.5.1.1 | 14.5.1.1 | Key Usage present; a claim signer asserts digitalSignature; keyCertSign only with `cA`. | the leaf (SPEC-015 amendment 10); issuers (SPEC-014 amendment 7) | covered | measured: `CertificateProfileCheckTest` AC4 |
| 13.5.1.2 | 14.5.1.2 | A CA's EKU, if present, is ignored. (Text unchanged.) | the chain walk does not read an issuer's EKU | covered | read |
| 13.5.2 | 14.5.2 | Claim generators should staple OCSP responses and shall not use CRLs; `rVals` holds only OCSP responses (schema now in G.6.4). 2.5 dropped 2.4's sentence that stapled responses "shall be validated according to section 3.2 of RFC 6960"; this verifier still does (SPEC-030) | rules for writers; the reader: `OcspCheck` | n/a (generator); the dropped sentence is step 584's | read |

### Candidates (§12 and §13)

Neither can give a `Valid` or `Trusted` that the specification would
refuse: both are places where this verifier is stricter than 2.5.

- **S1 — the certificate profile above the signer.** On 2.4's "all
  certificates shall", step 327 (SPEC-014 amendment 8) applied the profile
  to every certificate in the chain. 2.5 §13.5.1.1 limits it to claim
  signing certificates. A chain with an RSA-1024 intermediate, a version 2
  intermediate, or an intermediate without an Authority Key Identifier is
  untrusted here. `c2patool` trusts the first (measured in step 434:
  `int-rsa1024`, `anchor-rsa1024`, both versions); for the others its
  verdict was not recorded in the 2.4 reading. Keeping it is a choice to be stricter
  than the specification, for keys that are weak in the same way at any
  place in the chain; dropping it would follow 2.5 and `c2patool`. A
  decision, not a reading.
- **S2 — label 33 protected beside an unprotected `"x5chain"`.** 2.5
  treats the two labels as one credential and uses label 33; `c2patool`
  0.29.0 does the same (step 560: `Trusted`, the real issuer). Here it is
  refused as two credentials (SPEC-047 amendment 2). The signed chain is
  the protected one, so following 2.5 in this case lets nothing unsigned
  decide. The opposite case, `"x5chain"` protected and label 33
  unprotected, would make an unsigned chain win if 2.5 were read
  literally; that stays refused, as the swap of step 549 shows why.

## §14.1 to §14.9 — Validation: results, locating the store, signature, time stamp, revocation (step 581)

2.4 §15 is 2.5 §14. These are the 55 rows of 2.4 §15.1 to §15.9 that did
not carry over, read again, and the rules 2.5 added there. Most changes in
these sections are wording: "time-stamp" became "time stamp", the
`timestamp.*` codes in the time-stamp procedure are now spelled
`timeStamp.*` as the code table always had them, RFC 2630 became RFC 5652,
RFC 8152 RFC 9052, RFC 7230 RFC 9110. Section 14.8 itself has no text of
its own; its subsections are compared one by one.

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 14.2.1 | 15.2.1 | One consolidated result for every manifest in the store, now "per the CDDL in §14.2.2" (G.7.3). | `ValidationResult::toArray()`, `IngredientManifestCheck` (SPEC-021) | covered | measured: `IngredientManifestCheckTest` AC3, `IngredientDeltasTest` AC9 |
| 14.2.1, 14.2.2 | 15.2.1 | Each status has a code and optionally a url and an explanation. **New:** a status may carry `resourceUrl` instead of `url`, for one entry of a linked-resource-integrity assertion; `success` is deprecated. | `ValidationStatus` writes `url`. No code this verifier raises concerns such an entry. A recorded status (an ingredient's `validationResults`) without `url` acknowledges nothing here (`IngredientManifestCheck::recorded()`), which can only leave a code standing, never remove one | covered | read |
| 14.2.1 | 15.2.1 | A custom code follows the namespace syntax. | `signingCredential.expired` fits it | covered | read |
| 14.2.1, 14.2.2 | 15.2.1 | A claim generator records `validationResults`, with `specVersion` and either `trustListUri` (now deprecated) or the new `trustListUris` array. | a rule for writers | n/a | — |
| Appendix D | 15.2.2 | The standard codes, verbatim. 2.5 moved the table to Appendix D. | `StatusCode`: 74 of Appendix D's 126 codes, none spelled differently. 21 codes are new in 2.5 (linked resource integrity, segment hash, `claim.actions.missing`, `assertion.metadata.malformed`, `assertion.redacted`, `assertion.action.ingredientLocationMismatch`, `manifest.inaccessible.encrypted` and `.malformed`, `manifest.appendOnlyText.noSentinel`); 10 of 2.4's are gone, among them `manifest.text.corruptedWrapper` and `manifest.text.multipleWrappers`, which this verifier still emits for plain text (SPEC-060), and `manifest.timestamp.invalid` and `.wrongParents` | **partial** | measured: the code lists of both pages against `StatusCode.php` (step 581) |
| Appendix D | 15.2.2 | Each code in its own kind. | as in the 2.4 reading: `ingredient.claimSignature.validated` informational here, as `c2patool` | by design | read |
| 14.5.1 | 15.5.1 | The last manifest superbox in the store is the active manifest. | `ManifestStore::fromTree()` | covered | measured: as in the 2.4 reading |
| 14.5.1 | — | **New.** Locating the store has no status code of its own. No store found is "no manifests"; where a method admits one store per location, more than one there is also "no manifests" (2.4 §15.5.2.1 said they are all invalid and the validation *should* act as if none was found). | every extractor refuses a second store (`general.error`, `Invalid`); the text extractor gives no manifest for two valid wrappers since step 592 (SPEC-060 amendment 4) | **by design** for containers (S4, decided 2026-12-05: `Invalid`, as `c2patool` refuses or fails such a file); for text built in step 592 (no manifest) | measured: `JpegManifestStoreExtractorTest` AC11, `PngManifestStoreExtractorTest` AC5, `WebpManifestStoreExtractorTest` AC7, `WavManifestStoreExtractorTest` AC6, `Id3ManifestStoreExtractorTest` AC6, `PlainTextTest` |
| 14.5.1 | — | **New.** An implementation may say why no manifest was found. | the refusal names its reason | covered | as above |
| 14.5.2.1 | 15.5.2.1 | The store is found at the format's standard place. | one extractor per format | covered | measured: each extractor's AC1 |
| 14.5.2.1 | — | **New.** A store that cannot be read because it is encrypted: `manifest.inaccessible.encrypted`. A store that is readable but cannot be interpreted (malformed JUMBF, an unknown box format): `manifest.inaccessible.malformed`. | no format read here encrypts a store; a malformed store is refused as `general.error` or a claim code, `Invalid` either way. `c2pa-rs` 0.92.1 has neither code | **partial** (the code only, the same verdict) | read (`Verifier::verify()`; `c2pa-rs` source) |
| 14.5.2.1 | 15.5.2.1 | Link header, embedded beats Link, stores left out of ingredients. | no HTTP; a rule for writers | n/a | — |
| 14.5.2.3 | 15.5.2.3 | HTML: located as A.7 says; now also: more than one manifest element is "no manifests". | not a format here | n/a | read |
| 14.5.2.4 | 15.5.2.4 | Structured text: located as A.9 says; now a whole procedure (delimiters, trimming, `data:` URIs, "no manifests" on any fault). | not read; a §A.9 block is "no manifest" here, as the procedure's own outcome for a validator that does not resolve it | n/a | measured: `PlainTextTest` AC3 |
| 14.5.2.5 | — | **New.** Append-only text: the last sentinel line; `manifest.appendOnlyText.noSentinel`. | not a format here | n/a | — |
| 14.5.2.6 | 15.5.2.5 | Unstructured text: located as A.8 says; now also: no valid wrapper, or more than one, is "no manifests". | `PlainTextManifestStoreExtractor` (SPEC-060, opt-in); none or more than one valid wrapper is no manifest (amendment 4, step 592) | covered (two valid wrappers: no manifest since step 592) | measured: `PlainTextTest` AC1, AC3 |
| 14.5.2.7 | — | **New.** TIFF: the store is in the first or the last IFD. | the last IFD, else the first, as `c2pa-rs`; one in a middle IFD is not looked for; one in both is refused (SPEC-093, step 601) | covered | measured: `TiffTest` AC4, AC5 |
| 14.5.2.8 | — | **New.** WARC: one `c2pa-provenance` record; more is "no manifests". | WARC is not read | n/a | — |
| 14.5.3.1 | 15.5.3.1 | Without an embedded store, look elsewhere: now `image.jpg.c2pa`, then `image.c2pa`, also inside an archive. A remote store that is encrypted or malformed gets the new `manifest.inaccessible.*` codes. | no network and no sidecar lookup; an XMP URL is reported, never fetched (SPEC-013 amendment 9) | by design: no network | measured: `VerifierTest` AC14 |
| 14.5.3.1 | 15.5.3.1 | A remote manifest that cannot be reached: `manifest.inaccessible`. | not fetched, so no code | by design: no network | measured: `VerifierTest` AC14 |
| 14.5.3.2 | 15.5.3.2 | The Link header. | no HTTP | n/a | — |
| 14.5.5 | 15.5.5 | The active manifest's hard binding decides whether the store belongs to the asset; a mismatch is the binding's own code, now also `assertion.segmentHash.mismatch`. | `DataHashCheck`, `BmffHashCheck`, `BoxHashCheck` (SPEC-090); collection and segment hashes refused | covered | measured: `DataHashCheckTest` AC2, `BmffHashCheckTest` AC2, AC3 |
| 14.7 | 15.7 | The claim's signature URI, the credential, `signingCredential.invalid`, `algorithm.unsupported`, the time stamp first, the chain, anchor dates, `untrusted`/`trusted`, `claimSignature.mismatch`/`validated`, the header buckets. Text only. | as in the 2.4 reading (ten rows) | as in the 2.4 reading: all covered; the anchor's `trusted` date and the untrusted state by design | as in the 2.4 reading |
| 14.8.2 | 15.8.2 | The time-stamp checks: algorithm, signature (RFC 5652, was RFC 2630), `messageImprint`, its hash algorithm, the countersigned bytes, the TSA chain, `credentialInvalid`, the TSA's validity, `trusted` and `validated`, time stamps after the TSA expired, the attested time used. The codes are now spelled `timeStamp.*`. | as in the 2.4 reading (eleven rows): the algorithm table holds RSA PKCS#1 v1.5 (**partial**, P05-3); a CMS signature that fails is `timeStamp.untrusted`, not `.mismatch` (**partial**, the code only, P05-9); a CA outside its validity at `genTime` is `timeStamp.untrusted` (**partial**, the code); the rest covered | as in the 2.4 reading | as in the 2.4 reading |
| 14.8.2 | 15.8.2 | Trusted and validated: `genTime` within the signer's and every CA's validity. **Changed:** 2.5 adds that this success is `claimSignature.insideValidity`, which 2.4 named only for the path without a time stamp. | the signer at the time stamp's time; a failure named `signingCredential.expired`, as `c2pa-rs`; `insideValidity` issued since step 555 as `c2patool` 0.29.0 does. CAs only in the trust walk | **partial** (unchanged: the failure's code, and CAs) | measured: as in the 2.4 reading; step 555 |
| 14.8.2 | — | **New (explanatory).** A time stamp that fails a check does not reject the manifest; it is recorded under its informational code and the validator proceeds as if none were present. | `TimestampCheck`: every failure is informational and the time stamp is ignored | covered | measured: `TimestampCheckTest` SPEC-017 AC3–AC5, `TsaMatrixTest` |
| 14.8.2 | 15.8.2 | TSA revocation need not be checked; no usable time stamp: the signer and the CAs at now. | as in the 2.4 reading | n/a; partial (as in the 2.4 reading) | as in the 2.4 reading |
| 14.9 | 15.9 | CA revocation through AIA, stapled responses and certificate-status assertions; a revoked CA is `signingCredential.untrusted`; no method is not revoked; `rVals` decoded; online OCSP. Text only. | SPEC-030, SPEC-066, SPEC-086, SPEC-087 (six rows) | as in the 2.4 reading: covered; no network by design | as in the 2.4 reading |
| 14.9.1 | 15.9.1 | Responses decoded per RFC 6960 §3.2; the conditions for "not revoked"; `notRevoked`, `revoked`. Text only. | `OcspCheck` | as in the 2.4 reading | as in the 2.4 reading |
| 14.9.1 | 15.9.1 | ~~Check `revocationReason` to tell `removeFromCRL` from a revocation.~~ 2.5 dropped the sentence. | `OcspCheck::statusOf()` still does (`REASON_REMOVE_FROM_CRL`): a `removeFromCRL` response is not a revocation, which RFC 5280 says anyway | covered (the rule is gone; the behaviour stays, step 584) | measured: `OcspCheckTest` AC8 |

### Candidates (§14.1 to §14.9)

- **S4 — more than one store, or more than one text wrapper.** 2.4
  said such stores are all invalid and a validator *should* act as if none
  was found. 2.5 §14.5.1 makes it *shall*: "treated as if no manifests
  were located", and removed `manifest.text.multipleWrappers`. This
  verifier refuses the file as `Invalid` (`general.error`, or the removed
  text code). Neither outcome calls the file `Valid`; they differ in what
  the caller is told, a refusal or "no Content Credentials". What
  `c2patool` 0.29.0 does with two stores was not looked up for this
  step. A decision, after a measurement.

## §14.10 to §14.12 — Validation: assertions, ingredients, the asset's content (step 582)

The 94 rows of 2.4 §15.10 to §15.12 that did not carry over, read again,
and the rules 2.5 added. Several 2.5 additions here are already in
`docs/milestones.md`, *C2PA 2.5: what waits for `c2pa-rs`* (steps 416 to
418): the rule is newer than `c2patool`, and the verdict follows
`c2patool`. Those rows say **waits** and name the list. A rule that the
list did not yet hold says so; step 585 adds it there.

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 14.10.1.2 | 15.10.1.2 | Exactly one hard binding, else `claim.hardBindings.missing` or `assertion.multipleHardBindings`. **Changed:** the list of hard bindings now includes `c2pa.hash.segment`. | `HardBindings::in()` counts `c2pa.hash.data`, `.bmff*`, `.boxes`, `.collection.data`; a binding only in `gathered_assertions` counts as none (SPEC-013 amendment 13). `c2pa.hash.segment` is not counted: a manifest with a data hash and a segment hash is two bindings in 2.5 and one here. `c2pa-rs` 0.92.1 has no segment hash either (its source has no `hash.segment`) | covered for the 2.4 list; **waits** for the segment hash (not yet in the list) | measured: `VerifierTest` AC15, `DataHashCheckTest` AC8, AC11; read for the segment hash |
| 14.10.1.2 | 15.10.1.2 | At most one `parentOf` ingredient, else `manifest.multipleParents`. Text unchanged. | `UpdateManifestCheck::rules()` | covered | measured: `UpdateManifestTest` AC6 |
| 14.10.1.2 | — | **New.** At least one actions assertion, in `created_assertions` or `gathered_assertions`, else `claim.actions.missing`. | a version 2 claim with no actions assertion is refused as `assertion.action.malformed` (`ActionsCheck`, "the manifest has no actions assertion"); `c2pa-rs` 0.92.1 has no `claim.actions.missing` | **partial** (the same verdict, another code; not yet in the list) | measured: `ActionsCheckTest` ("no actions assertion") |
| 14.10.1.2 | 15.10.1.2 | **Changed.** 2.4: exactly one actions assertion holds `c2pa.created` or `c2pa.opened`. 2.5: it is in the first actions assertion of `created_assertions` or of `gathered_assertions`, and not both; else `assertion.action.malformed`. | `ActionsCheck::checkAssertions()` (the first action of the first actions assertion is an opening) and `contentRules()` (one opening across the claim). An opening in the first assertion of both lists is two openings, refused | covered for v2 claims; by design for v1 (conformance decision) | measured: `ActionsCheckTest` AC3, `ActionsContentTest` AC1 |
| 14.10.1.3 | 15.10.1.3 | An update manifest: exactly one ingredient, `parentOf`; no hard binding (now naming `c2pa.hash.segment` too) and no thumbnail; only the four update actions. | `UpdateManifestCheck::rules()`: any `c2pa.hash.*` label, so the segment hash and the multi-asset hash included | covered | measured: `UpdateManifestTest` AC4 |
| 14.10.2, 14.10.4.1 | 15.10.2, 15.10.3.1 | A claim never redacts its own assertions; a redacted actions assertion or hard binding is rejected. Text unchanged. | `HashedUriCheck::redactions()` | covered | measured: `RedactionTest` AC3, AC4, `HardBindingRedactedTest` |
| 14.10.3, 14.10.4.1 | 15.10.3.1 | **New in 2.5 §14.10.3, sharpening 2.4's "considered valid".** A redacted assertion is either removed, or kept with its content replaced by one UUID box of the C2PA Redaction UUID (`CAA98EEE-9D4D-F80E-86AD-4DFFCA263973`) holding only zeros; a validator shall accept both. | removed: skipped. Kept as one UUID box of the Redaction UUID and only zeros: a redaction since step 588 (SPEC-035 amendment 8); any other content fails its hashed URI and is `assertion.notRedacted` | covered (S3, step 588: the zeroed Redaction UUID box accepted; another UUID stays `assertion.notRedacted`, stricter than `c2patool` by decision) | read (here and `c2pa-rs`); not measured: `c2patool`'s builder removes, so a probe has to be built |
| 14.10.4.1 | 15.10.3.1 | Gathered assertions validated like created ones; `outsideManifest`; `assertion.missing`; the hash and its codes; CBOR and JSON validity; `assertion.undeclared`. Text unchanged. | as in the 2.4 reading (six rows) | covered | as in the 2.4 reading |
| 14.10.4.1 | 15.10.3.1 | **Changed.** The contents of a `metadata` field are not validated, *except* that `processStart` after `processEnd` is `assertion.metadata.malformed`. | nothing reads `metadata`; `c2pa-rs` 0.92.1 has neither the check nor the code | covered for the rest; **waits** for the new check (not yet in the list) | read |
| 14.10.4.2 | 15.10.3.2 | Dispatch by label; now also `c2pa.linked-resource-integrity`. | `Verifier::check()` as in the 2.4 reading; no linked-resource-integrity check (next rows) | covered for the 2.4 labels | read |
| 14.10.4.2.1 | 15.10.3.2.1 | `c2pa.cloud-data`: fields, forbidden labels (now `c2pa.hash.segment` too), actions in an update manifest. | `CloudDataCheck` (SPEC-063); its hard-binding list lacks `c2pa.hash.segment`, which a cloud-data assertion may then name | covered; **waits** for the segment label | measured: `CloudDataCheckTest` AC1–AC5 |
| 14.10.4.2.1, 14.10.4.2.2 | 15.10.3.2.1, 15.10.3.2.2 | Retrieved data: label and hash compared. | nothing is retrieved | n/a | read |
| 14.10.4.2.2 | 15.10.3.2.2 | `c2pa.external-reference`: a `url`; `alg` with `hash`; forbidden labels (now `c2pa.cloud-data` and `c2pa.hash.segment` too). | `ExternalReferenceCheck` (SPEC-032); its list holds `c2pa.cloud-data`, not `c2pa.hash.segment` | covered; **waits** for the segment label | measured: `AssertionRulesTest` AC4, AC5 |
| 14.10.4.2.3 | — | **New.** `c2pa.linked-resource-integrity`: only in `created_assertions` (`.notCreated`); `resources` of one of two shapes, each entry with its fields (`.malformed`); a relative `uri` with a `..` segment (`.invalidURI`); the shared `alg` (`algorithm.unsupported`); per entry exactly one terminal code (`.skipped` when nothing is retrieved), none of them rejecting. | not read: the assertion is hashed like any other and its rules are not applied. `c2pa-rs` 0.92.1 does not know it | **waits** (not yet in the list): a file breaking the three rejecting rules is `Valid` here, as in `c2patool` | read |
| 14.10.4.2.4 | 15.10.3.2.3 | An actions assertion: the `actions` field; the opening's place; references for `opened`, `placed`, `removed`, `transcoded`, `repackaged`; `c2pa.redacted`; icons; `relatedAssertions`; `c2pa.watermarked`. Text unchanged where not named below. | `ActionsCheck` (SPEC-033, SPEC-037), `IconReferenceCheck` (SPEC-034) | as in the 2.4 reading: covered (v2 only), partial for `placed`, `removed`, `transcoded`, `repackaged` (P06-7), by design for `c2pa.redacted` without `parameters` and for v1 claims | as in the 2.4 reading |
| 14.10.4.2.4 | — | **New.** `when`, `whenStart`, `whenEnd`: generator times, never compared with a clock; `when` with either of the others, or `whenStart` after `whenEnd`, is `assertion.action.malformed`. | not checked | **waits** (in the list) | read |
| 14.10.4.2.4 | 15.10.3.2.3 | **Changed.** A reference may resolve to a redacted ingredient for `opened`, `placed`, `removed`; `c2pa.deleted` gets the `removed` rule; in a v2 claim an ingredient listed in the other assertion list than the actions is `assertion.action.ingredientLocationMismatch` (informational); a redacted `relatedAssertions` target is `assertion.redacted` (informational). The labels refused as targets are now spelled `c2pa.ingredient*` (2.4: `c2pa.ingredients*`, a typo). | a redacted target is `ingredientMismatch` here (stricter); `c2pa.deleted` not checked; neither informational code is reported. The refused labels are compared by base label `c2pa.ingredient` and `c2pa.actions` (`ActionsCheck`), as 2.5 spells them | **waits** (in the list); covered for the labels | read |
| 14.10.4.3 | 15.10.3.3 | References: a retrieved `hashed_ext_uri`; a `hashed_uri` with no `url` or destination; no `hash` or another hash. Now excepting linked-resource-integrity entries too. | as in the 2.4 reading | as in the 2.4 reading (covered for the parts named there; ingredient thumbnails, action references and `relatedAssertions` not compared, **partial**) | as in the 2.4 reading |
| 14.10.5.1, 14.10.5.2 | 15.10.4.1, 15.10.4.2 | External data: validate first, never retrieve for a rejected claim, failing to retrieve never rejects, retrieved assertions as if embedded, the retrieval procedure (now on the "retrieved representation"). | nothing is retrieved | covered by construction; n/a | read |
| 14.10.5.3 | — | **New.** Retrieval security: schemes, credentials, address policy, redirects, the retrieved representation, resource limits. All *may*. | nothing is retrieved; the revocation source a caller injects (ADR-0007) is the caller's to secure | n/a | read |
| 14.11.3.2 | 15.11.3.2 | An ingredient: `relationship` present and one of three; `activeManifest` not beside `digitalSourceType`. Text unchanged. | `IngredientAssertion::fromAssertion()` | covered | measured: `IngredientAssertionTest` AC2 |
| 14.11.3.2 | — | **New.** An ingredient's own `relatedAssertions`: a non-empty array of hashed URIs within the same manifest, not to an ingredient or actions assertion, to a label ending `.ingredient`, else `assertion.ingredient.malformed`; a redacted target is `assertion.redacted`. | not checked; `c2pa-rs` 0.92.1 reads `relatedAssertions` only in actions | **waits** (in the list) | read |
| 14.11.3.3 | 15.11.3.3 | Recursive validation, `claim.missing`, skipped references, the walk, the two hash methods, `assertion.ingredient.malformed` for a v3 without results, manifests outside the list ignored. Text unchanged. | `ManifestGraph`, `IngredientManifestCheck` | as in the 2.4 reading: covered | as in the 2.4 reading |
| 14.11.3.3 | 15.11.3.3 | **Changed.** 2.4: no manifest reference is `ingredient.unknownProvenance` unless `inputTo`. 2.5 drops the sentence; the code stays in Appendix D. | still issued, informational (`ManifestGraph::descend()`) | covered (an informational code 2.5 still defines; step 585) | measured: `IngredientAssertionTest` AC4 |
| 14.11.3.3 | 15.11.3.3 | **Changed.** 2.4: merge `validationResults`, returning recorded entries not reproduced and new ones not recorded. 2.5: return each status code in an ingredient's `validationResults` as part of the results. | `IngredientManifestCheck::acknowledge()` (SPEC-070): a reproduced, recorded failure is reported as informational under the ingredient; recorded entries not reproduced are not added | **partial** (unchanged, P06-11: no verdict depends on it) | measured: `AcknowledgedIngredientTest`, `AcknowledgementScopeTest` |
| 14.11.3.3.1 | 15.11.3.3.1 | The claim-signature method: `claimSignature` present and matching, the ingredient's signature, time stamp and revocation, `assertion.notRedacted`, the other assertions, no `activeManifest` mismatch code. **New:** a note that redaction under a deprecated ingredient assertion (`c2pa.ingredient`, `.v2`) fails, since only v3 has `claimSignature`. | `IngredientManifestCheck::claimSignature()`, `manifest()`; `HashedUriCheck::notRedacted()`. A v1 or v2 ingredient keeps the box hash, which a redaction breaks: the note's outcome | covered | as in the 2.4 reading; `RedactionTest` |
| 14.12 | 15.12 | The binding of the active standard manifest, or of the first standard manifest up the `parentOf` chain. **Changed:** "no hard binding *in `created_assertions`*" is `claim.hardBindings.missing`. | `Verifier::bindingOf()`; a binding only in `gathered_assertions` is `claim.hardBindings.missing` (SPEC-013 amendment 13, from 2.4 §10.2.2) | covered | measured: `UpdateManifestTest`, `VerifierTest` AC15 |
| 14.12 | 15.12 | Parts of a multi-part asset may be validated separately. | not read | by design (`PRED-CONT-001`) | read |
| 14.12.1.3.1 | 15.12.1.3 | Text: the wrapper matching the exclusions, its removal, the hash. **Changed:** a decoded wrapper may be longer than `manifestLength` + 13; the rest is padding, ignored, and the wrapper's range includes it. The "two wrappers" sentence and its code moved to §14.5 (no manifests). | `PlainTextManifestStoreExtractor`: the padding is not judged, only counted against a limit (SPEC-060 AC12); two valid wrappers: no manifest (step 592) | covered (two wrappers: step 592) | measured: `PlainTextTest` AC9, AC12, AC14 |
| 14.12.1.3.1 | 15.12.1.3 | Normalise to NFC before hashing. Text unchanged. | raw bytes, as the oracle | by design (SPEC-060 open question 5) | measured: `PlainTextTest` AC14 |
| 14.12.1.3.2 | 15.12.1.3 | **Changed.** `manifest.text.corruptedWrapper` and `.multipleWrappers` are gone. | `corruptedWrapper` only for a store that does not match its length field inside the one valid wrapper; `multipleWrappers` not emitted (SPEC-060 amendment 4) | **by design** (step 592: `multipleWrappers` no longer emitted; `corruptedWrapper` kept for a store fault inside the one valid wrapper, Maurice's decision, step 591) | measured: `PlainTextTest` AC5 |
| 14.12.1.3.3 | 15.12.1.3 | **Changed.** A partly copied text: 2.4 rejected it, 2.5 treats a truncated or absent wrapper as no manifests, and a validator *may* say it looks like a fragment. | a truncated wrapper is ignored, so no manifest (SPEC-060 amendment 4, step 592); an absent one no manifest | covered (step 592) | measured: `PlainTextTest` AC3, AC5 |
| 14.12.1.4, 14.12.1.5, 14.12.1.6 | — | **New.** Structured text, ONNX and SafeTensors data hashes. | none of these formats is read | n/a | — |
| 14.12.2 | 15.12.2 | BMFF: rendered content, streaming, progressive download, update purpose, `exclusions`, other exclusions, `pad`, the algorithm, subsets, the multi-asset fallback. Text unchanged where not named below. | `BmffHashCheck`, `FragmentedVerifier` | as in the 2.4 reading | as in the 2.4 reading |
| 14.12.2 | — | **New.** A fragmented asset whose BMFF hash holds both `hash` and `merkle`: `assertion.bmffHash.malformed`. | an assertion with both is refused outright (SPEC-080, step 448), as `assertion.bmffHash.mismatch` (`BmffHashCheck`) | **partial** (the same verdict, another code; corrected in step 583) | measured: `MdatMerkleTest` |
| 14.12.3, 14.12.3.1, 14.12.3.2 | 15.12.3, 15.12.3.1, 15.12.3.2 | General box hash; JPEG 1; JPEG-XL. Text only. | `BoxHashCheck` (SPEC-090); JPEG-XL not read | as in the 2.4 reading | as in the 2.4 reading |
| 14.12.4 | 15.12.4 | **Changed.** The multi-asset hash is tried after the hard binding of the *standard manifest* fails, and only if it is in `created_assertions`. | `Hash\MultiAssetHashCheck` (SPEC-094, step 613): after the standard manifest's hard binding mismatches, and only a list in `created_assertions` | covered (SPEC-094) | measured: `MultiAssetHashTest` AC8 |
| 14.12.5.2, 14.12.5.3 | 15.12.5.2 | ZIP central directory; **new:** WARC collection hashes. | neither format is read | n/a | — |
| 14.12.6 | — | **New.** The segment hash of append-only text: fields, the sentinel's offset, the hash, coverage of the file, the chain of checkpoints. | append-only text is not read | n/a | — |

### Candidates (§14.10 to §14.12)

- **S3 — a redacted assertion kept as a zeroed Redaction UUID box.** 2.5
  §14.10.3 defines the form and says a validator shall accept it;
  `c2pa-rs` 0.92.1 does. Here the box is hashed and fails its hashed URI,
  so the file is `Invalid`. Stricter, not more lenient. Before 2.5 this
  was P06-9, recorded as "no verdict depends on it" because no CBOR
  decoder would read zero bytes; 2.5 now says the box is a UUID box, not
  CBOR, and `c2pa-rs` reads it, so a verdict does depend on it. To be
  measured with a probe built for it, then decided.

**More lenient than 2.5, equal to `c2patool`.** The rows marked *waits*
are rules `c2pa-rs` 0.92.1 does not apply: a file that breaks one of them
is `Valid` here and in `c2patool`. Four were not yet in `docs/milestones.md`'s
list and are added in step 585: the segment hash as a hard binding and as a
forbidden label, `claim.actions.missing` as a code, the `processStart`
check, and linked resource integrity. None of them lets a changed byte of
the asset, a changed assertion or a broken signature pass: each is a rule
about what a manifest may say.

## §16 — Standard assertions (step 583)

2.4 §18 is 2.5 §16, regrouped under new headings (content binding,
provenance and workflow, ingredient, content description, trust and
validation adjuncts, policy and disclosure, supporting structures). 132 of
its 201 sections differ from 2.4; 98 rows of the 2.4 reading were read
again against them. Most of the differences are the regrouping, CDDL laid
out with its comments on separate lines, and rules for writers. Only the
rows where 2.5 changed what a validator meets, or where the verdict moved,
are spelled out; the rest keep their 2.4 verdict and evidence, with the new
section number.

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 16.1, 16.9 | 18.1, 18.2, 18.3 | Labels and versions; no Codestream content type; deterministic CBOR; regions of interest; assertion metadata. (2.5 adds a "process time" pair, `processStart`/`processEnd`, read in step 582.) | as in the 2.4 reading | as in the 2.4 reading: n/a, by design | as in the 2.4 reading |
| 16.2 | 18.4 | The table of standard labels, now with `c2pa.hash.segment` and `c2pa.linked-resource-integrity`. | the hash labels as in the 2.4 reading; the two new ones are step 582's *waits* | covered for the 2.4 labels; waits for the two new ones | as in the 2.4 reading |
| 16.3.1, 16.3.2, 16.3.3 | 18.5, 18.6, 18.7 | The data, BMFF and box hashes: not in an external reference or cloud data; `start`/`length`; `pad`; the BMFF rules for `alg`, exclusions, subsets, offsets, paths, filters; the general box hash. | as in the 2.4 reading | as in the 2.4 reading (covered; by design for `pad` and the BMFF filters; **partial** for the box hash outside JPEG) | as in the 2.4 reading |
| 16.3.1.6 | — | **New.** Special considerations for RIFF data hashes. | `RiffManifestStoreExtractor` and `DataHashCheck` (SPEC-055, SPEC-058): read in step 584 with Appendix A, which holds the RIFF embedding | covered by construction (read in step 584) | read |
| 16.3.2.2 | 18.6.2 | **New wording.** A non-fragmented MP4 carries `hash`, `merkle`, or both; a fragmented one validated by a Merkle tree carries `merkle` and no `hash`; live segments carry `hash` and no `merkle`. | non-fragmented with both: `hash` first, then the tree over the `mdat` (SPEC-080); fragmented with both: refused as `assertion.bmffHash.mismatch` (`BmffHashCheck`), where 2.5 §14.12.2 names `assertion.bmffHash.malformed`; live segments are not read | covered; **partial** for the fragmented case's code (the same verdict; step 582's row, corrected here) | measured: `MdatMerkleTest` AC1, AC3, AC5 |
| 16.3.2.3, 16.3.2.6 | 18.6.3, 18.6.6 | `initHash` for fragmented MP4 only; chunk validation; several init segments; `uniqueId`/`localId`; block sizes. | as in the 2.4 reading | as in the 2.4 reading | as in the 2.4 reading |
| 16.3.4 | 18.8 | **Changed.** The collection hash's `uri` is a relative URI except in container formats whose members have an absolute URI of their own (WARC). | refused by name | n/a (refused) | read |
| 16.3.5 | 18.9 | The multi-asset hash. | `Hash\MultiAssetHashCheck` (SPEC-094, step 613) | covered (SPEC-094) | measured: `MultiAssetHashTest` |
| 16.3.6 | — | **New.** The segment hash assertion (`c2pa.hash.segment`) for append-only text: `version` 1, `sentinelLength`, `predecessorSentinel`. | append-only text is not read; the label is step 582's *waits* | n/a | — |
| 16.3.7 | 18.10 | Soft binding: label, `alg`, `blocks`, `pad`; the algorithm list; the resolution API. | as in the 2.4 reading | as in the 2.4 reading: by design, n/a | as in the 2.4 reading |
| 16.4.1 | 18.15 | The actions assertion: label, names, `allActionsIncluded` (2.5: the generator *shall* set it; consumers may read its absence as "more actions"), `when` (2.5: also `whenStart`/`whenEnd`, step 582), `digitalSourceType`, parameters, the references of `opened`, `placed`, `removed`, `transcoded`, `repackaged`, `translated`, `redacted`, `relatedAssertions`, templates (2.5: `templateParameters` deprecated in favour of `parameters`), the v1 rules. **New:** unique identifiers for actions (§16.4.1.4.6), "removing previous ingredients" (§16.4.1.11) and the relationship between actions and ingredients (§16.4.1.12), the validator side of which is §14.10.4.2.4 (step 582). | as in the 2.4 reading; templates are not merged (nothing is displayed) | as in the 2.4 reading; n/a for the consumer rules | as in the 2.4 reading |
| 16.4.2 | 18.24 | The external reference: label, placement, `label`, `location`, `size`, nothing fetched, process evidence. | `ExternalReferenceCheck` (SPEC-032) | as in the 2.4 reading | as in the 2.4 reading |
| 16.4.3 | — | **New.** Linked resource integrity: relative URIs resolved against the asset's own location, never a working directory; `allURIsIncluded`; retrieval optional. | not read (step 582: *waits*) | n/a beyond step 582's row | — |
| 16.4.4, 16.4.5 | 18.20, 18.27 | Asset reference; repository receipt. | as in the 2.4 reading | by design | as in the 2.4 reading |
| 16.5 | 18.16 | The ingredient assertion: `relationship`; the matching action; `dc:title`, `dc:format`; `data`, thumbnails; `activeManifest`, `claimSignature`; `digitalSourceType`; recorded results; metadata. 2.5 adds `relatedAssertions` (§16.5.11; the validator side is §14.11.3.2, step 582). | as in the 2.4 reading | as in the 2.4 reading | as in the 2.4 reading |
| 16.5.13.4.3 | 18.16.12.4 | **Changed.** 2.4: a v3 ingredient without `activeManifest` carries no `validationResults`. 2.5: it may, for instance to record `manifest.inaccessible` for a remote manifest that could not be retrieved. | `IngredientAssertion::fromAssertion()` never refused results without a manifest; it requires them only beside an `activeManifest` | covered (the 2.4 *by design* is now the 2.5 rule) | read |
| 16.5.13.4.3 | 18.16.12.4 | **Changed.** `trustListURI` became `trustListUri`, deprecated, beside a new `trustListUris` array naming only the lists that held a matching anchor. | a rule for writers; recorded results are compared by code and url only | n/a (writer; informational) | read |
| 16.6 | 18.11, 18.13, 18.14, 18.17, 18.21, 18.22, 18.23 | Thumbnail, alternative content representation, asset type, font information, depth map, cloud data, metadata. | as in the 2.4 reading (SPEC-063, SPEC-065) | as in the 2.4 reading | as in the 2.4 reading |
| 16.7.1, 16.7.2 | 18.19, 18.18 | Certificate status; time stamps. | as in the 2.4 reading (SPEC-066, SPEC-064) | as in the 2.4 reading | as in the 2.4 reading |
| 16.7.3 | 18.25 | Session keys. | step 578: an assertion of live media | n/a (gap #8 belongs with live video) | read |
| 16.8 | 18.26, 18.28, 18.29 | Environmental sustainability; AI disclosure (the CDDL keys now quoted). | as in the 2.4 reading | by design, n/a | as in the 2.4 reading |

### Candidates (§16)

None. One row of step 582 was corrected here: a fragmented BMFF hash with
both `hash` and `merkle` is refused as `assertion.bmffHash.mismatch`, not
under 2.5's `assertion.bmffHash.malformed`. The verdict is the same; the
row now says *partial (the code)*.

## Appendix A, chapters 5 to 11, §15 and the rest (step 584)

The last 119 rows of the 2.4 reading: Appendix A (embedding, 42 rows), 2.4
§5 to §11 (now §5, §8, §9, §10 and a rewritten §11, 72 rows), the
deprecation appendix (2.4 Appendix C, now Appendix E, with the deprecated
constructs gathered in a new Appendix H) and three rows of the 2.4
reading's own measurement tables, which are no rules of the specification
and do not change. 55 of 70 sections in the chapters and 113 of 137 in
Appendix A differ from 2.4; most of it is renumbering, "time-stamp"
becoming "time stamp", RFC 8152 becoming RFC 9052, CDDL relaid, and §11
rewritten around one table of the C2PA JUMBF boxes. The rows below are
those where 2.5 changed what a validator meets; every other row keeps its
2.4 verdict and evidence.

| 2.5 § | 2.4 § | rule (paraphrased) | where | verdict | how known |
|---|---|---|---|---|---|
| 5, 8, 9, 10 | 5, 6, 8, 10 | Compatibility, labels, versioning, the assertion store, redaction, time, identifiers, URIs, the claim, time stamps, multiple-step processing. | as in the 2.4 reading | as in the 2.4 reading | as in the 2.4 reading |
| 8.2.1 | 6.2.1 | **New.** Top-level namespaces listed in a C2PA namespace registry, beside `c2pa` and entity namespaces. | label syntax is a rule for writers | n/a (generator) | read |
| 8.8 | 6.8 | **Changed.** Redaction is removal or the *Redacted Assertion Representation*; the validator side moved to §14.10.3. | see step 582 | covered (S3, step 588) | read |
| 8.9 | 6.9 | **New.** Time values are absolute, `lowerBound` or `upperBound`; a trusted time stamp does not replace them. | the validator side (`whenStart`/`whenEnd`, process times) is step 582's *waits* | n/a beyond step 582's rows | read |
| 9.4.1, 9.4.2.1 | 8.4.1, 8.4.2.1 | **New.** A JUMBF URI may end in `&cbor=` and a JSON Pointer, to name one action (§16.4.1.4.6); the URI grammar admits `&` and `=`. The extension is for that use only. | `Manifest::resolve()` follows box labels; a hashed URI with `&cbor=` names no box and is reported as unresolved (`HashedUriCheck`) | n/a (an identifier, not a reference a validator follows); fail-closed if one appears in a hashed URI | read |
| 10.2.1 | 10.2.1 | The v1 claim schema is now marked deprecated. | read as before | covered | as in the 2.4 reading |
| 11.2, 11.5 | 11.1.4.2, 11.2.1 | The store, the manifests and their boxes, now in one table: exactly one assertion store, claim and claim signature per manifest; `c2md` accepted. | as in the 2.4 reading | covered | as in the 2.4 reading |
| 11.3.2 | 11.2.2 | A standard manifest has exactly one hard binding (the list of labels moved to §16.3). | as in the 2.4 reading | **partial**, as in the 2.4 reading | as in the 2.4 reading |
| 11.3.3 | 11.2.3 | **Changed.** An update manifest's one ingredient is `c2pa.ingredient.v3`; 2.4 also allowed a v1 or v2 ingredient with `c2pa_manifest`. The list of forbidden bindings names `c2pa.hash.segment` and drops `c2pa.hash.bmff.v2`, which §14.10.1.3 still lists. | `UpdateManifestCheck::rules()` counts ingredients and their relationship, not their version, and refuses every `c2pa.hash.*` label | covered for the bindings; **by design** for the version (§14.10.1.3 lists no version check, and a validator checks no more than it lists) | read |
| 11.5.2 | 11.2.4 | **New wording.** A compressed manifest is hashed as stored, over the `brob` box, not decompressed. | `c2cm` is refused | by design: fail closed, as in the 2.4 reading | read |
| 11.5.3.1, 11.5.3.4 | 11.1.2 | Unknown boxes are skipped; **new:** they must meet the toggle and label rules. | `JumbfParser::description()` applies the toggle and label rules to every description box, known or not | covered | measured: `JumbfParserTest` AC12, AC18 |
| A.3.1 | A.3.1 | **New.** Exif compressed files use APP11 as JPEG does; a CIPA Multi-Picture file carries the store in the first image. | `JpegManifestStoreExtractor` reads the first image's segments | covered (the first image is the one read) | read |
| A.3.2 | A.3.2 | **Changed.** `caBX` *shall* precede `IDAT` (2.4: recommended). | a `caBX` after `IDAT` is read; the hash binds the chunk where it is | **by design** (§14 lists no check of the position; no verdict on the content depends on it) | measured: `PngManifestStoreExtractorTest` AC8, AC9 |
| A.3.4, A.3.6, A.3.13 to A.3.16 | — | **New formats.** TTML, MIDI, `.facti`/`.facta`/`.factv`, Parquet, ONNX, SafeTensors; Ogg Vorbis now has an embedding. | not read | n/a (not supported: no verdict) | read |
| A.3.9, 16.3.1.6 | A.3.7 | RIFF as before; **new:** a writer should exclude the RIFF size field so that an update manifest can grow the store. | `DataHashCheck` takes any exclusion that meets the cover rule | covered by construction | read |
| A.3.17 | A.9.2 | **New.** Append-only text: checkpoints on sentinel lines, each with a segment hash and a `parentOf` link to the one before. | not read; the segment hash is step 582's *waits* | n/a | read |
| A.5.1.2, A.5.2 | A.5.1.2, A.5.3 | **Changed.** The BMFF box is now named `ContentProvenanceBox`. Its place: after `ftyp`, and before the first `mdat` or `moov` *or adjacent to `moov`* (looser than 2.4); an `update` box is the last top-level box. | position and FullBox fields not checked; `original` and `update` refused; padding after the store refused | as in the 2.4 reading: P10-2 (documentation only), P10-3 and P10-4 (stricter than `c2patool`, fail-closed) | read |
| A.5.5 | A.5.6 | **Changed.** `ftyp` should not be excluded (2.4: shall be). | the verifier hashes what the exclusions say and requires no `ftyp` exclusion | n/a (generator) | read |
| A.8.2, A.8.5 | A.8.2 | **New.** The text wrapper may end in padding bytes, ignored on decoding, so that its length is fixed in advance. | `PlainTextManifestStoreExtractor` reads the declared store and counts the padding without judging it | covered | measured: `PlainTextTest` AC9 ("three more padding selectors"), AC15 |
| A.8.4.1, A.8.4.2 | A.8.4.1 | **Changed.** More than one valid wrapper: treat as no manifest; a candidate that does not decode is ignored. | see S4 | covered (S4, step 592) | read |
| A.7.1.4 | A.7.1.4 | **New.** HTML: several matching elements mean no manifest. | HTML is not read | n/a | read |
| E.1, H | C.1, 7 | The status table. Moved in 2.5: `c2pa.hash.segment` defined; `templateParameters`, the string label `"x5chain"`, `trustListUri` and the action `c2pa.removed` deprecated. Appendix H keeps their history; validators shall still accept `"x5chain"` and should accept `c2pa.removed`, with its validation rule unchanged. | `"x5chain"` accepted (`CoseSign1::findChain()`); `c2pa.removed` as in the 2.4 reading | covered; `c2pa.removed` by design as in the 2.4 reading | measured: the status table parsed from both pages, column 2.4 against 2.5 |
| 15 | 19 | Live media. | not read: issue #8, step 578 | n/a (belongs with live video) | read |

### Candidates (step 584)

None. Two rules became stricter for writers without a matching check in
§14: `caBX` before `IDAT`, and a v3 ingredient in an update manifest. A
file that breaks either is read here as before. Neither lets a changed
byte, assertion or signature pass. Both go into step 585's list of rules
2.5 states and this verifier does not check, beside the *waits* rows.

## What 2.5 dropped, the tally, and the four decisions (step 585)

### Rules 2.4 had and 2.5 dropped

80 normative sentences of 2.4 have no identical sentence in 2.5. Each was
matched to its nearest 2.5 sentence (text similarity over the whole page);
read one by one, almost all moved (the JUMBF box rules into §11.5's table,
`c2pa.removed` into Appendix H.5) or were reworded without changing what a
validator does. These are the ones that are gone, or changed in what they
ask of a validator:

| 2.4 § | the rule that went | here | effect |
|---|---|---|---|
| 13.2.1 | Any of the three curves shall be accepted under any ECDSA algorithm. | a crossed pairing refused since step 422; 2.5 §12.3.1 now permits that | none: the verifier already did what 2.5 allows (step 580) |
| 15.9.1 | Check `revocationReason` to tell `removeFromCRL` from a revocation. | still checked; RFC 5280 says the same | none (step 581) |
| 15.10.3.2 | Every `hashed_ext_uri` is validated. 2.5: only one the validator chooses to retrieve. | nothing is fetched | none (step 582) |
| 15.12.1.3 | A corrupted wrapper, more than one wrapper, or a partly copied text is rejected, with `manifest.text.corruptedWrapper` or `.multipleWrappers`. 2.5: treated as no manifests. | a candidate that does not decode is ignored, and none or two valid wrappers give no manifest, since step 592 (SPEC-060 amendment 4); `corruptedWrapper` kept for a store fault inside the one valid wrapper | covered (S4, step 592) |
| 11.2.3 | An update manifest may name a v1 or v2 ingredient. 2.5: v3 only. | any version is read | none for content: a rule for writers with no check in §14 (step 584) |
| A.3.2 | `caBX` before `IDAT` only recommended. 2.5: *shall*. | read anywhere | none for content (step 584) |
| A.5.3 | An `update` store holds only update manifests. | `update` refused | none (P10-3) |
| 18.8.3 | A collection member's `uri` is relative. 2.5: absolute allowed in WARC-like containers. | collection hash refused | none |
| A.7.1, A.9 | `manifest.html.multipleManifests`, `manifest.structuredText.*`. 2.5: no manifests. | HTML and structured text not read | none |
| 17 | The harms-modelling text. | — | none |

No dropped rule makes this verifier more lenient than 2.5. Where it is now
stricter than 2.5 asks, it is S4, or a rule for writers (`caBX` position,
the ingredient version in an update manifest) that §14 does not check and
that this verifier, like every validator, reads as before.

### Rules 2.5 adds that wait for `c2pa-rs`

The four rows of step 582 marked *waits* and not yet listed are added to
`docs/milestones.md`, *C2PA 2.5: what waits for `c2pa-rs`*: the segment
hash as a hard binding and as a forbidden label, `claim.actions.missing`,
the `processStart`/`processEnd` check, and `c2pa.linked-resource-integrity`.
With them the list holds every 2.5 rule that `c2pa-rs` 0.92.1 does not
apply and this verifier therefore does not apply either. None of them
lets a changed byte, a changed assertion or a broken signature pass.

### The tally

Measured: the verdict column of every table in this document, counted by
its first keyword. Rows here are table rows; after step 579 related 2.4
rows were grouped where 2.5 changed nothing between them, so the count is
of rows as written, not of the 566 rows of the 2.4 reading.

| verdict | rows |
|---|---|
| covered | 168 |
| as in the 2.4 reading (grouped rows whose verdicts differ among themselves) | 11 |
| partial | 25 |
| waits for `c2pa-rs` (6 of them covered otherwise) | 9 |
| by design | 34 |
| n/a | 59 |
| gap, unchanged (issues #7 and #8) | 2 |
| candidate or pointing at one (S1 to S4) | 6 |
| **total** | **314** |

**No row gives a wrong `Valid` or `Trusted` under 2.5.** Every difference
from 2.5 is one of three kinds: a rule that waits for `c2pa-rs` (the
verdict equals `c2patool`'s), a writer's rule with no check in §14, or a
place where this verifier is stricter (S1 to S4).

### The four decisions

Advice from the reading; S3 and S4 measured in step 586; decided by
Maurice on 2026-12-05 as advised. S2, S3 and the text part of S4 each
become a spec amendment of their own, explained first, with tests seen
red: S3 was built in step 588, S2 in step 590, the text part of S4 in
step 592.

| | what | this verifier | 2.5 and `c2patool` | decision |
|---|---|---|---|---|
| S1 | the certificate profile above the signer | applied to every certificate | 2.5: the signer only; `c2patool` trusts an RSA-1024 intermediate | **keep**: stricter, for keys that are weak anywhere in the chain; by design |
| S2 | label 33 protected beside an unprotected `"x5chain"` | refused as two credentials | 2.5 and `c2patool` 0.29.0 use label 33 (`Trusted`) | **follow 2.5** for this case only; the reverse (`"x5chain"` protected, 33 unprotected) stays refused. **Built in step 590** (SPEC-047 amendment 3), in form (b): the same chain only; a different chain stays refused (`c2patool`: `Trusted`) |
| S3 | a redacted assertion kept as a zeroed Redaction UUID box | `Invalid` (measured below) | 2.5 shall accept; `c2patool` 0.29.0 `Trusted` (measured below) | **follow 2.5**: accept one UUID content box holding the Redaction UUID and only zeros; any other content stays `assertion.notRedacted`. **Built in step 588** (SPEC-035 amendment 8) |
| S4 | several stores in a container | `Invalid` (`general.error`) | 2.5: no manifests; `c2patool` 0.29.0 refuses or reads one store and fails its hash (measured below) | **keep**: the same verdict as `c2patool` |
| S4 | two text wrappers, or a wrapper that does not decode | `Invalid` (`manifest.text.multipleWrappers`, `.corruptedWrapper`) | 2.5: no manifests; `c2patool` 0.28.1 (text build) "No claim found" (measured below) | **follow 2.5**: no manifests. A length field one byte too long stays `Invalid` (`c2patool`: `Valid`). **Built in step 592** (SPEC-060 amendment 4); a store fault inside the one valid wrapper keeps `manifest.text.corruptedWrapper` |

### The measurements behind S3 and S4 (step 586)

**S3.** A probe built from `tests/Fixtures/redactions/redacted-with-action.png`
(a child that redacts its parent's `com.example.secret`, the box removed):
an 80-byte assertion superbox planted at the redacted label in the
parent's assertion store, typed `uuid`, holding one UUID content box with
the Redaction UUID and four zero bytes, the shape `c2pa-rs`'s own test
plants (`store.rs`, "a validly zeroed box left in the redacted slot").
The store keeps its length: the child's COSE `pad` (unprotected, not
signed) shrinks by the same 80 bytes, so no hash and no signature
changes. A control plants the same box with its last byte 1. Both tools
with `probe-root.settings.json`:

| file | `c2patool` 0.29.0 | here |
|---|---|---|
| the fixture (box removed) | `Trusted` | `Trusted` |
| the zeroed Redaction UUID box | `Trusted` | `Invalid`: in the ingredient, `assertion.hashedURI.mismatch` and `assertion.notRedacted` |
| the same box, one byte not zero | `Invalid`, `assertion.notRedacted` | `Invalid`, the same two codes in the ingredient |

Here the box is hashed although it is declared redacted, and the
sixteen bytes of the UUID count as content. The control shows the probe
is sound: `c2patool` tells the two boxes apart.

**S4, containers.** The two-store fixtures already in the repository:

| file | `c2patool` 0.29.0 | here |
|---|---|---|
| `png/two-cabx.png`, `isobmff/two-c2pa-boxes.mp4` | error: more than one manifest store detected | `Invalid`, `general.error` |
| `wav/two-c2pa.wav`, `webp/two-c2pa.webp`, `avi/two-c2pa.avi`, `gif/two-c2pa.gif`, `mp3/two-geob.mp3` | `Invalid`, `assertion.dataHash.mismatch` (one store read) | `Invalid`, `general.error` |

Neither tool reports "no manifests"; for a file with none, `c2patool`
says "No claim found" (`fixture-unsigned.png`).

**S4, text.** The text fixtures, with the text-enabled `c2patool` 0.28.1:
`two-wrappers.txt`, `cut-in-store.txt`, `version-2.txt`,
`magic-other.txt` and `letter-in-run.txt` give "No claim found", as an
unsigned text does; here all are `Invalid`. `bad-then-good.txt` is
`Invalid` in both (`c2patool`: `assertion.dataHash.mismatch`; here
`manifest.text.corruptedWrapper`). `length-too-long.txt` is `Valid` in
`c2patool` (it reads the store and ignores the extra byte) and `Invalid`
here; 2.5 A.8.4.2 would ignore a wrapper that does not decode, so no
manifests. These agree with the measurements recorded in
`tests/Fixtures/text/README.md`.

### After the decisions (step 593)

Steps 588, 590 and 592 built S3, S2 and the text part of S4; S1 and the
container part of S4 were kept by decision. The verdict columns of the
rows they touch were brought up to date in step 593, and the tally of
step 585 recounted for those rows only (by first keyword, as before):

| verdict | rows in step 585 | rows now | moved |
|---|---|---|---|
| covered | 168 | 174 | §13.2/§13.5 (S2); §14.10.3 and §8.8 (S3); §14.12.1.3.3, A.8.4 and the dropped 2.4 §15.12.1.3 rule (S4, text) |
| as in the 2.4 reading | 11 | 11 | |
| partial | 25 | 23 | §14.12.1.3.2 to by design, §14.12.1.3.3 to covered |
| waits for `c2pa-rs` | 9 | 9 | |
| by design | 34 | 36 | §14.5.1 (S4, containers kept), §14.12.1.3.2 (the code kept) |
| n/a | 59 | 59 | |
| gap, unchanged (issues #7 and #8) | 2 | 2 | |
| candidate or pointing at one | 6 | 0 | |
| **total** | **314** | **314** | |

The §13.5.1.1 row of S1 began with "covered" (for the signer) and is
counted there before and after; its note now says *by design* above the
signer.

**Step 613 (SPEC-094)** built the multi-asset hash: five rows moved to
covered (§12.2.2.8, §14.12.1.1, §14.12.4, §16.3.5, A.2). The tables above
are as counted in steps 585 and 593.

No candidate is left. What remains different from 2.5 is the rules that
wait for `c2pa-rs` (`docs/milestones.md`), the partial rows, and the
places this verifier is stricter by decision: the certificate profile
above the signer (S1), a different chain under the two labels (S2),
another UUID in a redacted placeholder (S3), several stores in a
container and a text store that does not match its length field (S4).

`docs/conformance.md` and the README need no change for this reading: the
conformance table is about the 2.4 predicates, and the README names the
2.5 items already built (ML-DSA, the certificate profile).

