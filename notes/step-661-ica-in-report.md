# Step 661: an identity claims aggregation credential in the JSON report

**Date:** 2026-12-28. **Spec:** SPEC-097 approved; amendment 1; AC1, AC3,
AC4 for the identity claims aggregation credential.

## What this step does

The JSON report (`toArray()`, `toJson()`, the CLI) rendered a CAWG identity
assertion like any CBOR: `signer_payload` and the `signature` bytes in
base64. Now, for `sig_type` `cawg.identity_claims_aggregation`, the
assertion's `data` is the verifiable credential itself: the JSON object of
the COSE_Sign1's attached payload, exactly as its issuer signed it. That
covers the `@context`, `type`, `issuer`, `validFrom` and `credentialSubject`
with `verifiedIdentities` and `c2paAsset`, in their own order, with every
member kept.

- A credential that fails its checks is shown as well. Its failure sits in
  the status codes beside it, so the content says nothing about validity.
- What cannot be read keeps the old rendering, and nothing is invented:
  another `sig_type`, an envelope that does not parse, a signature that is
  not a COSE_Sign1, a detached payload, a payload that is not one JSON
  object, or one over `MAX_CREDENTIAL_BYTES` or `MAX_DEPTH`.
  `IcaCredentialCheck::shownCredential()` does this reading, inside the
  same bounds as the checks.
- Every identity assertion of every listed manifest is shown, including an
  instance label (`cawg.identity__1`) and one in an ingredient's manifest.

## As signed, not as `c2patool` shows it (amendment 1)

SPEC-097 assumed that `c2patool` shows the credential as signed. Measured,
it does not. `c2pa-rs` 0.92.1 parses the credential into its own types
(`IdentityClaimsAggregationVc` in `ica_credential.rs`) and writes those out
again:

- the first `credentialSubject`'s members are lifted beside the others;
- keys are sorted, and hashes become arrays of byte values;
- members its types do not know are left out.

Where that parse fails, `c2patool` shows the raw bytes. That happens with
`ica-es256.jpg`, an ES256 credential that is valid here.

Maurice chose to show the credential as signed. That is the content itself,
not anyone's reading of it; rebuilding `c2pa-rs`'s types would drop what an
issuer adds. The tests compare with `c2patool` on content instead: put in
`c2pa-rs`'s form, ours equals its. Over the run-time ICA files that held in
18 cases. The others differ in members `c2pa-rs` drops, or are files where
one of the two does not show the credential.

## Measured

- Red: the tests were written before the code for the first draft of AC1.
  After amendment 1 they were rewritten against code that already existed,
  so they were made to fail on purpose. Three mutations were caught: no
  rendering (5 tests fail), `c2pa-rs`'s flattened form (3), and the size
  bound dropped (1).
- The JSON report before and after over the corpus (the tree of step 660
  and this one, the same fixtures, clock 2026-12-20T12:00:00Z, no
  settings): 1,294 files. With every identity's `data` blanked, all 1,294
  are byte-identical. The identity `data` changed in 48.
- `composer check`: 2,341 passed, 1 skipped. The contract is unchanged in this step (the
  method `identities()` and its classes come in step 663).
