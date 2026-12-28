# Step 671: `signer_payload` found in linear time

**Date:** 2026-12-28. **Spec:** SPEC-096 amendment 9. **Found by:** the CAWG
review after step 666 (finding 4, resources).

## The fault

An X.509 identity is checked over the bytes of `signer_payload` exactly as
the assertion holds them (decision 6). `X509IdentityCheck::signerPayloadBytes`
finds those bytes by walking the assertion's CBOR map, one key and one value
at a time. Each step handed the decoder `substr($cbor, $offset)`: a copy of
all the rest. With many small entries before a large one, that is
quadratic. 8,000 pairs before an 8 MB value took about 7 s, and every bound
an assertion has (item count, box size) admits that.

## The fix

`CborDecoder::decodePrefix` takes an optional start offset and returns the
absolute end offset. The walk now decodes in place. What it returns is
unchanged; a second test pins that decoding at an offset ends where
decoding the rest alone does.

## Measured

- The probe (8,000 pairs, then `signer_payload`, then an 8 MB byte string):
  7.2 s before, 0.014 s after.
- Red first: the timing test failed on the old code (7.37 s against a
  bound of 1 s).
- `composer check`: 2,402 passed, 1 skipped.
