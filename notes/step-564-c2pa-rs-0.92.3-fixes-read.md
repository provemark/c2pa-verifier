# Step 564 — Five `c2pa-rs` fixes after 0.92.0, read against this verifier

*2026-11-29. Reading only: no code, test or verdict changes.*

This verifier was last measured against `c2patool` 0.29.0 (2026-11-12),
which is built on `c2pa` 0.92.0 (step 549). `c2patool` 0.29.0 is still the
latest stable release. Since then the `c2pa` crate has had three patch
releases: 0.92.1 (2026-11-13), 0.92.2 (2026-11-16) and 0.92.3 (2026-11-25).
Most of their commits are build, release or dependency changes. Five of them
can touch a verdict. This note reads each one against the code here.

Source: `gh api repos/contentauth/c2pa-rs/compare/c2pa-v0.92.0...c2pa-v0.92.3`
for the list, and `gh pr diff` on the original pull requests (2922, 3088,
3091, 3121, 3146) for the changes. Everything below is **read, not run**:
no `c2patool` with these fixes exists yet to measure against.

## The five fixes

| # | `c2pa` | fix | here | effect |
|---|---|---|---|---|
| 1 | 0.92.1 | An incomplete JPEG manifest (APP11 continuation segments missing or wrongly re-split) is refused with a clear `InvalidAsset` error instead of a misleading one later | already refused: when the collected bytes fall short of the declared LBox, `JpegManifestStoreExtractor` throws "incomplete box" (SPEC-001) | none: both sides refused before; upstream changes only the message |
| 2 | 0.92.2 | A collection hash with no URIs is `assertion.collectionHash.malformed` (CDDL in 2.5) | the collection hash is not verified at all; `DataHashCheck` reports it as an unsupported hard binding | none: such a file never reaches `Valid` here |
| 3 | 0.92.2 | An `allowed_list` counts only in a trust entry of kind `manifest` (2.5 §13.4.3); in a `tsa` or `cawg` entry it is ignored, also for OCSP responders | stricter: `TrustAnchorSet` refuses an `allowed_list` in a `tsa` or `cawg` entry, so the settings are refused (SPEC-031) | no wrong `Trusted` either way; `c2pa` now ignores such a list silently, this verifier refuses the file. Unchanged since SPEC-031 |
| 4 | 0.92.3 | `/free` and `/skip` boxes excluded from a BMFF hash no longer give `assertion.bmffHash.additionalExclusionsPresent` | `BmffHashCheck::hasAdditionalExclusions()` passes only `/ftyp`, `/mfra` and the C2PA `/uuid`, so `/free` and `/skip` still give the code | **a future difference** (below) |
| 5 | 0.92.3 | Validation results of ingredient archives are refreshed when a `Reader` is turned into an ingredient | not applicable: this happens when a new manifest is built (`Builder`), and this verifier never signs | none |

## Fix 4: what will differ

Today this verifier and `c2patool` 0.29.0 agree: both report
`assertion.bmffHash.additionalExclusionsPresent` when a BMFF hash excludes
`/free` or `/skip`. Once a `c2patool` built on `c2pa` 0.92.3 or later is
released, it will not, and this verifier will report an informational code
that `c2patool` does not.

Only the informational code is affected: the verdict (`Valid` / `Trusted` /
`Invalid`) does not depend on it. The explanation is affected as well. When
the excluded boxes are not signed, it says what they hold "is not verified"
and names user data and metadata. For padding that is misleading.

Upstream's reasoning matches the spec: §15.12.1.1 says
`assertion.dataHash.additionalExclusionsPresent` is not for "appropriate
padding (e.g., zero'd data) in clearly marked pad fields or free/skip boxes".
`c2pa`'s own signer excludes `/free` and `/skip` by default
(`builder.bmff_hash_exclude_free_and_skip_boxes`). The upstream pull request
gives the trigger: in conformance testing against spec 2.2, 8 of 23 BMFF
assets were marked non-conformant for this code alone.

**Proposed: wait.** Changing it now would make this verifier differ from the
`c2patool` that exists. When a `c2patool` with `c2pa` ≥ 0.92.3 appears, fix 4
becomes an amendment to SPEC-072 (where the code and its explanation live),
measured over the corpus with that `c2patool`, in the same round as the
other drift alarms.

## Not done

- No corpus run: without a `c2patool` that carries the fixes there is
  nothing to compare against. How many corpus files carry `/free` or `/skip`
  exclusions has not been counted. That count belongs in the SPEC-072
  amendment.
- The other commits in the range (release, build, dependency and test
  changes, and a default timeout for SDK HTTP requests) were judged from
  their titles only, as not touching a verdict here.
