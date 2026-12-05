# Step 578 — Gap #8 read against C2PA 2.5 (docs only)

*2026-12-05.* Maurice asked what it would cost to close the two remaining
gaps of `docs/conformance.md`. The first estimate for #8 (`PRED-CRYP-024`,
the `signerBinding` of `c2pa.session-keys`) was about one session, built as
a check of its own. Before writing a specification, the text of C2PA 2.5
was read, and it changes that estimate. Maurice chose to record the reading
rather than build the check on its own ("akkoord, doe a").

## What C2PA 2.5 says

Read from `spec.c2pa.org` (2.5, HTML) by a subagent. Appendix D (the status
codes) and the CDDL in Annex G lie beyond what the tool could load, and
§14.10.4.2.6 was reached only as a summary, not verbatim.

- **The assertion is for live media.** §16.7.3.1: `c2pa.session-keys` is
  for live media workflows using verifiable segment info (§15.5).
  Workflows that use only a manifest box per segment (§15.4) are not
  required to use it.
- **`signerBinding`** (§16.7.3.2): a `COSE_Sign1_Tagged` made with the
  session key's private half. Its detached payload is the signer's
  end-entity certificate (the first in `x5chain`) as a CBOR byte string.
  It is verified with the session key in the same entry (`key`, a
  `COSE_Key` that shall carry a `kid`).
- **The validation rule** moved from 2.4 §15.10.3.2.5 to 2.5 §14.10.4.2.6:
  verify `signerBinding` with the session key over the certificate.
- **The only code** is `livevideo.sessionkey.invalid` (§15.8.3). A
  session key whose `signerBinding` fails is invalid and must not be used
  to validate any segment. There is no success code. Live media is chapter
  15 in 2.5; it was chapter 19 in 2.4.
- **An inconsistency.** §12.3.2 says a detached payload is `nil`, and a
  zero-length byte string cannot mark detached content. The example in
  §16.7.3 has `h''` there.

## What follows

Checking `signerBinding` on its own would apply a live-media rule to files
that are not live media. Photos and ordinary video should not carry the
assertion. In a live stream, where it belongs, this verifier validates no
segment at all. So the check has a purpose only together with live video.
On its own it would cost about seven or eight steps rather than one:

- reading a `COSE_Key` into something OpenSSL takes;
- a choice between `nil` and `h''`;
- whether a live-video code may stand on a JPEG;
- a fixture without an oracle.

`c2pa-rs` 0.92.1 still has no live-video validation (its source has no
`livevideo` code). The reading of 2.4 had already set §15.10.3.2.5 aside
as *by design* for this reason (`docs/reading-c2pa-2.4.md`), and that
should have been checked before the first estimate.

## Changed

- `docs/conformance.md`: the `PRED-CRYP-024` row and the list of laxer
  gaps say what 2.5 says. The verdict stays **gap**: reclassifying it
  would be a decision, not a reading.
- Issue #8: a comment with the same reading, posted on Maurice's word.
