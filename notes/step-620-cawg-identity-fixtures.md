# Step 620 — the CAWG identity test images

*2026-12-19. Fixtures only; no change to `src/` and no test.*

## What

The 33 identity test images of `c2pa-rs` (commit `4851e617`, 2026-12-18,
MIT or Apache-2.0), unchanged, in `tests/Fixtures/cawg-identity/`, and
`c2patool` 0.29.1's answer to each without trust settings in
`tests/Fixtures/c2patool/cawg-identity/`. The README there lists source,
licence and the verdict per image. 8.1 MB of images; the package archive
leaves `tests/` out, so nothing reaches a user.

SPEC-095 counts 32 images; there are 33 in the three folders it names.

## Measured

`c2patool` 0.29.1 (SHA-256 `0e8864e7…`), each image without settings:

| group | images | `c2patool` 0.29.1 | this verifier, 0.13.1 |
|---|---|---|---|
| ICA, valid | 2 | `Valid` | `Invalid`, `general.error` |
| ICA with a time-stamp, outside SPEC-095 (AC8) | 3 | 1 `Valid`, 2 `Invalid` | `Invalid`, `general.error` |
| ICA, broken | 17 | `Invalid`, each with its own `cawg.ica.*` code | `Invalid`, `general.error` |
| Adobe, connected identities | 2 | `Valid` | `Invalid`, `general.error`, `signingCredential.expired` |
| `cawg.x509.cose` | 9 | 8 `Valid` with a `cawg.*` failure listed, 1 `Invalid` | `Invalid`, `general.error` |

Every one of the 33 is refused here today: this is what SPEC-095 changes.

The two Adobe images carry an expired signing certificate. `c2patool`
trusts their time-stamp authority with no settings; this verifier only
through configured anchors. That difference is older than CAWG and in
`docs/comparison.md`.

Four images name a `did:web` issuer. `c2patool` fetched their documents
over the network, so those four answers depend on two web pages.

## Not yet

The answers with trust settings (a `"cawg"` anchor entry and
`trusted_ica_issuers`) are recorded in the step whose tests need them.

## A guard that fired

SPEC-042 AC7 lists every corpus file that writes a slash-less JUMBF URI
(`self#jumbf=c2pa/…`), so that reading that form can move nothing unseen.
`validation_method/extra_assertion_claim_v1.jpg` writes it once, inside its
identity assertion's `referenced_assertions`. The test went red on the new
file, as meant; SPEC-042 amendment 2 adds it to the list. The image's verdict
does not move: it is refused for its `cawg.identity` assertion either way.
