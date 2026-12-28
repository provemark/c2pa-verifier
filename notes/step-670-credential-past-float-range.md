# Step 670: a credential no report can encode

**Date:** 2026-12-28. **Spec:** SPEC-097 amendment 4. **Found by:** the CAWG
review after step 666 (finding 3, a crash).

## The fault

Since step 661 the JSON report shows an ICA credential decoded, as signed.
JSON sets no range on numbers (RFC 8259 §6), so `1e400` is valid. PHP
decodes it to `INF`, and `json_encode` refuses `INF`. `toJson()` then
threw, and the CLI ended with exit code 2 on such a file. The reviewer's
probe showed it; the verdict itself was not affected.

## The fix

`IcaCredentialCheck::shownCredential()` returns the decoded credential only
when it encodes again. Otherwise the report shows the assertion as it holds
it: the credential's bytes, as for a credential that does not decode.
`identities()` then names no issuer or verified identities for it. Its state
still comes from the checks.

A CBOR float was already safe: the report writes `Infinity`, `-Infinity`
and `NaN` as text (`ManifestStore`, `CrJsonValue`).

## Measured

- Red first: the new test failed before the fix (the credential was
  returned decoded).
- `composer check`: 2,400 passed, 1 skipped.
