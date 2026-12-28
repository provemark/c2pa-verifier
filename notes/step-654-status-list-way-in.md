# Step 654: the way to give a status list

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 16, AC19; SPEC-019
amendment 6, AC19.

## What this step does

Step 653 taught the verifier to check a bitstring status list, the list that
tells whether an identity claims aggregation credential (ICA) was revoked.
The verifier never fetches anything, and until now there was no way to hand
it a list. This step adds that way, as step 631 did for `did:web` documents:

- **In PHP:** `TrustSettings::withStatusLists([$url => $bytes])` returns a
  copy of the settings holding the lists. Each is keyed by the URL the
  caller names, the one the credential's `statusListCredential` gives.
- **On the command line:** `--status-list <url>=<path>`, once per list, only
  with `--settings`. The argument is split at its last `=`, because a URL
  may hold one and a path seldom does.

The settings check only the shape: at most 16 lists, each 1 byte to 1 MiB,
the URL an absolute URI of printable ASCII of at most 2,048 bytes. Anything
else is a `TrustException`, or exit 2 on the command line, before any file
is verified. What is wrong inside a list is reported per file, as
`cawg.ica.revocation.unavailable` (step 653).

## How a list is tied to its URL (Maurice's decision, 2026-12-28)

The caller names the URL, because the caller fetched the list from it. One
check guards against a list given under the wrong URL: a list that carries
its own `id` must have exactly that URL as its `id`, otherwise it is
`unavailable`. W3C Bitstring Status List 1.0 §2.2 says the `id` "MAY" match
`statusListCredential`, so a list without an `id` is taken as the caller
names it. Requiring one would refuse sound lists.

## Files

`bin/make-ica-variants.php` now writes two status list credentials beside
`ica-status.png`, signed by its issuer with 131,072 entries. In
`ica-status-good.list.cose` the bit at the entry's index is unset; in
`ica-status-revoked.list.cose` it is set. At a validation time in 2030,
under `ica-listed.settings.json`, the file is `Trusted` with
`cawg.ica.credential.not_revoked` for the first list and `Invalid` with
`cawg.ica.credential.revoked` for the second. Without a list it stays
`revocation.unavailable`. The URL is at `example.org` (RFC 2606); nothing
is fetched.

## Measured

- Red before green: before the code `tests/Unit/Cawg/IcaStatusFileTest.php`
  did not load, because its datasets name `TrustSettings::MAX_STATUS_LISTS`.
  With only the settings built, its eight command-line tests failed. The
  `id` check was written before its test, so it was seen red by mutation
  (M1 below).
- Ten mutations across `TrustSettings`, `Command`, `Verifier` and the `id`
  check: all ten caught. They covered the `id` check, the lists passed by
  the verifier, the two `with*()` methods keeping each other's value, the
  three bounds, the split at the last `=`, a URL given twice, and the need
  for `--settings`.
- All ICA fixtures and `c2patool` 0.29.1 answers were regenerated (new
  throw-away keys). The 42 answers keep the same state and the same
  `cawg.*` codes.
- Corpus before and after (the tree of step 653 and this one, the same
  fixtures, clock 2026-12-20T12:00:00Z): 9,202 runs a side, no state moves,
  no report differs. The 16 extra runs are the two list files, which the run
  reads as assets. The settings of the run give no list.
- `composer check`: 2,317 passed, 1 skipped; the contract has 279 symbols.

## Reasoned

- `c2pa-rs` 0.92.1 checks no revocation, so `c2patool` has no way to give a
  status list and there is nothing to compare with.
