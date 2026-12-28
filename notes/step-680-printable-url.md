# Step 680: a URL from the file shown printable

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 31. **Found by:** the CAWG
review after step 666 (a minor finding).

The identity envelope check explains a mismatch, a duplicate or a wrong
hard binding by naming the URLs involved. It wrote them as the file held
them: control characters included, at any length. Terminal output is
untrusted (SPEC-043). The command line already cleans what it prints, but
an explanation also reaches callers who print it themselves.

Each URL in those explanations is now:

- printable ASCII, with a `?` for any other byte;
- at most 256 bytes, then `…`.

That is how the `sig_type` was already shown. The hard binding's URLs,
which come from the claim, are shown the same way.

## Measured

- Red first: the new test (an escape sequence, a bell and 400 more bytes in
  a reference URL) failed on the old code.
- The corpus before and after: 3,915 runs a side; nothing moves.
- `composer check`: 2,425 passed, 1 skipped.

This closes the findings of the CAWG review after step 666.
