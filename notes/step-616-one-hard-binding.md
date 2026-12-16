# Step 616 — One answer to "what is a hard binding"

*2026-12-16.* The review before 0.13.1 (step 615) found two places that each
had a list of their own of what a hard binding is, and both lists were
short. Maurice approved the two amendments before they were built.

## What was wrong, in every release up to `0.13.0`

**A wrong `Trusted` with an update manifest.** An update manifest changes no
bytes, so the nearest standard manifest above it must bind the file (C2PA
2.4 §15.12). That search looked for `c2pa.hash.data` only. A manifest with a
box hash, a BMFF hash or a `c2pa.hash.data__1` was passed over, and an older
one answered in its place (SPEC-022 amendment 9).

**A wrong `Trusted` with a gathered box hash.** A hard binding has to be in
`created_assertions` (§10.2.2). That was checked for the data and BMFF
hashes, not for the box hash (SPEC-013 amendment 28).

Neither can be used by someone without a trusted key: every manifest
involved has to be signed. The fault is that the report vouches for a
manifest whose own binding failed, or was never claimed.

The same first fault also refused good files: a matching box hash with an
update manifest on top was `claim.hardBindings.missing`.

## Measured

Nine probes, `bin/make-binding-kind-variants.php`, with `c2patool` 0.29.1:

| probe | `0.13.0` | now | `c2patool` |
|---|---|---|---|
| `box-`, `bmff-`, `instance-mismatch` | `Invalid` | `Invalid` | `Invalid` |
| the same three, `-updated` | `Trusted` | `Invalid` | `Invalid` |
| `box-match` | `Trusted` | `Trusted` | `Trusted` |
| `box-match-updated` | `Invalid` | `Trusted` | `Trusted` |
| `box-gathered` | `Trusted` | `Invalid` | refused |

Five tests red first. `HardBindings` is now the only list. The Manifest
layer may not depend on Hash, so the question is handed to it.
