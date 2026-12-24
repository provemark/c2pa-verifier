# Step 638 — CAWG Identity Assertion 1.4 pinned (SPEC-095 amendment 9)

Date: 2026-12-24.

## What and why

Step 637 compared CAWG Identity Assertion 1.3 and 1.4 with 1.2, the version
SPEC-095 was approved on. Maurice decided to follow 1.4 (DIF ratified
2026-12-09) for all CAWG work. Nothing SPEC-095 builds changes in 1.4: the
rules and the section numbers of §5.1.1, §5.2, §6.2, §7.1, §8.1.2 to
§8.1.5.6 and §9.4.6 are the same. This step makes the spec and the code say
so.

- **SPEC-095 amendment 9**: the version followed is 1.4; two new criteria.
  - **AC12**, the `url` of every `cawg.*` status is a JUMBF URI reference to
    the identity assertion (1.4 §7.2; 1.2 asked for the label). The verifier
    gave that form already, as `c2patool` 0.29.1 does; now it is tested.
  - **AC13**, every explanation that names a CAWG version names 1.4.
- **The explanations** in `src/Cawg/` name "CAWG 1.4 §…", section numbers
  unchanged, and so do the doc comments there and in `StatusCode` and
  `TrustAnchorSet`. One stays: the refusal of an `expected_*` field names
  1.2 §7.1.1–§7.1.3, sections 1.4 no longer has. 1.3 says a validator must
  ignore those fields; the next step changes AC8 for that.
- Test titles and comments, `docs/comparison.md`, `docs/milestones.md`.

## Measured

- **Red first:** `tests/Unit/Cawg/CawgVersionTest.php`. AC13 failed before
  the texts changed. AC12 passed at once (the form was already right) and
  failed first only through a pattern of mine that allowed `urn:c2pa:`
  labels only, where the `c2pa-rs` images have `test:urn:uuid:` ones; the
  pattern now takes any manifest label.
- **Mutations:** the envelope's `url` set to the bare label (AC12 fails);
  the credential's `url` in `Verifier` set to the bare label (AC12 fails);
  one explanation set back to "CAWG 1.2" (AC13 fails). Each restored.
- **Corpus, before and after** (step 637's code in a worktree with its own
  `vendor/` copied, against this code, on one copy of the fixtures; four
  trust configurations, report and crJSON, `--at 2026-12-20T12:00:00Z`):
  8,956 runs a side, no exception or exit 2. With "CAWG 1.2"/"1.4" masked,
  every run is identical: exit status, state and output. Unmasked, 43 files
  differ, every one a file with an identity assertion (`cawg-identity/` 33,
  `ica/` 5, `cawg/` 3, `C_with_CAWG_data.jpg`, `writers/c2pa-rs-cawg_ica.jpg`).
- `composer check`: 2,106 passed, 1 skipped. `bin/spec-check.php` OK.

No verdict, no status code and no contract symbol changes.
