# Step 673: every file the command names read with a bound

**Date:** 2026-12-28. **Spec:** SPEC-019 amendment 7. **Found by:** the CAWG
review after step 666 (finding 6).

## The fault

The command reads four kinds of files the caller names:

- `--settings`;
- `--trust-list` and `--tsa-trust-list`;
- `--did-document`;
- `--status-list`.

For a DID document and a status list it first asked `filesize()`, but only
of a regular file. A device such as `/dev/zero` has no size, so it was then
read whole. The settings and the trust lists had no bound at all. PHP's
memory ran out, and the command ended in a fatal error instead of an error
message.

## The fix

The read itself is bounded (`file_get_contents` with a length of the bound
plus one):

| file | bound |
|---|---|
| a DID document | 65,536 bytes, the bound `TrustSettings` already sets |
| a status list | 1,048,576 bytes, the same |
| a settings file or a trust list | 16,777,216 bytes, far above the C2PA trust list |

Past the bound, the command stops with exit 2 and "over the N bytes this
command reads".

## Measured

- Before the fix, with `memory_limit` 128M: `bin/c2pa-verify` with
  `/dev/zero` for each of `--settings`, `--trust-list`, `--did-document`
  and `--status-list` ended with exit 255, "Allowed memory size …
  exhausted". The first two are older than CAWG; the review named only
  the settings among them.
- After: exit 2 with the bound named, for all four; a real settings file
  still gives exit 0.
- The test was not run red. On the old code it would exhaust the test
  runner's own memory, so the red state was seen through the command
  above instead.
- `composer check`: 2,408 passed, 1 skipped.
