# Step 687: explanations without control characters

**Date:** 2026-12-29. **Spec:** SPEC-095 amendment 35. **Found by:** the
second review after step 681 (T1).

The identity checks explain themselves with what the file carries: a
certificate's common name, a DID, a URL. Step 680 cleaned the URLs of the
envelope check, but a common name was still quoted raw. The reviewer put
terminal escapes (`ESC ] 0 ; … BEL`, `ESC [ 2 J`) in the leaf's name of
`x509-es256.png`, at the same length: they reached the explanations of
`cawg.x509.signature.outside_validity` and others, and from there any
caller that prints them. The command line escapes them already (SPEC-043),
and JSON writes them as `\u001b`, so only a caller's own printing was at
risk. The README's `identities()` example was such a caller.

## The fix

- Every status of the identity checks has the control characters C0, DEL
  and C1, and the bidirectional overrides, of its explanation replaced by
  `?`: the set the command line escapes.
- The report's data stays as the file holds it: `IdentityReport::$commonName`
  still carries the escapes, so a caller sees what is there.
- The README example now escapes the names before it prints them.

The C2PA checks' own explanations are unchanged; SPEC-043 leaves their
escaping to whoever prints them.

## Measured

- Red first: the new test failed on the old code (the escapes in the
  explanations).
- The README example, run on the same file, prints `?]0;pw??[2J`.
- The corpus before and after: 3,924 and 2,616 runs a side; nothing moves.
