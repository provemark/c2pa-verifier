# Step 631 — The way in for a did:web document (SPEC-095 amendment 8)

2026-12-20.

## What it is

Step 630 taught the verifier to read the key from a `did:web` DID document.
Until now nobody could give it one, so every `did:web` credential was still
`cawg.ica.did_unavailable`. This step gives the way in:

- in PHP, `TrustSettings::withDidDocuments(list<string>)`: a copy of the
  settings holding the documents, keyed by their own `id`, in
  `TrustSettings::$didDocuments`;
- on the command line, `--did-document <path>`, once per document, only
  with `--settings` (the trusted issuers, `trusted_ica_issuers`, are listed
  there).

The verifier never fetches a document (CAWG 1.2 §8.1.4.2 recommends
`did:web`; §8.1.5.2.3 resolves it). The caller who gives one vouches for it,
as `c2patool` trusts the HTTPS connection it fetches over.

## Refused at once

The documents are checked for their shape when they are given, before any
file is read, as broken trust settings are (SPEC-095 AC9):

- more than 16 documents, or not a list;
- one that is not text of 1 to 65,536 bytes, or not JSON within depth 16;
- one that is not a JSON object whose `id` is a `did:web` (a `did:jwk`
  carries its key and needs no document);
- two with the same `id`.

What is wrong inside a document (its methods, its keys) stays a per-file
answer, `cawg.ica.invalid_did_document`, as §8.1.5.2.3 says. On the command
line a file over 65,536 bytes is refused before it is read.

The documents are not a key of the settings file: `c2patool`'s format has
none, and an unknown key refuses the settings.

## The file

`bin/make-ica-variants.php` now makes a fifth file, `ica-did-web.png`, whose
credential's issuer is `did:web:example.org`, with its DID document
`ica-did-web.did.json` beside it (one `JsonWebKey2020` method, Ed25519).
`example.org` is reserved for examples (RFC 2606), so no real document can be
fetched for it. `c2patool` is not run on this file: it would fetch the
document from `example.org`, a request outside that is not made unasked. The
other files were made again with fresh throw-away keys; their `c2patool`
0.29.1 answers were recorded again and read the same.

## What changed

- `src/Trust/TrustSettings.php`: `$didDocuments`, `withDidDocuments()`, and
  the two bounds `MAX_DID_DOCUMENTS` and `MAX_DID_DOCUMENT_BYTES`. The
  public contract gains these four symbols (249).
- `src/Verifier/Verifier.php` passes the documents to the credential check.
- `src/Cli/Command.php`: `--did-document`.
- `src/Cawg/DidWebDocument.php` takes its byte bound from `TrustSettings`.

## Measured

- `tests/Unit/Cawg/IcaDidWebFileTest.php` (20 cases): without the change the
  file does not load (exit 1); with it, all green. Given and listed, the
  file is `Trusted` with `cawg.ica.credential_valid`; without its document,
  or with a document of another DID only, `Invalid` with `did_unavailable`.
- Thirteen mutations of the new code, all caught; one (the allowed list
  dropped from the copy) survived at first, because the ICA settings have
  none; the test now copies settings that do.
- The corpus before (step 630) and after, with no settings and with
  `tests/Fixtures/trust/full.settings.json`, one validation time: 2,134 runs
  a side, every report byte for byte the same. Nothing moves for a caller
  who gives no document.
- `composer check` exit 0.
