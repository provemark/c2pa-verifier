# Redacted placeholders (step 588, SPEC-035 amendment 8)

Four files made from `../redactions/redacted-with-action.png` by
`bin/make-redaction-uuid-variants.php`: a child that redacts its parent's
`com.example.secret`, the box removed. Nothing is re-signed and no key is
involved.

For the first three, an assertion box labelled `com.example.secret` is
planted at the end of the parent's assertion store. To pay for it, the
child's COSE `pad` (an unprotected header, outside the signature) shrinks
by the same 80 bytes. The store, the `caBX` chunk and the child's data
hash keep their length. For the fourth, the content of the parent's
`c2pa.thumbnail.claim`, which nothing redacts, is replaced by a placeholder
of the same length.

| file | the box | c2patool 0.29.0 (`--settings ../redactions/probe-root.settings.json`) | here |
|---|---|---|---|
| `zeroed.png` | one `uuid` content box: the C2PA Redaction UUID, four zero bytes (C2PA 2.5 §14.10.3) | `Trusted` | `Trusted` (AC13) |
| `non-zero.png` | the same, the last data byte 1 | `Invalid`, `assertion.notRedacted` | `Invalid`, `assertion.notRedacted` (AC14) |
| `other-uuid.png` | a `uuid` box with another ID (fifteen zero bytes and a 1), four zero bytes | `Trusted` | `Invalid`, `assertion.notRedacted` (AC14; open question 5, the 2.5 letter) |
| `not-redacted.png` | the placeholder in place of a thumbnail nobody redacts | error: required JUMBF box not found | `Invalid`, `assertion.hashedURI.mismatch` (AC15) |

The answers are in `../c2patool/redaction-uuid/`.

```
11e94815dea3c5e590b304436bde459e4b407bc1a01cf85b866140caf13ccc48  zeroed.png
8ada1767f77f775d0ca1c9a2c6684b6270819360646349a3db9c0e46c2ce8099  non-zero.png
9d7d1313a179c4bcb9e42fe2b172d98e98a0d6c09b5299a62702871ddadbffa3  other-uuid.png
a23fd8a0b711681c7d880d58a3b82ce2cebe84cd451f392444757a0716b9dd73  not-redacted.png
```
