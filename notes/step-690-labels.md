# Step 690: labels and alphanumeric names

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 38. **Found by:** the
second review after step 681 (S2).

CAWG 1.4 defines values for three fields and allows others "subject to the
restrictions described in" §5.3, *Labels*:

- a verified identity's `type` (§8.1.2.5.1: five `cawg.` types);
- its `method` (§8.1.2.5.6: five `cawg.` methods);
- a `role` in the signer payload (§5.1.2: seven `cawg.` roles).

§5.3 gives an ABNF: a namespace (`cawg` or an entity such as `com.litware`)
and at least one more component, separated by `.`; each component a letter
or digit followed by letters, digits, `-` and `_`. A repeated underscore is
reserved for labelling assertions. And every `cawg.` label the version does
not define is reserved for CAWG and "MUST NOT be assigned by any other
entity".

§8.1.2.5 adds: the `username` of a `cawg.social_media` identity and the
`address` of a `cawg.crypto_wallet` one "MUST be the unique alphanumeric
string" that identifies the named actor.

The verifier took any non-empty text for all five. c2pa-rs does the same
(`NonEmptyString`), an absent check.

## Now

- A type, method or role is one CAWG 1.4 defines, or a label by the ABNF
  without `__` and not in the `cawg` namespace (in any case: an ABNF string
  is case-insensitive, RFC 5234 §2.3).
- A bad type, method, username or address makes that verified identity
  invalid: `cawg.ica.verified_identities.invalid`, naming the fault.
- A bad role makes the identity assertion malformed, as the other role
  faults of amendment 12 do. A role of one character, accepted there as
  the CDDL's minimum, is no label and is now refused.

## Two readings, for Maurice

1. *Alphanumeric* is read as ASCII: A–Z, a–z, 0–9. The spec does not
   define it; ASCII is the strictest reading and lets in no characters that
   look like others. `jan_de_vries` and `jürgen` are refused.
2. A component may begin with a digit (`3m.badge`), as the ABNF says. The
   prose next to it names the POSIX variable convention, which begins with
   a letter; the grammar is taken as the rule.

## Measured and read

- §5.3 and §5.1.2 read from the specification's source at its `v1.4` tag.
- Red first: 14 of the 19 new tests failed on the old code.
- `pest --parallel`: 2,464 passed, 1 skipped.
- The corpus before and after: 3,924 runs a side; nothing moves. Every
  type, method and role in it is one CAWG defines, and every username
  (`username`, `testuser23`) and address is alphanumeric.
