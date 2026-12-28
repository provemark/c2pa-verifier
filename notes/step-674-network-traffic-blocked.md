# Step 674: `cawg.identity.network_traffic_blocked`

**Date:** 2026-12-28. **Spec:** SPEC-095 amendment 27. **Found by:** the CAWG
review after step 666 (S1, the letter of CAWG 1.4).

## What CAWG 1.4 asks

§7.2 lists `cawg.identity.network_traffic_blocked` as a failure code. It
applies when the credential can only be validated by downloading related
materials from the Internet, and the validator is configured to prohibit
that traffic. This verifier never fetches anything, so it is always such a
validator. Until now it had the code nowhere.

## What is issued now

Beside the code that names what was missing:

- with `cawg.ica.did_unavailable`: a `did:web` document that was not given;
- with `cawg.ica.revocation.unavailable`: a status list that an entry names
  and that was not given (`BitstringStatusList::NOT_GIVEN`).

It is not issued when a list was given and does not do, or when the entry
itself does not do (no `statusListIndex` number, for instance): no download
would help then.

Both codes beside it were failures already, so no state moves.

It is not issued for an X.509 identity. That identity is judged from what
the assertion holds: stapled OCSP, `rVals`, the chain in `x5chain`. A
missing staple is `cawg.x509.ocsp.skipped`, as `c2pa-rs` names it.

`c2pa-rs` 0.92.1 never issues the code; it fetches a `did:web` document
itself.

## Measured

- Red first: the two "blocked" tests failed before the code was added.
- Ten existing ICA tests pinned exact code lists. They now list the new
  code after `did_unavailable` or `revocation.unavailable`.
- The corpus before and after (step 673's tree and this one, clock
  2030-01-01): 3,915 runs a side with no settings, the ICA list and the
  CAWG X.509 anchor. No state moves. Only the codes of six files move
  (18 runs), all with a `did:web` issuer or a status list:
  - the repository's `ica-did-web.png` and `ica-status.png`;
  - four of `c2pa-rs`'s test files: `unresolvable_did.jpg`,
    `did_doc_without_assertion_method.jpg`, `ims_multiple_manifests.jpg`
    and `adobe_connected_identities.jpg`.
- The contract grows by one status code, to 305 symbols.
- `pest --parallel`: 2,414 passed, 1 skipped.
