# AI log

This project is built with Claude Code (Anthropic), driven and reviewed by
Maurice van Loon. Every contribution the assistant produces is logged here,
newest at the bottom, in the same commit as the work it describes. What is
*measured* (a command was run) is kept apart from what is *reasoned* (a
conclusion from reading). Decisions are Maurice's; the assistant proposes.

The assistant is not listed as an author in commit metadata; this log and the
README are where the disclosure lives.

## 2026-09-19 — Repository created

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: start a new repository in its own folder for a pure-PHP C2PA verifier
  and set it up so a later session can continue; everything in English; keep a
  clear log of everything the assistant makes; no author attribution.
- Produced: `.gitignore` (derived from the sister project's, without the
  signing-service entries and with `*.key` ignored unconditionally — no
  private key belongs here, test key or otherwise); this `AI-LOG.md`; a local,
  gitignored project brief (landscape, design decisions, milestones, way of
  working) that the next session reads first. Two commits, no remote.
- Measured, in the session that wrote the brief: GitHub repository search
  (`c2pa language:php`), the wordpress.org plugin API, eight plugin zips
  grepped for `openssl_verify` / COSE / CBOR (none verifies a signature),
  WordPress/ai PRs #459 and #294 and issue #421 read via the GitHub API,
  WordPress core Trac ticket #65952 read in a browser, Packagist searches for
  `c2pa`, `jumbf`, `cose`, `cbor`. Reasoned: that a pure-PHP verifier is
  buildable from existing parts, and the milestone order.
- Decided by Maurice: the project exists; it is spec-driven and deliberately
  slower than the sister project, with every addition explained first; the
  repository starts private; English throughout; disclosure through this log,
  no author attribution.

## 2026-09-19 — Start-up decisions and M0.1 (package skeleton)

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: read the local brief and set the repository up, carefully and slowly.
- Produced: `composer.json` (name `provemark/c2pa-verifier`, MIT, `php ^8.3`,
  `ext-openssl`, `ext-mbstring`; `ext-sodium` under `suggest` only; no
  packages in `require`, `require-dev` still empty), `LICENSE` (MIT),
  `src/.gitkeep`, `tests/Fixtures/README.md` (what may and may never live
  there). One commit.
- Measured: `composer validate --strict` (valid); `composer install` (nothing
  to install, autoloader generated); `php -r 'require "vendor/autoload.php"'`
  (loads). Reasoned: `ext-mbstring` is required because the brief lists it,
  but no call site is known yet — to be confirmed or removed via a spec in M2.
- Decided by Maurice, one item at a time (§10 of the brief):
  1. Package `provemark/c2pa-verifier`, namespace `Provemark\C2paVerifier`,
     licence MIT, organisation `provemark`, repository private until further
     notice. (To be recorded as ADR-0002.)
  2. Dependencies: JUMBF and CBOR written in this repository; COSE_Sign1
     verification first through `web-auth/cose-lib`, added only when M3's
     spec introduces it, replaceable by own code once proven equal on the same
     vectors; ASN.1/X.509/RFC 3161 left open until M5. (ADR-0001.)
  3. README disclosure: an own heading "How this is built", naming the
     maintainer in full and linking this log; no author attribution in commit
     metadata.
  4. The verifier ships its own report object with c2patool's vocabulary; the
     sister library gets an adapter later. Dependency direction is library →
     verifier, never the reverse.
  5. SPEC-001 = JPEG APP11 → manifest store bytes, then PNG (002) and WebP
     (003); M0 first. A signed JPEG fixture will be produced when SPEC-001
     starts, with the command recorded.

## 2026-09-19 — M0.2: Pint, PHPStan, Deptrac, Pest and `composer check`

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: add the tool chain and the single definition of green, before any code.
- Produced: `require-dev` with `laravel/pint ^1.32` (1.32.1), `phpstan/phpstan
  ^2.2` (2.2.14), `deptrac/deptrac ^4.7` (4.7.2), `pestphp/pest ^5.2` (5.2.1,
  on PHPUnit 13.3.4); `config.allow-plugins` for `pestphp/pest-plugin` only;
  `pint.json` (preset laravel + `declare_strict_types`), `phpstan.neon` (level
  max, `src` and `tests`, no ignores), `deptrac.yaml` (one layer per milestone,
  parsers are leaves, the four checks never see each other, `Verifier` sees
  all), `phpunit.xml` (fails on warning/deprecation/notice/empty suite),
  `tests/Pest.php`, `tests/Unit/`, `tests/Integration/`; composer scripts
  `format`, `lint` (`pint --test`), `analyse` (`--memory-limit=512M`),
  `deptrac`, `test`, `check` = lint → analyse → deptrac → test.
- Measured: `composer require --dev` first failed — Composer blocks the Pest
  plugin until `allow-plugins` names it (fixed, measured again). `composer
  bump` wrote `>=`; replaced by `^` by hand, `composer validate --strict` ok.
  `php -m` lists `mbstring`, `openssl`, `sodium` as loaded (Composer's
  platform table had suggested mbstring came from a polyfill; it does not).
  `composer check`: Pint passed, PHPStan `[OK] No errors`, Deptrac 0
  violations / 0 uncovered, **Pest `No tests found` → exit 1**, so `check` is
  red on an empty test suite. That is the wanted fail-closed behaviour (a
  suite that runs nothing must not report green); how M0 reaches green is a
  decision for Maurice, recorded in the next entry.
- Reasoned: the Deptrac layers and arrows follow the milestone table of the
  brief; every future arrow is a spec decision.
- Decided by Maurice: M0.2 as proposed.

## 2026-09-19 — M0.3a: spec template and SPEC-000 (draft)

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: after choosing option B (a spec for the traceability tool itself so
  `composer check` can be green with a tested checker), write the template
  and SPEC-000 as a draft.
- Produced: `specs/TEMPLATE.md` (the sister project's template with three
  changes: no pointer to a file outside the repository, a new References
  section separating the specification/oracle from what is reasoned, and the
  fail-closed sentence in Behavior), `specs/SPEC-000-spec-traceability.md`
  (status `draft`, AC1–AC10, AC7 the malformed-input path),
  `tests/Unit/.gitkeep` and `tests/Integration/.gitkeep` (the two directories
  from M0.2 that Git could not record while empty).
- Measured: nothing to run yet. Reasoned: the ten criteria; AC4 as an error
  rather than the sister project's warning.
- Decided by Maurice: option B (SPEC-000) over accepting a red `composer
  check` until SPEC-001; M0.3a as proposed. Approval of SPEC-000 itself is
  pending his reading.

## 2026-09-19 — SPEC-000 approved

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: set SPEC-000 to `approved`.
- Produced: the Status and Approved rows of
  `specs/SPEC-000-spec-traceability.md`; nothing else changed.
- Measured: none. Reasoned: none.
- Decided by Maurice: SPEC-000 approved as written, including AC4 as an
  error, exact status matching, and the `superseded` question left open.

## 2026-09-19 — `docs/milestones.md`

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "where are all the M-steps?" — they were in the local brief and in
  the conversation, nowhere in the repository.
- Produced: `docs/milestones.md`: the M0–M8 table with "done when" per
  milestone, the fixed design rules, M0 broken into M0.1–M0.6 with status
  and commit per step, and what opens M1. To be updated in the same commit
  as each step it tracks.
- Measured: none. Reasoned: the split between this page (the plan) and
  `NOTES.md` (the record, from M0.5).
- Decided by Maurice: the plan goes into the repository before M0.3b.

## 2026-09-19 — M0.3b: SPEC-000 tests, seen red

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the failing tests for SPEC-000 before any implementation.
- Produced: `tests/Unit/SpecCheckTest.php` (eleven tests, all
  `->group('SPEC-000')`: one per AC1–AC9, two for AC8, plus "this repository
  itself is clean"); nine fixture trees under `tests/Fixtures/spec-check/`
  (`clean`, `unknown-group`, `no-group`, `draft-with-tests`,
  `implemented-no-test`, `implemented-empty-traceability`, `bad-status`,
  `multi-group`, `dirty`), each a minimal `specs/` + `tests/Unit/` pair;
  `bin/spec-check.php` as an empty file (a `declare` and a comment) so the
  tests fail per test instead of at `require_once`.
- Measured: `vendor/bin/pest` → `11 failed (0 assertions)`, every one `Call
  to undefined function specCheck()`. `vendor/bin/pest --list-tests | grep -c
  Fixtures` → 0: the fixture "tests" are not collected. `pint --test` passed.
  `phpstan` → 40 errors, all `Function specCheck not found` and its type
  consequences in the test file; none in the fixtures.
- Reasoned: the tests expect a result object (`findings`, `specs`, `render()`,
  `exitCode()`) rather than the `list<string>` of the spec's API sketch,
  because AC1 and AC8 also fix the output text and the counts. The sketch is
  non-binding; no amendment. AC10 (`composer check` runs the script first) is
  not a Pest test — it would call `composer check` from inside `composer
  check` — and will be measured by hand in M0.3c. The checker skipping
  `tests/Fixtures/` is read from the Scope's "`*Test.php` under `tests/`" and
  is asserted by the last test.
- Decided by Maurice: M0.3b as proposed, with those two readings.

## 2026-09-19 — M0.3c: `bin/spec-check.php`, SPEC-000 implemented

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the implementation that turns the eleven SPEC-000 tests green, the
  script as the first step of `composer check`, and the spec's bookkeeping.
- Produced: `bin/spec-check.php` (`SpecCheckResult`, `specCheck()` and five
  helpers; no options, no warnings; CLI part guarded so `require_once` is
  side-effect free); `bin` added to PHPStan's paths (Pint already covered
  it); composer script `spec-check` and `check` = spec-check → lint →
  analyse → deptrac → test; SPEC-000 Status `implemented`, Traceability
  filled for AC1–AC10; `docs/milestones.md` M0.3c done.
- Measured: `vendor/bin/pest` → 11 passed (29 assertions), first run after
  writing the script. `composer check` → spec-check `OK: 1 spec(s), 1 test
  file(s)`, Pint passed, PHPStan `[OK] No errors` (now including `bin/`),
  Deptrac 0 violations / 0 uncovered, Pest 11 passed; exit 0. AC10 by hand:
  a copy of the repository in the scratchpad with SPEC-000's Status edited
  back to `draft` — `composer check` there printed `SPEC-000: status draft
  but tests/Unit/SpecCheckTest.php carries its group — tests precede
  approval`, `FAIL: 1 finding(s)`, exit 1, and Pint's output line appeared 0
  times, so the chain stopped at the first step. Copy deleted afterwards.
- Reasoned: AC10 has no Pest test because a test running `composer check`
  from inside `composer check` is a loop; the Traceability row says so and
  points here.
- Decided by Maurice: M0.3c as proposed.

## 2026-09-19 — M0.4a: CI workflow, written and rehearsed, not yet run

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the CI workflow; running it waits for a remote, which waits for
  Maurice's explicit go.
- Produced: `.github/workflows/ci.yml` — `composer validate --strict`,
  `composer install` (no lockfile: newest versions inside the constraints,
  as a consumer gets), `composer check`, on PHP 8.3 / 8.4 / 8.5 with
  `fail-fast: false`; an `all-green` job that succeeds only when the matrix
  result is `success`. No `continue-on-error`, no non-blocking job, no
  vendor cache. `docs/milestones.md` M0.4 marked written, not run.
- Measured: `ruby -ryaml` parses the file. `rm -rf vendor` + `composer
  install --no-interaction --prefer-dist --no-progress` without a lockfile
  installed 75 packages and resolved to the same pint 1.32.1 / phpstan 2.2.14
  / deptrac 4.7.2 / pest 5.2.1 as earlier today; `composer check` exit 0
  afterwards. Not measured: the workflow itself, on any PHP version other
  than this machine's 8.5.8 — that is what the first run on GitHub is for.
- Reasoned: `if: always()` on `all-green` so that a cancelled or skipped
  matrix leg is read as not-success instead of leaving the job unrun.
- Decided by Maurice: M0.4a as proposed; M0.4b (repository on GitHub,
  private; push; read the first run per job) is a separate decision, not yet
  taken.

## 2026-09-19 — M0.5: README, NOTES, ADR-0001, ADR-0002

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the documents that record today's decisions for an outside reader.
- Produced: `README.md` (what it is and is not, status "M0: nothing verifies
  anything yet", design rules, how to work on it, relation to the sister
  library, the "How this is built" disclosure as decided, licence);
  `docs/adr/ADR-0001-dependencies.md` and
  `docs/adr/ADR-0002-name-namespace-licence.md` (Nygard shape: context,
  decision, alternatives rejected, consequences; "Decided: Maurice van
  Loon"); `NOTES.md` (index) and `notes/step-01-m0-skeleton.md` (the story
  of M0 including what went differently); `docs/milestones.md` M0.5 done.
- Measured: `grep -ril "claude.md" README.md NOTES.md notes docs specs` →
  nothing (no reference to a file outside the repository); `composer check`
  exit 0. Reasoned: the README makes no "only …" claim — that waits until
  the verifier exists.
- Decided by Maurice: M0.5 as proposed, in one commit.

## 2026-09-19 — M0.6: M0 closed by measurement

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the measurement that closes M0, as a step of its own.
- Produced: `docs/milestones.md` (M0.6 done, M0 done, the CI run named as
  the one open end); this entry.
- Measured: `ls -la src/` and `git ls-files src/` → only `.gitkeep`, 0
  bytes. `composer check` → spec-check `OK: 1 spec(s), 1 test file(s)`,
  Pint passed, PHPStan `[OK] No errors`, Deptrac 0 violations / 0 uncovered,
  Pest 11 passed (29 assertions), exit 0. `git log --format=%B | grep -ci
  "claude\|anthropic"` over the whole history → 0. `git status --short` →
  empty before this commit. Not measured: the CI workflow on any PHP version
  but 8.5.8, because there is no remote; M0.4b stays open until Maurice
  decides on the repository's GitHub home.
- Reasoned: nothing.
- Decided by Maurice: M0.6 as proposed. M0 is done; SPEC-001 is next.

## 2026-09-19 — Step 02: the signed JPEG fixture, measured

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: produce the signed JPEG fixture SPEC-001 needs, explain the JPEG
  structure in plain Dutch (twice — the first explanation assumed too much),
  and measure rather than recite.
- Produced: `tests/Fixtures/fixture-signed.jpg`,
  `tests/Fixtures/fixture-unsigned.jpg` (copied from the sister library),
  `tests/Fixtures/fixture-signed.manifest.json` (key paths replaced by
  placeholders), `notes/step-02-jpeg-fixture.md`, `NOTES.md` row 02,
  `docs/milestones.md` "M1, step by step".
- Measured: `c2patool 0.27.22 fixture-unsigned.jpg -m manifest.json -o
  fixture-signed.jpg` with the c2pa-rs ES256 test chain (key read from the
  sister repository's gitignored `certs/`, never copied); verdicts `Valid`
  without and `Trusted` with `c2pa-trust.settings.json`; `No claim found` on
  the unsigned file. A throw-away probe walked every JPEG segment: two APP11
  pieces at offsets 20 and 64,032, CI `JP`, En 529, Z 1 and 2, LBox 94,740,
  TBox `jumb` repeated in both; reassembled (header once + data) = 94,740
  bytes = LBox, SHA-256 `f47af93e…46a3`. Two variants: COM moved between the
  pieces → c2patool extracts and validates the signature, then
  `assertion.dataHash.mismatch`; pieces swapped → `Error: invalid embedded
  file box`. C2PA 2.4 §A.3.1 fetched from spec.c2pa.org and quoted in full.
  The IPTC term for the fixture was changed from `digitalCapture` (a false
  claim about an ffmpeg test pattern) to `algorithmicMedia`, a term the
  sister library uses (SPEC-026).
- Reasoned: the per-segment header layout is known from the measurement,
  not from ISO/IEC 18477-3 or ISO 19566-5 D.2 (paywalled, not read); that
  c2patool reads pieces in file order (from the swapped variant's error)
  and therefore SPEC-001 must not sort by Z.
- Decided by Maurice: step 02 as proposed; the simpler explanation is the
  one that counts.

## 2026-09-19 — SPEC-001 written (draft)

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: SPEC-001, JPEG APP11 → manifest store bytes, as a draft.
- Produced: `specs/SPEC-001-jpeg-app11-extraction.md` (AC1–AC12: the
  fixture's hash as the happy path, no-APP11 as an outcome, swapped pieces
  an error and a gap tolerated — both as c2patool does —, truncation,
  missing piece, differing LBox/TBox, non-`JP` APP11 skipped, limits, not a
  JPEG, two En values, default limits); `docs/milestones.md` row updated.
- Measured: `php bin/spec-check.php` → `spec SPEC-001 draft`, `OK: 2
  spec(s), 1 test file(s)`. Everything the criteria rest on was measured in
  step 02. Reasoned: the default limits (2048 pieces, 64 MiB), stopping at
  SOS, skipping non-`JP` APP11, two En values as an error — all marked as
  reasoned in the spec's References, the last two with a measurement
  promised before approval.
- Decided by Maurice: none yet; the draft is his to read.

## 2026-09-19 — SPEC-001 open questions measured before approval

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: measure the two open questions of the SPEC-001 draft before
  Maurice reads it for approval.
- Produced: SPEC-001 draft amended — AC8 and AC11 now carry their oracle,
  new AC13 (pieces after SOS → `null`), References list five measured
  variants, the open question marked resolved; addendum in
  `notes/step-02-jpeg-fixture.md`.
- Measured, c2patool 0.27.22 on three variants of the fixture built by
  moving whole segments or changing one field: piece 2's En 529 → 530 →
  `Error: invalid embedded file box`; both pieces after the scan data →
  `Error: No claim found`; an APP11 with `XX` instead of `JP` before piece
  1 → extracts, `claimSignature.validated`, `assertion.dataHash.mismatch`.
  `php bin/spec-check.php` → `OK: 2 spec(s), 1 test file(s)`.
- Reasoned: nothing new; all three matched the draft, so the amendment is
  provenance (reasoned → measured), not behaviour.
- Decided by Maurice: measure first, then read.

## 2026-09-19 — SPEC-001 approved

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: set SPEC-001 to `approved`.
- Produced: the Status and Approved rows of
  `specs/SPEC-001-jpeg-app11-extraction.md`; `docs/milestones.md` row.
- Measured: `php bin/spec-check.php` → OK. Reasoned: none.
- Decided by Maurice: SPEC-001 approved as written, thirteen criteria, the
  default limits 2048 pieces / 64 MiB.

## 2026-09-19 — Step 03a: SPEC-001 tests, seen red

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the failing tests for SPEC-001 and the fixture variants they need.
- Produced: `bin/make-jpeg-variants.php` (splits `fixture-signed.jpg` into
  named segments and recomposes nine variants; prints SHA-256 per file);
  `tests/Fixtures/jpeg/` — the nine variants and a `README.md` with what is
  wrong in each, c2patool's verdict, and the hashes;
  `tests/Unit/Container/JpegManifestStoreExtractorTest.php` (fourteen
  tests, `->group('SPEC-001')`: one per AC1–AC13, two for AC9; the error
  messages are fixed here, in the test, and the implementation must produce
  them); `docs/milestones.md` row.
- Measured: c2patool 0.27.22 on the nine committed variants: swapped,
  missing-piece-2, lbox-differs, two-instance-numbers → `Error: invalid
  embedded file box`; truncated-in-piece-2 → `Error: asset could not be
  parsed: Could not parse input JPEG`; not-a-jpeg.bin → `Error: Unsupported
  file type`; gap-between-pieces and app11-not-jp → extracts,
  `claimSignature.validated`, `assertion.dataHash.mismatch`; pieces-after-sos
  → `Error: No claim found`. `vendor/bin/pest` → `14 failed, 11 passed`,
  every failure `Class "Provemark\C2paVerifier\Container\
  JpegManifestStoreExtractor" not found`. `pint --test` passed after
  formatting the script. PHPStan: 31 errors, all in the new test file, all
  consequences of the missing classes. `php bin/spec-check.php` → `OK: 2
  spec(s), 2 test file(s)`.
- Reasoned: no stub classes in `src/` this time — `src/` stays empty until
  the implementation; the red is "class not found" per test.
- Decided by Maurice: step 03a as proposed.

## 2026-09-19 — M0.4b: the remote, and the first CI run read per job

- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: create the remote now ("ja, maak de remote"), then save everything
  because the next session opens in another IDE.
- Produced: GitHub repository `provemark/c2pa-verifier`, **private**, as
  `origin`; `main` pushed (18 commits); `docs/milestones.md` M0.4 row; this
  entry. No branch protection, no tags, no Packagist, no change to the
  sister repository.
- Measured, before the push: 0 attribution lines in the whole history; 0
  tracked `*.key`; 0 tracked files with a local path; the only tracked
  mention of the local brief is its own `.gitignore` line; maintainer is
  `admin` of the org; the name was free. After: `gh repo view --json
  visibility` → `PRIVATE`. First run `35435586024` on `4b3ff90`: all four
  jobs `failure`. Read per job, not by the aggregate: **8.4 and 8.5 fail at
  PHPStan** with `Class …Container\ContainerException not found` — the
  expected red of the fourteen SPEC-001 tests written before their
  implementation; **8.3 fails earlier, at `composer install`**: `pestphp/pest
  [v5.2.0, …, v5.2.1] require php ^8.4 -> your php version (8.3.33) does not
  satisfy that requirement`, so `composer check` never ran there. Locally:
  `composer show pestphp/pest` → `php ^8.4`; `phpunit/phpunit` → `>=8.4.1`;
  the sister library pins `pestphp/pest ^4.0`, and Pest 4.7.8 requires
  `php ^8.3.0` (Packagist). The dev machine runs 8.5.8, which is why this
  never showed locally — CI's first measurement did exactly what M0.4 is
  for.
- Reasoned: three ways out — A: `pestphp/pest ^4.0` (as the sister
  library; one runner on all three versions; recommended), B: `^4.0 ||
  ^5.0` (two runners in one matrix), C: `php ^8.4` (breaks the brief's
  promise; cheap hosting is where 8.3 lingers). Not applied: awaiting the
  maintainer's choice.
- Decided by Maurice: create the remote, private, under `provemark`. The
  Pest constraint: not yet decided.

## 2026-09-19 — Pest constraint: `^4.0`, so the PHP 8.3 leg can install
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "resume session", then "A" — option A of the open Pest question.
- Produced: `composer.json` `require-dev` `pestphp/pest` `^5.2` → `^4.0`;
  `docs/milestones.md` M0.4 row; this entry. `composer.lock` is gitignored,
  so CI resolves per PHP version.
- Measured: `composer update pestphp/pest --with-all-dependencies` →
  Pest v5.2.1 → v4.7.8, PHPUnit 13.3.4 → 12.5.33; `composer show
  pestphp/pest` → requires `php ^8.3.0`. `vendor/bin/pest` → **14 failed,
  11 passed** (36 assertions) — the SPEC-001 tests still red, SPEC-000
  still green, nothing else moved. `composer check` still stops at PHPStan
  on the missing SPEC-001 classes, as intended until step 03b. CI result
  of this commit: read after the push, per job.
- Reasoned: one Pest major on all three PHP versions, and the same major
  as the sister library, is the smallest surprise; B (`^4.0 || ^5.0`) would
  run two different test runners in one matrix.
- Decided by Maurice: A.

## 2026-09-19 — Step 03: the JPEG extractor (SPEC-001 implemented)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord" on step 03b; then "explain why c2patool's `Valid` is a
  divergence in the safe direction, and is it a bug in c2patool?"; then
  "behouden voor nu" for AC7.
- Produced: `src/Container/ManifestStoreBytes.php`, `ContainerException.php`,
  `JpegManifestStoreExtractor.php` (`.gitkeep` removed); SPEC-001 →
  `implemented` with Traceability; `notes/step-03-jpeg-extractor.md`,
  `NOTES.md` row, `docs/milestones.md` M1 row; `bin/make-jpeg-variants.php`
  `$lboxOffset` 10 → 12 and a regenerated `tests/Fixtures/jpeg/lbox-differs.jpg`
  with its README row and hash corrected; two PHPStan-driven edits in the
  test file (`?->bytes ?? ''` → `->bytes ?? ''`, semantics unchanged).
- Measured: `vendor/bin/pest` before → 14 failed, 11 passed; first run
  after → 13 passed, 1 failed (AC7, `LBox 1914008084`); `xxd -s 64032`
  showed the variant's LBox written two bytes early; after the fix only
  `lbox-differs.jpg` changed (script output) and `c2patool 0.27.22` on it →
  `Valid`, `claimSignature.validated`, `assertion.dataHash.match`;
  `curl` of c2pa-rs `main` `jpeg_io.rs`, `read_c2pa`: continuation pieces
  append `raw_vec[16..]` without reading LBox/TBox, CI unused, `z > count`
  accepted. Final `composer check` → exit 0, 25 passed (58 assertions).
- Reasoned: the divergence is in the safe direction (error where the oracle
  says Valid, never the reverse); LBox < 8 and pre-SOS RST/TEM markers
  rejected without a fixture, fail closed.
- Decided by Maurice: keep AC7 as approved ("behouden voor nu"); an
  amendment, not a code change, would reverse it.

## 2026-09-19 — SPEC-001 amendment 1: AC14 and AC15
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "explain JpegManifestStoreExtractor to me, simply and at length";
  then "yes, add that fixture, and I do not understand the 0xC0 boundary,
  explain it"; then "ja akkoord" on the amendment as proposed.
- Produced: SPEC-001 Scope rule, AC14, AC15, References line, Amendments
  section, two Traceability rows; `bin/make-jpeg-variants.php` two variants;
  `tests/Fixtures/jpeg/{truncated-in-app0,rst-before-sos}.jpg` and their
  README rows and hashes; two tests; `hasLengthField()` replacing the
  `< 0xC0` check (SOI/EOI constants removed); `notes/step-03` "Amendment 1"
  section; `NOTES.md`, `docs/milestones.md`; this entry.
- Measured: the two variants built in the scratchpad and run through
  `c2patool 0.27.22` before the amendment (`Could not parse input JPEG`;
  `No claim found`) and through the then-current extractor (`offset 2`;
  `expected a marker at offset 65537, found A7`); the committed files are
  `cmp`-identical to the measured ones. `spec-check` red on the two empty
  Traceability rows (2 findings) until filled. AC15 red, then green. AC14
  green at once; mutation (probe removed) stayed green under the substring
  assertion, then red under the exact-message assertion — mutant message
  `… at offset 20: wanted 1 bytes, got 0`. Final `composer check` exit 0,
  27 passed (62 assertions).
- Reasoned: T.81 Table B.1 for which markers carry a length field (TEM,
  RST0–7, SOI, EOI do not; 02–BF reserved). Corrected in the note: the
  probe does not prevent a `null` (unreachable without SOS); it names the
  right segment.
- Decided by Maurice: add the fixture; approve amendment 1 as proposed.

## 2026-09-19 — First green CI run
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `926b2f0` and `3438016` to `origin/main`; three
  `docs/milestones.md` rows that still said the CI run was pending; this
  entry.
- Measured: 0 attribution lines in the history before the push. Run
  `35444321627` on `3438016`: conclusion `success`; per job, `composer
  check (PHP 8.3)`, `(PHP 8.4)`, `(PHP 8.5)` each `success` with `Tests:
  27 passed` in the log; `all green` `success`. The first green run of the
  project, and the first in which the 8.3 leg installed at all.
- Decided by Maurice: push.

## 2026-09-19 — Step 04: the signed PNG fixture and its measurement
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat houdt spec2 in?", then "ja, leg stap 04 uit", then "akkoord".
- Produced: `tests/Fixtures/fixture-unsigned.png` (the sister library's
  `fixture.png`), `fixture-signed.png`, `fixture-signed-png.manifest.json`
  (placeholders for key and certificate paths); `bin/make-png-variants.php`
  and ten files under `tests/Fixtures/png/` with their README;
  `notes/step-04-png-fixture.md`; `NOTES.md` row; `docs/milestones.md` M1
  rows; this entry. No `src/` change, no spec yet.
- Measured: `c2patool 0.27.22 fixture-unsigned.png -m <manifest> -o
  fixture-signed.png` (the manifest with real paths lived in the session
  scratch directory and was deleted); `c2patool` on the signed file →
  `Valid`, with `--settings` → `Trusted`, on the unsigned → `No claim
  found`; the chunk walk with a PHP probe (all four CRCs recomputed and
  equal); `caBX` at offset 33, 46,025 bytes, LBox 46,025, store SHA-256
  `1a018eb8…57df`; the ten variants through c2patool (table in the
  README) — notably `crc-wrong.png` → `Valid` and `lbox-differs.png` →
  `Valid`, the changed bytes confirmed with `xxd`; `curl` of c2pa-rs
  `main` `png_io.rs`: the CRC is read and discarded, `caBX` counted (> 1 →
  error), position not checked, LBox not compared. `git ls-files | grep -i
  key` → nothing. `fread($f, 0)` → `ValueError` in PHP 8.5.
- Reasoned: the PNG chunk frame and the type-letter flags from ISO/IEC
  15948; the proposals for SPEC-002 at the end of the note (stricter than
  the oracle on CRC and LBox; extract regardless of position; empty or
  too-short `caBX` an error).
- Decided by Maurice: proceed with step 04 as explained.

## 2026-09-19 — SPEC-002 (draft): PNG `caBX` → manifest store bytes
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "schrijf SPEC-002 als draft".
- Produced: `specs/SPEC-002-png-cabx-extraction.md`, status `draft`, 14
  acceptance criteria, each tied to a step-04 variant and its measured
  c2patool result; `docs/milestones.md` row; this entry. No code, no tests.
- Measured: nothing new; every oracle line cites step 04. `bin/spec-check.php`
  → `spec SPEC-002 draft`, `OK: 3 spec(s), 2 test file(s)`; `composer check`
  exit 0.
- Reasoned: AC6 and AC7 stricter than c2patool (CRC, LBox vs chunk length),
  written next to the criterion; AC8/AC9 extract regardless of position, as
  c2patool, so M4 can give the precise verdict; AC11 treats an empty `caBX`
  as malformed, not absent; AC14 (truncated before `IEND`) has no fixture
  yet — listed as an open question, a blocker for `implemented` only.
- Decided by Maurice: none yet; the draft awaits his approval.

## 2026-09-20 — SPEC-002 approved; the maintainer's first test (AC1), seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Is test 1 in PngManifestStoreExtractorTest goed?" — the
  maintainer had written `tests/Unit/Container/PngManifestStoreExtractorTest.php`
  (constants, three helpers, the AC1 test) himself; then "goedgekeurd, en
  pas jij de vijf punten aan".
- Produced: SPEC-002 → `approved` (own commit `f920553`); five edits to the
  maintainer's file: the missing `use` for `PngManifestStoreExtractor`,
  `?ManifestStoreBytes` as the helper's return type (AC2 needs `null`),
  `/** @return resource */` on `spec002Stream()`, "byte extract" →
  "byte-exact" in the test name, Pint's blank lines; plus the header comment
  and the helper docblock in SPEC-001's style. The assertions and the
  structure are his, unchanged. `docs/milestones.md` row; this entry.
- Measured, before the edits: spec-check `SPEC-002: status draft but …
  carries its group — tests precede approval` (SPEC-000 AC4 firing as
  designed); Pint fail (two fixers); PHPStan 6 findings; Pest `Class
  "PngManifestStoreExtractor" not found` — red for the wrong reason (the
  global namespace). After: spec-check `OK: 3 spec(s), 3 test file(s)`,
  Pint passed, PHPStan 4 findings all `class.notFound` on the namespaced
  extractor, Pest `1 failed` on `Provemark\C2paVerifier\Container\
  PngManifestStoreExtractor not found` — red for the right reason.
- Reasoned: the review itself (the five points and what not to change).
- Decided by Maurice: SPEC-002 approved as drafted, all fourteen criteria
  and the three open questions as proposed; the five fixes applied by
  Claude.

## 2026-09-20 — The SPEC-002 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "kan je test 2 schrijven?", "en test 3", "Waarom de exception
  message hex code?", "laat het zo, en test 4", "laat het zo, en test 5",
  "maak alle tests" — one test at a time with an explanation, then the rest.
- Produced: AC2–AC14 in `tests/Unit/Container/PngManifestStoreExtractorTest.php`
  (15 tests in all; AC11 has two), the `ContainerException` import;
  `truncated-between-chunks.png` in `bin/make-png-variants.php` and
  `tests/Fixtures/png/` with its README row and hash; `docs/milestones.md`
  row; this entry. No `src/` change.
- Measured: the new variant is 33 bytes ending on `IHDR`'s last CRC byte
  (`xxd`), `c2patool 0.27.22` → `PNG out of range`; regenerating changed no
  other file. The two `caBX` offsets in `two-cabx.png` walked with a probe:
  33 and 46,070. `vendor/bin/pest --group=SPEC-002` → **15 failed**, every
  one on `Class "Provemark\C2paVerifier\Container\PngManifestStoreExtractor"
  not found`; `spec-check` `OK: 3 spec(s), 3 test file(s)`; PHPStan only
  `class.notFound` and its consequences.
- Reasoned: exact phrases for the messages the criteria name (`stored CRC
  83278C6A, computed 83278C6B`, `LBox 46026 differs from the chunk length
  46025`, `length 4 is shorter than the 8-byte box header`, `length 46025
  exceeds the limit of 1000`, `offsets 33 and 46070`); AC3's expected
  signature in hex because the bytes are not printable and found bytes are
  untrusted; substring matches on offsets kept as in SPEC-001, to be
  tightened once the wording exists.
- Decided by Maurice: keep AC3's hex message; keep AC4's substring match;
  Claude writes AC6–AC14.

## 2026-09-20 — Step 05: the PNG extractor (SPEC-002 implemented)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Schrijf PngManifestStoreExtractor af" — the maintainer had
  created `src/Container/PngManifestStoreExtractor.php` with the namespace
  and an empty class.
- Produced: the body of that class (`final readonly`, `maxChunkLength`,
  `extract()`, `readExactly()`, `skip()`, `tell()`, `hex()`); SPEC-002 →
  `implemented` with Traceability, the AC14 open question resolved;
  `tests/Fixtures/png/README.md` SPEC-002 column; `notes/step-05-png-extractor.md`;
  `NOTES.md` row; `docs/milestones.md` row; this entry.
- Measured: first run 14 passed, 1 failed — AC14: `unexpected end of file
  inside the chunk at offset 8` where `offset 33` was expected, because the
  probe copied from the JPEG extractor cannot tell "ends inside the chunk"
  from "ends exactly after it". After replacing the probe with an
  end-of-file look-up: `composer check` exit 0, **42 passed (93
  assertions)**, spec-check `OK: 3 spec(s), 3 test file(s)`, PHPStan `No
  errors`, Deptrac 0 violations.
- Reasoned: LBox before CRC (AC10 names the cause), limit before the LBox
  read (AC12); the JPEG probe's same imprecision left alone (no criterion,
  not this step) and flagged for the shared stream reader when WebP comes.
- Decided by Maurice: build step 05b ("Schrijf … af" after the step was
  proposed).

## 2026-09-20 — CI green on SPEC-002
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `6a4bcb8`…`d5368aa` (six commits) to `origin/main`; this
  entry.
- Measured: before the push, 0 attribution lines in the history and no
  tracked file matching `key`. Run `35492160497` on `d5368aa`: conclusion
  `success`; `composer check (PHP 8.3)`, `(PHP 8.4)`, `(PHP 8.5)` each
  `success` with `Tests: 42 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-20 — Step 06: the signed WebP fixture and its measurement
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat is stap 6?", then "akkoord".
- Produced: `tests/Fixtures/fixture-unsigned.webp` (the sister library's
  `fixture.webp`), `fixture-signed.webp`, `fixture-signed-webp.manifest.json`
  (placeholders); `bin/make-webp-variants.php` and fifteen files under
  `tests/Fixtures/webp/` with their README; `notes/step-06-webp-fixture.md`;
  `NOTES.md` row; `docs/milestones.md` M1 rows; this entry. No `src/`
  change, no spec yet.
- Measured: a probe signing in the scratch directory first (to confirm
  c2patool 0.27.22 signs WebP at all; deleted), then the fixture with the
  recorded command (the manifest with real paths in the scratch directory,
  deleted); `Valid` / `Trusted` / `No claim found`; the RIFF walk with a PHP
  probe: header size equal to file − 8, `VP8L` at 12, `C2PA` at 312 with
  length 100,635 (odd, pad byte present, walk ends exactly at the file
  length), LBox 100,635, store SHA-256 `5062cb0a…3999`; fifteen variants
  through c2patool (table in the README); `curl` of c2pa-rs `main`
  `riff_io.rs`: `read_c2pa` returns on the first `C2PA`, never checks the
  form type, walks within the header's size. `git ls-files | grep -i key`
  → nothing.
- Reasoned: the RIFF frame and pad rule from the RIFF/WebP container
  specifications; the proposals for SPEC-003 at the end of the note (error
  on two `C2PA`, on a non-`WEBP` form type, on LBox ≠ length; extract
  regardless of position; the RIFF-size and pad-byte questions left open).
- Decided by Maurice: proceed with step 06 as explained.

## 2026-09-20 — SPEC-003 (draft): WebP RIFF `C2PA` → manifest store bytes
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "beide fout, schrijf SPEC-003 als draft" — the RIFF-size and
  pad-byte questions from step 06 both decided as errors.
- Produced: `specs/SPEC-003-webp-riff-extraction.md`, status `draft`, 16
  criteria; one more variant, `chunk-overruns-file.webp` (`C2PA` length
  +1,000 with a correct header size — the only truncation shape AC5's
  header check does not catch), in `bin/make-webp-variants.php` and the
  README; `docs/milestones.md` row; this entry. No code, no tests.
- Measured: the new variant through `c2patool 0.27.22` → `RIFF chunk
  declared size exceeds file size`; regenerating changed no other file;
  `pad-missing.webp` header size 100,947 = file − 8 (so AC12, not AC5,
  fires on it); `spec-check` `OK: 4 spec(s), 3 test file(s)`; `composer
  check` exit 0.
- Reasoned: the header-size check first (AC5, AC16) so that every
  truncated or padded file is one error naming both numbers; AC4 (form
  type), AC7 (two chunks), AC9/AC10 (LBox) stricter than the oracle, each
  with the oracle's behaviour next to it; the shared stream reader left to
  its own step after this spec.
- Decided by Maurice: RIFF size ≠ file length → error; pad byte missing or
  non-zero → error. The draft awaits his approval.

## 2026-09-20 — SPEC-003 approved; its tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, maak alle tests".
- Produced: SPEC-003 → `approved` (own commit `559bf4a`);
  `tests/Unit/Container/WebpManifestStoreExtractorTest.php`, 21 tests for
  16 criteria (AC5 has four, AC11 and AC12 two each); `docs/milestones.md`
  row; this entry. No `src/` change.
- Measured: the numbers the messages name, walked with a probe — the
  second `C2PA` of `two-c2pa.webp` at 100,956; header sizes 100,949 / 304 /
  100,948 / 100,948 against file lengths 100,956 / 100,956 / 1,320 / 312.
  `vendor/bin/pest --group=SPEC-003` → **21 failed**, every one on
  `Class "Provemark\C2paVerifier\Container\WebpManifestStoreExtractor" not
  found`; `spec-check` `OK: 4 spec(s), 4 test file(s)`; PHPStan only
  `class.notFound` and its consequences.
- Reasoned: message phrases for the criteria (`RIFF size 100949 in the
  header, 100948 bytes in the file` — the file length minus the 8-byte
  header, the number RIFF's size field promises; `chunk at offset 312
  declares 101635 bytes`; `pad byte at offset 100955 is FF, not 00`);
  the found form type shown as text when it is printable ASCII, as SPEC-003
  AC4 asks it to be named.
- Decided by Maurice: SPEC-003 approved as drafted.

## 2026-09-20 — Step 07: the WebP extractor (SPEC-003 implemented); M1 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja ga verder" on step 07b.
- Produced: `src/Container/WebpManifestStoreExtractor.php`; SPEC-003 →
  `implemented` with Traceability; `tests/Fixtures/webp/README.md` SPEC-003
  column; `notes/step-07-webp-extractor.md`; `NOTES.md` row;
  `docs/milestones.md` (SPEC-003 row, M1 marked done); this entry.
- Measured: first run 20 passed, 1 failed — AC16, `ftell` at the file end
  because the size comparison threw before the stream was put back after
  the file-end seek; repositioned first, then `composer check` exit 0,
  **63 passed (139 assertions)**, spec-check `OK: 4 spec(s), 4 test
  file(s)`, PHPStan `No errors`, Deptrac 0 violations.
- Reasoned: the size check before the walk, so the loop's end is the file's
  end and the overrun check (AC6) is the only remaining truncation shape;
  the found form type shown as text only when all four bytes are printable
  ASCII; the shared stream reader named as the next step before M2.
- Decided by Maurice: build step 07b.

## 2026-09-20 — CI green on M1
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `3ed0111`…`e4da806` (five commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`. Run `35493241785` on `e4da806`: conclusion `success`;
  `composer check (PHP 8.3)`, `(PHP 8.4)`, `(PHP 8.5)` each `success` with
  `Tests: 63 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-20 — Step 08: one stream reader (SPEC-004 implemented; SPEC-001 amendment 2)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak de gedeelde stream-reader" — answered first with the spec,
  as the rules require; then "goedgekeurd, maak alle tests".
- Produced: `specs/SPEC-004-stream-reader.md` (draft → approved →
  implemented, own commits); SPEC-001 amendment 2 (AC16, AC14's message);
  `truncated-between-segments.jpg` in `bin/make-jpeg-variants.php` and the
  README; `tests/Unit/Container/StreamReaderTest.php` (7 tests) and the
  AC16 test; `src/Container/StreamReader.php`; the three extractors moved
  onto it, their private helpers removed; Traceability in SPEC-001/002/004;
  `notes/step-08-stream-reader.md`; `NOTES.md`; `docs/milestones.md`; this
  entry.
- Measured: the new JPEG variant through `c2patool 0.27.22` → `Could not
  parse input JPEG`, and through the old extractor → `inside the segment at
  offset 2` (the imprecision); regenerating changed no other file. Red: 7 +
  2 (commit `36172c2`). After the class alone: 6 green, AC1 red on the
  copies. After the move: `grep fread|fseek|ftell` over the three
  extractors → nothing; `composer check` exit 0, **71 passed (164
  assertions)**, spec-check `OK: 5 spec(s), 5 test file(s)`.
- Reasoned: `readUpTo()` added beyond the API sketch (three callers need a
  short read; recorded in SPEC-004 Open questions and the note); `end()`'s
  two seeks per skip left unmeasured.
- Decided by Maurice: SPEC-004 and amendment 2 approved as proposed.

## 2026-09-20 — CI green on SPEC-004
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `0139922`, `36172c2`, `ed81e84` to `origin/main`; this
  entry.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`. Run `35493634964` on `ed81e84`: conclusion `success`;
  `composer check (PHP 8.3)`, `(PHP 8.4)`, `(PHP 8.5)` each `success` with
  `Tests: 71 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-20 — Step 09: the manifest store from the inside (M2 measurement)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg de meetstap voor M2 uit", then "akkoord voor stap 09" (with
  two side questions answered in between: why ISO/IEC 19566-5 is
  paywalled — CHF 135, measured on iso.org — and what each standard in
  that table is).
- Produced: `notes/step-09-manifest-store-inside.md`; `NOTES.md` row;
  `docs/milestones.md` M2 table (step 09 done, SPEC-005/006/007 planned);
  this entry. No `src/` change, no spec, no fixture yet. Two throw-away
  probes and `spomky-labs/cbor-php` 3.4.2 lived in the session scratch
  directory only.
- Measured: the three stores extracted with our own extractors (hashes
  equal to steps 02/04/06); the JUMBF tree of each (8 `jumb`, 8 `jumd`, 4
  `cbor`, `bfdb`+`bidb`, depth 4, every walk ending on its LBox; toggles
  3 and 19; the private box is `c2sh`, 16 bytes); the CBOR of all 12
  blobs walked over the raw encoding and cross-checked with cbor-php —
  major types 0/2/3/4/5/6/7, additional info ≤ 25, tag 18 once, zero
  indefinite lengths, floats, negatives; the COSE_Sign1 with a `null`
  (detached) payload, protected header keys 1 (−7) and 33 (2 certs,
  651 + 622 bytes), 10,932 bytes of `pad`, 64-byte signature; the leaf
  certificate parsed with `openssl_x509_parse`; `c2patool --detailed` on
  the PNG compared field for field (claim: our 7 keys + derived
  `claim_version`; hash.data exclusion `start 33, length 46037` = the
  `caBX` chunk with frame); `c2pa-org/public-testfiles` listed via the
  GitHub API (2.2 image dirs empty; legacy 1.4: 26 JPEGs, legend read;
  licence CC BY-SA 4.0; commit `22beccc0`); `adobe-20220124-C.jpg` fetched
  to scratch, extracted by our SPEC-001 code (51,118 bytes), c2patool
  `Valid`, claim v1, `timeStamp.validated`; its tree and CBOR measured
  (a `json` box, x5chain and sigTst in the *unprotected* header, 3 certs,
  512-byte RSA signature, depth 7, still no indefinite/float/negative).
- Reasoned: the proposed shape of M2 (three specs) and the fixture
  proposal at the end of the note; toggle bits 2 and 3 from the text.
- Decided by Maurice: proceed with step 09. Pending: whether to add
  `adobe-20220124-C.jpg` (CC BY-SA 4.0) as a fixture.

## 2026-09-20 — First public test file added; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, voeg de fixture toe, push maar en lees de CI-run".
- Produced: `tests/Fixtures/public-testfiles/adobe-20220124-C.jpg` (from
  `c2pa-org/public-testfiles` at commit `22beccc07570`, unchanged) with a
  README carrying the CC BY-SA 4.0 attribution and the measured facts; a
  paragraph in `tests/Fixtures/README.md`; this entry.
- Measured: the committed file is `cmp`-identical to the copy measured in
  step 09; SHA-256 `75a8da33…`; `composer check` exit 0 (no test uses it
  yet — that is SPEC-007's job).
- Decided by Maurice: add the fixture; push.

## 2026-09-20 — CI green after step 09 and the public fixture
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: pushed `5a708d7` and `3c49882` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`. Run `35496464128` on `3c49882`: conclusion `success`;
  PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 71 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-005 (draft): JUMBF, the manifest store as a tree of boxes
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat is het volgende dat gedaan moet worden?", "leg SPEC-005 uit",
  then "akkoord, beide zoals je adviseert, schrijf SPEC-005 als draft".
- Produced: `specs/SPEC-005-jumbf-box-tree.md`, status `draft`, 17
  criteria; `docs/milestones.md` row; this entry. No code, no tests, no
  fixtures.
- Measured: C2PA 2.4 downloaded as HTML (1,065,169 bytes) into the scratch
  directory and read as text — §11.1.2–§11.1.4.4 and §8.4.2.3 quoted in
  the explanation and cited in the spec (the fetch tool could not hold the
  page). Before writing AC5: SHA-256 over each assertion superbox's
  payload (contents without the 8-byte header) of the PNG store,
  base64 → exactly the three `hash` values in the claim's
  `created_assertions` / `gathered_assertions` as `c2patool --detailed`
  prints them (`Cxd9Xp…`, `ECufvn…`, `O1ACO/…`). The Adobe store's UUIDs
  listed: the same C2PA UUIDs plus `json` (`6a736f6e…`). `spec-check` →
  `OK: 6 spec(s), 5 test file(s)`; `composer check` exit 0.
- Reasoned: `UnknownBox` for unknown type UUIDs (the spec's "shall skip"
  kept as a tree node so M4 can still hash it); errors for `brob`,
  `c2cm`, `c2um`; the default limits (16, 4,096); the hex-formatter
  placement left open (Jumbf is a leaf layer).
- Decided by Maurice: unknown boxes kept as `UnknownBox`; compressed and
  update manifests an error now, own spec later. The draft awaits the
  variant measurement and his approval.

## 2026-09-21 — Step 10: the SPEC-005 variants, measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe de meetstap voor de varianten".
- Produced: `bin/make-jumbf-variants.php`; 23 `.bin` stores and 23 `.png`
  carriers under `tests/Fixtures/jumbf/` with a README carrying the
  c2patool column; SPEC-005 draft updated (AC3 32-byte salt, oracle notes
  on AC7/10/12/15, the 20-byte salt as a grown box, References, the
  blocking open question resolved); `notes/step-10-jumbf-variants.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: the script checks the extracted store's length and hash before
  editing; the grown variants and `unknown-uuid` read back with the
  step-09 probe (20- and 32-byte salts, every superbox ending on its
  LBox; `depth-17` 17 levels after correcting 18); `c2patool 0.27.22` on
  all 23 `.png` files — 14 errors, 4 `Invalid` (label `/`, label U+0001:
  `claim.multiple`; salt-20, salt-32: `hashedURI.mismatch` +
  `dataHash.mismatch`), 3 **`Valid`** (`root-label`, `root-lbox-plus-one`,
  `toggles-bit5`), 1 error on `unknown-uuid` (`could not create valid
  JUMBF for claim`). PHPStan on the script: 7 findings (`hex2bin` →
  `string|false`), fixed; Pint 3 fixers, fixed; hashes unchanged after the
  fixes; `composer check` exit 0.
- Reasoned: the `unknown-uuid` error is the claim's (SPEC-007), not the
  box's (SPEC-005 keeps it as `UnknownBox`); the three `Valid`s are
  divergences in the safe direction; c2patool's `unexpected end of file`
  messages read as "read past the fault" without opening `jumbf_io.rs`.
- Decided by Maurice: do the measurement step. SPEC-005 now awaits his
  approval.

## 2026-09-21 — SPEC-005 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-005 → `approved`; `docs/milestones.md` row; this entry;
  pushed `54ad8c1`, `b620c37` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`; `spec-check` `OK: 6 spec(s), 5 test file(s)`. The CI
  run: see the next entry.
- Decided by Maurice: SPEC-005 approved as drafted after step 10, with the
  two non-blocking open questions left open.

## 2026-09-21 — CI green after SPEC-005's approval
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35571033890` on `b9f8a28f`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 71 passed`; `all green`
  `success`. The 46 new fixture files and the variants script pass PHPStan
  and Pint on all three versions.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-005 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `tests/Unit/Jumbf/JumbfParserTest.php`, 19 tests for 17
  criteria (AC3 and AC16 have two each), with helpers that take the
  stores through the M1 extractors, read the step-10 variants, count a
  tree (superboxes, description boxes, content boxes by type, unknown
  boxes, nesting depth with the root at 1) and list labels;
  `docs/milestones.md` row; this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-005` → **19 failed**, every one
  on `Class "Provemark\C2paVerifier\Jumbf\JumbfParser" not found`;
  `spec-check` `OK: 6 spec(s), 6 test file(s)`; PHPStan findings all
  downstream of the missing classes.
- Reasoned: the message phrases the criteria will be held to (`offset
  33026: LBox 0`, `offset 32831 ends at 33036, past its parent, which
  ends at 33026`, `label 63 32 70 61 2F … contains a character that is
  not permitted` — the label as hex, never raw; `compressed manifests
  (c2cm) are not supported`; `depth 17 exceeds the limit of 16`; `box 11
  exceeds the limit of 10 boxes`); depth counted as superbox nesting with
  the root at 1, so the step-09 tree is depth 4 and the synthetic store
  depth 17; `ContentBox::$offset` is the box's offset, its data starts 8
  bytes on.
- Decided by Maurice: Claude writes all the tests.

## 2026-09-21 — Step 11: the JUMBF parser (SPEC-005 implemented); SPEC-004 amendment 1
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw de parser" (including the `Support` layer as
  proposed).
- Produced: `src/Support/Bytes.php` and the `Support` layer in
  `deptrac.yaml`; `StreamReader::hex()` and the WebP `printable()` moved
  there, the JPEG extractor's inline hex routed through it, the SPEC-004
  AC5 test renamed to `Bytes::hex()`, SPEC-004 amendment 1 recorded;
  `src/Jumbf/{JumbfParser,JumbfWalk,Superbox,DescriptionBox,ContentBox,
  UnknownBox,JumbfException}.php`; SPEC-005 → `implemented` with
  Traceability, its hex open question resolved;
  `notes/step-11-jumbf-parser.md`; `NOTES.md`; `docs/milestones.md`; this
  entry.
- Measured: first run of the parser 18 passed, 1 failed (AC10: the root
  bounded by the store gave the overrun message); after reading the root
  header unbounded, 19 green; PHPStan one finding (unused `$maxDepth` in
  `JumbfWalk`), removed; Deptrac 0 violations with the new layer; `composer
  check` exit 0, **90 passed (287 assertions)**.
- Reasoned: `JumbfWalk` as a small mutable helper so `JumbfParser` stays
  `readonly`; one shared store string per tree instead of a copy per node;
  unknown content-box types kept as `UnknownBox` (SPEC-005's third open
  question, "keep").
- Decided by Maurice: build step 11b with the `Support` layer.

## 2026-09-21 — CI green on SPEC-005
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `47f9ded` and `731a79f` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`. Run `35572440777` on `731a79f`: conclusion `success`;
  PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 90 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-006 (draft): CBOR, the measured subset
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg SPEC-006 uit", then "akkoord, beide zoals je adviseert,
  schrijf SPEC-006 als draft".
- Produced: `specs/SPEC-006-cbor-decoder.md`, status `draft`, 15
  criteria; `docs/milestones.md` row; this entry. No code, no tests, no
  fixtures.
- Measured: C2PA 2.4's text searched for its CBOR requirements — the claim
  (§10.3) and every standard assertion "shall comply with the Core
  Deterministic Encoding Requirements of CBOR (RFC 8949, clause 4.2.1)";
  RFC 8949 fetched from the RFC Editor (185,226 bytes) and Appendix A
  (the example table) and Appendix F (well-formedness errors) read; the
  vectors in AC4–AC10 are copied from them, not from memory. `spec-check`
  `OK: 7 spec(s), 6 test file(s)`; `composer check` exit 0.
- Reasoned: the subset from step 09's inventory; integers beyond PHP's int
  an error rather than a float; UTF-8 checked on text strings (RFC §3.1);
  deterministic encoding not enforced on input (a writer's obligation;
  the signature covers the bytes as they are) — left as an open question
  to measure against c2patool.
- Decided by Maurice: `CborBytes` as a separate type for byte strings; all
  tags passed through as `CborTag`. The draft awaits the measurement step
  and his approval.

## 2026-09-21 — Step 12: the CBOR values recorded, four faults measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, doe de meetstap".
- Produced: `tests/Fixtures/cbor/` — sixteen `<store>--<label>.json` files
  with the decoded values, `bin/make-cbor-vectors.php`, four `.cbor` and
  four `.png` variants, a README with the measurements; SPEC-006 draft
  updated (AC6/AC7/AC13 oracle notes and the two `.cbor` cases, the two
  open questions resolved, References); `notes/step-12-cbor-vectors.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: the sixteen boxes located with the SPEC-005 parser and decoded
  with cbor-php 3.4.2 in the scratch directory (two API mismatches in the
  throw-away script fixed on the way: `MapObject` iterates `MapItem`s); the
  four variants inspected by bytes (`9f a2 63 75 … ff 73 67`) and through
  cbor-php (three decode, the duplicate key refused); `c2patool 0.27.22`
  on the four PNG carriers: indefinite array → `Invalid`
  `claimSignature.mismatch`; float → `Error: claim could not be converted
  from CBOR`; duplicate key → `Error: unknown algorithm`; non-shortest int
  → `Invalid` `assertion.hashedURI.mismatch`. `composer check` exit 0.
- Reasoned: c2pa-rs reads indefinite lengths, duplicate keys and
  non-shortest integers (the failures are all downstream, in the crypto);
  SPEC-006 stays stricter on the first two (the format requires it) and
  not on the third (consistent with the oracle); the float measurement
  proves only a type error and is recorded as such.
- Decided by Maurice: do the measurement step. SPEC-006 now awaits his
  approval.

## 2026-09-21 — SPEC-006 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-006 → `approved`; `docs/milestones.md` row; this entry;
  pushed `7c8a34c`, `c72b896` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked file
  matching `key`; `spec-check` `OK: 7 spec(s), 6 test file(s)`. The CI
  run: see the next entry.
- Decided by Maurice: SPEC-006 approved as drafted after step 12.

## 2026-09-21 — CI green after SPEC-006's approval; the key check sharpened
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35573418733` on `0dead7de`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 90 passed`; `all green`
  `success`. The pre-push `git ls-files | grep -ci key` returned 2 for the
  first time — `tests/Fixtures/cbor/claim-duplicate-key.{cbor,png}`, a
  file *name*, not key material; `grep -iE "\.key$"` returns nothing.
  From now on the pre-push check is `git ls-files | grep -iE '\.key$'`
  (private keys) — `*.pem` are public certificates and allowed under
  `tests/Fixtures/README.md`.
- Reasoned: a substring check on "key" was too coarse once fixture names
  started describing faults; the file-extension check is what
  `.gitignore`'s `*.key` line protects.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-006 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `tests/Unit/Cbor/CborDecoderTest.php`, 16 tests for 15
  criteria, with helpers that cut each recorded box out of the store at
  its recorded offset (checking the recorded SHA-256), render the
  decoder's output in the recorded JSON form (`$bytes`, `$map`, `$tag`),
  and hold the RFC 8949 Appendix A/F vectors as hex; `docs/milestones.md`
  row; this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-006` → **16 failed**, every one
  on `Class "Provemark\C2paVerifier\Cbor\CborDecoder"` (or `CborBytes`)
  `not found`; `spec-check` `OK: 7 spec(s), 7 test file(s)`; PHPStan
  findings all downstream of the missing classes. The recorded files hold
  no empty map, so the render helper's "an empty PHP array is a list" is
  safe for AC2.
- Reasoned: the message phrases the criteria will be held to (`integer at
  offset 0 does not fit a 64-bit signed integer`, `indefinite length at
  offset N is not supported`, `float at offset N is not supported`,
  `simple value 23 (undefined) at offset 0`, `additional information 28
  at offset 0 is reserved`, `break at offset 2`, `unexpected end of input
  at offset N`, `1 byte(s) remain after the value, which ended at offset
  1`, `text string at offset 0 is not valid UTF-8: C3 28`, `duplicate map
  key "a" at offset 5`, `depth 33 exceeds the limit of 32`, `array at
  offset 0 declares 25 items, above the limit of 10`, `byte string at
  offset 0 needs 4294967296 bytes, 0 available`); the AC4 rows compared
  with `toEqual` so `CborBytes`/`CborTag` compare by value.
- Decided by Maurice: Claude writes all the tests.

## 2026-09-21 — Step 13: the CBOR decoder (SPEC-006 implemented)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw de decoder".
- Produced: `src/Cbor/{CborDecoder,CborBytes,CborTag,CborException}.php`;
  SPEC-006 → `implemented` with Traceability (and one hex typo in AC13
  fixed); three fixes in the test file (int-coerced hex keys, a
  miscounted offset, type narrowing); `notes/step-13-cbor-decoder.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: first run 13 passed, 3 failed (all test-file mistakes);
  second run 1 failed (`a2000000`: duplicate reported before truncation —
  the duplicate check moved after the value); PHPStan 29 + 1 findings
  resolved by narrowing and prose; `composer check` exit 0, **106 passed
  (528 assertions)**.
- Reasoned: the order "value, then duplicate check" so the RFC's
  truncation reading wins; the `"1"`/`1` key-collision refusal; integers
  beyond 2⁶³−1 detected through `unpack('J')` reading back negative.
- Decided by Maurice: build step 13b.

## 2026-09-21 — CI green on SPEC-006
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `67a2d56` and `1cd449f` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked `*.key`.
  Run `35574264542` on `1cd449f`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 106 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-007 (draft): the claim and the manifest
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg SPEC-007 uit", then "akkoord, beide zoals je adviseert,
  schrijf SPEC-007 als draft".
- Produced: `specs/SPEC-007-claim-and-manifest.md`, status `draft`, 14
  criteria; `docs/milestones.md` row; this entry. No code, no tests, no
  new fixtures, no composer change yet.
- Measured: C2PA 2.4 §10.2.1 (the `claim-map` and `claim-map-v2` CDDL),
  §10.2.2, §10.2.3 read from the downloaded text; the sister library's
  `ManifestStoreParser` (which JSON keys it reads: `active_manifest`,
  `manifests`, `claim_generator_info`, `signature_info`, `assertions[].label/data`,
  `validation_status`) and `ManifestReport` (actions matched by the label
  prefix `c2pa.actions`); Packagist lists `provemark/content-credentials`
  v0.15.1; `c2patool 0.27.22` default JSON for the PNG and the Adobe
  file: manifest keys, `claim_generator_info` always a list, `assertions`
  without `c2pa.hash.data` and without the thumbnail (a separate
  `thumbnail` field), the v1 `c2pa.actions` label rendered as
  `c2pa.actions.v2`, `claim_generator` string and `format` for v1.
  `spec-check` `OK: 8 spec(s), 7 test file(s)`; `composer check` exit 0.
- Reasoned: `claim_version` from the box label; v1 `claim_generator_info`
  optional against the 2.4 CDDL (the only deliberate leniency, with the
  measured reason); URI resolution rules from the two measured forms;
  labels kept as stored in the JSON view (the sister parser matches the
  prefix, so accessors agree either way).
- Decided by Maurice: v1 without `claim_generator_info` is accepted; the
  sister library becomes a dev dependency for the equivalence test.

## 2026-09-21 — Step 14: c2patool's JSON recorded; the SPEC-007 variants measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja doe die stap".
- Produced: `tests/Fixtures/c2patool/{jpg,png,webp,adobe-20220124-C}.json`;
  `bin/make-claim-variants.php` (with a definite-length CBOR walker to cut
  map pairs); fifteen `.bin` and `.png` under `tests/Fixtures/claim/` with
  a README; SPEC-007 draft updated (oracle notes on AC8–AC14, References,
  the blocking open question resolved); `notes/step-14-claim-variants.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: `c2patool 0.27.22` default JSON on the four fixtures (all
  `Valid`); every variant parsed with the SPEC-005 parser (all fifteen
  trees intact); c2patool on the fifteen carriers — 11 errors, 3
  `Invalid` (`assertion-store-label` → `claim.multiple`; `hash-as-text` →
  `hashedURI.mismatch`; `json-broken` → `assertion.json.invalid` +
  `assertion.required.missing`), 0 `Valid`. PHPStan on the script: 3
  findings fixed; hashes unchanged; `composer check` exit 0.
- Reasoned: SPEC-007 stricter than c2pa-rs on a mistyped `hash` and a
  mislabelled assertion store; broken JSON is a status code for c2patool
  and an error for this parse layer — the Verifier layer must map it.
- Decided by Maurice: do the measurement step. SPEC-007 now awaits his
  approval.

## 2026-09-21 — SPEC-007 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-007 → `approved`; `docs/milestones.md` row; this entry;
  pushed `e87176c`, `ea38990` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked `*.key`;
  `spec-check` `OK: 8 spec(s), 7 test file(s)`. The CI run: next entry.
- Decided by Maurice: SPEC-007 approved as drafted after step 14.

## 2026-09-21 — CI green after SPEC-007's approval
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35575268917` on `9c4102ff`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 106 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-007 tests, seen red; the sister library as a dev dependency
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `composer require --dev provemark/content-credentials:^0.15`
  (v0.15.1 locked, plus `php-http/discovery` 1.20.0 and three PSR
  interface packages it pulls in; `composer.lock` is gitignored, so only
  `composer.json` changed); `tests/Unit/Manifest/ManifestStoreTest.php`,
  14 tests for 14 criteria; `docs/milestones.md` row; this entry. No
  `src/` change.
- Measured: the install (above); the sister parser reads the recorded
  c2patool JSON of the PNG — `hasManifest` true, `isAiGenerated` false,
  `digitalSourceTypes` `[…/algorithmicMedia]`, `declaredSpecVersion` null
  — so AC6's oracle side works before our side exists;
  `vendor/bin/pest --group=SPEC-007` → **14 failed**, every one on
  `Class "Provemark\C2paVerifier\Manifest\ManifestStore" not found`;
  `spec-check` `OK: 8 spec(s), 8 test file(s)`; PHPStan findings all
  downstream of the missing classes; `composer check` red on those, as
  intended.
- Reasoned: the message phrases (`claim (version 2) is missing the
  required field signature`, `… does not resolve to a box`, `… is not in
  the assertion store`, `… resolves to an unknown box (UUID ffffffff-…)`,
  `hashed URI …: hash is text, not a byte string`, `manifest …: 2 claim
  boxes, expected one`, `the store holds no manifest`, `assertion
  stds.schema-org.CreativeWork: invalid JSON`); the AC6 accessor list from
  the sister's `spec019Accessors()` restricted to what M2 knows.
- Decided by Maurice: Claude writes all the tests; the dev dependency
  (decided earlier today).

## 2026-09-21 — Step 15: the Manifest layer (SPEC-007 implemented); M2 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw de Manifest-laag".
- Produced: `src/Manifest/{ManifestStore,Manifest,Claim,Assertion,HashedUri,
  EmbeddedFile,ManifestException}.php`; SPEC-007 → `implemented` with
  Traceability, the require-dev open question resolved; two `assert`s in
  the test file; `notes/step-15-manifest-layer.md`; `NOTES.md`;
  `docs/milestones.md` (SPEC-007 row, M2 marked done); this entry.
- Measured: first run **14 passed**, AC6 included — our JSON and
  c2patool's through the sister library's `fromJson()` give equal
  `hasManifest`/`isAiGenerated`/`digitalSourceTypes`/`softwareAgents`/
  `declaredSpecVersion` for all four fixtures; PHPStan 3 + 1 findings
  resolved (an always-false guard removed, two test offsets narrowed, a
  narrowing branch restructured); `composer check` exit 0, **120 passed
  (632 assertions)**, Deptrac 0 violations.
- Reasoned: cross-manifest URIs refused until M7; a tag inside assertion
  data rendered as its content in the JSON view; a non-thumbnail embedded
  file rendered with base64 bytes.
- Decided by Maurice: build step 15b.

## 2026-09-21 — CI green on M2
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `d7551c9` and `908cccf` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked `*.key`.
  Run `35576013965` on `908cccf`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 120 passed`, each installing
  `provemark/content-credentials (v0.15.1)` from Packagist; `all green`
  `success`. The AC6 equivalence test runs on CI without Docker or a
  network call during the test itself.
- Decided by Maurice: push.

## 2026-09-21 — Step 16: the four signatures verified by hand; cose-lib measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg de meetstap voor M3 uit", then "ja akkoord".
- Produced: `bin/make-cose-variants.php`, three `.bin` + `.png` under
  `tests/Fixtures/cose/` with a README; `notes/step-16-cose-signature.md`;
  `NOTES.md`; `docs/milestones.md` (M3 table); this entry. No `src/` or
  `composer.json` change; the probe, the throw-away RSA key (deleted) and
  cose-lib 4.8.2 lived in the scratch directory only.
- Measured: C2PA 2.4 §13.2.1–13.2.6 and the x5chain clauses read; the
  four COSE_Sign1 structures decoded with our own code; the Sig_structure
  built and verified with `openssl_verify` — ES256 ×3 valid (R‖S → DER),
  PS256 (Adobe) valid because the leaf key's SPKI is `rsassaPss` and
  OpenSSL applies PSS for that key type (`openssl_pkey_get_details` type
  −1; `openssl_public_decrypt` refuses the key); one claim byte flipped →
  invalid ×4; cross-fixture → invalid; a plain-RSA PSS signature made
  with OpenSSL → `openssl_verify` invalid, manual EMSA-PSS valid, v1.5
  the reverse; cose-lib: 3 packages / 2.5 MB, ES256 = the same
  `openssl_verify` call, PS256 via brick/math + EMSA-PSS, **cannot read
  the Adobe certificate**; c2patool on the three variants →
  `claimSignature.mismatch` ×3. PHPStan/Pint on the script clean;
  `composer check` exit 0.
- Reasoned: the two-path PS256 design; accepting an unprotected x5chain
  as c2patool does; three M3 specs; the ADR-0001 amendment proposal.
- Decided by Maurice: do the measurement step. Pending: the ADR-0001
  amendment (COSE written here on `ext-openssl`).

## 2026-09-21 — ADR-0001 amendment 1; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, amendeer ADR-0001, push maar en lees de CI-run".
- Produced: `docs/adr/ADR-0001-dependencies.md` — status "accepted,
  amended 2026-09-21", the COSE line of the Decision replaced, an
  Amendments section with the original decision, the measurements of step
  16 and the amended decision; two consequences of the original closed
  (CBOR measured against cbor-php; `ext-mbstring` now has call sites);
  `docs/milestones.md` row; this entry; pushed `ada82ee` and this commit.
- Measured: `grep -rn "mb_" src` → 2 call sites; before the push, 0
  attribution lines and no tracked `*.key`. The CI run: next entry.
- Decided by Maurice: ADR-0001 amended — COSE_Sign1 verification written
  here on `ext-openssl`, `cose-lib` as reference reading only.

## 2026-09-21 — CI green after step 16 and the ADR amendment
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35577079598` on `2388663e`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 120 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-008 (draft): COSE_Sign1, the structure and the headers
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg SPEC-008 uit", then "akkoord, beide zoals je adviseert,
  schrijf SPEC-008 als draft".
- Produced: `specs/SPEC-008-cose-sign1-structure.md`, status `draft`, 12
  criteria; `docs/milestones.md` row; this entry. No code, no tests, no
  new fixtures.
- Measured: C2PA 2.4 §14.5 and the `sigTst`/`pad` clauses read; the
  `Sig_structure` of all four fixtures built with the step-16 encoder and
  hashed (PNG 1,895 B `065a22da…`, JPEG 1,895 B `c80e74eb…`, WebP 1,896 B
  `f47dba5f…`, Adobe 602 B `1a33b3e7…`); the Adobe protected header is 4
  bytes `a1 01 38 24`, its `sigTst` token 5,951 bytes, its `pad` 6,457;
  `spec-check` `OK: 9 spec(s), 8 test file(s)`; `composer check` exit 0.
- Reasoned: the header lookup order and "33 wins"; the detached-payload
  rule including the empty byte string; the limits; the single-function
  encoder with shortest-form lengths as the one CBOR the verifier writes.
- Decided by Maurice: a missing `x5chain` is an error and an unprotected
  one is accepted (with the step-16 reasoning); the supported-algorithm
  list belongs to SPEC-009. The draft awaits the variant measurement and
  his approval.

## 2026-09-21 — Step 17: the SPEC-008 variants measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja doe die stap".
- Produced: `bin/make-cose-variants.php` extended (a splice helper, a
  shortest-form byte-string head, three whole-header replacements);
  eleven new `.bin` + `.png` under `tests/Fixtures/cose/`, the README
  rewritten with all fourteen rows; SPEC-008 draft updated (oracle notes
  on AC7–AC11, References, the blocking open question resolved);
  `notes/step-17-cose-variants.md`; `NOTES.md`; `docs/milestones.md`; this
  entry.
- Measured: every variant parsed as a JUMBF tree; each checked at the
  CBOR level for the fault intended (one rebuilt: `a2` → `82` gave
  trailing bytes, `a2` → `84` gives a clean list); c2patool on the eleven
  carriers — `payload-present` **`Valid`**, five structural faults `could
  not generate a trusted time stamp`, three chain faults `could not find
  signing certificate chain`, the broken leaf `COSE error parsing
  certificate`, `double-label` `claimSignature.mismatch`; PHPStan one
  finding on the script, fixed, outputs byte-identical; `composer check`
  exit 0.
- Reasoned: c2pa-rs's timestamp-labelled message is its COSE parse
  failure surfacing early; AC11 rests on §14.5, not on an observable
  oracle.
- Decided by Maurice: do the measurement step. SPEC-008 now awaits his
  approval.

## 2026-09-21 — SPEC-008 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-008 → `approved`; `docs/milestones.md` row; this entry;
  pushed `b4adc36`, `81d90d5` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked `*.key`;
  `spec-check` `OK: 9 spec(s), 8 test file(s)`. The CI run: next entry.
- Decided by Maurice: SPEC-008 approved as drafted after step 17.

## 2026-09-21 — CI green after SPEC-008's approval
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run; and, in passing, "is c2pa-rs
  then not entirely correct?" — answered in conversation, summarised
  here because it bears on how the oracle is used: the divergences
  measured so far (steps 03, 05, 07, 10, 12, 14, 17) are all cases where
  c2pa-rs *reads on* past a fault the text forbids and lets the crypto or
  the hash binding catch it, or fails with a message from the wrong code
  path; none is a wrong `Valid` on a file whose bytes were tampered with.
  The oracle is trusted for verdicts, not for messages or for structural
  strictness.
- Produced: this entry.
- Measured: run `35578144778` on `f118edfb`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 120 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-008 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `tests/Unit/Cose/CoseSign1Test.php`, 12 tests for 12 criteria,
  with helpers that reach a fixture's or a variant's active manifest
  through SPEC-005/007, read a certificate's CN with `openssl_x509_parse`,
  and build synthetic COSE_Sign1 bytes for the limit case;
  `docs/milestones.md` row; this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-008` → **12 failed**, every one
  on `Class "Provemark\C2paVerifier\Cose\CoseSign1" not found`;
  `spec-check` `OK: 9 spec(s), 9 test file(s)`.
- Reasoned: the message phrases (`expected tag 18 (COSE_Sign1_Tagged),
  found tag 19` / `found an untagged array`; `expected four items, found
  3`; `the payload must be detached (nil); an empty byte string does not
  count`; `the protected header is not a map`; `the protected header has
  no alg (label 1)`; `alg under the string label "alg" is not allowed`;
  `no x5chain in either header bucket`; `the leaf certificate is not an
  X.509 certificate`; `x5chain is empty`; `chain of 3 certificates
  exceeds the limit of 2`; `certificate of 20000 bytes exceeds the limit
  of 16384`); AC6 checks the encoder both by its bytes and by decoding
  the result with SPEC-006.
- Decided by Maurice: Claude writes all the tests.

## 2026-09-21 — Step 18: CoseSign1 (SPEC-008 implemented)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw CoseSign1".
- Produced: `src/Cose/{CoseSign1,CoseException}.php`; SPEC-008 →
  `implemented` with Traceability, the open questions resolved and the
  `otherHeaders` reading recorded; two test-file fixes (AC5's prefix
  length, AC11's expected keys); `notes/step-18-cose-sign1.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: first run 8 passed, 3 failed, 1 warning — AC5 (test cut 20
  bytes for an 18-byte prefix), AC4/AC11 (`otherHeaders` definition:
  everything but labels 1 and 33), the warning from `openssl_x509_read`
  on the broken leaf (now caught through a scoped error handler and the
  OpenSSL error queue drained); PHPStan six `chr()` findings → `pack('C')`;
  `composer check` exit 0, **132 passed (730 assertions)**, Deptrac 0
  violations.
- Reasoned: the unreachable large-length branches of the encoder; the
  error-queue drain on principle.
- Decided by Maurice: build step 18b.

## 2026-09-21 — CI green on SPEC-008
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `452ddbc` and `e5e9873` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked `*.key`.
  Run `35579159736` on `e5e9873`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 132 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-009 (draft): verifying the claim signature
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "scrijf spec009".
- Produced: `specs/SPEC-009-signature-verification.md`, status `draft`, 11
  criteria; `docs/milestones.md` row; this entry. No code, no tests, no
  fixtures.
- Measured: the COSE identifiers confirmed in cose-lib's source (ES256 −7,
  ES384 −35, ES512 −36, PS256 −37, PS384 −38, PS512 −39, EdDSA −8);
  OpenSSL's curve names `prime256v1`/`secp384r1`/`secp521r1`;
  `OPENSSL_ALGO_SHA384`/`SHA512` present; on PHP 8.5 `ext-openssl`
  signs and verifies Ed25519 with digest `0` (an in-memory throw-away
  key), and `sodium_crypto_sign_verify_detached` verifies the same
  signature with the last 32 bytes of the 44-byte SPKI; `spec-check`
  `OK: 10 spec(s), 9 test file(s)`; `composer check` exit 0.
- Reasoned: `true`/`false`/`CoseException` as the three outcomes; the
  two PSS paths by key type (step 16); EdDSA via sodium first, OpenSSL
  second, else an error; the key-fits-algorithm table from §13.2.1; the
  list of synthetic vectors the measurement step must produce.
- Decided by Maurice: none yet; the draft awaits the vector step and his
  approval.

## 2026-09-21 — Step 19: the SPEC-009 vectors, and what they found
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja doe die stap".
- Produced: `bin/make-signature-vectors.php`; fourteen JSON vectors under
  `tests/Fixtures/signatures/` with a README; SPEC-009 draft updated
  (long-form DER length in Scope and AC10, the PSS-parameter refusal and
  the three outcomes of `openssl_verify` in Scope, AC7 extended,
  References, the blocking open question resolved);
  `notes/step-19-signature-vectors.md`; `NOTES.md`; `docs/milestones.md`;
  this entry.
- Measured: OpenSSL 3.6.3; every vector self-verified by OpenSSL in the
  script; keys deleted (printed); every vector re-verified in PHP through
  the step-16 paths — `es512-p521` returned −1 until the DER `SEQUENCE`
  length was written in long form (then 1, flipped byte 0);
  `ps384-under-rsapss-sha256-key` → `openssl_verify(SHA-384)` −1 and
  SHA-256 1; `ps256-rsa2048-v15` → `openssl_verify` 1, EMSA-PSS false;
  `es256-p256k1` and `ps256-rsa1024` verify mathematically (1 / true);
  `eddsa-ed25519` → sodium true, `openssl_verify(0)` 1; PHPStan eleven
  findings on the script (a closure's docblock), fixed with a named
  function; `composer check` exit 0.
- Reasoned: the salt-length convention; PHP 8.3/8.4 Ed25519 support left
  to CI.
- Decided by Maurice: do the measurement step. SPEC-009 now awaits his
  approval.

## 2026-09-21 — SPEC-009 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-009 → `approved`; `docs/milestones.md` row; this entry;
  pushed `0b0183f`, `31cfaa2` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked `*.key`;
  `spec-check` `OK: 10 spec(s), 9 test file(s)`. The CI run: next entry.
- Decided by Maurice: SPEC-009 approved as drafted after step 19.

## 2026-09-21 — CI green after SPEC-009's approval
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35580128105` on `b7588cae`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 132 passed`; `all green`
  `success`. The vector script passes PHPStan and Pint on all three.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-009 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `tests/Unit/Cose/SignatureVerifierTest.php`, 11 tests for 11
  criteria, with helpers that load a vector's JSON into a `CoseSign1`
  through SPEC-008 (`d2 84 <protected> a0 f6 <signature>`), flip a claim
  byte, and reach the fixtures and `cose/` variants through SPEC-005/007;
  `docs/milestones.md` row; this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-009` → **11 failed**, on
  `Class "Provemark\C2paVerifier\Cose\SignatureVerifier"` (9) and
  `EcdsaSignature` (1) `not found` — the vectors themselves parse through
  `CoseSign1::fromBytes()` before the missing class is reached;
  `spec-check` `OK: 10 spec(s), 10 test file(s)`.
- Reasoned: the message phrases (`key does not fit ES256 (alg -7): EC key
  on secp256k1 … §13.2.1`, `alg -65535 is not supported`, `EdDSA cannot
  be verified: neither ext-sodium nor OpenSSL Ed25519 …`); AC8 tests the
  OpenSSL-only Ed25519 path as `true` — CI on PHP 8.3/8.4 is the
  measurement of whether that holds there; AC10 tests `EcdsaSignature::toDer`
  directly, including the P-521 long form.
- Decided by Maurice: Claude writes all the tests.

## 2026-09-21 — Step 20: SignatureVerifier (SPEC-009 implemented)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw SignatureVerifier" (after "kan een hacker wat met
  die c2pa-rs bug?", answered in conversation: no forgery — the signature
  covers the claim box's bytes whatever the payload field holds; the rule
  guards against ambiguity between verifiers, not against forgery).
- Produced: `src/Cose/{SignatureVerifier,EcdsaSignature,PublicKey,RsaPss,
  OpenSsl}.php`; SPEC-009 → `implemented` with Traceability, the open
  question resolved and the two added classes recorded; one test-file
  fix (a DER length miscounted in AC10); `notes/step-20-signature-verifier.md`;
  `NOTES.md`; `docs/milestones.md`; this entry.
- Measured: first run 10 passed, 1 failed (the test's arithmetic: 38, not
  37); PHPStan two findings fixed; `composer check` exit 0, **143 passed
  (802 assertions)**, Deptrac 0 violations; AC8's OpenSSL-only Ed25519
  path `true` on PHP 8.5.8 / OpenSSL 3.6.3.
- Reasoned: key classification by SPKI OID; the RSA upper bound without a
  vector; `OpenSsl::quiet()` on principle for every `openssl_*` call.
- Decided by Maurice: build step 20b.

## 2026-09-21 — CI on SPEC-009: PHP 8.3 cannot verify Ed25519 through ext-openssl
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run".
- Produced: pushed `2b645a6` and `e41686c`; after the run, AC8's test
  rewritten to encode the measured boundary, SPEC-009 amendment 1 (a
  measurement, no criterion changed), `composer.json` `suggest` for
  `ext-sodium` reworded, `notes/step-20` updated; this entry; pushed
  again.
- Measured: run `35581104498` on `e41686c`: PHP 8.4 and 8.5 `success`,
  **PHP 8.3 `failure`** — `142 passed, 1 failed`: AC8's OpenSSL-only path
  threw `EdDSA cannot be verified: neither ext-sodium nor OpenSSL Ed25519
  support is available on this PHP`; the sodium path passed on 8.3. Locally
  after the change: `composer check` exit 0, 143 passed. The next run is
  in the next entry.
- Reasoned: the verifier behaved as specified (a named exception, never a
  silent `false`); the test had asserted the 8.4+ behaviour everywhere.
  The boundary is now a tested fact, not a comment.
- Decided by Maurice: push.

## 2026-09-21 — CI green on SPEC-009, all three PHP versions
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35581284766` on `f383c0bf`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 143 passed`; `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-21 — Composer download cache on CI
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ik zie nu veel installs van content_credentials op packagist,
  komt dit door ons?" — yes: every CI job installed it fresh (no cache in
  `ci.yml`), 12 runs × 3 jobs today alone; then "ja, voeg de cache toe,
  push maar en lees de CI-run".
- Produced: `.github/workflows/ci.yml` — Composer's `cache-files-dir`
  cached with `actions/cache@v4`, keyed on OS, PHP version and the hash
  of `composer.json`, with a restore-key prefix per version; the comment
  records why. This entry. Infrastructure, no spec: nothing about the
  verifier's behaviour changes.
- Measured: `grep cache .github/workflows/ci.yml` → nothing before; 12
  runs on 2026-09-21 (`gh run list`), 7 on 2026-09-20 since the
  dependency was added — about 60 Packagist downloads from this CI. The
  first run after the change is a miss (it fills the cache); the second
  should hit: next entries.
- Reasoned: the cache holds archives only; resolution still runs fresh
  because `composer.lock` is not committed.
- Decided by Maurice: add the cache.

## 2026-09-21 — CI with the cache: the filling run
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35581674251` on `194b743f`: conclusion `success`, PHP
  8.3 / 8.4 / 8.5 each `143 passed`; per job `Cache not found for input
  keys: composer-Linux-php8.x-8a61b732…` then `Cache saved with key …` —
  the expected miss that fills the cache. The next run must restore it;
  that is the measurement of whether the Packagist downloads stop.
- Decided by Maurice: add the cache; push.

## 2026-09-21 — CI with the cache: the first hit
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run 35581790139 on a9e7d924 (the push of the previous log entry):
  conclusion `success`, 143 passed on each PHP; `Cache restored from
  key: composer-Linux-php8.x-8a61b732…` in all three jobs; the string
  `Downloading` appears in none of them — the sister library and every
  other package came from the restored archive cache. From this run on,
  our CI no longer counts as downloads on Packagist.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-010 (draft): the report, status codes verbatim
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg SPEC-010 uit", then "akkoord, alle drie zoals je adviseert,
  schrijf SPEC-010 als draft".
- Produced: `specs/SPEC-010-report-claim-signature.md`, status `draft`,
  10 criteria, with SPEC-007 amendment 1 and SPEC-008/009 amendment 1
  (status codes on the exceptions) defined inside it; `docs/milestones.md`
  row; this entry. No code, no tests.
- Measured: C2PA 2.4 §15.2.2's table rows for the twelve codes (meaning
  and box) and §15.6/§15.7's procedure read from the downloaded text;
  c2patool's recorded PNG JSON: `validation_status` holds failures and
  informational only, successes sit under
  `validation_results.activeManifest.success`, each `{code, url,
  explanation}`, url `self#jumbf=/c2pa/<label>/c2pa.signature`; and the
  PNG carries the failure `signingCredential.untrusted` with state
  `Valid` — kept for M5; the sister parser reads `validation_status[].code`.
  `spec-check` `OK: 11 spec(s), 10 test file(s)`; `composer check` exit 0.
- Reasoned: the exception-to-code table; `general.error` only where §15
  has no word; an empty report is `Invalid`; `checks_performed` as the
  one key c2patool lacks, so a partial report cannot pass for a verdict.
- Decided by Maurice: key-does-not-fit → `signingCredential.invalid`;
  structural COSE faults → `general.error` with the message; `Valid`
  stays internal until the Verifier layer's spec, with the checks named.

## 2026-09-21 — Step 21: c2patool's JSON for three variants (SPEC-010's oracle)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja doe die stap".
- Produced: `tests/Fixtures/c2patool/variants/{claim-title-changed,
  signature-changed,json-broken}.json` with a README; SPEC-010 draft
  updated (AC7 compares the code, not the url, with the reason; the
  blocking open question resolved; References);
  `notes/step-21-report-oracle.md`; `NOTES.md`; `docs/milestones.md`; this
  entry.
- Measured: three `c2patool 0.27.22` runs saved unchanged; the mismatch
  urls equal the absolute signature URI; the `assertion.json.invalid` url
  is the bare label `stds.schema-org.CreativeWork` while the
  `hashedURI.mismatch` on the same box has the absolute URI.
- Reasoned: c2patool's bare label read as an inconsistency; SPEC-010
  keeps the absolute form.
- Decided by Maurice: do the measurement step. SPEC-010 now awaits his
  approval.

## 2026-09-21 — SPEC-010 approved; push
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "goedgekeurd, push maar en lees de CI-run".
- Produced: SPEC-010 → `approved`; `docs/milestones.md` row; this entry;
  pushed `bae5bda`, `132df08`, `f50c801` and this commit to `origin/main`.
- Measured: before the push, 0 attribution lines and no tracked `*.key`;
  `spec-check` `OK: 11 spec(s), 10 test file(s)`. The CI run: next entry.
- Decided by Maurice: SPEC-010 approved as drafted after step 21.

## 2026-09-21 — CI green after SPEC-010's approval
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (same request) read the CI run.
- Produced: this entry.
- Measured: run `35583334608` on `70228815`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 143 passed`, each with
  `Cache restored`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — The SPEC-010 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak alle tests".
- Produced: `tests/Unit/Report/ReportTest.php`, 10 tests for 10 criteria
  — the fixtures and variants through SPEC-001/2/3 → 005 → 007 → the
  check; the step-19 vectors through a `checkBytes($cose, $claim, $url)`
  entry next to `check(Manifest)` (an addition to the sketch, for inputs
  that have no manifest); the step-12 CBOR variants spliced into the PNG
  store's claim box for `claim.cbor.invalid`; the sister library's
  `validationStatusCodes()` / `validationState()` on our `toArray()`
  merged into SPEC-007's store array; `docs/milestones.md` row; this
  entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-010` → **10 failed**, every one
  on a missing class (`ClaimSignatureCheck` ×5, `StatusCode` ×2,
  `ValidationStatus` ×2, `ValidationResult` ×1); `spec-check` `OK: 11
  spec(s), 11 test file(s)`.
- Reasoned: AC9 compares the whole array except the explanation text of
  the success entry (ours, not c2patool's); AC10 pins the twelve strings
  sorted, and "an empty report is Invalid".
- Decided by Maurice: Claude writes all the tests.

## 2026-09-21 — Step 22: the Report layer (SPEC-010 implemented); M3 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw de Report-laag".
- Produced: `src/Report/{StatusCode,ValidationState,ValidationStatus,
  ValidationResult}.php`; `src/Cose/ClaimSignatureCheck.php`;
  `ManifestException` and `CoseException` with a `StatusCode`, set at
  every throw site in `ManifestStore`, `Manifest`, `Claim`, `CoseSign1`,
  `PublicKey`, `SignatureVerifier`; SPEC-010 → `implemented` with
  Traceability; amendment sections in SPEC-007, SPEC-008 and SPEC-009;
  four test-file fixes (three `toContain()` message arguments, one sort
  order) and type narrowing; `notes/step-22-report-layer.md`;
  `NOTES.md`; `docs/milestones.md` (M3 marked done); this entry.
- Measured: first run 6 passed, 4 failed (all test-side: Pest's
  variadic `toContain`, `mismatch` < `missing`); PHPStan 21 + 1 findings
  resolved; `composer check` exit 0, **153 passed (938 assertions)**,
  Deptrac 0 violations. AC1/AC2: our code and url equal c2patool's
  recorded JSON for the four fixtures and the two one-byte variants;
  AC9: the sister parser reads our `toArray()`.
- Reasoned: `checks_performed` in every array; an empty report is
  `Invalid`; the structural COSE faults left at `general.error`.
- Decided by Maurice: build step 22b.

## 2026-09-21 — CI green on M3
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ja, push maar en lees de CI-run" (after "wat zou de zusterrepo
  hier al mee kunnen?" — answered in conversation: a third reader that
  reads without judging, `validationState()` withheld until M4/M5; not
  before the repository is public).
- Produced: pushed `a00c969` and `2ab1463` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked `*.key`.
  Run `35584423141` on `2ab1463`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 153 passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — Step 23: the hash binding measured before M4
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg de meetstap voor M4 uit", then "ja akkoord".
- Produced: `bin/make-binding-variants.php`, `tests/Fixtures/binding/`
  (5 file-level variants, 8 store-level `.bin` + `.png`, README with
  every c2patool verdict), `tests/Fixtures/c2patool/variants/{pixel-changed,
  exclusions-overlap}.json` and its README, `notes/step-23-binding-measured.md`,
  `NOTES.md`, `docs/milestones.md` (M4 table), this entry. No `src/`
  change, no spec.
- Measured: a throw-away probe (not committed) on M2's classes — every
  hashed URI matches and the streaming SHA-256 minus the exclusions
  matches `c2pa.hash.data` for all four fixtures; the exclusion holds the
  store plus 32/12/8/12 bytes of framing. `c2patool 0.27.22` on the
  thirteen variants: file-level edits → `assertion.dataHash.mismatch`
  only; assertion edits → `assertion.hashedURI.mismatch` and the data
  hash still evaluated (`pad` outside the hash); `hash-missing` and
  `assertion-undeclared` → a hard error, no JSON; a first `start 34`
  shift matched because the swapped bytes were both `00` — variant
  corrected to `start 32`. / Reasoned: §15.4, §15.10.1.2, §15.10.3,
  §15.12.1, §13.1 read from the 2.4 text; the codes for SPEC-011/012
  listed in the note.
- Decided by Maurice: the measurement step as explained.

## 2026-09-21 — CI green on step 23
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar en lees de CI-run".
- Produced: pushed `e293b6c` to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines and no tracked `*.key`.
  Run `35586595620` on `e293b6c`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 153 passed`, Composer cache restored
  on all three (no downloads); `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-011 draft: the hashed-URI check
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Kan je verder gaan met het project nu?" — the three SPEC-011
  choices from the previous session recapped; "akkoord op alle drie".
- Produced: `specs/SPEC-011-hashed-uri-check.md` (draft, ten criteria),
  the M4 row in `docs/milestones.md`, this entry. No `src/` change.
- Measured: nothing new — the spec rests on step 23's measurements
  (`notes/step-23-binding-measured.md`, `tests/Fixtures/binding/README.md`)
  and the step-14 JSON of the four fixtures; `php bin/spec-check.php`
  → `OK: 12 spec(s), 11 test file(s)`. / Reasoned: §8.4.2.3, §13.1,
  §15.4.2, §15.10.3 as read in step 23; the eight new variants AC3–AC8
  need are listed as an open question for the tests-first step, to be
  measured through c2patool before any test is written.
- Decided by Maurice: (1) report every entry and continue after a
  mismatch; (2) `assertion.undeclared` also for `UnknownBox` children of
  the assertion store; (3) a non-empty `redacted_assertions` →
  `general.error` until M7.

## 2026-09-21 — SPEC-011 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-011-hashed-uri-check.md` status `approved`, the
  M4 row in `docs/milestones.md`, this entry.
- Measured: `php bin/spec-check.php` → OK. / Reasoned: nothing.
- Decided by Maurice: SPEC-011 approved as drafted, including SPEC-007
  amendment 2 and the Deptrac arrow `Hash` → `Jumbf`.

## 2026-09-21 — Step 24a: the SPEC-011 variants made and measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 24a" — the eight variants SPEC-011 AC3–AC8
  name, built and run through c2patool before any test.
- Produced: `bin/variant-helpers.php` (the step-23 helpers, shared),
  `bin/make-binding-variants.php` (requires them; output unchanged),
  `bin/make-hashed-uri-variants.php`, 16 files under
  `tests/Fixtures/binding/` (+ README rows), 6 JSONs under
  `tests/Fixtures/c2patool/variants/` (+ README rows),
  `notes/step-24-hashed-uri-variants.md`, `NOTES.md`,
  `docs/milestones.md`, this entry. No `src/` change, no test.
- Measured: the step-23 script re-run after the helper move — identical
  SHA-256 lines, no fixture changed. A throw-away probe on M2's classes:
  every variant parses as the spec assumes. `c2patool 0.27.22` on the
  nine PNGs (`tools/c2patool <png>` in the sister repository): see the
  note's table — `hashed-uris-two-changed` reports both mismatches,
  `uri-alg-sha384` three matches, `hashed-uri-truncated` a mismatch (a
  report); `assertion-duplicate-label`, `assertion-undeclared-unknown-uuid`
  and `claim-alg-missing` exit 1 with no report; `claim-alg-sha1` three
  `.mismatch`; `claim-redacted` `assertion.action.redacted`. Two extra
  redaction variants (not committed): redacting the thumbnail gives no
  status at all; redacting an actions box in another manifest gives
  `assertion.action.redacted`. / Reasoned: no criterion contradicted;
  three divergences kept (undeclared/duplicate/missing-alg as codes, a
  bad claim-level alg as `algorithm.unsupported`); AC8's `general.error`
  confirmed as the fail-closed choice because c2patool does not notice a
  "redacted" box that is still present.
- Decided by Maurice: step 24a as explained.

## 2026-09-21 — Step 24b: the SPEC-011 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 24b".
- Produced: `tests/Unit/Hash/HashedUriCheckTest.php` — ten tests, one per
  criterion, `->group('SPEC-011')`, own helpers (`spec011*`), the c2patool
  JSONs of steps 14/23/24 as oracle for code and url; AC10 uses a
  `checkEntry(Manifest, HashedUri)` seam, the counterpart of SPEC-010's
  `checkBytes()`; `docs/milestones.md`, this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-011` → `10 failed (8
  assertions)`: nine `Class "Provemark\C2paVerifier\Hash\HashedUriCheck"
  not found`, AC9 `Failed asserting that two arrays are identical` (the
  enum has twelve cases, not fifteen). `composer check`: Pint passes,
  PHPStan reports only consequences of the missing class and the three
  missing enum cases; `bin/spec-check.php` → `OK: 12 spec(s), 12 test
  file(s)`. / Reasoned: SPEC-010's AC10 test asserts the enum's exact
  twelve values and will go red when SPEC-011 adds three; it is updated
  in the implementation commit, where the enum changes.
- Decided by Maurice: step 24b as explained.

## 2026-09-21 — Step 25: SPEC-011 implemented, the hashed-URI check
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 25".
- Produced: `src/Hash/HashedUriCheck.php` (`check()`, `checkEntry()`,
  private `entry()`); `src/Report/StatusCode.php` (+3 cases,
  `isSuccess()` for two); `src/Manifest/Manifest.php` (`$assertionStore`
  public — SPEC-007 amendment 2, recorded there); `deptrac.yaml` (`Hash`
  → `Jumbf`); `tests/Unit/Report/ReportTest.php` AC10 (the twelve
  present, the exact fifteen left to SPEC-011 AC9 — SPEC-010 amendment
  1, recorded there); SPEC-011 → `implemented` with Traceability;
  `notes/step-25-hashed-uri-check.md`, `NOTES.md`, `docs/milestones.md`,
  this entry.
- Measured: `composer check` → Pint passed, PHPStan `[OK] No errors`,
  Deptrac `Violations 0, Allowed 147`, Pest `163 passed (1101
  assertions)` — the ten SPEC-011 tests green on the first run after
  being red in step 24b; `bin/spec-check.php` → `OK: 12 spec(s), 12 test
  file(s)`. / Reasoned: identity rather than label for "undeclared";
  `hash_equals` as habit; the digests in the explanation as the added
  value over c2patool's line.
- Decided by Maurice: step 25 as explained.

## 2026-09-21 — CI green on SPEC-011
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `921ce0f..0ea6db7` (five commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  `gh repo view --json visibility` → `PRIVATE`. Run `35621588330` on
  `0ea6db7`: conclusion `success`; PHP 8.3 / 8.4 / 8.5 each `success`
  with `Tests: 163 passed` (1099 assertions on 8.3 — the two Ed25519
  assertions SPEC-009 amendment 1 skips there — 1101 on 8.4 and 8.5),
  Composer cache restored on all three; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — SPEC-012 draft: the data-hash check
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "ga door met SPEC-012 als draft".
- Produced: `specs/SPEC-012-data-hash-check.md` (draft, ten criteria),
  the M4 row in `docs/milestones.md`, this entry. No `src/` change.
- Measured: nothing new — the spec rests on step 23's probe and table,
  step 02's gap variant, and the step-14/23 c2patool JSON (all four
  fixtures carry `assertion.dataHash.match` under `success`, checked with
  `jq`); `php bin/spec-check.php` → `OK: 13 spec(s), 12 test file(s)`.
  / Reasoned: §18.5, §15.10.1.2, §15.12.1, §15.4.2, §13.1 as read in
  step 23; the exact-range rule for the store's exclusion (stricter than
  c2patool's literal reading, same verdict on every measured variant);
  `ManifestStoreBytes::$ranges` as the way the Container layer tells the
  check where the store is; the twelve new variants listed as an open
  question for the tests-first step.
- Decided by Maurice: none yet — the draft awaits his reading.

## 2026-09-21 — SPEC-012 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-012-data-hash-check.md` status `approved`, the
  M4 row in `docs/milestones.md`, this entry.
- Measured: `php bin/spec-check.php` → OK. / Reasoned: nothing.
- Decided by Maurice: SPEC-012 approved as drafted — the exact-range rule
  for the store's exclusion, `ManifestStoreBytes::$ranges` as the
  SPEC-001/002/003 amendment, the first informational code, the Deptrac
  arrow `Hash` → `Container`, and the hashed-URI ordering deferred to the
  Verifier layer.

## 2026-09-21 — Step 26a: the store's range and the SPEC-012 variants measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 26a".
- Produced: `bin/make-data-hash-variants.php`, 24 files under
  `tests/Fixtures/binding/` (+ README rows), 7 JSONs under
  `tests/Fixtures/c2patool/variants/` (+ README rows), SPEC-012
  amendment 1 (AC8 and Scope item 1: the manifest's url; boxes counted,
  not labels), `notes/step-26-data-hash-variants.md`, `NOTES.md`,
  `docs/milestones.md`, this entry. No `src/` change, no test.
- Measured: a throw-away range probe on the four fixtures and the gap
  JPEG — merged piece ranges equal the assertion's exclusion exactly on
  all four, two ranges on the gap file. A parse probe on the twelve
  variants caught three script faults (exclusion not shrunk with the
  store, the sha384 hash written 16 bytes too far, the claim's LBoxes
  not shifted by a longer label) before c2patool ran. `c2patool 0.27.22`
  on the twelve PNGs: `exclusion-extra`/`exclusions-unsorted`
  `dataHash.match` + informational; `alg-missing`/`alg-sha384`
  `dataHash.match`; three shape faults and `hard-binding-missing`/`-bmff`
  exit 1 with no report; `hash-as-text` and `exclusions-too-many`
  decode and mismatch; `hard-bindings-two` `assertion.multipleHardBindings`
  with the manifest's url. `composer check` → all green, 163 passed
  (the script under Pint/PHPStan). / Reasoned: the missing-binding url
  by analogy with the measured multiple-binding url; `.malformed` kept
  for `hash-as-text` and the exclusion bound where c2patool is looser.
- Decided by Maurice: step 26a as explained. Amendment 1 made under the
  spec's first Open question ("amends the criterion before the tests"),
  for his confirmation.

## 2026-09-21 — Step 26b: the SPEC-012 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 26b".
- Produced: `tests/Unit/Hash/DataHashCheckTest.php` — ten tests, one per
  criterion, `->group('SPEC-012')`, own helpers (`spec012*`); AC1 asserts
  the four fixtures' `$ranges` and flips the WebP pad byte in a temp
  copy; AC9 writes a 48 MiB temp file in 1 MiB chunks and bounds the
  peak-memory growth; SPEC-012 amendment 2 (AC4: `validation_status`
  holds failures only); `docs/milestones.md`, this entry. No `src/`
  change.
- Measured: `vendor/bin/pest --group=SPEC-012` → `10 failed (3
  assertions)`: eight `Class "Provemark\C2paVerifier\Hash\DataHashCheck"
  not found`, AC1 `Failed asserting that null is identical to Array`
  (`$ranges` does not exist), AC10 `Failed asserting that two arrays are
  identical` (fifteen cases, not twenty-one); `bin/spec-check.php` →
  `OK: 13 spec(s), 13 test file(s)`. With `jq` on the recorded JSON:
  `validation_status` of `exclusion-extra.json` is
  `[signingCredential.untrusted, claimSignature.mismatch]` — the
  informational is under `activeManifest.informational` only, which
  contradicts SPEC-010's description of the shape. / Reasoned: the
  shape must be c2patool's because the sister library's
  `validationCodes()` reads `validation_status`; `toArray()` changes in
  the implementation commit as SPEC-010 amendment 2.
- Decided by Maurice: step 26b as explained. Amendment 2 for his
  confirmation.

## 2026-09-21 — Step 27: SPEC-012 implemented, the data-hash check; M4 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 27".
- Produced: `src/Hash/DataHashCheck.php`; `src/Container/ManifestStoreBytes.php`
  (`$ranges`, merged in the constructor) and the three extractors
  (SPEC-001/002/003 amendment, recorded in each); `src/Report/StatusCode.php`
  (+6, `isInformational()` real); `src/Report/ValidationResult.php`
  (`validation_status` failures only; `Valid` needs a success — SPEC-010
  amendment 2, recorded there, Scope text adjusted); `deptrac.yaml`
  (`Hash` → `Container`); `tests/Unit/Report/ReportTest.php` AC10 and
  `tests/Unit/Hash/HashedUriCheckTest.php` AC9 widened (SPEC-011
  amendment 1); `tests/Unit/Hash/DataHashCheckTest.php` corrected (three
  variadic `toContain()` calls; AC1's pad-byte clause — SPEC-012
  amendment 3); SPEC-012 → `implemented` with Traceability;
  `notes/step-27-data-hash-check.md`, `NOTES.md`, `docs/milestones.md`
  (M4 done), this entry.
- Measured: first run `4 failed, 6 passed` — three test faults (Pest's
  variadic `toContain()`, again), one AC1 clause SPEC-003 makes
  impossible (`pad byte at offset 100955 is 01, not 00`), and one code
  fault (informational alone came out `Valid`). After: `composer check`
  → Pint passed, PHPStan `[OK] No errors`, Deptrac `Violations 0`, Pest
  `173 passed (1342 assertions)`; AC9's 48 MiB file under 4 MiB peak
  growth in 0.13 s; `bin/spec-check.php` → `OK: 13 spec(s), 13 test
  file(s)`. / Reasoned: `Valid` = a success and no failure; the
  exact-range rule's messages name the store's range and the nearest
  exclusion; the digests in a mismatch's explanation.
- Decided by Maurice: step 27 as explained. Amendment 3 and SPEC-010
  amendment 2's second half (`Valid` needs a success) for his
  confirmation.

## 2026-09-21 — CI green on M4
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" (and, in the same breath, "en dan b" — the Verifier
  layer next; its explanation was given, SPEC-013 awaits "akkoord").
- Produced: pushed `0644ba2..fb9b3a0` (six commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  `gh repo view --json visibility` → `PRIVATE`. Run `35624439126` on
  `fb9b3a0`: conclusion `success`; PHP 8.3 / 8.4 / 8.5 each `success`
  with `Tests: 173 passed` (1340 assertions on 8.3, 1342 on 8.4/8.5 —
  the Ed25519 pair, as before); `all green` `success`.
- Decided by Maurice: push; the Verifier layer before M5.

## 2026-09-21 — SPEC-013 draft: the Verifier
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "en dan b" (the Verifier layer before M5), then "akkoord,
  schrijf SPEC-013 als draft".
- Produced: `specs/SPEC-013-verifier.md` (draft, ten criteria), the row
  in `docs/milestones.md`, this entry. No `src/` change.
- Measured: `c2patool 0.27.22` on `fixture-unsigned.{jpg,png,webp}` →
  `Error: No claim found`; on `jpeg/not-a-jpeg.bin` → `Error:
  Unsupported file type`; on `binding/pad-nonzero.png` →
  `validation_status` `[signingCredential.untrusted,
  assertion.hashedURI.mismatch]` (no data-hash failure). With `jq` on
  the recorded JSON: after `claimSignature.mismatch` c2patool still
  reports `assertion.hashedURI.mismatch` and `assertion.dataHash.mismatch`
  (`hashed-uri-truncated.json`) — it does not stop at a broken signature;
  the sister `ManifestReport`'s accessor names read from its source; `pest --parallel` (2,439 passed, 1 skipped).
  `php bin/spec-check.php` → `OK: 14 spec(s), 13 test file(s)`. /
  Reasoned: the order from §15.3; continuing after a signature failure
  (the explanation earlier this session said "stop" — the measurement
  says the oracle continues, and a failure on top of a failure changes
  no verdict, so the draft continues); the skip after a hashed-URI
  mismatch as decided in SPEC-011; "no manifest" as `Invalid` without
  statuses, an unknown format as `general.error`; AC10's normalisation
  table from the divergences SPEC-011/012 recorded.
- Decided by Maurice: the Verifier layer before M5; the draft awaits his
  reading.

## 2026-09-21 — SPEC-013 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-013-verifier.md` status `approved`, the row in
  `docs/milestones.md`, this entry.
- Measured: `php bin/spec-check.php` → OK. / Reasoned: nothing.
- Decided by Maurice: SPEC-013 approved as drafted — continuing after a
  broken signature (the oracle's behaviour), the data-hash skip after a
  hashed-URI mismatch, "no manifest" as `Invalid` without statuses,
  SPEC-007 amendment 3, AC10's normalisation table.

## 2026-09-21 — Step 28: the SPEC-013 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 28" (after a side question on why
  the project verifies but never signs — answered in conversation, no
  file changed).
- Produced: `tests/Unit/Verifier/VerifierTest.php` — ten tests, one per
  criterion, `->group('SPEC-013')`; the corpus of 22 recorded c2patool
  JSONs mapped to their carriers; AC10's normalisation as the spec
  states it, printing file / ours / theirs on failure; SPEC-013
  amendment 1 (AC10's subset list); `docs/milestones.md`, this entry.
  No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-013` → `10 failed (0
  assertions)`, all `Class "Provemark\C2paVerifier\Verifier\Verifier"
  not found`; Pint passes; PHPStan reports only the unknown classes;
  `bin/spec-check.php` → `OK: 14 spec(s), 14 test file(s)`. With `jq`
  while writing AC10: on `hashed-uri-changed` and
  `hashed-uris-two-changed` c2patool's `assertion.dataHash.match` is a
  success, not a failure, so their failure sets equal ours although the
  data hash is skipped — the spec's list said otherwise; corrected as
  amendment 1. / Reasoned: the mapping of `algorithm.unsupported` to
  the mismatch of its box by url and `checksPerformed`.
- Decided by Maurice: step 28 as explained. Amendment 1 for his
  confirmation.

## 2026-09-21 — Step 29: SPEC-013 implemented, the Verifier
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 29" (after "maar is c2patool nu fout
  of c2pa-rs?" — answered from c2pa-rs's source, sparse-cloned into the
  scratchpad, not committed; the findings are in the step note).
- Produced: `src/Container/FormatDetector.php`, `src/Verifier/Verifier.php`,
  `src/Verifier/VerificationReport.php`; `src/Manifest/ManifestException.php`
  (`$url`, `at()`) and `src/Manifest/Manifest.php` (`at()` wrapping,
  `theOne()` url — SPEC-007 amendment 3, recorded there); `deptrac.yaml`
  (`Verifier` → `Support`, SPEC-013 amendment 2); SPEC-013 →
  `implemented` with Traceability; `notes/step-29-verifier.md`,
  `NOTES.md`, `docs/milestones.md`, this entry.
- Measured: after SPEC-007 amendment 3 alone, SPEC-007 and SPEC-010
  still `14 passed` / `10 passed`. First run of the Verifier:
  `10 passed (300 assertions)`; `composer check` → Pint passed, PHPStan
  `[OK] No errors`, Deptrac `Violations 1` (the missing `Support`
  arrow) then `0`, Pest `183 passed (1642 assertions)`;
  `bin/spec-check.php` → `OK: 14 spec(s), 14 test file(s)`. In c2pa-rs
  `main` (`58eac79`, 2026-09-21): `sdk/src/store.rs:2117–2139`
  (`verify_claim` then `verify_hash_binding`), `sdk/src/claim.rs:3684–3696`
  (`.failure(log, err)?`) and `sdk/src/status_tracker/mod.rs:95–96`
  (`ContinueWhenPossible => Ok`) — the data hash after a hashed-URI
  mismatch is by design; `sdk/src/claim.rs:3725–3745` — `ASSERTION_UNDECLARED`
  logged, then an unconditional `return Err(AssertionMissing)`. /
  Reasoned: the second is a defect-shaped inconsistency; whether to
  raise it upstream is Maurice's call.
- Decided by Maurice: step 29 as explained. Amendment 2 for his
  confirmation.

## 2026-09-21 — CI green on SPEC-013
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `7b2b55b..ef04cb0` (six commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  `gh repo view --json visibility` → `PRIVATE`. Run `35634988650` on
  `ef04cb0`: conclusion `success`; PHP 8.3 / 8.4 / 8.5 each `success`
  with `Tests: 183 passed` (1640 assertions on 8.3, 1642 on 8.4/8.5);
  `all green` `success`.
- Decided by Maurice: push; then the M5 measurement step.

## 2026-09-21 — Step 30: trust measured before M5
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de meetstap voor M5".
- Produced: `tests/Fixtures/trust/` (4 public PEM/cfg files from the
  sister repository, 8 settings variants, README),
  `tests/Fixtures/c2patool/trusted/` (9 JSONs, README),
  `notes/step-30-trust-measured.md`, `NOTES.md`, `docs/milestones.md`
  (M5 table), this entry. No `src/` change, no spec. No private key
  copied (`git ls-files | grep '\.key$'` → 0; `grep -l 'PRIVATE KEY'
  tests/Fixtures/trust/*` → 0).
- Measured: `openssl x509` on all 7 certificates (two hierarchies, EC
  and RSA-PSS, identical names); the four fixtures' x5chains through
  `CoseSign1` + `openssl_x509_parse` (EC fixtures: leaf + intermediate,
  no root; Adobe: leaf + intermediate + RSA-PSS root); `c2patool
  0.27.22 --settings` under nine variants on the PNG and Adobe fixtures
  (table in the note: `Trusted` with anchors or allowed list;
  `anchors-wrong-eku` still `Trusted`; `verify-off` no credential code;
  `validation_status` key absent when there are no failures);
  c2pa-rs `main` `58eac79`: `certificate_trust_policy.rs:186–232`
  (allowed list first, by SHA-256), `certificate_trust/openssl.rs:22–80`
  (X509_STRICT | PARTIAL_CHAIN, time = timestamp else now),
  `certificate_profile.rs` (the §14.5 checks), `valid_eku_oids.cfg` and
  `has_allowed_eku()` (EKUs additive); PHP 8.4 / OpenSSL 3.6.3:
  `openssl_x509_verify` per link 1/1/−1 as expected,
  `openssl_x509_checkpurpose` true only with the intermediate file and
  the right root. / Reasoned: the ADR direction (own chain walk on
  `openssl_x509_verify`, no phpseclib for M5, no temp files); the EKU
  question left to Maurice.
- Decided by Maurice: the measurement step as explained. Open for him:
  the EKU list — mirror c2pa-rs (additive) or `trust_config` as the
  list when present.

## 2026-09-21 — ADR-0003 draft: X.509 on ext-openssl
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "optie a, en schrijf ADR-0003 als draft".
- Produced: `docs/adr/ADR-0003-x509-on-ext-openssl.md` (draft), the row
  in `docs/milestones.md`, this entry. No `src/` change.
- Measured: nothing new — the ADR rests on step 30. / Reasoned: the
  decision (own chain walk on `openssl_x509_verify`, allowed list first,
  the §14.5 profile from `openssl_x509_parse`, `checkpurpose` only as a
  second oracle in tests, `phpseclib` not for M5, RFC 3161 open until
  M6); the two-spec split (SPEC-014 chain and settings, SPEC-015
  profile); the consequences for `ValidationState`, `signature_info`
  and `validation_status`.
- Decided by Maurice: the EKU list as c2pa-rs keeps it (option a).

## 2026-09-21 — ADR-0003 accepted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op accepted".
- Produced: `docs/adr/ADR-0003-x509-on-ext-openssl.md` status `accepted`,
  the row in `docs/milestones.md`, this entry.
- Measured: nothing. / Reasoned: nothing.
- Decided by Maurice: ADR-0003 as drafted — X.509 written here on
  `ext-openssl`, allowed list first, the EKU list as c2pa-rs keeps it,
  `checkpurpose` as a second oracle only, RFC 3161 open until M6.

## 2026-09-21 — SPEC-014 draft: trust settings, allowed list, chain walk
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-014 als draft".
- Produced: `specs/SPEC-014-trust-settings-and-chain.md` (draft, ten
  criteria), the row in `docs/milestones.md`, this entry. No `src/`
  change.
- Measured: the PNG fixture's COSE headers through `CoseSign1` —
  protected labels `[1, 33]`, unprotected `["pad"]`: `x5chain` is
  protected, so AC4's leaf-only variant breaks the signature as well,
  and the criterion says so. Everything else rests on step 30. `php
  bin/spec-check.php` → `OK: 15 spec(s), 14 test file(s)`. / Reasoned:
  the walk's termination rule (DER-equal to an anchor or signed by one)
  as the reading of c2pa-rs's `PARTIAL_CHAIN`; the three-state rule
  from the measured JSON (`untrusted` alone keeps `Valid`); settings
  whole or absent; the second oracle in the tests.
- Decided by Maurice: none yet — the draft awaits his reading.

## 2026-09-21 — SPEC-014 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-014-trust-settings-and-chain.md` status
  `approved`, the row in `docs/milestones.md`, this entry.
- Measured: `php bin/spec-check.php` → OK. / Reasoned: nothing.
- Decided by Maurice: SPEC-014 approved as drafted — settings whole or
  absent, allowed list first, the walk ending at a certificate equal to
  or signed by an anchor, the three-state rule, `validation_status`
  omitted when empty, `Verifier::verify($stream, ?TrustSettings)`.

## 2026-09-21 — Step 31a: the SPEC-014 variants made and measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 31a".
- Produced: `bin/make-trust-variants.php`, `tests/Fixtures/binding/x5chain-leaf-only.{bin,png}`
  (+ README rows), `tests/Fixtures/trust/{intermediate-anchor,allowed-plus-wrong-root}.settings.json`
  (+ README), four JSONs under `tests/Fixtures/c2patool/trusted/` (+
  README rows), `notes/step-31-trust-variants.md`, `NOTES.md`,
  `docs/milestones.md`, this entry. No `src/` change, no test.
- Measured: the COSE_Sign1 layout in the PNG store (protected 1,288
  bytes with two certificates 654 + 625, pad 10,932); the variant keeps
  the store at 46,025 bytes (asserted by the script); a parse probe:
  one certificate, pad 11,557, `claimSignature.mismatch`, three
  `hashedURI.match`. `c2patool 0.27.22`: leaf-only + full settings →
  `Invalid`, `signingCredential.untrusted` + `claimSignature.mismatch`
  only; PNG + intermediate-anchor → `Trusted` ("System trust anchors");
  PNG + allowed-plus-wrong-root → `Trusted` ("EndEntity trust
  anchors"); pixel-changed + full → `Invalid` with `trusted` success
  and `dataHash.mismatch` failure. `composer check` → all green, 183
  passed (the script under Pint/PHPStan). / Reasoned: growing the pad
  instead of shrinking the store, so that one thing changes.
- Decided by Maurice: step 31a as explained.

## 2026-09-21 — Step 31b: the SPEC-014 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 31b".
- Produced: `tests/Unit/Trust/ChainCheckTest.php` — ten tests, one per
  criterion, `->group('SPEC-014')`, own helpers (`spec014*`); AC7 makes
  a throw-away EC key in the test to prove the message does not echo
  key material; AC8 writes the anchors and intermediates to temporary
  files for `openssl_x509_checkpurpose`; `SPEC013_CORPUS` moved from
  `VerifierTest.php` to `tests/Pest.php` (shared by SPEC-013 and
  SPEC-014 AC10); `docs/milestones.md`, this entry. No `src/` change.
- Measured: `vendor/bin/pest --group=SPEC-014` → `10 failed (1
  assertion)`: eight `Class "Provemark\C2paVerifier\Trust\TrustSettings"
  not found`, AC9 an undefined enum case, AC10 `actual size 21 matches
  expected size 23`; SPEC-013 still `10 passed` after the move; Pint
  passes; `bin/spec-check.php` → `OK: 15 spec(s), 15 test file(s)`. /
  Reasoned: nothing new.
- Decided by Maurice: step 31b as explained.

## 2026-09-21 — Step 32: SPEC-014 implemented, the chain check; the first Trusted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 32".
- Produced: `src/Trust/{TrustSettings,Certificate,TrustException,ChainCheck}.php`;
  `src/Report/StatusCode.php` (+2), `ValidationState.php` (`Trusted`),
  `ValidationResult.php` (the three-state rule; `validation_status`
  omitted when empty); `src/Verifier/Verifier.php` (`verify($stream,
  ?TrustSettings)`, `trust` in `checks_performed`),
  `VerificationReport.php` (the key omitted); `deptrac.yaml` (`Trust` →
  `Cose`, `Support`); six older tests adjusted for the two intended
  changes (SPEC-010 amendment 3, SPEC-011 amendment 2, SPEC-012
  amendment 4, SPEC-013 amendment 3, recorded in each); SPEC-014 →
  `implemented` with Traceability; `notes/step-32-chain-check.md`,
  `NOTES.md`, `docs/milestones.md`, this entry.
- Measured: first run `8 passed, 1 failed, 1 warning` — the failure a
  depth wording (now: links walked to the anchor), the warning OpenSSL's
  on a truncated certificate through an `@` PHPUnit ignores (now a
  scoped error handler); then `6 failed` older tests on the enum's new
  success and the omitted key, adjusted. After: `composer check` → Pint
  passed, PHPStan `[OK] No errors`, Deptrac `Violations 0`, Pest
  `193 passed (1829 assertions)`; `bin/spec-check.php` → `OK: 15
  spec(s), 15 test file(s)`. AC8: `openssl_x509_checkpurpose` agrees
  with `ChainCheck` on all four fixtures under both anchor sets. AC10:
  the 22-file corpus with the full settings — four `Trusted`, the rest
  unchanged. / Reasoned: "depth" as links walked; the private-key block
  refused by its BEGIN line so the message never sees the body.
- Decided by Maurice: step 32 as explained.

## 2026-09-21 — CI green on SPEC-014; re-signing with throw-away keys allowed for tooling
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar"; then, put as an explicit question, whether a
  tooling script may re-sign the PNG fixture with throw-away keys to
  make SPEC-015's certificate-profile variants.
- Produced: pushed `db369b3..206e1a0` (ten commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  no `PRIVATE KEY` in `tests/Fixtures/trust/`, visibility `PRIVATE`.
  Run `35640449671` on `206e1a0`: conclusion `success`; PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 193 passed` (1827 assertions on 8.3,
  1829 on 8.4/8.5); `all green` `success`.
- Decided by Maurice: push. And: a tooling script under `bin/` may
  re-sign the fixture with keys that exist only during the run and are
  never written — public certificates, the re-signed variants and
  c2patool's verdicts (with the throw-away root as anchor) are what is
  committed; the product never signs, no key enters the repository.
  (He first answered too quickly, asked for the question to be put
  again, and confirmed the same answer.)

## 2026-09-21 — Step 33: the certificate profile measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met stap 33" (after confirming, on a second,
  explicit question, that tooling may re-sign with throw-away keys).
- Produced: `bin/make-profile-variants.php`, `tests/Fixtures/profile/`
  (12 × `.bin`/`.png`/`.leaf.pem`, `throw-away-root.pem`,
  `throw-away-root.settings.json`, README), `tests/Fixtures/c2patool/profile/`
  (12 JSONs, README), `notes/step-33-profile-measured.md`, `NOTES.md`,
  `docs/milestones.md`, this entry. No `src/` change, no spec. No
  private key written under the repository (`grep -l PRIVATE
  tests/Fixtures/profile/*` → 0; the run's key directory deleted, `ls`
  → 0).
- Measured: the verifier's own `SignatureVerifier` on the twelve
  re-signed stores — ten `verifies`, `rsa-1024` and `curve-secp256k1`
  refused at the key check (SPEC-009); `c2patool 0.27.22` with the
  throw-away root as anchor: `good`, `eku-c2pa`, `no-digital-signature`
  → `Trusted`; `expired` → `signingCredential.expired`; the eight
  others → `signingCredential.invalid`; `signingCredential.trusted`
  logged as a success on all twelve. c2pa-rs `certificate_profile.rs`
  lines 380–520: KU good on digitalSignature or nonRepudiation or
  keyCertSign; AKI required on the leaf; unknown critical extensions
  refused; no EKU accepted only on a CA. `composer check` → all green,
  193 passed. / Reasoned: the pad-sizing so that only the signature
  box changes; the KU question left to Maurice.
- Decided by Maurice: tooling may sign with throw-away keys (recorded
  in the script's header and the README). Open for him: KU as c2pa-rs
  (nonRepudiation alone accepted) or `digitalSignature` required.

## 2026-09-21 — SPEC-015 draft: the certificate profile
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "optie a, en schrijf SPEC-015 als draft".
- Produced: `specs/SPEC-015-certificate-profile.md` (draft, ten
  criteria), the row in `docs/milestones.md`, this entry; the `v1`
  variant corrected in `tests/Fixtures/profile/README.md` and
  `notes/step-33-profile-measured.md`. No `src/` change.
- Measured: `openssl_x509_parse()` / `openssl_pkey_get_details()` on all
  twelve leaves and the EC test leaf — OpenSSL 3.6's names (`E-mail
  Protection`, `Any Extended Key Usage`, a dotted OID for the C2PA
  EKU, `Digital Signature, Non Repudiation`, `CA:TRUE`, `version` 2 for
  v3, `serialNumberHex`); the intended `v1` variant is v3 with SKI/AKI
  (OpenSSL adds them) and no KU/EKU. `php bin/spec-check.php` → `OK: 16
  spec(s), 15 test file(s)`. / Reasoned: the rules for v1, the
  algorithm list and AKI on hand-built data; the EKU name → OID table;
  unknown critical extensions as the one named gap until M6; two
  measurements deferred to the tests-first step (profile check without
  settings / with verify_trust off; expired + wrong anchor).
- Decided by Maurice: KU as c2pa-rs keeps it (option a).

## 2026-09-21 — SPEC-015 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-015-certificate-profile.md` status `approved`,
  the row in `docs/milestones.md`, this entry.
- Measured: `php bin/spec-check.php` → OK. / Reasoned: nothing.
- Decided by Maurice: SPEC-015 approved as drafted — the eight profile
  rules, KU as c2pa-rs (option a), one `.invalid` per fault,
  `signature_info` per manifest, unknown critical extensions as the
  named gap until M6.

## 2026-09-21 — Step 34a: the profile check measured without settings
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 34a".
- Produced: five JSONs under `tests/Fixtures/c2patool/profile/` (+
  README rows), SPEC-015 amendment 1 (the Verifier bullet, the
  `check()` signature, `checksPerformed` `certificate`, AC8), the
  addendum in `notes/step-33-profile-measured.md`, `docs/milestones.md`,
  this entry. No `src/` change, no test.
- Measured: `c2patool 0.27.22` — `expired.png` with no settings →
  `signingCredential.expired` + `.untrusted`; with `verify_trust: false`
  → `.expired` alone; with the EC test root as anchor → `.expired` +
  `.untrusted`; `no-eku.png` with no settings → `.invalid` +
  `.untrusted`; `good.png` with no settings → `Valid`, `.untrusted`,
  `signature_info` identical to the settings run. / Reasoned: the
  profile belongs to the signature's certificate, not to the operator's
  trust — the check runs always, after the signature check, with its own
  entry in `checks_performed`.
- Decided by Maurice: step 34a as explained. Amendment 1 made under the
  spec's Open question, for his confirmation.

## 2026-09-21 — Step 34b: the SPEC-015 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 34b".
- Produced: `tests/Unit/Trust/CertificateProfileCheckTest.php` — ten
  tests, one per criterion, `->group('SPEC-015')`; AC4/AC6 use a
  `Certificate::fromParsed()` seam fed with the good leaf's real
  `openssl_x509_parse()` data, altered; AC7 compares `signature_info`
  with the oracle's block and lets the sister parser's `signer()` read
  it; AC10 re-runs the 22-file corpus with the full settings and the
  12 profile variants; `docs/milestones.md`, this entry. No `src/`
  change.
- Measured: `vendor/bin/pest --group=SPEC-015` → `10 failed (15
  assertions)`: `Class … CertificateProfileCheck not found`, `Undefined
  constant StatusCode::SigningCredentialExpired`, `actual size 23
  matches expected size 24`, `checksPerformed` without `certificate`,
  no `signature_info`, no `.invalid`; `bin/spec-check.php` → `OK: 16
  spec(s), 16 test file(s)`. AC9 fails on one more thing: without
  settings this verifier emits no credential code, c2patool emits
  `signingCredential.untrusted` (no anchors → untrusted; `png.json` of
  step 14, `good-no-settings.json` of step 34a) — SPEC-014 AC6's
  "no settings equals verify-off" contradicts the oracle. / Reasoned:
  to be settled in step 35 as SPEC-014 amendment 1: without settings
  the trust check runs with no anchors and says `untrusted`;
  `verify_trust: false` alone says nothing.
- Decided by Maurice: step 34b as explained.

## 2026-09-21 — Step 35: SPEC-015 implemented, the certificate profile; M5 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met stap 35".
- Produced: `src/Trust/CertificateProfileCheck.php`;
  `src/Trust/Certificate.php` (the profile fields, `fromDer()`,
  `fromParsed()`, `hexToDecimal()`, RSA-PSS by SPKI OID);
  `src/Report/StatusCode.php` (+`signingCredential.expired`);
  `src/Verifier/Verifier.php` (profile always; trust without settings
  → no anchors; `signatureInfo()`); `src/Verifier/VerificationReport.php`
  (`$signatureInfo` under the active manifest); callers moved to
  `Certificate::fromDer()`; ten older tests adjusted (SPEC-013 amendment
  4, SPEC-014 amendment 1, SPEC-015 amendment 2 — recorded in each);
  SPEC-015 → `implemented` with Traceability;
  `notes/step-35-certificate-profile.md`, `NOTES.md`,
  `docs/milestones.md` (M5 done), this entry.
- Measured: first run `5 failed, 5 passed` — an RSASSA-PSS key is type
  −1 to `openssl_pkey_get_details()` (fixed by the SPKI OID
  `1.2.840.113549.1.1.10`, measured on the Adobe leaf); c2patool's
  `signature_info` has `time` on the Adobe file (M6's, excluded from
  AC7); then the SPEC-013/014 consequences (`certificate`/`trust` in
  `checksPerformed`, `untrusted` without settings). After: `composer
  check` → Pint passed, PHPStan `[OK] No errors`, Deptrac `Violations
  0`, Pest `203 passed (2071 assertions)`; `bin/spec-check.php` → `OK:
  16 spec(s), 16 test file(s)`. AC9 (M5's "done when") and AC10 (22 +
  12 files) equal to c2patool's state and credential codes. /
  Reasoned: one `.invalid` per fault; the byte search for the PSS OID
  as "not ASN.1 parsing".
- Decided by Maurice: step 35 as explained. For his confirmation:
  SPEC-014 amendment 1 (no settings → `untrusted`), SPEC-015 amendment
  2, SPEC-013 amendment 4.

## 2026-09-21 — CI green on M5
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `3caf879..430528f` (nine commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  no `PRIVATE KEY` under `tests/Fixtures/trust/` or `tests/Fixtures/profile/`,
  visibility `PRIVATE`. Run `35649014938` on `430528f`: conclusion
  `success`; PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 203
  passed` (2069 assertions on 8.3, 2071 on 8.4/8.5) — the throw-away
  hierarchy's certificates and the OpenSSL-name EKU table hold on the
  CI runner's OpenSSL too; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — Step 36: the official test files
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat er nu staat, kan dat goed getest worden met andere
  fixtures die online te vinden zijn" — then "akkoord, en optie 1: fail
  closed tot M7".
- Produced: 25 JPEGs added to `tests/Fixtures/public-testfiles/`
  (README extended), 24 JSONs under `tests/Fixtures/c2patool/public-testfiles/`
  (README), `notes/step-36-public-testfiles.md`, `NOTES.md`,
  `docs/milestones.md`, this entry. No `src/` change, no test.
- Measured: `c2pa-org/public-testfiles` at `22beccc07570` — `2.2/` is
  placeholders, `legacy/1.4/image/jpeg/` holds 26 files (licence
  CC-BY-SA-4.0 per the GitHub API); all 26 through `Verifier::verify()`
  with `trust/full.settings.json` and through `c2patool 0.27.22` with
  the same settings: 20 of 26 states equal; the six differences: two
  files without a manifest (designed), four camera files refused at
  parse (`invalid CBOR: float … is not supported` in `stds.exif` and
  `com.truepic.custom.odometry`), one `Trusted` on `E-uri-CIE-sig-CA`
  whose fault is in an ingredient manifest. Manifest counts per file
  from the JSON (1–6). / Reasoned: floats decode without touching any
  hash (SPEC-006 amendment next); the multi-manifest rule as the
  fail-closed interim.
- Decided by Maurice: the 26 files as fixtures; a store with more than
  one manifest is `Invalid` until M7 (option 1).

## 2026-09-21 — Step 37: floats decode; the camera files through the front door
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met stap 37" (after "20 van 26 states gelijk.
  moet dit niet gefixt?" — answered: yes, in steps 37 and 38, with the
  table of which difference each fixes).
- Produced: `specs/SPEC-006-cbor-decoder.md` (AC7 rewritten, Scope,
  amendment 2), `tests/Unit/Cbor/CborDecoderTest.php` (AC7: the RFC
  vectors, truncation, the four camera files), `src/Cbor/CborDecoder.php`
  (`float()`); `src/Trust/CertificateProfileCheck.php` (+2 RSA
  algorithms), `specs/SPEC-015-certificate-profile.md` (amendment 3),
  `tests/Unit/Trust/CertificateProfileCheckTest.php` (AC6 positive
  case); `notes/step-37-floats.md`, `NOTES.md`, `docs/milestones.md`,
  this entry.
- Measured: AC7 red (`float at offset 0 is not supported`), then
  `composer check` → `203 passed (2102 assertions)`, Pint/PHPStan/
  Deptrac green. The four camera files with the full settings: Nikon
  `Invalid` with `signingCredential.expired` + `.untrusted`, equal to
  c2patool; Truepic ×3 `Invalid` here (`expired`, `invalid`,
  `untrusted`, `dataHash.mismatch`) vs `Valid` (`untrusted`) there.
  c2pa-rs `certificate_profile.rs:181–188`: SHA-384/512 with RSA
  allowed (my step-30 reading was short). Truepic's exclusion
  `[0, 206316]` vs the store at `[13617, 192699]`; c2patool's
  `signature_info.time` `2023-02-12T18:44:26+00:00` on a one-day
  certificate. / Reasoned: the half-float conversion; the exclusion
  invariant is "covers", not "equals" — proposed as SPEC-012 amendment
  5 for Maurice's decision; the validity time is M6's.
- Decided by Maurice: floats decode (step 36's discussion). Open for
  him: the exclusion rule (equals → covers).

## 2026-09-21 — Step 38a: the store's exclusion must cover the store (SPEC-012 amendment 5)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, covers in plaats van equals".
- Produced: `specs/SPEC-012-data-hash-check.md` (Scope item 5, AC3,
  amendment 5, Traceability), `tests/Unit/Hash/DataHashCheckTest.php`
  (AC3 renamed; the Truepic file as the covering case),
  `src/Hash/DataHashCheck.php` (every store piece inside an exclusion;
  the covering exclusion is the store's, the rest additional),
  `docs/milestones.md`, this entry.
- Measured: AC3 red on `truepic-20230212-camera.jpg` (`Failed asserting
  that two arrays are identical`: mismatch where match is required);
  after the change `composer check` → `203 passed (2103 assertions)`,
  the step-23 variants still `.mismatch` (part of the store uncovered),
  the Truepic file `assertion.dataHash.match` with one success entry
  in c2patool's JSON. / Reasoned: the invariant is containment; an
  exclusion wider than the store is the signer's own choice inside the
  signed claim.
- Decided by Maurice: covers instead of equals.

## 2026-09-21 — Step 38b: more than one manifest is refused until M7; the official corpus as a drift alarm
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (continuing "optie 1: fail closed tot M7" from step 36).
- Produced: `specs/SPEC-013-verifier.md` (AC11, amendment 5,
  Traceability), `tests/Pest.php` (`SPEC013_PUBLIC_CORPUS`, `_MULTI`,
  `_NO_TIMESTAMP`), `tests/Unit/Verifier/VerifierTest.php` (AC11),
  `src/Verifier/Verifier.php` (the manifest count → `general.error`),
  `notes/step-38-cover-and-multi-manifest.md`, `NOTES.md`,
  `docs/milestones.md`, this entry.
- Measured: AC11 red (`cannot open …` on the first attempt was the
  test's path, then the rule itself: no `general.error`), then
  `composer check` → `204 passed (2206 assertions)`. The corpus: 13 of
  24 states equal, 11 stricter on purpose and named (eight multi-
  manifest → M7, three Truepic → M6), zero where this verifier is
  more lenient than c2patool. One more variadic `toContain()` stumble
  in the test, fixed with `in_array`. / Reasoned: the error is added
  after the active manifest's checks so the reader still gets them.
- Decided by Maurice: fail closed until M7 (step 36).

## 2026-09-21 — CI green on the official corpus
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `0fbad16..353b481` (six commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  no `PRIVATE KEY` under the trust and profile fixtures, visibility
  `PRIVATE`. Run `35652036005` on `353b481`: conclusion `success`; PHP
  8.3 / 8.4 / 8.5 each `success` with `Tests: 204 passed` (2204
  assertions on 8.3, 2206 on 8.4/8.5) — the 26 official files and both
  drift alarms hold on the CI runner; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-21 — Step 39: the c2pa-rs fixtures as a third corpus; indefinite lengths, a null field, a CAWG assertion
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "is nu alles wel goed met die fixtures? kan je er meer vinden?"
  → "optie a, en neem de 33 c2pa-rs-bestanden op als derde corpus".
- Produced: `tests/Fixtures/c2pa-rs/` (33 files + the two c2pa-rs
  licences + README), `tests/Fixtures/c2patool/c2pa-rs/` (17 JSONs +
  README); SPEC-006 amendment 3 (AC6 rewritten, red → green;
  `CborDecoder::chunks()`, `atBreak()`, indefinite `array()`/`map()`);
  SPEC-007 amendment 4 (`Claim::fromMap()`: null is absent, a null
  required field is missing; ManifestStoreTest "AC5 (amendment 4)");
  SPEC-013 AC12 + amendment 7 (`Verifier`: `cawg.identity` →
  `general.error`; `SPEC013_RS_*` in `tests/Pest.php`); SPEC-010
  amendment 4 and SPEC-013 amendment 6 (the CBOR-fault example is
  `claim-duplicate-key`); `notes/step-39-c2pa-rs-corpus.md`, `NOTES.md`,
  `docs/milestones.md`, this entry.
- Measured: c2pa-rs at `58eac79`, `sdk/tests/fixtures/` — 249 files,
  33 images, licence Apache-2.0 OR MIT; the Encypher conformance suite
  holds rubric vectors, no image corpus. All 33 through the front door
  next to c2patool with the full settings: first 5 of 33 states equal;
  the nine `claim.cbor.invalid` were indefinite lengths; `ocsp.jpg`'s
  first claim has `claim_generator_info: null`; `C_with_CAWG_data.jpg`
  has c2patool's `signingCredential.trusted` under success and
  `.untrusted` under failure — the CAWG identity's credential — and
  `cawg.identity.well-formed`; `cloud.jpg` is `Valid` at c2patool
  because it fetched the manifest from the network. After the three
  changes: 8 of 17 equal, 9 stricter by name, 0 more lenient. AC6 red
  (`indefinite length at offset 0 is not supported`), AC5-amendment-4
  red (`not a non-empty list of maps`), AC12 red (`Trusted` vs
  `Invalid` on the CAWG file), then `composer check` → `206 passed
  (2253 assertions)`, Pint/PHPStan/Deptrac green; `bin/spec-check.php`
  → OK. / Reasoned: bounds cover the resource concern of indefinite
  lengths; a null field is an absent one; the CAWG refusal by the same
  principle as the ingredient one.
- Decided by Maurice: indefinite lengths accepted (option a); the 33
  files as a corpus. For his confirmation: the CAWG refusal (SPEC-013
  amendment 7), SPEC-007 amendment 4, SPEC-010 amendment 4, SPEC-013
  amendment 6.

## 2026-09-21 — CI green on the c2pa-rs corpus
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `922720b..94bd1c5` (three commits) to `origin/main`;
  this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  no `PRIVATE KEY` under the trust, profile and c2pa-rs fixtures,
  visibility `PRIVATE`. Run `35654841579` on `94bd1c5`: conclusion
  `success`; PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 206
  passed` (2251 assertions on 8.3, 2253 on 8.4/8.5); `all green`
  `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 40: the timestamp measured before M6
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "okay, wat moet er nu gebeuren?" (a roadmap: M6 first, the
  measurement step before its ADR and specs), then "akkoord, begin met
  stap 40".
- Produced: `notes/step-40-timestamp-measured.md`; rows in `NOTES.md`
  and `docs/milestones.md` (a new "M6, step by step" section); this
  entry. No code, no fixtures, no specs — a measurement step. Scratch
  material (extracted tokens, two reconstruction scripts, the 0.90.22
  sources fetched from GitHub) stays outside the repository.
- Measured: the `sigTst`/`sigTst2` headers of the three corpora
  through the project's `CoseSign1` (shape, TSA, `genTime`, imprint
  algorithm — `openssl ts -reply -text`); the countersigned bytes
  rebuilt over `CoseSign1`/`claimBytes()` and compared with the
  imprint on four tokens (equal) and on `E-sig-CA` (not equal, as
  c2patool's `timeStamp.mismatch`); `jq` over 41 oracle JSONs for the
  `timeStamp.*` codes and `signature_info.time`; `CA_ct.jpg`'s
  `genTime` `20240806216337Z` (minute 63) as the cause of
  `timeStamp.malformed`; `signingTime` == `genTime` and 0 indefinite
  lengths on five tokens (`openssl cms -cmsout -print`,
  `openssl asn1parse`); `openssl_cms_verify` with `NOVERIFY` on a temp
  file → `true`, with the real anchor → `unsuitable certificate
  purpose` (no `-purpose` in PHP); the CMS signature by hand:
  `signedAttrs` re-tagged `A0`→`31`, `openssl_verify` with the TSA
  leaf key → `1`, one bit flipped → `0`, `messageDigest` ==
  `sha256(eContent)`, also on the RSA-4096 2025 token; c2patool with
  no settings / full test settings / `verify_timestamp_trust`
  true and false on `C.jpg` and `CACA.jpg` (`trusted` and `untrusted`
  unchanged by any of it); `strings` over the c2patool binary (seven
  test PEMs, no TSA names, `c2pa/0.90.22`); `diff` of the 2023 and
  2025 DigiCert leaf certificates (issuer, dates, URLs only).
  Reasoned: c2pa-rs `time_stamp/verify.rs` (0.90.22, line-referenced)
  for the order of checks and the informational logging;
  `cose/sigtst.rs` (main) for `cose_countersign_data`; both
  `check_certificate_trust` implementations at the tag for the
  empty-anchor case — which contradicts the measured `trusted`; left
  unresolved and written down as such.
- Decided by Maurice: start step 40 (the measurement) before ADR-0004.

## 2026-09-22 — ADR-0004 as a draft
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf ADR-0004 als draft".
- Produced: `docs/adr/ADR-0004-rfc3161-on-an-own-der-reader.md` (status
  `draft`, decided by nobody yet); a row in `docs/milestones.md`; one
  finding folded into `notes/step-40-timestamp-measured.md` §6 and the
  ADR; this entry.
- Measured: `openssl_pkcs7_read()` on the `C.jpg` token — `false` on the
  DER (`no start line`), the three certificates as PEM when the same
  bytes are base64-wrapped as `BEGIN PKCS7`; the header kind per corpus
  JPEG through the step-40 scratch script (35 `sigTst`, 2 `sigTst2`,
  12 none). Reasoned: the decision rests on step 40 and on ADR-0001/0003's
  rules (no temp files, no dependency for convenience).
- Decided by Maurice: none yet — the draft proposes an own DER reader
  over `phpseclib`, TSA trust only through configured anchors, and
  `genTime` over `signingTime` with a difference as `malformed`.

## 2026-09-22 — ADR-0004 accepted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op accepted".
- Produced: ADR-0004 status `accepted`, decided by Maurice van Loon;
  the milestones row; this entry.
- Measured: nothing new. Reasoned: nothing new.
- Decided by Maurice: ADR-0004 as drafted — an own DER reader
  (`src/Asn1/`) over `phpseclib`; the CMS signature on `openssl_verify`;
  the TSA judged with M5's code and trusted only through configured
  anchors; `timeStamp.*` informational with the time as its one effect;
  `genTime` over `signingTime`, a difference `malformed`.

## 2026-09-22 — SPEC-016 as a draft
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-016 als draft".
- Produced: `specs/SPEC-016-der-reader-and-timestamp-token.md` (draft,
  ten acceptance criteria, API sketch for `Asn1\{Der,DerReader,TagClass,
  Asn1Exception}` and `Timestamp\{TimestampHeader,TimeStampToken,
  SignedData,SignerInfo,TstInfo,TstAccuracy,TimestampException}`); a
  row in `docs/milestones.md`; this entry. `bin/spec-check.php`: OK,
  17 specs.
- Measured: for the criteria's literals — `openssl ts -reply -token_in
  -text` and `openssl cms -cmsout -print` on the five step-40 tokens
  (policy, imprint algorithm and prefix, serial, genTime, nonce,
  accuracy, TSA name; SignerInfo `sid`, digest and signature
  algorithms, the signed attributes by OID); `openssl asn1parse` for
  the `eContent` sizes (112/114/227/113/113) and the signed-attribute
  offsets; the Truepic TSA key (RSA-4096); the epoch of
  `240806215337Z` and the decimal of the `C.jpg` serial (`php`).
  Reasoned: the ten-tag grammar and its refusals from X.690 §8/§10;
  "exactly one signer" from RFC 3161 §2.4.2; the re-tagging from
  RFC 5652 §5.4; both wrappers from both headers as c2pa-rs.
- Decided by Maurice: none yet (the draft awaits approval).

## 2026-09-22 — SPEC-016 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-016 status `approved`; the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing new.
- Decided by Maurice: SPEC-016 approved as drafted.

## 2026-09-22 — Step 41a: the SPEC-016 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 41a".
- Produced: `tests/Unit/Asn1/DerReaderTest.php` (28 tests),
  `tests/Unit/Timestamp/TimeStampTokenTest.php` (36 tests, with a
  test-side DER walker for the patches), the `Asn1` layer and
  `Timestamp` rules in `deptrac.yaml`, SPEC-016 amendment 1, one
  sentence of ADR-0004 corrected, `notes/step-41-timestamp-tests.md`,
  rows in `NOTES.md` and `docs/milestones.md`; this entry.
- Measured: `vendor/bin/pest --group=SPEC-016` → 64 failed, every one
  on `Asn1\DerReader` (28), `Timestamp\TimeStampToken` (30) or
  `Timestamp\TimestampHeader` (5) not found; the full suite 64 failed /
  206 passed; Pint clean; Deptrac 0 errors. The twelve patched tokens
  written from the test helpers and run through `openssl asn1parse`
  (all parse; a structural diff shows only the intended change; the
  two structural TSTInfo patches checked with `-strparse`). The
  timestamp header of every corpus file in all three formats (38 files,
  one token each, none with both headers); depth and element count per
  token (`asn1parse`: d=18, 311 at most). Three faults in my own
  helpers found by those checks and fixed before the commit (the
  imprint's OCTET STRING off the re-encoding path; an Extension length
  of 11 for 10 bytes; a walker descending into digest bytes until
  memory ran out). Reasoned: nothing beyond the spec.
- Decided by Maurice: start 41a.

## 2026-09-22 — Step 41b: the DER reader and the timestamp token, green
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 41b".
- Produced: `src/Asn1/{TagClass,Der,DerReader,Asn1Exception}.php`,
  `src/Timestamp/{TimestampHeader,TimeStampToken,SignedData,SignerInfo,
  TstInfo,TstAccuracy,TimestampException}.php`; `Support\Bytes::hexToDecimal`
  and `printableText` (the first moved from `Trust\Certificate`, which
  delegates); the two test files retagged per test (no `describe()`),
  `$this->fail()` removed, six literals corrected; SPEC-016 amendment 2,
  status `implemented`, Traceability filled; the 41b section of
  `notes/step-41-timestamp-tests.md`; rows in `NOTES.md` and
  `docs/milestones.md`; this entry.
- Measured: the first run with the classes in place — DerReader 25/27
  (the OID vector's own length byte), token tests 30/37 (Truepic's
  certificate order, `ocsp*.jpg` with two certificates, three literals,
  the `[3]` patch); `openssl pkcs7 -print_certs` on the Truepic and
  `ocsp.jpg` tokens (root first; "Adobe SHA256 ECC256 Timestamp
  Responder 2025 1"); after the fixes `composer check` green: 17 specs,
  Pint passed, PHPStan 0 errors, Deptrac 0 violations, `Tests: 270
  passed (2889 assertions)`. Reasoned: the `subjectKeyIdentifier` sid
  path (no corpus token uses it); the first-two-arcs OID rule and the
  DER minimal-length rules from X.690.
- Decided by Maurice: go on with 41b.


## 2026-09-22 — CI green on SPEC-016
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `94bd1c5..6a89fe6` (eight commits: the CI record,
  step 40, ADR-0004 draft and accepted, SPEC-016 draft and approved,
  steps 41a and 41b) to `origin/main`; this entry.
- Measured: before the push, 0 attribution lines in `git log`, no
  tracked `*.key`, no `PRIVATE KEY` under `tests/Fixtures`, visibility
  `PRIVATE`, tree clean. Run `35701477192` on `6a89fe6`: conclusion
  `success`; `composer check` on PHP 8.3 / 8.4 / 8.5 each `success`
  with `Tests: 270 passed` (2887 assertions on 8.3, 2889 on 8.4/8.5);
  `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — SPEC-017 as a draft
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat moet er nog allemaal gebeuren voordat deze verifier public
  kan worden?" (answered in conversation with a four-part list; no file)
  and "akkoord, schrijf SPEC-017 als draft".
- Produced: `specs/SPEC-017-timestamp-check.md` (draft, ten criteria,
  API sketch, the amendments it will need in SPEC-010/013/014/015 named);
  a factual correction in `notes/step-40-timestamp-measured.md` (the
  `exp-test1` example); a row in `docs/milestones.md`; this entry.
- Measured: c2patool's success/informational/failure order on `C.jpg`,
  `CACA.jpg`, the Truepic and `exp-test1` JSONs (`timeStamp.*` first;
  `signature_info.time` present only with `validated`;
  `claimSignature.insideValidity` on 39 of 41 JSONs including the expired
  Nikon file); `exp-test1.png`'s six manifests, its self-signed one, and
  its active signer's validity (2022-03-01..2023-03-01) against the stamp
  (2022-04-20) — the step-40 note had this wrong; the header name against
  the claim version on six corpus files (v1 ↔ `sigTst`, v2 ↔ `sigTst2`);
  c2pa-rs `sigtst.rs` at main for the header choice ("first time stamp
  header" only). Reasoned: the order and codes from `verify.rs` as read
  in step 40; PSS and the SKI path (no corpus token).
- Decided by Maurice: none yet (the draft awaits approval).

## 2026-09-22 — SPEC-017 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-017 status `approved`; the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing new.
- Decided by Maurice: SPEC-017 approved as drafted.

## 2026-09-22 — Step 42a: the SPEC-017 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 42a".
- Produced: `tests/Unit/Timestamp/TimestampCheckTest.php` (15 tests);
  `tests/Support/Corpus.php` and `DerPatch.php` (the SPEC-016 helpers,
  moved; SPEC-016 Traceability updated); `tests/Fixtures/trust/
  {truepic-root,digicert-trusted-root-g4}.pem` and three settings files
  (README rows); `tests/Fixtures/c2patool/timestamp/` (six JSONs, README);
  `tests/Pest.php` and `VerifierTest` with the `_TSA_NOT_CONFIGURED`
  lists; `notes/step-42-timestamp-check-tests.md`; rows in `NOTES.md`
  and `docs/milestones.md`; this entry.
- Measured: `openssl pkcs7 -print_certs` for the two anchors and their
  validity; c2patool 0.27.22 under the three settings files on the
  Truepic three, `C.jpg`, `CACA.jpg` and `exp-test1.png` (states and
  codes in the note); `vendor/bin/pest --group=SPEC-017` → 15 failed
  (13 assertions), the whole suite 15 failed / 270 passed, SPEC-013
  12 passed, SPEC-016 64 passed after the helper move; AC1's file count
  35 with no unreadable store; Pint passed; PHPStan only the missing
  symbols. One mistake of mine caught by the suite: a greedy regex that
  removed the SPEC-016 tests along with the helpers (64 → 31), restored
  from git and redone. Reasoned: nothing beyond the spec.
- Decided by Maurice: start 42a.

## 2026-09-22 — Step 42b: the timestamp check, green; M6 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 42b".
- Produced: `src/Timestamp/{TimestampCheck,TimestampResult}.php`; six
  cases in `src/Report/StatusCode.php`; `$ekus`/`$reason` in
  `src/Trust/CertificateProfileCheck.php`; `checkCertificates()` in
  `src/Trust/ChainCheck.php`; the Verifier wiring and `signature_info.time`
  in `src/Verifier/Verifier.php`; SPEC-017 amendment 1, Traceability,
  status `implemented`; SPEC-010 #5, SPEC-013 #8, SPEC-014 #2, SPEC-015 #4;
  nine older tests and six literals of the new one adjusted (named in the
  amendments); the 42b section of `notes/step-42-timestamp-check-tests.md`;
  rows in `NOTES.md` and `docs/milestones.md` (M6 done); this entry. The
  code and specs went into commit `acbd0bc`; a bookkeeping script of mine
  stopped on a wrong anchor string before the note, rows and this entry
  were written, so they follow in the amended commit.
- Measured: the first run with the code in place — 9 of 15 green, six
  literal faults; then 285/285 with `composer check` green (18 specs,
  Pint, PHPStan 0, Deptrac 0, 3377 assertions); a hand run of the
  Verifier on Truepic (with and without the root), `C.jpg` and Nikon
  (states, codes, `time`, the `expired` explanations — in the note).
  Reasoned: the PSS path and the SKI sid path (no corpus token); the
  chain ordering rule from c2pa-rs's `order_certificates_leaf_to_root`.
- Decided by Maurice: go on with 42b.


## 2026-09-22 — Push of M6, CI red on Deptrac, fixed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `6a89fe6..bce063a` (five commits); run `35704251235`
  on `bce063a` failed on all three PHP versions — Deptrac: `Timestamp`
  may not depend on `Cose` and `Trust` (32 violations, all in
  `TimestampCheck`). SPEC-017's Scope had named exactly those two layers
  ("Cose and Trust join in SPEC-017") and I did not write the rule into
  `deptrac.yaml`; worse, my local `composer check` read-out grepped for
  "Errors" and not for "Violations", so the red line went by unseen.
  Fixed: `deptrac.yaml` allows `Timestamp` → `Cose`, `Trust`, `Manifest`;
  this entry; pushed as the next commit.
- Measured: `vendor/bin/deptrac analyse` — 32 violations before, 0 after,
  428 allowed; `composer check` green, 285 tests.
- Decided by Maurice: push.

## 2026-09-22 — CI green on M6
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (the same "push maar").
- Produced: this entry.
- Measured: run `35704398866` on `4679bb7`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 285
  passed` (3375 assertions on 8.3, 3377 on 8.4/8.5); `all green` `success`.
- Decided by Maurice: none.

## 2026-09-22 — Step 43: more fixtures, from other writers
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Ik wil weten of de huidige code echt goed functioneert.
  Misschien zijn er meer fixtures te vinden om tegen te testen?" and
  "akkoord, begin met stap 43".
- Produced: `tests/Fixtures/writers/` (five files, three licence files,
  README), `tests/Fixtures/c2patool/writers/` (five JSONs, README),
  `notes/step-43-more-fixtures.md`, rows in `NOTES.md` and
  `docs/milestones.md`; this entry. No code.
- Measured: the file trees of nine repositories through the GitHub API
  (counts in the note); md5 of two duplicates; c2patool 0.27.22 on ten
  candidate files and this verifier on the same (states, codes,
  `signature_info.time`); `openssl ts -reply -text` on the three new
  tokens (negative nonces, fractional genTime); the JPEG segment walk and
  the XMP `dcterms:provenance` of the Photoshop file. Reasoned: the
  fixes proposed for step 44 (signed nonce, kept fraction, a remote
  manifest note) and the ranking of what is still unmeasured.
- Decided by Maurice: start step 43.

## 2026-09-22 — Step 44: the writers corpus's findings fixed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met stap 44, en neem bevinding 3 erbij".
- Produced: SPEC-016 amendment 3, SPEC-017 amendments 2–3, SPEC-013
  amendment 9 (text first); tests seen red — `TimeStampTokenTest` AC11 ×5,
  `TimestampCheckTest` AC11, `VerifierTest` AC13–AC14, `SPEC013_WRITERS_*`
  in `tests/Pest.php`; then `src/Asn1/Der.php` (`integer(signed:)`,
  `timeFraction()`), `src/Timestamp/{TstInfo,TimestampResult,SignerInfo,
  TimestampCheck}.php` (fraction, `timeIso()`, the DER-canonical SET,
  `ecdsaDer()`), `src/Container/RemoteManifestDetector.php`,
  `src/Verifier/{VerificationReport,Verifier}.php` (`remote_manifest`);
  Traceability rows; `notes/step-44-writers-fixes.md`; rows in `NOTES.md`
  and `docs/milestones.md`; this entry.
- Measured: the new tests red (7 of 8; AC13 green at once) and the
  reasons; after the nonce fix the `c2pa-ts` token still failing, then
  `openssl_verify` by hand over five candidate inputs (only the sorted
  SET verifies); `composer check` green, `Tests: 293 passed (3472
  assertions)`; the writers corpus through the front door (the table in
  the note). Two test slips of mine caught by the red run (an unimported
  `Asn1Exception` making `toThrow` read the class name as a message; a
  list destructuring of an associative array). Reasoned: X.690 §11.6's
  ordering rule; RFC 3279's DER form versus `c2pa-ts`'s raw one; the
  DER-safe acceptance rule.
- Decided by Maurice: step 44 with finding 3 included.


## 2026-09-22 — CI green on steps 43–44
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `4679bb7..9047bb4` (three commits) to `origin/main`;
  one wording change in `tests/Fixtures/writers/README.md` (below); this
  entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`,
  visibility `PRIVATE`, tree clean, Deptrac 0 violations (checked by
  name this time); the `PRIVATE KEY` grep over the fixtures hit **one
  file** — the writers README, whose own sentence quoted the grep. No
  key: a search for the PEM header `-----BEGIN … PRIVATE KEY-----` finds
  nothing anywhere under `tests/Fixtures`. The README sentence is
  reworded so the plain grep stays a usable check. Run `35705987729` on
  `9047bb4`: conclusion `success`; `composer check` on PHP 8.3 / 8.4 /
  8.5 each `success` with `Tests: 293 passed` (3470 assertions on 8.3,
  3472 on 8.4/8.5); `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 45: light fuzzing
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "heb je nu alle fixtures die je nodig hebt …" (answered in
  conversation: covered / thin / uncovered) and "akkoord, begin met de
  fuzz-stap".
- Produced: `bin/fuzz.php` (PHPStan max, Pint), `notes/step-45-fuzz.md`,
  rows in `NOTES.md` and `docs/milestones.md`; this entry. No change
  under `src/`.
- Measured: three campaigns, 70 870 runs over 101 files (seeds 1–5 ×60,
  11–13 ×80, 100 ×200): 0 faults, 312 `Valid` survivors, each run
  through c2patool 0.27.22 — 312 `Valid`, 0 disagreements; a seed
  replays identically (md5 of the suspect list); where sample survivors'
  flips landed (the `pad` header — 23 665 of 27 070 store bytes in the
  `c2pa-ts` file; the timestamp token in `C.jpg`); peak memory 36 MiB,
  slowest run 0.03 s. One script fault of my own on the first run (the
  store ranges read as a pair instead of `start`/`length`; the `store8`
  kind flipped byte 0 eight times) — fixed before any campaign counted.
  Reasoned: why the survivors are right (the bytes the specification
  leaves uncovered) and the limits of random mutation.
- Decided by Maurice: the fuzz step first.


## 2026-09-22 — CI green on step 45
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `9047bb4..6aece53` (two commits); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean, Deptrac 0 violations. Run `35706917105` on `6aece53`:
  conclusion `success`; `composer check` on PHP 8.3 / 8.4 / 8.5 each
  `success` with `Tests: 293 passed` (3470 assertions on 8.3, 3472 on
  8.4/8.5); `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 46: more writers, from Wikimedia Commons
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met meer schrijvers".
- Produced: two files in `tests/Fixtures/writers/` (Pixel 10, public
  domain; Lightroom Classic, CC BY-SA 4.0 with attribution) with
  c2patool's JSON; `tests/Fixtures/trust/google-c2pa-mobile-ica.pem`,
  `google-c2pa-pixel-tsa-ica.pem`, `google-pixel-intermediates.settings.json`
  and c2patool's JSON under them; `SPEC013_WRITERS_*` extended;
  `TimestampCheckTest` AC12; README rows; `notes/step-46-more-writers.md`;
  rows in `NOTES.md` and `docs/milestones.md`; this entry.
- Measured: the Commons API over eight categories (counts in the note),
  36 downloads probed with c2patool (4 with a manifest), licences and
  sha1s from `extmetadata`; c2patool and this verifier on both files with
  and without the Google anchors (equal states and codes; `time`
  byte-equal); the signer and TSA chains of the Pixel file; the
  front-door run of `binding/hard-binding-missing.png` (Invalid for
  `claimSignature.mismatch` only, `checks_performed` without `dataHash`)
  — the hole; `composer check` green, 294 tests. One rate-limit refusal
  from the Commons API after too many quick calls; slowed down and
  identified with a contact address, as their policy asks. Reasoned: the
  hole's consequence (a signed manifest without a hard binding would be
  `Valid`) — to be shown red in step 47 before it is closed.
- Decided by Maurice: start with more writers.

## 2026-09-22 — Step 47: the wrong Valid closed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met stap 47" (and, on the way, "wat is
  hard-binding?" — answered in conversation and in the note).
- Produced: `bin/make-no-hard-binding-variant.php`;
  `tests/Fixtures/binding/no-hard-binding.{png,bin}`,
  `no-hard-binding-root.{pem,settings.json}` (README rows there and under
  `c2patool/variants/`); SPEC-013 AC15 (`VerifierTest`), amendment 10,
  Traceability; the data-hash gate in `src/Verifier/Verifier.php`;
  `SPEC013_SUBSET_ONLY` minus `claim-alg-sha1`;
  `notes/step-47-no-hard-binding.md`; rows in `NOTES.md` and
  `docs/milestones.md`; this entry.
- Measured: the variant built (45 743 bytes; its store parses, the claim
  names two assertions, the signature verifies under the throw-away
  leaf; the key directory deleted, no PEM private-key header under
  `tests/Fixtures`); c2patool on it with and without the root as anchor
  (`Error: claim missing hard binding`, exit 1); this verifier before the
  fix (`Valid` / `Trusted`, `checks_performed` without `dataHash`); AC15
  red on `Valid` ≠ `Invalid`; after the fix `composer check` green with
  295 tests; the first gate's side effects on `hard-bindings-two`
  (narrowed to the mismatch code) and `claim-alg-sha1` (now equal to
  c2patool's failure set); a fuzz replay (seed 100 ×40: 0 faults). One
  script slip caught by its own guard (the JUMBF type read at +8 instead
  of +4). Reasoned: why the hole was invisible to every corpus and to
  fuzzing (no writer omits the binding), and the corpus-policy lesson.
- Decided by Maurice: start step 47.


## 2026-09-22 — CI green on steps 46–47
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `6aece53..97cab87` (three commits); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean, Deptrac 0 violations. Run `35708908130` on `97cab87`:
  conclusion `success`; `composer check` on PHP 8.3 / 8.4 / 8.5 each
  `success` with `Tests: 295 passed` (3502 assertions on 8.3, 3504 on
  8.4/8.5); `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 48: the absence audit
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat adviseer je nu te doen?" (answered: the absence audit
  first, then release hygiene, then M7) and "akkoord, begin met de
  afwezigheids-audit".
- Produced: `bin/make-absence-variants.php`; `tests/Fixtures/absence/`
  (four signed variants, the throw-away root and its settings, README);
  `tests/Fixtures/c2patool/absence/` (eight JSONs, README);
  `notes/step-48-absence-audit.md` (the inventory and the findings);
  rows in `NOTES.md` and `docs/milestones.md`; this entry. No change
  under `src/`.
- Measured: every existing variant through the front door, listing
  those whose only failures are the broken signature (all intended-valid
  variants, none an absence); the four new variants built (keys deleted,
  no PEM private-key header under the fixtures) — the first build showed
  `no-actions`/`no-thumbnail` `Invalid` for `assertion.dataHash.mismatch`
  because a removed box shortens the store, hence the re-binding in the
  script; c2patool on each with and without the root (`no-actions`
  `Invalid` — `assertion.action.malformed`; the others `Valid`/`Trusted`
  or both refuse); this verifier on each (`no-actions` `Valid`/`Trusted`);
  c2pa-rs `claim.rs` 0.90.22 `verify_actions` read for the rule and its
  v1 exemption; `composer check` green, 295 tests. One c2patool call of
  mine failed on a quoted argument and was rerun. Reasoned: the
  inventory of gates and the SPEC-018 proposal.
- Decided by Maurice: start the absence audit.

## 2026-09-22 — SPEC-018 as a draft
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-018 als draft".
- Produced: `specs/SPEC-018-actions-assertion.md` (draft, six criteria,
  API sketch); a row in `docs/milestones.md`; this entry.
- Measured: every readable corpus manifest (49) — claim version, actions
  labels, which list holds the assertion and its first action: eight v2
  manifests all open with `created`/`opened`; six v1 manifests carry no
  actions assertion and one (`exp-test1.png`) opens with `c2pa.edited`,
  all accepted by c2patool as v1. Reasoned: the two normative rules
  versus c2pa-rs's content family; the v1 exemption from
  `verify_actions`; the gate for unvouched assertions.
- Decided by Maurice: none yet (the draft awaits approval).

## 2026-09-22 — SPEC-018 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-018 status `approved`; the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing new.
- Decided by Maurice: SPEC-018 approved as drafted.

## 2026-09-22 — Step 49a: the SPEC-018 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 49a".
- Produced: `bin/make-absence-variants.php` extended (two content
  variants, `rehashEntry()`); `tests/Fixtures/absence/actions-first-edited.*`,
  `actions-empty.*` and the regenerated six with their root; c2patool's
  JSON/stderr under `tests/Fixtures/c2patool/absence/`; README rows;
  `tests/Unit/Manifest/ActionsCheckTest.php` (six tests); SPEC-018
  amendment 1 and the `checkAssertions()` seam in its API sketch;
  `notes/step-49-actions-check.md`; rows in `NOTES.md` and
  `docs/milestones.md`; this entry.
- Measured: the six variants built (keys deleted, no PEM private-key
  header under the fixtures); c2patool on each with and without the root
  (`actions-first-edited` `Invalid` on the manifest url; `actions-empty`
  exit 1 "No Action array in Actions"); this verifier `Valid`/`Trusted`
  on both; `vendor/bin/pest --group=SPEC-018` → 6 failed, AC1 on the
  verdict (`Valid` ≠ `Invalid`), the rest on the missing enum case and
  class; the whole suite 295 passed beside them; Pint clean. Reasoned:
  why no signed v1 variant can come from the v2 fixture.
- Decided by Maurice: start 49a.

## 2026-09-22 — Step 49b: ActionsCheck, green
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 49b".
- Produced: `src/Manifest/ActionsCheck.php`; `StatusCode::AssertionActionMalformed`;
  the `actions` step in `src/Verifier/Verifier.php`; SPEC-018 amendment 2,
  Traceability, status `implemented`; nine older tests' `checks_performed`
  literals and the enum count; the 49b section of
  `notes/step-49-actions-check.md`; rows in `NOTES.md` and
  `docs/milestones.md`; this entry.
- Measured: the first run with the class in place — 2 of 6 green; the
  manifest url in c2patool's JSON (the bare label) and two variadic
  `toContain` slips of mine; then `composer check` green with 301 tests;
  the six absence variants and two corpus files by hand (the table in
  the note); a fuzz replay, 0 faults. Reasoned: copying c2patool's
  bare-label url for the drift alarms' sake.
- Decided by Maurice: go on with 49b.


## 2026-09-22 — CI green on steps 48–49
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `97cab87..c4c10c0` (six commits); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean, Deptrac 0 violations. Run `35711271938` on `c4c10c0`:
  conclusion `success`; `composer check` on PHP 8.3 / 8.4 / 8.5 each
  `success` with `Tests: 301 passed` (3616 assertions on 8.3, 3618 on
  8.4/8.5); `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 50: release hygiene
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de release-hygiëne".
- Produced: `README.md` (rewritten), `SECURITY.md`, `CONTRIBUTING.md`,
  `CHANGELOG.md`, `docs/comparison.md`, `notes/step-50-release-hygiene.md`;
  rows in `NOTES.md` and `docs/milestones.md`; this entry. No code.
- Measured: a live report of `fixture-signed.jpg` under the full settings
  (the README example); the exception lists in `tests/Pest.php` and
  `VerifierTest` for the comparison's counts (two counts corrected after
  a first draft: 10 official `_MULTI` files, four subset-only variants);
  the milestone dates; `composer check` green, 301 tests; the five files
  searched for local paths and the local instruction file — none.
  Reasoned: the wording of scope, vulnerability and non-vulnerability in
  `SECURITY.md`; the contributor rules as a restatement of the project's
  own.
- Decided by Maurice: start the release hygiene.


## 2026-09-22 — CI green on step 50
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `c4c10c0..d12c5a7` (two commits); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean. Run `35711867418` on `d12c5a7`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 301
  passed`; `all green` `success`.
- Decided by Maurice: push.

## 2026-09-22 — Step 51: the amendment list
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "wat adviseer je nu te doen?" (answered: confirm the amendments,
  then a CLI spec, then the market-scan note, then the public/private
  decision, then M7) and "maak de amendment-lijst".
- Produced: `notes/step-51-amendments-for-confirmation.md` (51 amendments
  over 17 specs, by weight, with the ones Maurice decided at the time
  marked and a confirmation column); SPEC-006 amendment 1 (floats)
  written out — it had been a stub ("step 37 …") since step 37, and the
  list's numbering (AC6/AC7 and two cross-references in SPEC-010 and
  SPEC-013 spoke of amendments 2 and 3) brought in line with the two
  entries that exist; rows in `NOTES.md` and `docs/milestones.md`; this
  entry.
- Measured: the Amendments sections of every spec extracted by script
  (counts per spec in the note's total); `bin/spec-check.php` OK.
  Reasoned: the weight classes and which amendments carry a decision.
- Decided by Maurice: none yet — the page awaits his confirmation.

## 2026-09-22 — The amendments confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "bevestigd, alle drie de groepen".
- Produced: the confirmation column of `notes/step-51-amendments-for-confirmation.md`
  filled and dated; the sixteen group-A amendment lines in nine specs
  stamped "confirmed by Maurice van Loon, 2026-09-22"; the milestones
  row; this entry.
- Measured: `bin/spec-check.php` OK; 16 stamps placed by script, 44
  table rows dated. Reasoned: nothing.
- Decided by Maurice: all 51 amendments confirmed — the six rules he had
  decided at the time and the ten rules made under the measurement
  clause (SPEC-013 #7 the CAWG refusal among them), the fifteen
  report/API changes, the twenty literals.


## 2026-09-22 — CI green on step 51; no NLnet application
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar", then "ik ga geen NLNet-aanvraag doen".
- Produced: pushed `d12c5a7..9c367ed` (three commits); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean. Run `35712457950` on `9c367ed`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success` with `Tests: 301
  passed`; `all green` `success`.
- Decided by Maurice: push; **no NLnet/Restack application** — the
  3 November 2026 deadline no longer binds anything in this repository,
  and "private until after the application" no longer gates going public.

## 2026-09-22 — SPEC-019 drafted: the command line; M7 before public
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-019 als draft"; mid-way, "Ik wil M7 wel
  voordat het publiek gaat".
- Produced: `specs/SPEC-019-command-line.md` (draft: `bin/c2pa-verify
  <file> [--settings <path>]`, `toJson()` + newline on stdout, `Error: …`
  on stderr, exit 0/1/2 by verdict, a `Cli\Command::run()` tested
  in-process, AC1–AC12); the milestones section "After M6"; this entry.
- Measured: c2patool 0.27.22's exit status on ten inputs (`c2patool <file>
  >/dev/null 2>err; rc=$?`): 0 on a Valid *and on an Invalid* report, 1
  with `Error: …` and no JSON on no manifest / no hard binding /
  unsupported type / missing file / unparsable settings, **0 with a
  missing settings file silently ignored**, 2 on usage faults. A first
  measurement that read `$?` after a command substitution said 0 for
  everything and was discarded. Reasoned: that the exit status should
  carry the verdict (0 Trusted/Valid, 1 Invalid, 2 no report) and that an
  unreadable settings file must be a refusal — both departures from
  c2patool, named in the spec; my earlier proposal "exit code as
  c2patool's" was reasoned and wrong, corrected in the spec's Problem.
- Decided by Maurice: SPEC-019 as a draft; **M7 (ingredient manifests)
  before the repository goes public**.

## 2026-09-22 — SPEC-019 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-019 status `approved`, the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing.
- Decided by Maurice: SPEC-019 approved as drafted — the exit status
  carries the verdict (0 / 1 / 2) and an unreadable settings file is a
  refusal, both departures from c2patool.

## 2026-09-22 — Step 52a: the SPEC-019 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 52a".
- Produced: `tests/Unit/Cli/CommandTest.php` (12 tests, AC1–AC12),
  `tests/Fixtures/trust/unknown-key.settings.json` (+ README row),
  `notes/step-52-command-line.md`, the milestones and NOTES rows; this
  entry.
- Measured: `vendor/bin/pest --group=SPEC-019` — 12 failed, all
  `Class "Provemark\C2paVerifier\Cli\Command" not found`; Pint passes;
  PHPStan's three findings on the file are the missing class.
  `fopen()` on a directory succeeds on macOS and the verifier then reads
  nothing (a `fread` notice, "unsupported file type") — the command must
  refuse directories itself (AC6's second case). Reasoned: AC11 uses the
  library, not c2patool's JSON, as its oracle — the report's equality with
  c2patool is SPEC-013's alarm.
- Decided by Maurice: start 52a.

## 2026-09-22 — Step 52b: the command line built; SPEC-019 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 52b".
- Produced: `src/Cli/Command.php`, `bin/c2pa-verify`, `composer.json`
  `bin`, the `Cli` layer in `deptrac.yaml`; SPEC-019 → `implemented`
  (Traceability, amendment 1); `src/Manifest/ManifestStore.php`
  (`claim_generator_info` through `plain()`), SPEC-007 amendment 5 and
  its test; README "From the shell", `docs/comparison.md` (two rows),
  `CHANGELOG.md`; the 52b half of `notes/step-52-command-line.md`, the
  milestones and NOTES rows; this entry.
- Measured: 12 SPEC-019 tests red → green; on the way AC11 found the
  corpus count wrong (two names shared across corpora; keyed by path
  now, 69 files) and then `VerificationReport::toJson()` throwing
  `JsonException` on `writers/openai-20260826-c2pa_2x.png` — a
  `CborBytes` at `claim_generator_info/0/icon/hash`, located with a
  walk over `toArray()`; regression test seen red, then green.
  `composer check` exit 0, 314 tests. Shell runs: Trusted → 0, Invalid →
  1, missing file / missing settings → 2 with `Error: …`. Reasoned:
  `is_dir()` as a guard before `fopen()`; settings read before the file.
- Decided by Maurice: go ahead with 52b.

## 2026-09-22 — Push after step 52; CI red on PHP 8.5, a flaky second
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar", then "begin daarna met de m7 meting".
- Produced: pushed `9c367ed..ded2fcd` (five commits); run 35714422755:
  8.3 and 8.4 `success`, 8.5 `failure` — SPEC-019 AC11 on
  `truepic-20230212-camera`: the `signingCredential.expired` message
  names "now" to the second and the two runs straddled one. AC11 masks
  that timestamp on both sides (`tests/Unit/Cli/CommandTest.php`); the
  note's CI paragraph; this entry.
- Measured: pre-push 0 attribution lines, no `*.key`, no PEM private-key
  header, visibility `PRIVATE`, tree clean; the failing diff read from
  `gh run view --log-failed`; `composer check` exit 0, 314 tests.
  Reasoned: masking one clock-bearing message keeps the rest byte-exact.
- Decided by Maurice: push; the M7 measurement next.

## 2026-09-22 — CI green on step 52
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (the push above).
- Produced: pushed `ded2fcd..92b1825`; this entry.
- Measured: run 35714591867 on `92b1825`: conclusion `success`, `composer
  check` on PHP 8.3 / 8.4 / 8.5 each `success`, 314 passed. Reasoned:
  nothing.
- Decided by Maurice: none.

## 2026-09-22 — Step 53: ingredients measured before M7
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "begin daarna met de m7 meting".
- Produced: `notes/step-53-ingredients-measured.md`, the M7 section in
  `docs/milestones.md`, the NOTES row; this entry. No code.
- Measured: a scratch script over the 18 multi-manifest corpus files with
  this verifier's own parsers — manifest boxes and kinds, every ingredient
  assertion's version/relationship/fields, each manifest reference hashed
  as box payload and as claim CBOR against the hashed URI (12 files legacy,
  6 payload, 1 refused `c2um`, 1 reference not in the store), active =
  last box against every oracle; c2patool's recorded JSON summarised
  (state, active failures, per-delta codes, recorded ingredient
  statuses). Read: C2PA 2.4 (downloaded, §8.4.2.3, §11.2.3, §15.11,
  §15.12, §18.16), c2pa-rs 0.90.22 `store.rs`, `validation_results.rs`,
  `validation_status.rs` (fetched at the tag). Reasoned: the three-spec
  split and the four proposals in the note's §4.
- Decided by Maurice: none yet — the note ends with the proposals.

## 2026-09-22 — SPEC-020 drafted: the ingredient assertion and the manifest graph
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-020 als draft".
- Produced: `specs/SPEC-020-ingredient-assertion-and-manifest-graph.md`
  (draft, AC1–AC10), the milestones row; this entry.
- Measured: the sixteen single-manifest oracle files with ingredient
  assertions all carry `ingredient.unknownProvenance` under
  `ingredientDeltas` (a python pass over `tests/Fixtures/c2patool/`);
  c2patool's `ingredients[]` keys on three oracles (`manifest_data`,
  `label`, `active_manifest`, `validation_status` omitted when empty,
  thumbnail identifiers made absolute against the referring manifest);
  c2patool leaves `c2pa.ingredient*` and `c2pa.thumbnail.ingredient.*`
  out of `assertions[]` where this verifier lists them today. Read:
  c2pa-rs 0.90.22 `assertions/ingredient.rs` (fetched at the tag) —
  the required fields per version, `relationship` an enum, version > 3
  refused, no `digitalSourceType` check. Reasoned: the scope field on
  `ValidationStatus`, the bounds 32/256, following the specification
  (not c2pa-rs) on `activeManifest` + `digitalSourceType`.
- Decided by Maurice: SPEC-020 as a draft; the step-53 proposals
  (three specs, attested failures copied with the guard, redactions
  refused until a fixture, legacy hash accepted, bounds) taken as
  agreed by "akkoord".

## 2026-09-22 — SPEC-020 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-020 status `approved`, the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing.
- Decided by Maurice: SPEC-020 approved as drafted.

## 2026-09-22 — Step 54a: the SPEC-020 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 54a".
- Produced: `bin/make-ingredient-variants.php`, `tests/Fixtures/ingredient/`
  (11 signed variants + throw-away root + README),
  `tests/Fixtures/c2patool/ingredient/` (5 JSON, 6 stderr, README),
  `tests/Unit/Manifest/IngredientAssertionTest.php`,
  `tests/Unit/Manifest/ManifestGraphTest.php`,
  `tests/Unit/Verifier/IngredientDeltasTest.php` (13 tests),
  `notes/step-54-ingredient-assertion-and-graph.md`, the milestones and
  NOTES rows; this entry.
- Measured: every variant `Valid` here today (`bin/c2pa-verify`);
  c2patool on the eleven (exit codes, stderr, JSON — see the note);
  `pest --group=SPEC-020` 13 failed (three substantive); Pint and PHPStan
  on the script clean. The variants were regenerated once and the
  c2patool JSON re-recorded after it. Reasoned: the malformed rules as
  the union of specification and c2pa-rs; the read-vs-skip question on a
  mismatched ingredient assertion, raised for the maintainer.
- Decided by Maurice: start 54a.

## 2026-09-22 — Step 54b: the ingredient graph built; SPEC-020 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 54b".
- Produced: `src/Manifest/{Relationship,IngredientAssertion,ManifestGraph}.php`;
  three `StatusCode` cases, `ValidationStatus::$ingredientUri`,
  `ingredientDeltas` in `ValidationResult::toArray()`, `ingredients` in
  `ManifestStore::toArray()`, the graph in `Verifier`; SPEC-020 →
  `implemented` with Traceability and amendments 1–3; the 54b half of
  `notes/step-54-ingredient-assertion-and-graph.md`, CHANGELOG,
  `docs/comparison.md`, the milestones and NOTES rows; this entry.
- Measured: 13 red → green; `composer check` exit 0, 327 tests; five
  enum drift alarms grown (34 codes). Four findings on real files
  corrected the approved text: the two remote corpus files carry no
  manifest store; c2pa-rs writes `alg: sha256` on its ingredient
  reference; the `E-clm` files keep an unreferenced manifest; c2patool
  omits `manifest_data` for a label not in the store and prints an
  ingredient thumbnail where it lives. c2patool's delta list is a
  subsequence of the walk (it drops statuses the ingredient assertion
  recorded — SPEC-021's subject). Reasoned: the walk as a private static
  method rather than a closure (PHPStan ignores docblocks on closures).
- Decided by Maurice: go ahead with 54b.

## 2026-09-22 — Step 55 and SPEC-021 drafted: validating the ingredient manifests
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe eerst validatie van de gevonden manifests".
- Produced: `notes/step-55-ingredient-validation-measured.md`,
  `specs/SPEC-021-ingredient-validation.md` (draft, AC1–AC10), the
  milestones and NOTES rows; this entry. No code.
- Measured: two scratch scripts over the seventeen readable
  multi-manifest files — six references hash the manifest box payload,
  eleven the claim's CBOR (legacy; c2patool stays silent there); this
  verifier's existing checks on every referenced manifest, then the
  dropping of what the ingredient assertion recorded, give c2patool's
  delta failure codes on 14 of 17 and its `validation_state` on 16 of 18
  (the two: `signingCredential.expired` from the named TSA leniency);
  the delta contents of four oracles read code by code; `openssl verify`
  on the cawg chain, which showed an apparent leniency to be a settings
  artefact (the writers oracles were recorded without settings).
- Decided by Maurice: validate the found manifests before pushing —
  SPEC-021 first, the push after.

## 2026-09-22 — SPEC-021 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-021 status `approved`, the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing.
- Decided by Maurice: SPEC-021 approved as drafted — the ingredient
  manifests validated, what the ingredient assertion recorded dropped
  with the active-manifest guard, redactions refused until a fixture,
  SPEC-013 amendment 5 lifted.

## 2026-09-22 — Step 56a: the SPEC-021 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 56a".
- Produced: `bin/make-ingredient-manifest-variants.php`,
  `tests/Fixtures/ingredient-manifest/` (3 variants + throw-away root +
  settings + README), `tests/Fixtures/c2patool/ingredient-manifest/`
  (3 JSON + README), `tests/Unit/Verifier/IngredientManifestCheckTest.php`
  (9 tests), `notes/step-56-ingredient-validation.md`, the milestones and
  NOTES rows; this entry.
- Measured: c2patool on the three variants (the broken ingredient
  signature is reported *next to* `ingredient.manifest.validated`; the
  recorded `ingredient.unknownProvenance` naming the active manifest is
  not dropped; the redacting claim is `assertion.selfRedacted`);
  `pest --group=SPEC-021` 7 failed, 2 passed — the two were already true
  (the redaction refusal lives in `HashedUriCheck` since SPEC-011, and
  the data hash runs on the active manifest only). The JPEG rebuild was
  wrong at first (the 4-byte packet sequence number skipped) and produced
  a file c2patool read as "No claim found"; a byte-exact round-trip
  assertion now guards it. Reasoned: the hash-mismatch case through the
  seam (no writer ships one), AC5 tested at the seam and on the file.
- Decided by Maurice: start 56a.

## 2026-09-22 — Step 56b: the ingredient manifests validated; SPEC-021 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 56b".
- Produced: `src/Verifier/IngredientManifestCheck.php`, two `StatusCode`
  cases, `ingredients` in `checks_performed`, the multi-manifest refusal
  removed from `Verifier`; SPEC-021 → `implemented` (Traceability,
  amendments 1–3), SPEC-013 amendment 11 (amendment 5 lifted); five
  existing criteria updated (SPEC-013 AC11/AC12, SPEC-017's helper, the
  enum count, SPEC-020 AC6); the 56b half of the note, CHANGELOG,
  `docs/comparison.md`, the milestones and NOTES rows; this entry.
- Measured: 7 red → 9 green; `composer check` exit 0, 336 tests;
  `bin/fuzz.php 20260922 3` — 312 runs, 0 faults, one survivor that
  c2patool also calls `Trusted`. Seventeen multi-manifest files are
  measured instead of refused; sixteen verdicts equal c2patool's, the
  two others (`ocsp`, `ocsp_with_assertion`) by the named TSA leniency.
  Two approved test literals were wrong and were corrected against the
  files. Reasoned: the check belongs in the Verifier layer (Deptrac).
- Decided by Maurice: go ahead with 56b.

## 2026-09-22 — CI green on steps 53–56 (M7's first two specs)
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `92b1825..76ef774` (ten commits: the CI record of step
  52, step 53's measurement, SPEC-020 draft/approve/red/green, step 55's
  measurement, SPEC-021 draft/approve/red/green); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean. Run `35724724999` on `76ef774`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success`, 336 passed;
  `all green` `success`. Reasoned: nothing.
- Decided by Maurice: push.

## 2026-09-22 — SPEC-022 drafted: update manifests
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-022 als draft".
- Produced: `specs/SPEC-022-update-manifests.md` (draft, AC1–AC9), the
  milestones row; this entry. No code.
- Measured: `c2pa-rs/update_manifest.jpg` read by hand (the parser
  refuses the `c2um` box): two manifests — the parent `c2ma` with seven
  assertions and a `c2pa.hash.data` excluding `{start 9964, length
  18874}`, and the active `c2um` (claim v2) with `c2pa.actions.v2`
  (`c2pa.opened`, `c2pa.edited.metadata`), `c2pa.time-stamp` and one
  `parentOf` ingredient; the store's range in the file is `{9964,
  43607}`, so the parent's exclusion is stale by 24 733 bytes — the
  §15.12.1.1 adjustment is the crux. c2patool: `Trusted`, with
  `assertion.dataHash.match` under the **active** manifest and one delta
  (`ingredient.manifest.validated`, url ending `/c2pa.claim`). The
  parent's `claim_generator_info` is `[]`, which this verifier refuses
  today. Read: C2PA 2.4 §11.2.3, §11.2.5, §15.11.2.2, §15.12, §15.12.1.1;
  c2pa-rs `claim.rs` (`ALLOWED_UPDATE_MANIFEST_ACTIONS`,
  `verify_internal`) and `store.rs` (`get_hash_binding_manifest`).
  Reasoned: the codes per broken rule, the adjustment's bounds (the
  cover rule still applies afterwards, so it can never hide bytes
  outside the store).
- Decided by Maurice: SPEC-022 as a draft.

## 2026-09-22 — SPEC-022 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-022 status `approved`, the milestones row; this entry.
- Measured: `bin/spec-check.php` OK. Reasoned: nothing.
- Decided by Maurice: SPEC-022 approved as drafted — `c2um` read, the
  §11.2.3 rules, the binding through the `parentOf` chain and the
  §15.12.1.1 exclusion adjustment with the cover rule kept over it.

## 2026-09-22 — Step 57a: the SPEC-022 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "begin met 57a".
- Produced: `bin/make-update-manifest-variants.php`,
  `tests/Fixtures/update-manifest/` (6 variants + throw-away root +
  settings + README), `tests/Fixtures/c2patool/update-manifest/`
  (3 JSON, 3 stderr, README),
  `tests/Unit/Verifier/UpdateManifestTest.php` (9 tests),
  `notes/step-57-update-manifests.md`, the milestones and NOTES rows;
  this entry.
- Measured: c2patool on the six variants — `manifest.update.invalid` for
  a disallowed action, `assertion.dataHash.mismatch` for a byte outside
  the store, `manifest.multipleParents` for two parents, and three hard
  exits without JSON ("assertion missing", "claim missing hard binding"
  ×2); this verifier says `general.error` on the five JPEG variants (the
  `c2um` refusal) and **`Trusted`** on the two-parent PNG — a leniency
  AC6 closes. `pest --group=SPEC-022`: 9 failed, each for its own
  reason. The APP11 writer asserts a byte-exact round trip before
  writing. Reasoned: AC4's fourth rule and AC4(c)'s relationship value
  are tested differently than the approved text says (the claim's CBOR
  uses indefinite lengths) — both for the amendment list.
- Decided by Maurice: start 57a.

## 2026-09-22 — Step 57b: update manifests; SPEC-022 implemented, M7 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 57b".
- Produced: `src/Manifest/UpdateManifestCheck.php`; `c2um` read and
  `c2tm` refused in `JumbfParser`; `Manifest::$isUpdateManifest`; the
  §15.12.1.1 adjustment in `DataHashCheck`; three `StatusCode` cases; the
  update exemption in `ActionsCheck`; the store-wide drop set in
  `IngredientManifestCheck`/`Verifier`; SPEC-022 → `implemented`
  (Traceability, amendments 1–5) and amendments in SPEC-005, SPEC-018
  (#3) and SPEC-021 (#4); the 57b half of the note, CHANGELOG,
  `docs/comparison.md`, `tests/Pest.php`, five existing criteria, the
  milestones and NOTES rows; this entry.
- Measured: 9 red → green; `composer check` exit 0, 345 tests;
  `bin/fuzz.php 20260922 2` — 208 runs, 0 faults. Four findings on the
  files: c2patool calls `hash-in-update` `Trusted` because c2pa-rs's rule
  for it is unreachable (we are stricter, by the specification and named);
  SPEC-018's update exemption existed only on paper; an empty
  `claim_generator_info` is rendered by c2patool and so kept; the drop
  set must be store-wide (one delta against our three). A near-miss:
  removing `update_manifest` from a list took it out of
  `SPEC013_RS_CORPUS` itself — the CLI's file count (68 against 69)
  caught it.
- Decided by Maurice: go ahead with 57b.

## 2026-09-22 — CI green on step 57: M7 complete
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `76ef774..3b69165` (five commits: the CI record of
  step 56, SPEC-022 draft/approve/red/green); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean. Run `35727857709` on `3b69165`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success`, 345 passed;
  `all green` `success`. Reasoned: nothing.
- Decided by Maurice: push.

## 2026-09-22 — Step 58: the amendment list since step 51
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak de amendment-lijst".
- Produced: `notes/step-58-amendments-for-confirmation.md` (seventeen
  amendments over eight specs, one line each, sorted by weight, with the
  confirmation column empty); SPEC-005's amendment given a proper
  `## Amendments` section and a number; the milestones and NOTES rows;
  this entry.
- Measured: the amendment counts per spec read out of the files
  (`awk` over each `## Amendments` section); `bin/spec-check.php` OK.
  Reasoned: the weights (A: six, B: two, C: nine) and the two lines
  flagged for a second look — SPEC-022 #2 (stricter than c2patool on a
  rule c2patool has but cannot reach) and SPEC-013 #11 (eighteen
  verdicts move).
- Decided by Maurice: none yet — the page is for his confirmation.

## 2026-09-22 — The seventeen amendments confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "bevestigd, alle drie de groepen".
- Produced: the confirmation column of
  `notes/step-58-amendments-for-confirmation.md` filled and dated, with a
  Confirmation section naming the two flagged lines; the seven group-A
  amendment lines in SPEC-005, SPEC-013, SPEC-018, SPEC-021 and SPEC-022
  stamped "confirmed by Maurice van Loon, 2026-09-22"; the milestones and
  NOTES rows; this entry.
- Measured: `bin/spec-check.php` OK; 18 table rows dated, 7 stamps
  placed by script. Reasoned: nothing.
- Decided by Maurice: all seventeen amendments confirmed — among them
  that a store with more than one manifest is no longer refused
  (SPEC-013 #11), that `c2um` is read and `c2tm` refused (SPEC-005),
  that the opening rule spares an update manifest (SPEC-018 #3), that a
  hash assertion in an update manifest stays **stricter than c2patool**
  (SPEC-022 #2), that an empty `claim_generator_info` is read
  (SPEC-022 #4), and that the drop set is store-wide (SPEC-021 #4).

## 2026-09-22 — CI green on step 58; the amendment round closed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `3b69165..c4b4ed8` (three commits: the CI record of
  step 57, the amendment list, its confirmation); this entry.
- Measured: before the push, 0 attribution lines, no tracked `*.key`, no
  PEM private-key header under the fixtures, visibility `PRIVATE`, tree
  clean. Run `35728766450` on `c4b4ed8`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success`, 345 passed;
  `all green` `success`. Reasoned: nothing.
- Decided by Maurice: push. Open, and his alone: whether the repository
  goes public now that M7 is done, and whether M8 (ISOBMFF) comes first.

## 2026-09-22 — Step 59: the coverage matrix
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Ik wil eerst zeker weten dat deze lib werkt op alle bestanden
  dat het aankan" — then "akkoord, begin met de matrix".
- Produced: `bin/make-matrix-fixtures.php`, `tests/Fixtures/matrix/`
  (23 signed files + the test-root settings + README),
  `tests/Fixtures/c2patool/matrix/` (46 oracle JSONs + README),
  `tests/Unit/Verifier/MatrixTest.php` (AC16–AC18, the fifth drift
  alarm), SPEC-013 amendment 12, `notes/step-59-coverage-matrix.md`, the
  milestones and NOTES rows; this entry.
- Measured: first what the fixtures cover — over the four corpora, 50
  files: jpeg 45 / png 4 / webp 1, Es256 11 / Es384 1 / Ps256 38, sha256
  in all fifty; over every fixture directory, 165 files: Es512, Ps384,
  Ps512 and Ed25519 in **no file at all**, sha512 in none. Then the
  matrix: 21 files signed with c2patool 0.27.22 and c2pa-rs's test
  certificates (pinned to `c2pa-v0.90.22`, keys deleted at the end of
  the run), plus `es256-sha384.png` and `es256-sha512.png` made by
  surgery because c2patool writes sha256 into the claim whatever the
  signature algorithm is. All 23: `Trusted` with the roots, `Valid`
  untrusted without settings, state, failure codes, `signature_info.alg`
  and certificate serial equal to c2patool's. `composer check` exit 0,
  348 tests. Reasoned: thumbnails off (100 KB → 15 KB per file); the
  gaps that remain (one oracle, no timestamp and no claim v1 in the
  matrix) named in the note rather than papered over.
- Decided by Maurice: the matrix first, before the public decision.

## 2026-09-22 — The matrix finds a verdict that depended on the PHP version
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (the push of step 59; CI answered).
- Produced: pushed `c4b4ed8..a1d2a5e`; CI run 35730308123 red on **PHP
  8.3 only**; the cause found and fixed in `src/Trust/Certificate.php`
  (`keyFacts()` reads the Ed25519 OID out of the SPKI), SPEC-015
  amendment 5, a regression test (AC11 in
  `tests/Unit/Trust/CertificateProfileCheckTest.php`), the note's fifth
  section, CHANGELOG, `docs/comparison.md`, the milestones and NOTES
  rows; this entry.
- Measured: `matrix/ed25519.jpg` `Invalid` on PHP 8.3 against c2patool's
  `Trusted`; reproduced locally with php@8.3 —
  `signingCredential.invalid: key of type other (256 bits)` while the
  signature itself verified (`claimSignature.validated`). After the fix,
  PHP 8.3 gives `Trusted`, the same as 8.4/8.5. Whole suite on both:
  349 passed on 8.5 and on 8.3. Reasoned: the bug has been there since
  SPEC-015 (M5) and no fixture could see it, because no file carried an
  Ed25519 signature until step 59.
- Decided by Maurice: none.

## 2026-09-22 — CI green again on step 59
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: (the fix above).
- Produced: pushed `a1d2a5e..e14ccf4`; this entry.
- Measured: run `35730903562` on `e14ccf4`: conclusion `success`;
  `composer check` on PHP 8.3 / 8.4 / 8.5 each `success`, 349 passed —
  the first run where PHP 8.3 agrees with the other two on every
  Ed25519 file. Reasoned: nothing.
- Decided by Maurice: none.

## 2026-09-22 — Step 60: the absence audit for M7
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de afwezigheids-audit".
- Produced: `bin/make-m7-absence-variants.php` (this project's first
  two-manifest store builder), `tests/Fixtures/m7-absence/` (4 stores +
  both-roots settings + throw-away root + README),
  `tests/Fixtures/c2patool/m7-absence/` (4 oracles + README),
  `tests/Unit/Verifier/M7AbsenceTest.php` (4 tests),
  `notes/step-60-m7-absence-audit.md`, two rows in
  `docs/comparison.md`, the milestones and NOTES rows; this entry.
- Measured: the inventory of every gate M7 added (13 rows), three of
  which had no file; the four stores through this verifier and c2patool
  with the same settings — control `Trusted` both, `ingredient-no-actions`
  `Invalid` with `assertion.action.malformed` both, `unreferenced-broken`
  `Trusted` both (its signature proven broken by checking it directly),
  `no-claim-signature` `Trusted` both. `composer check` exit 0, 353
  tests. Two build lessons recorded: the fixture's claim names its
  signature box absolutely (so a relabelled copy must be re-signed), and
  the copy must drop its thumbnail or the store passes 65535 bytes and
  the exclusion can no longer be a two-byte CBOR integer. Reasoned: no
  code of our own for an unreferenced manifest (§15 has none, and the
  project invents none) — it is named in `docs/comparison.md` instead.
- Decided by Maurice: run the absence audit.

## 2026-09-22 — CI green on step 60
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: pushed `5a89dc1..6268cbb` (the absence audit for M7); this
  entry.
- Measured: before the push, 0 attribution lines, no tracked key or PEM
  private-key header, visibility `PRIVATE`, tree clean. Run
  `35735714668` on `6268cbb`: conclusion `success`; `composer check` on
  PHP 8.3 / 8.4 / 8.5 each `success`, 353 passed. Reasoned: nothing.
- Decided by Maurice: push.

## 2026-09-22 — Step 61: a second, independent oracle
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de Go-verifier als tweede oracle".
- Produced: `tools/go-oracle/` (a dozen lines around `c2pa.Validate`,
  its go.mod/go.sum and a README), `notes/step-61-second-oracle.md`, a
  new section in `docs/comparison.md`, the milestones and NOTES rows;
  this entry. No product code changed.
- Measured: 257 files (92 corpus + matrix, 165 variants) through
  `richardwooding/c2pa` v0.22.0 in a `golang:1.26` container, each with
  the same trust anchors this verifier was given. Results: the Go
  verifier reports `assertion.dataHash.mismatch` on
  `c2pa-rs/update_manifest.jpg`, where hashing the file both ways shows
  the recorded digest matches the exclusion **adjusted** to the store's
  current range (C2PA 2.4 §15.12.1.1) — a false `Invalid` of theirs;
  thirteen files this verifier refuses are accepted by both other
  implementations (strictness already named in SPEC-001/002/003/005/007);
  two profile variants (`no-digital-signature`, `eku-c2pa`) are refused
  by the Go verifier and `Trusted` here and at c2patool, both by the
  maintainer's step-33 decision to mirror c2pa-rs. **No file where
  another implementation found a fault this verifier missed.** A first
  run showed ten more differences that were nothing but
  `signingCredential.untrusted` from passing the wrong anchors file;
  re-run per family, they disappeared. Reasoned: that the Go mismatch is
  a bug rather than a reading — the digest decides.
- Decided by Maurice: run the second oracle. Open for him: whether to
  report the finding to that project.

## 2026-09-22 — CI on step 61
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the second-oracle step and the CI record of
  step 60.
- Produced: pushed `3dd5346` and `6018ecd` to `origin/main`. Before the
  push, `tools/go-oracle/` turned out to be untracked: `.gitignore`
  ignored all of `tools/`, a rule written for the downloaded `c2patool`
  binary, while `notes/step-61-second-oracle.md` and `docs/comparison.md`
  already pointed at the directory. The rule is now `tools/*` with
  `!tools/go-oracle/`, so the binary stays ignored and the four source
  files (~4.5 KB) are in the step-61 commit where the note can reach
  them.
- Measured: the pre-push checks — attribution 0, repository PRIVATE,
  tree clean; the private-key grep returned one hit, read and found to be
  prose *about* the check (`AI-LOG.md` and a removed line of the writers
  README), not key material. CI run 35738537014 on `6018ecd`: success on
  PHP 8.3, 8.4 and 8.5, 353 tests. Reasoned: nothing.
- Decided by Maurice: push. Open for him: whether the second-oracle
  finding goes to that project, and the public decision.

## 2026-09-22 — Step 62, public-readiness
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Ik wil eerst zeker weten dat de repo netjes is voor public" —
  establish that the repository is fit to be seen before it is, and then
  "akkoord, begin met stap 62" on the three repairs the audit named.
- Produced: `README.md` and `SECURITY.md` corrected (M0–M7, ingredient
  manifests moved from the not-verified list to the verified one, the
  corpus numbers re-counted, the second oracle named); `.gitattributes`
  added; the repository description and nine topics set;
  `notes/step-62-public-readiness.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: six secret patterns over the whole history, 0 each; local
  paths in tracked files, 0; `CLAUDE.md` referenced once, in `.gitignore`;
  dead relative links in tracked markdown, 0; `TODO`/`FIXME`/`XXX`/`HACK`,
  0; secrets in CI, none; `php bin/spec-check.php` OK on 23 specs and 28
  test files; the dist `git archive --format=tar HEAD | wc -c` 62.9 MB
  before and 1.9 MB with `--worktree-attributes` after, `tests/` being
  63 440 kB of it against `src/` 500 kB; the five corpora hold 96 distinct
  files, counted by path; `composer check` exit 0, 353 tests, 7176
  assertions. Reasoned: which paths still belong in the dist — everything
  the README links to, so the package stays self-describing.
- Decided by Maurice: run the audit before any visibility change, and
  carry out the three repairs. Open for him: a `CODE_OF_CONDUCT.md`; a
  spec for the published package, without which the `.gitattributes`
  guard cannot be a test; and the visibility change itself.

## 2026-09-22 — CI on step 62
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the public-readiness step.
- Produced: pushed `8d4d826` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35739984051 on `8d4d826`:
  success on PHP 8.3, 8.4 and 8.5, 353 tests. Reasoned: nothing.
- Decided by Maurice: push. Open for him: SPEC-023 (the published
  package), a code of conduct, and the visibility change.

## 2026-09-22 — SPEC-023 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-023 als draft" — after asking what such a
  spec would contain, the maintainer approved drafting it.
- Produced: `specs/SPEC-023-published-package.md` (status `draft`, six
  acceptance criteria), a line in `docs/milestones.md`.
- Measured: before writing AC4, whether it is satisfiable at all — the
  archive holds 96 markdown files and 0 relative links pointing outside
  it, so the package is self-contained today; and that no shipped
  markdown links into `tests/`. `php bin/spec-check.php`: OK, 24 specs,
  28 test files, SPEC-023 reported `draft`. Reasoned: the three failure
  modes in the Problem section — a new top-level directory, a dist that
  is small but broken, and a package that stops describing itself; the
  second is why AC6 exists, since a suite running against the working
  tree cannot see a dist that lost a file.
- Decided by Maurice: that the spec should be written, with the scope
  proposed (AC1–AC6, publishing decisions left out). Open for him: the
  two blocking questions in the spec — whether a test may shell out to
  `git` for the real archive, and whether `specs/` and `notes/` ship at
  all, which decides what AC4 and AC5 mean.

## 2026-09-22 — SPEC-023's two blocking questions answered
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en ja op allebei" — push the draft and answer both
  blocking open questions with yes.
- Produced: pushed `ce28eb2`; recorded both decisions in place in
  `specs/SPEC-023-published-package.md` and in `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 24 specs, SPEC-023 still
  `draft`. Reasoned: nothing — this entry records decisions, not
  findings.
- Decided by Maurice: (1) a test in SPEC-023's group may invoke `git`,
  because only `git archive` produces the archive Composer fetches and
  re-implementing it would be a second truth; no other test may, and
  nothing in `src/` ever may. (2) `docs/`, `specs/`, `notes/` and
  `AI-LOG.md` ship with the package, so AC4 and AC5 stand as written.
  Still open: approval of the spec itself.

## 2026-09-22 — SPEC-023 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-023-published-package.md` status `draft` →
  `approved`, the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 24 specs, SPEC-023 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-023. Implementation may now begin,
  tests first.

## 2026-09-22 — Step 63a, the SPEC-023 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 63a" — the red phase of SPEC-023.
- Produced: `tests/Unit/PackageTest.php` (13 tests, group SPEC-023),
  `tests/Fixtures/package-check/` with four trees and a README,
  `ext-phar` in `require-dev`, `notes/step-63-published-package.md`.
- Measured: the first red was a single fatal on the missing
  `bin/package-check.php`, and it aborted the entire run — the other 353
  tests stopped reporting; with the `require_once` guarded by
  `is_file()`, 13 failed and 353 passed (7176 assertions), each failure
  naming its own missing function. `php bin/spec-check.php` OK, 24 specs,
  29 test files. Pint passed. PHPStan: 83 errors, all in the new test
  file, all following from the undefined functions — red on purpose, as
  the first milestone's CI was red on SPEC-001's missing classes.
  `composer validate` valid. Reasoned: that "shipped" cannot mean "not
  export-ignore" — under that reading a directory added later ships by
  default and AC1's finding is impossible, so the shipped set is
  declared and the two statements are checked against each other.
- Decided by Maurice: approval of SPEC-023 and both its blocking
  questions. Open for him: the AC3 ceiling (4 MB against 1.9 measured)
  and reading the tar with `PharData`, both carried into 63b as proposed.

## 2026-09-22 — Step 63b, bin/package-check.php, green
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 63b" — make the thirteen SPEC-023 tests
  green.
- Produced: `bin/package-check.php`; SPEC-023 amendment 1 with AC6
  rewritten, the Traceability table filled and the status set to
  `implemented`; `fetch-depth: 0` in `.github/workflows/ci.yml`; the
  second half of `notes/step-63-published-package.md`; `NOTES.md`,
  `docs/milestones.md`.
- Measured: `composer check` exit 0, 366 passed (7220 assertions), Pint
  and PHPStan level max clean; `php bin/package-check.php` prints "13
  shipped, 9 export-ignore" and "dist: 192 files, 1.9 MB", exit 0; the
  archive of the commit before `.gitattributes` is 62.9 MB with 760
  entries under `tests/`, and both findings fire on it. Reasoned: that
  AC6 as approved could not pass — the shim needs an autoloader, so the
  criterion had to describe Composer's layout; and that building the
  autoloader from the archive's own `autoload.psr-4` map tests the
  declaration against the shipped files, where a generated rival
  autoloader would pass even with a wrong map.
- Decided by Maurice: approval of SPEC-023 and both its blocking
  questions, earlier today. The AC6 amendment is written into the spec
  and awaits his confirmation with the next amendment round.

## 2026-09-22 — CI on step 63
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the SPEC-023 approval, the red tests and the
  implementation.
- Produced: pushed `3c05617`, `3320284` and `baea083` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35742362853 on `baea083`:
  success on PHP 8.3, 8.4 and 8.5, 366 passed. The run was also the test
  of `fetch-depth: 0`: AC3's historical archive really ran there
  (`✓ it AC3: the dist as it would have shipped before .gitattributes`,
  0.17s on each version) rather than skipping itself, which is what a
  depth-1 checkout would have caused. Reasoned: the assertion count is
  7220 on 8.4 and 8.5 against 7218 on 8.3 — two assertions that a
  version-conditional test does not reach on 8.3; unchanged by this step
  and not investigated here.
- Decided by Maurice: push. Open for him: confirmation of SPEC-023
  amendment 1 at the next amendment round, and the visibility change.

## 2026-09-22 — Step 64, the amendment list since step 58
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak de amendment-lijst".
- Produced: `notes/step-64-amendments-since-58.md`, `NOTES.md`,
  `docs/milestones.md`.
- Measured: every `## Amendments` section of every spec, parsed —
  71 amendments in all, of which 51 were confirmed at step 51 and 17 at
  step 58, leaving exactly 3 new ones (SPEC-013 #12, SPEC-015 #5,
  SPEC-023 #1). The arithmetic is the check that none was missed; a
  first parse had missed four whose heading wraps across two lines, and
  the total would not have added up. Reasoned: the weight of each — one
  group A (a verdict changed on PHP 8.3), none in B, two in C.
- Decided by Maurice: nothing yet; the list awaits his confirmation.

## 2026-09-22 — Step 65, mutation testing
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Ik wil echt heel zeker weten dat alles goed en netjes is" —
  from which four gaps were named and the maintainer chose the first:
  "akkoord, begin met de mutatietesten", then "akkoord, begin met 65b".
- Produced: two tests (`tests/Unit/Cose/SignatureVerifierTest.php` — the
  EMSA-PSS trailer byte; `tests/Unit/Manifest/ManifestGraphTest.php` — a
  cycle followed by a real reference), the redundant Ed25519 branch
  removed from `src/Trust/Certificate.php`, Traceability rows in
  SPEC-009 and SPEC-020, `notes/step-65-mutation-testing.md`, `NOTES.md`,
  `docs/milestones.md`.
- Measured: `pest --mutate --everything --covered-only` over `src/`:
  4 547 killed, 90 untested, 3 timeouts, score **98.06%**, 935 s. Each
  new test was seen red by applying its own escaped mutation by hand and
  restoring it. Re-measured, `RsaPss` and `ManifestGraph` are at 100%.
  `composer check` exit 0, 368 passed on PHP 8.5 and on 8.3 locally.
  Infection was installed and removed again: it asks the test binary for
  the PHPUnit version, gets Pest, guesses "before 9.3" and writes a
  `<filter><whitelist>` block PHPUnit 12 rejects.
- Reasoned, and corrected by measurement: the first reading of the
  trailer-byte gap was that `hash_equals` would catch it anyway. It does
  not — changing only that byte leaves every later step agreeing, and
  `RsaPss::verify()` returns `true` for an encoding RFC 8017 §9.1.2 step
  4 rejects. Not a forgery route (the signature is the RSA operation over
  the whole encoded message), but an acceptance this verifier should not
  make. The test, not the reading, settled it.
- Decided by Maurice: run mutation testing, then 65b. Open for him: the
  eight cross-file test helpers that block `--parallel`, which need a
  step of their own by hand.

## 2026-09-22 — CI on steps 64 and 65
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the amendment list and the mutation-testing
  step.
- Produced: pushed `d4fc838` and `5d3f3ad` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35748494988: success on PHP
  8.3, 8.4 and 8.5, 368 passed. The 8.4 job is the point of this run: it
  is the only place PHP reports `ed25519` key details, so it is what
  proves the branch removed in step 65b was truly redundant —
  `AC18: every matrix file is Trusted with the roots and untrusted
  without them` passes there, and the matrix carries Ed25519 in all
  three containers. Both new tests pass on all three versions.
  Reasoned: nothing.
- Decided by Maurice: push. Open for him: confirmation of the three
  amendments in step 64, the eight cross-file test helpers that block
  `--parallel`, and the visibility change.

## 2026-09-22 — Step 66, the resource audit
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de resource-audit" — the second of the four
  gaps named when the maintainer said he wanted to be certain the library
  is sound before it is seen.
- Produced: `notes/step-66-resource-audit.md`, `NOTES.md`,
  `docs/milestones.md`. Nothing in `src/` was changed.
- Measured (PHP 8.5, peak = `memory_get_peak_usage(true)`): the corpus
  costs 6–15 MB and 1–38 ms; a 256 MB asset costs 6.0 MB and 667 ms, so
  `c2pa.hash.data` streams; APP11 reassembly is linear (128/512/960
  pieces → 4/10/18 ms). Manifest stores: 8 MiB → 22 MB, 32 MiB → 70 MB,
  63 MiB → 132 MB and a **PHP fatal error** under `memory_limit=128M`
  inside `PngManifestStoreExtractor.php:121`, 64 MiB → refused by the
  bound at 6 MB. The same 60 MiB store as JPEG costs 66 MB, because the
  PNG path concatenates the chunk twice and again for the CRC. Store
  sizes across 212 corpus files: median 45 kB, p90 241 kB, largest
  3.36 MB.
- Reasoned: that a fatal error is not failing closed — it cannot be
  caught, the caller gets no status code, and the length that would have
  allowed a cheap refusal is declared in the chunk header before the read.
- Decided by Maurice: to run the audit. Open for him: the PNG double
  copy (no rule change), lowering the default bound from 64 MiB (a rule
  change in SPEC-001, SPEC-002, SPEC-003), and whether the bound should
  be relative to the host's memory limit rather than absolute.

## 2026-09-22 — SPEC-024 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf die spec als draft" — after the resource audit
  named three follow-ups, two of which change rules.
- Produced: `specs/SPEC-024-resource-bounds.md` (status `draft`, five
  acceptance criteria), a line in `docs/milestones.md`.
- Measured: nothing new; the spec rests on step 66's numbers, which are
  cited in it with the commands that produced them. `php
  bin/spec-check.php`: OK, 25 specs, SPEC-023 `implemented`, SPEC-024
  `draft`. Reasoned: that the PNG double copy belongs outside this spec
  because it changes no rule, and that the spec's numbers must assume it
  has not happened yet.
- Decided by Maurice: that the spec should be written. Open for him: the
  two blocking questions — the new default bound (16 MiB proposed against
  a largest-ever-seen store of 3.36 MB), and whether reading
  `ini_get('memory_limit')` is acceptable at all, since it would make the
  same file `Invalid` on one host and `Trusted` on another.

## 2026-09-22 — SPEC-024's two blocking questions answered
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en ja op allebei".
- Produced: pushed `3b9d7de` and `88e941c`; both decisions recorded in
  place in `specs/SPEC-024-resource-bounds.md` and in
  `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 25 specs, SPEC-024 still
  `draft`. Reasoned: the first question was put as a choice ("16 MiB, or
  lower?") rather than a yes/no, so "ja" is read as agreement with the
  proposed 16 MiB; the reading is written into the spec beside the
  decision, and reversing it costs one constant and one test literal.
- Decided by Maurice: (1) the default bound becomes 16 MiB — 4.8× the
  largest store measured in 212 corpus files and 350× the median. (2)
  `ini_get('memory_limit')` is read, accepting that the same file can be
  refused on a small host and read on a large one; AC2's explanation must
  therefore say that the file was not judged at all, so that a refusal is
  never mistaken for a verdict about its content. Still open: approval of
  the spec itself.

## 2026-09-22 — SPEC-024 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-024-resource-bounds.md` status `draft` →
  `approved`, the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 25 specs, SPEC-024 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-024. Implementation may now begin,
  tests first.

## 2026-09-22 — Step 67a, the SPEC-024 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 67a" — the red phase of SPEC-024.
- Produced: `tests/Unit/Container/ResourceBoundsTest.php` (6 tests, group
  SPEC-024), `tests/Support/verify-probe.php`,
  `notes/step-67-resource-bounds.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: Pest 5 failed, 369 passed (7279 assertions); Pint, PHPStan
  level max and `bin/spec-check.php` (25 specs, 30 test files) all clean,
  because every symbol the tests name already exists and only holds the
  wrong value. The harness had to be corrected once: a process killed by
  `memory_limit` does not print nothing — PHP writes its fatal-error text
  to stdout on the CLI, so two tests failed with `JsonException` instead
  of their own assertion; "died" is now "no line that parses as JSON".
- Reasoned: that the hostile stores should be generated rather than
  committed (a block of `0x41` is not evidence, and the corpus already
  weighs 63 MB), and that AC4 is green from birth — it is a regression
  alarm whose job starts the day an ordinary file becomes expensive, and
  that is written in the note rather than left to look like a pass.
- Decided by Maurice: approval of SPEC-024 and both its blocking
  questions. Open for him: the `DEFAULT_SHARE` of remaining memory, which
  67b must measure rather than assume.

## 2026-09-22 — Step 67b, SPEC-024 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 67b".
- Produced: `src/Support/MemoryBudget.php`; the bound lowered to 16 MiB
  and a budget check added in all three extractors; amendments in
  SPEC-001 (#4), SPEC-002 (#2) and SPEC-003 (#2); SPEC-024's Traceability
  filled and status set to `implemented`; the second half of
  `notes/step-67-resource-bounds.md`; `NOTES.md`, `docs/milestones.md`.
- Measured: the peak curve the share rests on — a store of 4 MiB peaks at
  14.0 MB, 8 MiB at 22.0 MB, 16 MiB at 38.0 MB, so peak is about twice
  the store plus six megabytes; `DEFAULT_SHARE = 0.25` therefore leaves
  about half the limit unused at the largest permitted size, and 16 MiB
  is survivable on a 64 MB host. Step 66's scenario repeated: the 63 MiB
  store that ended a 128 MB process now returns `Invalid` at 6.0 MB and
  2 ms, and does the same on 32 MB; a 15 MiB store is refused on 32 MB
  but read on 512 MB (36.0 MB, 38 ms). `composer check` exit 0, 374
  passed (7292 assertions).
- Reasoned: that null from `parseLimit()` must mean *no restriction* and
  never *no memory*, so that a configuration we failed to parse cannot
  become a reason to refuse valid files — which is what AC3 pins.
- Decided by Maurice: approval of SPEC-024, the 16 MiB bound and reading
  `memory_limit`. Open for him: confirmation of the three new amendments,
  which now stand at six awaiting a round.

## 2026-09-22 — CI on step 67
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push SPEC-024's approval, red tests and
  implementation.
- Produced: pushed `bebd14c`, `5541e40` and `4689dd0` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35751049349: success on PHP 8.3,
  8.4 and 8.5, 374 passed. The subprocess probe works on the runners as
  it does locally: `AC2: a store that does not fit the host is refused,
  and the process survives` passes on all three, which is the test that
  spawns a PHP process with `memory_limit=32M` and requires it to come
  back with a report rather than die. Reasoned: nothing.
- Decided by Maurice: push. Open for him: six amendments now await a
  confirmation round (three from step 64, three from step 67b), the
  cross-file test helpers that block `--parallel`, the PNG double copy,
  the public API surface, and the visibility change.

## 2026-09-22 — Step 68, the amendment list since step 58
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maak de amendment-lijst".
- Produced: `notes/step-68-amendments-since-58.md`, replacing step 64's
  page, which was never confirmed and covered only three of the six;
  step 64's note now carries a superseded banner. `NOTES.md`,
  `docs/milestones.md`.
- Measured: every `## Amendments` section of every spec, parsed — 74 in
  all, of which 51 were confirmed at step 51 and 17 at step 58, leaving
  exactly 6 (SPEC-001 #4, SPEC-002 #2, SPEC-003 #2, SPEC-013 #12,
  SPEC-015 #5, SPEC-023 #1). The arithmetic is the check that none was
  missed. Reasoned: their weight — two in group A, none in B, two
  entries in C; and that the three bound amendments are one decision, so
  they are one row.
- Decided by Maurice: nothing yet; the list awaits his confirmation.

## 2026-09-22 — The six amendments confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "bevestigd, alle zes".
- Produced: the confirmation dated on
  `notes/step-68-amendments-since-58.md` and stamped into the four
  group-A amendment lines themselves (SPEC-001 #4, SPEC-002 #2,
  SPEC-003 #2, SPEC-015 #5), as the procedure of steps 51 and 58
  requires; `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 25 specs. Reasoned: nothing.
- Decided by Maurice: all six amendments confirmed, the three flagged
  lines included — the store bound stays at 16 MiB with the
  host-relative refusal, and the key's kind stays read from the
  SubjectPublicKeyInfo OID on every PHP version. Seventy-four amendments
  are now confirmed, none outstanding.

## 2026-09-22 — Step 69, the API surface
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "begin daarna met het API-oppervlak" — the third of the four
  gaps named when the maintainer asked to be certain before this is seen.
- Produced: `notes/step-69-api-surface.md`, `NOTES.md`,
  `docs/milestones.md`. Nothing in `src/` was changed.
- Measured, by reflection over every class in `src/`: 69 public classes,
  interfaces and enums; 192 public methods, 137 public constants, 202
  public properties — **600 public symbols**, none carrying `@internal`.
  The README's example names two classes and four accessors; the CLI uses
  five classes. Drawing the contract at what a caller needs gives 99
  symbols, sixteen per cent. Eight exception types exist and SPEC-013
  turns seven of them into statuses before the public boundary; only
  `TrustException` escapes, from `TrustSettings::fromJson()`.
- Reasoned: that `VerificationReport::$store` re-admits the `Manifest`,
  `Jumbf` and `Cbor` layers to the contract through one property, so
  drawing a line at 99 symbols means deciding what that property is;
  and that `@internal` is documentation rather than enforcement, which
  is the right weight for a library whose layers are deliberately
  testable on their own.
- Decided by Maurice: to run the audit. Open for him: naming the
  contract, marking the rest `@internal`, a snapshot test of the public
  surface, and whether a first tag is `0.1.0` or `1.0.0`.

## 2026-09-22 — SPEC-025 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-025 als draft, en $store wordt
  @internal".
- Produced: `specs/SPEC-025-public-api.md` (status `draft`, five
  acceptance criteria), a line in `docs/milestones.md`.
- Measured: nothing new; the spec rests on step 69's reflection numbers,
  cited in it. `php bin/spec-check.php`: OK, 26 specs, SPEC-025 `draft`.
- Reasoned: that marking `$store` `@internal` takes nothing away — the
  property stays, it works, and the docblock says what it is; what ends
  is an implied support the project never gave. And that the version
  number of a first tag is not a property of the code, so it is out of
  scope: this spec makes either choice honest without making it.
- Decided by Maurice: that `VerificationReport::$store` is `@internal`,
  so the parse model is not frozen by a tag. Open for him: the seven
  layer exceptions a caller never meets (proposed `@internal`, with
  `TrustException` in the contract, which is the only one that escapes),
  where the contract is written, whether `Cli\Command` belongs in it, and
  the version number of the first tag.

## 2026-09-22 — SPEC-025's blocking question answered
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en ja op de zeven exceptions".
- Produced: pushed `1606c4f` and `caf44c8`; the decision recorded in
  place in `specs/SPEC-025-public-api.md`, with AC1's list grown from
  eight classes to nine; `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 26 specs, SPEC-025 still
  `draft`. Reasoned: nothing beyond what the decision records.
- Decided by Maurice: the seven layer exceptions
  (`Asn1Exception`, `CborException`, `ContainerException`,
  `CoseException`, `JumbfException`, `ManifestException`,
  `TimestampException`) are `@internal`, because SPEC-013 turns each into
  a status before the public boundary and no caller can meet them;
  `TrustException` joins the contract as the ninth class, being the one
  that escapes, from `TrustSettings::fromJson()`. Still open: approval of
  the spec, where the contract is written, whether `Cli\Command` belongs
  in it, and the version number of the first tag.

## 2026-09-22 — SPEC-025 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-025-public-api.md` status `draft` → `approved`,
  the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 26 specs, SPEC-025 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-025. Implementation may now begin,
  tests first.

## 2026-09-22 — Step 70a, the SPEC-025 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 70a" — the red phase of SPEC-025.
- Produced: `tests/Unit/ApiSurfaceTest.php` (7 tests, group SPEC-025),
  `tests/Fixtures/api/public-surface.txt` (91 lines),
  `notes/step-70-public-api.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: Pest 7 failed, 374 passed (7294 assertions), each failure
  naming its own missing function except AC3 and AC5, which fail on the
  missing `@internal` and the missing README section; PHPStan 27 errors,
  all following from the four undefined functions; Pint and
  `bin/spec-check.php` (26 specs, 31 test files) clean. The recorded
  surface was generated from today's code: 91 symbols across the nine
  contract classes, against the 600 the library exposes.
- Reasoned: that the snapshot belongs in a file rather than in an array
  inside the test, so that a change to a promise appears as a diff
  somebody reads instead of an assertion somebody edits; and that a red
  AC2 should assert on the count with three names in the message rather
  than print sixty findings, because a wall of output teaches nothing.
- Decided by Maurice: approval of SPEC-025, `$store` as `@internal`, and
  the seven exceptions as `@internal` with `TrustException` in the
  contract. Open for him: where the contract text lives, whether
  `Cli\Command` belongs in it, and the version number of the first tag.

## 2026-09-22 — Step 70b, SPEC-025 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 70b".
- Produced: `bin/api-check.php`; `@internal` on 60 classes in `src/` and
  on `VerificationReport::$store` with wording; a `## Public API` section
  in the README; SPEC-025 amendment 1, Traceability filled, status
  `implemented`; the second half of `notes/step-70-public-api.md`;
  `NOTES.md`, `docs/milestones.md`.
- Measured: `php bin/api-check.php` reports 69 public classes, 9 in the
  contract, 60 marked, 91 symbols recorded, no findings. `composer check`
  exit 0, 381 passed (7338 assertions). AC4 was shown rather than
  asserted: a public `reset()` added to `Verifier` by hand made AC1 fail
  and the checker name it (`Verifier\Verifier :: method reset: public but
  not recorded`); reverted, seven green.
- Reasoned: that AC3's "does not document `$store`" was the wrong rule —
  a reader whose IDE offers the property needs to be told it is
  unsupported, not left to infer it from silence. Amended in the spec
  before the test was changed. Also recorded: Pest's `toContain()` is
  variadic, so a second argument is another needle rather than a message
  (the eighth time here), and a README sentence wrapped across two lines
  is not the string a test asserts on.
- Decided by Maurice: approval of SPEC-025, `$store` as `@internal`, and
  the seven exceptions as `@internal`. Open for him: where the contract
  text lives long-term, whether `Cli\Command` belongs in it, the version
  number of a first tag, and confirmation of amendment 1.

## 2026-09-22 — CI on step 70
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push SPEC-025's approval, red tests and
  implementation.
- Produced: pushed `3ef70d4`, `7ec0a38` and `7f81575` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35752965247: success on PHP 8.3,
  8.4 and 8.5, 381 passed. Reasoned: nothing.
- Decided by Maurice: push. Open for him: confirmation of SPEC-025
  amendment 1, the version number of a first tag, where the contract text
  lives long-term, whether `Cli\Command` belongs in it, and the
  visibility change.

## 2026-09-22 — Step 71, the conformance suite
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de conformance-suite" — the last of the four
  gaps named when the maintainer asked to be certain.
- Produced: `notes/step-71-conformance-suite.md`; a correction to step
  43's note; `NOTES.md`, `docs/milestones.md`. Nothing in `src/`
  changed, and the suite is not vendored.
- Measured: `encypherai/c2pa-conformance-suite` at e2feae1 (2026-09-17)
  carries an **Apache-2.0** licence, where step 43's table said none was
  declared. It is a third independent implementation — its own container
  extractor, JUMBF/CBOR parser and crypto verification in Python — not a
  rubric. Run without a trust store: `fixture-signed.png`,
  `fixture-signed.webp`, `adobe-20220124-C.jpg` and OpenAI's file get
  `claimSignature.validated`; `fixture-signed.jpg` and `c2pa-rs/CA.jpg`
  get `claimSignature.missing` plus `dataHash.mismatch`, on files
  c2patool 0.27.22, this verifier and the Go implementation all accept.
  Its extraction of our JPEG is 94740 bytes, byte-count identical to
  ours, so the divergence is downstream and container-specific. Its
  coverage on our files is thin: 128 of 150 predicates skipped on the
  JPEG. Its catalogue holds 150 predicates formalising 237 normative
  C2PA 2.4 rules; 101 apply to JPEG/PNG/WebP (ASSE 27, CRYP 25, STRU 19,
  INGR 8, CONT 7, CROSS 6, IMG 4, TIME 4, TRUS 1).
- Reasoned: that three independent readings against one settles who is
  wrong here, and that their empty failure messages make the JPEG path a
  job for its authors rather than a question about ours. Also, reading
  `PRED-ASSE-009` led to a stale message of our own: `HashedUriCheck`
  tells a user redactions are "not supported before M7", and M7 closed in
  step 57 — and `ManifestGraph::$redactedAssertions` may be unreachable,
  because a claim declaring redactions is refused before the graph is
  walked.
- Decided by Maurice: to run the suite. Open for him: mapping the 101
  applicable predicates against what this verifier checks, and the stale
  redaction message with the question it raises.

## 2026-09-22 — CI on step 71
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the conformance-suite step.
- Produced: pushed `81faefa` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35753874479: success on PHP 8.3,
  8.4 and 8.5, 381 passed. Reasoned: nothing; the step changed no code.
- Decided by Maurice: push. Open for him: mapping the 101 applicable
  predicates against this verifier's checks, the stale redaction message
  and the question it raises about `ManifestGraph::$redactedAssertions`,
  confirmation of SPEC-025 amendment 1, the version number of a first
  tag, and the visibility change.

## 2026-09-22 — Step 72, the redaction message
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de redactie-vraag".
- Produced: the explanation and docblock in `src/Hash/HashedUriCheck.php`
  restated; the assertion in `tests/Unit/Hash/HashedUriCheckTest.php`
  that pinned `M7` replaced by two that pin the reason;
  `notes/step-72-redaction.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: 2 of 174 corpus files with a manifest store carry a non-empty
  `redacted_assertions`, and one of those is a tampered variant of our
  own. On the signed one, `ingredient-manifest/redacted.png`, both this
  verifier and c2patool 0.27.22 say `Invalid` — we with `general.error`,
  c2patool with `assertion.selfRedacted` and `assertion.action.redacted`,
  neither of which exists in this project's `StatusCode`. The redacted
  URI points at `c2pa.actions.v2` in the same manifest, so the file is
  both a self-redaction and an action redaction. And
  `ManifestGraph::fromStore()` on that file returns
  `redactedAssertions: 1` — the field is reachable. `composer check`
  exit 0, 381 passed.
- Reasoned: nothing was wrong with the rule, which SPEC-021 and
  `docs/comparison.md` record as the maintainer's decision with its real
  reason; what was wrong was a runtime message naming a milestone that
  had closed, which reads as "nearly over" when the refusal is
  deliberate. A test asserting `M7` was how that survived.
- Decided by Maurice: to look at the redaction question. Open for him:
  the same items as before, minus this one.

## 2026-09-22 — CI on step 72
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar" — push the redaction-message step.
- Produced: pushed `37cc37c` to `origin/main`.
- Measured: the pre-push checks — attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean. CI run 35754515668: success on PHP 8.3,
  8.4 and 8.5, 381 passed. Reasoned: nothing.
- Decided by Maurice: push. Open for him: confirmation of SPEC-025
  amendment 1, the version number of a first tag, and the visibility
  change — the technical list from "I want to be certain this is sound"
  is now empty.

## 2026-09-22 — Step 73, ISOBMFF measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "begin met m8".
- Produced: `tests/Fixtures/fixture-unsigned.mp4` and
  `fixture-signed.mp4` with `tests/Fixtures/c2patool/mp4.json`;
  `notes/step-73-isobmff-fixture.md`; entries in `tests/Fixtures/README.md`,
  `NOTES.md` and `docs/milestones.md`. Nothing in `src/` changed.
- Measured: the signed MP4 carries its manifest store in one top-level
  `uuid` box (`d8fec3d6-1b0e-483c-9297-5828877ec481`) with twenty-one
  bytes between the UUID and the JUMBF — four of version and flags, the
  null-terminated purpose `manifest`, and an eight-byte `merkle_offset`
  of zero. Peeling those off, `JumbfParser` and `ManifestStore` read it
  **unchanged**: 1 manifest, claim v2, `c2pa.actions.v2` and
  `c2pa.hash.bmff.v3`. That assertion's exclusions are box paths
  (`/ftyp`, `/mfra`, `/free`, `/skip`) plus `/uuid` matched on its bytes
  at offset 8 against the C2PA UUID — not byte ranges. c2patool 0.27.22
  says `Valid` with `assertion.bmffHash.match`; this verifier says
  `Invalid` with `unsupported file type`, naming the magic bytes.
- Reasoned: M8's first slice is the same shape as SPEC-001/002/003 and
  the smallest of the four, because every layer above the container
  already works; the BMFF hash is a separate algorithm rather than a
  variation of SPEC-012, and needs its own spec. Two corrections to the
  brief: the label is `c2pa.hash.bmff.v3`, and Merkle belongs to
  fragmented files rather than to the first path.
- Decided by Maurice: to begin M8. Open for him: approving the two specs
  that follow, in that order.

## 2026-09-22 — SPEC-026 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en schrijf daarna de eerste spec als draft".
- Produced: pushed `1e84eef`; `specs/SPEC-026-isobmff-extraction.md`
  (status `draft`, nine acceptance criteria), a line in
  `docs/milestones.md`.
- Measured: nothing new; the spec rests on step 73's measurements, cited
  in it with the byte offsets. `php bin/spec-check.php`: OK, 27 specs,
  SPEC-026 `draft`.
- Reasoned: that a `merkle` purpose must be refused by name rather than
  ignored, because ignoring it would make a fragmented file look like one
  with no Content Credentials; and that the oracle here cannot be a
  byte-exact store offset, since c2patool prints none for BMFF — so AC1
  compares the manifest the store yields against c2patool's
  `active_manifest` instead.
- Decided by Maurice: to begin M8 and to have this spec written. Open for
  him: approval; and four non-blocking questions — the `format` value
  (`isobmff` proposed), which `ftyp` brands are accepted (any, proposed),
  and the two literal amendments this forces in SPEC-024 AC1 and
  SPEC-013 AC6, both of which say "three containers".

## 2026-09-22 — SPEC-026 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-026-isobmff-extraction.md` status `draft` →
  `approved`, the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 27 specs, SPEC-026 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-026. Implementation may now begin,
  tests first.

## 2026-09-22 — Step 74a, the SPEC-026 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 74a" — the red phase of SPEC-026.
- Produced: `tests/Unit/Container/IsobmffManifestStoreExtractorTest.php`
  (9 tests, group SPEC-026), `bin/make-isobmff-variants.php` and ten
  variants under `tests/Fixtures/isobmff/` with a README,
  `tests/Fixtures/c2patool/isobmff/`, `fixture-unsigned.avif` and
  `fixture-signed.avif` with `c2patool/avif.json`,
  `notes/step-74-isobmff-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: AVIF, which AC9 required to be measured rather than assumed —
  signed with the same test certificates, it is the same container in
  every respect (`ftyp`, then the C2PA `uuid` box at offset 32 with the
  same twenty-one-byte preamble, purpose `manifest`, merkle 0, a 13 534-
  byte store), the existing stack reads it into one claim v2 manifest
  with `c2pa.hash.bmff.v3`, and c2patool says `Valid` with
  `assertion.bmffHash.match`. No amendment was needed. c2patool over the
  ten variants: it agrees on seven, ignores an unknown purpose as "no
  claim found", and reads `size == 0` on a non-last box anyway. Pest 9
  failed / 381 passed; PHPStan 25 errors, all from the unknown class;
  Pint and `bin/spec-check.php` (27 specs, 32 test files) clean.
- Reasoned: that the two divergences are the right kind of strictness — a
  box that announces itself as C2PA and then says something unreadable is
  not a file without credentials, and a box claiming "to the end of the
  file" while something follows is a contradiction a reader must not
  resolve quietly. Also why these variants are committed where SPEC-024's
  were generated: the bytes here are evidence somebody can open.
- Decided by Maurice: approval of SPEC-026. Open for him: its four
  non-blocking questions, which 74b answers in code.

## 2026-09-22 — Step 74b, SPEC-026 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 74b".
- Produced: `src/Container/IsobmffManifestStoreExtractor.php`; `isobmff`
  in `FormatDetector` and a fourth arm in `Verifier`; SPEC-026 amendment
  1, Traceability filled with the measured store SHA-256, status
  `implemented`; SPEC-024 amendment 1 and its test widened to four
  containers; `docs/comparison.md` and the README; the second half of
  `notes/step-74-isobmff-tests.md`; `NOTES.md`, `docs/milestones.md`.
- Measured: `composer check` exit 0, 390 passed (7376 assertions).
  `bin/c2pa-verify` on the signed MP4: `Invalid`, `format: isobmff`,
  `has_manifest: true`, with `the hard binding c2pa.hash.bmff.v3 is not
  supported yet` — read, then refused by name. The store's SHA-256 is
  `58b8f2cce9f90ccb41239a8428c723a427862eb58670e8ca803dbd1a6f4a3a82`.
- Reasoned, and corrected by the implementation: AC7 asked to refuse a
  `size == 0` box that is not the last, and that case cannot occur —
  the declaration is what makes a box the last one. Amendment 1 says so
  and names the cost: such a box can swallow its successors and nothing
  in the container betrays it; the hard binding is what catches it, which
  is why c2patool answers `Invalid` there rather than refusing to parse.
  Also recorded: `StreamReader` is sequential and the first draft passed
  absolute offsets to it, which walked into the middle of a box; and
  PHPStan, not a test, is what forced the wiring decision into the open
  (`Match expression does not handle remaining value: 'isobmff'`).
  SPEC-024 AC1's test named three constants and could not see a fourth —
  a test that enumerates what it knows cannot notice what it does not.
- Decided by Maurice: approval of SPEC-026. Open for him: confirmation of
  three amendments now (SPEC-025 #1, SPEC-026 #1, SPEC-024 #1), and the
  BMFF hash spec.

## 2026-09-22 — CI on step 74, and the three amendments confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en bevestig alle drie de amendementen".
- Produced: pushed `aeb9525` and `ecf3cc9`;
  `notes/step-75-amendments-since-68.md`; the confirmation stamped into
  SPEC-024 #1, SPEC-025 #1 and SPEC-026 #1; `NOTES.md`,
  `docs/milestones.md`.
- Measured: every `## Amendments` section parsed — 77 in all, of which 74
  were confirmed by step 68, leaving exactly the three now confirmed.
  Pre-push checks: attribution 0, private-key patterns 0, repository
  PRIVATE, tree clean.
- Reasoned: that this is the first round with no group A and no group B —
  not one of the three changes a verdict — and that SPEC-024 #1 is worth
  the maintainer's eye anyway, because it exists only because a drift
  alarm that enumerates three constants could not see a fourth container
  arrive. PHPStan noticed instead, on an unhandled `match` arm. An alarm
  that lists what it knows about is blind to arrivals.
- Decided by Maurice: all three amendments confirmed. Open for him: the
  BMFF hash spec, the version number of a first tag, and the visibility
  change.

## 2026-09-22 — CI on steps 74 and 75
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the push that carried step 74 and the confirmations.
- Produced: pushed `ecf3cc9` and `0b493f8` to `origin/main`.
- Measured: CI run 35763727228: success on PHP 8.3, 8.4 and 8.5, 390
  passed — the first CI run in which this verifier reads an ISOBMFF file.
  Reasoned: nothing.
- Decided by Maurice: push, and all three amendments confirmed. Open for
  him: the BMFF hash spec, the version number of a first tag, and the
  visibility change.

## 2026-09-22 — Step 76, the BMFF hash, unfinished
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf de bmff-hash-spec als draft".
- Produced: `notes/step-76-bmff-hash-unfinished.md`, `NOTES.md`,
  `docs/milestones.md`. **The spec was not written**, and nothing in
  `src/` changed.
- Measured: c2pa-rs read at `sdk/src/assertions/bmff_hash.rs` and
  `sdk/src/asset_handlers/bmff_io.rs` — `bmff_to_jumbf_exclusions()`
  turns box-path exclusions into flat `(start, length)` ranges, filtered
  by the optional `length`, `version`, `flags`/`exact` and `data`
  (compared at an offset relative to the box start) and narrowed by
  `subset`; then `hash_stream_by_alg(..., bmff_v2 = true)`, the same
  machinery the data hash uses, which additionally feeds each excluded
  range's start offset into the digest as a big-endian `u64`
  (`hasher.update(&start.to_be_bytes())`). Six attempts to reproduce the
  stored hash of `fixture-signed.mp4` (`87d4d42c438fe632766d…`) all
  failed, including all 64 subsets of its five top-level boxes; the three
  exclusion ranges resolve to ftyp (0, 32), the C2PA box (32, 13578) and
  free (14555, 8).
- Reasoned: that the gap is either the marker placement rule, the
  exclusion set, or special handling of `mdat` in v3 — and that the way
  to settle it is to instrument c2pa-rs for this one fixture rather than
  read more of it, as step 61 learned with the Go verifier. Also that a
  criterion which cannot yet be measured must not be written: three specs
  here have already been amended because code showed a criterion wrong,
  and this is the case that comes before that.
- Decided by Maurice: to have the spec drafted — which is exactly what
  did not happen, and he is told why rather than handed a spec resting on
  a reconstruction.

## 2026-09-22 — Step 77, the BMFF hash reproduced
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en doe de instrumentatie".
- Produced: pushed `26eec33`; `notes/step-77-bmff-hash-reproduced.md`,
  `NOTES.md`, `docs/milestones.md`. Nothing in `src/` changed.
- Measured: c2pa-rs v0.90.22 built in a container with two `eprintln!`
  lines patched into its hashing loop, run against this repository's own
  `fixture-signed.mp4` and `fixture-signed.avif`. It prints a marker at
  13610 and 14563 for the MP4 and at 13611 and 13846 for the AVIF —
  which are exactly the offsets of the top-level boxes no exclusion
  matches (`moov`, `mdat`; `meta`, `mdat`). Recomputing by hand as
  `u64be(offset) || box bytes` per included top-level box reproduces both
  stored hashes exactly: `87d4d42c438fe632766d…` and
  `81955e02ee8dee9c5305…`.
- Reasoned: that the offsets are what binds position as well as content,
  which is why the excluded C2PA box is safe to exclude. Also that the
  first patch printed nothing because it matched only one of two
  identical loops — an instrument that silently measures nothing looks
  like one that measures zero. Two cases remain unmeasured and belong in
  the spec as open questions: a file whose first top-level box is
  included, and a nested exclusion path such as `/moov/trak`.
- Decided by Maurice: to instrument rather than read on. Open for him:
  the spec, which can now be written.

## 2026-09-22 — SPEC-027 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en schrijf de spec".
- Produced: pushed `ea32750`; `specs/SPEC-027-bmff-hash.md` (status
  `draft`, seven acceptance criteria), a line in `docs/milestones.md`.
- Measured: nothing new; the spec rests on step 77's reproduction and
  step 73's exclusion list, both cited with their numbers. `php
  bin/spec-check.php`: OK, 28 specs, SPEC-027 `draft`.
- Reasoned: that AC3 — a box that moved is a mismatch even when its bytes
  did not — is the criterion the offset markers exist for, and without it
  the marker code could be deleted and every other test would still pass.
  And that the filters `c2pa-rs` supports but no fixture here exercises
  (`length`, `version`, `flags`, `subset`, nested paths, `merkle`) must be
  **refused by name** rather than implemented: ignoring a filter would
  compute a digest over the wrong bytes and call the result a match,
  which is the one outcome this project refuses above all others, and
  implementing one against no fixture is an untested branch that looks
  tested.
- Decided by Maurice: to instrument, and then to have the spec written.
  Open for him: approval, and the blocking question — a file whose first
  top-level box is included, which neither fixture has and on which the
  two readings of the marker rule differ.

## 2026-09-22 — SPEC-027 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-027-bmff-hash.md` status `draft` → `approved`,
  the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 28 specs, SPEC-027 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-027. Implementation may now begin,
  tests first — and the red phase must build a file whose first top-level
  box is included, because that is what tells the measured marker rule
  apart from its alternative.

## 2026-09-22 — Step 78a, the SPEC-027 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 78a" — the red phase of SPEC-027.
- Produced: `tests/Unit/Hash/BmffHashCheckTest.php` (7 tests, group
  SPEC-027), `bin/make-bmff-variants.php` with three variants under
  `tests/Fixtures/bmff/` and their c2patool JSON,
  `notes/step-78-bmff-hash-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: the spec's blocking question. `ftyp` must be the first box of
  a valid ISOBMFF file and `/ftyp` is in every exclusion list c2patool
  writes, so no file it produces can have an included first box. Replacing
  the four bytes `ftyp` inside the assertion's exclusion path with `zzzz`
  — every CBOR length unchanged — leaves an exclusion matching no box, and
  the instrumented c2pa-rs of step 77 then printed `marker offset=0`
  followed by `range 0..=31`. So a marker precedes **every** included
  top-level box, the first included. AC1 and AC3 stand; no amendment.
  c2patool on the three variants: `assertion.bmffHash.mismatch` on each,
  with `assertion.hashedURI.mismatch` beside it on `xpath-nested`. Pest 7
  failed / 390 passed; PHPStan 21 errors from the missing class and the
  missing status code; Pint and spec-check clean.
- Reasoned: that `box-moved` is the criterion the marker code exists for —
  delete the markers and every other criterion here still passes — which
  is why the test asserts the hashed bytes are byte-for-byte identical
  before it asserts anything about a verdict. And that `Hash` is the only
  layer without an exception of its own, so 78b adds `HashException`
  marked `@internal`, named here rather than appearing in a diff.
- Decided by Maurice: approval of SPEC-027. Open for him: nothing new;
  78b implements.

## 2026-09-22 — Step 78b, SPEC-027 implemented
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 78b".
- Produced: `src/Hash/BmffHashCheck.php`, `src/Hash/HashException.php`,
  two `StatusCode` cases, `topLevelBoxes()` on the ISOBMFF extractor, the
  dispatch in `Verifier`; SPEC-027 amendment 1, Traceability filled,
  status `implemented`; the recorded API surface, the enum count and two
  success lists updated; `docs/comparison.md`; the second half of
  `notes/step-78-bmff-hash-tests.md`; `NOTES.md`, `docs/milestones.md`.
- Measured: `composer check` exit 0, 397 passed (7427 assertions). The
  MP4 and the AVIF are `Trusted` with `bmffHash` in `checks_performed`;
  the PNG is unchanged with `dataHash`. Three alarms fired and all three
  were right: the SPEC-025 snapshot (91 → 93 symbols, a two-line diff
  naming exactly the two new codes), SPEC-015's enum count (39 → 41), and
  two exhaustive success lists in existing tests.
- Reasoned: that `Hash → Container` already existed in Deptrac, so the
  box walk could be exposed on the extractor rather than duplicated —
  SPEC-027's open question 3 answered without a new arrow. Two bugs of
  mine were found by the tests: the stream was at EOF when the check ran
  (one `rewind()`), and the oracle helper read `validation_status` where
  c2patool had used `validation_results` — a failure that looked like a
  verifier bug and was a test bug.
- Decided by Maurice: approval of SPEC-027. Open for him: confirmation of
  amendment 1 (weight B, the first since step 75), and what comes after
  M8.

## 2026-09-22 — The SPEC-027 amendment confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en bevestig het amendement".
- Produced: pushed `76551da` and `45d480f`;
  `notes/step-79-amendment-since-75.md`; the confirmation stamped into
  SPEC-027 #1; `NOTES.md`, `docs/milestones.md`.
- Measured: the amendment count across every spec — 78, of which 77 were
  confirmed by step 75, leaving the one now confirmed. Pre-push checks:
  attribution 0, private-key patterns 0, repository PRIVATE, tree clean.
- Reasoned: that this is the first group-B amendment in a while, and what
  it costs a caller is worth writing down rather than leaving implicit —
  a consumer keying off `dataHash` sees `bmffHash` on ISOBMFF files,
  which before SPEC-026 were refused outright, and no image report
  changes at all.
- Decided by Maurice: the amendment confirmed. Open for him: what comes
  after M8, the version number of a first tag, and the visibility change.

## 2026-09-22 — CI on steps 78 and 79
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the push that carried step 78 and the confirmation.
- Produced: pushed `45d480f` and `2cc98b6` to `origin/main`.
- Measured: CI run 35767885230: success on PHP 8.3, 8.4 and 8.5, 397
  passed — the first CI run in which this verifier checks a hard binding
  on video. Reasoned: nothing.
- Decided by Maurice: push, and the amendment confirmed. Open for him:
  what comes after M8, the version number of a first tag, and the
  visibility change.

## 2026-09-22 — Step 80, M8 is not done
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "maar is M8 nu af?", and then "waarom ging je dan al verder?".
- Produced: `notes/step-80-m8-is-not-done.md`; corrections in
  `README.md`, `docs/comparison.md` and `docs/milestones.md`;
  `NOTES.md`. Nothing in `src/` changed; 397 tests still pass.
- Measured: a MOV signed with c2patool 0.27.22 and the test certificates
  verifies here as `Trusted` with `bmffHash` in `checks_performed`, and
  c2patool calls the same file `Valid` — measured **after** the claim had
  been written, in a scratch directory, with no fixture or test to hold
  it.
- Reasoned, and it is a correction of my own conduct: SPEC-027 being
  implemented was treated as M8 being done. They are different, and M8's
  description names Merkle trees and exclusions that are not built. And
  MOV was written into three tracked files — the README and the
  comparison table among them — on the strength of ISOBMFF covering it in
  principle. That the guess held is luck; a claim that happens to be true
  is indistinguishable in the record from one that was checked. The
  project's own rule (measured ≠ reasoned, and say which) was not applied
  to a sentence about formats because it did not feel like a measurement,
  and it was one.
- Decided by Maurice: to ask. Open for him: a MOV fixture and HEIC
  measured (needing amendments to SPEC-026 AC9 and SPEC-027 AC1, whose
  literals say "the two fixtures"), then a fragmented fixture and the
  Merkle spec.

## 2026-09-22 — Step 80b, MOV and HEIC made into fixtures
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en leg MOV en HEIC vast".
- Produced: pushed `ad1e427`; `fixture-{un,}signed.mov` and
  `fixture-{un,}signed.heic` with `c2patool/mov.json` and `heic.json`;
  SPEC-026 amendment 2 (AC9 covers AVIF, MOV and HEIC, and gains the rule
  that a flavour named anywhere must be a fixture here) and SPEC-027
  amendment 2 (AC1 covers four files); the two tests widened; the README,
  `docs/comparison.md`, `tests/Fixtures/README.md`, `NOTES.md` and
  `docs/milestones.md`.
- Measured: all four ISOBMFF flavours are `Trusted` here and `Valid` at
  c2patool 0.27.22, with the hard binding checked in each.
  `composer check` exit 0, 397 passed (7443 assertions). HEIC had to be
  made — no repository this project can reach holds one — with macOS
  `sips` from this repository's own `fixture-unsigned.png`, so nothing
  third-party enters; that it works at all was not known until it was
  tried.
- Reasoned: that the rule missing from AC9 is the one worth writing down,
  because the failure it prevents is not a bug in the verifier but a
  sentence in the README that outruns the fixtures beside it.
- Decided by Maurice: to record MOV and HEIC. Open for him: confirmation
  of the two amendments, and the fragmented case, which is all that stands
  between M8 and closed.

## 2026-09-22 — The two amendments confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en bevestig de twee amendementen".
- Produced: pushed `97b6985`; `notes/step-81-amendments-since-79.md`; the
  confirmation stamped into SPEC-026 #2 and SPEC-027 #2; `NOTES.md`,
  `docs/milestones.md`.
- Measured: the amendment count across every spec — 80, of which 78 were
  confirmed by step 79. Pre-push checks: attribution 0, private-key
  patterns 0, repository PRIVATE, tree clean.
- Reasoned: that SPEC-026 #2 is the first amendment here written because
  of something *said* rather than something built. Every earlier one
  corrected a criterion measurement showed wrong; this one corrects a
  criterion that was too narrow to stop a sentence. Its new rule is about
  the record rather than the code, which is the only kind that would have
  caught it, because what went wrong was not a bug.
- Decided by Maurice: both amendments confirmed. Open for him: the
  fragmented BMFF case, which is all that stands between M8 and closed.

## 2026-09-22 — CI on steps 80 and 81
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the push that carried step 80b and the confirmations.
- Produced: pushed `97b6985` and `3621e18` to `origin/main`.
- Measured: CI run 35769603105: success on PHP 8.3, 8.4 and 8.5, 397
  passed, now with four ISOBMFF flavours held by fixtures. Reasoned:
  nothing.
- Decided by Maurice: push, and both amendments confirmed. Open for him:
  the fragmented BMFF case, which is all that stands between M8 and
  closed; the version number of a first tag; and the visibility change.

## 2026-09-22 — Step 82, fragmented BMFF measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe het gefragmenteerde geval".
- Produced: `tests/Fixtures/bmff-fragmented/` (an init segment and five
  fragments, 40 kB, with the commands that made them),
  `notes/step-82-fragmented-bmff.md`, `NOTES.md`, `docs/milestones.md`.
  Nothing in `src/` changed; the stream is still refused by name.
- Measured: no reachable repository holds a fragmented C2PA stream, so
  two were built with `ffmpeg` 8.0 and `c2patool fragment` from this
  repository's own `fixture-unsigned.mp4` — one of five fragments, one of
  seven. A signed init carries `purpose: manifest` and an assertion with
  **no `hash`** but a `merkle` list
  (`{uniqueId, localId, count, alg, initHash, hashes}`); each fragment
  carries its own C2PA box with `purpose: merkle`
  (`{uniqueId, localId, location, hashes}`). `initHash` is the ordinary
  v3 digest of step 77 applied to the init segment — reproduced exactly.
  A fragment's leaf hash is that same digest applied to the fragment with
  the same exclusion list — reproduced exactly. The tree puts the largest
  power of two smaller than the leaf count on the left and the rest on
  the right, with `sha256(left ‖ right)`; all five proofs of the first
  stream and all seven of the second reach the recorded root.
- Reasoned: that the seven-fragment stream earned its cost. The obvious
  rule — consume the bits of `location` from the least significant end —
  verifies four of the five leaves in the first stream and fails the
  fifth, the lone leaf one level up. Measuring one stream would have
  produced a rule that is right four times out of five, which is the most
  dangerous kind of wrong. Also: a fragmented stream is **more than one
  file**, and nothing in this verifier's public API has anywhere to put
  that — a bigger question than the hash, and one for the spec's scope.
- Decided by Maurice: to do the fragmented case. Open for him: the spec.

## 2026-09-22 — SPEC-028 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en schrijf de spec".
- Produced: pushed `d972969`; `specs/SPEC-028-fragmented-bmff.md`
  (status `draft`, seven acceptance criteria, no API sketch), a line in
  `docs/milestones.md`.
- Measured: nothing new; the spec rests on step 82's reproduction and
  step 77's digest rule, both cited. `php bin/spec-check.php`: OK, 29
  specs, SPEC-028 `draft`.
- Reasoned: that the API sketch is deliberately absent, because the shape
  depends on the blocking question and sketching one would make a
  decision look like a detail. That AC4 — a fragment from the other
  stream, internally valid and belonging to a different tree — is the
  substitution a Merkle root exists to prevent, and c2patool's answer to
  it must be recorded before the criterion is asserted. And that AC6
  refuses more than one `merkle` map rather than guessing at rendition
  selection: the field is a list, what selects among them is unmeasured,
  and a guess would pick a tree and call the result a match.
- Decided by Maurice: to do the fragmented case and have the spec
  written. Open for him: approval, and the blocking question — how a
  caller offers an init segment and N fragments, which grows SPEC-025's
  recorded surface whichever shape is chosen.

## 2026-09-22 — SPEC-028's blocking question answered
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "leg de afweging naast elkaar", then "akkoord, doe B met streams
  per fragment".
- Produced: the decision recorded in place in
  `specs/SPEC-028-fragmented-bmff.md`, with the API sketch that was
  deliberately absent now written; `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 29 specs, SPEC-028 still
  `draft`. Reasoned: nothing new beyond the weighing itself.
- Decided by Maurice: a `FragmentedVerifier` of its own — a tenth class
  in the contract — rather than a method on `Verifier` or a union on
  `verify()`. `Verifier` is untouched, the new class holds one rather
  than repeating it, and the report is the same `VerificationReport`.
  Fragments arrive **one open stream at a time**, named, so fifty
  fragments never mean fifty open handles; the verifier reads each to its
  end before asking for the next and closes nothing it did not open. The
  cost is written into the spec rather than waved away: a caller who
  finds `Verifier` and not this class concludes fragmented streams are
  unsupported, which the README's Public API table and
  `docs/comparison.md` have to prevent. Still open: approval of the spec.

## 2026-09-22 — SPEC-028 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-028-fragmented-bmff.md` status `draft` →
  `approved`, the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 29 specs, SPEC-028 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-028. Implementation may now begin,
  tests first — and the red phase owes one measurement before AC4 can be
  asserted: what c2patool says about a fragment of one stream offered
  inside another.

## 2026-09-22 — Step 83a, the SPEC-028 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 83a".
- Produced: `tests/Unit/Verifier/FragmentedVerifierTest.php` (7 tests,
  group SPEC-028), `bin/make-fragmented-variants.php` with two broken
  streams, `tests/Fixtures/bmff-fragmented/foreign-seg_3.m4s`, four
  recorded c2patool answers under
  `tests/Fixtures/c2patool/bmff-fragmented/`, two fixture READMEs,
  `notes/step-83-fragmented-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: c2patool 0.27.22 on the whole five-fragment stream with the
  test trust settings is `Trusted` with no failures. On a changed init,
  a changed fragment and a foreign fragment it answers
  `assertion.bmffHash.mismatch` — in **text rather than JSON** ("Error
  validating segments: … / 0 Init manifests validated"), with **the same
  code for all three and no indication of which file failed**. Pest 6
  failed / 398 passed; Pint and `bin/spec-check.php` (29 specs, 34 test
  files) clean.
- Reasoned: that our AC2, AC3 and AC4 each requiring the failing file to
  be named makes this verifier more specific than its oracle, which
  belongs in `docs/comparison.md` when the spec is implemented. And that
  AC5 is the first criterion here whose input is the shape of the call
  rather than the content of a file — a withheld or repeated fragment is
  a different set, not a broken file, which is what taking an iterable
  buys.
- Decided by Maurice: approval of SPEC-028 and the `FragmentedVerifier`
  shape. Open for him: nothing new; 83b implements, and the contract
  snapshot grows from nine classes to ten by design.

## 2026-09-22 — Step 83b, SPEC-028 implemented and M8 closed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 83b".
- Produced: `src/Verifier/FragmentedVerifier.php`; the merkle path in
  `src/Hash/BmffHashCheck.php` (`checkMerkle()`, `checkFragment()`,
  `merkleMapOf()`, `path()`); `merklePayload()` on the ISOBMFF
  extractor; SPEC-025 amendment 2 and the contract widened to ten
  classes in the test, the checker, the snapshot and the README;
  SPEC-028's Traceability filled and status `implemented`;
  `docs/comparison.md`; the second half of
  `notes/step-83-fragmented-tests.md`; `NOTES.md`, `docs/milestones.md`.
- Measured: `composer check` exit 0, 404 passed (7474 assertions). The
  five-fragment stream verifies whole; a changed init segment, a changed
  fragment, a foreign fragment, a withheld one and a repeated one each
  fail with the file named.
- Reasoned: that the shape kept this small — `Verifier` already takes its
  `BmffHashCheck` as an argument, so handing it one that knows this
  call's fragments leaves the dispatch, the report and every other rule
  untouched, and nothing is patched after the fact. PHPStan caught the
  first draft's injected `Verifier` that was never read: an ignored
  dependency reads as a seam, and there was none. Removing it shrank the
  contract from 96 symbols to 95.
- Decided by Maurice: approval of SPEC-028 and the `FragmentedVerifier`
  shape. Open for him: confirmation of SPEC-025 amendment 2, and what
  comes after M8 — the version number of a first tag, and the visibility
  change.

## 2026-09-22 — The SPEC-025 amendment confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en bevestig het amendement".
- Produced: pushed `27bc9ed` and `02af041`;
  `notes/step-84-amendment-since-81.md`; the confirmation stamped into
  SPEC-025 #2; `NOTES.md`, `docs/milestones.md`.
- Measured: 81 amendments across the specs, of which 80 were confirmed by
  step 81. Pre-push checks: attribution 0, private-key patterns 0,
  repository PRIVATE, tree clean.
- Reasoned: that nothing a caller already had changed — `Verifier` keeps
  its signature and every whole-file answer, which SPEC-028 AC7 asserts
  on every run — and that both contract alarms fired without anybody
  having to remember them, which is what step 75's note asked for after
  SPEC-024 #1 slipped past an alarm that only enumerated what it knew.
- Decided by Maurice: the amendment confirmed. Open for him: the version
  number of a first tag, and the visibility change.

## 2026-09-22 — CI on steps 83 and 84
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the push that carried step 83b and the confirmation.
- Produced: pushed `02af041` and `e24d145` to `origin/main`.
- Measured: CI run 35772279106: success on PHP 8.3, 8.4 and 8.5, 404
  passed — the first CI run in which this verifier checks a fragmented
  stream, and the run that closes M8. Reasoned: nothing.
- Decided by Maurice: push, and the amendment confirmed. Open for him:
  the version number of a first tag, and the visibility change.

## 2026-09-22 — Step 85, the public fixtures re-checked
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Is alles nu geimplementeerd. Kan je nog testen met publieke
  fixtures."
- Produced: `tests/Fixtures/c2pa-rs/video1.mp4` with
  `tests/Fixtures/c2patool/c2pa-rs/video1.json`, a paragraph in that
  corpus's README, `notes/step-85-public-fixtures.md`,
  `docs/comparison.md`, `NOTES.md`, `docs/milestones.md`. Nothing in
  `src/` changed; 404 tests still pass.
- Measured: `c2pa-org/public-testfiles` re-cloned — its `2.2` tree still
  holds only `.gitkeep` and READMEs, as step 43 found, and all 25 legacy
  JPEG assets here are byte-identical to upstream. `c2pa-rs`'s fixture
  directory holds nine ISOBMFF files this project never had, because step
  39 predated M8: eight agree with c2patool (`legacy.mp4` expired,
  `dashinit.mp4` deliberately broken upstream, `nested_moov_1000.mp4`
  which c2patool cannot parse at all, and five with no manifest), and
  `video1.mp4` does not — `Valid` at c2patool, `Invalid` here.
- Reasoned: the reason is that `video1.mp4` carries
  **`c2pa.hash.bmff.v2`**, which SPEC-027 put out of scope "if a file
  with one ever turns up". One has, in the reference implementation's own
  fixtures, and it is not exotic — it also carries the only trusted RFC
  3161 timestamp of any ISOBMFF file here, and an ingredient. The refusal
  is the right shape, but "M8 is closed" and "every ISOBMFF file verifies"
  are different sentences and only the first is true. What v2 would take
  is unmeasured, and the route is the one step 77 used: instrument
  c2pa-rs rather than reason about it.
- Decided by Maurice: to ask. Open for him: whether v2 is worth a spec,
  and the version and visibility decisions.

## 2026-09-22 — Step 86, bmff v2 measured
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en zoek v2 uit".
- Produced: pushed `eee4650`; `notes/step-86-bmff-v2.md`, `NOTES.md`,
  `docs/milestones.md`. Nothing in `src/` changed.
- Measured: `video1.mp4`'s `c2pa.hash.bmff.v2` assertion holds eight
  exclusions, of which six use **nested** paths (`/meta/iloc`,
  `/mfra/tfra`, `/moov/trak/mdia/minf/stbl/stco` and `co64`,
  `/moof/traf/tfhd` and `trun`), four carry a **`subset`** and two carry
  **`flags`** — the three filters SPEC-027 refuses by name. c2pa-rs
  instrumented and run on the file prints four markers for four included
  top-level boxes and **no marker before the continuation ranges**, so
  the digest is exactly SPEC-027's. The two holes inside `moov` are the
  two `stco` boxes (40 bytes each, excluded from offset 16), which pins
  `subset` length 0 as "to the end of the box".
- Reasoned: that v2 and v3 are not the same instruction with a different
  number — v2's exclusion list is the precise one and v3's is five whole
  top-level boxes, so no single default list serves both. Two details
  carried forward: `video1.mp4` has a **second `uuid` box that is
  hashed**, so the data filter does real work rather than ceremony; and
  `free` is hashed under v2 while v3 excludes it. And one thing a v2 spec
  cannot measure with what is on hand: whether `/moof/traf/tfhd` and
  `trun` ever match in a non-fragmented file, so `flags` would be
  implemented against nothing — a fragmented **v2** stream would settle
  it and this project has only a fragmented v3 one.
- Decided by Maurice: to investigate v2. Open for him: whether it becomes
  a spec.

## 2026-09-22 — SPEC-029 drafted
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf de spec".
- Produced: `specs/SPEC-029-bmff-v2-exclusions.md` (status `draft`, seven
  acceptance criteria), a line in `docs/milestones.md`.
- Measured: nothing new; the spec rests on steps 85 and 86, cited with
  their ranges and offsets. `php bin/spec-check.php`: OK, 30 specs,
  SPEC-029 `draft`.
- Reasoned: that `flags` and `exact` stay out of scope even though
  `video1.mp4` carries two of them, because both sit on `/moof/...` paths
  and `moof` exists only in a fragmented file — so no test could reach
  the branch, and this project has refused writing one three times
  already. AC6 makes that precise in a way worth noting: the refusal must
  come from *resolving a path that exists*, not from reading the list,
  or this very fixture would fail on its own unreachable exclusions. And
  that AC2 uses `php://memory` rather than a fixture: the file is 828 kB
  and a copy to change one byte would cost that again in every clone.
- Decided by Maurice: to have the spec written. Open for him: approval,
  and the blocking question — whether SPEC-026's extractor grows a
  depth-bounded child walk or this check does its own, which would be a
  second truth about box parsing.

## 2026-09-22 — SPEC-029's blocking question answered
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, doe de extractor met een grens".
- Produced: both open questions recorded in place in
  `specs/SPEC-029-bmff-v2-exclusions.md`, with the API sketch rewritten
  around `boxTree()`; `docs/milestones.md`.
- Measured: `php bin/spec-check.php` OK, 30 specs, SPEC-029 still
  `draft`. Reasoned: nothing new.
- Decided by Maurice: the depth-bounded child walk lives in
  `IsobmffManifestStoreExtractor`, not in the hash check — so nothing
  parses a box in two places, and the walk stays in `Container`, which
  `Hash` already depends on. The bound is **eight**: six is what the
  deepest real path (`/moov/trak/mdia/minf/stbl/stco`) needs, eight
  leaves room for a container this project has not met, and a file
  nested deeper is refused by name rather than read short — a walk that
  stops early and reports what it found would hash bytes the signer
  excluded and call the result a match. Still open: approval.

## 2026-09-22 — SPEC-029 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: `specs/SPEC-029-bmff-v2-exclusions.md` status `draft` →
  `approved`, the Approved field filled; `docs/milestones.md` updated.
- Measured: `php bin/spec-check.php` OK, 30 specs, SPEC-029 reported
  `approved`. Reasoned: nothing.
- Decided by Maurice: approval of SPEC-029. Implementation may now begin,
  tests first — AC3 first, because it carries the exact ranges the
  instrumented c2pa-rs printed and is therefore the sharpest test of the
  nested resolution.

## 2026-09-22 — Step 87a, the SPEC-029 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 87a".
- Produced: `tests/Unit/Hash/BmffV2ExclusionsTest.php` (7 tests, group
  SPEC-029), `notes/step-87-bmff-v2-tests.md`, `NOTES.md`,
  `docs/milestones.md`. No new fixture.
- Measured: Pest 6 failed on the missing `IsobmffManifestStoreExtractor::boxTree()`
  and `BmffHashCheck::plan()`, AC7 passes; 404 other tests unaffected;
  Pint and `bin/spec-check.php` (30 specs, 35 test files) clean.
- Reasoned: that AC3's expected value is a transcript of step 86's
  instrumented run rather than a construction, so a misplaced box appears
  as a number that moved; that the plan is a list of ranges with a
  `marker` flag rather than a list of boxes, because a nested exclusion
  splits one box into ranges that share one marker and SPEC-027's
  `included()` could not say that; and that AC2 uses `php://memory`
  because an 828 kB second copy in every clone is a real cost for one
  flipped byte. AC6 pulls against itself on purpose: `flags` must be
  refused while `video1.mp4`'s own `flags` exclusions on `/moof` paths
  must not make it fail, so a mistake shows up as AC1 failing rather
  than AC6 passing — the right way round.
- Also recorded: the variadic `toContain($needle, $message)` trap, hit
  for the **eleventh** time and for the first time disguising a green
  test as a red one. Eleven is no longer bad luck and is worth a rule
  rather than another comment.
- Decided by Maurice: approval of SPEC-029 and both its questions. Open
  for him: nothing new; 87b implements.

## 2026-09-22 — Step 87b, SPEC-029 implemented: `c2pa.hash.bmff.v2` verifies
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, ga door met 87b" — make the seven SPEC-029 tests green.
- Produced: `Container/IsobmffManifestStoreExtractor::boxTree()` with
  `DEFAULT_MAX_BOX_DEPTH = 8` and the container list; `Hash/BmffHashCheck`
  grew `LABELS`, `labelOf()`, `plan()`, `ranges()`, `remaining()`, and
  `matches()` was turned inside out to resolve a path before refusing a
  filter; `digest()` now emits a marker only where the plan says so;
  `Verifier` routes on `labelOf()` and `DataHashCheck` stopped claiming
  the two labels; three amendments (SPEC-029 #1, SPEC-027 #3,
  SPEC-012 #6); a new oracle
  `tests/Fixtures/c2patool/timestamp/video1-full-plus-digicert-g4.json`;
  `bin/api-check.php`'s contract list fixed; SPEC-029 `implemented` with
  Traceability; `docs/comparison.md`, `NOTES.md`, `docs/milestones.md` and
  the 87b half of `notes/step-87-bmff-v2-tests.md`.
- Measured: `composer check` green — 411 tests, 7494 assertions; PHPStan
  max, Pint, Deptrac 0 violations; `bin/api-check.php` 10 classes,
  95 symbols, recorded surface matches. `video1.mp4` under
  `trust/full-plus-digicert-g4.settings.json`: `Valid`, one failure
  (`signingCredential.untrusted`, on the ingredient), identical to
  c2patool 0.27.22 under the same settings across the active manifest and
  the ingredient deltas. Without settings the two differ by
  `signingCredential.expired`, and c2patool no-settings was re-run to
  confirm it is the operating system's trust store doing it.
- Reasoned: that the divergence is the design decision, not a fault —
  this verifier has no system trust store, so an old file needs its TSA
  anchor named before the comparison is between equals; that
  `DataHashCheck` should still answer `general.error` when asked about a
  binding it does not own, because silence is the one thing this project
  refuses; and that `xpath-nested.mp4` failing through a digest mismatch
  rather than a refusal keeps the criterion's purpose intact.
- Decided by Maurice: none this step. Open for him: the three amendments
  above, all pending confirmation.

## 2026-09-22 — Step 88, the three amendments since step 84, confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar, en bevestig alle drie de amendementen".
- Produced: step 87b pushed (`eee4650..9e2913c`); SPEC-029 #1, SPEC-027 #3
  and SPEC-012 #6 stamped confirmed; `notes/step-88-amendments-since-84.md`,
  `NOTES.md`, `docs/milestones.md`.
- Measured: 84 numbered amendments across the specs, none outstanding;
  `git log --format=%B | grep -i "claude\|anthropic"` empty before the
  push; the repository is still PRIVATE.
- Reasoned: that all three are weight C — no rule of the verifier changed
  in either direction. SPEC-029 #1 is the one worth reading: it replaced a
  comparison between two verifiers with different trust anchors by one
  where both sides are asked the same question, rather than relaxing the
  criterion to whatever this verifier happens to produce.
- Decided by Maurice: confirmation of all three amendments. Open for him:
  whether `bin/api-check.php` joins `composer check`; the version of a
  first tag; the visibility change; the announcement.

## 2026-09-22 — CI on steps 87 and 88
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the push that carried step 87b and the confirmation of its three
  amendments.
- Produced: pushed `9e2913c` and `36d8c90` to `origin/main`.
- Measured: CI runs 35776024432,35775903551: success on PHP 8.3, 8.4 and 8.5,
  411 passed — the first CI run in which this verifier reads
  `c2pa.hash.bmff.v2`, so every ISOBMFF hard binding c2pa-rs writes today
  or wrote in 2022 is covered. Reasoned: nothing.
- Decided by Maurice: push, and all three amendments confirmed. Open for
  him: whether `bin/api-check.php` joins `composer check`; the version
  number of a first tag; the visibility change; the announcement.

## 2026-09-22 — Step 89, api-check joins `composer check`
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, doe api-check in composer check".
- Produced: `composer.json` (`api-check` script, second step of `check`);
  `apiContract()` and `apiClass()` in `bin/api-check.php` with
  `tests/Unit/ApiSurfaceTest.php` reading both instead of keeping copies;
  README, CONTRIBUTING, `notes/step-89-api-check-in-green.md`, `NOTES.md`,
  `docs/milestones.md`.
- Measured: `composer check` green — 411 passed, PHPStan max, Deptrac 0,
  api-check 10 classes / 95 symbols / surface matches. The new step
  falsified rather than assumed: an extra line appended to
  `public-surface.txt` makes `composer api-check` exit 1 with the symbol
  named, and the file was restored.
- Reasoned: that running the script fixes the smaller half of the problem.
  The contract list existed twice — nine names in the script, ten in the
  test — and two definitions of a promise are none; with one list the
  script is a second copy of a test that already runs, and what it adds is
  that the command the README tells a reader to run is one CI proves works.
  Said so in the note rather than calling it a new alarm.
- Decided by Maurice: api-check in `composer check`. Open for him: the
  version of a first tag; the visibility change; the announcement.

## 2026-09-22 — Step 90, the 111 conformance obligations mapped
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, leg de 101 predicaten naast onze checks".
- Produced: `docs/conformance.md` (every applicable predicate with a
  verdict and an anchor, plus what the gaps would cost),
  `notes/step-90-conformance-mapping.md`, `NOTES.md`,
  `docs/milestones.md`, and a README Status paragraph that had gone stale
  ("Not yet: ISOBMFF video (M8)" — M8 closed in step 83b).
- Measured: the suite's catalogue re-read from a fresh clone — 150
  predicates, of which **111** apply now, not step 71's 101: closing M8
  added `video_bmff` (8) and `streaming_bmff` (2). Verdicts: 49 yes, 12
  partial, 7 closed, 21 by design, 22 gaps. And the one finding that
  needed measuring rather than reasoning: `tests/Fixtures/c2pa-rs/
  ocsp.jpg` carries `rVals.ocspVals[0]`, 2264 bytes of DER, which
  `openssl ocsp -respin` reads as `Cert Status: good`, produced
  2025-08-11, next update 2025-08-18. `CoseSign1` parses that header into
  `$otherHeaders['rVals']` and nothing reads it.
- Reasoned: the table itself, and it says so — a reading of 111 rules
  against this code by the same hands that wrote it, not a measurement.
  The suite was not used as a judge; step 71 measured why it cannot be.
  The gaps are sorted by consequence rather than by number: one can yield
  a wrong `Trusted` (stapled OCSP, four predicates, one cause), eight are
  laxer than 2.4 about what a manifest may say without letting a changed
  byte through, and the rest are stricter or differently named.
- Decided by Maurice: to do this step before going public. Open for him:
  whether stapled OCSP becomes SPEC-030; the version of a first tag; the
  visibility change; the announcement.

## 2026-09-22 — Step 91, SPEC-030 drafted: stapled OCSP
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, schrijf SPEC-030 als draft".
- Produced: `specs/SPEC-030-stapled-ocsp.md` (status `draft`, ten
  acceptance criteria, three open questions), `NOTES.md`,
  `docs/milestones.md`.
- Measured, before a line of the spec was written: `rVals` sits in the
  **unprotected** COSE bucket (`protected: 1, 33` / `unprotected: sigTst,
  rVals, pad`) — it is not covered by the signature. And: c2patool
  0.27.22 emits **no** OCSP status code of its own on `ocsp.jpg` or
  `ocsp_with_assertion.jpg`; the single `signingCredential.ocsp.skipped`
  in this repository's oracles was written by a claim *generator* into an
  ingredient's recorded `validationResults`, not by the verifier. The
  conformance catalogue names RFC 5019 §3.2 requirements 1–4 as the
  acceptance rules, which is the citation the spec uses rather than a
  guessed section number.
- Reasoned: the four consequences of that unsigned header, which are the
  spec's spine — a stapled response may lower trust but never raise it;
  an unverifiable one may never fail the file, because otherwise editing
  one unsigned byte is a denial vector against any valid asset; only a
  verified `revoked` counts; and absence proves nothing, so what was not
  checked must be said out loud.
- Decided by Maurice: to draft it. Open for him: the three questions in
  the spec (stale responses, the AC3 fixture, whether `notRevoked` should
  be recorded at all), then approval; the version of a first tag; the
  visibility change; the announcement.

## 2026-09-22 — SPEC-030 approved
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, zet hem op approved".
- Produced: SPEC-030 status `approved`, with all four open questions
  resolved in place rather than deleted; `NOTES.md`, `docs/milestones.md`.
- Measured: nothing new this step; `bin/spec-check.php` reads 31 specs.
- Reasoned: the approval came without separate answers to the three open
  questions, so the draft's recommendations are recorded as the decisions
  — a stale `good` expires while a stale `revoked` does not; AC3's fixture
  is constructed with throw-away keys the script deletes; `notRevoked` is
  recorded with its caveat in the explanation a reader actually meets.
  Written into the spec so that a different answer is one amendment away
  rather than a memory.
- Decided by Maurice: approval. Open for him: correcting any of those four
  resolutions before 92a begins; the version of a first tag; the
  visibility change; the announcement.

## 2026-09-22 — Step 92a, the SPEC-030 tests, seen red
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met 92a".
- Produced: `tests/Unit/Trust/OcspCheckTest.php` (ten criteria),
  `bin/make-ocsp-variants.php` and the seven files it writes under
  `tests/Fixtures/ocsp/`, SPEC-030 amendment 1 (AC1, AC2, AC3, AC6),
  `notes/step-92-ocsp-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: `ocsp.jpg` without settings is `Invalid` — `timeStamp.
  untrusted`, `signingCredential.expired` — and `Valid` under
  `full-plus-digicert-g4.settings.json`, where the timestamp is trusted
  and attests 2025-08-13. The stapled response runs 2025-08-11 to
  2025-08-18, so it is fresh at that attested time and stale at now. The
  twelve baseline verdicts of AC9 were measured before any code. Pest: 9
  failed, 412 passed; Pint and `bin/spec-check.php` (31 specs, 36 test
  files) clean.
- Reasoned: that the same file being both AC1 and AC6 is a better pair of
  criteria than the spec originally asked for; that AC3 at the seam is
  worth its cost because this verifier has no CBOR writer and building a
  whole asset would need one — with the loss (no end-to-end revoked path,
  and no second implementation to check against) written into the note in
  those words rather than left as an assumption.
- Decided by Maurice: none this step. Open for him: amendment 1, pending
  confirmation.

## 2026-09-22 — Step 92b, SPEC-030 implemented: stapled OCSP
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bevestig het amendement en ga door met 92b".
- Produced: `src/Trust/OcspCheck.php`; four `StatusCode` cases; the call
  in `Verifier` after the chain and the timestamp, with `revocation` in
  `checksPerformed`; `deptrac.yaml` (Trust may read Asn1 and Cbor);
  SPEC-030 amendment 1 confirmed and amendment 2 written; SPEC-025
  amendment 3; the recorded surface 95 → 99; 24 test literals updated;
  `docs/conformance.md`, `docs/comparison.md`, README, the 92b half of
  `notes/step-92-ocsp-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: `composer check` green — 421 passed (7584 assertions),
  PHPStan max, Deptrac 0 violations, api-check 10 classes / 99 symbols.
  The four fixtures answer at the seam: `revoked.der` →
  `signingCredential.ocsp.revoked` (serial 1, keyCompromise),
  `good.der` → `notRevoked`, `removed.der` → `skipped` (removeFromCRL is
  not a revocation), `other-good.der` → `skipped` (another certificate).
  `ocsp.jpg` gives `notRevoked` under the DigiCert anchor, where the
  judged time is the attested 2025-08-13, and `skipped` without it, where
  the judged time is now and the response expired on 2025-08-18.
- Reasoned: nothing load-bearing. The three corrections were all found by
  something that runs — the fixture caught the wrong OID
  (`1.3.6.1.5.5.7.48.1` is id-pkix-ocsp, not id-pkix-ocsp-basic; following
  the spec would have left the feature silently inert while ten criteria
  passed), PHPStan's always-true ternary led to an empty CBOR map being
  read as a list, and Deptrac refused the build until both new layer
  edges were written down. Two tests were green *because* of the OID bug
  and went red when it was fixed; that is recorded in the note.
- Decided by Maurice: SPEC-030 amendment 1 confirmed. Open for him:
  SPEC-030 amendment 2 and SPEC-025 amendment 3; the version of a first
  tag; the visibility change; the announcement.

## 2026-09-22 — Step 93, the three amendments since step 88, confirmed
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord, bevestig beide amendementen".
- Produced: SPEC-030 #2 and SPEC-025 #3 stamped confirmed (SPEC-030 #1
  was confirmed with 92b); `notes/step-93-amendments-since-88.md`,
  `NOTES.md`, `docs/milestones.md`.
- Measured: 87 numbered amendments across the specs, none outstanding.
- Reasoned: that SPEC-030 #2 is worth more than its weight suggests. Had
  the implementation followed the specification's wrong OID, all ten
  acceptance criteria would still have passed — six of them expect
  `skipped`, two test a seam that would have answered the same way — while
  the feature did nothing at all. What caught it was a fixture that had to
  be built rather than downloaded, from `openssl`, an independent source
  of the same number; and AC7 and AC8, green while the bug was there and
  red when it went, are the same lesson from the other side.
- Decided by Maurice: both amendments confirmed. Open for him: the version
  of a first tag; the visibility change; the announcement.

## 2026-09-23 — Step 94, the first-version notice
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "misschien wil ik het wel public maken maar nog heel even niet,
  want ik wil heel duidelijk aangeven dat dit een eerste opzet is en nog
  getest moet worden door mensen als ze ermee willen werken" — then
  "akkoord, schrijf de README-tekst".
- Produced: a notice directly under the README's one-line description; a
  new section *Trying it, and what to send back*; the old caveat reworded
  to say a first tag will be a `0.x`; the stale "22 gaps" corrected to 17
  (SPEC-030 closed five in step 92b);
  `notes/step-94-first-version-notice.md`, `NOTES.md`,
  `docs/milestones.md`.
- Measured: `composer check` green — 421 passed, PHPStan max, Deptrac 0,
  the recorded surface matches. `ApiSurfaceTest` AC3/AC5, which read the
  README, still pass.
- Reasoned: that the notice has to hold two true things at once — the work
  is thorough and the code has never been used — and that letting either
  swallow the other misleads. Two wordings were tightened for accuracy
  after a first draft: "checked against" a third implementation in Python
  became "compared with", because step 71 measured that suite disagreeing
  with three others on files all three accept; and "tell me" became "open
  an issue", which is what the README says everywhere else.
- Decided by Maurice: public later, not now; the notice first. Open for
  him: the visibility change; the first tag, for which the advice is now
  `0.1.0` rather than step 88's `0.2.0`; the announcement.

## 2026-09-23 — Step 95, the disclosure says how, not only that
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "er mag wel duidelijk in staan dat het gemaakt is met Claude Code
  maar op een [ge]controleerde manier".
- Produced: the README's *How this is built* rewritten from a paragraph
  into the controls themselves, each checkable in the repository; one line
  in the top notice linking to it; `notes/step-95-disclosure.md`,
  `NOTES.md`, `docs/milestones.md`.
- Measured: the three numbers in the new text against the repository —
  31 spec files, 87 numbered amendments, 17 rows marked as gaps in
  `docs/conformance.md` (a first count said 19 and was wrong: it included
  the legend and the tally rows). `composer check` green: 421 passed,
  PHPStan max, Deptrac 0.
- Reasoned: that "reviewed" is not information, and that a list of virtues
  nobody can verify is worth less than none — so every control names the
  file or the command that proves it. And that the section needed the
  sentence it is easiest to leave out: none of this is an independent
  security audit, nobody outside the project has reviewed the code. Without
  it the section would have quietly contradicted step 94's notice.
- Decided by Maurice: that the disclosure may be explicit, provided it says
  the work was controlled. Open for him: the visibility change; the first
  tag (`0.1.0`); the announcement.

## 2026-09-23 — Step 96, the pre-public audit
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe eerst die vier controles, en kijk of alle teksten die naar
  buiten gaan kloppen" — after "akkoord, zet hem dan maar public", which
  was then held ("wacht maar even").
- Produced: `SECURITY.md` scope lists corrected; `CHANGELOG.md` extended
  with SPEC-023, SPEC-024, SPEC-025, M8's four specs and SPEC-030;
  `composer.json`'s description; the README's corpus figure; the corpus
  paragraph in `docs/comparison.md`; a forward pointer in ADR-0001;
  `notes/step-96-pre-public-audit.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: private keys in the whole history — `git log --all -S` over
  276 commits, five PEM header variants, **0 commits**; the 29 tracked
  certificate files hold `CERTIFICATE` blocks only. Attribution in every
  commit message on every branch: empty. Local paths: one hit, the row in
  step 62's note that names the pattern being searched for. The untracked
  instruction file: `.gitignore` plus two notes recording this audit.
  Counts against the repository: 31 specs, 87 amendments, 99 symbols, 111
  obligations (54 met, 17 open), 421 tests, 93 corpus files in five
  alarms. And mechanically, in `src/`: no network call, no process call,
  no temporary file — the only writes are the CLI's stdout and stderr.
- Reasoned: that a security document understating what is verified is
  still wrong in the one file a reader opens to learn what is checked;
  that "nine writers" should be replaced rather than recounted, because a
  number nobody can verify is worse than none; and that the two remaining
  mentions of the untracked instruction file are the record of this very
  check and should stay, since removing them would make the record
  unreadable. That last one is a judgement call and is flagged rather
  than taken as settled.
- Decided by Maurice: to run this audit before the visibility change, and
  to hold the switch. Open for him: **the commit e-mail address**, which
  publishing makes public for all 276 commits and which GitHub can only
  mask beforehand; then visibility, branch protection, the `0.1.0` tag,
  Packagist and the announcement, in that order.

## 2026-09-23 — Step 97, the author address rewritten out of the history
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: whether to make a public copy of the repository with less history
  — advised against, and "akkoord, doe b", then "doe het zo veilig
  mogelijk" and "push maar".
- Produced: `git filter-repo 2.47.0` with a `mailmap`, run in a throwaway
  clone; the force-push (run by the maintainer, twice blocked for me by
  the permission classifier, correctly); the working repository reset to
  the rewritten history; **199 commit references in 13 tracked documents
  translated** through `filter-repo`'s commit-map;
  `notes/step-97-history-rewrite.md`, `NOTES.md`, `docs/milestones.md`.
  `user.email` set repository-locally to the noreply address, leaving the
  global configuration alone.
- Measured, before anything left the machine: 277 commits kept; the tree
  of `HEAD` is `c48c331a…`, identical; all 277 commits compared on tree,
  author date, commit date, name and subject — identical, line for line;
  554 of 554 e-mail fields rewritten; 0 traces of the old address. After
  the push: the same on the remote, and CI green on 8.3, 8.4 and 8.5.
  Also measured, and it confirms what was said beforehand: the old
  `4fdea57` is **still reachable through the GitHub API by full SHA**,
  because unreachable objects linger until GitHub collects them.
- Reasoned: that a scrubbed copy would trade the evidence for the
  README's own claim against a problem with a targeted fix; that
  translating 199 references is preserving a record rather than altering
  it, since each points at the same commit with the same content, date and
  message — but that editing a log meant to be faithful is worth saying
  plainly, so the note says it; and that the lingering old objects do not
  matter here only because the repository has never been public and no
  document in the new history names an old SHA.
- Decided by Maurice: no copy; rewrite; as safely as possible; push. Open
  for him: the visibility change, then branch protection, then `0.1.0`,
  then Packagist and the announcement.

## 2026-09-23 — Step 98, the repository is public
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "zet hem nu maar public".
- Produced: `gh repo edit --visibility public`; `NOTES.md`,
  `docs/milestones.md`. Nothing in `src/` or the texts changed.
- Measured, immediately before: working tree clean, nothing unpushed,
  local and remote both `ceb5aa9`, 0 occurrences of the old address
  anywhere in the history, CI green on 8.3, 8.4 and 8.5. Immediately
  after: visibility `PUBLIC` at
  https://github.com/provemark/c2pa-verifier.
- Reasoned: nothing. The judgement work was done in the two steps before
  this one — the audit that found what could not be undone afterwards,
  and the rewrite that removed the one thing it found.
- Decided by Maurice: the visibility change. Open for him, in this order:
  branch protection on `main`, a first tag (`0.1.0`), Packagist, and any
  announcement — so that nothing can be installed before the protections
  exist.

## 2026-09-23 — Step 99, branch protection on `main`
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "akkoord" to the proposal that followed the visibility change.
- Produced: branch protection on `main` — `allow_force_pushes: false`,
  `allow_deletions: false`, `enforce_admins: true`; `NOTES.md`,
  `docs/milestones.md`.
- Measured: the API confirms all three; an ordinary push still reaches the
  protected branch (tested, and the test is the empty commit `fe3e6d2`).
- Reasoned, and it changed the proposal *before* it was applied: required
  status checks block **direct pushes** as well as merges. This project
  pushes straight to `main`, so enabling them would have rejected every
  push until CI had run on that commit — a lock on the maintainer's own
  door. Left off, and said so rather than quietly dropped.
- Worth recording as a mistake: the push test used an empty commit, which
  is now permanently in a public history that had just been curated with
  care — and unremovable, because the protection it was testing forbids
  the force-push that would take it out. A real commit would have tested
  the same thing and left no litter. The protection worked exactly as
  intended; the test did not.
- Decided by Maurice: the protection. Open for him: a first tag
  (`0.1.0`), Packagist, and any announcement.

## 2026-09-23 — Step 100, the first release prepared
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "Ik wil zo min mogelijk taggen. Is tag 0.1.0 wel een goed begin
  en niet 0.0.1 of zo?" — then "akkoord".
- Produced: `CHANGELOG.md`'s `Unreleased` section becomes `0.1.0 —
  2026-09-23` with a paragraph saying why it is a `0.x`; the README's
  caveat replaced by the tag and a `repositories` snippet a tester can use
  before Packagist exists; `NOTES.md`, `docs/milestones.md`. The annotated
  tag itself is made but **not pushed**.
- Measured: `composer check` green (421 passed), `bin/package-check.php`
  reports 13 shipped paths, 9 export-ignored, 245 files and 2.5 MB in the
  distributed archive. Both sister projects tag with a `v` prefix
  (`v0.15.1`, `v0.3.0`), so this one does too.
- Reasoned, and it decided the number: Composer reads `^0.0.1` as
  `>=0.0.1 <0.0.2` — exactly that release. Under `0.0.x` every fix is a
  breaking boundary that reaches nobody and forces every user to edit
  their `composer.json`, which is the opposite of the maintainer's wish to
  tag as little as possible. `^0.1` receives every 0.1.x fix, so a new tag
  is only needed when the API breaks. `1.0.0` was rejected for a different
  reason: the API contract is guarded, but stability is earned by use, and
  nobody has used this yet.
- Decided by Maurice: `0.1.0`. Open for him: pushing the tag, then
  Packagist, then the announcement.

## 2026-09-23 — Step 101, v0.1.0 pushed, and a line of my own corrected
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "push maar".
- Produced: `main` at `785e1d3` and the annotated tag `v0.1.0` pushed; a
  corrected CHANGELOG line about SPEC-023; `NOTES.md`,
  `docs/milestones.md`.
- Measured: GitHub reports the tag on `785e1d3`; its zipball holds **245
  files**, exactly what `bin/package-check.php` measures locally, with the
  same top-level paths — so what a user downloads is what the check
  bounds. The archive ships `bin`, `docs`, `notes`, `specs`, `src` and the
  seven root markdown files; `.gitattributes` keeps out `tests` (63 MB of
  fixtures), `tools`, `.github` and the tool configuration.
- The correction: the changelog said SPEC-023 "keeps the fixtures, notes,
  specs and tooling out of the distributed archive". The notes and specs
  are **in** it, on purpose — SPEC-023 requires every relative link in
  shipped markdown to resolve to something also shipped, and the README
  and the log link to them. That sentence was written in step 96, whose
  whole purpose was checking the outward texts for accuracy; it was caught
  here only because the tag's archive was verified rather than assumed.
- Decided by Maurice: the push. Open for him: Packagist, then the
  announcement.

## 2026-09-23 — Step 102, on Packagist
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the maintainer submitted the package and set the webhook after
  `github.com/apps/packagist` turned out not to be installable and
  Packagist's "manual account sync" could not be found.
- Produced: the README's `repositories` workaround replaced by
  `composer require provemark/c2pa-verifier`, and the install line added
  where a tester reads it; `NOTES.md`, `docs/milestones.md`.
- Measured: the package holds `v0.1.0` and `dev-main`; the webhook on the
  repository is `https://packagist.org/api/github?username=…`, JSON, push
  only, SSL on, secret set, last delivery `OK` — the same shape as the one
  on `content-credentials`, read from its configuration rather than
  guessed. Packagist's last update before this push: 11:36:29 UTC.
- Reasoned: nothing. This push is itself the test of the webhook, which is
  why the change was made as a real one rather than an empty commit — the
  lesson of step 99, where a push test left litter in a public history.
- Decided by Maurice: submitting to Packagist, and the webhook over the
  GitHub App. Open for him: the CAI listing, and an article.

## 2026-09-23 — Step 103, the gaps become an on-ramp
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: the maintainer wants to invite other developers to look at the
  library and possibly build on it, before promoting it as complete —
  "maak ze aan" for the issues that would give them somewhere to start.
- Produced: twelve issues on `provemark/c2pa-verifier` covering the 17
  gaps of `docs/conformance.md`, a `conformance` label, and Discussions
  enabled; `NOTES.md`, `docs/milestones.md`.
- Measured: the twelve issues carry no assistant attribution; the three
  relative links each issue uses resolve from an issue URL to a file that
  exists (`../blob/main/CONTRIBUTING.md` returns 200 from `/issues/1`);
  the repository reports issues and discussions both open, twelve open.
- Reasoned: that seventeen issues would have been noise, so related
  predicates were grouped by feature — the three
  `alternative-content-representation` rules into one, the three BMFF
  shape checks into one, the two timestamp-assertion rules into one. That
  each issue should say **what it costs that the rule is missing**, using
  the three groups `docs/conformance.md` already sorts the gaps into, so
  a reader can tell a laxer-than-the-specification rule from a stricter
  one and choose accordingly. And that every issue needed the closing
  paragraph about how a change lands here: this project cannot merge a
  code-first pull request, and a contributor who learns that from a
  rejection has been badly served.
- Decided by Maurice: to open the issues. Open for him: the reply on
  WordPress/ai #459, the CAI listing, an article.

## 2026-09-23 — Step 104, a red CI that should have been caught sooner
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "er faalt een pipeline".
- Produced: `tests/Unit/Cli/CommandTest.php` masks both wall-clock
  timestamps rather than one; `NOTES.md`, `docs/milestones.md`.
- Measured: the failure is `every corpus file, with and without settings:
  stdout equals the API`, on **PHP 8.4 only** while 8.3 and 8.5 passed —
  the shape of a race, not a regression. The differing line is the
  `signingCredential.ocsp.skipped` explanation on `ocsp.jpg`, which names
  the judged time to the second. The same failure is in run on `785e1d3`
  at 07:51, **the commit tag `v0.1.0` points at**. `composer check` green
  locally after the fix: 421 passed.
- Reasoned: that SPEC-030 introduced a second *now* into an explanation
  and the existing guard covered only the first (`expired at …`, added
  after CI run 35714422755). The mask now covers `the judged time is …`
  too, and masks only the digits after a named phrase, so a real change to
  the wording still fails the test.
- The miss worth recording: CI was checked after every push on 2026-09-23
  except the one that carried the release. The tag's commit has a red run
  for this reason, and the tag is not being moved — a published tag that
  someone may already hold is not worth rewriting for a flaky test, and
  the record says what happened instead.
- Decided by Maurice: none this step.

## 2026-09-23 — Step 105, the suite runs in parallel
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe punt 1" — make `pest --parallel` work, the first of the five
  open items on the code.
- Produced: `tests/Shared.php` holding the nine declarations more than one
  test file needs, required from `tests/Pest.php`; the nine removed from
  the four files that held them; `composer test:parallel`;
  `notes/step-105-parallel-tests.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: 190 functions are declared across the test suite and **eight**
  were used from another file; 45 constants and **one** was. Parallel went
  from 24 failures to green: 421 passed both ways, 7.35s serial against
  2.62s parallel. `composer check` green.
- Reasoned: that `composer check` stays serial. It is the definition of
  green, the drift alarms print in order there, and five seconds does not
  buy back the determinism; `composer test:parallel` is the fast loop
  while working.
- Two mistakes, both recorded in the note: the analysis that found the
  eight was written to find *functions*, so the constant survived it and
  four tests still failed — it answered the question it was asked rather
  than the one that mattered. And the first cut took any comment lines
  above a function with it, which walked into a file header and left a
  dangling fragment in two files; restored from git and the rule narrowed
  to a complete docblock or nothing.
- Named rather than fixed: nothing runs `--parallel` automatically, so the
  next cross-file helper will break it silently, exactly as this one did.
  A CI job costs 2.6 seconds. Left as a decision for the maintainer.
- Decided by Maurice: to do this first.

## 2026-09-23 — Step 106, the parallel run is in CI
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "zet die CI-job erbij".
- Produced: a `composer test:parallel` step in `.github/workflows/ci.yml`,
  after `composer check` on each of the three PHP versions; `NOTES.md`,
  `docs/milestones.md`.
- Reasoned: a step in the existing matrix rather than a job of its own, so
  that `all green` covers it without new wiring, and on all three versions
  rather than one — three seconds a version is not worth reasoning about
  which version would be enough.
- Honest about the falsification: the *property* was seen failing in step
  105 (24 errors, then four after the functions moved and before the
  constant did), so what this step catches is known to be catchable. The
  CI step itself has not been seen red; it is the same command that was
  red locally an hour ago.
- Decided by Maurice: to add it.

## 2026-09-23 — Step 106b, a rule for the thirteen-times mistake
- Model: Claude Opus 5 (1M context), Claude Code CLI
- Asked: "doe punt 5" — a lint against the variadic `toContain` trap.
- Produced: `it('every toContain in the suite takes exactly one needle')`
  in `tests/Unit/SpecCheckTest.php` (SPEC-000), with
  `spec000TestFiles()`, `spec000ToContainCalls()` in `tests/Shared.php`;
  the one live violation fixed in `HashedUriCheckTest`;
  `notes/step-106-tocontain-rule.md`, `NOTES.md`, `docs/milestones.md`.
- Measured: 191 `toContain` calls in the suite; **one** passes more than
  one needle. The rule was red on it when written. Then falsified on a
  case it was not written against: a second needle added to
  `ReportTest.php:160` made it report that file and line, and removing it
  made it green again. 422 passed, serial and parallel.
- Reasoned, and it changed the implementation: the first version searched
  the text and reported five, of which three were the comments that warn
  about this trap — two of them written by me — because they quote the
  wrong form in order to show it. **A rule that flags its own
  documentation is worse than no rule**: the next person deletes the
  warnings to make the build pass. It now reads the file with
  `token_get_all()`, which knows a comment from a call and a comma inside
  `'OK: 1 spec(s), 1 test file(s)'` from an argument boundary.
- The violation it found was harmless in verdict and not in use: a list of
  `StatusCode` enums cannot contain a string, so the check still held —
  what was lost was the name of the fixture a failing loop would have
  printed.
- Decided by Maurice: to do this fifth item.

## 2026-09-24 — The M7 row marked done
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "M7-rij bijwerken, daarna issue #10 oppakken" — after a status
  overview showed the milestone table still left M7 without its stamp.
- Produced: the M7 row of `docs/milestones.md`.
- Reasoned: M7 closed at step 57b on 2026-09-22 (`notes/step-57-update-manifests.md`,
  "M7 is complete"); the row's figures are copied from
  `notes/step-56-ingredient-validation.md` ("What this closes"), not
  re-measured. Every other milestone row carried its stamp; this one was
  missed when M8 followed the same day.
- Decided by Maurice: to update the row.

## 2026-09-24 — Issue #10 (`iat`) measured and parked
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "daarna issue #10 oppakken"; after the measurements below, "A,
  parkeren met de metingen in het issue".
- Produced: a comment on issue #10 with the measurements and what would
  reopen it; a new label `waiting for a file`, applied to #10. No
  specification, test or code.
- Measured: the COSE headers of the active manifest in all 164 signed
  JPEG/PNG/WebP fixtures (a throwaway script over `Corpus::cose()`): 0
  carry `iat` or a CWT Claims header (label 15). `contentauth/c2pa-rs` at
  `6c92bc3` (2026-09-23): `CertificateInfo::iat` is only ever `None`,
  `timeOfSigning.insideValidity` is defined and never emitted,
  `timeOfSigning.outsideValidity` is not defined. So `c2patool` gives no
  oracle.
- Reasoned: C2PA 2.4 §13.2.4 and VAL-CRYP-0029…0031 (via
  `encypherai/c2pa-knowledge-graph`, 2.4) make the check a *may* with
  informational codes only. Without a writer or a second implementation,
  a spec would rest on a fixture signed here and on nothing else. Which
  label carries `iat` (text `"iat"` or CWT claim 6) is left open and is
  named in the issue as the first question.
- Decided by Maurice: park the issue (option A) rather than draft a spec.

## 2026-09-24 — Issue #9 (time-gated anchors) measured and parked
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "#9 oppakken"; after the measurements, "akkoord met allebei"
  (park #9, then measure the settings format of c2patool 0.28.0).
- Produced: a comment on issue #9 with the measurements; a new label
  `waiting upstream`, applied to #9. No specification, test or code.
- Measured: `c2pa-org/conformance-public` `trust-list/` at `99927ca`
  (2026-08-14). The PEM carries no dates. The two ETSI TS 119 602 JSON lists
  hold 30 + 22 services, all `trusted`, each with only a
  `StatusStartingTime` (2025-05-08 … 2026-08-10); no `untrusted`, no
  `ServiceHistory`, no `notBefore`/`notAfter`. `contentauth/c2pa-rs`
  0.91.0: no date field on either `TrustAnchor`.
- Reasoned: VAL-CRYP-0010/0011 are conditional on an anchor configuration
  carrying a date. Neither this verifier's settings nor c2patool's can
  carry one, so nothing is ignored today. Reading `StatusStartingTime` as a
  `notBefore` would be an interpretation of our own that disagrees with
  c2patool. The issue's claim that the official list is time-gated was half
  right, and the comment corrects it.
- Found on the way: c2pa-rs 0.91.0 (2026-09-21) deprecates
  `trust.trust_anchors` in favour of `trust.anchors`, with removal
  announced for 0.92.0 (mid-November 2026); c2patool 0.28.0 was released
  2026-09-22. That is the next step.
- Decided by Maurice: park #9 and leave `docs/conformance.md` as it is;
  measure the settings format next.

## 2026-09-24 — Step 107, c2patool 0.28.0 and the shared settings file
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord met allebei", which included measuring whether c2patool
  0.28.0 still reads this project's settings files.
- Produced: `notes/step-107-c2patool-0.28.md`, a `NOTES.md` row. No
  specification, test or code.
- Measured: c2patool 0.28.0 (SBOM: `c2pa` 0.91.0) and 0.27.22 against each
  other, and against `bin/c2pa-verify`, on `fixture-signed.jpg` and
  `fixture-signed.mp4` with no settings and with each of the 15
  `tests/Fixtures/trust/*.settings.json` (throwaway comparison scripts in
  the session scratchpad). Anchors: every verdict unchanged.
  `allowed_list`: Trusted → Valid in 0.28.0 on both files, while this
  verifier stays Trusted. The cause was read in `c2pa` 0.91.0
  `settings/mod.rs`: `allowed_list` moved into `TrustAnchor`, and the
  top-level field is dropped without error.
- Reasoned: when 0.92.0 removes `trust_anchors`, the anchor half of the
  shared-file rule will probably break silently in the same way. Not
  measured.
- Decided by Maurice: none yet. What to do about it is his call.

## 2026-09-24 — SPEC-031 drafted: `trust.anchors`, and a loose `allowed_list` refused
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "SPEC-031 als draft, met weigeren voor allowed_list".
- Produced: `specs/SPEC-031-trust-anchors-list.md` (draft, seven criteria,
  five open questions); an addendum to `notes/step-107-c2patool-0.28.md`;
  rows in `docs/milestones.md` and `NOTES.md`. No test or code.
- Measured: 13 constructed `trust.anchors` settings (N1–N13) and four on a
  Truepic file (T1–T4) against c2patool 0.28.0; the table is in the note.
  Also 281 signed corpus files, 0.27.22 against 0.28.0 without settings:
  14 changed, 6 `Valid` → `Invalid`. The file list is in the note.
- Reasoned: from `c2pa` 0.91.0 `settings/mod.rs` and
  `certificate_trust_policy.rs`: the entry fields, `TrustListKind`'s
  lowercase names, the legacy merge. §14.4.1's number comes from the 2.3
  text quoted in c2pa-rs and is flagged in the spec to be checked against
  2.4.
- Decided by Maurice: SPEC-031 as a draft; a top-level `allowed_list` is
  refused, not ignored and not kept.

## 2026-09-24 — Step 108, an exclusion wider than the store
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "B eerst, de vijf data-hash-bestanden onderzoeken".
- Produced: `notes/step-108-exclusion-wider-than-store.md`, rows in
  `NOTES.md` and `docs/milestones.md`. No specification, test or code.
- Measured:
  - The five files under this verifier: two already `Invalid`, and the
    three Truepic files `Trusted` with `truepic-root.settings.json`.
  - A JPEG segment walk of `truepic-20230212-camera.jpg`: the exclusion
    `[0, 206316]` holds SOI + a 13613-byte EXIF APP1 + the store.
  - A copy with the EXIF date changed (6 bytes, `cmp -l`): `Trusted` here
    and in c2patool 0.27.22, `Invalid` in 0.28.0.
  - All 165 corpus files with a store and `c2pa.hash.data`: 128 exact,
    23 uncovered, 14 wider, of which 11 are own negative variants that
    are already `Invalid`.
- Reasoned: `c2pa` 0.91.0 `claim.rs` `data_hash_exclusions_match_manifest()`
  (exact equality) read. C2PA 2.4 VAL-ASSE-0043/0044/0045/0077 read through
  `encypherai/c2pa-knowledge-graph` 2.4; the section number is still to be
  confirmed. SPEC-012 amendment 5 (step 38) is where the hole came in, and
  `docs/conformance.md`'s `PRED-IMG-004` row is wrong.
- Decided by Maurice: to examine these files before SPEC-031 goes further.

## 2026-09-24 — PRED-IMG-004 corrected in the public texts
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord met 1 en 2". Item 1: correct the false `PRED-IMG-004`
  claim now. Item 2: SPEC-012 amendment 7, which follows separately.
- Produced: `docs/conformance.md` (the row becomes **gap**, the counts go
  from 54/17 to 53/18, a new section 0 explains that this gap can produce
  a wrong `Trusted`, and the header records the correction); `README.md`
  (17 → 18, plus a pointer to the open gap); `SECURITY.md` (the per-gap
  claim corrected, a third finding added, marked open and present in
  0.1.0); `CHANGELOG.md` (an `Unreleased` "known, not yet fixed" entry).
- Measured: `composer check` gives 422 passed; every changed number
  counted against `docs/conformance.md` after the edit.
- Reasoned: the facts come from step 108. No code changed, so the hole is
  still open, and the texts now say so.
- Decided by Maurice: correct the public claim now; fix it under SPEC-012
  amendment 7.

## 2026-09-24 — SPEC-012 amendment 7, the test seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord met 1 en 2". This entry is item 2's first half.
- Produced: SPEC-012 amendment 7 (scope item 5 and AC3 rewritten: an
  exclusion holding part of the store holds nothing else);
  `tests/Unit/Hash/DataHashCheckTest.php` AC3, where the Truepic file now
  expects `assertion.dataHash.mismatch` naming 13617 and no digest, plus
  the step-108 tamper rebuilt in `php://memory`.
- Measured: `vendor/bin/pest --filter="AC3: an exclusion must cover the
  store"` gives 1 failed: `assertion.dataHash.match` where
  `assertion.dataHash.mismatch` is expected, at the first Truepic
  assertion. The tamper half runs after that point and is proven by step
  108's measurement, not by this run.
- Decided by Maurice: reverse amendment 5 (item 2).

## 2026-09-24 — Step 109, SPEC-012 amendment 7 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord met 1 en 2". This entry is item 2's second half.
- Produced: `src/Hash/DataHashCheck.php` (an exclusion holding part of the
  store holds nothing else); SPEC-017 amendment 4 with its AC6 test; the
  AC3 test renamed after the new rule, with the traceability row to
  match; the rewind fix in the in-memory tamper;
  `notes/step-109-exclusion-holds-only-the-store.md`; `docs/conformance.md`,
  `docs/comparison.md`, `README.md`, `SECURITY.md`, `CHANGELOG.md`,
  `docs/milestones.md`, `NOTES.md`.
- Measured: `composer check` gives 422 passed, clean. 864 runs of
  `bin/c2pa-verify` (288 corpus files × no settings, full-plus-digicert-g4,
  truepic-root) with the old and the new `DataHashCheck`: 9 lines differ,
  all Truepic, and the verdict changes only under truepic-root
  (`Trusted` → `Invalid`). The step-108 tampered copy is `Invalid`.
- Reasoned: padding in JPEG/PNG/WebP lives inside the store, so the rule
  is written per exclusion (length = the sum of the pieces held), not as
  one span. Not measured: a writer that pads outside the store in these
  formats; none is in the corpus.
- Decided by Maurice: reverse amendment 5. Release and advisory are not
  decided.

## 2026-09-24 — SPEC-031 open question 1 answered: every anchor counts for its own kind
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "Kan je een advies geven over die open vraag", then "ja, pas
  SPEC-031 zo aan".
- Produced: `specs/SPEC-031-trust-anchors-list.md`. Open question 1
  answered with its reasons and its cost. AC6 extended to the
  time-stamping side (`c2pa-rs/C.jpg` with the DigiCert cross-certificate
  as `"tsa"` and as `"manifest"`) and to a `"tsa"` entry's
  `allowed_list`. The API sketch gains `$tsaAllowedList`. The
  `docs/milestones.md` row is updated. No test or code.
- Measured: nothing new; the answer rests on probes N3, N4 and T2 (step
  107) and on the two official list files.
- Reasoned: `c2pa` 0.91.0 `certificate_trust_policy.rs`: the per-kind
  filters are used by `ocsp.rs` (signing) and by tests only, while the
  chain check in `certificate_trust/openssl.rs` walks every anchor set.
  The settings documentation names the Mozilla S/MIME root store as the
  `"cawg"` list. That an S/MIME leaf would then be `Trusted` for C2PA is
  reasoned, not measured.
- Decided by Maurice: separate the kinds strictly, `"manifest"` not
  counting for TSAs; the legacy string counts for both.

## 2026-09-24 — Step 110, SPEC-031's two pre-approval questions settled
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, zoek die twee eerst uit" (the §14.4.1 number against 2.4, and
  per-entry `trust_config` with a leaf whose EKU is not built in).
- Produced: `notes/step-110-trust-lists-in-2.4.md`. `SPEC-031`: the 2.4
  references, AC6 (the `"tsa"` allowed list refused), a new AC8, the API
  sketch (`TrustAnchorSet`), open question 2 answered, new open questions 5
  and 6. SPEC-012 amendment 7 and `DataHashCheck` now cite §15.12.1.1/.2.
  Rows in `docs/milestones.md` and `NOTES.md`.
- Measured: the 2.4 HTML of `c2pa-org/specifications` at `4eb2c67`
  (§14.4.1–3, §15.12.1.1–2, the x5chain text). A throwaway
  root/intermediate/leaf (EKU 1.3.6.1.4.1.99999.1) made with `openssl` in
  the scratchpad, `fixture-unsigned.jpg` signed with c2patool 0.28.0, and
  nine settings E1–E9 run through c2patool 0.28.0 and, for the legacy
  shape, `bin/c2pa-verify`. The table is in the note. Also a
  one-certificate chain, which this verifier refuses and 0.28.0 trusts.
- Reasoned: `TimestampCheck.php:223` passes the loose allowed list to the
  TSA check, which §14.4.3 forbids. Not measured yet.
- Decided by Maurice: to settle these two before approving SPEC-031.

## 2026-09-24 — Step 111a, SPEC-031 approved and its tests seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "SPEC-031 goedgekeurd, begin met de tests".
- Produced: SPEC-031 status `approved`; `bin/make-anchors-variants.php`;
  `tests/Fixtures/trust/anchors/` (20 settings, `eku-probe.jpg`,
  `eku-probe-root.pem`); `tests/Fixtures/c2patool/anchors/` (25 c2patool
  0.28.0 reports); `tests/Unit/Trust/TrustAnchorsTest.php` (AC1–AC8);
  `notes/step-111-trust-anchors-tests.md`; rows in `docs/milestones.md`
  and `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-031` gives 8 failed, each reason
  read (see the note). `composer check` gives 8 failed, 422 passed; PHPStan,
  Deptrac and Pint clean. No `PRIVATE` PEM header in the new fixture
  directories.
- Reasoned: AC5's first needle matched today's unknown-key message and was
  tightened to `not a list` before commit.
- Decided by Maurice: SPEC-031 approved. Committed locally, not pushed,
  so that `main` does not go red.

## 2026-09-24 — Step 111b, SPEC-031 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, begin met 111b".
- Produced: `src/Trust/TrustAnchorSet.php` (new); `src/Trust/TrustSettings.php`,
  `src/Trust/ChainCheck.php`, `src/Trust/CertificateProfileCheck.php`,
  `src/Timestamp/TimestampCheck.php`; `bin/api-check.php` (the eleventh
  contract class); `tests/Fixtures/api/public-surface.txt` (+12);
  `tests/Unit/ApiSurfaceTest.php` (111); `tests/Unit/Trust/ChainCheckTest.php`
  (SPEC-014 AC3 on entries); SPEC-031 `implemented` with traceability and
  amendments 1–2; SPEC-014 amendment 3; SPEC-025 amendment 4; `README.md`
  (settings, contract table); `docs/comparison.md` (four rows);
  `CHANGELOG.md` (`Unreleased`: Added/Changed, "this will be 0.2.0"); the
  111b half of `notes/step-111-trust-anchors-tests.md`; rows in
  `docs/milestones.md` and `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-031` gives 8 passed.
  `composer check` gives 430 passed, and PHPStan, Deptrac, Pint and the API
  check are clean. `composer test:parallel` gives 430 passed.
  `bin/spec-check.php`: 32 specs, 37 test files.
- Reasoned: refusing a loose `allowed_list` breaks settings files that
  worked in 0.1.0, so under the changelog's own rule the next tag is
  0.2.0.
- Decided by Maurice: none in this step beyond the approval of SPEC-031.
  Tagging stays his call ("nog even niet taggen").

## 2026-09-24 — Step 112, eku-c2pa.png examined
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "onderzoek eku-c2pa.png eerst".
- Produced: `notes/step-112-claim-signing-eku.md`, a `docs/comparison.md`
  row, rows in `docs/milestones.md` and `NOTES.md`. No specification, test
  or code.
- Measured:
  - `eku-c2pa.png`, `good.png`, `eku-mixed.png` and
    `eku-outside-list.png` under 0.27.22, 0.28.0 and `bin/c2pa-verify`.
  - `eku-c2pa.png` under five `trust_config`s.
  - Three throwaway leaves (C2PA only, documentSigning only, C2PA +
    emailProtection) under step 110's scratchpad CA, each under four
    `trust_config`s and without settings.
  - The leaf EKUs of 47 signed corpus files.
  - The table is in the note.
- Reasoned: from the C2PA 2.4 text (§14.4.1, the 2.4 change list,
  §14.5.1) and `c2pa` 0.91.0 (`has_allowed_eku()` unchanged,
  `valid_eku_oids.cfg` unchanged, the default not applied on the
  settings path; the exact code path was not pinned down). Not a wrong
  `Valid` here; a probable upstream regression.
- Decided by Maurice: to examine this file first.

## 2026-09-24 — Step 113, anchors tied to EKUs measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, meet eerst de koppeling tussen anchors en EKU's".
- Produced: `notes/step-113-anchors-and-ekus.md`, rows in
  `docs/milestones.md` and `NOTES.md`. No specification, test or code.
- Measured: the official `C2PA-TRUST-LIST.pem` + `C2PA-TSA-TRUST-LIST.pem`
  as one settings file over every signed corpus file (`bin/c2pa-verify`):
  two reach an official anchor. The EKUs along both chains were read with
  the own `Certificate` class. c2patool 0.28.0 gives the same verdict on
  both. `good.png` (an emailProtection-only leaf) is Trusted in all three.
- Reasoned: C2PA 2.4 §14.4.1, §14.5.1.2 and the change list; the C2PA
  Certificate Policy's EKU rows (conformance-public `docs/v0.2`); `c2pa`
  0.91.0's EKU and trust functions (step 110); the settings format cannot
  express the association.
- Decided by Maurice: to measure this before anything else.

## 2026-09-24 — §14.5.1 named, not built
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "route 1, benoemen en stoppen".
- Produced: `docs/conformance.md` gains a section *Outside the catalogue*
  with §14.5.1.2 as a gap by decision; a `docs/comparison.md` row; the
  step-113 note and the milestone row record the decision.
- Measured: nothing new (step 113).
- Decided by Maurice: route 1. Name the gap and build nothing; no new
  setting and no upstream question for now.

## 2026-09-24 — Step 114, the allowed list and time-stamps measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, meet eerst punt 2" (SPEC-031 open question 6).
- Produced: `notes/step-114-allowed-list-and-time-stamps.md`, rows in
  `docs/milestones.md` and `NOTES.md`. No specification, test or code.
- Measured: two throwaway scripts on the public API. Three files (C.jpg,
  adobe C, truepic camera) were verified with and without their own TSA
  leaf on the constructor's allowed list: the TSA goes from untrusted to
  trusted, and on the Truepic file `signingCredential.expired` disappears.
- Reasoned: C2PA 2.4 §14.4.3 and §14.5.1.2. `c2pa` 0.91.0
  `time_stamp/verify.rs` sends the TSA chain to `check_certificate_trust()`,
  which checks the end-entity set first. c2patool cannot serve as an
  oracle here, because it trusts these TSAs with no anchor.
- Decided by Maurice: to measure this first.

## 2026-09-24 — Step 115, the allowed list kept away from time-stamps
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, akkoord, doe het zo" (the one-argument fix from step 114).
- Produced: `tests/Unit/Timestamp/TimestampCheckTest.php` (SPEC-017 AC13);
  `src/Timestamp/TimestampCheck.php` (`tsaSettings()` passes no allowed
  list); SPEC-017 amendment 5 (scope, API sketch, AC13, traceability, the
  orphan AC12 recorded); SPEC-031 open question 6 marked answered;
  `docs/comparison.md` row; `CHANGELOG.md` (`Unreleased`, Changed); the
  step-114 note's addendum; rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `vendor/bin/pest --filter="SPEC-017 AC13"` gives 1 failed on
  `tsaSettings()->allowedList`, then 1 passed after the fix.
  `composer check` gives 431 passed, clean after Pint formatted the new
  test.
- Reasoned: none new; the evidence is step 114's.
- Decided by Maurice: the fix as proposed. The orphan AC12 test is only
  recorded, not changed.

## 2026-09-24 — Step 116, spec-check reads named criteria
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, eerst de wees-AC12 en spec-check aanscherpen".
- Produced: `bin/spec-check.php` (`specCheckNamedCriteria()`,
  `specCheckTracedCriteria()`, the AC11 finding);
  `tests/Fixtures/spec-check/orphan-criterion/`; `tests/Unit/SpecCheckTest.php`
  AC11; SPEC-000 AC11, amendment 1 and its row; Traceability rows for
  SPEC-013 AC16–AC18 and SPEC-015 AC11; SPEC-017 AC12 and amendment 6;
  `notes/step-116-named-criteria.md`; rows in `docs/milestones.md` and
  `NOTES.md`.
- Measured: a throwaway tokenizer script over the suite gives 394
  declarations, 376 naming a criterion, and 5 orphans. Its first run
  miscounted braces on `"{$var}"`, which was corrected and is recorded.
  AC11 was red on the fixture (no findings), then green. The repository
  self-check then named 6 findings, and those were repaired.
  `composer check` gives 432 passed. Falsified: without SPEC-017's AC12
  row, spec-check reports `FAIL: 1 finding(s)` at line 627.
- Reasoned: rows only (not a bold `**ACn`) is the standard, because the
  Traceability table is what a reader follows.
- Decided by Maurice: to do the orphan and the spec-check rule first.

## 2026-09-24 — Step 117, a one-certificate x5chain accepted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "eerst punt 1, de x5chain meenemen vóór de release".
- Produced: `bin/make-x5chain-variants.php`; `tests/Fixtures/cose/x5chain-single.jpg`,
  `x5chain-single-root.pem`, `x5chain-single-root.settings.json`;
  `tests/Fixtures/c2patool/x5chain/` (four reports);
  `tests/Unit/Cose/CoseSign1Test.php` AC13; `src/Cose/CoseSign1.php`
  (`chain()`); SPEC-008 scope, AC13, amendment 2 and its row;
  `CHANGELOG.md` (Fixed); `notes/step-117-one-certificate-chain.md`; rows
  in `docs/milestones.md` and `NOTES.md`.
- Measured: c2patool 0.28.0 and 0.27.22 on the fixture give Valid (bare)
  and Trusted (root). AC13 was red on the refusal, then green after the
  fix; one message was corrected in between. spec-check refused the
  commit until AC13 had its row. `composer check` gives 433 passed. 166
  corpus signatures read: only the new fixture has a byte-string x5chain.
- Reasoned: RFC 9360 as quoted in C2PA 2.4 §14.5.
- Decided by Maurice: take this in before the release.

## 2026-09-24 — No security advisory for 0.1.0
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: to show a draft GitHub security advisory for the step-108 hole
  in 0.1.0. After reading it: "Niemand gebruikt het nog dus zo'n advisory
  hoeft niet".
- Produced: a draft in the session scratchpad only; nothing was created on
  GitHub. The finding stays public where it already is: `SECURITY.md`
  (*Findings so far*), the `CHANGELOG.md` security entry, and notes 108
  and 109.
- Measured / Reasoned: none new.
- Decided by Maurice: no advisory, because the package has no known users.

## 2026-09-24 — Step 118, a hard binding only gathered is missing
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, akkoord met die volgorde maar nog niet taggen" (first the
  hard-binding-in-gathered fix, then the oracle texts; no tag).
- Produced: `tests/Unit/Verifier/VerifierTest.php` AC19;
  `src/Verifier/Verifier.php` (`hardBindingGatheredOnly()` and the branch
  that uses it); SPEC-013 AC19, amendment 13 and its row;
  `tests/Fixtures/c2patool/absence/hash-data-gathered.0.28.0.stderr.txt`;
  the absence README row; `CHANGELOG.md`; `docs/comparison.md`;
  `notes/step-118-hard-binding-in-gathered.md`; rows in
  `docs/milestones.md` and `NOTES.md`.
- Measured: the eight remaining step-107 files, ours against 0.28.0 (only
  this one was ours-Valid / theirs-not). AC19 was red (Valid), then green.
  spec-check refused the build until the row existed. `composer check`
  gives 434 passed. 870 runs before and after: only this file changes, on
  3 lines.
- Reasoned: C2PA 2.4 §10.2.2 and §15.10.1.2, read in the 2.4 HTML.
- Decided by Maurice: fix before the release; do not tag.

## 2026-09-24 — Step 119, the oracle texts before 0.2.0
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the second item of the agreed order (the texts about the oracle),
  still without tagging.
- Produced: `docs/comparison.md` (a paragraph on c2patool 0.28.0; two
  outdated bullets corrected); `README.md` (0.28.0 named; the amendment
  count split into 87 confirmed and 11 awaiting confirmation);
  `docs/conformance.md` (0.28.0 named); rows in `docs/milestones.md` and
  `NOTES.md`.
- Measured: 98 amendments counted across all specs, 87 of them confirmed
  up to step 93. `composer check` gives 434 passed.
- Reasoned: the two corrected bullets were contradicted by steps 61 and
  113.
- Decided by Maurice: no tag yet.

## 2026-09-24 — Step 120, the eleven amendments for confirmation
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, zet ze op één pagina".
- Produced: `notes/step-120-amendments-since-93.md` (the eleven by weight,
  each with what, why and which verdicts moved); rows in
  `docs/milestones.md` and `NOTES.md`.
- Measured: 98 amendments across the specs, 87 confirmed through step 93.
- Reasoned: the weights as each amendment states them; SPEC-017 #4 is
  listed under A because its verdict change is carried by SPEC-012 #7.
- Decided by Maurice: none yet; the page awaits his confirmation.

## 2026-09-24 — Step 120b, the eleven amendments confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle elf bevestigd".
- Produced: a stamp "Confirmed by Maurice van Loon, 2026-09-24 (step 120)"
  under each of the eleven amendments (SPEC-000 #1, SPEC-008 #2, SPEC-012
  #7, SPEC-013 #13, SPEC-014 #3, SPEC-017 #4–6, SPEC-025 #4, SPEC-031 #1–2);
  the step-120 note marked confirmed row by row; `README.md` (98, every
  one confirmed); rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `bin/spec-check.php` OK after stamping; 11 stamps placed, 11
  table rows updated.
- Decided by Maurice: all eleven amendments confirmed.

## 2026-09-24 — Step 121, fuzzing and four gaps measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, begin met fuzzen en dan de meting".
- Produced: `notes/step-121-fuzz-and-four-gaps.md`, rows in
  `docs/milestones.md` and `NOTES.md`. No specification, test or code.
- Measured:
  - `php bin/fuzz.php 20260924 60 <out> <corpora + today's fixtures>`:
    7,722 runs, 0 faults, 204 Valid survivors, all Valid in c2patool
    0.27.22 and 0.28.0.
  - A throwaway settings fuzzer (seed 20260924, 300 rounds × 35 files):
    10,500 runs, 0 faults.
  - Six probe manifests signed with c2patool 0.28.0 under step 110's
    scratchpad CA, verified in three tools. The table is in the note.
    One probe (#11) could not be built.
  - The first three-tool loop reported NOREPORT for this verifier, because
    zsh does not word-split a variable. It was rerun in Python and the
    slip is recorded.
- Reasoned: C2PA 2.4 §15.10.3.2.2, §15.10.3.2.3 and §18's actions and
  metadata text; SPEC-018's named out-of-scope content family.
- Decided by Maurice: to fuzz and then measure before tagging 0.2.0.

## 2026-09-24 — SPEC-032 drafted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, schrijf SPEC-032 als draft".
- Produced: `specs/SPEC-032-created-source-type-and-external-references.md`
  (draft, seven criteria, four open questions); rows in
  `docs/milestones.md` and `NOTES.md`. No test or code.
- Measured: a corpus scan (throwaway script) found 151 `c2pa.created`
  actions, 19 without `digitalSourceType`, 18 of them in v1 claims, and no
  external-reference assertion. c2patool 0.27.22 and 0.28.0 on
  `adobe-20220124-C.jpg` (Valid, no actions fault) and
  `c2pa-rs/no_alg.jpg` (refused: unknown algorithm).
- Reasoned: `c2pa` 0.91.0 `verify_actions()` (rule 2.b.v; v1 claims
  skipped unless `strict_v1_validation`), `verify_external_reference()`
  and `ExternalReference::validate()` (fourteen forbidden labels). C2PA
  2.4 §15.10.3.2.2, §15.10.3.2.3, §18.15.2 and §18.24.
- Decided by Maurice: SPEC-032 as a draft.

## 2026-09-24 — Step 122a, SPEC-032 approved and its tests seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg c2patool bij vraag 2, SPEC-032 goedgekeurd".
- Produced: SPEC-032 `approved` (the answers recorded);
  `bin/make-spec032-variants.php`; `tests/Fixtures/assertion-rules/` (11
  probes, the root, its settings); `tests/Fixtures/c2patool/assertion-rules/`
  (44 reports); `tests/Unit/Manifest/AssertionRulesTest.php` (AC1–AC7);
  `notes/step-122-spec032.md`.
- Measured: both c2patool versions on every probe (the table is in the
  note). c2patool's builder wrote every malformed shape. `alg` or `hash`
  alone is Trusted in both oracles. `vendor/bin/pest --group=SPEC-032`
  gives 5 failed, 2 passed; the two passes are guards (AC2, AC3). No
  `PRIVATE` PEM header in the new fixture directories.
- Reasoned: C2PA 2.4 §15.10.3.2.2 on a lone `alg`/`hash`; AC5 follows
  the text and is stricter than both oracles there.
- Decided by Maurice: approve SPEC-032 and follow c2patool on rule A.
  Committed locally, not pushed.

## 2026-09-24 — Step 122b, SPEC-032 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: continuing the approved SPEC-032 (tests seen red in 122a).
- Produced: `src/Manifest/ExternalReferenceCheck.php` (new);
  `src/Manifest/ActionsCheck.php` (rule A); `src/Report/StatusCode.php`
  (one case); `src/Verifier/Verifier.php` and `IngredientManifestCheck.php`
  (the call); `tests/Fixtures/api/public-surface.txt` (+1); test updates in
  `AssertionRulesTest`, `ActionsCheckTest`, `ApiSurfaceTest`,
  `CertificateProfileCheckTest`; SPEC-032 `implemented` with traceability
  and amendment 1; SPEC-018 amendment 4; SPEC-025 amendment 5;
  `docs/conformance.md`, `docs/comparison.md`, `README.md`, `SECURITY.md`,
  `CHANGELOG.md`; the 122b half of the note; rows in `docs/milestones.md`
  and `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-032` gives 7 passed.
  `composer check` gives 441 passed, clean. 903 runs with the old code in a
  worktree (own vendor copy) against the new: only the probes change, and
  `no_alg.jpg` gains one code with its verdict unchanged.
- Reasoned: none new beyond the spec.
- Decided by Maurice: none in this step beyond the approval.

## 2026-09-24 — README amendment count corrected
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: nothing new; this is a correction found after step 122b.
- Produced: `README.md` now says 101 amendments, 98 confirmed and three
  (SPEC-032 #1, SPEC-018 #4, SPEC-025 #5) awaiting confirmation.
- Measured: 101 numbered amendments counted across the specs.
- Decided by Maurice: none.

## 2026-09-24 — The three SPEC-032 amendments confirmed; issue #2 answered
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle drie bevestigd, en nog geen tag en reageer op #2".
- Produced: confirmation stamps under SPEC-032 #1, SPEC-018 #4 and
  SPEC-025 #5; `README.md` (101 amendments, every one confirmed); a
  comment on issue #2 saying the `c2pa.created` case is enforced and the
  general case stays open, with the measurement and the 2.4 reading. Issue
  #3 was not touched, and no tag was made.
- Measured: `bin/spec-check.php` OK.
- Decided by Maurice: the three amendments confirmed; no tag yet; reply
  on #2 only.

## 2026-09-24 — Issue #3 closed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, sluit #3 met een korte toelichting, geen tag".
- Produced: a closing comment on issue #3 (what SPEC-032 checks, the new
  status code, what both oracles say, where the details are); the issue is
  closed. No tag.
- Decided by Maurice: close #3; no tag.

## 2026-09-24 — Step 123, the actions content family measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "eerst die meting, nog geen tag".
- Produced: `notes/step-123-actions-content-family.md`, rows in
  `docs/milestones.md` and `NOTES.md`. No specification, test or code; no
  tag.
- Measured: ten probe manifests signed with c2patool 0.28.0 under step
  110's scratchpad CA (one could not be embedded), verified under the root
  by c2patool 0.27.22, 0.28.0 and `bin/c2pa-verify`. The table is in the
  note. `StatusCode` checked for the two codes involved.
- Reasoned: `c2pa` 0.91.0 `verify_actions()` read for its rule list; the
  size (one spec, about eight criteria, two codes) is an estimate.
- Decided by Maurice: measure before tagging.

## 2026-09-24 — Release 0.2.0 prepared and tagged
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, tag 0.2.0".
- Produced: `CHANGELOG.md` (`Unreleased` becomes `0.2.0 — 2026-09-24`, with
  a release paragraph); `README.md` (the current tag, and what broke
  coming from 0.1.0); an annotated tag `v0.2.0` on the release commit,
  pushed after CI was green on that exact commit.
- Measured: `composer check` gives 441 passed; `bin/package-check.php` gives
  269 files, 2.8 MB. CI on the release commit, and the GitHub archive
  of the tag against the local count, are recorded in the next entry.
- Decided by Maurice: tag 0.2.0.

## 2026-09-24 — v0.2.0 verified after the push
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the check after tagging, as for 0.1.0 (step 101).
- Produced: nothing in the repository beyond this entry and the rows below.
- Measured: CI green on the release commit `4093bbb` before tagging. The
  tag `v0.2.0` pushed. GitHub's zipball of the tag holds 269 files, equal
  to `git archive v0.2.0` and to `bin/package-check.php`. Packagist lists
  `v0.2.0` (the webhook fired). `composer require
  provemark/c2pa-verifier:^0.2` in an empty project installs v0.2.0, and
  its `vendor/bin/c2pa-verify` gives `Valid` on `fixture-signed.jpg`.
- Decided by Maurice: tag 0.2.0.

## 2026-09-24 — SPEC-033 drafted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "schrijf SPEC-033 als draft voor de actie-regels".
- Produced: `specs/SPEC-033-actions-content-rules.md` (draft, nine
  criteria, four open questions); rows in `docs/milestones.md` and
  `NOTES.md`. No test or code.
- Measured: a corpus scan of v2 claims (throwaway script): only four
  `c2pa.opened` actions (in `c2pa-rs/CACA.jpg` and
  `ingredient-manifest/ingredient-signature-broken.jpg`), each naming one
  ingredient; none of the other shapes.
- Reasoned: `c2pa` 0.91.0 `verify_actions()` read in detail (the inception
  count and its bare-label url, 2.a, 2.b.i–iv with resolution by label,
  2.c, translated, 2.f, the soft-binding check); C2PA 2.4 §15.10.3.2.3 and
  §18.15.4.7.
- Decided by Maurice: SPEC-033 as a draft.

## 2026-09-24 — Step 125a, SPEC-033 approved and its tests seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg c2pa-rs bij vraag 2, SPEC-033 goedgekeurd".
- Produced: SPEC-033 `approved` (answers recorded) and amendment 1 (written
  before the tests); `bin/make-spec033-variants.php`;
  `tests/Fixtures/actions-rules/` (21 probes, root, settings);
  `tests/Fixtures/c2patool/actions-rules/` (42 reports);
  `tests/Unit/Manifest/ActionsContentTest.php` (AC1–AC9);
  `notes/step-125-spec033.md`.
- Measured: how c2patool's builder links an action to an ingredient
  (`ingredientIds`). Both c2patool versions on every probe (the table is
  in the note). The first soft-binding control was malformed (`value` as
  text), and was rebuilt with bytes. `vendor/bin/pest --group=SPEC-033`
  gives 8 failed, 1 passed (AC8 is a guard). No `PRIVATE` PEM header in
  the new fixture directories.
- Reasoned: `c2pa-rs` returns after the opening fault, hence amendment 1.
- Decided by Maurice: approve SPEC-033 and follow c2pa-rs on question 2.
  Committed locally, not pushed.

## 2026-09-24 — Step 125b, SPEC-033 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: continuing the approved SPEC-033 (tests seen red in 125a).
- Produced: `src/Manifest/ActionsCheck.php` (`contentRules()`, `base()`, the
  context from `check()`); `src/Report/StatusCode.php` (two cases);
  `tests/Fixtures/api/public-surface.txt` (+2); test updates
  (`ActionsContentTest` AC9, `AssertionRulesTest` AC7, `ApiSurfaceTest`,
  `CertificateProfileCheckTest`); SPEC-033 `implemented` with traceability
  and amendment 2; SPEC-032 amendment 2; SPEC-018 amendment 5; SPEC-025
  amendment 6; `docs/conformance.md`, `docs/comparison.md`, `CHANGELOG.md`
  (`Unreleased`), `README.md` (the amendment count); the 125b half of the
  note; rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-033` gives 9 passed.
  `composer check` gives 450 passed, clean. 966 runs before and after (own
  vendor copy in the worktree): the probes, plus `ingredient-inputto.jpg`
  gaining one code with its verdict unchanged. Both c2patool versions
  refuse that file before reading its actions.
- Decided by Maurice: none in this step beyond the approval.

## 2026-09-24 — The five SPEC-033 amendments confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle vijf bevestigd".
- Produced: confirmation stamps under SPEC-033 #1–2, SPEC-032 #2,
  SPEC-018 #5 and SPEC-025 #6; `README.md` (106 amendments, every one
  confirmed).
- Measured: `bin/spec-check.php` OK.
- Decided by Maurice: all five amendments confirmed.

## 2026-09-24 — SPEC-034 drafted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "schrijf de icon-spec als draft".
- Produced: `specs/SPEC-034-icon-references.md` (draft, six criteria, four
  open questions); rows in `docs/milestones.md` and `NOTES.md`. No test or
  code.
- Measured: a corpus scan for icons (throwaway script) found one,
  `writers/openai-20260826-c2pa_2x.png`'s `claim_generator_info.icon` →
  `c2pa.icon`, and no icon in any actions assertion.
- Reasoned: `c2pa` 0.91.0 `verify_icons()` and its three call sites; C2PA
  2.4 §10.2.3.2, §15.6.2, §15.10.3.2.3, §15.10.3.3, §15.10.4 and §18.12.1.
- Decided by Maurice: SPEC-034 as a draft.

## 2026-09-24 — Step 126a, SPEC-034 approved, amended, and its tests seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg het voorstel bij vraag 2, SPEC-034 goedgekeurd"; then,
  after §10.2.3.2's *should* for data boxes was reported, "ja, kies A en
  pas AC5 aan".
- Produced: SPEC-034 `approved` and amendments 1–2 (AC5 → `assertion.missing`,
  data boxes refused knowingly, the `softwareAgents` resource reference,
  what is compared); `bin/make-spec034-variants.php`;
  `tests/Fixtures/icons/` (9 PNG probes, root, settings);
  `tests/Fixtures/c2patool/icons/` (18 reports);
  `tests/Unit/Manifest/IconReferenceTest.php` (AC1–AC6);
  `notes/step-126-spec034.md`.
- Measured: c2patool 0.28.0's builder on icons in four places (it
  converts three and leaves `softwareAgents` a resource reference). Both
  versions on every probe (the table is in the note). Each patched probe's
  signature was verified before it was written. `vendor/bin/pest
  --group=SPEC-034` gives 5 failed, 1 passed (AC6 is a guard). No
  `PRIVATE` PEM header in the new fixture directories.
- Reasoned: C2PA 2.4 §10.2.3.2 (the icon must reference an embedded
  `c2pa.icon`; the *should* on data boxes).
- Decided by Maurice: SPEC-034 approved; option A on data boxes; AC5
  changed. Committed locally.

## 2026-09-24 — Step 126b, SPEC-034 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: continuing the approved SPEC-034 (tests seen red in 126a).
- Produced: `src/Manifest/IconReferenceCheck.php` (new); the calls in
  `Verifier` and `IngredientManifestCheck`; type guards in
  `bin/make-spec034-variants.php` (script rerun, fixtures rebuilt);
  SPEC-034 `implemented` with traceability; `docs/conformance.md`
  (`PRED-STRU-009` yes, 14 gaps), `README.md`, `SECURITY.md`,
  `docs/comparison.md`, `CHANGELOG.md`; the 126b half of the note; rows in
  `docs/milestones.md` and `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-034` gives 6 passed.
  `composer check` gives 456 passed, clean. 993 runs before and after: only
  the 15 lines of the failing icon probes differ.
- Decided by Maurice: none in this step beyond the approvals.

## 2026-09-24 — SPEC-034 amendments confirmed; issue #11 closed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, beide bevestigd en sluit #11, nog geen release".
- Produced: confirmation stamps under SPEC-034 #1 and #2; `README.md` (108
  amendments, every one confirmed); a closing comment on issue #11 (what
  SPEC-034 checks, how it was measured, where the details are), and the
  issue closed. No release.
- Measured: `bin/spec-check.php` OK.
- Decided by Maurice: both amendments confirmed; close #11; no release yet.

## 2026-09-24 — Step 127, CAWG measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, eerst de CAWG-meting".
- Produced: `notes/step-127-cawg-measured.md`, rows in `docs/milestones.md`
  and `NOTES.md`. No specification, test or code.
- Measured: a corpus scan for `cawg.*` labels (2 files, both from c2pa-rs);
  the structure of both identity assertions (`sig_type`, sizes);
  c2patool 0.27.22, 0.28.0 and `bin/c2pa-verify` on both, without settings
  and with `full-plus-digicert-g4`; the path listing of
  `c2pa-org/public-testfiles` (115 media files, none CAWG).
- Reasoned: the refusal's origin (SPEC-013 amendment 7); what a middle step
  and full validation would take; that `did:web` resolution conflicts with
  the no-network rule. That Adobe's Content Authenticity app writes CAWG
  is unverified.
- Decided by Maurice: measure CAWG before deciding 0.3.

## 2026-09-24 — Step 128, more candidates for 0.3 measured
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "nog geen 0.3 maar kijk wat er nog meer in kan".
- Produced: `notes/step-128-more-for-0.3.md`, rows in `docs/milestones.md`
  and `NOTES.md`. No specification, test or code.
- Measured:
  - c2patool 0.28.0 with `prefer_box_hash` still writes `c2pa.hash.data`.
  - A redacting child built with `-p` and `redactions` (with and without a
    `c2pa.redacted` action) is Trusted in c2patool 0.27.22 and 0.28.0 and
    Invalid here (`assertion.missing`).
  - Where `c2pa-rs` reads the time-stamp assertion; `c2patool`'s command
    line cannot write one.
- Reasoned: the cause of the redaction refusal is read from the message
  (`Manifest::checkReferences()`); the size of a redaction spec is an
  estimate.
- Decided by Maurice: look for more before any release.

## 2026-09-24 — SPEC-035 drafted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, schrijf SPEC-035 als draft".
- Produced: `specs/SPEC-035-redactions.md` (draft, eight criteria plus a
  combined one, four open questions); rows in `docs/milestones.md` and
  `NOTES.md`. No test or code.
- Measured: c2patool 0.28.0's codes on step 128's redacting child (active
  clean; the ingredient delta holds `ingredient.claimSignature.validated`,
  informational). Which of the six codes `StatusCode` lacks: all six. Both
  c2patool versions on `ingredient-manifest/redacted.png`.
- Reasoned: C2PA 2.4 §6.6, §6.8, §10.2.2, §10.3.2.1, §15.10.3.1,
  §15.11.3.3, §15.11.3.3.1; `c2pa` 0.91.0 `ingredient_checks()` (the
  claim-signature route taken only when the hashes differ, the manifest
  has redactions, and the ingredient is v2+).
- Decided by Maurice: SPEC-035 as a draft.

## 2026-09-24 — SPEC-035 approved; probes and tests seen red (step 129a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg het voorstel bij vraag 1, SPEC-035 goedgekeurd" (follow
  the proposal on question 1; SPEC-035 approved).
- Produced: SPEC-035 status approved with the answers, amendments 1 and 2;
  `bin/make-spec035-variants.php`; `tests/Fixtures/redactions/` (three
  probes, the throwaway root and its settings); both c2patool versions'
  reports under `tests/Fixtures/c2patool/redactions/`, plus 0.28.0 on
  `ingredient-manifest/redacted.png` and `binding/claim-redacted.png`;
  `tests/Unit/Manifest/RedactionTest.php`; `notes/step-129-spec035.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the script (both oracles Trusted on the two redacting
  children with `ingredient.claimSignature.validated` informational;
  Invalid with `ingredient.claimSignature.mismatch` on the patched one);
  this verifier's answer on all three (Invalid, `assertion.missing`);
  0.28.0 on `binding/claim-redacted.png` (only `assertion.action.redacted`,
  on the relative URI as written); the builder refusing AC3's and AC4's
  shapes; `vendor/bin/pest --group=SPEC-035` (7 failed, 2 guards passed);
  `composer check` (all else green, 458 passed).
- Reasoned: `c2pa` `claim.rs` and `store.rs` at `6c92bc3`: the redaction
  codes carry the entry verbatim; `selfRedacted` needs the claim's own
  label in it, `notRedacted` a present box with non-zero content; a
  redacted hard binding gives `assertion.hardBinding.redacted`, outside
  this spec, so that case stays refused.
- Decided by Maurice: SPEC-035 approved, open question 1 as proposed.

## 2026-09-24 — SPEC-035 implemented (step 129b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 129a ("SPEC-035 goedgekeurd"); the
  implementation follows the tests.
- Produced: `src/Manifest/Manifest.php` (read(), redactionsOf(),
  withRedactions(), absoluteUri(), isRedacted(), the `redacted` list);
  `src/Manifest/ManifestStore.php` (every manifest read before references
  are checked); `src/Hash/HashedUriCheck.php` (the refusal replaced by
  the redaction rules, a hard binding still refused);
  `src/Verifier/IngredientManifestCheck.php` (the claim-signature route);
  `src/Report/StatusCode.php` (six cases); the recorded API surface;
  tests rewritten for SPEC-011 AC8 and SPEC-021 AC6, the SPEC-013 not-yet
  list, two counts, `spec021Mismatch()` moved to `tests/Shared.php`;
  amendments SPEC-035 #3, SPEC-011 #3, SPEC-021 #5, SPEC-013 #14,
  SPEC-025 #7; SPEC-035 implemented with Traceability; CHANGELOG,
  conformance, comparison, README; the note, `NOTES.md`, milestones.
- Measured: `vendor/bin/pest --group=SPEC-035` (9 passed);
  `vendor/bin/pest --parallel` and `composer check` (465 passed, exit 0);
  the corpus before and after under the three standard settings with
  ingredient deltas (1002 runs, only the five redaction files moved);
  our full failure lists against c2patool 0.28.0 on `redacted.png` and
  `claim-redacted.png` (equal, but for 0.28.0's duplicated
  `assertion.dataHash.mismatch`).
- Reasoned: `c2pa` `store.rs` `ingredient_checks()` at `6c92bc3` (the
  route keyed on the ingredient claim's version; `has_redactions` as an
  entry naming the manifest; the signature box payload hashed under the
  claim's algorithm); `calc_sig_box_hash()`.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-035's seven amendments confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle zeven bevestigd, nog geen release" (all seven
  confirmed, no release yet).
- Produced: a confirmation line under SPEC-035 #1–#3, SPEC-011 #3,
  SPEC-021 #5, SPEC-013 #14 and SPEC-025 #7; README (115 amendments,
  every one confirmed); the step-129 note and the milestones row.
- Measured: `composer check`.
- Decided by Maurice: the seven amendments confirmed; no 0.3 release yet.

## 2026-09-24 — SPEC-036 drafted: a redacted hard binding
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, schrijf punt 1 als draft" (write the hard-binding redaction
  code as a draft spec).
- Produced: `specs/SPEC-036-hard-binding-redacted.md` (draft, six
  criteria, three open questions); rows in `docs/milestones.md` and
  `NOTES.md`. No test or code.
- Measured: nothing new; the draft rests on SPEC-035's measurements.
- Reasoned: C2PA 2.4 §6.8 and the §15 status-code table
  (`assertion.hardBinding.redacted`; `assertion.dataHash.redacted`
  deprecated; no validation step names either), read at `4eb2c67`;
  `c2pa` `claim.rs` `verify_internal` and `labels.rs` (`HASH_LABELS`,
  `NON_REDACTABLE_LABELS`) at `6c92bc3`; the route of
  `bin/make-ingredient-manifest-variants.php`'s `redacted` for the
  fixtures.
- Decided by Maurice: SPEC-036 as a draft.

## 2026-09-24 — SPEC-036 approved; variants and tests seen red (step 130a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg c2pa-rs bij vraag 2, SPEC-036 goedgekeurd" (follow
  c2pa-rs on question 2; SPEC-036 approved).
- Produced: SPEC-036 approved with the answers and amendment 1;
  `bin/make-spec036-variants.php`; `tests/Fixtures/hard-binding-redacted/`
  (five variants, the throwaway root and its settings); both c2patool
  versions' reports under `tests/Fixtures/c2patool/hard-binding-redacted/`;
  `tests/Unit/Hash/HardBindingRedactedTest.php`; `notes/step-130-spec036.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the script (all five Invalid in both versions; 0.27.22 says
  `assertion.dataHash.redacted`, 0.28.0 `assertion.hardBinding.redacted`,
  on the entry as written); this verifier on all five (`general.error`
  in that place, the rest equal); `vendor/bin/pest --group=SPEC-036`
  (4 failed, 2 guards passed); `composer check` (all else green, 467).
- Reasoned: nothing beyond the draft.
- Decided by Maurice: SPEC-036 approved; question 2: follow c2pa-rs.

## 2026-09-24 — SPEC-036 implemented (step 130b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 130a; the implementation follows the
  tests.
- Produced: `src/Report/StatusCode.php` (one case);
  `src/Hash/HashedUriCheck.php` (the code where `general.error` stood);
  the recorded API surface; two counts; SPEC-036 implemented with
  Traceability; amendments SPEC-035 #4 and SPEC-025 #8; CHANGELOG,
  conformance, comparison, README; the note, `NOTES.md`, milestones.
- Measured: `vendor/bin/pest --group=SPEC-036` (6 passed); `composer
  check` (471 passed, exit 0); the corpus before and after under the three
  standard settings with ingredient deltas (1017 runs, only the five new
  variants moved).
- Reasoned: nothing new.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-036's three amendments confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle drie bevestigd, nog geen release" (all three
  confirmed, no release yet).
- Produced: a confirmation line under SPEC-036 #1, SPEC-035 #4 and
  SPEC-025 #8; README (118 amendments, every one confirmed); the step-130
  note and the milestones row.
- Measured: `composer check`.
- Decided by Maurice: the three amendments confirmed; no 0.3 release yet.

## 2026-09-24 — The c2pa.redacted action, measured (step 131)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, meet eerst de c2pa.redacted-actie" (measure the
  c2pa.redacted action first).
- Produced: `notes/step-131-redacted-action-measured.md`; a row in
  `docs/comparison.md` and `NOTES.md`. No spec, test or code; the probes
  stay in the scratchpad.
- Measured: nine children built by c2patool 0.28.0 (`-p` and
  `redactions`, one c2pa.redacted action each), judged by 0.27.22, 0.28.0
  and this verifier: four are Invalid in both oracles and Trusted here
  (`redactionMismatch` three times, `notRedacted` once, on the actions
  assertion's url); the builder refuses a non-string `redacted`.
- Reasoned: C2PA 2.4 §15.10.3.2.3, §18.15.4.2, §18.15.4.7 at `4eb2c67`;
  `c2pa` `claim.rs` `verify_actions` rule 2.d at `6c92bc3` (v2 only, only
  with `parameters`, the label looked up in the named manifest's claim).
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-037 drafted: the c2pa.redacted action
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, schrijf SPEC-037 als draft".
- Produced: `specs/SPEC-037-redacted-action.md` (draft, eight criteria,
  four open questions); rows in `docs/milestones.md` and `NOTES.md`. No
  test or code.
- Measured: nothing new; the draft rests on step 131.
- Reasoned: `ActionsCheck::check()` sees one manifest, so rule 2.d needs
  the store's claims passed in (read in `src/Manifest/ActionsCheck.php`,
  `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php`);
  C2PA 2.4 §15.10.3.2.3 and `c2pa` rule 2.d as in step 131.
- Decided by Maurice: SPEC-037 as a draft.

## 2026-09-24 — SPEC-037 approved; fixtures and tests seen red (step 132a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg c2patool bij vraag 1, SPEC-037 goedgekeurd".
- Produced: SPEC-037 approved with the answers; `bin/make-spec037-variants.php`
  (step 131's probe, now in the repository); `tests/Fixtures/redacted-action/`
  and both c2patool versions' reports under
  `tests/Fixtures/c2patool/redacted-action/`;
  `tests/Unit/Manifest/RedactedActionTest.php`; `notes/step-132-spec037.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the script (both versions as in step 131);
  `vendor/bin/pest --group=SPEC-037` (6 failed, 2 guards passed); the
  rest of `composer check` (spec-check, Pint, Deptrac clean, 473 other
  tests pass; PHPStan one error, the seam's new argument).
- Reasoned: nothing beyond the draft.
- Decided by Maurice: SPEC-037 approved; question 1: follow c2patool.

## 2026-09-24 — SPEC-037 implemented (step 132b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 132a; the implementation follows the
  tests.
- Produced: `src/Manifest/ActionsCheck.php` (rule 2.d in the content
  rules, `redactionFault()`, `claimLabels()`, the store's claims as an
  optional argument); `src/Verifier/Verifier.php` and
  `src/Verifier/IngredientManifestCheck.php` (pass them); `src/Report/StatusCode.php`
  (one case); the recorded surface; two counts; the seam's opening action
  in the still-red test; SPEC-037 implemented with Traceability;
  amendment SPEC-025 #9; CHANGELOG, conformance, comparison, README; the
  note, `NOTES.md`, milestones.
- Measured: `vendor/bin/pest --group=SPEC-037` (8 passed); `composer
  check` (479 passed, PHPStan clean, exit 0); the corpus before and after
  under the three standard settings with ingredient deltas (1041 runs,
  only the four holes moved).
- Reasoned: nothing new.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-025 amendment 9 confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bevestigd, nog geen release" (confirmed, no release yet).
- Produced: a confirmation line under SPEC-025 #9; README (119
  amendments, every one confirmed); the step-132 note and the milestones
  row.
- Measured: `composer check`.
- Decided by Maurice: the amendment confirmed; no 0.3 release yet.

## 2026-09-24 — Issue #4, the BMFF hash's shape rules, measured (step 133)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, meet eerst #4" (measure issue #4 first).
- Produced: `notes/step-133-bmff-shape-measured.md`; a row in `NOTES.md`.
  No spec, test or code; the variants and their script stay in the
  scratchpad.
- Measured: eleven variants of `fixture-signed.mp4` (the bmff.v3
  assertion edited, the claim re-signed under a throwaway root, the COSE
  padded so no box moves), judged by 0.27.22, 0.28.0 and this verifier;
  the informational code over the corpus's 24 BMFF files under both
  versions and here.
- Reasoned: C2PA 2.4 on BMFF exclusions and subsets (ordered, not
  overlapping; `offset || data` for root boxes not excluded in their
  entirety) at `4eb2c67`; `c2pa` `bmff_hash.rs` (the structure checks,
  and a box with `subset` keeping its offset) and `claim.rs` (the
  additional-exclusions rule) at `6c92bc3`.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-038 drafted: the BMFF hash's shape
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, schrijf SPEC-038 als draft, nog niet in het issue" (draft
  SPEC-038; nothing in issue #4 yet).
- Produced: `specs/SPEC-038-bmff-hash-shape.md` (draft, seven criteria,
  three open questions); rows in `docs/milestones.md` and `NOTES.md`. No
  test or code; nothing posted to issue #4.
- Measured: nothing new; the draft rests on step 133.
- Reasoned: `src/Hash/BmffHashCheck.php` `plan()` and `digest()` (the
  marker dropped when nothing of a box remains, and placed at the first
  remaining range); C2PA 2.4 and `c2pa` as in step 133.
- Decided by Maurice: SPEC-038 as a draft; the measurement not yet in the
  issue.

## 2026-09-24 — SPEC-038 approved; fixtures and tests seen red (step 134a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg het voorstel bij vraag 1, SPEC-038 goedgekeurd".
- Produced: SPEC-038 approved with the answers; `bin/make-spec038-variants.php`
  (step 133's route, plus `bmffDigest()`, a port of c2pa-rs's BMFF hashing
  used only to give positive variants their digest);
  `tests/Fixtures/bmff-shape/` and both c2patool versions' reports and
  corpus records under `tests/Fixtures/c2patool/bmff-shape/`;
  `tests/Unit/Hash/BmffShapeTest.php`; `notes/step-134-spec038.md`; rows
  in `NOTES.md` and `docs/milestones.md`.
- Measured: the port reproduces the fixture's signed digest; both
  versions on all fifteen variants (the five rehashed subset shapes
  Trusted, among them the head-removing one this verifier gets wrong);
  the informational code over the corpus's 24 BMFF files (0.28.0: 12,
  0.27.22: 0); `vendor/bin/pest --group=SPEC-038` (6 failed, 1 guard
  passed); `composer check` (all else green, 480).
- Reasoned: `c2pa` `hash_utils.rs` `hash_stream_by_alg` (how offset
  markers are split into and added beside the included ranges) at
  `6c92bc3`.
- Decided by Maurice: SPEC-038 approved; question 1: emit the code.

## 2026-09-24 — SPEC-038 implemented (step 134b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 134a; the implementation follows the
  tests.
- Produced: `src/Hash/BmffHashCheck.php` (`shapeFault()`,
  `hasAdditionalExclusions()`, the marker rule in `plan()`, the class
  docblock); `src/Report/StatusCode.php` (two cases); the recorded
  surface; counts and three code-kind tests; SPEC-038 implemented with
  Traceability and amendments 1 and 2; amendments SPEC-029 #2 and
  SPEC-025 #10; conformance (three rows closed, a wrong note corrected),
  comparison, CHANGELOG, README, SECURITY; the note, `NOTES.md`,
  milestones.
- Measured: `vendor/bin/pest --group=SPEC-038` (7 passed); `composer
  check` (486 passed, exit 0); the corpus before and after under the three
  standard settings with ingredient deltas and active informational codes
  (1086 runs; outside the new fixtures only the informational code, on
  11 files, 0.28.0's 12 less the one refused before hashing).
- Reasoned: nothing new.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-038's four amendments confirmed; issue #4 closed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle vier bevestigd en sluit #4, nog geen release".
- Produced: a confirmation line under SPEC-038 #1 and #2, SPEC-029 #2
  and SPEC-025 #10; README (123 amendments, every one confirmed); the
  step-134 note and the milestones row; a closing comment on issue #4.
- Measured: `composer check`.
- Decided by Maurice: the four amendments confirmed; issue #4 closed; no
  0.3 release yet.

## 2026-09-24 — SPEC-039 drafted: claimSignature.insideValidity
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "wat kan er nog meer in 0.3?", then "ja, schrijf punt 1 als
  draft".
- Produced: `specs/SPEC-039-claim-signature-inside-validity.md` (draft,
  six criteria, two open questions); rows in `docs/milestones.md` and
  `NOTES.md`. No test or code.
- Measured: the status codes `c2pa` uses outside its tests against
  `StatusCode` (22 missing); over every recorded c2patool report, where
  `claimSignature.insideValidity` appears (exactly beside
  `claimSignature.validated`, in 366 active manifests and 39 ingredient
  deltas, before it, also beside `signingCredential.expired` in six).
- Reasoned: C2PA 2.4 §15.8 and the §15 table at `4eb2c67`; `c2pa`
  `claim.rs` `verify_internal` at `6c92bc3`.
- Decided by Maurice: SPEC-039 as a draft.

## 2026-09-24 — SPEC-039 approved; tests seen red (step 135a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, volg c2patool bij vraag 1, SPEC-039 goedgekeurd".
- Produced: SPEC-039 approved with the answers and amendment 1; both
  c2patool versions' reports on `profile/expired.png` under
  `tests/Fixtures/c2patool/inside-validity/`;
  `tests/Unit/Cose/InsideValidityTest.php`; `notes/step-135-spec039.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: both versions on `profile/expired.png` (the code beside
  `signingCredential.expired`); `vendor/bin/pest --group=SPEC-039` (5
  failed, 1 guard passed); `composer check` (all else green, 487).
- Reasoned: nothing beyond the draft.
- Decided by Maurice: SPEC-039 approved; question 1: copy c2patool.

## 2026-09-24 — SPEC-039 implemented (step 135b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 135a; the implementation follows the
  tests.
- Produced: `src/Cose/ClaimSignatureCheck.php` (the code before
  `claimSignature.validated`); `src/Report/StatusCode.php` (one success
  case); the recorded surface; updated tests of SPEC-010, -011, -012, -013
  and -017 and two counts; SPEC-039 implemented with Traceability and
  amendment 2; amendments SPEC-010, SPEC-011, SPEC-012, SPEC-025;
  comparison, CHANGELOG, README; the note, `NOTES.md`, milestones.
- Measured: `vendor/bin/pest --group=SPEC-039` (6 passed); `composer
  check` (492 passed, exit 0); the corpus before and after with
  verdicts, failures, informational codes and ingredient deltas (1086
  runs, no difference).
- Reasoned: nothing new.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-039's six amendments confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, alle zes bevestigd, nog geen release".
- Produced: a confirmation line under SPEC-039 #1 and #2, SPEC-010 #6,
  SPEC-011 #4, SPEC-012 #8 and SPEC-025 #11; README (129 amendments,
  every one confirmed); the step-135 note and the milestones row.
- Measured: `composer check`.
- Decided by Maurice: the six amendments confirmed; no 0.3 release yet.

## 2026-09-24 — SPEC-040 drafted: assertion.outsideManifest (step 136)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "schrijf outsideManifest als draft".
- Produced: `specs/SPEC-040-assertion-outside-manifest.md` (draft, six
  criteria, two open questions); rows in `docs/milestones.md` and
  `NOTES.md`. No test or code; the variants stay in the scratchpad.
- Measured: three variants of `fixture-signed.png` (one claim entry
  rewritten, re-signed under a throwaway root, the COSE padded so the
  store keeps its length), judged by 0.27.22, 0.28.0 and this verifier.
- Reasoned: C2PA 2.4 §15.10.3.1 and the §15 table at `4eb2c67`; `c2pa`
  `claim.rs` `verify_internal`, the assertion loop, at `6c92bc3`;
  `Manifest::resolve()` and `checkReferences()` here.
- Decided by Maurice: SPEC-040 as a draft.

## 2026-09-24 — SPEC-040 approved; fixtures and tests seen red (step 137a)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, SPEC-040 goedgekeurd".
- Produced: SPEC-040 approved; `bin/make-spec040-variants.php`;
  `tests/Fixtures/outside-manifest/` and both c2patool versions' answers
  under `tests/Fixtures/c2patool/outside-manifest/`;
  `tests/Unit/Manifest/OutsideManifestTest.php`; `notes/step-137-spec040.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the script (both versions as in step 136);
  `vendor/bin/pest --group=SPEC-040` (3 failed, 3 guards passed);
  `composer check` (all else green, 495).
- Reasoned: nothing beyond the draft.
- Decided by Maurice: SPEC-040 approved.

## 2026-09-24 — SPEC-040 implemented (step 137b)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the same approval as step 137a; the implementation follows the
  tests.
- Produced: `src/Manifest/Manifest.php` (`checkReferences()`);
  `src/Report/StatusCode.php` (one case); the recorded surface; two
  counts; SPEC-040 implemented with Traceability; a SPEC-025 amendment;
  conformance, CHANGELOG, README; the note, `NOTES.md`, milestones.
- Measured: `vendor/bin/pest --group=SPEC-040` (6 passed); `composer
  check` (498 passed, exit 0); the corpus before and after (1095 runs,
  only the one variant moved).
- Reasoned: nothing new.
- Decided by Maurice: none in this step.

## 2026-09-24 — SPEC-040's amendment confirmed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bevestigd, nog geen release".
- Produced: a confirmation line under the SPEC-025 amendment for
  SPEC-040; README (130 amendments, every one confirmed); the step-137
  note and the milestones row.
- Measured: `composer check`.
- Decided by Maurice: the amendment confirmed; no 0.3 release yet.

## 2026-09-24 — The check before the release; 0.2.1 (step 138)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "Controleer nog goed of er niets is dat nog mee zou moeten in
  0.3", then "ja, doe 1 t/m 3, liever 0.2.1 als dat logisch ook is".
- Produced: `CHANGELOG.md` (the Unreleased section rewritten for 0.2.1:
  introduction, Fixed, Changed, Added; the stale SPEC-035 line gone);
  `docs/comparison.md` (its opening brought up to date);
  `notes/step-138-pre-release-check.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: spec statuses, open amendments and pull requests;
  `composer check` (498); `php bin/fuzz.php 20260925 60` over the corpora
  and the fixture folders of SPEC-033 to SPEC-040 (9,021 runs, 0 faults,
  41 surviving `Valid` all `Valid` in both c2patool versions); the status
  codes and surface at `v0.2.0` against now (46 → 60 codes, 112 → 126
  symbols; the 13 and 114 given in conversation were wrong).
- Reasoned: the README's versioning rule and the 0.2.0 entry's reading of
  it; 0.2.1 breaks nothing that worked.
- Decided by Maurice: the three text fixes; the release to be 0.2.1.

## 2026-09-24 — CI: Node 24 actions, and the runner pinned
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: Maurice pasted the run's annotations: Node.js 20 deprecated for
  `actions/checkout@v4` and `actions/cache@v4`, and `ubuntu-latest`
  moving to Ubuntu 26 from 2026-10-19.
- Produced: `.github/workflows/ci.yml`: `actions/checkout@v7` and
  `actions/cache@v6` (both `node24`), and both jobs on `ubuntu-24.04`
  instead of `ubuntu-latest`, with the reason in a comment.
- Measured: the latest releases and their `action.yml` runtimes through
  the GitHub API (checkout v7.0.1, cache v6.1.0, both `using: node24`);
  the CI run on the commit, with its annotations.
- Reasoned: the major versions' notes (checkout v6: credentials in a
  separate file; v7: fork checkouts blocked for `pull_request_target` and
  `workflow_run`, which this workflow does not use; cache v6: ESM, inputs
  unchanged).
- Decided by Maurice: none; the runner pin is proposed in this commit and
  is one line to revert.

## 2026-09-24 — Prepare 0.2.1
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, 0.2.1, tag maar en zet de correctie in #4".
- Produced: `CHANGELOG.md` (the Unreleased section becomes `0.2.1 —
  2026-09-24`); `README.md` (the current tag, and what changes coming
  from 0.2.0).
- Measured: `composer check` before the commit; CI on the commit before
  the tag.
- Decided by Maurice: release 0.2.1, tag it; a correction on issue #4.

## 2026-09-24 — v0.2.1 verified after the push
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: the check after tagging, as for 0.2.0 (step 124), and the
  correction on issue #4.
- Produced: the annotated tag `v0.2.1` on `b40b0fa`; a comment on issue
  #4 correcting "it will ship with 0.3" to 0.2.1; this entry and the rows
  below.
- Measured: CI green on `b40b0fa` before tagging. GitHub's zipball of the
  tag holds 298 files, equal to `git archive v0.2.1` and to
  `bin/package-check.php` (3.2 MB). Packagist lists `v0.2.1`.
  `composer require provemark/c2pa-verifier:^0.2` in an empty project
  installs v0.2.1, and its `vendor/bin/c2pa-verify` gives `Valid` on
  `fixture-signed.jpg`, with `claimSignature.insideValidity` first among
  the successes.
- Decided by Maurice: tag 0.2.1; the correction on #4.

## 2026-09-24 — An issue in WordPress/ai: credentials for sub-sizes
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: where to post about the library; a draft for core Trac #65952,
  turned into an issue for WordPress/ai (Maurice has no WordPress.org
  login), shortened and put in his style; then "plaats het issue maar in
  WordPress/ai".
- Produced: https://github.com/WordPress/ai/issues/1058, "C2PA: new
  Content Credentials for generated sub-sizes", in the fields of the
  repository's feature-request form. Nothing in this repository changes
  beyond this entry.
- Measured: the ticket's full text (read in a browser; nothing after
  comment 6); no existing WordPress/ai issue on sub-sizes; adamsilverstein
  active in WordPress/ai; no reply yet to Maurice's comment on #954.
- Reasoned: C2PA 2.4 §18.16.12.4 (a claim generator adding an ingredient
  shall validate it and record the results), read at `4eb2c67`.
- Decided by Maurice: the text and posting it.

## 2026-09-24 — Issues after 0.2.1: #11 annotated, #2 and #10 closed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "kunnen al wat issues gesloten worden nav v0.2.1?", then "ja,
  zet de regel onder #11 en sluit #2 en #10".
- Produced: a comment on #11 (shipped in 0.2.1); #2 and #10 closed as not
  planned, each with a comment giving the reason and what would reopen
  it. Nothing in this repository changes beyond this entry.
- Measured: the open issues against the conformance rows 0.2.1 changed;
  none of them was touched by it.
- Decided by Maurice: the comment on #11; closing #2 (the general
  `digitalSourceType` case, which no oracle enforces) and #10 (`iat`, a
  *may* no writer or oracle uses).

## 2026-09-24 — Step 61's finding reported to richardwooding/c2pa
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: suggestions for where else to post; "ja, schrijf een concept
  voor de bugmelding", then "plaats de bugmelding maar bij
  richardwooding/c2pa".
- Produced: https://github.com/richardwooding/c2pa/issues/72, "Data hash
  mismatch on a file with an update manifest (§15.12.1.1 exclusion
  adjustment)". Nothing in this repository changes beyond this entry.
- Measured: their `main` equals v0.22.0 (`3ad7258`); the Go verifier at
  that commit, built in a container from `tools/go-oracle/`, still gives
  `assertion.dataHash.mismatch` and binding `failed` on
  `c2pa-rs/update_manifest.jpg`; c2patool 0.27.22 and 0.28.0 give
  `assertion.dataHash.match`; our copy of the file is c2pa-rs's
  `sdk/tests/fixtures/update_manifest.jpg` (same git blob); the two-way
  hash is step 61's.
- Reasoned: their `hashbinding.go` `verifyDataHash()` uses the recorded
  exclusions without the §15.12.1.1 adjustment; C2PA 2.4 §15.12.1.1 read
  at `4eb2c67`.
- Decided by Maurice: the text and posting it.

## 2026-09-24 — An article on provemark.github.io
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: an outline for an article on the site; then "ja, artikel, zin
  over Claude erin, EXIF-verhaal"; then "Zet het artikel op de site. Op
  CAI wil ik het pas laten zetten als het goed is".
- Produced: https://provemark.github.io/articles/measuring-a-verifier/
  ("How do you know a C2PA verifier is right?", 872 words), listed first
  under Writing on the home page and in `sitemap.xml`; commit `eabb603` in
  `provemark/provemark.github.io`. The home page already had a card for
  this library (added 2026-09-23), so it was left as it was. The article
  says it was built with Claude Code and points to this log. Nothing in
  this repository changes beyond this entry.
- Measured: the Pages build of `eabb603` (built); the live article (HTTP
  200), its link on the home page and its sitemap entry. WordPress's PHP
  support looked up (7.4 minimum since 7.0, 8.3 recommended). Every figure
  in the article taken from `CHANGELOG.md`, `SECURITY.md` and the step
  notes (257 files, 864 runs, 111 obligations, 11 gaps).
- Decided by Maurice: an article rather than an announcement, the
  sentence about Claude Code, the EXIF story; publish now; no request to
  the CAI community-resources page until it is right.

## 2026-09-24 — A proposal to Pixelfed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: that the library deserves more attention; a draft for Pixelfed,
  put in Maurice's style; then "plaats het issue maar bij Pixelfed".
- Produced: https://github.com/pixelfed/pixelfed/issues/7453,
  "[Enhancement]: Detect AI-generated images from their C2PA Content
  Credentials on upload", in the fields of their enhancement form.
  Nothing in this repository changes beyond this entry.
- Measured: Pixelfed requires PHP ^8.3; it optimises uploads
  (`jpegoptim --strip-exif`, `optipng -strip all`, intervention/image);
  issue #5911 (an AI label) closed as a duplicate, with a request to hide
  AI content; dansup and shleeable answer issues this month. On the
  corpus: `writers/openai-20260826-c2pa_2x.png` is Valid with `c2pa.created`
  and `trainedAlgorithmicMedia`; Amazon Titan carries the marking but is
  Invalid (an old certificate); the Google Pixel file is
  `computationalCapture`, so it was left out of the text, as was Firefly
  (not in the corpus).
- Decided by Maurice: the text and posting it.

## 2026-09-25 — The open gaps, counted
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: whether the outreach posts had replies (none); what to do now;
  "ja, doe eerst die telling" (count which open conformance gaps real
  files reach); then "ja, maak de note en commit".
- Produced: `notes/step-140-gaps-counted.md`, a row in `NOTES.md`.
  No specification, test or code changed.
- Measured: a fresh clone of `contentauth/c2pa-rs` (`ada3e4a`,
  `sdk/tests/fixtures`) and `encypherai/c2pa-conformance-suite`
  (`e2feae1`); a byte search per gap marker over those fixtures and
  `tests/Fixtures/{c2pa-rs,public-testfiles,writers}`; `bin/c2pa-verify`
  on every file and `c2patool` 0.27.22 on every file in a readable
  format. #6 and #7 occur once each, #1, #5 and #8 never; every verdict
  difference is already documented; the refusals are formats.
- Reasoned: none of the open issues changes a verdict on a measured
  file; files from current writers are the stronger next measurement.
- Decided by Maurice: to measure before choosing an issue, and to record
  it as a note.

## 2026-09-25 — Files from current writers
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ik wil die meting doen op bestanden van actuele makers, kan je
  die bestanden vinden?"; "er is ook c2patool 0.28"; then "ja, doe dat
  maar" (record it, correct the comparison, name Bing as a spec
  candidate).
- Produced: `notes/step-141-current-writers.md`; two lines of
  `docs/comparison.md` (the EKU row corrected, a row for the first
  APP11 piece's Z); a row in `NOTES.md`. No specification, test or code
  changed. The measured files stayed outside the repository.
- Measured: newest uploads of 23 Wikimedia Commons categories fetched
  through the MediaWiki API, kept when holding a C2PA store (79 found,
  78 measured); `bin/c2pa-verify`, `c2patool` 0.27.22 and 0.28.0 on
  each. 56 agree in all three; Bing ×9 refused here on Z = 0; Trufo-issued
  OpenAI signers ×6 `Invalid` in 0.28.0 only; Firefly ×7 the documented
  timestamp-authority divergence. Leaf EKUs read with `openssl x509`;
  `c2pa-rs`'s `jpeg_io.rs` read at `ada3e4a`.
- Reasoned: no wrong `Valid` on any current writer's file; the Bing
  refusal is narrow and worth a spec after reading ISO/IEC 19566-5.
- Decided by Maurice: to measure current writers, to include c2patool
  0.28.0, and to record this as a note with the comparison corrected.

## 2026-09-25 — SPEC-041 drafted: a first APP11 piece with Z = 0
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, zoek uit wat de norm over Z zegt"; then "ja, schrijf de
  draft maar".
- Produced: `specs/SPEC-041-jpeg-first-piece-sequence.md` (draft); rows
  for steps 140 and 141 and SPEC-041 in `docs/milestones.md` (140 and
  141 had been left out there); a row in `NOTES.md`. No test or code
  changed.
- Measured: eleven variants of `fixture-signed.jpg` and
  `public-testfiles/adobe-20220124-C.jpg` with only their Z fields
  rewritten, through `c2patool` 0.27.22 and 0.28.0 and this verifier;
  the Bing file's `claimSignature.validated` in both versions; the
  Microsoft leaf's EKU and validity with `openssl x509`; the Commons
  licence of the Bing files (public domain) through the MediaWiki API.
- Reasoned: from source, `c2pa-rs` `jpeg_io.rs` (`ada3e4a`),
  `thorfdbg/libjpeg` `boxes/box.cpp` and `io/decoderstream.cpp`
  (`702114c`), `TrustNXT/c2pa-ts` `src/asset/JPEG.ts`,
  `richardwooding/c2pa` `c2pa.go`; ISO/IEC 18477-3 not found free, and
  19566-5:2023's public sample shows Annex D is informative.
- Decided by Maurice: to draft the spec; its open questions await him.

## 2026-09-25 — SPEC-041 approved
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, smal, spec goedgekeurd, en push maar".
- Produced: SPEC-041 status `approved`, its open questions marked
  answered; the milestones row updated.
- Measured: `php bin/spec-check.php`.
- Decided by Maurice: SPEC-041 approved; open question 1 answered
  narrow (only a first Z = 0 is accepted); push.

## 2026-09-25 — SPEC-041, the tests seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, akkoord, bouw maar" (step 142a: the fixture, the
  variants, the tests red).
- Produced: `tests/Fixtures/writers/microsoft-20260609-bing-fast-heartbeat.jpg`
  and its README row; `bin/make-spec041-variants.php`;
  `tests/Fixtures/first-piece-z/` (four variants, README);
  `tests/Fixtures/c2patool/first-piece-z/` and
  `c2patool/writers/microsoft-20260609-bing-fast-heartbeat.json`;
  `tests/Unit/Container/FirstPieceSequenceTest.php`;
  `notes/step-142-spec041.md`; a row in `NOTES.md`.
- Measured: the Bing file's sha1 against the MediaWiki API; the script
  run twice (same bytes); `vendor/bin/pest --group=SPEC-041`: 3 failed,
  2 passed; `composer check`: 500 passed, only those 3 failing.
- Reasoned: AC3 is red because the first piece is refused before the
  second is reached — the right file refused for the wrong reason.
- Decided by Maurice: go-ahead for step 142a.

## 2026-09-25 — SPEC-041 built
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, akkoord, bouw maar" (step 142b); then, when AC1 stayed red
  on a second cause, "ja, akkoord met het amendement en SPEC-042".
- Produced: `src/Container/JpegManifestStoreExtractor.php` (a first
  Z = 0 accepted); SPEC-041 amendment 1, Traceability, status
  `implemented`; AC1 of `FirstPieceSequenceTest.php` narrowed;
  `docs/comparison.md` (the Bing row, a row for the signature URI);
  `notes/step-142-spec041.md` part b; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-041` (5 passed); `composer
  check` (exit 0, 503 passed); 122 JPEG fixtures through
  `bin/c2pa-verify` with and without the change, state and sorted codes
  compared: two files moved. The Bing file's signature URI form read
  from its bytes, and counted over the nine Bing files and the corpus.
- Reasoned: the signature URI is JUMBF resolution, a second concept, so
  it gets its own spec.
- Decided by Maurice: amendment 1 to SPEC-041 (confirmed); SPEC-042 as
  the next draft.

## 2026-09-25 — The Bing signature URI, by design
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, push maar en begin aan SPEC-042"; then, after the
  findings, "Maar is Bing nu gewoon niet fout, waarom moeten wij
  aanpassen?"; then "ja, doe dat maar" (record it as a difference by
  design).
- Produced: `notes/step-143-bing-uri-by-design.md`; `docs/comparison.md`
  (the SPEC-042 row replaced by a by-design row); SPEC-041 amendment 2;
  the comment in `FirstPieceSequenceTest.php`; rows in `NOTES.md` and
  `docs/milestones.md`. Pushed `ecba8f8` and `24069c1` (CI green).
- Measured: the Bing file's URIs from `c2patool --detailed`; its
  `assertion.boxesHash.match` in both `c2patool` versions.
- Reasoned: C2PA 1.0–2.4 read from `c2pa-org/specifications` at
  `4eb2c67` (§8.4.2.1, §10.2.2, §15.7, and the examples); `c2pa-rs`
  `labels.rs` and `claim.rs` at `ada3e4a`.
- Decided by Maurice: Bing's URI is not adapted to; SPEC-042 is not
  written; SPEC-041 amendment 2 confirmed.

## 2026-09-25 — ADR-0005: when to be stricter than c2patool
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, push maar, maar wat is je eerlijke advies, moeten we
  c2patool hierin toch volgen of niet?"; then "ja, doe punt 1 en 2 maar"
  (write the rule down; move the Bing row from by-design to deferred).
- Produced: `docs/adr/ADR-0005-when-to-be-stricter-than-c2patool.md`;
  `docs/comparison.md` (introduction, the Bing URI row moved);
  SPEC-041 amendment 3; the comment in `FirstPieceSequenceTest.php`;
  `notes/step-144-adr-0005.md`; rows in `NOTES.md` and
  `docs/milestones.md`. Pushed `b7c5d05`.
- Measured: `composer check`; the by-design rows counted (38).
- Reasoned: the existing by-design differences each prevent a wrong
  `Valid` or unchecked trust; the Bing URI does not. The advice given in
  step 143 was revised, and the note says so.
- Decided by Maurice: ADR-0005 accepted; the Bing URI deferred, not
  declined; SPEC-041 amendment 3 confirmed.

## 2026-09-25 — The differences by design, reviewed
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid de toets van de 38 regels voor"; then "ja, doe het
  zoals je voorstelt".
- Produced: `notes/step-145-by-design-review.md` (the sorting and the
  decisions); `docs/comparison.md` (three *why* cells completed, row 12's
  argument, row 10's pointer, five rows moved to the gaps); an addendum
  to ADR-0005; rows in `NOTES.md` and `docs/milestones.md`. No code or
  test changed.
- Measured: `composer check`; the rows counted before (38) and after (33).
- Reasoned: each row's protection from the row itself and the spec or
  note it names; row 26's protection is reasoned, not measured.
- Decided by Maurice: the four proposals of the review (keep A with its
  protection named; B and row 20 to the gaps, no second ground in
  ADR-0005; keep row 12; the ADR-0005 addendum for row 10).

## 2026-09-25 — Current writers under the official trust lists
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "wat is je advies over de box-hash?"; then "ja, doe die meting
  maar" (the 78 files under the official C2PA trust lists first).
- Produced: `notes/step-146-official-trust-lists.md`; the TSA row of
  `docs/comparison.md` (the `c2pa-rs` source line and the protection);
  rows in `NOTES.md` and `docs/milestones.md`. No code or test changed.
- Measured: the official lists from `c2pa-org/conformance-public`
  (`5a94626`) as legacy and as split settings; 78 files through
  `bin/c2pa-verify`, `c2patool` 0.27.22 and 0.28.0 with each; Firefly
  again with DigiCert Trusted Root G4 as a `"tsa"` anchor (7 `Valid`);
  the claim versions and TSA names of the Firefly and Bing files.
- Reasoned: `c2pa-rs` `claim.rs` at `ada3e4a` turns TSA trust off for
  claim v1; ADR-0004's rule stays under ADR-0005.
- Decided by Maurice: to measure under the official lists before
  deciding on box hashes.

## 2026-09-25 — A recipe for trust settings
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, push maar en bereid dat instellingenbestand voor"; then
  "ja, met DigiCert G4, leg vast en push maar".
- Produced: `docs/trust-settings.md`; two changes in `README.md` (the
  pointer, the corrected TSA sentence); `notes/step-147-trust-settings-recipe.md`;
  rows in `NOTES.md` and `docs/milestones.md`. Pushed `15e2115`.
- Measured: DigiCert's root downloaded and fingerprinted; the 78 files
  through all three tools under the recipe (63 agree in all, every file
  with at least one `c2patool`); the snippet's output compared with the
  measured settings; `bin/package-check.php`; `composer check`.
- Reasoned: a bundled list would break the README's promise and go stale;
  two unmeasured claims were taken out of the draft before it was shown.
- Decided by Maurice: a recipe, not a bundled file; DigiCert Trusted
  Root G4 recommended as a TSA anchor.

## 2026-09-25 — CHANGELOG: an Unreleased section
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "moet er een nieuwe tag dan komen nu?"; advised no tag yet (one
  code change since 0.2.1, no verdict on a real file moved); then "ja,
  voeg die toe en push maar".
- Produced: `## Unreleased` in `CHANGELOG.md` (SPEC-041 under Fixed; the
  trust-settings recipe and ADR-0005 under Added; the README's TSA
  sentence under Changed).
- Measured: `git diff --stat v0.2.1..HEAD -- src` (one file);
  `composer check`.
- Decided by Maurice: no tag now; the Unreleased section; push.

## 2026-09-25 — Security review; SPEC-014 amendment 4
- Model: Claude Opus 5.5 (1M context), Claude Code CLI; five review
  subagents, each read-only on the repository, probes in a scratch
  directory.
- Asked: "Als je door de hele code loopt, zie je dan nog security
  issues?"; then "ja, bereid het amendement en de rode test voor"; then
  "ja ga verder, bevestigd".
- Produced: SPEC-014 amendment 4 and AC11; `bin/make-issuer-variants.php`;
  `tests/Fixtures/trust/issuer/` (five probes, settings, README);
  `tests/Fixtures/c2patool/issuer/`; `tests/Unit/Trust/IssuerConstraintsTest.php`;
  `ChainCheck::issuerFault()`, `Certificate::$pathLen`, the judged time
  passed from `Verifier`, `IngredientManifestCheck` and `TimestampCheck`;
  `notes/step-148-issuer-constraints.md`; CHANGELOG, NOTES and milestones
  rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (`Trusted` here, untrusted in
  both `c2patool` versions); the five probes through both versions; the
  tests red (6 failed, 1 passed), then green; `composer check` (510
  passed); 12,375 runs before and after (5 moved, all probes); the 78
  Commons files under the recipe (none moved).
- Reasoned: the review's other findings (four more wrong verdicts and
  eight crashes or DoS) are listed for the next steps; nothing about them
  is committed yet.
- Decided by Maurice: amendment 4 confirmed; no push until the security
  release.

## 2026-09-25 — Step 149: SPEC-021 amendment 6
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "Ga verder met step 149 (lek 2 uit de security-review)"; the
  amendment itself had been written and confirmed in the previous session,
  which could not finish the step.
- Produced: SPEC-021 amendment 6 and AC11 (renumbered from a second AC9;
  the rule unchanged), its Traceability row; two AC11 tests in
  `tests/Unit/Verifier/IngredientManifestCheckTest.php`;
  `IngredientManifestCheck::recordedInStore()` over the graph's reached
  manifests, `drop()` with the binding manifest; the call in `Verifier`;
  `notes/step-149-recorded-set-from-the-graph.md`; CHANGELOG, NOTES and
  milestones rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (`Valid` with the stray
  manifest, `Invalid` without); the tests red (one on a `TypeError`, then
  on the behaviour with the old call; one on the dropped fault), then
  green; `vendor/bin/pest --group=SPEC-021` (15 passed); `composer check`
  (512 passed); 18,850 runs before and after (50 moved, all the probe,
  all to `Invalid`).
- Reasoned: only failures of the binding manifest are guarded, not its
  informational lines, so `update_manifest.jpg` keeps `c2patool`'s report
  (confirmed by the unchanged sweep).
- Decided by Maurice: none in this session (amendment 6 was confirmed in
  the previous one).

## 2026-09-25 — Step 150: SPEC-022 amendment 6
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid lek 3 voor"; then "ja ga verder, bevestigd".
- Produced: SPEC-022 amendment 6, AC10 and its Traceability row;
  `bin/make-standard-binding-variants.php`; two unsigned probes in
  `tests/Fixtures/update-manifest/` with README rows; c2patool 0.27.22 and
  0.28.0 JSON for both in `tests/Fixtures/c2patool/update-manifest/`; the
  AC10 test in `tests/Unit/Verifier/UpdateManifestTest.php`;
  `Verifier::bindingOf()` and `hasOwnHardBinding()`, the adjustment only
  for an active update manifest; `notes/step-150-standard-manifest-binding.md`;
  CHANGELOG, NOTES and milestones rows. Committed locally, not pushed.
- Measured: the review's shape reproduced on the new probe (`Valid`
  here); both `c2patool` versions on both probes (`Invalid`,
  `assertion.dataHash.mismatch` on the parent's hash, also without any
  `c2um` in the store); AC10 red on both probes, then green;
  `vendor/bin/pest --group=SPEC-022` (10 passed); `composer check`
  (513 passed); 18,950 runs before and after (100 moved, all the two
  probes).
- Reasoned: the cover rule of SPEC-012 is what makes the unadjusted
  exclusion fail closed; a manifest with any hard-binding assertion,
  supported or not, never borrows.
- Decided by Maurice: option B (follow `c2pa-rs`'s reading under
  ADR-0005, not the literal §10.2.2); amendment 6 confirmed.

## 2026-09-25 — Step 151: SPEC-028 amendment 1
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid lek 4 voor"; then "ja ga verder, bevestigd".
- Produced: SPEC-028's first amendment, AC8 and its Traceability row;
  two relocated fragments from `bin/make-fragmented-variants.php` in
  `tests/Fixtures/bmff-fragmented/broken/` with a README paragraph;
  c2patool 0.27.22 and 0.28.0 answers in
  `tests/Fixtures/c2patool/bmff-fragmented/location-*.txt`; the AC8 test
  in `tests/Unit/Verifier/FragmentedVerifierTest.php`; the range check in
  `BmffHashCheck::checkFragment()`; `notes/step-151-merkle-location-range.md`;
  CHANGELOG, NOTES and milestones rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (`Trusted`); both `c2patool`
  versions on the genuine and the two broken sets, with the test anchors
  (`Trusted`; refused with `assertion.bmffHash.mismatch` twice); AC8 red
  (`Trusted` on both sets), then green; `vendor/bin/pest --group=SPEC-028`
  (8 passed); `composer check` (514 passed); 18,950 whole-file runs
  unchanged; 16,807 five-fragment sets before and after (2,520 → 120
  `Trusted`, the 120 being the orderings of the real five).
- Reasoned: a missing `count` reads as 0, so every fragment is refused
  rather than placed.
- Decided by Maurice: amendment 1 confirmed.

## 2026-09-25 — Step 152: SPEC-027 amendment 4
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid lek 5 voor"; then "ja ga verder, bevestigd".
- Produced: SPEC-027 amendment 4, AC8 and its Traceability row;
  `bin/make-bmff-tail-variants.php`; four files and a README in
  `tests/Fixtures/bmff-tail/`, `broken/seg_3-tail.m4s`; c2patool 0.27.22
  and 0.28.0 answers in `tests/Fixtures/c2patool/bmff-tail/` and
  `.../bmff-fragmented/seg_3-tail*.txt`; the AC8 test in
  `tests/Unit/Hash/BmffHashCheckTest.php`; `BmffHashCheck::withTail()`
  in `check()` and `checkFragment()`; `notes/step-152-bmff-tail.md`;
  CHANGELOG, NOTES and milestones rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (`Trusted`); both `c2patool`
  versions on 1-, 4-, 7- and 8-byte tails, on files each version signed
  with a tail (also after an excluded `free`), and on a fragment with a
  tail; the digest formula against `c2patool`'s written hash (the tail
  last with no marker matched, the alternatives did not); AC8 red, then
  green; `vendor/bin/pest --group=SPEC-027` and `--group=SPEC-028` (8
  each); `composer check` (515 passed); 19,150 runs before and after (150
  moved, the three new files); 16,807 fragment sets unchanged.
- Reasoned: refusing a tail was dropped because it would keep rejecting
  genuine files; the init segment's digest gets the tail too, since it
  is the same digest.
- Decided by Maurice: amendment 4 confirmed.

## 2026-09-25 — Step 153: SPEC-016 amendment 4, SPEC-030 amendment 3
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid het eerste crashpunt voor"; then "ja ga verder,
  bevestigd".
- Produced: SPEC-016 amendment 4 and AC11, SPEC-030 amendment 3 and
  AC11, their Traceability rows; `tests/Unit/Asn1/MissingElementTest.php`;
  `DerPatch::constructed()`; `Der::element()` and its use at seven reads
  in `SignedData`, `SignerInfo`, `TstInfo` and `OcspCheck`;
  `notes/step-153-missing-der-element.md`; CHANGELOG, NOTES and
  milestones rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (exit 255, PHP fatal error);
  a scratch mutation probe, then the test (51 escapes at seven places,
  none on a removed last child); AC11 red, then green; SPEC-016, -017,
  -030 groups (70, 18, 11 passed); `composer check` (517 passed); 19,150
  runs unchanged; `php bin/fuzz.php 20260925 60` before and after (0
  faults, the same 34 suspects, all `Valid` in both `c2patool` versions).
- Reasoned: `DerPatch` builds the test's patches because a patch must
  not depend on the reader it exercises; the scratch probe used the
  reader and was not carried over.
- Decided by Maurice: both amendments confirmed.

## 2026-09-25 — Step 154: SPEC-016 amendment 5, SPEC-015 amendment 6
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid punt 1 voor"; then "ja ga verder, bevestigd".
- Produced: SPEC-016 amendment 5 (AC12) and SPEC-015 amendment 6 (AC11),
  their Traceability rows; `bin/make-integer-bound-variants.php`;
  `tests/Fixtures/integer-bound/` (three signed files, the public root,
  settings, README) and c2patool 0.27.22 and 0.28.0 JSON in
  `tests/Fixtures/c2patool/integer-bound/`; `tests/Unit/Asn1/IntegerBoundTest.php`;
  the limb conversion and `MAX_DECIMAL_OCTETS` in `Bytes`, the bound in
  `Der::integer()` and `Certificate`; a row in `docs/comparison.md`;
  `notes/step-154-integer-bound.md`; CHANGELOG, NOTES and milestones
  rows. Committed locally, not pushed.
- Measured: the review's probe reproduced (35.8 s); the quadratic cost
  (0.54 / 2.1 / 8.6 s at 2,000 / 4,000 / 8,000 octets); every INTEGER
  converted over the fixtures (150,540) and the 78 current-writer files
  (1,414), at most 20 octets; both `c2patool` versions on leaves with
  20- to 257-octet serials (all `Trusted`); the limb conversion against
  the old one (3,008 comparisons, no difference, about 60× faster); the
  tests red, then green; `composer check` (519 passed); 19,686 runs (51
  moved, all `serial-257.jpg`); the fuzzer (0 faults, the same 34
  suspects); the cost at the bound (1,000 certificates in 0.22 s).
- Reasoned: ADR-0005 puts the bound under *Where `c2patool` can do more*,
  since it protects resources, not a verdict.
- Decided by Maurice: the bound of 256 octets with the faster
  conversion (over 64 alone, or 1,024); both amendments confirmed.

## 2026-09-25 — Step 155: SPEC-043, hostile input
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "ja, bereid de CBOR-geheugenexplosie voor, alle dingen in de
  lijst mogen in 1 spec om wat meer tempo te maken, als dat kan"; then
  "ja ga verder, bevestigd".
- Produced: `specs/SPEC-043-hostile-input.md` (draft, then approved, then
  implemented); `bin/make-hostile-input-variants.php`;
  `tests/Fixtures/hostile/` (two one-byte variants, README) and the answers
  of c2patool 0.27.22 and 0.28.0 in `tests/Fixtures/c2patool/hostile/`;
  `tests/Unit/Verifier/HostileInputTest.php`; `Cbor\CborBudget` and its use
  in `CborDecoder`, `Manifest` and `ManifestStore`; bounds in
  `IsobmffManifestStoreExtractor`; `Manifest::mediaType()`;
  `Certificate::withoutWarnings()`; `Command::local()` and the seekable
  check; the SPEC-006 AC6 test given a wider total budget;
  `notes/step-155-hostile-input.md`; CHANGELOG, NOTES and milestones rows.
  Committed locally, not pushed.
- Measured: every review probe before and after, under a 128 MB limit; the
  CBOR item totals of 282,702 decodes over the fixtures and the 78
  current-writer files (at most 5,285 per file); the reduction of the
  fuzzer's OpenSSL case to one byte; both `c2patool` versions on the two
  new files; the tests red (6 of 6, and the three hidden parts run apart),
  then green; `composer check` (525 passed); 19,788 runs compared by key
  (one status list changed); the fuzzer (0 faults, the same 34 suspects).
- Reasoned: that `http://` would fetch, from `fopen()` and
  `allow_url_fopen`, not run so that no request left the machine;
  refusing a pipe rather than copying it, since a copy needs its own bound.
- Decided by Maurice: the six findings in one spec; SPEC-043 approved.
- Note on order: the tests were written while SPEC-043 was a draft, and
  `bin/spec-check.php` said so ("tests precede approval"). Nothing was
  committed before the approval.

## 2026-09-25 — Preparing the 0.2.2 security release (local)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: prepare the 0.2.2 security release, locally first.
- Produced: the Unreleased section of CHANGELOG.md as `0.2.2`, with the
  review's findings in a Security section of their own (wrong verdicts;
  crashes, hangs and corrupted reports); the 2026-09-25 review in
  SECURITY.md's findings. Committed locally, not pushed; nothing tagged.
- Measured: `composer check` (525 passed).
- Decided by Maurice: the release is prepared locally; nothing is
  published until he says so.

## 2026-09-25 — Release 0.2.2
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "push main en tag v0.2.2".
- Produced: the CHANGELOG heading dated; this entry; `main` pushed; the
  annotated tag `v0.2.2` on this commit, pushed after CI.
- Measured: `composer check`; the commit messages checked for attribution
  lines before the push; CI on the pushed commit.
- Decided by Maurice: push and tag 0.2.2.

## 2026-09-25 — Step 155c: the command's local-file check on Linux
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: (continuing "push main en tag v0.2.2") CI failed on the pushed
  release commit; the tag waits.
- Produced: `Command::local()` without `realpath()`, then (CI run
  36118261688 red the same way, `file_exists()` resolving like
  `realpath()`) without any existence check, leaving that to `fopen()`,
  and with a path over `PHP_MAXPATHLEN` treated as missing; the step-155
  note (155c) and SPEC-043's Traceability row for AC6.
- Measured: CI run 36117335050 red on PHP 8.3, 8.4 and 8.5, one test
  (SPEC-043 AC5: *No such file* where *cannot seek* was expected, since
  Linux's `/dev/stdin` resolves to `pipe:[…]`); after the fix, locally
  SPEC-043 and SPEC-019 green, a FIFO and four wrapper paths through the
  command; `composer check`.
- Decided by Maurice: none (the tag is his decision, on green CI).

## 2026-09-25 — Step 155c: AC5 on a FIFO (SPEC-043 amendment 1)
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "doe 2": change the test to a FIFO rather than measure on Linux.
- Produced: SPEC-043 amendment 1 and AC5's new Given; AC5's test with a
  `mkfifo` node and a writer process that is always stopped; the step-155
  note. Committed locally, then pushed.
- Measured: CI run 36119036051 red on AC5 as the two before (piped
  `/dev/stdin` refused as *No such file* on Linux); the FIFO test red
  with the seekable check disabled (exit 255), then green; `composer
  check`.
- Reasoned: why Linux PHP does not open `/dev/stdin` behind `file://` is
  not known; it was not measured.
- Decided by Maurice: option 2, the FIFO; the Linux message is recorded as
  a known limit.

## 2026-09-25 — 0.2.2 released; no advisory
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: whether a GitHub security advisory is needed for 0.2.2, since
  hardly anyone uses the library yet.
- Produced: this entry. The tag `v0.2.2` is on 4fe071c (CI green on PHP
  8.3, 8.4 and 8.5); Packagist lists it. Old local branches removed.
- Measured: Packagist, 5 downloads in total and 0 dependents; GitHub, 0
  stars; SECURITY.md promises no advisory or CVE.
- Decided by Maurice: no GitHub advisory for 0.2.2. The CHANGELOG's
  Security section, SECURITY.md's findings and the notes of steps 148 to
  155 are the disclosure. A draft is kept outside the repository in case
  a user turns up.

## 2026-09-25 — SPEC-044 drafted: certificate validity from DER
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: whether there are reactions to the library, how to draw attention
  to it, whether php-wasm (for a demo page on GitHub Pages) has OpenSSL,
  and then a draft spec for what that measurement found.
- Produced: `specs/SPEC-044-certificate-validity-from-der.md` (draft), a
  milestones row. No code.
- Measured: `@php-wasm/node` 3.1.55 (PHP 8.3.33, OpenSSL 1.1.1t) has
  `openssl` and `mbstring`, not `sodium`; `bin/c2pa-verify` over 107
  fixture runs, php-wasm against native PHP 8.5.8: 98 byte-identical, 6
  Ed25519 runs `algorithm.unsupported`, 3 Truepic runs with validity
  times one hour early; `openssl_x509_parse()`'s `validFrom_time_t` in
  php-wasm follows the host timezone (`TZ=` UTC, Europe/Amsterdam,
  America/New_York), while `gmmktime()`, `gmdate()` and `time()` do not
  (four timezones); `PHP_INT_SIZE` 8 in php-wasm; `bin/spec-check.php`
  OK. The harness lives outside the repository.
- Reasoned: the shift comes from `mktime()` under Emscripten in PHP's
  `ASN1_TIME` conversion; read, not traced.
- Decided by Maurice: none yet; the spec awaits approval.

## 2026-09-25 — SPEC-044 approved
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord, zet SPEC-044 op approved".
- Produced: SPEC-044's status and approval line; the milestones row.
- Measured: `bin/spec-check.php`.
- Decided by Maurice: SPEC-044 approved as drafted, with the ADR-0003
  amendment in its scope. Its three open questions stay open, to be
  measured in the test step.

## 2026-09-25 — SPEC-044 amendment 1 and the tests, seen red
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord, begin met de tests"; after the finding below,
  "akkoord, laat de fractie wegvallen"; and whether the fault is in PHP.
- Produced: `bin/make-spec044-variants.php`; six variants under
  `tests/Fixtures/validity/` and both `c2patool` versions' answers under
  `tests/Fixtures/c2patool/validity/`, with READMEs; SPEC-044 amendment 1
  (AC4 rewritten, AC6 added, open questions answered);
  `tests/Unit/Trust/CertificateValidityTest.php`; the milestones row.
- Measured: `php bin/make-spec044-variants.php <scratch> <c2patool-0.28.0>
  <c2patool-0.27.22>` (the verdicts in the fixture README);
  `bin/c2pa-verify` on the variants: `expired-fraction` is `Trusted` here
  and `Invalid` with `signingCredential.expired` in both `c2patool`
  versions; `openssl_x509_parse()` on PHP 8.5.8 reads notAfter
  `20250101000000.5Z` as 2500-12-31 and `.123Z` as -1; OpenSSL 3.6
  refuses a UTCTime without seconds; `vendor/bin/pest --group=SPEC-044`:
  AC1 and AC6 red, AC2, AC3 and AC4 green.
- Reasoned: from PHP's source (`php_openssl_asn1_time_to_time_t()` in
  `ext/openssl/openssl_backend_common.c`, branch PHP-8.5): it reads the
  fields at fixed places counted back from the end of the string, so a
  fraction shifts every field; it converts with `mktime()` and corrects
  by `tm_gmtoff`, which is where php-wasm's host timezone can leak in.
  Read, not traced. php/php-src#21545 (open) reports another wrong
  `validTo_time_t`, for far-future dates.
- Decided by Maurice: amendment 1; the fraction is dropped, not refused.

## 2026-09-25 — Step 156: SPEC-044 implemented
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord, bouw eerst de oplossing"; before that, whether the
  fault is only in php-wasm, whether to report it to PHP, and whether
  `php_openssl_asn1_time_to_time_t` is a PHP function.
- Produced: `Certificate::validity()` in `src/Trust/Certificate.php`;
  ADR-0003 amendment 1; two rows in `docs/comparison.md`; SPEC-044
  `implemented` with Traceability; `notes/step-156-certificate-validity.md`;
  NOTES, CHANGELOG (Unreleased), milestones; the Deptrac comment; Pint and
  PHPStan fixes in the step's test and script.
- Measured: `vendor/bin/pest --group=SPEC-044`, 5 passed; AC2 compares
  73 certificates; `composer check`, exit 0, 530 tests; the 107-run
  php-wasm comparison under `TZ=UTC`, `Europe/Amsterdam` and
  `America/New_York`, 101 identical each (the six others Ed25519); the
  six validity variants in php-wasm, same verdicts as native; OpenSSL
  1.1.1t in php-wasm reads the `no-seconds` certificate, and the verifier
  refuses it; the fraction misread on php-wasm too (2500-12-31).
- Reasoned: the fraction fault is in PHP's C code, not in OpenSSL, which
  passes the time string through intact; read from the source, not traced.
- Decided by Maurice: build the fix first; the reports to PHP and to
  php-wasm wait until after that.

## 2026-09-25 — Step 156b: AC2 on Linux's OpenSSL
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord, push naar main".
- Produced: the four SPEC-044 commits pushed; AC2's reference narrowed to
  certificates whose times are DER and are read without a warning;
  SPEC-044's Traceability says so.
- Measured: CI run 36132220588 red on PHP 8.3, 8.4 and 8.5, AC2 only:
  Ubuntu 24.04's OpenSSL reads `validity/no-seconds.leaf.pem`, PHP warns
  "Unable to parse time string", and `Certificate` refuses it (SPEC-043
  AC4), as AC4 requires; in php-wasm (OpenSSL 1.1.1t) PHP reads it without
  a warning and `Der::time()` refuses it. Locally AC2 still compares 73
  certificates; `composer check`, exit 0, 530 tests.
- Decided by Maurice: the push.

## 2026-09-25 — 0.2.3 prepared; no advisory
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: "akkoord, maak release 0.2.3, geen advisory".
- Produced: the Unreleased changelog section becomes 0.2.3, a security
  release; README's current tag (it still said `v0.2.1`) becomes
  `v0.2.3`; SECURITY.md records the ninth wrong verdict.
- Measured: `composer check` before the commit; CI on the commit before
  the tag.
- Decided by Maurice: release 0.2.3; no GitHub advisory, as for 0.2.2.

## 2026-09-25 — A browser demo, and a link to it
- Model: Claude Opus 5.5 (1M context), Claude Code CLI
- Asked: a demo page on GitHub Pages; whether php-wasm has OpenSSL; then
  "kan je de vindbaarheid iets vergroten van die pagina".
- Produced: this README's link to <https://provemark.github.io/demo/>.
  The demo itself lives in the site repository (`provemark.github.io`,
  commits 5a08385 and 61e1787): php-wasm 3.1.55 (GPL-2.0-or-later, notices
  in `demo/NOTICES.md`) running this library's `v0.2.3` sources, unchanged.
- Measured: in Chrome 152 (Europe/Amsterdam), 106 of 113 fixture runs
  byte-identical to native PHP 8.5.8, apart from timestamps within 15
  minutes of the run; the other seven are the six Ed25519 runs (no
  `sodium`) and `validity/no-seconds` (same verdict and code, another
  explanation). The live page gave the expected verdict for every sample
  and trust choice. Safari and Firefox (the asyncify build) not tested.
- Decided by Maurice: publish in the site repository; the Google Pixel
  photo instead of the OpenAI file, with a third trust choice for Google's
  Pixel CAs; link the demo for findability.

## 2026-09-27 — A review from the plugin's side, recorded
- Model: Claude Opus 5.5, Claude Code CLI (three read-only review agents
  and a check of their main proofs)
- Asked: review the verifier as seriously as the WordPress plugin that
  bundles it was reviewed; then "leg de bevindingen eerst vast in NOTES.md
  van de verifier".
- Produced: `notes/step-157-review-from-the-plugin.md` and its row in
  `NOTES.md`. Nothing in `src/` changed.
- Measured: with probe scripts outside the repository against the public
  API: the redaction bypass (`Valid`), a TSA certificate as signer under
  legacy anchors (`Trusted`), a 4 MB JSON assertion (fatal at 256M), 3,000
  references to one 8 MB assertion (62.8 s), 14 million CBOR chunks
  (48.6 s), an empty `bfdb` (`ValueError`); 349 fixtures on PHP 8.3.33 and
  8.5.8 identical. Re-run by hand: the redaction bypass, the TSA case, the
  JSON fatal, the `ValueError`, 300 references (6.1 s).
- Reasoned: the v1 AI-label removal, the lower chain, OCSP and ESSCertID
  findings. Not measured: `c2patool` on the probes, PHP 8.4.
- Decided by Maurice: record the findings first. Not pushed (the
  repository is public; SECURITY.md).

## 2026-09-27 — Only a manifest the graph reaches may redact (step 158)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Er staan nieuwe dingen in de notes … Kan je daar naar kijken en
  aan beginnen?"; after the explanation of step 158, "akkoord, en A voor
  finding 2".
- Produced: `src/Manifest/ManifestStore.php` (`redacting()`),
  `bin/make-redaction-scope-variants.php`, `tests/Fixtures/redaction-scope/`
  (two PNGs and a README), `tests/Fixtures/c2patool/redaction-scope/` (four
  oracle reports), SPEC-035 AC9 and amendment 5, AC9 in
  `tests/Unit/Manifest/RedactionTest.php`,
  `notes/step-158-redaction-scope.md`, rows in `NOTES.md` and `CHANGELOG.md`.
- Measured: `c2patool` 0.27.22 and 0.28.0 on both variants with
  `--settings tests/Fixtures/trust/full.settings.json` (`Invalid`,
  `assertion.missing`); step 157's probe without `alg` (`Error: unknown
  algorithm` in both); `vendor/bin/pest --group=SPEC-035` (1 failed, then
  10 passed); `composer check` (531 passed); 20,094 runs over 394 fixtures
  and 51 settings files before and after (only the new fixture moved).
- Reasoned: from `c2pa` `store.rs` (`get_claim_referenced_manifests_impl()`,
  read at `main`) that c2pa-rs collects redactions only from the claims it
  walks; that a separate "never the active manifest" rule would prevent
  nothing (ADR-0005).
- Decided by Maurice: go ahead with step 158; finding 2 option A (refuse a
  signer whose only EKU is timeStamping under legacy anchors, and document
  it as a deliberate difference). Not pushed (SECURITY.md).

## 2026-09-27 — Under the legacy anchors a TSA certificate signs nothing (step 159)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendment 5 bevestigd".
- Produced: `src/Trust/ChainCheck.php` (`timeStampingSigner()`),
  `bin/make-tsa-signer-variants.php`, `tests/Fixtures/tsa-signer/` (two
  re-signed PNGs, their leaf certificates, the throw-away root, three
  settings files, a README), `tests/Fixtures/c2patool/tsa-signer/` (twelve
  oracle reports), SPEC-031 AC9 and amendment 3, AC9 in
  `tests/Unit/Trust/TrustAnchorsTest.php`, a row in `docs/comparison.md`,
  `notes/step-159-tsa-signer.md`, rows in `NOTES.md` and `CHANGELOG.md`;
  SPEC-035 amendment 5 marked confirmed.
- Measured: both `c2patool` versions on both leaves under the three
  settings files (table in the note); `vendor/bin/pest --group=SPEC-031`
  (1 failed, then 9 passed); a first build that also caught Time Stamping
  beside another EKU failed SPEC-015 AC2 and AC10 on `eku-mixed` and was
  narrowed; `composer check` (532 passed); 21,384 runs before and after
  (one moved).
- Reasoned: that the TSA's own chain must keep the legacy anchors, so the
  rule lives in `check()` and not in `checkCertificates()`.
- Decided by Maurice: confirmed SPEC-035 amendment 5; go ahead with step
  159 (option A, chosen earlier). Not pushed (SECURITY.md).

## 2026-09-27 — SPEC-045 drafted (step 160)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord" to drafting one spec for findings 3–6 of step 157.
- Produced: `specs/SPEC-045-hostile-input-second-round.md` (draft), a row
  in `NOTES.md`. No code, no tests.
- Measured: the review's probes rerun (`p1_json.php 1|3|4` at
  `memory_limit=256M`, `p11_hash_repeat.php 1 300|1000 8`,
  `p7_cose_chunks.php`, `p4_cbor_chunks.php`, `p2_bfdb.php`); both
  `c2patool` versions on the probes with `full.settings.json`; the JSON
  content boxes of 524 fixture files (a scratch scan).
- Reasoned: from `c2pa` `claim.rs` (`verify_internal`) that c2pa-rs hashes
  each assertion once; the four-minute estimate; the 18 MB peak at 256 KiB
  (scaled, not run).
- Decided by Maurice: go ahead with the draft. Not pushed (SECURITY.md).

## 2026-09-27 — SPEC-045 built (step 161)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, 256 KiB, SPEC-045 goedgekeurd, amendment 3 bevestigd".
- Produced: `src/Manifest/Manifest.php` (`MAX_JSON_BYTES`, `charge()`, the
  `bfdb` length check), `src/Hash/HashedUriCheck.php` (the digest per box
  and algorithm), `src/Cbor/CborDecoder.php` (`chunks()` charges the
  budget), `bin/make-hostile-input-2-variants.php`,
  `tests/Fixtures/hostile-2/` (three PNGs and a README),
  `tests/Unit/Verifier/HostileInputSecondRoundTest.php`, SPEC-045 approved,
  amendments 1 and 2, Traceability, status implemented;
  `notes/step-161-spec045.md`, rows in `NOTES.md` and `CHANGELOG.md`;
  SPEC-031 amendment 3 marked confirmed.
- Measured: `vendor/bin/pest --group=SPEC-045` (4 failed, then 4 passed);
  the AC3 failure in the whole suite and its cause (the memory check);
  `p7_cose_chunks.php 2|14` with and without the decoder change;
  `composer check` (536 passed); 21,546 runs before and after (only the
  new fixtures moved); `php bin/fuzz.php 20260925 60` (0 faults, 34
  suspects).
- Reasoned: none beyond SPEC-045's own.
- Decided by Maurice: SPEC-045 approved; JSON limit 256 KiB; SPEC-031
  amendment 3 confirmed. Not pushed (SECURITY.md).

## 2026-09-27 — The check before 0.2.4, and the release texts (step 162)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendments 1 en 2 bevestigd, bereid 0.2.4 voor".
- Produced: `notes/step-162-pre-release-check.md`, rows 157–162 and
  SPEC-045 in `docs/milestones.md`, the README's count of wrong verdicts,
  a paragraph in `docs/trust-settings.md`, a row in `NOTES.md`; SPEC-045
  amendments 1 and 2 marked confirmed; `CHANGELOG.md` (0.2.4),
  `README.md` (current tag), `SECURITY.md` (findings of 2026-09-27).
- Measured: `composer spec-check`, `composer check` (536 passed);
  `php bin/fuzz.php 20260927 60` over 176 files (10,161 runs, 0 faults, 45
  `Valid`), both `c2patool` versions on the 45 (all `Valid`);
  `php bin/package-check.php` (336 files); `php bin/api-check.php` (126
  symbols); the surface and `StatusCode` diffed against `v0.2.3` (empty).
- Reasoned: 0.2.4 rather than 0.3.0, by step 138's rule.
- Decided by Maurice: SPEC-045 amendments 1 and 2 confirmed; prepare
  0.2.4. Push, tag and Packagist wait for his permission.

## 2026-09-27 — 0.2.4 released (step 163)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "A, push en release 0.2.4".
- Produced: `main` pushed (steps 157–162), the annotated tag `v0.2.4` on
  `7740353`, rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `gh repo view` (public); CI run 36302993316 green on 8.3, 8.4
  and 8.5; the GitHub zip of `v0.2.4` and `git archive v0.2.4`, 337 files
  each, identical lists; `bin/package-check.php` 337; Packagist's
  `p2/provemark/c2pa-verifier.json` lists `v0.2.4`; a fresh
  `composer require provemark/c2pa-verifier:^0.2` installs v0.2.4, and
  its CLI gives `Invalid` (exit 1) on the redaction fixture.
- Decided by Maurice: option A, publish the texts about `c2patool`'s
  behaviour for the Time-Stamping signer as they are; push and release.

## 2026-09-27 — The lower chain findings, measured (step 164)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je de laatste notes oppakken die vanuit de wp verifier
  plugin zijn gekomen? Er zijn belangrijke fixes nodig"; after the
  proposal to measure first, "akkoord".
- Produced: `bin/make-chain-constraint-variants.php`,
  `tests/Fixtures/chain-constraints/` (eleven re-signed PNGs, the public
  certificates, the settings), `tests/Fixtures/c2patool/chain-constraints/`,
  `notes/step-164-chain-constraints-measured.md`, rows in `NOTES.md` and
  `docs/milestones.md`. Nothing in `src/`.
- Measured: `openssl verify` on every leaf (with and without
  `-policy_check`); both `c2patool` versions and this verifier on every
  file (table in the note).
- Reasoned: from `c2pa` `sdk/src/crypto/cose/sign1.rs`
  (`cert_chain_from_sign1`) where c2pa-rs looks for the chain; the reach
  of the swap.
- Decided by Maurice: measure first. Not pushed (SECURITY.md).

## 2026-09-27 — SPEC-046 and SPEC-047 drafted (step 165)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, A geen melding bij Adobe".
- Produced: `specs/SPEC-046-chain-constraints.md` and
  `specs/SPEC-047-x5chain-placement.md` (drafts), a row in `NOTES.md`. No
  code, no tests.
- Measured: nothing new; the drafts rest on step 164's measurements.
- Reasoned: from `c2pa` `certificate_trust/openssl.rs` (`X509_STRICT`,
  `PARTIAL_CHAIN`, no policy check) and `certificate_profile.rs` (the
  leaf's handled extensions), read at `main`. The C2PA 2.2 HTML was
  fetched for the chain's placement and came back truncated (SPEC-047 open
  question 1).
- Decided by Maurice: option A for the unprotected `"x5chain"` in v2
  claims; no report to Adobe. Not pushed (SECURITY.md).

## 2026-09-27 — SPEC-046 built (step 166)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-046 en SPEC-047 goedgekeurd".
- Produced: `src/Trust/CertificateExtensions.php`,
  `src/Trust/NameConstraints.php`, `src/Trust/Certificate.php` (`$x509`),
  `src/Trust/ChainCheck.php` (`pathFault()`),
  `src/Trust/CertificateProfileCheck.php` (rule 9), the `nc-dns` variant in
  `bin/make-chain-constraint-variants.php` (all step 164 files rebuilt),
  `tests/Unit/Trust/ChainConstraintsTest.php`, SPEC-046 and SPEC-047
  approved, SPEC-046 implemented with Traceability, a row in
  `docs/comparison.md`, `notes/step-166-spec046.md`, rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: both `c2patool` versions and `openssl verify` on the rebuilt
  files (unchanged answers, `nc-dns` `Trusted`); `vendor/bin/pest
  --group=SPEC-046` (4 failed, then 6 passed); `composer check` (542
  passed); 22,605 runs before and after (only the step 164 files moved).
- Reasoned: the RDN comparison rules of RFC 5280 §7.1 as implemented; the
  e-mail matching of §4.2.1.10.
- Decided by Maurice: SPEC-046 and SPEC-047 approved. Not pushed.

## 2026-09-27 — SPEC-047 built (step 167)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-046 en SPEC-047 goedgekeurd" (continued).
- Produced: `src/Cose/CoseSign1.php` (`findChain()`, `ofManifest()`), its
  callers in `src/Verifier/Verifier.php`, `src/Trust/ChainCheck.php`,
  `src/Trust/CertificateProfileCheck.php` and
  `src/Timestamp/TimestampCheck.php`; `tests/Unit/Cose/X5chainPlacementTest.php`;
  SPEC-047 implemented with amendment 1 and Traceability; SPEC-008
  amendment 3; a row in `docs/comparison.md`; `notes/step-167-spec047.md`,
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-047` (3 failed, then 5 passed;
  AC4 first compared with the wrong oracle); `composer check` (547 passed);
  22,605 runs before and after (only the five probes moved); the statuses
  of `x5chain-text-swapped.png` after the change.
- Reasoned: none beyond the spec's own.
- Decided by Maurice: SPEC-047 approved with option A. Not pushed.

## 2026-09-27 — The algorithms of intermediates, measured (step 168)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendment 1 bevestigd, maar is nu alles opgelost?"; after
  the list of what is still open, "akkoord, doe eerst de meting".
- Produced: two variants in `bin/make-chain-constraint-variants.php` and
  its own Sig_structure; all `tests/Fixtures/chain-constraints/` files and
  their answers rebuilt; `notes/step-168-intermediate-algorithms.md`, rows
  in `NOTES.md` and `docs/milestones.md`; SPEC-047 amendment 1 marked
  confirmed.
- Measured: `openssl verify` (OpenSSL 3.6.3), both `c2patool` versions and
  this verifier on the two new files (all `Trusted`); `composer check`
  (547 passed) on the rebuilt files.
- Reasoned: the case for refusing SHA-1 in the path (chosen-prefix
  collisions), not demonstrated.
- Decided by Maurice: SPEC-047 amendment 1 confirmed; measure first. Not
  pushed.

## 2026-09-27 — SPEC-048 drafted (step 169)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SHA-1 en MD5 weigeren, stel SPEC-048 op".
- Produced: `specs/SPEC-048-weak-hashes-in-the-path.md` (draft), a row in
  `NOTES.md`. No code, no tests.
- Measured: nothing new; the draft rests on step 168.
- Reasoned: that SPEC-015 accepts any `rsassaPss` leaf, whatever its hash
  (read in `CertificateProfileCheck::SIGNATURE_ALGORITHMS`); the RFC 4055
  default.
- Decided by Maurice: refuse SHA-1 and MD5 in the path; RSA-1024 as the
  oracles. Not pushed.

## 2026-09-27 — SPEC-048 built (step 170)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-048 goedgekeurd".
- Produced: `src/Trust/CertificateExtensions.php` (`$signatureOid`,
  `$pssHashOid`, `weakHash()`), `src/Trust/ChainCheck.php` (`pathFault()`),
  `src/Trust/CertificateProfileCheck.php` (rule 4 for PSS), three variants
  and two-intermediate chains in `bin/make-chain-constraint-variants.php`,
  `tests/Unit/Trust/WeakHashTest.php`, SPEC-048 approved, amendment 1,
  Traceability, implemented; a row in `docs/comparison.md`;
  `notes/step-170-spec048.md`, rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `openssl verify`, both `c2patool` versions and this verifier on
  the new probes; `vendor/bin/pest --group=SPEC-048` (3 failed, then 5
  passed); `composer check` (552 passed); 22,880 runs before and after.
- Reasoned: the RFC 4055 default; the case against SHA-1 (not
  reproduced).
- Decided by Maurice: SPEC-048 approved. Not pushed.

## 2026-09-27 — The check before 0.2.5, and the release texts (step 171)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendment 1 bevestigd, bereid 0.2.5 voor".
- Produced: `notes/step-171-pre-release-check.md`; `CHANGELOG.md` (0.2.5),
  `SECURITY.md` (the chain findings), `README.md` (current tag, fifteen
  cases); rows in `NOTES.md` and `docs/milestones.md`; SPEC-048 amendment 1
  marked confirmed.
- Measured: `composer spec-check`, `composer check` (552 passed);
  `php bin/fuzz.php 20260927 60` over 193 files (11,181 runs, 0 faults, 46
  `Valid`), both `c2patool` versions on the 46 (all `Valid`);
  `php bin/package-check.php` (348 files); `php bin/api-check.php`; the
  surface and `StatusCode` diffed against `v0.2.4` (empty).
- Reasoned: 0.2.5 rather than 0.3.0, by step 138's rule.
- Decided by Maurice: SPEC-048 amendment 1 confirmed; prepare 0.2.5. Push,
  tag and Packagist wait for his permission.

## 2026-09-27 — 0.2.5 released (step 172)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en release 0.2.5".
- Produced: `main` pushed (steps 164–171), the annotated tag `v0.2.5` on
  `0e1da23`, rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `gh repo view` (public); CI run 36322668888 green on 8.3, 8.4
  and 8.5; the GitHub zip of `v0.2.5` and `git archive v0.2.5`, 349 files
  each, identical lists; `bin/package-check.php` 349; Packagist lists
  `v0.2.5`; a fresh `composer require provemark/c2pa-verifier:^0.2`
  installs v0.2.5 and calls `nc-outside.png` `Valid`.
- Decided by Maurice: push and release.

## 2026-09-28 — A real writer's claim with trailing bytes (step 173)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: in a session on `provemark/content-credentials`, whether the
  verifier needed changes after the refused c2pa-node 0.9.8 bump; then
  "bereid de test voor".
- Produced: `tests/Fixtures/cbor/claim-trailing-bytes-c2pa-rs-0.91.0.png`
  and its section in `tests/Fixtures/cbor/README.md`; one test in
  `tests/Unit/Verifier/VerifierTest.php` (SPEC-013 AC7); the SPEC-013
  Traceability row; `notes/step-173-real-trailing-claim.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: `bin/c2pa-verify` on the file (`Invalid`, `claim.cbor.invalid`,
  exit 1); `vendor/bin/pest --filter="trailing bytes is claim"` with the
  trailing-bytes check in `CborDecoder::decode()` disabled (1 failed, and
  the verdict would have been `Valid`) and restored (1 passed);
  `composer check`. The file's origin and the other readers' verdicts were
  measured in the sister repository's session the same day.
- Decided by Maurice: add the test; not to report anything upstream.

## 2026-09-28 — c2pa-rs 0.91.1 measured; SPEC-049 drafted (step 174)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat is de volgende stap", then "akkoord" to measuring c2pa-rs
  0.91.1's read-side fixes against this verifier, then "ja ga door" to
  recording the measurement and drafting a spec.
- Produced: `notes/step-174-engine-0.91.1-measured.md`;
  `specs/SPEC-049-rsa-public-exponent.md` (draft); rows in `NOTES.md` and
  `docs/milestones.md`, where step 173's row now says done. Probe scripts
  and throw-away certificates kept outside the repository.
- Measured: the three pull requests read through `gh` (#2712, #2686,
  #2688) and their merge dates against the build of `c2patool` 0.28.0
  (c2pa 0.91.0, before all three); a throw-away P-256 root with RSA leaves
  at e = 65537, 3 and 1, the last signed without a key, judged by
  `bin/c2pa-verify` and `c2patool` 0.27.22 and 0.28.0 (all `Trusted`); an
  e = 1 intermediate (`signingCredential.trusted` passed, the file
  `Invalid` for a missing AuthorityKeyIdentifier in the probe);
  `openssl_pkey_get_details()` on each certificate; C2PA 2.4 §13.2.1 and
  §14.5.1.1 from spec.c2pa.org. Reasoned: point 2 from
  `Verifier::check()` and `IngredientManifestCheck::drop()`, point 3 from
  SPEC-030's scope.
- Decided by Maurice: measure first (step 174), then draft the spec.

## 2026-09-28 — SPEC-049 decided and approved (step 174, continued)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "B, en eerst de nette meting van de intermediate"; then
  "akkoord, SPEC-049 approved"; then "akkoord, amendment 1 bevestigd";
  then "ja, commit de spec-wijzigingen".
- Produced: `specs/SPEC-049-rsa-public-exponent.md` — open question 1
  decided (B, leaf and path), scope item 4 and AC6 added, status
  `approved`, amendment 1 (AC1's input: a leaf whose only fault is
  `e = 1`, no signature made without a key) proposed and confirmed; the
  SPEC-049 row in `docs/milestones.md`.
- Measured: `php bin/spec-check.php` (49 specs, OK). Not done: the clean
  measurement of a forged intermediate chain, and the tests and code of
  SPEC-049. The assistant stopped before building the test certificates;
  no tests or code in `src/` changed.
- Decided by Maurice: option B; SPEC-049 approved; amendment 1 confirmed.

## 2026-09-28 — SPEC-049 built (step 175)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik kan die certificaten niet zelf maken"; then to check
  c2pa-rs's own tests, to add amendment 2 and later amendment 3, each
  confirmed ("akkoord, amendment 2 bevestigd", "akkoord, amendment 3
  bevestigd").
- Produced: `src/Trust/RsaExponent.php`; `Certificate::$rsaExponent`; the
  exponent rule in `CertificateProfileCheck::keyFaults()` and
  `ChainCheck::pathFault()`; `tests/Unit/Trust/RsaExponentTest.php`
  (16 tests); SPEC-049 amendments 2 and 3, Traceability, status
  `implemented`; a row in `docs/comparison.md`;
  `notes/step-175-spec049.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: PR #2712's files through `gh` (one source file, a test on the
  function alone, no certificates); `openssl_pkey_get_details()` on the
  PS256 leaf of `matrix/ps256.jpg` (no RSA details for `id-RSASSA-PSS`);
  a count of leaf key types over the corpus (45 `id-RSASSA-PSS`, 7
  `rsaEncryption`); `vendor/bin/pest --group=SPEC-049` before (14 failed,
  2 passed) and after (16 passed); `composer check` (exit 0, 569
  passed); a before/after sweep of 23,352 runs from a worktree at HEAD
  against the working tree (no line differs).
- Decided by Maurice: amendments 2 and 3.

## 2026-09-28 — The check before 0.2.6 (step 176)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe de controle vóór de release".
- Produced: the 0.2.6 section of `CHANGELOG.md`; SECURITY.md's sixteenth
  case and its count; the README's tag, count of wrong verdicts and fuzz
  count; `notes/step-176-pre-release-check.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `composer spec-check` (49 implemented); a search for
  unconfirmed amendments (none); `composer check` (exit 0, 569 passed);
  `php bin/fuzz.php 20260928 60` over 188 files (10,818 runs, 0 faults,
  50 `Valid`), both `c2patool` versions on the 50 (all `Valid`);
  `php bin/package-check.php`; `php bin/api-check.php`; the surface and
  `StatusCode` diffed against `v0.2.5` (empty).
- Reasoned: 0.2.6 rather than 0.3.0, by step 138's rule.
- Decided by Maurice: prepare 0.2.6. Push, tag and Packagist wait for his
  permission.

## 2026-09-28 — Stale texts found before 0.2.6 (step 176, continued)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Kijk eerst of er nog meer moet worden bijgewerkt".
- Produced: `docs/conformance.md` (`PRED-INGR-002` and `PRED-CRYP-009`
  corrected to what SPEC-035 amendment 5 and SPEC-047 do; `PRED-CRYP-003`
  and `-007` extended with SPEC-046 to SPEC-049; the header's history);
  the fuzzing line in `README.md` and `docs/comparison.md`, which carried
  step 50's total of 70 870 unchanged through three later fuzz runs, now
  the 0.2.6 run; the step 176 note.
- Measured: a search of tracked files for stale counts, versions and spec
  references; `git log -S"70 870"` (unchanged since step 50);
  `composer check`; `composer spec-check`.
- Decided by Maurice: none.

## 2026-09-28 — 0.2.6 released (step 177)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push en release 0.2.6".
- Produced: `main` pushed (steps 174–176, five commits), the annotated tag
  `v0.2.6` on `32ab4eb`, rows in `docs/milestones.md` and `NOTES.md`.
- Measured: `gh repo view` (public); CI run 36396514160 green on 8.3, 8.4
  and 8.5; the GitHub zip of `v0.2.6` and `git archive v0.2.6`, 355 files
  each, identical lists; `bin/package-check.php` 355; Packagist lists
  `v0.2.6` on `32ab4eb`; a fresh `composer require
  provemark/c2pa-verifier:^0.2` installs v0.2.6, ships `RsaExponent` and
  calls `matrix/ps256.jpg` `Trusted` under `trust/full.settings.json`.
- Decided by Maurice: push and release.

## 2026-09-28 — A fixture with AI origin in a parent ingredient (step 178)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked (in the WordPress plugin's session): "maak het testbestand", for
  the plugin's SPEC-027.
- Produced: `bin/make-ai-history-variants.php`;
  `tests/Fixtures/ai-history/` (`parent-chain.png`, `.bin`, the
  throw-away root, `both-roots.settings.json`, README); c2patool's JSON in
  `tests/Fixtures/c2patool/ai-history/`;
  `tests/Unit/Verifier/AiHistoryTest.php`; the step 178 note and its row
  in `NOTES.md`.
- Measured: c2patool 0.27.22 and this verifier give `Trusted` with the
  settings and `Valid` without, with the ingredient delta
  `signingCredential.untrusted`. The recorded ingredient results are
  empty; only the delta names the unknown signer. The keys were deleted
  at the end of the run. `composer check`: 571 passed. The two new tests
  passed at once: they pin existing behaviour on a new file.
- Reasoned: that the active manifest keeping `c2pa.created` next to a
  `parentOf` ingredient is fine for this purpose, as in step 60.
- Decided by Maurice: that the fixture is made here.

## 2026-09-30 — SPEC-050 drafted: a short read is not the end of the file (step 179)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked (in the WordPress plugin's session, after measuring the plugin
  next to WP Offload Media): "begin met punt 2, de verifier"; "akkoord,
  schrijf SPEC-050 als draft".
- Produced: `specs/SPEC-050-short-reads.md` (draft) and its row in
  `NOTES.md`.
- Measured (in the plugin's environment, `v0.2.6` bundled): through the
  AWS SDK's S3 stream wrapper opened as seekable, two `Valid` JPEGs came
  out `Invalid` with `general.error` "unexpected end of file … wanted
  63992 bytes, got 16364"; a loop over the same stream read all 96,939
  bytes with 11 short reads; a `php://temp` copy gave `Valid`.
  `php bin/spec-check.php`: OK, 50 specs.
- Reasoned: the table of read sites, from `src/` at `0cf13e4`; that a
  short read cannot yield a wrong `Valid`.
- Decided by Maurice: to start with the verifier, and the spec as a draft.

## 2026-09-30 — SPEC-050 built: a short read is not the end of the file (step 180)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf de tests"; "akkoord, bouw de oplossing".
- Produced: SPEC-050 approved, then implemented with its Traceability;
  `src/Container/Read.php`; `StreamReader`, `FormatDetector` and
  `BmffHashCheck` read through it; `tests/Support/ShortReadStream.php`;
  `tests/Unit/Verifier/ShortReadTest.php`; the step 180 note and its row
  in `NOTES.md`.
- Measured: before the change the SPEC-050 group gave 11 failed, 1 passed
  (`vendor/bin/pest --group=SPEC-050`); after, 12 passed. `composer
  check`: exit 0, 583 passed. A corpus run of 557 media fixtures × 57
  settings (none and 56 files), 31,749 runs, identical before and after,
  nothing thrown.
- Reasoned: that no short read can yield a wrong `Valid`.
- Decided by Maurice: the spec's approval and building it.

## 2026-09-30 — The check before 0.2.7 (step 181)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push de verifier en breng 0.2.7 uit".
- Produced: `notes/step-181-pre-release-check.md`; CHANGELOG 0.2.7; the
  README's tag and fuzzing line; the fuzzing line in `docs/comparison.md`;
  rows in `docs/milestones.md` (SPEC-050, 181) and `NOTES.md`.
- Measured: `php bin/fuzz.php 20260930 60` over 189 files: 10,878 runs,
  0 faults, 42 `Valid`, all 42 `Valid` in `c2patool` 0.27.22; the same
  seed with `v0.2.6`'s code (own autoloader, checked) gives the same 42.
  A first attempt at that comparison was void: a symlinked `vendor/`
  loaded the new `src/`, and it is not counted. `bin/api-check.php` and
  `bin/package-check.php` clean.
- Reasoned: 0.2.7 is a patch (no contract change).
- Decided by Maurice: push and release 0.2.7.

## 2026-09-30 — Record the release of 0.2.7 (step 182)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push de verifier en breng 0.2.7 uit".
- Produced: `main` pushed (steps 179–181); the annotated tag `v0.2.7` on
  `b533f9a`, pushed; rows in `docs/milestones.md` and `NOTES.md`. No
  GitHub release object, as for the earlier tags.
- Measured: CI run 36673429520 green on `b533f9a` (PHP 8.3, 8.4, 8.5);
  the GitHub archive of `v0.2.7` holds 361 files, equal to `git archive`
  and `bin/package-check.php`; Packagist lists `v0.2.7`; a fresh
  `composer require provemark/c2pa-verifier:^0.2` installs v0.2.7, ships
  `src/Container/Read.php` and calls `fixture-signed.jpg` `Valid`.
- Decided by Maurice: push and release.

## 2026-09-30 — Text assets as a placeholder (step 183)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: whether text can ever be verified this way and whether anyone is
  working on it; then "Schrijf een korte notitie als plaatshouder".
- Produced: `notes/step-183-text-assets.md`; rows in `NOTES.md` and
  `docs/milestones.md` (text added to the `later` row).
- Measured: nothing run against files. Looked up with `gh`: `c2pa-rs`
  #2494 merged 2026-09-10 behind `unstable_plain_text`, #2377 and #2505
  in `docs/experimental-features.md`, #2729 open; read C2PA 2.4 §A.7–A.9,
  Unicode L2/26-042 and `encypherai/c2pa-text`. / Reasoned: no oracle
  until the handlers are in a default `c2patool` build.
- Decided by Maurice: a placeholder note only; nothing built.

## 2026-09-30 — Draft SPEC-051 (step 184)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: whether the verifier still needs work (upstream changes, spec
  changes, bugs); then "akkoord, beide adviezen volgen, schrijf SPEC-051".
- Produced: `specs/SPEC-051-merkle-hash-algorithm.md` (draft); rows in
  `NOTES.md` and `docs/milestones.md`. Two read-only subagents did an
  upstream survey and a code review; their findings not built here are
  queued as next steps (BMFF exclusion limit, ingredient hash algorithm,
  `c2pa-rs` #2702 location order, re-measure on `c2patool` 0.28.1).
- Measured: a scratch script replacing the merkle map's `sha256` in
  `tests/Fixtures/bmff-fragmented/init.mp4` by `fooooo` makes
  `Verifier::verify()` throw `ValueError` (hash_init); `sha256` put back
  does not throw. The three `sha256` offsets (636, 682, 1316) and `merkle`
  at 643 found with a `strpos` loop. `php bin/spec-check.php`: 51 specs.
  / Reasoned: `crc32b` would be accepted; read `c2pa-rs` main
  `hash_utils.rs` (only sha256/384/512) and `bmff_hash.rs` (map alg first).
- Decided by Maurice: a second guard in the digest (yes); the ingredient
  hash algorithm as a separate step (yes).

## 2026-09-30 — SPEC-051 built (step 185)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-051 goedgekeurd, schrijf de tests", then
  "akkoord, bouw de implementatie".
- Produced: `tests/Unit/Hash/MerkleHashAlgorithmTest.php`;
  `src/Hash/BmffHashCheck.php` (`ALGORITHMS`, the map check in
  `merkleMapOf()`, the guard in `digest()`, two callers catching it);
  SPEC-051 to `implemented` with Traceability; `notes/step-185-spec051.md`;
  CHANGELOG `Unreleased`; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-051` 7 failed / 1 passed before,
  8 passed after; `composer check` exit 0, 591 passed; `php bin/api-check.php`
  surface matches; a scratch script over 836 runs (418 fixtures, two
  settings) plus the fragmented set, before (`git stash`) and after,
  identical once today's timestamps were masked (the unmasked diff was the
  clock, shown by two runs of the same code).
- Decided by Maurice: approved SPEC-051; build it.

## 2026-09-30 — Draft SPEC-052 (step 186)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe stap 1b", then "akkoord, advies volgen, schrijf SPEC-052".
- Produced: `specs/SPEC-052-ingredient-hash-algorithm.md` (draft); rows
  in `NOTES.md` and `docs/milestones.md`.
- Measured: nothing run against files. / Reasoned: read
  `IngredientManifestCheck::hash()` and `::claimSignature()` (both accept
  any `hash_algos()` name), `HashedUriCheck`/`DataHashCheck` (the three,
  §13.1), `c2pa-rs` main `hash_utils.rs` (empty hash for an unknown
  name); chose `c2pa-rs/CACA.jpg` and `redactions/redacted-with-action.png`
  as the fixtures' bases.
- Decided by Maurice: a local constant per class; sharing one list is a
  later tidy-up.

## 2026-09-30 — SPEC-052 fixtures, amendment 1 and build (steps 187–188)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-052 goedgekeurd, schrijf de tests"; after the
  oracle contradicted AC3, "akkoord, optie A, schrijf het amendement";
  then "akkoord, amendement bevestigd, bouw de implementatie".
- Produced: `bin/make-spec052-variants.php`; `tests/Fixtures/spec052/`
  (four variants, throw-away root and settings);
  `tests/Fixtures/c2patool/spec052/` (four answers);
  `tests/Unit/Verifier/IngredientHashAlgorithmTest.php`;
  `src/Verifier/IngredientManifestCheck.php`; SPEC-052 amendment 1,
  status `implemented`, Traceability; `notes/step-187-spec052-oracle.md`,
  `notes/step-188-spec052.md`; `docs/comparison.md` (one row),
  `SECURITY.md` (one case), CHANGELOG `Unreleased`; rows in `NOTES.md`
  and `docs/milestones.md`.
- Measured: the variant script twice with fresh keys, `c2patool` 0.27.22
  the same both times; this verifier at `2e36eca`: `Trusted` on the three
  JPEG variants where `c2patool` says `Invalid`; SPEC-052 tests 8 red
  (after the amendment) → 8 green; `composer check` exit 0;
  `bin/api-check.php` surface matches; corpus 844 runs before and after,
  only the four new variants moved. / Reasoned: read `c2pa-rs` 0.90.22
  `store.rs` (`get_manifest_box_hashes` uses `claim.alg()`).
- Decided by Maurice: approved SPEC-052; option A (follow `c2pa-rs`);
  amendment 1 confirmed.
- Note: SPEC-052 stayed `draft` in the file after Maurice approved it
  until `bin/spec-check.php` flagged it in this step; corrected here.

## 2026-09-30 — Draft SPEC-053 (step 189)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe stap 2", then "akkoord, adviezen volgen, schrijf SPEC-053".
- Produced: `specs/SPEC-053-bmff-exclusion-limits.md` (draft); rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: a scratch script calling `BmffHashCheck::plan()` directly with
  N top-level `free` boxes and M matching exclusions (1 subset each):
  256×16 0.1 s, 512×32 0.8 s, 1024×32 3.0 s, 1024×64 6.2 s, 4096×1
  1.5 s, 4096×2 3.3 s, 4096×8 11.9 s (4096×100 aborted after two
  minutes); a scratch script over the 31 BMFF hash assertions in
  `tests/Fixtures/`: at most 8 exclusions, 2 subsets, 51 boxes.
  / Reasoned: the growth (boxes × boxes × exclusions) from reading
  `plan()` and `remaining()`; c2pa-rs's limits not read.
- Decided by Maurice: limits 64 / 64 / 4096; the linear `remaining()`
  only as a later step if the cost at the limits is too high.

## 2026-09-30 — SPEC-053 tests, amendment 1 and build (steps 190–191)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-053 goedgekeurd, schrijf de tests"; then
  "akkoord, amendement bevestigd, bouw de implementatie".
- Produced: `tests/Unit/Hash/BmffExclusionLimitsTest.php`;
  `src/Hash/BmffHashCheck.php` (three limits, `bound()`, `plan()`'s
  `$maxRanges`), `src/Hash/BmffLimitException.php`; SPEC-053 approved,
  amendment 1, `implemented`, Traceability; `notes/step-191-spec053.md`;
  CHANGELOG `Unreleased`, `SECURITY.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: SPEC-053 tests 4 failed / 3 passed before (AC3 11.4 s end to
  end), 7 passed after (AC3 0.02 s; AC4 0.74 s and 0.02 s); `composer
  check` exit 0, 606 passed; `bin/api-check.php` surface matches; corpus
  844 runs before and after, identical.
- Decided by Maurice: approved SPEC-053; amendment 1 confirmed.

## 2026-09-30 — Merkle location order measured (step 192)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe stap 3", then "akkoord, alleen vastleggen".
- Produced: `notes/step-192-merkle-order.md`; a paragraph in
  `docs/comparison.md`; a row in `NOTES.md`. No spec, no code.
- Measured: `init.mp4` + `seg_1…5.m4s` concatenated → `Invalid`
  (`general.error`, two C2PA uuid boxes); `seg_2` ↔ `seg_3` exchanged in a
  scratch directory → `Trusted` in `FragmentedVerifier` and in
  `c2patool` 0.27.22 (`fragment --fragments_glob "seg_*.m4s"`, `--settings
  full.settings.json`), as the unchanged set. / Reasoned: read the
  `c2pa-rs` #2702 diff (`gh pr diff`); `tfdt` inside the hashed leaf.
- Decided by Maurice: record only.

## 2026-09-30 — Fragments measured on c2patool 0.28.1 (step 193)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, download 0.28.1 en doe stap 4".
- Produced: `notes/step-193-fragments-on-0.28.1.md`; eight
  `tests/Fixtures/c2patool/bmff-fragmented/<case>--0.28.1.txt` and
  `swapped.txt`; `docs/comparison.md` (0.28.1 named); a row in `NOTES.md`.
  The tool itself is kept outside the repository.
- Measured: `gh release download v0.28.1 --repo contentauth/c2patool`
  (universal macOS zip, SHA-256 4766e8ec…0cbc3; `gh attestation verify`:
  404, none published); eight case directories run on 0.27.22 and 0.28.1
  with `--settings full.settings.json fragment --fragments_glob
  "seg_*.m4s"`, and through `FragmentedVerifier`: state and failure code
  equal in all eight.
- Decided by Maurice: download 0.28.1 and measure.

## 2026-09-30 — The check before 0.2.8 (step 194)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe de controle vóór 0.2.8".
- Produced: `notes/step-194-pre-release-check.md`; CHANGELOG (0.2.8),
  README (tag, count, fuzzing line), `docs/comparison.md`, `SECURITY.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `php bin/spec-check.php` (53 implemented); `php
  bin/api-check.php`, `php bin/package-check.php` (373 files); `git diff
  v0.2.7 -- tests/Fixtures/api/public-surface.txt
  src/Report/StatusCode.php` empty; `php bin/fuzz.php 20260930 60` over
  193 files: 11,118 runs, 0 faults, 47 Valid, all Valid in `c2patool`
  0.27.22 and 0.28.1; the same seed in a `v0.2.7` worktree: 48 Valid, the
  extra (`crc32b-reference.jpg#20260930-44-block`) Invalid in both
  `c2patool` versions and in the new code.
- Decided by Maurice: run the pre-release check.

## 2026-09-30 — Record the release of 0.2.8 (step 195)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en breng 0.2.8 uit".
- Produced: `main` pushed (steps 183–194); the annotated tag `v0.2.8` on
  `ec16da2`, pushed; rows in `docs/milestones.md` and `NOTES.md`. No
  GitHub release object, as for the earlier tags.
- Measured: CI run 36705773196 green on `ec16da2` (PHP 8.3, 8.4, 8.5);
  the GitHub archive of `v0.2.8` holds 374 files, equal to `git archive`
  and `bin/package-check.php`; Packagist lists `v0.2.8`; a fresh
  `composer require provemark/c2pa-verifier:^0.2` installs v0.2.8, ships
  `src/Hash/BmffLimitException.php` and calls
  `spec052/crc32b-reference.jpg` `Invalid`.
- Decided by Maurice: push and release.

## 2026-09-30 — Name constraints in the wild measured (step 196)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: what name-constraint forms are; then "ja, meet of de trust list
  naamconstraints gebruikt".
- Produced: `notes/step-196-name-constraints-in-the-wild.md`; a row in
  `NOTES.md`. No spec, no code.
- Measured: `C2PA-TRUST-LIST.pem` (30) and `C2PA-TSA-TRUST-LIST.pem` (22)
  from `c2pa-org/conformance-public` main (list files last changed at
  `70ec46e`, 2026-08-13), each through `openssl x509 -noout -text`: no
  Name Constraints; a byte search for `06 03 55 1D 1E` over 631 files in
  `tests/Fixtures/` (508 with a certificate): three hits, all own SPEC-046
  variants.
- Decided by Maurice: measure only.

## 2026-09-30 — SPEC-054 drafted: a requirements check older PHP can read (step 197)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: what can be done now so the verifier can be taken up by the
  WordPress AI plugin (WordPress/ai#1071); then "ja, stel de spec voor punt
  1 op".
- Produced: `specs/SPEC-054-requirements-check.md` (draft); rows in
  `NOTES.md` and `docs/milestones.md`. No code.
- Measured: 68 places with 8.1–8.3 syntax in `src/`
  (`grep -rn "readonly class\|^enum \|const string\|const array" src | wc -l`);
  the AI plugin's `composer.json` (`"php": ">=7.4"`, platform 7.4) and CI
  matrix (7.4 to 8.4), read with `gh api`; `Verifier` catches the
  `CoseException` a missing Ed25519 backend throws (`src/Verifier/Verifier.php`).
- Reasoned: that Composer refuses a `php ^8.3` package on a 7.4 platform,
  so such a host bundles files; that a returned closure avoids clashes
  between bundled copies.
- Decided by Maurice: to draft this spec; approval is his.

## 2026-09-30 — Approve SPEC-054
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-054 goed met beide voorstellen".
- Produced: SPEC-054 `approved`, its open questions answered in the spec
  and the tooling added to its scope; rows in `NOTES.md` and
  `docs/milestones.md` updated.
- Measured: nothing new.
- Decided by Maurice: approval; `requirements.php` is part of the public
  API; it is analysed by PHPStan at level max and formatted by Pint.

## 2026-09-30 — SPEC-054 amendment 1 and its tests, red (step 198)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf de tests"; then "maar het moet toch voor alles
  onder php 8.3 niet alleen voor 7.4"; then "akkoord met amendement 1,
  schrijf de tests".
- Produced: SPEC-054 amendment 1 (AC4, scope, CI and references cover
  7.4, 8.0, 8.1 and 8.2; the Problem section's syntax claim replaced by a
  measurement); `tests/Unit/RequirementsTest.php`;
  `tests/Support/requirements-probe.php` (PHP 7.4 syntax); the `older-php`
  CI job, required by `all green`; `notes/step-198-spec054-red.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: `php -l` over `src/` in `php:7.4-cli`, `8.0`, `8.1`, `8.2`:
  70, 70, 62 and 4 of 83 files fail to parse. `vendor/bin/pest
  --group=SPEC-054` on PHP 8.5.8 and 8.3.33: 14 failed. The probe with
  `--assert-unsupported` on 7.4–8.2: exit 2, "requirements.php is not
  there". PHPStan level max and Pint pass on the new files.
- Reasoned: that 7.4 is the right floor because WordPress trunk requires
  it (`$required_php_version = '7.4'`).
- Correction: the first wording of amendment 1 said 7.4 and 8.0 fail "on the
  enums" (a claim from reading); the measurement shows `readonly` classes
  and promoted properties. Fixed before this commit.
- Decided by Maurice: amendment 1.

## 2026-09-30 — SPEC-054 built, amendment 2 (step 199)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf requirements.php"; then "akkoord met amendement
  2, commit het".
- Produced: `requirements.php`; `requirements.php` in `PACKAGE_SHIPPED`
  and in PHPStan's paths; README "Before loading" and a "Public API"
  paragraph; one AC3 test (8.2 with sodium); SPEC-054 amendment 2,
  `implemented`, Traceability filled; `notes/step-199-spec054.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: Pest group SPEC-054 on 8.5.8 and 8.3.33, 14 of 15 green before
  the commit (AC7 packs HEAD); the probe with `--assert-unsupported` in
  Docker on 7.4.33, 8.0.30, 8.1.34, 8.2.34, each exit 0 with nothing
  declared; `composer check` clean apart from AC7 (620 passed); after the
  commit, SPEC-054 15 of 15 on 8.5 and 8.3, and `composer check` and
  `composer test:parallel` 621 passed.
- Reasoned: none beyond the spec.
- Not yet measured: the CI job `older-php`; it runs on the next push.
- Decided by Maurice: amendment 2 (`ed25519` only when `supported`).

## 2026-10-02 — The check before 0.2.9 (step 200)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "release 0.2.9 en pas ook de plekken aan waar deze wordt
  gebruikt".
- Produced: CHANGELOG 0.2.9 ("Added": SPEC-054); the README's current tag;
  `notes/step-200-pre-release-check.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `php bin/spec-check.php` (54 implemented); `composer check`
  (621 passed); `php bin/package-check.php` (379 files) and
  `php bin/api-check.php` (surface matches); `git diff v0.2.8 -- src/`
  empty; CI run 36749893798 on `984883a` green in all 8 jobs, the
  `older-php` job on 7.4, 8.0, 8.1 and 8.2 among them (step 199's open
  measurement).
- Reasoned: no fuzzing needed, since `src/` is unchanged since 0.2.8; a
  patch, since the API only grew.
- Decided by Maurice: release 0.2.9.

## 2026-10-02 — 0.2.9 released (step 201)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "release 0.2.9 en pas ook de plekken aan waar deze wordt
  gebruikt".
- Produced: push of `main` (steps 196–200); annotated tag `v0.2.9` on
  `6e880a9`, pushed; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: CI run 37001138783 on `6e880a9` green in all 8 jobs before the
  tag; the GitHub archive of `v0.2.9` holds 380 files, as `git archive` and
  `bin/package-check.php` do (step 200's note said 379: it counted before
  that note existed); Packagist lists `v0.2.9`; in an empty project
  `composer require provemark/c2pa-verifier:^0.2` installs v0.2.9, its
  `requirements.php` returns `supported => true` on PHP 8.5, and `verify()`
  gives `Invalid` for `spec052/crc32b-reference.jpg`.
- Decided by Maurice: release 0.2.9.

## 2026-10-04 — The conformance programme: not now (step 202)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat is die beslissing?"; then "ja, leg het vast als \"niet nu\"".
- Produced: `notes/step-202-conformance-programme.md`; a row in
  `NOTES.md`.
- Measured: none.
- Reasoned: that the legal-entity requirement decides the question
  before the network and product requirements do.
- Decided by Maurice: not now.

## 2026-10-05 — Seven more formats, surveyed (step 203)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Ik wil de verifier langzaam gaan uitbreiden met meer file
  formaten zoals wav en meer. … Kan je daarvoor een goed plan maken?";
  then "akkoord, begin met fase 0 en WAV als eerste".
- Produced: `notes/step-203-format-survey.md`; a row in `NOTES.md`; the
  "later" row in `docs/milestones.md`.
- Measured: the seven unsigned sister-library fixtures signed with
  `c2patool` 0.27.22 and 0.28.1 in a scratch directory (`c2patool <file>
  -m manifest.json -o <out> -f`), each read with both versions
  (`--settings`, `--detailed`): 28 × `Trusted`, `c2pa.hash.data` in all;
  store placement by hexdump; one flipped byte per format read with both
  versions; `bin/c2pa-verify` on a signed WAV (`Invalid`, `general.error`).
- Reasoned: that each format is a container reader on the existing data-hash
  check; the four families; that the WAV pad byte being hashed belongs in
  the WAV spec.
- Decided by Maurice: WAV first.

## 2026-10-05 — The signed WAV fixture, measured (step 204)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, ga door met stap 204".
- Produced: `tests/Fixtures/fixture-unsigned.wav`,
  `tests/Fixtures/fixture-signed.wav`,
  `tests/Fixtures/fixture-signed-wav.manifest.json`,
  `bin/make-wav-variants.php`, `tests/Fixtures/wav/` (21 variants and a
  README), `notes/step-204-wav-measured.md`; rows in `NOTES.md` and
  `tests/Fixtures/README.md`.
- Measured: the fixture signed with `c2patool` 0.27.22 and read with
  0.27.22 and 0.28.1, with and without `--settings`; the 21 variants read
  with both versions; WebP's `length-differs` and `lbox-differs` re-read
  with both versions; C2PA 2.4 §A.3.7 read from the published HTML;
  `composer check` (exit 0, 621 tests).
- Reasoned: that WAV can follow SPEC-003; that 0.28.1's new location
  check equals SPEC-012's rule; that the chunk's position is a decision
  for the spec.
- Decided by Maurice: none.

## 2026-10-05 — SPEC-055 drafted: WAV (step 205)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, volg het advies en ga door met stap 205" (the advice:
  extract a `C2PA` chunk that is not last and let the data hash judge).
- Produced: `specs/SPEC-055-wav.md` (draft); rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the fixture's store (13,463 bytes, SHA-256 and first eight
  bytes) with a probe; the chunk offsets and lengths of `lbox-differs`,
  `length-differs` and `two-c2pa`; `bin/c2pa-verify` on
  `webp/riff-not-webp.webp` today (`unknown`); `php bin/spec-check.php`.
- Reasoned: the seventeen criteria from SPEC-003 and step 204; the shared
  RIFF walk as a separate refactor step; the amendments the spec forces.
- Decided by Maurice: a `C2PA` that is not last is extracted (step 204's
  question, answered at the start of this step).

## 2026-10-05 — SPEC-055 approved; the RIFF walk shared (step 206)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, zet SPEC-055 op approved en ga door met stap 206".
- Produced: `src/Container/RiffManifestStoreExtractor.php`;
  `src/Container/WebpManifestStoreExtractor.php` reduced to a delegate;
  `tests/Unit/Container/StreamReaderTest.php` (SPEC-004 AC1's grep);
  SPEC-055 status `approved`; SPEC-004 amendment 2 (awaiting
  confirmation); SPEC-003 Traceability; `notes/step-206-riff-walk-shared.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `composer check` (one red test after the move, SPEC-004 AC1;
  then exit 0, 621 tests); a scratch corpus script over 606 fixtures × 2
  settings, twice before and once after the change: identical; the old
  and new class compared with `diff`.
- Reasoned: that the move should be its own step so that a changed
  verdict could have only one cause.
- Decided by Maurice: SPEC-055 approved.

## 2026-10-05 — SPEC-055's tests, red (step 207)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig amendement 2 en ga door met stap 207".
- Produced: `tests/Unit/Container/WavManifestStoreExtractorTest.php`,
  `tests/Unit/Verifier/WavTest.php`, `tests/Fixtures/c2patool/wav/` (four
  JSON recordings and a README); SPEC-055 Traceability placeholders;
  SPEC-004 amendment 2 marked confirmed; `notes/step-207-spec055-red.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `c2patool` 0.27.22 and 0.28.1 on the signed WAV, with and
  without `--settings tests/Fixtures/trust/full.settings.json`; this
  verifier's WebP report beside `c2patool`'s (same codes, other order);
  `vendor/bin/pest --group=SPEC-055` (37 failed); `vendor/bin/pest`
  (37 failed, 621 passed); PHPStan (22 errors, all from the missing
  class); `bin/spec-check.php` clean.
- Reasoned: that AC16 compares with the recordings itself rather than
  amending SPEC-013's drift-alarm list.
- Decided by Maurice: SPEC-004 amendment 2 confirmed.

## 2026-10-05 — SPEC-055 built: WAV (step 208)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, AC16 zoals het is, ga door met stap 208".
- Produced: `src/Container/WavManifestStoreExtractor.php`; changes to
  `src/Container/FormatDetector.php` and `src/Verifier/Verifier.php`;
  `tests/Unit/Container/ResourceBoundsTest.php` (the WAV bound); SPEC-055
  `implemented` with Traceability and amendment 1; SPEC-013 amendment 15;
  SPEC-024 amendment 2; README, `docs/comparison.md`, CHANGELOG,
  `tests/Fixtures/wav/README.md`; a correction in
  `notes/step-204-wav-measured.md`; `notes/step-208-spec055.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-055` (37 passed);
  `composer check` (exit 0, 658 tests); `bin/package-check.php` (388
  files); the scratch corpus script against step 206's baseline, raw (185
  files changed) and with the unknown-format message normalised (22, all
  WAV or `riff-not-webp.webp`); each WAV file's new verdict listed.
- Reasoned: the constructor parameter placed last for callers by
  position; the new by-design row in `docs/comparison.md`.
- Decided by Maurice: AC16 compares with the recordings itself (no
  SPEC-013 drift-alarm change).

## 2026-10-05 — The signed AVI and the two-RIFF file, measured (step 209)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig de drie amendementen en ga door met AVI";
  then, asked how to resolve the package ceiling, chose "Variant-scripts
  uitsluiten".
- Produced: `tests/Fixtures/fixture-unsigned.avi`,
  `tests/Fixtures/fixture-signed.avi`,
  `tests/Fixtures/fixture-signed-avi.manifest.json`,
  `bin/make-avi-variants.php`, `tests/Fixtures/avi/` (unsigned and signed
  two-RIFF files, 16 variants, README); SPEC-013, SPEC-024 and SPEC-055
  amendments marked confirmed; `.gitattributes` and SPEC-023 amendment 2;
  `notes/step-209-avi-measured.md`; rows in `NOTES.md` and
  `tests/Fixtures/README.md`.
- Measured: the AVI fixture signed with `c2patool` 0.27.22 and read with
  both versions, with and without trust settings; a two-RIFF AVI signed
  with both versions (the store's place) and read crosswise; every variant
  with both versions; `composer check` (SPEC-023's tests 4 failed, then
  13 passed after the change; exit 0); `git archive` sizes at `v0.2.6`,
  `v0.2.8`, `v0.2.9`, `HEAD`; `bin/package-check.php` (341 files, 3.5 MB).
- Reasoned: that the ceiling was crossed by step 208's commit, not by this
  step; that the AVI spec's open question is what follows the first RIFF
  chunk.
- Decided by Maurice: the three amendments confirmed; the fixture
  builders leave the dist.

## 2026-10-05 — WAV files from other writers (step 210)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat adviseer je? Eerst wav nog beter testen of avi verder?";
  then, on the advice to finish WAV first, "akkoord, begin met stap 210".
- Produced: `tests/Fixtures/wav-writers/` (four WAVs, four licence texts,
  README), `tests/Fixtures/c2patool/wav-writers/` (four JSON recordings),
  `notes/step-210-wav-other-writers.md`; rows in `NOTES.md` and
  `tests/Fixtures/README.md`.
- Measured: the trees of nine repositories through `gh api` for `.wav`
  and `.bwf`; the four files with both `c2patool` versions and this
  verifier, the signed one compared state and codes with and without the
  test roots; the bomb's nesting depth and its time and peak memory
  (`/usr/bin/time -l`).
- Reasoned: that the signed file's writer is the same Rust core by
  another route, so it is not an independent writer.
- Decided by Maurice: finish WAV before AVI.

## 2026-10-05 — SPEC-055 amendment 2 proposed: AC18 (step 210b)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, eerst AC18 voorstellen, dan stap 211".
- Produced: SPEC-055 amendment 2 (proposed); a row in `NOTES.md`.
- Measured: none (the verdicts it states were measured in step 210).
- Reasoned: how a criterion for behaviour that already exists can be seen
  red.
- Decided by Maurice: AC18 to be proposed before step 211.

## 2026-10-05 — A large WAV: memory and time (step 211)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, eerst AC18 voorstellen, dan stap 211".
- Produced: `notes/step-211-large-wav.md`; a row in `NOTES.md`.
- Measured: three WAVs (100 MB, 500 MB, 2 GB) built and signed with
  `c2patool` 0.27.22 in a scratch directory; `bin/c2pa-verify` on each
  under `/usr/bin/time -l`, without a memory limit and with
  `memory_limit=64M`; `c2patool` on each; one byte changed mid-file in the
  2 GB file; the files deleted afterwards.
- Reasoned: that the risk on shared hosting is the time limit, not
  memory, and that it is not specific to WAV.
- Decided by Maurice: none.

## 2026-10-05 — SPEC-055 amendment 2 approved; AC18's tests (step 210c)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur AC18 goed en ga door".
- Produced: seven AC18 tests in `tests/Unit/Verifier/WavTest.php`;
  SPEC-055 amendment 2 approved and its Traceability row; a row in
  `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-055 --filter=AC18` with the
  `WAVE` detection line removed (7 failed), restored (`git diff` on `src/`
  empty), then 7 passed; `composer check`.
- Reasoned: none beyond the amendment.
- Decided by Maurice: AC18 approved.

## 2026-10-05 — The check before 0.3.0, part one (step 212)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur AC18 goed en ga door".
- Produced: `bin/fuzz.php` (globs `wav`, reads `WAVE` with the WAV
  extractor); README, `docs/comparison.md` and CHANGELOG updated;
  `notes/step-212-pre-release-check.md`; a row in `NOTES.md`.
- Measured: `php bin/fuzz.php 20261005 60 <out>` over the release set
  with the WAV files (12,258 runs, 0 faults, 67 `Valid`); every one of the
  67 with `c2patool` 0.27.22 and 0.28.1 (all `Valid`);
  `bin/spec-check.php`, `bin/api-check.php`, `bin/package-check.php`;
  `git diff v0.2.9` on the recorded surface and `StatusCode` (empty);
  `composer check`.
- Reasoned: that 0.3.0 is a minor version (new behaviour); that running
  the seed under `v0.2.9` compares nothing for WAV.
- Decided by Maurice: none.

## 2026-10-05 — The check before 0.3.0, part two: CI (step 212)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push main en laat CI draaien".
- Produced: the push of `main` (`b0f2148..840d992`); the CI result in
  `notes/step-212-pre-release-check.md` and `NOTES.md`.
- Measured: `git log --format=%B origin/main..HEAD | grep -ci
  "claude\|anthropic"` (0) before the push; CI run 37279625810, eight jobs
  green (`gh run view`).
- Reasoned: none.
- Decided by Maurice: push `main`.

## 2026-10-05 — A review before 0.3.0; the small findings fixed (step 213)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je nog echt goed de code reviewen om te zien of er nog fouten
  of problemen in zitten"; then "akkoord, volg je advies en begin met stap
  213".
- Produced: a code review of `v0.2.9..HEAD` (ten findings);
  `docs/comparison.md` (the remote-manifest scan limit), `bin/fuzz.php`
  (default paths), `SECURITY.md` (scope), `docs/milestones.md` (the
  SPEC-055 row), SPEC-003 Traceability; `notes/step-213-review-cleanup.md`;
  a row in `NOTES.md`.
- Measured: findings 1 and 2 reproduced on built files with this verifier
  and both `c2patool` versions, and the same on an unsigned WebP; finding 4
  on a 1 kB and a 9 MB WAV with a `_PMX` chunk after `data`; a two-round
  run of the fuzzer's defaults (264 runs, 0 faults, its one `Valid`
  mutation `Valid` in both `c2patool` versions); `composer check`.
- Reasoned: that leniency outside the `C2PA` chunk cannot make a changed
  signed file `Valid`, because the data hash covers it.
- Decided by Maurice: the advice for findings 1–3 (strict about the
  `C2PA` chunk, lenient as `c2patool` about the rest, `has_manifest` only
  when a `C2PA` chunk was seen), before 0.3.0.

## 2026-10-05 — Strict about the C2PA chunk, lenient about the rest: proposed (step 214)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, ga door met stap 214".
- Produced: SPEC-003 amendment 3, SPEC-055 amendment 3, SPEC-013
  amendment 16 (all proposed); `notes/step-214-riff-leniency-proposed.md`;
  a row in `NOTES.md`.
- Measured: a non-zero pad byte after a non-`C2PA` chunk, unsigned and
  signed, with this verifier and both `c2patool` versions; this
  verifier's report on every WebP, WAV and other-writer RIFF fixture and
  on six built files.
- Reasoned: the proposed report per file; the three points for approval.
- Decided by Maurice: none in this step (the direction was decided in
  step 213).

## 2026-10-05 — The three amendments approved; their tests, red (step 215)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur de drie amendementen goed en ga door".
- Produced: SPEC-003 amendment 3, SPEC-055 amendment 3 and SPEC-013
  amendment 16 marked approved; tests in
  `tests/Unit/Container/WebpManifestStoreExtractorTest.php`,
  `tests/Unit/Container/WavManifestStoreExtractorTest.php`,
  `tests/Unit/Verifier/WavTest.php` and
  `tests/Unit/Verifier/VerifierTest.php`; Traceability rows for SPEC-003
  AC17–AC18 and SPEC-055 AC19; `notes/step-215-riff-leniency-red.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: three WebP files built in scratch with both `c2patool`
  versions; Pest per group and in full (17 failed, 661 passed); PHPStan
  (two errors, both the missing property); Pint; `bin/spec-check.php`.
- Reasoned: none beyond the tests.
- Decided by Maurice: the three amendments approved.

## 2026-10-05 — Built: strict about the C2PA chunk, lenient about the rest (step 216)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, ga door met stap 216".
- Produced: `src/Container/ContainerException.php` (`$storeReached`),
  `src/Container/RiffManifestStoreExtractor.php` (the walk to the RIFF
  chunk's end, the pad rule, the reached flag), `src/Verifier/Verifier.php`
  (`hasManifest`); CHANGELOG, the WebP and WAV fixture READMEs, SPEC-013
  Traceability; `notes/step-216-riff-leniency-built.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: Pest per group (27, 50, 21 passed); `composer check` (exit 0,
  678 tests); the corpus against step 208 (ten files moved, the predicted
  ten); each new report against step 214's table; the fuzzer over the RIFF
  files (3,765 runs, 0 faults, 19 `Valid`, each `Valid` in both `c2patool`
  versions).
- Reasoned: none beyond the amendments.
- Decided by Maurice: build step 216.

## 2026-10-05 — The second review's code-only findings fixed (step 217)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push zonder release en ga verder en check of wav nu
  helemaal goed is"; then "akkoord, volg je advies en begin met stap 217".
- Produced: the push of `main` (`840d992..1dcf3ee`, no tag); a second
  code review of `840d992..HEAD`; `src/Container/ContainerException.php`
  (parameter order), `src/Container/RiffManifestStoreExtractor.php`
  (the pre-walk flag, the docblock, a comment); a SPEC-003 AC18 test with
  a non-seekable stream wrapper; SPEC-003 Traceability;
  `notes/step-217-review-b-fixed.md`; a row in `NOTES.md`.
- Measured: CI run 37283383454 on `1dcf3ee` (eight jobs green); every WAV
  in the repository (32 files) against both `c2patool` versions (27 equal
  or equal in effect, 3 stricter by name, none `Valid` here where
  `c2patool` is not); the reviewer's seven WebP files with this verifier
  and both versions; the new test red, then green; `composer check` (exit
  0, 679 tests); the corpus against step 216 (identical).
- Reasoned: that finding 9 belongs with finding 2's change.
- Decided by Maurice: no release yet; the push; the advice on the review's
  findings 1–4.

## 2026-10-05 — The edges of the RIFF leniency: proposed (step 218)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, ga door met stap 218".
- Produced: SPEC-003 amendment 4, SPEC-055 amendment 4, SPEC-013
  amendment 17 (proposed); `notes/step-218-riff-edges-proposed.md`; a row
  in `NOTES.md`.
- Measured: two WebP files built in scratch (a chunk overrunning before
  `C2PA`, stray bytes before it) with this verifier and both `c2patool`
  versions; `bin/spec-check.php`.
- Reasoned: the proposed report per file; the three points for approval.
- Decided by Maurice: none in this step (the direction was decided after
  step 217's review).

## 2026-10-05 — The edges of the leniency approved; their tests, red (step 219)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur de drie amendementen goed en ga door".
- Produced: SPEC-003 amendment 4, SPEC-055 amendment 4 and SPEC-013
  amendment 17 marked approved; tests in
  `tests/Unit/Container/WebpManifestStoreExtractorTest.php`,
  `tests/Unit/Verifier/WavTest.php` and `tests/Unit/Verifier/VerifierTest.php`;
  Traceability rows for SPEC-003 AC19 and SPEC-055 AC20;
  `notes/step-219-riff-edges-red.md`; a row in `NOTES.md`.
- Measured: Pest per group and in full (8 failed, 679 passed); PHPStan;
  Pint; `bin/spec-check.php`.
- Reasoned: none beyond the tests.
- Decided by Maurice: the three amendments approved.

## 2026-10-05 — Built: the edges of the RIFF leniency (step 220)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur de drie amendementen goed en ga door"; then, on
  the conflict the build found, "akkoord, keur de aanvulling goed en ga
  door".
- Produced: `src/Container/RiffManifestStoreExtractor.php` (size below 4,
  `reachesStore()`, the walk's stops, the docblock); the addendum to
  SPEC-003 and SPEC-055 amendment 4; the AC16 and AC4 tests' position
  bound; `docs/comparison.md`, CHANGELOG;
  `notes/step-220-riff-edges-built.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: Pest per group (31, 55, 21 passed); the four conflicting tests
  and the scan's stream positions (320, 16,086, 20, 78); `composer check`
  (exit 0, 687 tests); the corpus against step 217 (the four predicted
  files); the reviewer's and step 218's files; the fuzzer over the RIFF
  files (3,765 runs, 0 faults, 19 `Valid`, each `Valid` in both `c2patool`
  versions).
- Reasoned: that rewinding the stream to pass the old tests would make
  them assert something untrue.
- Decided by Maurice: the addendum.

## 2026-10-05 — has_manifest after a container fault in JPEG, PNG and ISOBMFF (step 221)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en meet eerst het open punt".
- Produced: the push of `main` (`1dcf3ee..82521e5`, no tag);
  `notes/step-221-has-manifest-other-formats.md`; a row in `NOTES.md`.
- Measured: 15 unsigned and 6 signed JPEG, PNG and MP4 variants built in
  scratch, each with this verifier and both `c2patool` versions.
- Reasoned: that the flag alone can be fixed without changing a verdict;
  that relaxing the ISOBMFF walk is a larger question.
- Decided by Maurice: measure the open point first.

## 2026-10-05 — has_manifest from storeReached for JPEG, PNG and ISOBMFF: proposed (step 222)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, werk punt 1 uit als stap 222".
- Produced: SPEC-001 amendment 5, SPEC-002 amendment 3, SPEC-026
  amendment 3, SPEC-013 amendment 18 (proposed);
  `notes/step-222-store-reached-everywhere-proposed.md`; a row in
  `NOTES.md`.
- Measured: every JPEG, PNG and ISOBMFF fixture whose report is one
  `general.error` with `has_manifest: true`, with the fault's offset set
  against the store's; the five predicted files' current messages.
- Reasoned: the point at which each container's store is reached; that
  JUMBF faults are not container faults.
- Decided by Maurice: the flag alone (step 221's advice, point 1).

## 2026-10-05 — storeReached for JPEG, PNG and ISOBMFF: approved; tests red (step 223)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur de vier amendementen goed en ga door".
- Produced: the four amendments marked approved and given criteria
  (SPEC-001 AC17, SPEC-002 AC15, SPEC-026 AC10, SPEC-013 AC7); tests in
  the three extractor test files and `VerifierTest`; Traceability rows;
  `notes/step-223-store-reached-everywhere-red.md`; a row in `NOTES.md`.
- Measured: Pest per group (one failure in each of the four) and in full;
  PHPStan; Pint; `bin/spec-check.php`.
- Reasoned: none beyond the tests.
- Decided by Maurice: the four amendments approved.

## 2026-10-05 — Built: storeReached for JPEG, PNG and ISOBMFF (step 224)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur de vier amendementen goed en ga door".
- Produced: `src/Container/JpegManifestStoreExtractor.php`,
  `PngManifestStoreExtractor.php`, `IsobmffManifestStoreExtractor.php`
  (`walk()`, the reached flag, `carriesC2paUuid()`); `size-below-header`
  added to SPEC-026 AC10's test; CHANGELOG;
  `notes/step-224-store-reached-everywhere-built.md`; a row in `NOTES.md`;
  step 223's red commit corrected before push (its note said PHPStan was
  clean before that was read).
- Measured: Pest per group (18, 16, 10, 21 passed); PHPStan (one error,
  then clean); `composer check` (exit 0, 690 tests); the corpus against
  step 220 (six files at first, one not predicted; after the fix the five
  predicted); step 221's built files; the fuzzer over the release set
  (12,300 runs, 0 faults, 66 `Valid`, each `Valid` in both `c2patool`
  versions).
- Reasoned: that reading the UUID after a failed size check gives the
  amendment's answer without changing `boxHeader()`.
- Decided by Maurice: the four amendments approved (step 223).

## 2026-10-05 — The signed MP3 and its tag variants, measured (step 225)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push" (step 224); then "akkoord, begin met MP3".
- Produced: the push of `main` (`82521e5..cd8a954`) and CI run
  37287529790 (eight jobs green); `tests/Fixtures/fixture-unsigned.mp3`,
  `fixture-signed.mp3`, `fixture-signed-mp3.manifest.json`,
  `bin/make-mp3-variants.php`, `tests/Fixtures/mp3/` (25 variants and a
  README), `notes/step-225-mp3-measured.md`; rows in `NOTES.md` and
  `tests/Fixtures/README.md`; a memory note for the next session.
- Measured: C2PA 2.4 §A.3.4 read from the published HTML; the fixture
  signed with `c2patool` 0.27.22 and read with both versions, with and
  without trust settings; the tag parsed with a probe against the
  exclusion `c2patool` reports; the 25 variants with both versions; the
  store searched for `FF 00`; `composer check` (exit 0, after typing the
  script for PHPStan).
- Reasoned: that the RIFF rule (strict about the store, lenient about the
  rest) fits ID3; three open questions for the spec.
- Decided by Maurice: MP3 next.

## 2026-10-05 — SPEC-056 drafted: MP3 (step 226)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf de MP3-spec als stap 226".
- Produced: `specs/SPEC-056-mp3.md` (draft); rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the fixture's store (length, SHA-256, first bytes) and the
  MPEG frame header after the tag, with a probe; the sister library's
  `fixture.flac` opens with `fLaC` before signing; `bin/spec-check.php`.
- Reasoned: fourteen criteria from step 225; the RIFF rule carried over;
  three proposals for the open questions.
- Decided by Maurice: write the spec.

## 2026-10-05 — SPEC-056 approved; its tests, red (step 227)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-056 goed met de drie voorstellen en ga door".
- Produced: SPEC-056 `approved`; `tests/Unit/Container/Id3ManifestStoreExtractorTest.php`,
  `tests/Unit/Verifier/Mp3Test.php`, `tests/Fixtures/c2patool/mp3/` (four
  recordings); Traceability placeholders; `notes/step-227-spec056-red.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `c2patool` 0.27.22 and 0.28.1 on the signed MP3, with and
  without trust settings; the second GEOB's offset in `two-geob.mp3`;
  `vendor/bin/pest --group=SPEC-056` (34 failed) and in full (34 failed,
  690 passed); PHPStan (11 errors, all from the missing class); Pint;
  `bin/spec-check.php`.
- Reasoned: the messages the tests expect.
- Decided by Maurice: SPEC-056 approved with the three proposals.

## 2026-10-05 — SPEC-056 built: MP3 (step 228)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-056 goed met de drie voorstellen en ga door";
  then, on the contradiction the build found, "akkoord, kies optie 1 en ga
  door".
- Produced: `src/Container/Id3ManifestStoreExtractor.php`;
  `src/Container/FormatDetector.php` (`mp3`, `isMpegFrame()`);
  `src/Verifier/Verifier.php`; `bin/fuzz.php`; the SPEC-024 AC1 test;
  SPEC-056 `implemented` with Traceability and amendment 1; SPEC-013
  amendment 19 and SPEC-024 amendment 3 (awaiting confirmation); README,
  `SECURITY.md`, `docs/comparison.md`, CHANGELOG,
  `tests/Fixtures/mp3/README.md`; `notes/step-228-spec056.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-056` (34 passed) and in full
  (724 passed); `composer check` (exit 0); the corpus against step 224
  with the message normalised (no existing file moved); every MP3 against
  both `c2patool` versions; the fuzzer over the MP3 files (4,075 runs, 0
  faults, 42 `Valid`, each `Valid` in both versions).
- Reasoned: that a tagless MP3 should yield `null` (a build error, per
  AC13); the three options for the AC11/AC13 contradiction.
- Decided by Maurice: option 1 (SPEC-056 amendment 1).

## 2026-10-05 — Two amendments confirmed; pushed (step 229)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig de twee amendementen en push".
- Produced: SPEC-013 amendment 19 and SPEC-024 amendment 3 marked
  confirmed; rows in `NOTES.md` and `docs/milestones.md`; the push of
  `main`.
- Measured: `composer check`; the attribution check before the push; CI.
- Reasoned: none.
- Decided by Maurice: both amendments confirmed; the push.

## 2026-10-05 — MP3 reviewed; amendment 2; its tests, red (step 230)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ga goed na of er geen fouten of bugs inzitten. mp3 moet echt goed
  zijn"; "akkoord, wacht op de review en stel dan voor"; "akkoord, keur
  amendement 2 goed en ga door".
- Produced: a code review of `cd8a954..HEAD`; SPEC-056 amendment 2
  (AC15–AC21, approved) and Traceability rows; ten variants in
  `bin/make-mp3-variants.php`; two c2patool-signed fixtures;
  `tests/Fixtures/mp3-writers/` (a c2pa-ts-signed MP3, a hostile c2pa-rs
  file, licences, the signing script); `c2patool` recordings; tests in both
  MP3 test files; READMEs; `notes/step-230-mp3-review.md`; rows in
  `NOTES.md` and `tests/Fixtures/README.md`.
- Measured: CI run 37292184906 (green); the trees of nine repositories
  for `.mp3`; three MP3s from them with both `c2patool` versions and this
  verifier; `@trustnxt/c2pa-ts` 0.14.0 installed in scratch and used to
  sign the fixture; the MIME types `c2patool` accepts; six real-tag files
  signed by `c2patool` and verified code for code; a 300 MB MP3; the
  review's findings reproduced; the new variants with both versions;
  Pest (13 failed, 724 passed), PHPStan, Pint, `bin/spec-check.php`.
- Reasoned: the seven points of amendment 2.
- Decided by Maurice: amendment 2.

## 2026-10-05 — Built: SPEC-056 amendment 2 (step 231)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur amendement 2 goed en ga door".
- Produced: `src/Container/Id3ManifestStoreExtractor.php` (rewritten
  around `header()` and `frameHeader()`), `src/Container/FormatDetector.php`
  (`mpegAudioAfterTags()`, `mpegAudioAt()`, `mpegFrameLength()`); an AC16
  guard test; `docs/comparison.md`, CHANGELOG, the `mp3-writers` README;
  `notes/step-231-mp3-amendment-2-built.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the fixture's second MPEG frame at the computed length; Pest
  (48 SPEC-056, 738 in all); PHPStan; the corpus against step 228; every
  MP3 against both `c2patool` versions; the fuzzer over the MP3 files and
  the default set (15,332 runs, 0 faults, 212 `Valid`, each `Valid` in
  both versions).
- Reasoned: that amendment 2 asks two frame headers only of an untagged
  file.
- Decided by Maurice: amendment 2 (step 230).

## 2026-10-05 — A second MP3 review; amendment 3; its tests, red (step 232)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, start de tweede review en push daarna"; "akkoord, keur
  amendement 3 goed en ga door".
- Produced: the push of `main` (`07a8379..7ed56a0`); a code review of
  `07a8379..HEAD`; SPEC-056 amendment 3 (AC22–AC25, approved) and
  Traceability fixes; five variants; tests in both MP3 test files;
  `notes/step-232-mp3-second-review.md`; rows in `NOTES.md` and the MP3
  fixture README.
- Measured: CI run 37294961059 (green); the review's findings 1, 2, 3 and
  7 reproduced, with both `c2patool` versions; the five new variants with
  both versions; Pest (7 failed, 740 passed, once the result cache was
  cleared: the defects-first order had exhausted 128 MB); PHPStan; Pint;
  `bin/spec-check.php`.
- Reasoned: that finding 2 was an error in step 231's reasoning.
- Decided by Maurice: amendment 3 and the fixes.

## 2026-10-05 — Built: SPEC-056 amendment 3 (step 233)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur amendement 3 goed en ga door".
- Produced: `src/Container/Id3ManifestStoreExtractor.php` (grouping, linear
  text search, the scan's extended header, `Read::upTo()`, `header()` for
  version 2), `src/Container/FormatDetector.php` (tags past the end, v2.2,
  the padding probe, the docblock); the AC20 test filling a stream in
  pieces; `spec024StorePng()` in `ResourceBoundsTest` writing in pieces;
  `docs/comparison.md`, CHANGELOG; `notes/step-233-mp3-amendment-3-built.md`;
  rows in `NOTES.md` and `docs/milestones.md`; step 232's note and log
  corrected before push (a count not read; the suite's memory stop).
- Measured: Pest per group and in full, twice (747 passed); the memory at
  the failing test's start (34.8 MB) and around an 8 MB GEOB (no
  retention); the old and new PNG builder byte-identical; `composer check`
  (exit 0); the corpus against step 228; every MP3 against both `c2patool`
  versions; the fuzzer (16,152 runs, 0 faults, 210 `Valid`, each `Valid`
  in both versions).
- Reasoned: that the suite had grown to the edge of 128 MB rather than
  leaking.
- Decided by Maurice: amendment 3 (step 232).

## 2026-10-05 — The signed FLAC, measured (step 234)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push" (step 233, CI run 37299931903 green); "wat is de
  volgende stap?"; "ik wil flac en avi ook in 0.3".
- Produced: `tests/Fixtures/fixture-unsigned.flac`, `fixture-signed.flac`,
  `fixture-signed-flac.manifest.json`, `bin/make-flac-variants.php`,
  `tests/Fixtures/flac/` (six variants, one c2patool-signed file, README),
  `tests/Fixtures/c2patool/flac/` (eight recordings),
  `notes/step-234-flac-measured.md`; rows in `NOTES.md` and
  `tests/Fixtures/README.md`.
- Measured: the FLAC metadata blocks with a probe; the fixture signed with
  `c2patool` 0.27.22 and read with both versions, with and without trust
  settings; the tag against the exclusion; the public repositories for
  `.flac`; the variants with both versions; `c2patool` signing two sources
  (one refused); this verifier on every FLAC.
- Reasoned: that SPEC-056's reader applies unchanged; two proposals for the
  FLAC spec.
- Decided by Maurice: FLAC and AVI in 0.3.0.

## 2026-10-05 — SPEC-057 drafted: FLAC (step 235)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf SPEC-057 als stap 235".
- Produced: `specs/SPEC-057-flac.md` (draft); rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the fixture's store with a probe and through
  `Id3ManifestStoreExtractor` (byte-equal, range `[63, 13463]`); the
  extractor on the unsigned FLAC today (a `ContainerException`);
  `bin/spec-check.php`.
- Reasoned: six criteria from step 234; no new reader.
- Decided by Maurice: write the spec.

## 2026-10-05 — SPEC-057 approved; its tests, red (step 236)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-057 goed en ga door".
- Produced: SPEC-057 `approved`; `tests/Unit/Verifier/FlacTest.php`;
  Traceability placeholders; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-057` (15 failed, 1 passed: AC1,
  which the spec says the existing reader meets); the full suite (15
  failed, 748 passed); PHPStan; Pint; `bin/spec-check.php`.
- Reasoned: none beyond the tests.
- Decided by Maurice: SPEC-057 approved.

## 2026-10-05 — SPEC-057 built: FLAC (step 237)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-057 goed en ga door".
- Produced: `src/Container/Id3ManifestStoreExtractor.php` (`null` for
  `fLaC`), `src/Container/FormatDetector.php` (`flac`, `audioAfterTags()`),
  `src/Verifier/Verifier.php` (the `flac` arm, the message);
  `bin/fuzz.php` (FLAC); SPEC-056 AC13's test expectation (amendment 4);
  SPEC-057 `implemented` with Traceability; SPEC-013 amendment 20 and
  SPEC-056 amendment 4 (awaiting confirmation); README, `SECURITY.md`,
  `docs/comparison.md`, CHANGELOG, the FLAC fixture README; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: Pest (16 SPEC-057, 763 in all); `composer check` (exit 0); the
  corpus against step 233 (no file moved); every FLAC against both
  `c2patool` versions (all equal); the fuzzer over FLAC and the default
  set (10,969 runs, 0 faults, 145 `Valid`, each `Valid` in both versions).
- Reasoned: that SPEC-056 AC13's FLAC expectation was meant to change with
  this spec.
- Decided by Maurice: SPEC-057 approved (step 236).

## 2026-10-05 — Two amendments confirmed; pushed (step 238)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig de amendementen, push en ga door met AVI".
- Produced: SPEC-013 amendment 20 and SPEC-056 amendment 4 marked
  confirmed; the push of `main`.
- Measured: `composer check`; the attribution check; CI.
- Reasoned: none.
- Decided by Maurice: both amendments confirmed; the push.

## 2026-10-05 — SPEC-058 drafted: AVI (step 239)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig de amendementen, push en ga door met AVI".
- Produced: `specs/SPEC-058-avi.md` (draft); `notes/step-239-avi-spec.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: a probe of `RiffManifestStoreExtractor` with the form `AVI `
  over every AVI fixture; `bin/spec-check.php`.
- Reasoned: five criteria from step 209 and the probe.
- Decided by Maurice: AVI next.

## 2026-10-05 — SPEC-058 approved; its tests, red (step 240)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-058 goed en ga door".
- Produced: SPEC-058 `approved`; `tests/Fixtures/c2patool/avi/` (six
  recordings); `tests/Unit/Verifier/AviTest.php`; Traceability
  placeholders; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: CI run 37302205930 (green); `c2patool` 0.27.22 and 0.28.1 on
  the signed AVI (with and without trust settings) and the two-RIFF AVI;
  Pest (26 failed, 763 passed); PHPStan (8 errors, all from the missing
  class); Pint; `bin/spec-check.php`.
- Reasoned: none beyond the tests.
- Decided by Maurice: SPEC-058 approved.

## 2026-10-05 — SPEC-058 built: AVI (step 241)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-058 goed en ga door".
- Produced: `src/Container/AviManifestStoreExtractor.php`;
  `src/Container/FormatDetector.php` (`avi`); `src/Verifier/Verifier.php`
  (the route, the message); `src/Container/RiffManifestStoreExtractor.php`
  (the article); `bin/fuzz.php` (AVI); the SPEC-024 AC1 test; SPEC-058
  `implemented` with Traceability; SPEC-013 amendment 21 and SPEC-024
  amendment 4 (awaiting confirmation); README, `SECURITY.md`,
  `docs/comparison.md`, CHANGELOG, the AVI fixture README; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: Pest (26 SPEC-058, 789 in all); `composer check` (exit 0,
  after Pint formatted `Verifier.php`); the corpus against step 237 (only
  the AVI files moved); every AVI against both `c2patool` versions; the
  fuzzer over AVI and the default set (13,670 runs, 0 faults, 151 `Valid`,
  each `Valid` in both versions).
- Reasoned: none beyond the spec.
- Decided by Maurice: SPEC-058 approved (step 240).

## 2026-10-05 — Two amendments confirmed; pushed (step 242)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bevestig de amendementen en push".
- Produced: SPEC-013 amendment 21 and SPEC-024 amendment 4 marked
  confirmed; rows in `NOTES.md` and `docs/milestones.md`; the push of
  `main`.
- Measured: `composer check`; the attribution check; CI.
- Reasoned: none.
- Decided by Maurice: both amendments confirmed; the push.

## 2026-10-05 — The check before 0.3.0; a review; the fixes' tests, red (steps 243–244)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat is 243?"; "akkoord, begin met stap 243 en goede review";
  "akkoord, voer A en B uit, C documenteren, D later".
- Produced: README and `docs/comparison.md` fuzzing lines;
  `notes/step-243-pre-release-check.md`; SPEC-003 amendment 5 (AC20,
  approved); three red tests (SPEC-003 AC20, SPEC-056 AC11, SPEC-026
  AC10); Traceability; rows in `NOTES.md`.
- Measured: `bin/spec-check.php`, `bin/api-check.php`, `git diff v0.2.9`
  on the surface, `bin/package-check.php`; the fuzzer over the release set
  (15,801 runs) and over the old formats under this tree and under a
  `v0.2.9` worktree with its own autoloader (66 = 66; a first attempt that
  ran the new code twice was redone); a code review of `src/`; findings 1
  and 3 reproduced with both `c2patool` versions; the corpus's largest
  top-level chunk count (7); Pest (3 failed, 789 passed); PHPStan; Pint.
- Reasoned: which findings are bugs, which need an amendment, which are
  documentation.
- Decided by Maurice: fix 1, 2, 7; amendment for 3; document 4–6; 8–10
  later.

## 2026-10-05 — The review's fixes built; the check repeated (step 245)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, voer A en B uit, C documenteren, D later".
- Produced: `src/Container/Id3ManifestStoreExtractor.php` (`break`, the
  text released), `src/Container/IsobmffManifestStoreExtractor.php`
  (`Read::upTo()`), `src/Container/RiffManifestStoreExtractor.php`
  (`MAX_CHUNKS`); CHANGELOG (the bound, the known limits),
  `docs/comparison.md`; the step-243 note completed; a row in `NOTES.md`.
- Measured: Pest per group (32, 58, 11 passed) and in full (792);
  `composer check` (exit 0); the corpus against step 241 (no file moved);
  every new-format file against both `c2patool` versions; the release set
  fuzzed (15,801 runs, 0 faults, 117 `Valid`, each `Valid` in both).
- Reasoned: the memory fix (`unset`) without a measurement.
- Decided by Maurice: the fixes and the bound (step 243).

## 2026-10-05 — The release commit for 0.3.0 (step 246)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push" (step 245, CI run 37306691463 green); "akkoord,
  voer stap 2 uit".
- Produced: CHANGELOG `## 0.3.0 — 2026-10-05` with an introduction (two
  bullets moved from *Known limits* back to *Changed*, where an earlier
  insertion had put them); README's version passage; a row in `NOTES.md`.
- Measured: `composer check` (exit 0); `bin/package-check.php` (372 files,
  3.8 MB); the attribution check before the push; CI.
- Reasoned: none.
- Decided by Maurice: the release commit; no tag yet.

## 2026-10-05 — A review of the whole of `src/`; the fixes' tests, red (step 247)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je nog 1 goede review doen over alle code?"; "akkoord, volg
  je advies: alles in 0.3.0".
- Produced: a code review of `src/`; SPEC-007 amendment 6, SPEC-009
  amendment 3, SPEC-012 amendment 9, SPEC-019 amendment 2, SPEC-043
  amendment 2, SPEC-046 amendment 1 (approved), with Traceability; seven
  red tests; `bin/make-name-encoding-variants.php`; two variants in
  `bin/make-data-hash-variants.php`; a name filter and two vectors in
  `bin/make-signature-vectors.php`; fixtures, `c2patool` answers and
  READMEs; `notes/step-247-whole-review.md`; a row in `NOTES.md`.
- Measured: the NaN crash (CLI exit 255) and `c2patool`'s answer; a pipe's
  warning; `openssl_verify` on salts 0/32/64 under an `id-RSASSA-PSS` key,
  and the EMSA-PSS check on the same key read as `rsaEncryption`; the T61
  hierarchy against this verifier, OpenSSL and both `c2patool` versions;
  both instance-label variants against both versions; Pest (7 failed,
  792 passed); PHPStan; Pint.
- Read: C2PA 2.4 §6.4, §13.2.1, §15.10.1.2; RFC 8230 §2.
- Reasoned: the BMFF route's missing count (no fixture).
- Decided by Maurice: all fixes in 0.3.0; finding 2 not built (refuted by
  the specification); findings 8 and 9 later.

## 2026-10-05 — The whole review's fixes built; the check repeated (step 248)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, volg je advies: alles in 0.3.0" (step 247).
- Produced: `src/Manifest/ManifestStore.php`, `src/Cli/Command.php`,
  `src/Container/FormatDetector.php`, `src/Cose/PublicKey.php`,
  `src/Cose/SignatureVerifier.php`, `src/Hash/HardBindings.php` (new),
  `src/Hash/DataHashCheck.php`, `src/Hash/BmffHashCheck.php`,
  `src/Verifier/Verifier.php`, `src/Trust/CertificateExtensions.php`,
  the `ContainerException` docblock; `bin/fuzz.php` encodes every report;
  `docs/comparison.md`, CHANGELOG 0.3.0, SECURITY.md;
  `notes/step-248-whole-review-fixes.md`; a row in `NOTES.md`.
- Measured: each group green (SPEC-007, 009, 012, 019, 043, 046);
  `composer check` (799); the corpus against step 245; the T61 pair; every
  new-format file against both `c2patool` versions; the fuzzer on old and
  new `src/` with the NaN seed (14 faults / 0); the release set fuzzed
  (16,041 runs, 118 `Valid` confirmed, 5 faults); the faults' cause; one
  fault file under `v0.2.9` (exit 255) and both `c2patool` versions.
- Reasoned: that the five faults share one cause, from the report walk.
- Decided by Maurice: none in this step; the new finding is proposed.

## 2026-10-05 — Every explanation is UTF-8 (step 249)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, voer stap 249 uit".
- Produced: SPEC-043 amendment 3 (AC13, approved) and its test (red
  commit first); `tests/Fixtures/hostile-3/` with README;
  `src/Report/ValidationStatus.php`; CHANGELOG 0.3.0, SECURITY.md, README
  and `docs/comparison.md` fuzzing lines; `notes/step-249-explanations-utf8.md`;
  a row in `NOTES.md`.
- Measured: the fixture's changed offsets and the KeyUsage bytes; both
  `c2patool` versions on it; Pest red (1 failed, 799 passed) then green;
  `composer check` (800); `bin/api-check.php`; the corpus against step
  248; the release set fuzzed (16,041 runs, 0 faults, 118 `Valid`
  confirmed); every new-format file against both versions.
- Reasoned: that one place in `ValidationStatus` covers every check that
  quotes certificate or file bytes.
- Decided by Maurice: step 249 as proposed.

## 2026-10-05 — 0.3.0 released (step 250)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push" (steps 247–249); "akkoord, zet de tag v0.3.0 als
  CI groen is"; "akkoord, log de release en push".
- Produced: push of `main` (steps 247–249); annotated tag `v0.3.0` on
  `d3fcca4`, pushed; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: CI run 37312393998 on `d3fcca4` green in all 8 jobs before the
  tag; the GitHub archive of `v0.3.0` holds 376 files, as `git archive` and
  `bin/package-check.php` do; Packagist lists `v0.3.0` with source and
  dist at `d3fcca4`; in an empty project `composer require
  provemark/c2pa-verifier:^0.3` installs v0.3.0, whose command reads
  `fixture-signed.{wav,mp3,flac,avi,jpg}` as `wav`, `mp3`, `flac`, `avi`,
  `jpeg`, each `Valid` with `has_manifest` true.
- Decided by Maurice: push, then the tag once CI was green.

## 2026-10-05 — The package's size; SPEC-023 amendment 3, tests red (step 251)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met de pakketgrootte"; "wat adviseer je?";
  "akkoord, voer amendement 3 uit".
- Produced: SPEC-023 amendment 3 (AC3 at 16 MB, AC8 new); two tests and
  the test constant now read from `bin/package-check.php`;
  `notes/step-251-package-size.md`; a row in `NOTES.md`.
- Measured: the dist of `v0.3.0` by top-level path and largest file; tar
  and zip sizes of `git archive` at five tags; the tests red
  (`PACKAGE_DIST_CEILING` undefined).
- Reasoned: the growth rate, from those tags.
- Decided by Maurice: option 1 (16 MB, open question 4 stands), with the
  zip's size shown and a 5 MB signal.

## 2026-10-05 — SPEC-023 amendment 3 built (step 252)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, voer amendement 3 uit".
- Produced: `bin/package-check.php` (`PACKAGE_DIST_CEILING`,
  `PACKAGE_ZIP_SIGNAL`, `packageGitZipSize()`, `packageZipFinding()`, the
  dist line); `tests/Unit/PackageTest.php` reads the ceiling from it;
  CHANGELOG `Unreleased`; the step-251 note completed; a row in `NOTES.md`.
- Measured: the package tests (15 passed) after being red; `php
  bin/package-check.php` (3.8 MB tar, 1.3 MB zip, no finding); `composer
  check` (exit 0, 802 tests).
- Reasoned: none.
- Decided by Maurice: amendment 3.

## 2026-10-06 — `storeReached` in one place (step 253)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met stap 1"; "akkoord, voer stap 253 uit".
- Produced: `ContainerException::withStoreReached()`; the six rewraps in
  the JPEG, PNG, ISOBMFF, RIFF and ID3 extractors replaced by it; the
  class docblock; `tests/Unit/Container/ContainerExceptionTest.php`;
  SPEC-013's Traceability; `notes/step-253-store-reached-once.md`; a row in
  `NOTES.md`.
- Measured: the new test red, then green; PHPStan; `composer check` (803);
  the corpus against step 249 (0 of 1,400 moved); the release set fuzzed
  with seed 20261005 (16,041 runs, 0 faults, the same 118 `Valid`).
- Reasoned: that a method on the fault suits walks of different shapes
  better than a callback.
- Decided by Maurice: the clean-up, step by step; this step as proposed.

## 2026-10-06 — The RIFF forms as one walk (step 254)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe stap 2"; "akkoord, volg je advies en doe B".
- Produced: `RiffManifestStoreExtractor` abstract; `WebpManifestStoreExtractor`,
  `WavManifestStoreExtractor`, `AviManifestStoreExtractor` its subclasses;
  a test and SPEC-004's source check; SPEC-003's Traceability;
  `notes/step-254-riff-forms.md`; a row in `NOTES.md`.
- Measured: the two tests red, then green; PHPStan; `bin/api-check.php`;
  `composer check` (804); the corpus against step 253 (0 of 1,400 moved);
  the release set fuzzed with seed 20261005 (16,041 runs, 0 faults, the
  same 118 `Valid`).
- Reasoned: that subclasses keep the `Verifier` constructor and the class
  names, where named constructors would not.
- Decided by Maurice: option B of three.

## 2026-10-06 — The signature decoded once per manifest (step 255)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe stap 3"; "akkoord, voer stap 255 uit".
- Produced: `CoseSign1::ofManifest()` remembering its result per manifest;
  `Certificate::chainOf()`; its use in `Verifier::chainOf()`, `ChainCheck`
  and `CertificateProfileCheck`; a test; SPEC-008's Traceability;
  `notes/step-255-cose-once.md`; a row in `NOTES.md`.
- Measured: the share of verification the repeated decoding took (three
  files); the test red, then green; PHPStan; Deptrac; `composer check`
  (805); the corpus against step 254 (0 of 1,400 moved); the release set
  fuzzed (16,041 runs, 0 faults, the same 118 `Valid`); verification time
  of four files with the old and the new `src/` (11 % to 46 % faster).
- Reasoned: why `ClaimSignatureCheck` and `signatureInfo()` stay as they
  were (their own fault handling; the leaf alone).
- Decided by Maurice: this step as proposed.

## 2026-10-06 — GIF measured (step 256)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met het meten van GIF".
- Produced: `tests/Fixtures/fixture-unsigned.gif` (the sister library's
  `fixture.gif`), `fixture-signed.gif` (signed with `c2patool` 0.27.22 and
  the public test key, which is not in this repository) and its manifest
  definition with placeholders; `bin/make-gif-variants.php` and 18
  variants under `tests/Fixtures/gif/` with a README; four recordings
  under `tests/Fixtures/c2patool/gif/`; `notes/step-256-gif-measured.md`; a
  row in `NOTES.md`.
- Measured: C2PA 2.4 §A.3.8 read; the block structure of the files both
  versions signed; the data-hash exclusion; both versions on every
  variant; this verifier on every file (`unknown`). A first variant was
  byte for byte the signed fixture and was dropped.
  The first commit of this step failed `composer check`: three PHPStan
  type findings in the new script; fixed (a typed helper instead of a
  closure) before anything was pushed, the variants byte for byte the
  same, `composer check` exit 0.
- Reasoned: what a GIF spec needs (see the note).
- Decided by Maurice: measure GIF first.

## 2026-10-06 — SPEC-059 (GIF) drafted (step 257)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf SPEC-059 als draft en push".
- Produced: `specs/SPEC-059-gif.md` (draft): twelve criteria from step
  256's measurement, an API sketch, four open questions; a row in
  `NOTES.md`.
- Measured: none new; every criterion cites step 256's recorded answers
  (`tests/Fixtures/gif/README.md`).
- Reasoned: the reader's shape (stop at the first image descriptor; the
  block recognised by size, identifier and version), and the proposals in
  the open questions.
- Decided by Maurice: draft SPEC-059. Approval waits for him.

## 2026-10-06 — SPEC-059 approved; its tests, red (step 258)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keur SPEC-059 goed met de vier voorstellen".
- Produced: SPEC-059 `approved` with Maurice's decisions on its four open
  questions; `tests/Unit/Verifier/GifTest.php` (AC1–AC12); the test column
  of the Traceability; a row in `NOTES.md`.
- Measured: the joined store's length and SHA-256 from the fixture (for
  AC1); `vendor/bin/pest`: 25 failed (`GifManifestStoreExtractor` not
  found), 805 passed. One expectation was corrected before this count:
  `FormatDetector::detect()` returns `null`, not `'unknown'`, for a header
  it does not know.
- Reasoned: none.
- Decided by Maurice: approve SPEC-059 with the four proposals.

## 2026-10-06 — GIF built (step 259)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bouw de lezer".
- Produced: `src/Container/GifManifestStoreExtractor.php`; `FormatDetector`
  and `Verifier` for `gif`; SPEC-013 amendment 22, SPEC-024 amendment 5;
  SPEC-059 `implemented` with its Traceability; `bin/fuzz.php` for GIF;
  README, `docs/comparison.md`, `docs/milestones.md`, CHANGELOG;
  `notes/step-259-gif-built.md`; a row in `NOTES.md`.
- Measured: `GifTest` 25 passed; `composer check` (830); `bin/api-check.php`;
  the corpus against step 255 (0 of 1,400 moved, 40 GIF rows new); every
  GIF against both `c2patool` versions; the release set fuzzed with GIF
  (16,971 runs, 0 faults, 120 `Valid` confirmed) and without it (step
  255's 118 exactly).
- Reasoned: none beyond SPEC-059.
- Decided by Maurice: build the reader.

## 2026-10-06 — A review since v0.3.0; SPEC-059 amendment 1, tests red (step 260)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je het nog heel goed reviewen en testen"; "akkoord, voer
  amendement 1 uit".
- Produced: SPEC-059 amendment 1 (A–E, approved); three tests;
  `tests/Fixtures/gif/unsigned-empty-comment.gif`, `signed-empty-comment.gif`
  (signed with `c2patool` 0.27.22 and the public test key, not in this
  repository) and `empty-then-c2pa.gif` with their README rows; a row in
  `NOTES.md`.
- Measured: a code review of `src/` since v0.3.0 (nine findings; four
  measured by the reviewer); the empty-comment finding reproduced against
  both `c2patool` versions; five more GIF shapes signed by both versions
  (animated, GD-made, a comment before the image, a local colour table
  only, GIF87a) — ours equal to both, signed and with one image byte
  flipped, 20 of 20; GIF-focused fuzzing, five seeds of 300 rounds over 29
  files (37,950 runs, 0 faults, 322 `Valid`, each `Valid` in both
  versions); a 100 MB comment before the image (the walk 0.77 s, the
  hash of the file 0.26 s); the new tests red (an empty comment `Invalid`,
  an empty block not counted, 1-byte sub-blocks 4.7 s).
- Reasoned: that a desynchronised walk could find a block `c2patool` does
  not see.
- Decided by Maurice: amendment 1, A to E.

## 2026-10-06 — SPEC-059 amendment 1 built (step 261)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, voer amendement 1 uit".
- Produced: `src/Container/GifManifestStoreExtractor.php` (extensions as
  sub-blocks after the label; sub-blocks read in 64 KiB pieces; an empty
  block counted); `bin/fuzz.php` (GIF routing as the detector);
  `docs/comparison.md` (the block bound, the empty first block);
  `notes/step-261-gif-amendment-1.md`; rows in `NOTES.md`; SPEC-059
  amendment 1 marked implemented.
- Measured: `GifTest` 28 passed; `composer check` (833);
  `bin/api-check.php`; the reviewer's files at 128 MB, timed; the corpus
  against step 259 (2 of 1,440 moved, one message); 47 GIF files against
  both `c2patool` versions with the test roots; the release set fuzzed
  (17,109 runs) and five GIF-focused seeds (47,340 runs), 0 faults, every
  `Valid` confirmed by both versions.
- Reasoned: none beyond the amendment.
- Decided by Maurice: none beyond amendment 1.

## 2026-10-06 — The check before 0.4.0, and the release commit (step 262)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "maar kan tif er niet bij?"; "En tiff wordt niet zoveel gebruikt,
  toch?"; "akkoord, bereid v0.4.0 voor".
- Produced: CHANGELOG `0.4.0 — 2026-10-06`; README (`v0.4.0`, coming from
  `0.3.x`, the fuzzing figure); `docs/comparison.md` (the fuzzing
  figures); `notes/step-262-pre-release-0.4.0.md`; a row in `NOTES.md`.
- Measured: `bin/spec-check.php`; `composer check` (833) and CI run
  37438432594; `bin/api-check.php` and `git diff v0.3.0` on the recorded
  surface and `StatusCode`; `bin/package-check.php`; the same fuzz seed
  under a `v0.3.0` worktree and this tree (16,041 runs each, the same 118
  `Valid`, each `Valid` in both `c2patool` versions).
- Reasoned: that TIFF is rare on the web and in WordPress (not measured).
- Decided by Maurice: 0.4.0 carries GIF; TIFF waits until asked.

## 2026-10-06 — 0.4.0 released (step 263)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "weet je zeker nu dat alles functioneert?"; "akkoord, push en zet
  de tag als CI groen is"; "akkoord, leg de release vast en zet de demo op
  0.4.0".
- Produced: the annotated tag `v0.4.0` on `324acf4`, pushed; a row in
  `NOTES.md`.
- Measured: the release commit's `git archive` installed as a Composer path
  package in an empty project, every format's signed fixture (GIF, JPEG,
  PNG, WebP, MP4, WAV, MP3, FLAC, AVI) `Valid` and `Trusted`, the flipped
  GIF `Invalid`, the unsigned GIF without a manifest; CI run 37443965848
  on `324acf4` and run 37444168379 on the tag, green; the GitHub archive
  (386 files, as `git archive v0.4.0`); Packagist's metadata (`v0.4.0` at
  `324acf4`). A fresh `composer require provemark/c2pa-verifier:^0.4`
  still received the previous metadata from one CDN edge, while direct
  requests received `v0.4.0`; tried again at 09:47 UTC, it installed
  `v0.4.0`, which reads the signed GIF fixture `Trusted`.
- Decided by Maurice: push, tag after a green CI.

## 2026-10-06 — Three format lists brought up to date (step 264)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is alle documentatie op orde?"
- Produced: `composer.json` (the description names every format read);
  `SECURITY.md` (the GIF block in the scope); a comment in
  `src/Container/ContainerException.php`; a row in `NOTES.md`.
- Measured: a grep of `README.md`, `SECURITY.md`, `CONTRIBUTING.md`,
  `composer.json`, `docs/`, `src/` and `bin/` for format lists and for
  documents naming AVI but not GIF; `composer validate --strict`;
  `composer check`.
- Decided by Maurice: none.

## 2026-10-07 — Plain text measured (step 265)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, begin met de meting van tekst", after the step was explained
  ("akkoord").
- Produced: `bin/make-text-variants.php`; `tests/Fixtures/fixture-unsigned.txt`,
  `fixture-signed.txt`, `fixture-signed-txt.manifest.json`;
  `tests/Fixtures/text/` (two signed-from-NFD files, 20 variants, README);
  `notes/step-265-text-measured.md`; a line in `tests/Fixtures/README.md`; a
  row in `NOTES.md`.
- Measured: every file with `c2patool` 0.28.1 built with
  `unstable_plain_text`, with stock 0.28.1 and 0.27.22, and with
  `bin/c2pa-verify`. Read: c2pa-rs 0.91.1 `plain_text_io.rs`.
- Decided by Maurice: measure first, no spec yet.

## 2026-10-07 — SPEC-060 (plain text) drafted (step 266)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, schrijf de spec".
- Produced: `specs/SPEC-060-plain-text.md` (draft); a row in
  `docs/milestones.md` and in `NOTES.md`.
- Measured: the wrapper ranges of AC1 and AC9 from the fixture files;
  `php bin/spec-check.php`. Read: `Verifier::__construct()` and
  `FormatDetector::detect()` (the verifier is given a stream, no file name).
- Decided by Maurice: none yet; the spec waits for approval.

## 2026-10-07 — SPEC-060 approved; amendment 1; tests red (step 267)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met alle voorstellen" (SPEC-060's six open questions);
  then "akkoord met beide correcties" (amendment 1).
- Produced: `specs/SPEC-060-plain-text.md` (approved, the decisions, amendment
  1, Traceability rows for the tests); `tests/Unit/Verifier/PlainTextTest.php`;
  `tests/Fixtures/c2patool/text/` (four recordings and a README); rows in
  `docs/milestones.md` and `NOTES.md`.
- Measured: `vendor/bin/pest`: 39 failed (`PlainTextManifestStoreExtractor`
  not found), 857 passed; `php bin/spec-check.php` OK; the oracle's JSON on
  both signed texts, with and without `trust/full.settings.json`.
- Decided by Maurice: every open question as proposed (opt-in; text is any
  unclaimed valid UTF-8 stream; a length that does not fit and two wrappers
  refused; no NFC; the amendments of SPEC-013, -019, -024 with the build);
  amendment 1.

## 2026-10-07 — Plain text built (step 268)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, begin met de bouw".
- Produced: `src/Container/PlainTextManifestStoreExtractor.php`,
  `src/Container/SelectorReader.php`; changes to `src/Verifier/Verifier.php`,
  `src/Cli/Command.php`, `bin/c2pa-verify`, `bin/fuzz.php`; tests for SPEC-019
  amendment 3 and the SPEC-024 constant; SPEC-060 implemented with its
  Traceability; amendments SPEC-013 23, SPEC-019 3, SPEC-024 6; README,
  `docs/comparison.md`, `SECURITY.md`, `composer.json`, CHANGELOG;
  `notes/step-268-text-built.md`; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `composer check` (899 passed); SPEC-019's new tests red with the
  command's change stashed; the corpus script against the step-260 baseline
  (0 of 1,446 moved); `bin/fuzz.php 20261005 50` and three text seeds of
  400 rounds, every `Valid` put to `c2patool` (0.27.22 and 0.28.1, or the
  text build for text).
- Decided by Maurice: none beyond SPEC-060's approved decisions.

## 2026-10-07 — A review of plain text; SPEC-060 amendment 2 (step 269)
- Model: Claude Opus 5.5, Claude Code CLI (one review subagent, read-only)
- Asked: "kan je de wijzigingen nogmaals testen en ook goed reviewen"; then
  "akkoord met amendement 2".
- Produced: SPEC-060 amendment 2 (A–E) and its Traceability;
  `src/Container/SelectorReader.php` (per-stretch decoding, a failed match an
  error, at least 4 bytes buffered); the unknown-format message in
  `src/Verifier/Verifier.php`; nine tests in `PlainTextTest.php`; README,
  `docs/comparison.md`; `notes/step-269-text-review.md`; rows in `NOTES.md`
  and `docs/milestones.md`.
- Measured: `composer check` (910) on PHP 8.5, and the suite on 8.3 before
  the amendment; the new tests red first (AC15 15.8 s, AC10's message; the
  piece-size test red with the fix reverted); the reviewer's differential
  scripts (0 mismatches after the fix); the oracle comparison (40 of 48
  equal, the 8 named); fuzzing and the corpus as in the note.
- Decided by Maurice: amendment 2.

## 2026-10-07 — The check before 0.5.0, and the release commit (step 270)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, begin met de controle voor 0.5.0".
- Produced: CHANGELOG (`0.5.0 — 2026-10-07`), README (`v0.5.0`, coming from
  `0.4.x`, the fuzzing figure), `docs/comparison.md` (fuzzing for 0.5.0);
  `notes/step-270-pre-release-0.5.0.md`; a row in `NOTES.md`.
- Measured: `php bin/spec-check.php`, `php bin/api-check.php`,
  `git diff v0.4.0` on the surface and the status codes,
  `php bin/package-check.php`, `composer check`; `bin/fuzz.php 20261005 60`
  in this tree and in a `v0.4.0` worktree over the same files, and every
  `Valid` put to `c2patool` 0.27.22 and 0.28.1.
- Decided by Maurice: the next version is 0.5.0.

## 2026-10-07 — 0.5.0 released (step 271)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push en zet de tag v0.5.0".
- Produced: the annotated tag `v0.5.0` on `56ca6d2`, pushed; a row in
  `NOTES.md`.
- Measured: the release commit's `git archive` installed as a Composer path
  package, every signed fixture `Valid` and `Trusted` (the text with
  `--text`); CI run 37591487005 on `56ca6d2` and run 37591685541 on the tag,
  green; the GitHub archive (393 files, as `git archive v0.5.0`);
  Packagist's metadata (`v0.5.0` at `56ca6d2`); a fresh
  `composer require provemark/c2pa-verifier:^0.5`, retried every 30 s with
  an empty cache, installed `v0.5.0` at 08:16 UTC.
- Decided by Maurice: push, tag after a green CI.

## 2026-10-07 — Two records put right (step 272)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: from a session on the book: "moet er niet wat veranderen bij de
  echte verifier vanwege die nieuwe c2patool of niet?", then "ja, werk punt
  1 en 2 bij".
- Produced: `notes/step-193-fragments-on-0.28.1.md` header corrected;
  `docs/conformance.md`, "Outside the catalogue": a second obligation not
  met, §15.10.3.2.3 for version 1 claims; `notes/step-272-oracle-version-and-v1-actions.md`;
  a row in `NOTES.md`.
- Measured: `bin/c2pa-verify` on the church fixture (`Valid`); `c2patool`
  0.27.22 and 0.28.1 with and without `strict_v1_validation`;
  `Dawn-Technology/c2pa-ts` at `653f2bf` in Node, with and without a
  one-line fallback; `c2patool` trust sidecars by name (an empty settings
  file beside the list). Reasoned: from `Cargo.lock` at `v0.28.0` and
  `v0.28.1`, and from `c2pa-rs` 0.91.1 `verify_actions` and `c2patool`
  `apply_trust_sidecars`; that the release binary used the lock.
- Decided by Maurice: correct both records.

## 2026-10-08 — An expired trust anchor: measured, amendment, tests red (step 273)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "je hebt wat gekregen via de Drupal repo, is dit het?" (a private
  report that an expired trust anchor still vouches), then "akkoord, begin
  met de meting", "akkoord, schrijf amendement 7 uit" (it is amendment 5)
  and "akkoord, amendement 5 bevestigd".
- Produced: SPEC-014 amendment 5, AC12 and its Traceability row, the open
  question answered; `bin/make-anchor-variants.php`; fixtures under
  `tests/Fixtures/trust/anchor/` and `tests/Fixtures/c2patool/anchor/`;
  `tests/Unit/Trust/AnchorValidityTest.php`;
  `notes/step-273-anchor-validity.md`; a row in `NOTES.md`.
- Measured: six probes signed by `c2patool` 0.27.22 with a throwaway PKI,
  judged by 0.27.22, 0.28.1 and `bin/c2pa-verify`; `vendor/bin/pest
  tests/Unit/Trust/AnchorValidityTest.php` (6 failed, 2 passed);
  `composer check` (8 failed, 910 passed: the six, and two writers tests
  that fail on a clean `HEAD` because Adobe's Lightroom signer expired on
  2026-10-07). Reasoned: from `c2pa-rs` 0.91.1
  `certificate_trust/openssl.rs` and `rust_native.rs`.
- Decided by Maurice: amendment 5 (the anchor judged at the leaf's time).

## 2026-10-08 — Adobe's Lightroom signer expired (step 274)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met 274" (the two tests found red in step 273),
  then "akkoord, amendement 4 bevestigd".
- Produced: `tests/Pest.php` (`SPEC013_WRITERS_TSA_NOT_CONFIGURED`),
  `tests/Unit/Verifier/IngredientDeltasTest.php` (AC3's settings),
  SPEC-020 amendment 4, `notes/step-274-lightroom-signer-expired.md`, a
  row in `NOTES.md`.
- Measured: `bin/c2pa-verify` on the Lightroom file without settings and
  with two DigiCert settings files; `c2patool` 0.28.1 on it; the two
  tests on a clean `HEAD` (`git stash`, 2 failed); a scratch scan of every
  signed fixture's signer `notAfter`; `composer check` (6 failed, 912
  passed).
- Decided by Maurice: SPEC-020 amendment 4.

## 2026-10-08 — Amendment 5 built; DigiCert's root as the fixture (step 275)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, (a) en begin met 275" (push later, together), then
  "akkoord, (A)" (DigiCert's self-signed root in the fixtures) and
  "akkoord, amendementen bevestigd".
- Produced: `src/Trust/ChainCheck.php`; `digicert-trusted-root-g4.pem`
  and six settings files that embed it; SPEC-017 amendment 7, SPEC-031
  amendment 4, SPEC-029 amendment 3; comments in four test files, one
  test renamed, `tests/Fixtures/trust/README.md`;
  `notes/step-275-anchor-validity-built.md`; a row in `NOTES.md`.
- Measured: a scratch corpus run (729 files × no settings and 63
  settings files) before the fix, after it, and after the fixture change;
  `bin/fuzz.php 20261005 60` before and after; `c2patool` 0.27.22 and
  0.28.1 on `boxhash.jpg`; `openssl verify -partial_chain -attime` on its
  token's chain; `composer check` (918 passed). Reasoned: from `c2pa-rs`
  0.91.1 `time_stamp/verify.rs` and `certificate_trust_policy.rs`, and
  the OpenSSL strings in the 0.28.1 binary, which backend it uses.
- Decided by Maurice: push later with the rest (a); the self-signed root
  in the fixtures (A); the three amendments.

## 2026-10-08 — Trusted only from the active manifest (step 276)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met 276" (the related point of the private
  report), "akkoord, (2)" (align the rule with c2pa-rs rather than only
  pin it) and "akkoord, amendement 6 bevestigd".
- Produced: SPEC-014 amendment 6 and an AC9 case,
  `src/Report/ValidationResult.php`, a test in
  `tests/Unit/Trust/ChainCheckTest.php`,
  `notes/step-276-trusted-from-the-active-manifest.md`, a row in
  `NOTES.md`.
- Measured: the new test red (1 failed), then `composer check` (919
  passed); the scratch corpus run (729 files × no settings and 63
  settings files) against step 275's: 0 of 45,927 reports differ.
  Reasoned: from `c2pa-rs` 0.91.1 `validation_results.rs`, and from
  `Verifier.php` and `IngredientManifestCheck.php`, why it was not
  reachable.
- Decided by Maurice: option (2) and amendment 6.

## 2026-10-08 — The check before 0.5.1 and the release commit (step 277)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met de controle vóór de release".
- Produced: `CHANGELOG.md` (0.5.1), `README.md`, `SECURITY.md`,
  `docs/comparison.md`, `notes/step-277-pre-release-0.5.1.md`, a row in
  `NOTES.md`.
- Measured: `php bin/spec-check.php`; `composer check` (919 passed);
  `php bin/api-check.php`; `git diff v0.5.0` on the surface and the status
  codes; `php bin/package-check.php`; `bin/fuzz.php 20261005 60` in a
  `v0.5.0` worktree and in this tree; the suspects through `c2patool`
  0.27.22, 0.28.1 and the text-enabled 0.28.1.
- Decided by Maurice: none in this step (the release itself waits).

## 2026-10-08 — 0.5.1 released (step 278)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en tag na groene CI".
- Produced: pushed `main` (steps 272–277), the annotated tag `v0.5.1` on
  `3b82655`; a row in `NOTES.md`.
- Measured: CI run 37824436105 (8 jobs green) and the tag's run
  37824712677 (green); Packagist's metadata (`v0.5.1` at `3b82655`); a
  fresh `composer require provemark/c2pa-verifier:^0.5` with an empty
  Composer home installed `v0.5.1`; its `c2pa-verify` on two anchor probes
  (`Trusted`, `Valid`).
- Decided by Maurice: push, and tag after a green CI.

## 2026-10-08 — A status for every open question (step 279)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "maar waarom was dit niet eerder ontdekt?", then "akkoord, begin
  met de 27 open vragen" and "akkoord, begin met 1, dan 2, dan 3".
- Produced: a status line under each of the 27 open non-blockers in ten
  specs; `notes/step-279-open-questions.md`; a row in `NOTES.md`.
- Measured: `c2patool` 0.27.22 and 0.28.1 signing a version 2 claim with
  the `c2pa.actions` label (both rewrite it to `c2pa.actions.v2`); the
  three verifiers on those files (`Valid`, untrusted, in each); the
  fixtures and notes each answered question points at. Reasoned: from
  `c2pa-rs` 0.91.1 `claim.rs` `verify_actions` and `assertion.rs`
  `assertions_eq`, and from `ChainCheck` and `SignedData`.
- Decided by Maurice: mark every open question (1), then a release-check
  rule (2), then the re-signed probe (3).

## 2026-10-08 — Step 279 extended to all 175 open questions
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, breid stap 279 uit naar alle 175", after the first pass
  turned out to have counted only the 27 written `- Non-blocker`.
- Produced: 147 more status lines in 51 specs (one in SPEC-020 corrects
  its question's claim about `docs/comparison.md`); the step 279 note and
  its `NOTES.md` row rewritten for the whole count.
- Measured: a SHA-1 self-signed trust anchor (throwaway keys, deleted)
  through `c2patool` 0.27.22 and 0.28.1, `bin/c2pa-verify` and `openssl
  verify -x509_strict`: `Trusted`, `Trusted`, `Trusted`, OK. Read: the
  notes and amendments each answered question points at (steps 78, 110,
  158, SPEC-029's criteria), and `docs/comparison.md` for every status
  that says something is named there.
- Decided by Maurice: extend step 279 to every open question.

## 2026-10-08 — Open questions need a status (step 280)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf amendement 2 uit", then "akkoord, amendement 2
  bevestigd".
- Produced: SPEC-000 AC12 and amendment 2 with its Traceability row;
  `specCheckOpenQuestions()` in `bin/spec-check.php`; the fixture tree
  `tests/Fixtures/spec-check/open-question-without-status/`; a test in
  `tests/Unit/SpecCheckTest.php`; `notes/step-280-open-questions-need-a-status.md`;
  a row in `NOTES.md`.
- Measured: the new test red (1 failed, 13 passed), then green;
  `php bin/spec-check.php` on the repository (OK) and with one SPEC-048
  status line removed (one finding); `composer check` (920 passed).
- Decided by Maurice: SPEC-000 amendment 2.

## 2026-10-08 — The version 1 actions label, measured (step 281)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met 281", "akkoord, (B)" (a fixture and
  a test, not only a note) and "akkoord, amendement 6 bevestigd".
- Produced: `bin/make-actions-label-variants.php`;
  `tests/Fixtures/actions-label/` (three PNGs, the public throw-away root,
  its settings, a README) and `tests/Fixtures/c2patool/actions-label/`;
  SPEC-018 amendment 6, AC7 (corrected once: the fault's url) and its
  Traceability row, the open question's status; a test in
  `tests/Unit/Manifest/ActionsCheckTest.php`;
  `notes/step-281-actions-v1-label.md`; a row in `NOTES.md`.
- Measured: `c2patool` 0.27.22 and 0.28.1 signing the v1 label (both
  rewrite it); the three probes through both versions and
  `bin/c2pa-verify`; the test red with `isActionsLabel()` mutated, green
  restored; `composer check` (923 passed); `bin/package-check.php`.
  Reasoned: from `c2pa-rs` 0.91.1 `claim.rs` and `assertion.rs`.
- Decided by Maurice: option (B) and amendment 6.

## 2026-10-08 — No advisory while there are no users (step 282)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik weet niet of ik dat moet plaatsen er zijn nog geen
  gebruikers", then "akkoord, (A) en zet de beleidsregel in SECURITY.md".
- Produced: the draft advisory closed unpublished (`gh api`, state
  `closed`); a paragraph under *Reporting* in `SECURITY.md`; a row in
  `NOTES.md`.
- Measured: Packagist's stats (2,007 downloads, all this month, 593
  today; one dependent) and the plugin directory's API (0 active installs
  reported, 626 downloads). Reasoned: that most downloads are this
  project's own CI runs.
- Decided by Maurice: close the draft (A), and publish advisories only
  once there are users outside the project.

## 2026-10-08 — The trust matrix, and SPEC-014 amendment 7 (steps 283–284)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "hoe staan we ervoor nu. Er zijn steeds fixes nodig voor de
  verifier. Wat adviseer je te doen", then "akkoord, bouw de generator en
  doe de eerste meting", "akkoord, schrijf amendement 7 uit" and
  "akkoord, amendement 7 bevestigd".
- Produced: `bin/make-trust-matrix.php` (matrix and fixture modes);
  SPEC-014 amendment 7, AC13 and its Traceability row; the fixtures
  `tests/Fixtures/trust/key-usage/` and `tests/Fixtures/c2patool/key-usage/`;
  `tests/Unit/Trust/KeyUsageIssuerTest.php`; `src/Trust/ChainCheck.php`;
  `SECURITY.md` (the twentieth case), CHANGELOG *Unreleased*, the README's
  count; `notes/step-283-trust-matrix.md`; two rows in `NOTES.md`.
- Measured: the matrix (42 probes) through `c2patool` 0.27.22 and 0.28.1,
  `openssl verify -x509_strict -partial_chain` and `bin/c2pa-verify`,
  before and after the change; the 53 bundled anchors' keyUsage; the
  tests red (3 failed, 1 passed), then `composer check` (927 passed);
  the corpus (735 files, no settings and 67 settings files) before and
  after; the fuzz seed before and after. Reasoned: from `c2pa-rs` 0.91.1
  `certificate_trust/openssl.rs` (`X509_V_FLAG_X509_STRICT`).
- Decided by Maurice: the consolidation plan, the generator, and
  amendment 7.

## 2026-10-08 — The check before 0.5.2 and the release commit (step 285)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, (a), begin met de controle vóór 0.5.2".
- Produced: `CHANGELOG.md` (0.5.2), `README.md`, `SECURITY.md`,
  `docs/comparison.md`, `notes/step-285-pre-release-0.5.2.md`, a row in
  `NOTES.md`.
- Measured: `php bin/spec-check.php`; `composer check` (927 passed);
  `php bin/api-check.php`; `git diff v0.5.1` on the surface and the status
  codes; `php bin/package-check.php`; `bin/fuzz.php 20261005 60` in a
  `v0.5.1` worktree and in this tree; the suspects through `c2patool`
  0.27.22, 0.28.1 and the text-enabled 0.28.1.
- Decided by Maurice: release now, as the rule for a wrong `Trusted` asks
  (option a).

## 2026-10-08 — CI red on 0.5.2's commits: helper names (step 286)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en tag na groene CI" — the CI was red, so no tag.
- Produced: the helpers of `bin/make-trust-matrix.php` and
  `bin/make-actions-label-variants.php` prefixed (`tm…`, `al…`), two unused
  ones removed; a row in `NOTES.md`.
- Measured: CI run 37837257589 (`composer check` failed on PHP 8.3, 8.4
  and 8.5 with two PHPStan errors in `make-signature-vectors.php`); the
  same two errors from PHPStan in Docker `php:8.3-cli` on `953e32b`, none
  locally on macOS and none in Docker after the rename; the trust matrix
  rerun (the same two stricter-by-design differences); `composer check`.
- Decided by Maurice: none yet; the push of this fix waits for his word.

## 2026-10-08 — 0.5.2 released (step 287)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 91ddeaf en tag na groene CI".
- Produced: `91ddeaf` pushed; the annotated tag `v0.5.2` on it; a row in
  `NOTES.md`.
- Measured: CI run 37837792899 (8 jobs green) and the tag's run
  37838044207 (green); Packagist's metadata (`v0.5.2` at `91ddeaf`); a
  fresh `composer require provemark/c2pa-verifier:^0.5` with an empty
  Composer home installed `v0.5.2`; its `c2pa-verify` on the three
  key-usage probes (`Trusted`, `Valid`, `Valid`).
- Decided by Maurice: push, and tag on `91ddeaf` after a green CI.

## 2026-10-08 — SPEC-061, the trust matrix as a drift alarm (step 288)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 22f06dd en begin met SPEC-061", "akkoord, SPEC-061
  goedgekeurd met de voorstellen", "akkoord, (a), schrijf amendement 1 uit"
  and "akkoord, amendement 1 bevestigd".
- Produced: `specs/SPEC-061-trust-matrix.md` (drafted, approved, amendment
  1, implemented); `tests/Fixtures/trust/chain-matrix/` (42 probes, their
  anchors and settings, a README with every judge's answer) and
  `tests/Fixtures/c2patool/chain-matrix/`; `tests/Unit/Trust/TrustMatrixTest.php`;
  a row in `docs/milestones.md`; step 283's note corrected; a row in
  `NOTES.md`.
- Measured: the tests red without fixtures (4 failed); the generator's
  first fixture run refused (the probe names passed as one argument) and
  `tests/Fixtures/c2patool/matrix/` found taken, nothing overwritten
  (`git status` clean); the fixtures built (no private key, 2.3 MB); AC4
  red on `leaf-ku-cert-sign`, then green with amendment 1; the alarm red
  with amendment 7 undone in `ChainCheck` (2 failed), restored;
  `composer check` (931 passed).
- Decided by Maurice: SPEC-061 with the proposals, amendment 1 option (a).

## 2026-10-09 — The timestamp matrix, and SPEC-017 amendment 8 (steps 289–290)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, morgen beginnen we met de TSA-matrix. Het is nu
  morgen", "akkoord, bouw de generator en doe de eerste meting",
  "akkoord, (a), schrijf het amendement uit" and "akkoord, amendement 8
  bevestigd".
- Produced: `bin/make-tsa-matrix.php` (matrix and fixture modes);
  SPEC-017 amendment 8, AC14 and its Traceability row;
  `src/Timestamp/TimestampCheck.php` (`judge()` and `checkHeader()` take
  the claim's version); the fixtures `tests/Fixtures/timestamp/tsa-profile/`
  and `tests/Fixtures/c2patool/tsa-profile/`;
  `tests/Unit/Timestamp/TsaProfileTest.php`; a row in `docs/comparison.md`;
  CHANGELOG *Unreleased*; `notes/step-289-tsa-matrix.md`; two rows in
  `NOTES.md`.
- Measured: which TSA leaves `openssl ts -reply` signs with (only the
  critical timeStamping EKU); the matrix (22 probes) through `c2patool`
  0.27.22 and 0.28.1, `openssl ts -verify` and `bin/c2pa-verify`; 0.28.1
  on the three off-profile TSAs without settings and with `verify_trust:
  false`; the tests red (4 failed), then green; the corpus (781 files, 113
  settings files) and the fuzz seed before and after; PHPStan on macOS and
  in Docker `php:8.3-cli`; `composer check` (936 passed). Reasoned: from
  `c2pa-rs` 0.91.1 `crypto/time_stamp/verify.rs`,
  `crypto/cose/certificate_profile.rs` and `claim.rs`.
- Decided by Maurice: the TSA matrix first; follow `c2patool` (a);
  amendment 8.

## 2026-10-09 — No duplicate global functions in bin/ (step 291)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, (b), push 04408c0 en begin met de test", then
  "akkoord, amendement 4 bevestigd".
- Produced: SPEC-023 amendment 4, AC9 and its Traceability row;
  `tests/Unit/BinFunctionNamesTest.php`; the colliding helpers of 14
  builders renamed with a prefix per script (`ab`, `nh`, `pf`, `s44`, `sv`,
  `ne`, `s36`, `s38`, `s40`, `ah`, `cbv`, `clm`, `cos`, `jbf`); a row in
  `NOTES.md`.
- Measured: the test red (37 colliding names), then green; string callables
  checked (one, `array_map('imCbor', …)`, renamed with its function);
  `php -l` on every script; PHPStan on macOS and in Docker `php:8.3-cli`
  (0 errors); `composer check` (938 passed). Not run: the renamed builders
  themselves, since they write into `tests/Fixtures`.
- Decided by Maurice: amendment 4.

## 2026-10-09 — The TSA's extended key usage, measured (step 292)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ga maar verder het staat in het geheugen wat je moet doen", then
  "akkoord" on the proposal to measure the TSA leaf's EKU variants.
- Produced: `bin/make-tsa-matrix.php` with a `sign => cms` route and seven
  probes (`control-cms` and six EKU variants);
  `notes/step-292-tsa-eku.md`; a row in `NOTES.md`.
- Measured: CI run 37887980768 green on `ee27f93`; in a scratch directory,
  `openssl ts -reply` refusing a TSA leaf with `timeStamping,emailProtection`
  and `openssl cms -sign -cades -econtent_type id-smime-ct-TSTInfo` signing
  it, its control verifying; `php bin/make-tsa-matrix.php <scratch>
  <c2patool-0.28.1> <c2patool-0.27.22>` (29 probes, both c2patool versions,
  `openssl ts -verify`, `bin/c2pa-verify`); `composer check` (938 passed);
  PHPStan in Docker `php:8.3-cli` (no errors).
- Reasoned: RFC 3161 §2.3 (one EKU, `timeStamping`, critical);
  `CertificateProfileCheck::ekuFaults()` does not look at criticality.
- Decided by Maurice: measure the EKU variants this way (akkoord).

## 2026-10-09 — SPEC-062 drafted (step 293)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en schrijf de spec als draft".
- Produced: `f13d9db` (step 292) pushed; `specs/SPEC-062-tsa-matrix.md`
  (status `draft`); rows in `NOTES.md` and `docs/milestones.md`.
- Measured: `php bin/spec-check.php` (62 specs, SPEC-062 draft). The code
  differences AC4 names are read from step 292's run of the generator.
- Reasoned: the shape follows SPEC-061; AC2 rests on 0.28.1 alone because
  0.27.22 does not read `trust.anchors`.
- Decided by Maurice: push step 292; draft the spec.

## 2026-10-09 — SPEC-062 approved and built (step 294)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd zoals voorgesteld".
- Produced: SPEC-062 `approved`, then `implemented` with its Traceability
  and a status line on each open question;
  `tests/Unit/Timestamp/TsaMatrixTest.php`; the 29 probes under
  `tests/Fixtures/timestamp/tsa-matrix/` with a README and both `c2patool`
  versions' answers under `tests/Fixtures/c2patool/tsa-matrix/`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: the tests red without fixtures (5 failed); `php
  bin/make-tsa-matrix.php <scratch> <c2patool-0.28.1> <c2patool-0.27.22>
  tsa-matrix <29 probes>` (the same table as step 292); the tests green (5
  passed); with SPEC-017 amendment 8 switched off in `TimestampCheck` the
  alarm red (2 failed), the file restored; `composer check`.
- Decided by Maurice: SPEC-062 approved, every open question as proposed.

## 2026-10-09 — The fuzzer with trust settings (step 295)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en begin met de fuzzer", then "akkoord" on the proposal.
- Produced: `98cc17b` and `ccf3101` pushed; `bin/fuzz.php` with `--trust`
  (pairs of a file and a settings file, an unmutated baseline per pair,
  `RAISED` findings, the settings path on every line);
  `notes/step-295-fuzz-with-trust.md`; a row in `NOTES.md`.
- Measured: `php bin/fuzz.php 20261005 60 <out>` before and after (the same
  122 suspects); `php bin/fuzz.php 20261005 60 <out> --trust` and `php
  bin/fuzz.php 20261009 200 <out> --trust` (0 faults, 0 raised, 53 and 163
  suspects); every suspect judged by `c2patool` 0.28.1 with the same
  settings (the text suspect by the text-enabled build, with `--text`
  here): 216 of 216 the same state; `composer check` (943 passed); PHPStan
  in Docker `php:8.3-cli`.
- Reasoned: random mutations break the hash or the signature first; the
  unprotected header is where trust can move without breaking either.
- Decided by Maurice: the `--trust` mode as proposed; the unprotected
  header as a separate step.

## 2026-10-09 — Fuzzing the COSE unprotected header (step 296)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en werk stap 296 uit", then "akkoord".
- Produced: `1dc0c68` pushed; `bin/fuzz.php` with the kinds `unprot1` and
  `unprot8` under `--trust`, and their suspect rule;
  `notes/step-296-fuzz-unprotected-header.md`; a row in `NOTES.md`.
- Measured: `php bin/fuzz.php 20261005 60 <out>` (unchanged, 122
  suspects); `php bin/fuzz.php 20261005 60 <out> --trust` and `php
  bin/fuzz.php 20261009 200 <out> --trust` (0 faults, 0 raised, 90 and 337
  suspects); every suspect judged by `c2patool` 0.28.1 with the same
  settings on the state and the `timeStamp.*` codes (427, none more
  lenient here); each flip located in the token with `openssl asn1parse`;
  `composer check` (943 passed); PHPStan in Docker `php:8.3-cli`.
- Reasoned: from step 290, why version 1 claims differ.
- Decided by Maurice: the step as proposed; the note kept to this
  verifier's side.

## 2026-10-09 — One random stream per fuzzed file (step 297)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, doe dat" (soften step 296's note, push, propose ISOBMFF
  fuzzing), then "ja" to steps 297 and 298 as proposed.
- Produced: step 296's note kept to this verifier's side, amended and
  pushed (`b87fcf9`); `bin/fuzz.php` seeded per file;
  `notes/step-297-fuzz-seed-per-file.md`; a row in `NOTES.md`.
- Measured: a replay and a subset run compared by name; the new baseline
  (`php bin/fuzz.php 20261005 60 <out>`, 126 suspects) judged by `c2patool`
  0.28.1 and 0.27.22; `--trust` with seeds 20261005 × 60 and 20261009 ×
  200 judged by 0.28.1 under the same settings; the FLAC case located (the
  store's description-box toggles `03` → `02`) and probed on JPEG, PNG and
  FLAC with toggles `01`, `02`, `07`, `0b` and `13` on every description
  box; `composer check` (943 passed); PHPStan in Docker.
- Reasoned: SPEC-005 already asks for Requestable; the parser never reads
  it.
- Decided by Maurice: steps 297 and 298 as proposed.

## 2026-10-09 — Requestable enforced (SPEC-005 amendment 2, step 298)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 298", then "ok, wacht maar op
  de meting".
- Produced: `240e3a5` pushed; SPEC-005 amendment 2, AC18 and its
  Traceability row; two AC18 tests in `tests/Unit/Jumbf/JumbfParserTest.php`;
  the Requestable check in `src/Jumbf/JumbfParser.php`; a CHANGELOG entry
  under *Unreleased*; `notes/step-298-requestable.md`; a row in `NOTES.md`.
- Measured: the AC18 tests red (2 failed), then green; every fixture (829)
  under no settings and every settings file (142 modes), before (a
  worktree of `240e3a5` with its own `vendor/`) and after: 0 of 117,718
  runs moved; `bin/fuzz.php` with step 297's three seed runs, compared by
  name; `composer check` (945 passed); PHPStan in Docker `php:8.3-cli`.
- Decided by Maurice: the fix and amendment 2 as proposed.

## 2026-10-09 — ISOBMFF in the fuzzer (step 299)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push, (a), en begin met stap 299", then "ok, wacht maar op de
  meting".
- Produced: `5082d13` pushed; `bin/fuzz.php` with the ISOBMFF extensions,
  the `ftyp` branch and the ISOBMFF sets; `notes/step-299-fuzz-isobmff.md`;
  a row in `NOTES.md`.
- Measured: `php bin/fuzz.php 20261005 60 <out>` (238 suspects, judged by
  `c2patool` 0.28.1 and 0.27.22); `--trust` with seeds 20261005 × 60 and
  20261009 × 200 (judged by 0.28.1 under the same settings, none more
  lenient here); the deprecation traced to `Certificate::__construct()`
  with an error handler; `composer check` (945 passed); PHPStan in Docker.
- Reasoned: from `OcspCheck::matching()`, what a wrong serial does to a
  stapled OCSP response.
- Decided by Maurice: step 298 recorded as a change, not as a security
  finding, and released with 0.5.3 (choice (a)); this step as proposed.

## 2026-10-09 — A PHP notice while verifying is a fault (step 300)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 300" (the order: notices as
  faults, then measure negative serials, then the fix).
- Produced: `e7a9824` pushed; an error handler in `bin/fuzz.php`;
  `notes/step-300-fuzz-notices-are-faults.md`; a row in `NOTES.md`.
- Measured: `php bin/fuzz.php 20261005 60 <out>` (1 fault, exit 1, the
  suspects the same by name); `--trust` with seeds 20261005 × 60 and
  20261009 × 200 (0 faults, the suspects the same by name); `composer
  check` (945 passed); PHPStan in Docker.
- Decided by Maurice: the three steps in this order.

## 2026-10-09 — Negative and zero certificate serials, measured (step 301)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 301".
- Produced: `5b88f07` pushed; `notes/step-301-negative-serial-measured.md`;
  a row in `NOTES.md`. The generator change (a serial per certificate and
  three probes) was measured and set aside for step 302.
- Measured: `openssl x509 -set_serial` with `-12345`, `0` and
  `-0x0FDB19DB89FA0E`; `php bin/make-trust-matrix.php <scratch>
  <c2patool-0.28.1> <c2patool-0.27.22>` with the three probes;
  `bin/c2pa-verify` and `c2patool` 0.28.1 on their `cert_serial_number`; a
  `revoked` OCSP response from `openssl ocsp` for a leaf with serial 1 and
  one with a negative serial, judged by `OcspCheck::check()`; `composer
  check` (945 passed).
- Reasoned: from `Der::integer()`, why the response is unreadable.
- Decided by Maurice: none in this step.

## 2026-10-09 — A certificate serial number is a positive integer (step 302)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "A, push en begin met stap 302".
- Produced: `0ed5f45` pushed; SPEC-015 amendment 7 and AC12, SPEC-061
  amendment 2; `src/Support/Bytes.php`, `src/Trust/Certificate.php`,
  `src/Trust/CertificateProfileCheck.php`, `src/Trust/ChainCheck.php`;
  `bin/make-trust-matrix.php` with a serial per certificate and three
  probes; their fixtures and `c2patool` answers in `chain-matrix`;
  `tests/Unit/Trust/SerialNumberTest.php`; `TrustMatrixTest.php` (45
  probes, three stricter); `docs/comparison.md`; the folder's README; the
  CHANGELOG; `notes/step-302-positive-serial.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the tests red (4 failed), then green (8 passed); the corpus
  (832 files × 145 settings modes, before and after: 291 of 120,640 runs
  moved, all the three probes); `bin/fuzz.php` with the three seed runs
  (0 faults, the suspects the same by name); `composer check` (949
  passed); PHPStan in Docker.
- Decided by Maurice: refuse serials that are not positive (choice A),
  not read them signed.

## 2026-10-09 — Every fixture under the settings that make it Trusted (step 303)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en begin met de fuzz-ronde op tekst, audio en GIF", then,
  after the measured correction that those folders hold few signed files,
  "akkoord, begin met stap 303".
- Produced: `0a8e617` pushed; `bin/fuzz.php` pairing each fixture with the
  settings that make it `Trusted`; `notes/step-303-fuzz-trusted-pairs.md`;
  a row in `NOTES.md`.
- Measured: which fixtures are `Trusted` under which settings (step 302's
  corpus run); `php bin/fuzz.php 20261005 60 <out>` (unchanged);
  `--trust` with seeds 20261005 × 60 (twice) and 20261009 × 200; every
  suspect judged by `c2patool` 0.28.1 under the same settings; the two
  lenient cases judged by 0.27.22 too and located with `openssl
  asn1parse`; `composer check` (949 passed); PHPStan in Docker.
- Decided by Maurice: this step instead of a round on text, audio and GIF
  only.

## 2026-10-09 — The leaf's RSASSA-PSS parameters, measured (step 304)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 304".
- Produced: `ea1a15d` pushed; `notes/step-304-pss-parameters-measured.md`;
  a row in `NOTES.md`. The generator change (nine PSS probes) was
  measured and set aside for the fix.
- Measured: `php bin/make-trust-matrix.php <scratch> <c2patool-0.28.1>
  <c2patool-0.27.22>` with the nine probes; both `c2patool` versions,
  `openssl verify` and `bin/c2pa-verify` on each, with their failure
  explanations.
- Reasoned: from `c2pa-rs` 0.91.1 `src/crypto/cose/certificate_profile.rs`.
- Decided by Maurice: none in this step.

## 2026-10-09 — RSASSA-PSS parameters in the leaf's profile (step 305)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, weigeren in beide gevallen, push en begin met stap 305",
  then "ok, wacht maar op de meting" and "duurt lang".
- Produced: `ad629d5` pushed; SPEC-015 amendment 8 and AC13, SPEC-061
  amendment 3; `src/Trust/CertificateExtensions.php`,
  `src/Trust/CertificateProfileCheck.php`; `bin/make-trust-matrix.php` with
  nine PSS probes; their fixtures and `c2patool` answers in `chain-matrix`;
  `tests/Unit/Trust/PssParametersTest.php`; `TrustMatrixTest.php` (54
  probes, two more stricter); `docs/comparison.md`; the folder's README;
  the CHANGELOG; `notes/step-305-pss-parameters.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the tests red (5 failed), then green (8 passed); the corpus
  (841 files × 154 settings modes, before and after: 770 runs moved, all
  new probes); `bin/fuzz.php` without settings and with `--trust` on two
  seeds, every suspect judged by `c2patool` 0.28.1 (none more lenient);
  `composer check` (953 passed); PHPStan on macOS and in Docker.
- Decided by Maurice: refuse the defaulted MGF1 under a SHA-256 PSS hash,
  and refuse two copies of the algorithm that differ.

## 2026-10-09 — The check before 0.5.3 (step 306)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid 0.5.3 voor en bekijk in welke repos deze verifier wordt
  gebruikt", then "Het gaat er vooral om dat mijn plugins de nieuwste
  krijgen".
- Produced: CHANGELOG `0.5.3 — 2026-10-09`; README `v0.5.3`;
  `docs/comparison.md`; `notes/step-306-pre-release-0.5.3.md`; a row in
  `NOTES.md`.
- Measured: `php bin/spec-check.php`; `composer check` (953 passed);
  PHPStan in Docker; `php bin/api-check.php`; `git diff v0.5.2` on the
  surface and the status codes; `php bin/package-check.php`;
  `bin/fuzz.php` with today's fuzzer and fixtures in a worktree at
  `v0.5.2` and in this tree; Packagist's dependents; `gh search code` for
  the package name and the namespace; each provemark repository's
  `composer.json`.
- Decided by Maurice: prepare 0.5.3 so that the plugins get it.

## 2026-10-09 — 0.5.3 released (step 307)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push, tag v0.5.3 en houd PSS onder Changed".
- Produced: `4d526ad` pushed; annotated tag `v0.5.3`, pushed; a row in
  `NOTES.md`.
- Measured: CI run 37897772341 on `4d526ad` and 37897950644 on the tag,
  both green; Packagist's metadata (`v0.5.3` at `4d526ad`); a fresh
  `composer require provemark/c2pa-verifier:^0.5` in an empty directory
  with an empty cache, and `vendor/bin/c2pa-verify` on three trust-matrix
  probes.
- Decided by Maurice: release 0.5.3; the RSASSA-PSS findings stay under
  *Changed*, not *Security*.

## 2026-10-09 — Reading C2PA 2.4 §14.1 to §14.4 (step 308)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is het een goed idee om de nieuwste c2pa spec naast de verifier
  te leggen", "zoek op wat de nieuwste versie is", then "push en begin met
  de leesronde van §14. Wat is die leesronde?" and "akkoord, begin met stap
  308".
- Produced: `8d48303` (demo) pushed; `docs/reading-c2pa-2.4.md` with the
  table for §14.1 to §14.4 and three candidates;
  `notes/step-308-reading-14-1-to-4.md`; a row in `NOTES.md`.
- Measured: the 2.4 page fetched once (SHA-256 recorded) and §14 cut out by
  heading; every fixture under no settings and each settings file (103,796
  runs) for the success codes §14.3.5 and §14.3.6 name; `git grep` for the
  section numbers this project cites; `composer check` (953 passed).
- Reasoned: from `CoseSign1`, `ValidationResult`, `ChainCheck`,
  `TrustAnchorSet`, `TimestampCheck` and the specs they name.
- Decided by Maurice: the reading round, §14 first.

## 2026-10-09 — Reading C2PA 2.4 §14.5 (step 309)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en begin met stap 309".
- Produced: `8a841f5` pushed; the §14.5 table and candidates C4 to C7 in
  `docs/reading-c2pa-2.4.md`; `notes/step-309-reading-14-5.md`; a row in
  `NOTES.md`.
- Measured: §14.5 cut out of the fetched 2.4 page by heading; `composer
  check` (953 passed). The RSA-1024 figures are the trust matrix's
  (step 283).
- Reasoned: from `CoseSign1`, `CertificateProfileCheck`, `ChainCheck`,
  `CertificateExtensions`, and `c2pa-rs` 0.91.1
  `src/crypto/cose/certificate_profile.rs`.
- Decided by Maurice: none in this step.

## 2026-10-09 — Unique IDs in a certificate, measured (step 310)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en begin met de probe voor C5".
- Produced: `a71ccef` pushed; `notes/step-310-unique-ids-measured.md`; C5 in
  `docs/reading-c2pa-2.4.md` brought up to the measurement; a row in
  `NOTES.md`. The generator change (three unique-ID probes) was measured
  and set aside for the fix.
- Measured: a standalone certificate with `subjectUniqueID` read by
  `openssl x509 -text` and accepted by `openssl verify`; `php
  bin/make-trust-matrix.php <scratch> <c2patool-0.28.1> <c2patool-0.27.22>`
  with the three probes (the first run refused for a wrong length, then
  fixed); 0.28.1's explanation; `composer check` (953 passed).
- Decided by Maurice: none in this step.

## 2026-10-09 — A signer certificate carries no unique IDs (step 311)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 311", then "ok, wacht maar op de
  meting".
- Produced: `f05e6b8` pushed; SPEC-015 amendment 9 and AC14, SPEC-061
  amendment 4; `src/Trust/CertificateExtensions.php`,
  `src/Trust/CertificateProfileCheck.php`; `bin/make-trust-matrix.php` with
  three unique-ID probes; their fixtures and `c2patool` answers in
  `chain-matrix`; `tests/Unit/Trust/UniqueIdTest.php`;
  `TrustMatrixTest.php` (57 probes); the folder's README; the CHANGELOG;
  `docs/reading-c2pa-2.4.md`; `notes/step-311-unique-ids.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: the tests red (3 failed), then green (6 passed); the corpus
  (844 files × 157 settings modes, before and after: 314 runs moved, all
  the two leaf probes); `bin/fuzz.php` without settings and with `--trust`
  on two seeds, every suspect judged by `c2patool` 0.28.1 (none more
  lenient); `composer check` (955 passed); PHPStan on macOS and in Docker.
- Decided by Maurice: the fix as proposed (the leaf only, as `c2patool`).

## 2026-10-09 — Reading the whole of C2PA 2.4 (step 312)
- Model: Claude Opus 5.5, Claude Code CLI, with ten parallel
  general-purpose subagents (Claude Opus 5.5) for the first draft of each
  pack.
- Asked: "heb je nu alles uit de c2pa specs gecontroleerd?", then "push en
  ik wil alles uit de spec in deze release. Dus alle paragrafen", then
  "akkoord, begin met stap 312".
- Produced: `5bebc0f` pushed; the remaining chapters cut into ten packs (a
  scratch directory); ten agent-drafted tables, checked and merged with §14
  into `docs/reading-c2pa-2.4.md`, with an overview and the thirteen
  candidates L1–L13; `notes/step-312-reading-the-whole-spec.md`; a row in
  `NOTES.md`.
- Prompts to the agents: one shared instruction (read-only on the
  repository; the §14 table format and verdicts; cite only tests and
  functions verified with grep; compare with `c2pa-rs` 0.91.1; label each
  candidate by risk; paraphrase, quote at most 15 words), and a pack and
  chapter list for each.
- Measured: the cited references (334, all present); ten random covered
  rows, five followed to the code; each "more lenient" candidate re-read
  in this verifier and in `c2pa-rs`; the verdict counts; `composer check`
  (955 passed). The agents themselves ran `bin/c2pa-verify` and
  `c2patool` on probe files in a scratch directory.
- Reasoned: the thirteen candidates, from the code on both sides.
- Decided by Maurice: read every chapter before 0.5.4, though the
  unique-ID fix (a wrong `Trusted` against `c2patool`) then waits longer
  than the patch-at-once rule says.

## 2026-10-09 — Probes for the assertion candidates (step 313)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 313".
- Produced: `54cce65` pushed; the measured table in
  `docs/reading-c2pa-2.4.md`; `notes/step-313-probes-for-assertions.md`; a
  row in `NOTES.md`. The probes, a throw-away hierarchy and a same-length
  edit-and-re-sign tool live in a scratch directory.
- Measured: a control and a re-signed control; nine probes signed by
  `c2patool` 0.28.1 (directly, or as a well-formed version then edited),
  each judged by `c2patool` 0.28.1 and 0.27.22 under the throw-away root and
  by `bin/c2pa-verify`; `c2patool`'s refusals to write the shapes.
- Decided by Maurice: none in this step.

## 2026-10-09 — Two timestamp tokens, measured (step 314)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 314".
- Produced: `39be89d` pushed; the measured table in
  `docs/reading-c2pa-2.4.md`; `notes/step-314-two-timestamp-tokens.md`; a
  row in `NOTES.md`. The generator change (a two-token option and two
  probes) was measured and set aside for the fix.
- Measured: `php bin/make-tsa-matrix.php <scratch> <c2patool-0.28.1>
  <c2patool-0.27.22>` with the two probes (the short-lived signer judged
  after it expired); `composer check` (955 passed).
- Decided by Maurice: none in this step.

## 2026-10-09 — Probes for the ISOBMFF and structure candidates (step 315)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met stap 315".
- Produced: `60b0a09` pushed; the measured table in
  `docs/reading-c2pa-2.4.md`; `notes/step-315-probes-for-structure.md`; a
  row in `NOTES.md`. Probes and tools (same-length edit, claim shrink,
  duplicate label) live in a scratch directory.
- Measured: an MP4 signed with `hash_alg: sha384` and its BMFF `alg`
  renamed; a `c2md` PNG; a PNG with a parent and the parent manifest
  appended; a fragmented stream from `ffmpeg` signed by `c2patool
  fragment`, its init segment alone with `count` renamed; an empty
  `claim_generator_info`; each tool's control first; all judged by
  `c2patool` 0.28.1 and 0.27.22 and `bin/c2pa-verify`.
- Decided by Maurice: none in this step.

## 2026-10-09 — A timestamp header holds one token (step 316, fix F1)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met F1", then "ok, wacht maar op de
  meting".
- Produced: `1184183` pushed; SPEC-017 amendment 9 (scope and AC8),
  SPEC-062 amendment 1; `src/Timestamp/TimestampCheck.php`;
  `bin/make-tsa-matrix.php` with a two-token option; two fixtures in
  `tsa-matrix` with both `c2patool` versions' answers; the AC8 test and
  `TsaMatrixTest.php` (31 probes); the folder's README; the CHANGELOG;
  `docs/reading-c2pa-2.4.md`; `notes/step-316-one-timestamp-token.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the tests red (3 failed), then green; the corpus (846 files ×
  159 settings modes, before and after: 318 runs moved, all the two
  probes); `bin/fuzz.php` without settings and with `--trust` on two seeds,
  every suspect judged by `c2patool` 0.28.1 (none more lenient); the rule
  found in §15.8.1.1 of the fetched specification; `composer check` (955
  passed); PHPStan in Docker.
- Decided by Maurice: the fix order F1–F5; this fix.

## 2026-10-09 — A BMFF hash's algorithm, and a merkle map's count (step 317, fix F2)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met F2".
- Produced: `a2ad9a4` pushed; SPEC-027 amendment 8 and AC9, SPEC-028
  amendment 2 and AC9; `src/Hash/BmffHashCheck.php`;
  `bin/make-bmff-probe-variants.php`; five fixtures in
  `tests/Fixtures/bmff-probes/` with a README and both `c2patool`
  versions' answers; `tests/Unit/Hash/BmffProbesTest.php`; the CHANGELOG;
  `docs/reading-c2pa-2.4.md`; `notes/step-317-bmff-alg-and-merkle-count.md`;
  a row in `NOTES.md`.
- Measured: the builder's run (each probe judged by both `c2patool`
  versions); the tests red (2 failed), then green; the corpus (851 files ×
  160 settings modes, before and after: 480 runs moved, all the probes);
  `bin/fuzz.php` without settings and with `--trust` on two seeds, every
  suspect judged by `c2patool` 0.28.1 (none more lenient); `composer check`
  (957 passed); PHPStan in Docker.
- Decided by Maurice: this fix.

## 2026-10-09 — Four manifest rules (step 318, fix F3)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met F3", then "ok, wacht maar op de
  meting".
- Produced: `451898f` pushed; SPEC-007 amendment 7 (AC16–AC19);
  `src/Jumbf/JumbfParser.php`, `src/Manifest/ManifestStore.php`,
  `src/Manifest/Manifest.php`, `src/Manifest/Claim.php`;
  `bin/make-manifest-probe-variants.php`; nine fixtures in
  `tests/Fixtures/manifest-probes/` with a README and both `c2patool`
  versions' answers; `tests/Unit/Manifest/ManifestProbesTest.php`; the
  CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-318-four-manifest-rules.md`; a row in `NOTES.md`.
- Measured: the builder's run (each probe judged by both `c2patool`
  versions); the tests red (4 failed), then green; the corpus (860 files ×
  161 settings modes, before and after: 805 runs moved, all the probes);
  `bin/fuzz.php` without settings and with `--trust` on two seeds, every
  suspect judged by `c2patool` 0.28.1 (none more lenient); the URN ABNF
  read in §8.1 and the `c2md` rule in §11.2.2 of the fetched
  specification, and `c2pa-rs` 0.91.1's label check; `composer check` (962
  passed); PHPStan in Docker.
- Decided by Maurice: this fix. Not decided: C1 (label 33 in both headers).

## 2026-10-09 — A data hash's pad is ignored, by design (step 319, F4)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met F4"; after the finding below, "A,
  leg het vast en ga door met F5".
- Produced: `5b4624e` pushed; SPEC-012 amendment 10 (AC12); two probes in
  `bin/make-manifest-probe-variants.php` (all its fixtures rebuilt with new
  keys); AC12 in `tests/Unit/Manifest/ManifestProbesTest.php`; the
  fixtures' README; `docs/reading-c2pa-2.4.md` (L2 and the §18.5.2 row by
  design, tallies); `notes/step-319-pad-is-ignored.md`; a row in
  `NOTES.md`.
- Measured: both probes judged by both `c2patool` versions and here;
  §15.12.1.1 read in the fetched specification; `composer check` (963
  passed); PHPStan in Docker.
- Decided by Maurice: choice A — follow §15.12.1.1, no code change, name
  the difference with `c2patool`.

## 2026-10-09 — SPEC-063 drafted: the cloud-data assertion's structure (step 320)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met 1 en 2, push en begin met SPEC-063" — 1: fix cloud
  data; 2: the four other F5 candidates by design, named in a separate
  step.
- Produced: `739d030` pushed; `specs/SPEC-063-cloud-data.md` (draft); rows
  in `NOTES.md` and `docs/milestones.md`.
- Reasoned: C2PA 2.4 §15.10.3.2 and §15.10.3.2.1–.4, §18.11, read in the
  fetched specification; `c2pa-rs` 0.91.1 `verify_cloud_data()`,
  `CloudData`, `HashedExtUri`, `is_hard_binding_label()`. Measured earlier
  (step 313): two cloud-data probes `Invalid` in `c2patool` 0.28.1,
  `Trusted` here.
- Decided by Maurice: cloud data fixed under a new spec; metadata
  `@context`, certificate status, soft binding and action field types by
  design.

## 2026-10-09 — The cloud-data assertion's structure (step 321, SPEC-063)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd, push en bouw SPEC-063", then "ok, wacht
  maar op de meting".
- Produced: `d767a81` pushed; SPEC-063 approved, implemented, amendment
  1; `src/Manifest/CloudDataCheck.php`; three codes in
  `src/Report/StatusCode.php`; calls in `src/Verifier/Verifier.php` and
  `src/Verifier/IngredientManifestCheck.php`; eight probes in
  `bin/make-manifest-probe-variants.php` (all its fixtures rebuilt with new
  keys) and the fixtures' README; `tests/Unit/Manifest/CloudDataCheckTest.php`;
  the API surface and two vocabulary counters; the CHANGELOG;
  `docs/reading-c2pa-2.4.md` (L7, six rows, tallies); `docs/milestones.md`;
  `notes/step-321-cloud-data.md`; a row in `NOTES.md`.
- Measured: every probe judged by both `c2patool` versions; the tests red
  (7 failed), then green, AC7 red again without its call; the corpus (870
  files × 161 settings modes, before and after: 1,127 runs moved, all the
  probes); `bin/fuzz.php` without settings and with `--trust` on two
  seeds, every suspect judged by `c2patool` 0.28.1 (none more lenient);
  `composer check` (970 passed); PHPStan in Docker.
- Decided by Maurice: SPEC-063 approved. Amendment 1 awaits his
  confirmation.

## 2026-10-09 — Assertions §15.10.3.2 does not list, by design (step 322)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 1 bevestigd, push en begin met punt 1".
- Produced: `9de99f0` pushed; SPEC-063 amendment 1 marked confirmed,
  amendment 2 (AC9); five probes in `bin/make-manifest-probe-variants.php`
  (all its fixtures rebuilt with new keys) and the fixtures' README; AC9 in
  `tests/Unit/Manifest/CloudDataCheckTest.php`; `docs/reading-c2pa-2.4.md`
  (four candidates and five rule rows by design, L7 and L11 marked fixed,
  tallies); `notes/step-322-unlisted-assertions.md`; a row in `NOTES.md`.
- Measured: every probe judged by both `c2patool` versions and here;
  §15.10.3.2 and §15.10.3.2.3–.4 read in the fetched specification;
  `composer check` (971 passed). No `src/` change, so no corpus or fuzz
  run.
- Decided by Maurice: the four by design, the differences named (step
  320's choice 2); amendment 1 of SPEC-063 confirmed.

## 2026-10-09 — Section numbers for timestamps (step 323, C3)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met C3".
- Produced: `48190f0` pushed; citations corrected in
  `src/Verifier/Verifier.php`, `src/Trust/CertificateProfileCheck.php`,
  `src/Timestamp/TimestampHeader.php`, `TimestampCheck.php`,
  `TimestampResult.php`, `bin/make-tsa-matrix.php`, two fixture READMEs,
  ADR-0004, `docs/comparison.md`; editorial amendments in SPEC-016, -017,
  -043, -044 and -062; `docs/reading-c2pa-2.4.md` (C3 resolved, its
  second half withdrawn); `notes/step-323-section-numbers.md`; a row in
  `NOTES.md`.
- Reasoned: the section headings of the fetched C2PA 2.4 (§10.3.2.5,
  §15.8–§15.8.2, §14.5.1.2); `composer check` (971 passed).
- Decided by Maurice: none beyond starting C3.

## 2026-10-09 — A chain under label 33 in both headers is refused (step 324, C1)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push, C1 overnemen en C4, C6, C7 eerst meten".
- Produced: `524b040` pushed; SPEC-047 amendment 2 (AC6);
  `src/Cose/CoseSign1.php`; AC6 in `tests/Unit/Cose/X5chainPlacementTest.php`;
  the manifest probes' README; the CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-324-x5chain-label-33-in-both.md`; a row in `NOTES.md`.
- Measured: the test red, then green; the corpus (875 files × 161
  settings modes, before and after: 161 runs moved, all the probe);
  `bin/fuzz.php` without settings and with `--trust` on two seeds, every
  suspect judged by `c2patool` 0.28.1 (none more lenient); `composer check`
  (972 passed).
- Decided by Maurice: adopt C1, stricter than `c2patool`.

## 2026-10-09 — The reading document caught up (step 325)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met punt 1 tot en met 3" (1: correct the
  reading document; 2: C4, C6, C7; 3: the shape rules of §18 and two small
  rows).
- Produced: `9819b99` pushed; `docs/reading-c2pa-2.4.md` (seven rows,
  tallies); `notes/step-325-reading-document-caught-up.md`; a row in
  `NOTES.md`.
- Reasoned: each row against the step that closed it; the tallies summed
  per section. Measured (step 324's session): C4, C4 with the anchor, C6
  and C7 as switches in a scratch copy of `src/`, over the corpus under
  every settings file — no real file moves under any of them.
- Decided by Maurice: the overview's points 1 to 3.

## 2026-10-09 — A manifest signer asserts Digital Signature (step 326, C6)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met punt 1 tot en met 3"; during the
  measurement, "kan het niet sneller die tests?".
- Produced: `1fabea5` pushed; SPEC-015 amendment 10;
  `src/Trust/CertificateProfileCheck.php` (`manifestSigner`),
  `src/Timestamp/TimestampCheck.php`; AC4 and AC10 in
  `tests/Unit/Trust/CertificateProfileCheckTest.php`; the CHANGELOG;
  `docs/reading-c2pa-2.4.md`; `notes/step-326-digital-signature.md`; a row
  in `NOTES.md`. A parallel measurement script (scratch, not in the
  repository).
- Measured: AC4 red, then green, and its TSA case red with the flag
  flipped; the corpus (483 runs moved, one fixture's verdict); `bin/fuzz.php`
  without settings and with `--trust` on two seeds, every suspect judged by
  `c2patool` 0.28.1 (none more lenient); `composer check` (972 passed).
- Decided by Maurice: adopt C6.

## 2026-10-09 — Every certificate above the signer meets the profile (step 327, C4)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met punt 1 tot en met 3" (point 2: C4,
  C6, C7), then "ok, wacht maar op de meting".
- Produced: SPEC-014 amendment 8 (AC14), SPEC-048 amendment 2, SPEC-049
  amendment 4, SPEC-061 amendment 5; `src/Trust/ChainCheck.php`
  (`profileFault()`), `src/Trust/CertificateProfileCheck.php` (two
  constants public); four probes in `bin/make-trust-matrix.php` and
  `tests/Fixtures/trust/chain-matrix/` with both `c2patool` versions'
  answers and the README; `TrustMatrixTest.php`, `WeakHashTest.php`,
  `RsaExponentTest.php`; the CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-327-profile-above-the-leaf.md`; a row in `NOTES.md`.
- Measured: the tests red (3 failed), then green; the corpus (8 runs
  moved, all crafted fixtures; run again on its own after two measurements
  collided); `bin/fuzz.php` without settings and with `--trust` on two
  seeds, every suspect judged by `c2patool` 0.28.1 (none more lenient);
  `composer check` (972 passed).
- Decided by Maurice: adopt C4, the anchor included.

## 2026-10-09 — The shape rules of §18 by design, and C7 (step 328)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push, C7 via AKI en begin met punt 3 en wat is punt 3?"
- Produced: `79549c5` pushed; `docs/reading-c2pa-2.4.md` (nineteen §18
  rows by design, the C7 row covered, C7 resolved, tallies);
  `notes/step-328-section-18-shapes-by-design.md`; a row in `NOTES.md`.
- Reasoned: §15.10.3.2 of the fetched specification; the rows selected by
  section, leaving out §18.6, §18.14 and §18.18; the candidate count
  recounted (23) against the tallies. `composer check` (972 passed).
- Decided by Maurice: C7 covered through the AKI rules; point 3.

## 2026-10-09 — Plain text names its two failures (step 329)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw amendement 3".
- Produced: `8f795e2` pushed; SPEC-060 amendment 3;
  `src/Container/ContainerException.php` (`$statusCode`),
  `src/Container/PlainTextManifestStoreExtractor.php`,
  `src/Verifier/Verifier.php`, two codes in `src/Report/StatusCode.php`;
  `tests/Unit/Verifier/PlainTextTest.php`; the API surface and two
  counters; the CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-329-text-wrapper-codes.md`; a row in `NOTES.md`.
- Measured: the text oracle on six fixtures; the tests red (7 failed),
  then green; the corpus (990 runs moved, six text fixtures, codes only);
  `bin/fuzz.php` without settings and with `--trust` on two seeds (0
  faults; none more lenient); `composer check` (972 passed).
- Decided by Maurice: follow the specification for another version
  (corrupted, not text).

## 2026-10-09 — Appendix C row by row, and the urn:uuid label (step 330)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw amendement 8", then "ok, wacht maar op de
  meting".
- Produced: `813e4cc` pushed; SPEC-007 amendment 8 (AC20);
  `src/Manifest/Manifest.php` (`UUID_URN`); the probe `label-urn-uuid` in
  `bin/make-manifest-probe-variants.php` (which now builds the
  Sig_structure itself; all its fixtures rebuilt with new keys) and the
  README; AC20 in `ManifestProbesTest.php`; the CHANGELOG;
  `docs/reading-c2pa-2.4.md` (C.1 resolved, P03-4, tallies);
  `notes/step-330-appendix-c.md`; a row in `NOTES.md`.
- Measured: the Appendix C table extracted from the fetched HTML; the probe
  judged by both `c2patool` versions; the test red, then green; the corpus
  (330 runs moved, the probe and a reworded reason); `bin/fuzz.php` (0
  faults, none more lenient); `composer check` (973 passed).
- Decided by Maurice: accept the deprecated urn:uuid label on version 2.

## 2026-10-09 — SPEC-064 drafted: the time-stamp assertion (step 331)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en begin met groep 1".
- Produced: `8f716f6` pushed; `specs/SPEC-064-time-stamp-assertion.md`
  (draft); rows in `NOTES.md` and `docs/milestones.md`.
- Reasoned: C2PA 2.4 §15.8.1.2, §15.8.2, §15.10.3.2.6 and §18.18 in the
  fetched specification; `c2pa-rs` 0.91.1 `store.rs`, `claim.rs`,
  `cose_validator.rs` (an assertion's token overrides the header's);
  issue #6.
- Decided by Maurice: group 1 now; the draft awaits approval.

## 2026-10-09 — Probes for the time-stamp assertion (step 332)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd zoals voorgesteld, push en begin met de
  builder".
- Produced: `32fb8f3` pushed; SPEC-064 approved (both open questions as
  proposed); `bin/make-timestamp-assertion-variants.php`; ten fixtures,
  their settings and README in `tests/Fixtures/timestamp/assertion/`; both
  `c2patool` versions' answers in `tests/Fixtures/c2patool/timestamp-assertion/`;
  `notes/step-332-time-stamp-assertion-probes.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: each probe judged by both `c2patool` versions after the
  parent's signer expired, and by this verifier; `c2pa-rs` 0.91.1 read for
  what the token covers (`timestamp.rs`, `verify.rs`). `composer check`.
- Decided by Maurice: SPEC-064 approved with both proposals.

## 2026-10-09 — The time-stamp assertion is read (step 333)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw SPEC-064".
- Produced: `ce3a2f5` pushed; SPEC-064 implemented with amendment 1;
  `src/Timestamp/TimestampAssertions.php` (new), `TimestampCheck.php`
  (`forManifest()`), `src/Verifier/Verifier.php`,
  `src/Verifier/IngredientManifestCheck.php`, `src/Report/StatusCode.php`;
  `tests/Unit/Timestamp/TimestampAssertionTest.php`; the API surface and
  two counters; the CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-333-time-stamp-assertion.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the tests red (9 failed), then green; the corpus twice (the
  first found a real file's token over the whole COSE_Sign1; after the fix
  only the probes change verdict); `bin/fuzz.php` (0 faults, none more
  lenient); `composer check` (986 passed).
- Decided by Maurice: build SPEC-064; amendment 1 to confirm.

## 2026-10-09 — Session keys by design (step 334)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 1 bevestigd, push en begin met #8", then
  "akkoord, leg het vast en begin met #5".
- Produced: `2ab8298` pushed; SPEC-064 amendment 1 confirmed;
  `docs/reading-c2pa-2.4.md` (the §15.10.3.2.5 row by design, tallies); a
  row in `NOTES.md`.
- Reasoned: §15.10.3.2.5, §18.25 and the §15 status table
  (`livevideo.sessionkey.invalid`) in the fetched specification; `c2pa-rs`
  0.91.1 searched for session keys (none); issue #8.
- Decided by Maurice: session keys by design; issue #8 stays open.

## 2026-10-09 — SPEC-065 drafted: the alternative content representation (step 335)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, leg het vast en begin met #5".
- Produced: `specs/SPEC-065-alternative-content-representation.md`
  (draft); rows in `NOTES.md` and `docs/milestones.md`.
- Reasoned: C2PA 2.4 §15.10.3.2.7, §18.14, §18.9 and the §15 status table
  in the fetched specification; `c2pa-rs` 0.91.1 searched (no code for the
  assertion); issue #5.
- Decided by Maurice: none yet; the draft awaits approval.

## 2026-10-09 — The original preservation image is checked (step 336)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd zoals voorgesteld, push en begin met de
  probes".
- Produced: `649b072` pushed; SPEC-065 approved and implemented;
  `src/Hash/AlternativeContentCheck.php` (new), three codes in
  `src/Report/StatusCode.php`, calls in `src/Verifier/Verifier.php` and
  `IngredientManifestCheck.php`; eight `acr-*` probes in
  `bin/make-manifest-probe-variants.php` (all its fixtures rebuilt with new
  keys) and the README; `tests/Unit/Manifest/AlternativeContentCheckTest.php`;
  the API surface, two counters and two success lists; the CHANGELOG;
  `docs/reading-c2pa-2.4.md`; `notes/step-336-alternative-content.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: every probe judged by both `c2patool` versions; the tests red
  (9 failed), then green; the corpus (1,400 runs moved, all the probes);
  `bin/fuzz.php` (0 faults, none more lenient); `composer check` (997
  passed).
- Decided by Maurice: SPEC-065 approved with both proposals.

## 2026-10-09 — SPEC-066 drafted: revocation beyond the signer's own staple (step 337)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met §15.9", then "akkoord, schrijf SPEC-066
  als draft".
- Produced: `282bd80` pushed; `specs/SPEC-066-revocation-beyond-the-staple.md`
  (draft); rows in `NOTES.md` and `docs/milestones.md`.
- Reasoned: C2PA 2.4 §15.9, §15.9.1, §15.9.2, §14.5.2, §18.19 in the
  fetched specification; `c2pa-rs` 0.91.1 `crypto/ocsp/mod.rs`, `store.rs`,
  `settings/builder.rs`; `src/Trust/OcspCheck.php` and SPEC-030.
- Decided by Maurice: write the draft; it awaits approval.

## 2026-10-09 — Revocation beyond the signer's own staple (step 338)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd zoals voorgesteld, push en begin met de
  probes".
- Produced: `fdf0dda` pushed; SPEC-066 approved, implemented, amendment 1;
  `src/Trust/OcspCheck.php` (`revokedCa()`, `assertionResponses()`, the
  pool), `src/Trust/ChainCheck.php`, `src/Verifier/Verifier.php`,
  `src/Verifier/IngredientManifestCheck.php`;
  `bin/make-revocation-variants.php` and eleven probes in
  `tests/Fixtures/revocation/` with a README and both `c2patool` versions'
  answers; `tests/Unit/Trust/RevocationBeyondStapleTest.php`; the
  CHANGELOG; `docs/reading-c2pa-2.4.md`;
  `notes/step-338-revocation-beyond-the-staple.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: every probe judged by both `c2patool` versions; the tests red
  (5 failed), then green; the corpus (881 runs moved: the probes, and one
  real file's codes); `bin/fuzz.php` (0 faults, none more lenient);
  `composer check` (1008 passed).
- Decided by Maurice: SPEC-066 approved with both proposals; amendment 1
  to confirm.

## 2026-10-09 — The check before 0.6.0, and the release commit (step 339)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 1 bevestigd, push en (a)" — (a): release
  0.6.0 now, the ISOBMFF details after.
- Produced: `2a80de1` pushed (SPEC-066 amendment 1 confirmed); the
  CHANGELOG (0.6.0 with an introduction), the README, `docs/comparison.md`;
  `notes/step-339-pre-release-0.6.0.md`; a row in `NOTES.md`.
- Measured: `bin/spec-check.php`, `bin/api-check.php`,
  `bin/package-check.php`; `composer check` (1,008 passed); CI on
  `fdf0dda`; the corpus under every settings file and `bin/fuzz.php`
  (with and without `--trust`) in a worktree at `v0.5.3` and in this tree.
- Decided by Maurice: release 0.6.0 before the ISOBMFF details. The tag,
  the release and Packagist wait for his word.

## 2026-10-09 — 0.6.0 released (step 340)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push, tag v0.6.0 en houd ze onder Changed".
- Produced: `bfad0ee` pushed; the annotated tag `v0.6.0`, pushed;
  `notes/step-340-release-0.6.0.md`; a row in `NOTES.md`.
- Measured: CI on the commit and on the tag (both green, 8 jobs);
  Packagist's `p2` metadata; a fresh `composer require` and one run of the
  installed command.
- Decided by Maurice: tag 0.6.0; the fixed `Trusted` cases stay under
  *Changed*, not in `SECURITY.md`.

## 2026-10-10 — SPEC-067 drafted (step 341)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik wil het probleem in de verifier ook nog oplossen", then
  "ja, akkoord, schrijf SPEC-067 als draft" and "ja, goedgekeurd".
- Produced: `specs/SPEC-067-icons-in-data-boxes.md`;
  `notes/step-341-spec-067-drafted.md`; a row in `NOTES.md`.
- Measured: the JUMBF layout of the C2PA Sign fixture, its icon urls, and
  the hash range (SHA-256 of the `c2pa.data` superbox without its header,
  both manifests); `c2patool` 0.28.1's verdict (`Trusted`).
- Decided by Maurice: go ahead during the consolidation period; SPEC-067
  approved.

## 2026-10-10 — Icons in data boxes (step 342)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: build SPEC-067 after its approval.
- Produced: `src/Jumbf/JumbfParser.php`, `src/Manifest/IconReferenceCheck.php`,
  `bin/make-databox-variants.php`, `tests/Unit/Manifest/DataBoxIconTest.php`,
  `tests/Fixtures/databox/` (the fixture, four variants, the C2PA test
  roots), `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, `CHANGELOG.md`;
  `notes/step-342-icons-in-data-boxes.md`; a row in `NOTES.md`.
- Measured: tests red (8 failed) then green; six mutations caught, one dead
  guard removed; the corpus before and after (1,792 runs, 10 move, all on
  the new fixtures); `composer check` (1,019 passed); `bin/api-check.php`.
- Decided by Maurice: none in this step.

## 2026-10-10 — SPEC-067 amendment 1 (step 343)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je de nieuwe code onafhankelijk reviewen?", then "ja,
  goedgekeurd" for amendment 1.
- Produced: an independent review (a separate agent, read-only); the
  amendment in `specs/SPEC-067-icons-in-data-boxes.md`;
  `src/Manifest/IconReferenceCheck.php`; new tests in
  `tests/Unit/Manifest/DataBoxIconTest.php`; `docs/comparison.md`;
  `notes/step-343-spec-067-amendment-1.md`; a row in `NOTES.md`.
- Measured: the slowdown (3.07 s → 0.03 s on the test's probe; 42.5 s on
  the review's); tests red then green; five mutations; the corpus.
- Decided by Maurice: amendment 1 as proposed, including accepting the
  stricter redaction and JUMBF-rule behaviour.

## 2026-10-10 — The release commit for 0.6.1 (step 344)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push en breng 0.6.1 uit".
- Produced: `CHANGELOG.md` (0.6.1), `README.md`;
  `notes/step-344-release-0.6.1.md`; a row in `NOTES.md`.
- Measured: `composer check`; `bin/api-check.php`; `bin/spec-check.php`.
- Decided by Maurice: push and release 0.6.1.

## 2026-10-10 — 0.6.1 released (step 345)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push en breng 0.6.1 uit".
- Produced: `ea2d9f7` pushed; the annotated tag `v0.6.1`, pushed;
  `notes/step-345-release-0.6.1.md`; a row in `NOTES.md`.
- Measured: CI on the commit and on the tag (both green, 8 jobs);
  Packagist's `p2` metadata; a fresh `composer require` and one run of the
  installed command on the C2PA Sign logo fixture.
- Decided by Maurice: release 0.6.1.


## 2026-10-12 — The one-parent rule (step 346)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: after a re-run of the Go comparison showed c2patool 0.28.2 calling
  `two-parents.png` `Trusted`, "kijk naar two-parents.png in c2patool
  0.28.2", then "doe punt 1 en 2 als één stap nu": name the divergence in
  `docs/comparison.md` and correct the section number.
- Produced: SPEC-022 amendment 7; `src/Manifest/UpdateManifestCheck.php`
  and `src/Verifier/Verifier.php` (§15.11 → §15.10.1.2);
  `tests/Unit/Verifier/UpdateManifestTest.php` (a test next to AC6);
  `tests/Fixtures/c2patool/update-manifest/two-parents--0.28.2.json` and
  its README; a row in `docs/comparison.md`; `docs/reading-c2pa-2.4.md`;
  `notes/step-346-one-parent-rule.md`; a row in `NOTES.md`.
- Measured: c2patool 0.27.22, 0.28.1 and 0.28.2 on the file; the c2pa-rs
  history (`git log -S has_valid_parent`, `git tag --contains`); the 2.3
  and 2.4 specification text; the test red, then green, and its negative
  assertion seen red; `composer check` (1,029 passed), `php bin/spec-check.php`.
- Decided by Maurice: keep counting every `parentOf` assertion as the
  specification says, and do the comparison row and the section fix as one
  step inside the consolidation.

## 2026-10-13 — Two kept divergences named in the comparison (step 347)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: a WordPress/ai maintainer prefers the CAI's own implementations
  (`c2pa-web`) over third-party verifiers. Maurice asked to compare this
  verifier with `c2pa-web` before replying, then "begin met de rijen in
  comparison.md" for the two code differences that turned up.
- Produced: two rows in `docs/comparison.md`;
  `notes/step-347-two-kept-divergences.md`; a row in `NOTES.md`. The
  measuring script (Playwright with system Chrome, `c2pa-web` bundled with
  esbuild) stays outside the repository for now.
- Measured: `c2pa-web` 0.15.3 bundles c2pa `=0.91.0` (its `Cargo.toml`, and
  the string in the WASM). On the 92 distinct drift-alarm files, without
  settings and with `full-plus-digicert-g4` / `test-roots`, with no network:
  `c2pa-web` and `c2patool` 0.28.1 agree on state, failure codes and all
  codes. Against this verifier: 8 and 4 state differences, all `Invalid`
  here and all named in `tests/Pest.php`. The two unnamed code differences
  were traced to SPEC-011 AC5/AC7 and AC10's normalisation. The quoted
  explanation was checked against the outputs, and a wrong quote was
  corrected before the commit. `composer check` (1,029 passed);
  `php bin/spec-check.php` OK (67 specs).
- Reasoned: the browser build and `c2patool` differ only by c2pa
  0.91.0/0.91.1; the corpus shows no effect, which says nothing about files
  outside it.
- Decided by Maurice: measure against `c2pa-web` first, then name the two
  divergences in the comparison as their own step.

## 2026-10-13 — `c2pa-web` as an oracle (step 348)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "begin met stap 348": give the step-347 measuring script a place
  in the repository, so it can be repeated and linked to.
- Produced: `tools/web-oracle/` (`README.md`, `package.json`,
  `package-lock.json`, `.gitignore`, `list.php`, `entry.js`, `run-cli.mjs`,
  `run-web.mjs`, `compare.mjs`); a `.gitignore` exception for it; a
  paragraph in `docs/comparison.md`; `notes/step-348-web-oracle.md`; a row
  in `NOTES.md`.
- Measured: `npm run all` from the repository with `c2patool` 0.28.1. The
  results equal step 347's scratch run, file for file: 0 differences
  `c2pa-web`/`c2patool`; 8/17/49 and 4/12/21 against this verifier, all
  named; 0 blocked requests. `composer check` (1,029 passed);
  `php bin/spec-check.php` OK.
- Reasoned: `/tools export-ignore` keeps it out of the Composer package;
  not checked with `bin/package-check.php`.
- Decided by Maurice: the tool gets its own step after the comparison rows.

## 2026-10-13 — The data hash may leave out the whole image, measured (step 349)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: read D. Buchanan's "How to Hack Time, With C2PA" and check whether
  the verifier still holds; then "akkoord, begin met de meting".
- Produced: `bin/make-exclusion-coverage-variants.php`;
  `tests/Fixtures/exclusion-coverage/` (six PNGs, the throw-away root and
  its settings, `README.md`); `tests/Fixtures/c2patool/exclusion-coverage/`
  (twelve answers); `notes/step-349-exclusion-coverage.md`; a row in
  `NOTES.md`.
- Measured: `php bin/make-exclusion-coverage-variants.php <scratch>
  <c2patool 0.28.1> <c2patool 0.28.2>`. A whole-file exclusion is
  `Invalid` in all three verifiers. Three ranges covering everything but
  the store, or the store plus IDAT, are `Trusted` with an informational
  `assertion.dataHash.additionalExclusionsPresent` in all three, also with
  a pixel changed after signing.
- Reasoned: before measuring, from `src/Hash/DataHashCheck.php` and
  SPEC-012 amendment 7, that the three-range shape would pass. JPEG, WebP
  and BMFF were not measured.
- Decided by Maurice: measure first, then a spec.

## 2026-10-13 — Two specs for the exclusion gap (step 350)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf de spec voor (a) en (b)": (a) refuse a data hash
  over zero bytes, (b) refuse exclusions over image data, per format.
- Produced: `specs/SPEC-068-data-hash-covers-nothing.md`,
  `specs/SPEC-069-where-exclusions-may-lie.md` (both `draft`);
  `notes/step-350-exclusion-specs.md`; a row in `NOTES.md`.
- Measured: a scratch scan of 708 fixtures with `bin/c2pa-verify --text`.
  One file has additional exclusions (Pixel 10), and a marker walk places
  its four ranges exactly on APP1 Exif/XMP payloads. The fewest bytes
  hashed anywhere is 51. `php bin/spec-check.php` OK.
- Reasoned: (b) as an allow-list instead of the deny-list proposed in
  conversation, so that a missing entry fails closed. Flagged in the
  spec's Problem section for Maurice's approval.
- Decided by Maurice: write both specs.

## 2026-10-13 — SPEC-068: a data hash over nothing is a mismatch (step 351)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-068 approved, begin met de tests".
- Produced: SPEC-068 approved, then implemented (traceability filled);
  `tests/Unit/Hash/DataHashCoversNothingTest.php`; the zero-byte check in
  `src/Hash/DataHashCheck.php`; `all-but-one-byte` in
  `bin/make-exclusion-coverage-variants.php` (all `exclusion-coverage`
  files and answers regenerated under a new throw-away hierarchy); a row
  in `docs/comparison.md`; `notes/step-351-data-hash-covers-nothing.md`;
  a row in `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-068` 4 failed / 2 passed before,
  6 passed after. Two mutations caught. A before/after run over 793
  fixtures in two modes was identical on state, codes and data-hash
  explanations. The other explanations differ only by the time of the
  check, shown by running one file twice without the change.
  `composer check` 1,035 passed. `php bin/spec-check.php` OK.
- Reasoned: none beyond the spec.
- Decided by Maurice: SPEC-068 approved, on its own, ahead of SPEC-069.

## 2026-10-13 — SPEC-069: where an exclusion beyond the store may lie (step 352)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord allow-list en geheel binnen segment, SPEC-069 approved".
- Produced: SPEC-069 approved, then implemented (open questions' statuses,
  traceability); `src/Hash/ExclusionAllowance.php`,
  `ExclusionRegion.php`, `NoExclusionAllowance.php`,
  `JpegExclusionAllowance.php`; the allowance in
  `src/Hash/DataHashCheck.php` and `src/Verifier/Verifier.php`;
  `tests/Unit/Hash/ExclusionAllowanceTest.php`; SPEC-012 amendment 11 and
  its AC4/AC5 tests; SPEC-068's AC3 test and traceability; the drift
  alarm's divergence in `tests/Unit/Verifier/VerifierTest.php`; four JPEG
  variants in `bin/make-exclusion-coverage-variants.php` (all
  `exclusion-coverage` files and answers regenerated) and the README
  there; two rows in `docs/comparison.md`;
  `notes/step-352-where-exclusions-may-lie.md`; a row in `NOTES.md`.
- Measured: 21 tests red before, green after. Six mutations, one of which
  survived until a test was added. Corpus before and after (793 files, two
  modes): three files differ, all expected. `c2patool` 0.28.1/0.28.2 call
  all four new JPEG variants `Trusted`. `composer check` 1,058 passed;
  contract 135 symbols; `php bin/spec-check.php` OK.
- Reasoned: none beyond the spec.
- Decided by Maurice: the allow-list; "wholly inside one payload";
  SPEC-069 approved.

## 2026-10-13 — Two more from the literature, drafted (step 353)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: whether others published similar C2PA findings, to take them into
  this fix ("kan je goed zoeken"); then "akkoord, kandidaat 1 en 2
  meenemen".
- Produced: SPEC-069 amendment 1 (proposed);
  `specs/SPEC-070-acknowledged-ingredient-failures.md` (draft);
  `notes/step-353-two-more-from-the-literature.md`; a row in `NOTES.md`.
- Measured: none. The sources were read on the web: arXiv 2604.24890 and
  its abstract at IACR ePrint 2026/804 (the full PDF returned 403);
  Krawetz's 27-page PDF; the posts by Buchanan and Hacker Factor; DPReview;
  `c2pa-rs` PR #2743; CVE listings.
- Reasoned: each finding mapped to this verifier from its specs and code
  (the table in the note). `php bin/spec-check.php` OK.
- Decided by Maurice: take candidates 1 (SPEC-069 amendment 1) and 2
  (SPEC-070); a revocation list stays separate.

## 2026-10-13 — SPEC-069 amendment 1 built (step 354)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 1 en SPEC-070 approved, 0.7.0".
- Produced: amendment 1 marked approved and built; one sentence in the
  informational of `src/Hash/DataHashCheck.php`; two assertions in
  `tests/Unit/Hash/ExclusionAllowanceTest.php`;
  `notes/step-354-unsigned-exif-said.md`; a row in `NOTES.md`.
- Measured: 2 tests red before, green after. Corpus before and after: only
  the Pixel 10 file's explanation differs. `composer check` 1,058 passed.
- Reasoned: none.
- Decided by Maurice: amendment 1 approved; SPEC-070 approved; the release
  will be 0.7.0.

## 2026-10-13 — SPEC-070 built (step 355)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 1 en SPEC-070 approved, 0.7.0"; while
  building, the choice "Alleen fouten" for recorded successes.
- Produced: SPEC-070 approved, amended (failures only) and implemented;
  `ValidationStatus::$acknowledged`; `ValidationResult` (verdict and
  rendering); `IngredientManifestCheck::acknowledge()` (was `drop()`) and
  its call in `Verifier`; `tests/Unit/Verifier/AcknowledgedIngredientTest.php`;
  the moved tests in `IngredientManifestCheckTest`, `CloudDataCheckTest`
  and `ApiSurfaceTest`; `tests/Fixtures/api/public-surface.txt`; a row in
  `docs/comparison.md`; `notes/step-355-acknowledged-ingredient-failures.md`;
  a row in `NOTES.md`.
- Measured: 6 tests red before, green after. Five mutations caught. Corpus
  before and after: no state changes, identical once the acknowledged
  lines are left out; 31 files gain them. `composer check` 1,064 passed;
  contract 136 symbols.
- Reasoned: that the plugin and the sister library are unaffected, read
  from their code (`validation_status`; `success`/`failure` only).
- Decided by Maurice: SPEC-070 approved; release 0.7.0; amendment 1,
  failures only.

## 2026-10-13 — A BMFF hash may exclude the media, measured (step 356)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: whether more issues of this kind should be included; then
  "akkoord, begin met de meting"; and "heeft dit iemand al aangekaart?".
- Produced: `bin/make-bmff-exclusion-coverage-variants.php`;
  `tests/Fixtures/bmff-exclusion-coverage/` (five MP4s, the throw-away
  root and settings, README); `tests/Fixtures/c2patool/bmff-exclusion-coverage/`;
  `notes/step-356-bmff-exclusion-coverage.md`; a row in `NOTES.md`.
- Measured: the script's run. `/mdat` and `/moov` excluded and edited are
  `Trusted` in `c2patool` 0.28.1/0.28.2 and here. The control (the same
  edit without the exclusion) is `assertion.bmffHash.mismatch` here and in
  0.28.2. A scratch scan of the 36 BMFF hash assertions in the fixtures for
  their exclusion paths.
- Reasoned: from c2pa-rs PRs #2668 and #2434 (read on GitHub), and from
  `BmffHashCheck::matches()`, that indexed xpaths are not resolved here.
- Decided by Maurice: measure first.

## 2026-10-13 — SPEC-071 drafted (step 357)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf SPEC-071 en push stap 356".
- Produced: step 356 pushed; `specs/SPEC-071-where-bmff-exclusions-may-lie.md`
  (draft); `notes/step-357-bmff-allow-list-drafted.md`; a row in `NOTES.md`.
- Measured: none new (step 356's numbers). `php bin/spec-check.php` OK.
- Reasoned: the allow-list from the 36 measured BMFF assertions and SPEC-029's
  record of `c2pa-rs` v2's list (subsets from offset 16 on the offset
  fields); C2PA 2.4 §18.6 as the governing section.
- Decided by Maurice: write SPEC-071; push step 356.

## 2026-10-13 — SPEC-071 built; a Pixel video measured (step 358)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord (a), SPEC-071 approved, in 0.7.0"; and "kan je zo'n
  video ergens vinden?" (answered by a background search agent).
- Produced: SPEC-071 approved and implemented;
  `BmffHashCheck::refusedExclusion()` and the refusal in `check()`;
  `tests/Unit/Hash/BmffExclusionAllowListTest.php`; SPEC-038 AC5's test
  naming `xpath-nested.mp4`; three variants in
  `bin/make-bmff-exclusion-coverage-variants.php` (fixtures and answers
  regenerated) and the README there; a row in `docs/comparison.md`;
  `notes/step-358-bmff-allow-list.md`; a row in `NOTES.md`.
- Measured: 31 tests red before, green after; five mutations caught;
  corpus before and after (only `xpath-nested.mp4` moves, not in state). A
  Pixel Camera video (the attachment to c2pa-rs issue #2373, sha256
  2f1c2bd8…, not committed: no licence): `c2patool` 0.28.1/0.28.2 verify its
  hash. It was `Invalid` here before (the QuickTime-style `/moov/meta` read
  as a FullBox) and is `Invalid` after (`/moov/free` refused). `composer
  check` 1,098 passed.
- Reasoned: the cause of the box-walk fault from the bytes (4,841,330 + 12 =
  4,841,342).
- Decided by Maurice: route (a); SPEC-071 approved; in 0.7.0.

## 2026-10-13 — SPEC-072 drafted (step 359)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push stap 358 en schrijf de vervolgspec".
- Produced: steps 357–358 pushed; `specs/SPEC-072-pixel-video.md` (draft);
  `notes/step-359-pixel-video-drafted.md`; a row in `NOTES.md`.
- Measured: in the Pixel file (scratch, outside the repository), the
  handler types of its three tracks (`vide`, `soun`, `meta`) and the first
  child of `/moov/meta` (`hdlr`, `mdta`). `php bin/spec-check.php` OK.
- Reasoned: the restriction of an indexed track exclusion to a
  timed-metadata handler, so that the video track cannot be unbound.
- Decided by Maurice: push step 358; write the follow-up spec.

## 2026-10-13 — SPEC-072 built: Pixel Camera video (step 360)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord (a), SPEC-072 approved, in 0.7.0".
- Produced: SPEC-072 approved and implemented;
  `IsobmffManifestStoreExtractor` (`metaSkip()`, `ipath`);
  `StreamReader::seek()`; `BmffHashCheck` (`pathMatches()`,
  `trackRefusal()`, the allow-list, `shapeFault()`, the informational);
  `tests/Unit/Hash/PixelVideoTest.php`; SPEC-071's test updated for the
  indexed track; `bin/make-pixel-shape-variants.php`,
  `tests/Fixtures/pixel-shape/` and its `c2patool` answers; two edits in
  `docs/comparison.md`; `notes/step-360-pixel-video.md`; a row in `NOTES.md`.
- Measured: 11 tests red before, green after; the real Pixel file matches
  locally, as in `c2patool` 0.28.2; `c2patool` 0.28.1/0.28.2 confirm the
  synthetic file's digest and accept the video-track variant (refused
  here); five mutations caught; corpus identical. `composer check` 1,109
  passed, 1 skipped.
- Reasoned: none beyond the spec.
- Decided by Maurice: option (a); SPEC-072 approved; in 0.7.0.

## 2026-10-13 — The release commit for 0.7.0 (step 361)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, maak release 0.7.0 zodra alles goed is in de CI".
- Produced: `CHANGELOG.md` (0.7.0); `README.md` (the tag paragraph);
  `notes/step-361-release-0.7.0.md`; a row in `NOTES.md`.
- Measured: CI on `bd29cb5`, 8/8 green; the corpus at `v0.6.1` against HEAD
  (worktree, `vendor/` copied): no state differs over 793 files × 2 modes,
  40 files change in codes; `bin/api-check.php` 136 symbols;
  `bin/package-check.php` 486 files, 4.9 MB; `composer check` 1,109 passed,
  1 skipped.
- Reasoned: that the sister library (`<0.6.1 || >=0.7` conflict) and the
  Drupal module (`^0.6`) do not take 0.7.0 until updated, read from their
  constraints.
- Decided by Maurice: release 0.7.0 once CI is green.

## 2026-10-13 — 0.7.0 released (step 362)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, maak release 0.7.0 zodra alles goed is in de CI"; "ok,
  laat weten als de tag staat".
- Produced: the annotated tag `v0.7.0` on `9be0fdf`, pushed;
  `notes/step-362-release-0.7.0.md`; a row in `NOTES.md`.
- Measured: CI runs 38393247299 (commit) and 38393503089 (tag), 8/8 each;
  Packagist lists `v0.7.0`; a fresh `composer require` installed it, and
  three fixtures gave the expected verdicts with their exit codes.
- Reasoned: none.
- Decided by Maurice: release once CI is green; then the Drupal module
  first, then the plugin and the demo.

## 2026-10-22 — SPEC-070 amendment 2: the recorded list counts (step 363)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: a security study of how readers drop ingredient failures a writer
  recorded, then "meet het soort-punt eerst", "ja, schrijf SPEC-070
  Amendment 2" and "keur de amendment goed, ga 0.7.1".
- Produced: SPEC-070 amendment 2 (AC5–AC8);
  `IngredientManifestCheck::kinds()`; `bin/make-acknowledged-kind-variants.php`;
  `tests/Fixtures/acknowledged-kind/` and `tests/Fixtures/c2patool/acknowledged-kind/`;
  `tests/Unit/Verifier/AcknowledgedKindTest.php`; a row in
  `docs/comparison.md`; the §18.16.12.4 row and P08-7 in
  `docs/reading-c2pa-2.4.md`; `notes/step-363-acknowledged-kind.md`; a row in
  `NOTES.md`.
- Measured: c2pa-python 0.38.1 variants read with c2patool 0.27.22, 0.28.2
  and this verifier (outside the repository); a scan of 929 fixtures with
  c2patool 0.27.22 for recorded lists; the new fixtures with both c2patool
  versions; `vendor/bin/pest --group=SPEC-070` red (5) then green; one
  mutation; `corpus-norm241.php` on a `v0.7.0` worktree and on the change;
  `composer check` (1,115 passed, 1 skipped).
- Reasoned: `c2pa-rs` re-derives the recorded type from the code
  (`validation_results.rs`, read, not run); the change is conformance, not
  a security fix.
- Decided by Maurice: the amendment approved; release as 0.7.1.

## 2026-10-22 — The release commit for 0.7.1 (step 364)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "keur de amendment goed, ga 0.7.1".
- Produced: CHANGELOG 0.7.1; the README's tag paragraph;
  `notes/step-364-release-0.7.1.md`; a row in `NOTES.md`.
- Measured: `bin/api-check.php` (surface unchanged), `bin/package-check.php`
  (489 files), the dist against `v0.7.0` with `git archive`, `composer check`.
- Reasoned: a patch, since no public symbol moves.
- Decided by Maurice: 0.7.1. Tag and push not yet given.

## 2026-10-22 — An independent review of SPEC-070 amendment 2 (step 365)
- Model: Claude Opus 5.5, Claude Code CLI (and one Claude Code subagent as
  the reviewer)
- Asked: "ik wil nog echt goed reviewen. Vooral de nieuwe code met de
  invloed op de rest"; then "ja, doe die drie".
- Produced: two tests in `tests/Unit/Verifier/AcknowledgedKindTest.php`;
  AC5's wording and the Traceability section of SPEC-070;
  `notes/step-365-review-acknowledged-kind.md`; a row in `NOTES.md`.
- Measured: by the reviewer, `composer check`, 747 fixtures with the filter
  on and off, a mutation, the generator re-run; here, each new test failing
  under its mutation, and `composer check` (1,117 passed, 1 skipped).
- Reasoned: the reviewer's reading of where `c2pa-rs` files each code.
- Decided by Maurice: the three follow-ups (two tests, the AC5 wording).

## 2026-10-22 — 0.7.1 released (step 366)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push en wacht op CI"; "ja, tag v0.7.1 en push".
- Produced: the push of steps 363–365 and of the CI fix; the annotated tag
  `v0.7.1` on `fe6906d`, pushed; `notes/step-366-release-0.7.1.md`; a row
  in `NOTES.md`.
- Measured: CI runs 39830291243 (red, AC6's helper), 39830766540 (8/8) and
  39831217386 (the tag); Packagist lists `v0.7.1`; a fresh `composer
  require` and two fixtures with their exit codes.
- Reasoned: none.
- Decided by Maurice: push, then the tag.

## 2026-10-23 — What the conformance programme asks of a validator (step 367)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik wil deze verifier langzaam gereedmaken voor het conformance
  traject/program … Ik wil in ieder geval dat het door de testset komt van
  dat traject. Kan je nakijken wat die testset is en kan je een voorstel
  maken?"; then "akkoord, begin met stap 1".
- Produced: `notes/step-367-conformance-programme.md`; a row in
  `NOTES.md`; a section in `docs/milestones.md`.
- Measured: `c2pa-org/conformance-public` `da71a72` (`docs/v0.2/`),
  `c2pa-org/public-testfiles` `22beccc` and
  `contentauth/c2pa-conformance-tool` `6d10ee0`, read with `gh api`;
  `c2patool` 0.28.2 `--crjson` on one fixture; `bin/c2pa-verify --help`.
- Reasoned: that the programme's test inputs are the test set and are not
  public; which parts of `src/` serve which harness input.
- Decided by Maurice: the plan's first step; nothing beyond it yet.

## 2026-10-23 — SPEC-073 drafted: a validation time (step 368)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, leg stap 2 uit; push samen met de volgende"; then
  "akkoord, schrijf SPEC-073 als draft".
- Produced: `specs/SPEC-073-validation-time.md` (draft);
  `notes/step-368-spec073-draft.md`; a row in `NOTES.md`; the plan's row
  in `docs/milestones.md`.
- Measured: the C2PA 2.4 HTML searched for "current time"; `bin/c2pa-verify`
  on `expired-signer-no-timestamp.png`, `expired-signer-trusted-tsa.png`,
  `c2pa-rs/ocsp.jpg`, `validity/expired.png`, `revocation/ca-revoked.png`;
  `c2patool` 0.28.2 `--help`; the `c2pa-rs` 0.91.1 settings source;
  `php bin/spec-check.php`.
- Reasoned: rounding fractions down; an optional parameter as a minor
  release.
- Decided by Maurice: the draft's four choices (a `?DateTimeInterface`
  parameter, fractions rounded down, no report field yet, SPEC-073); push
  steps 367 and 368 together.

## 2026-10-23 — Step 367 addendum: the conforming products list
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "maar zijn c2patool en c2pa-rs wel door het conformance heen
  gekomen?"; "kan de drupal plugin op de lijst bijv?"; then "ja ga verder
  met deze verifier".
- Produced: an addendum to `notes/step-367-conformance-programme.md`.
- Measured: `conforming-products-list.json` at `da71a72`, counted and
  searched; the CAI's programme page; the `brob`/`c2cm` refusals in
  `src/Jumbf/JumbfParser.php`.
- Reasoned: that the programme lists products, not libraries, and what
  that means for `c2patool` as a reference.
- Decided by Maurice: carry on with the verifier; which product to put
  forward is left for later.

## 2026-10-23 — SPEC-073 built: a validation time (step 369)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "zet hem approved".
- Produced: `tests/Unit/Verifier/ValidationTimeTest.php`; changes to
  `src/Verifier/Verifier.php`, `src/Verifier/FragmentedVerifier.php`,
  `src/Verifier/IngredientManifestCheck.php`,
  `src/Trust/CertificateProfileCheck.php`, `src/Cli/Command.php`;
  SPEC-073 approved, then implemented with its Traceability;
  `notes/step-369-validation-time.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-073` red (7, then 13 of 14
  after tightening AC5) and green; three mutations; the corpus before and
  after (0 of 1,842 runs differ); `composer check` (1,131 passed, 1
  skipped).
- Reasoned: leaving SPEC-019's usage line unchanged, since this spec does
  not amend it.
- Decided by Maurice: SPEC-073 approved as drafted.

## 2026-10-23 — crJSON read and measured (step 370)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ga verder".
- Produced: `notes/step-370-crjson-measured.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the C2PA 2.4 crJSON page and its embedded schema;
  `c2patool` 0.28.2 with and without `--crjson` over 85 fixture files;
  schema validation with Python `jsonschema` 4.26.0 in a scratch
  environment; the per-manifest comparison; the conformance tool's
  `c2pa-rs` submodule commit.
- Reasoned: the schema as the rule where `c2patool` differs; deriving
  the results from the existing report; the three-spec split.
- Decided by Maurice: none in this step (push of steps 367 addendum and
  369 not yet given).

## 2026-10-23 — SPEC-074 drafted: CBOR values as crJSON values (step 371)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja akkoord" (to the three-spec split, its choices, and the
  push of the commits since step 368).
- Produced: `specs/SPEC-074-crjson-values.md` (draft);
  `notes/step-371-spec074-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `c2pa-rs` 0.91.1 `src/crjson.rs` read; the closing-quote and
  integer-array counts in `c2patool` 0.28.2's crJSON; a census of decoded
  CBOR over 556 stores; a scratch prototype compared with `c2patool` on
  298 CBOR assertions.
- Reasoned: refusing what Table 1 cannot express; the proposals in the
  open questions.
- Decided by Maurice: the crJSON split into three specs; follow the
  schema where `c2patool` differs; `specVersion` 2.4.0; the
  specification's algorithm names; schema validation and per-manifest
  comparison in tests; crJSON as a separate rendering.

## 2026-10-23 — SPEC-006 amendment 3: maps kept as maps (step 372)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat adviseer je?"; "ja neem over"; "kies 1"; "ja akkoord".
- Produced: `src/Cbor/CborMap.php`; `keepMaps` in
  `src/Cbor/CborDecoder.php`; AC16 in `tests/Unit/Cbor/CborDecoderTest.php`;
  SPEC-006 amendment 3 and AC16; SPEC-074 approved, its open questions
  settled, amendment 1; `notes/step-372-keep-maps.md`; rows in `NOTES.md`
  and `docs/milestones.md`.
- Measured: the rubric files of `conformance-public` searched for byte
  values (none); RFC 8610 Appendix G.2; empty objects and arrays in
  `c2patool`'s crJSON; AC16 red, then green; one mutation; the corpus
  before and after (0 of 1,842); `composer check` (1,134 passed).
- Reasoned: the advice on SPEC-074's three open questions.
- Decided by Maurice: the closing quote, refusing other tags, floats as
  the double (SPEC-074 approved); the decoder mode over the other two
  routes; both amendments' text.

## 2026-10-23 — SPEC-074 built: CBOR values as crJSON values (step 373)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja akkoord" (both amendments; then build).
- Produced: `src/Cbor/CrJsonValue.php`, `src/Cbor/CrJsonValueException.php`;
  `tests/Unit/Cbor/CrJsonValueTest.php`; `tests/Fixtures/c2patool/crjson/`
  (59 answers and a README); "crJSON values" in `docs/comparison.md`;
  SPEC-074 implemented with its Traceability;
  `notes/step-373-crjson-values.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `c2patool` 0.28.2 `--crjson` on 59 files; the tests red
  (33 of 33) and green; four mutations; `composer check` (1,167 passed).
- Reasoned: placing the class in `Cbor` rather than `Report` (no new
  Deptrac arrow); sorting object keys in AC7's comparison.
- Decided by Maurice: none beyond step 372's.

## 2026-10-23 — SPEC-075 and ADR-0006 drafted (step 374)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja push en ga door"; then "akkoord" (to the outline of the
  crJSON document and five choices).
- Produced: the push of steps 372–373; `specs/SPEC-075-crjson-document.md`
  (draft); `docs/adr/ADR-0006-json-schema-validator-for-tests.md`
  (proposed); `notes/step-374-spec075-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the rubric field counts; per-manifest results, delta
  placement, manifest order, claims (with the schema) and embedded-file
  shapes against `c2patool --crjson` on 59 files; Packagist for the two
  validators.
- Reasoned: not testing the codes again; the proposals in the open
  questions.
- Decided by Maurice: embedded files as `c2pa-rs` writes them;
  `Verifier::VERSION`; the minimal example's `@context`; `toCrJson()`
  with the validation time on the report; a dev-only schema validator.

## 2026-10-23 — SPEC-075 built: the crJSON document (step 375)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja akkoord" (SPEC-075, ADR-0006 and both open questions);
  "akkoord" (amendment 1).
- Produced: `src/Verifier/CrJsonDocument.php`; `toCrJson()` and
  `$validationTime` in `src/Verifier/VerificationReport.php`; `VERSION`
  and the time-keeping `verify()` in `src/Verifier/Verifier.php`;
  `--crjson` in `src/Cli/Command.php`; `opis/json-schema` in
  `require-dev`; `tests/Fixtures/crjson/` (schema and README);
  `tests/Unit/Verifier/CrJsonDocumentTest.php`; helpers moved to
  `tests/Shared.php`; the surface fixture and count (139); SPEC-075
  implemented with amendment 1; ADR-0006 accepted;
  `notes/step-375-crjson-document.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the validator against step 370's findings; the tests red
  (14 of 15) and green; four mutations; the corpus before and after (0 of
  1,842); `composer check` (1,182 passed).
- Reasoned: `0.8.0-dev` as the version until the release commit.
- Decided by Maurice: SPEC-075 and ADR-0006 approved; faithful v1
  claims; `manifests: []` without a store; amendment 1.

## 2026-10-23 — SPEC-076 drafted: the signature in crJSON (step 376)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord" (the outline, its six choices, and the push of steps
  374–375).
- Produced: the push; `specs/SPEC-076-crjson-signature.md` (draft);
  `notes/step-376-spec076-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: `c2patool`'s signature objects on 92 manifests; `c2pa-rs`
  0.91.1's DN mapping; the schema's DN definition; a census of 193 leaf
  certificates; C2PA 2.4 §13.2.1.
- Reasoned: writing a failed token's time.
- Decided by Maurice: the crJSON page's algorithm names; `c2pa-rs`'s
  serial form; the eight DN keys, last repeat wins; `Z` throughout; a
  failed but readable token written; `{}` for an unreadable signature.

## 2026-10-23 — SPEC-076 built: the signature in crJSON (step 377)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoorf" (SPEC-076 approved); "akkoord en ga verder"
  (amendment 1, and the next step).
- Produced: `signature()`, `certificateInfo()`, `distinguishedName()` in
  `src/Verifier/CrJsonDocument.php`; `readToken()` in
  `src/Timestamp/TimestampCheck.php`; `$serialHex` in
  `src/Trust/Certificate.php`; `tests/Unit/Verifier/CrJsonSignatureTest.php`;
  helpers moved to `tests/Shared.php`; SPEC-075's AC7 test without the
  signature exception; SPEC-076 implemented with amendment 1;
  `notes/step-377-crjson-signature.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: against `c2patool` on 92 manifests; red (8 of 12) and green;
  five mutations; the corpus before and after (0 of 1,842);
  `composer check` (1,194 passed).
- Reasoned: none beyond the spec.
- Decided by Maurice: SPEC-076 approved; amendment 1.

## 2026-10-23 — SPEC-077 drafted: the two trust lists as input (step 378)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja akkoord" (the outline, its five choices, and the push of
  steps 376–377).
- Produced: the push; `specs/SPEC-077-trust-lists-as-input.md` (draft);
  `notes/step-378-spec077-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the official lists' overlap; the writer fixtures under them
  and swapped; `control.png` with both, swapped, either alone, and
  without `trust_config`.
- Reasoned: refusing an empty list.
- Decided by Maurice: options on the existing command; exclusive with
  `--settings`; an empty list refused; one list alone allowed;
  byte-equality with `--settings` as the test.

## 2026-10-23 — SPEC-077 built: the two trust lists as input (step 379)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Ja, akkoord".
- Produced: `fromTrustLists()` in `src/Trust/TrustSettings.php`; the two
  options in `src/Cli/Command.php`; `tests/Unit/Cli/TrustListsTest.php`;
  `tests/Fixtures/trust/conformance-public/` (two lists, README);
  `docs/conformance-harness.md`; the surface fixture and count (140);
  SPEC-077 implemented; `notes/step-379-trust-lists.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: red (7, then 15 of 15) and green; four mutations;
  `composer check` (1,209 passed).
- Reasoned: no corpus run, since the default path did not change.
- Decided by Maurice: SPEC-077 approved.

## 2026-10-23 — SPEC-078 drafted: the programme's test certificate (step 380)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "het mag en push" (the public test key may be used, kept
  outside the repository; push steps 378–379); "doe optie 1".
- Produced: the push; `specs/SPEC-078-conformance-test-root.md` (draft);
  `notes/step-380-spec078-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: the conformance tool's test root and signing certificate;
  three probes signed with `c2patool` 0.28.2 in the scratchpad, verified
  here and by `c2patool` with and without `store.cfg`, under the official
  lists, and with one byte changed; `c2pa-rs` 0.91.1's EKU policy; C2PA
  2.4 §14.4.1 and §14.5.1.2.
- Reasoned: that the programme's tool calls these files trusted.
- Decided by Maurice: the public test key may be used by tooling,
  outside the repository; pin the current behaviour and name both
  differences (option 1), anchor-to-EKU association left for later.

## 2026-10-23 — SPEC-078 built: the programme's test certificate (step 381)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord".
- Produced: `bin/make-conformance-test-variants.php`;
  `tests/Fixtures/conformance-test/` (six files, two certificates, two
  settings files, README); `tests/Fixtures/c2patool/conformance-test/`
  (twelve answers); `tests/Unit/Verifier/ConformanceTestRootTest.php`;
  entries in `docs/comparison.md` and `docs/conformance.md`; SPEC-078
  implemented; `notes/step-381-conformance-test-root.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: the generator run (key in the scratchpad, deleted); the
  tests red (13 of 13) and green; `composer check` (1,222 passed); no
  `PRIVATE KEY` in the fixtures.
- Reasoned: none beyond the spec.
- Decided by Maurice: SPEC-078 approved.

## 2026-10-23 — The conformance table brought up to date (step 382)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat zijn die gaten?"; then "push en start 1".
- Produced: the push of steps 380–381; `docs/conformance.md` (eight
  rows, the count, the sorted lists); `notes/step-382-conformance-table.md`;
  rows in `NOTES.md` and `docs/milestones.md`.
- Measured: the changed rows against the code and the issues' states;
  the table recounted from its rows (111); the official trust lists'
  JSON (`ServiceStatus`, `StatusStartingTime`; two signer and one TSA
  service with an empty status) for the next step.
- Reasoned: the predicates read against the code.
- Decided by Maurice: the table first, then #9.

## 2026-10-23 — Step 379 addendum: a test that read the clock twice
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "er faalt wat".
- Produced: AC1 of `tests/Unit/Cli/TrustListsTest.php` with a fixed
  `--at` for both runs; an addendum to `notes/step-379-trust-lists.md`.
- Measured: CI run 39956383005 (PHP 8.3, AC1: the OCSP explanation's
  judged time one second apart); `vendor/bin/pest --group=SPEC-077`;
  `composer check`.
- Reasoned: the other two-run comparisons already fix the time or have
  no store.
- Decided by Maurice: none.

## 2026-10-23 — Trust anchors with dates measured (step 383)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "en wat nu?"; then "doe eerst 9".
- Produced: `notes/step-383-anchor-dates-measured.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: CI run 39956975972 green (8/8) after the step-379 fix; the
  programme's two JSON lists and their schema extension; every anchor's
  list date against its certificate; the fixtures under the official
  lists; `c2pa-rs` 0.91.1's source for anchor dates.
- Reasoned: the mapping of `trusted`/`untrusted` times onto §14.4.1's
  `notBefore`/`notAfter`.
- Decided by Maurice: #9 before the release.

## 2026-10-23 — SPEC-079 drafted: trust lists with dates (step 384)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, wat adviseer je voor lege status?"; then "akkoord en
  push".
- Produced: the push of step 383; `specs/SPEC-079-trust-list-dates.md`
  (draft); `notes/step-384-spec079-draft.md`; rows in `NOTES.md` and
  `docs/milestones.md`.
- Measured: ETSI TS 119 602's LoTE JSON schema; the two probes' times.
- Reasoned: the TSA list's dates at the token's `genTime`; the advice on
  the empty status.
- Decided by Maurice: the JSON lists through the existing options; an
  empty status is not used, and said.

## 2026-10-23 — SPEC-079 built: trust lists with dates (step 385)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord".
- Produced: `fromLote()`, `loteCertificates()`, `loteTimeline()` in
  `src/Trust/TrustSettings.php`; `$windows`, `$reasons` in
  `src/Trust/TrustAnchorSet.php`; `listedFault()` in
  `src/Trust/ChainCheck.php`; `tsaSettings()` in
  `src/Timestamp/TimestampCheck.php`; `tests/Unit/Trust/TrustListDatesTest.php`;
  the official JSON lists as fixtures; the surface fixture and count
  (142); `docs/conformance.md`, `docs/comparison.md`,
  `docs/conformance-harness.md`; SPEC-079 implemented; a correction in
  SPEC-077's Traceability; `notes/step-385-trust-list-dates.md`; rows in
  `NOTES.md` and `docs/milestones.md`.
- Measured: red (16 of 16) and green; five mutations; the corpus before
  and after (0 of 1,854); `composer check` (1,238 passed).
- Reasoned: reading AC6's "one service" as "one of its services".
- Decided by Maurice: SPEC-079 approved.

## 2026-10-23 — SPEC-079 amendment 1: only a removal limits an anchor (step 386)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push maar, wat is issue 9?"; "optie 2"; "ja".
- Produced: the push of step 385; SPEC-079 amendment 1 and its
  Traceability; `loteTimeline()` in `src/Trust/TrustSettings.php`; the
  explanation in `ChainCheck::listedFault()`;
  `tests/Unit/Trust/TrustListDatesTest.php` rewritten to the amendment;
  `docs/conformance.md`, `docs/comparison.md`,
  `docs/conformance-harness.md`, the fixture README;
  `notes/step-386-trust-list-dates-amended.md`; a row in `NOTES.md`.
- Measured: issue #9 and its comment (`gh issue view`); the tests red
  (6 of 18) and green; three mutations; the corpus before and after (0 of
  1,854); `composer check` (1,240 passed).
- Reasoned: which unplaceable entries could hide a removal.
- Decided by Maurice: back to his parking of 2026-09-24 for `notBefore`
  (option 2), with the amendment's text.

## 2026-10-23 — Gaps #12, #7 and #8 (step 387)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja push en dan overige gaten als het niet teveel werk is";
  then "ja die volgorde".
- Produced: the push of step 386; `docs/conformance.md` (three rows, the
  count, the lists); `notes/step-387-gaps-12-7-8.md`; a row in `NOTES.md`.
- Measured: the four issues and their comments; `c2pa-rs` 0.91.1 for
  `humanEntry`, `reviewRatings`, `session_keys`, `signerBinding`;
  C2PA 2.4 §18.3.5.
- Reasoned: that a custom code cannot reach the report; the sizes of #7
  and #8.
- Decided by Maurice: #12 by design, #7 and #8 parked, #1 next.

## 2026-10-23 — Gap #1 set aside (step 388)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord" (to setting #1 aside after the measurement).
- Produced: `docs/conformance.md` (the row, the count, the lists);
  `notes/step-388-gap-1.md`; rows in `NOTES.md` and `docs/milestones.md`.
- Measured: C2PA 2.4 chapters 15 and 18.3 and its CDDL; `c2pa-rs`
  0.91.1; the programme's rubrics for the rule.
- Reasoned: a content rule the programme checks on crJSON.
- Decided by Maurice: #1 by design.

## 2026-10-23 — Review of the release candidate; SPEC-070 amendment 3 (step 389)
- Model: Claude Opus 5.5, Claude Code CLI (and four Claude Code subagents
  as reviewers)
- Asked: "kan je eerst nog een goede review doen, van alle code, maar ook
  vooral de nieuwe dingen die je hebt toegevoegd."; "ja, ga verder
  hiermee"; "akkoord" (amendment 3).
- Produced: four reviews (validation time and CLI; crJSON; trust lists;
  all of `src/`); SPEC-070 amendment 3 and its Traceability;
  `recordedInStore()`, `below()`, `recordedBelow()`, `acknowledge()` in
  `src/Verifier/IngredientManifestCheck.php`;
  `tests/Unit/Verifier/AcknowledgementScopeTest.php`; four tests given the
  new record shape; `notes/step-389-acknowledgement-scope.md`; a row in
  `NOTES.md`.
- Measured: each reviewer's main findings re-run here; `c2pa-rs` 0.91.1's
  `from_store()` read; the tests red (5 of 8) and green; three mutations
  (one survived until cycle tests were added); the corpus before and
  after (0 of 1,854); `composer check` (1,250 passed).
- Reasoned: the ancestor rule from §18.16.12.4.
- Decided by Maurice: the order of the fixes; quiet handling (local
  commits until a release); amendment 3's text.

## 2026-10-23 — SPEC-035 amendment 6: redaction scope (step 390)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord" (to fixing the fourth review finding with the
  ancestor rule).
- Produced: SPEC-035 amendment 6 and its Traceability;
  `ManifestGraph::below()`; `ManifestStore::redacting()`,
  `scopedRedactions()`; `Manifest::$declared`, `withRedactions()`,
  `naming()`; `HashedUriCheck::notRedacted()` on `$declared`;
  `IngredientManifestCheck` using `below()`;
  `tests/Unit/Manifest/RedactionScopeTest.php`;
  `notes/step-390-redaction-scope.md`; a row in `NOTES.md`.
- Measured: the tests red and green; four existing tests failing on the
  first build (the lost `assertion.notRedacted`), green after; two
  mutations; the corpus before and after (0 of 1,854); `composer check`
  (1,258 passed).
- Reasoned: how hard the finding is to use after step 389.
- Decided by Maurice: fix it with the ancestor rule.

## 2026-10-23 — SPEC-079 amendment 2, timeline (step 391)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" (to the four proposed amendments for review findings 3, 5,
  6 and 7, built in that order).
- Produced: SPEC-079 amendment 2 (approved) and its Traceability for the
  timeline; `TrustSettings::fromTrustLists()`, `fromLote()`,
  `loteTimeline()`, `outside()`, `bothTrust()`, `rfc3339()`; AC8 tests in
  `tests/Unit/Trust/TrustListDatesTest.php`;
  `notes/step-391-lote-timeline.md`; a row in `NOTES.md`.
- Measured: the reviewer's sixteen probes through `bin/c2pa-verify`
  (five wrong `Trusted`); the new tests red, green; six mutations, one
  surviving until a case was added; `composer check` (1,274 passed).
- Decided by Maurice: the amendments and their order.

## 2026-10-23 — SPEC-079 amendment 2, EKU choice (step 392)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "ja" as step 391.
- Produced: `ChainCheck::reaches()`; the time passed through
  `kindNote()`, `acceptedEkus()` (now public) and their callers;
  `tests/Unit/Trust/EntryTimeTest.php`; SPEC-079's Traceability;
  `notes/step-392-entry-time.md`; a row in `NOTES.md`.
- Measured: the tests red (3 of 8) and green; five mutations; the corpus
  before and after (0 of 1,854); `composer check` (1,282 passed).
- Decided by Maurice: none beyond the amendment.

## 2026-10-23 — SPEC-074 and SPEC-075 amendment 2: crJSON values (step 393)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "ja" as step 391.
- Produced: SPEC-074 and SPEC-075 amendment 2 (approved) and their
  Traceability; `CrJsonValue::map()` (NUL keys), `CrJsonValue::fromJson()`;
  `CrJsonDocument::assertion()` using it; AC8 in
  `tests/Unit/Cbor/CrJsonValueTest.php`, AC10 in
  `tests/Unit/Verifier/CrJsonSignatureTest.php`;
  `notes/step-393-crjson-crashes.md`; a row in `NOTES.md`.
- Measured: the tests red and green; three mutations; the reviewer's two
  probes before (exit 255, 2) and after (exit 1, whole documents);
  `composer check` (1,290 passed).
- Decided by Maurice: none beyond the amendments.

## 2026-10-23 — SPEC-078 amendment 1: the generator guard (step 394)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "ja" as step 391.
- Produced: SPEC-078 amendment 1 (approved) and its Traceability;
  `ctInside()` in `bin/make-conformance-test-variants.php`; `.gitignore`
  (`*.pk8`, `conformance-test-keys-*/`); AC6 in
  `tests/Unit/Verifier/ConformanceTestRootTest.php`;
  `notes/step-394-generator-guard.md`; a row in `NOTES.md`.
- Measured: `realpath()` on the repository spelled in capitals; the test
  too weak at first, then red and green; three mutations; `composer check`
  (1,293 passed).
- Decided by Maurice: none beyond the amendment.

## 2026-10-23 — SPEC-071 amendment 1: BMFF offset tables (step 395)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja meet 2", then "doe A".
- Produced: SPEC-071 amendment 1 and its Traceability; `OFFSET_TABLES`,
  `ALLOWED_WHOLE` and `refusedExclusion()` in `src/Hash/BmffHashCheck.php`;
  AC6 and updated cases in `tests/Unit/Hash/BmffExclusionAllowListTest.php`;
  three tests moved with `video1.mp4`; `docs/comparison.md`;
  `notes/step-395-bmff-offset-tables.md`; a row in `NOTES.md`.
- Measured: C2PA 2.4 §18.6.2 read; three files signed with c2patool
  0.28.2 (scratch, test key outside the repository) and their exclusions;
  a change to the chunk offsets on both kinds of file; c2pa-rs 0.91.1
  and 0.88.0 source read; the 46 BMFF fixtures surveyed; a chunk-layout
  check (option B) on every real file; the tests red, green; three
  mutations; the corpus before and after (10 files, one by verdict);
  `composer check` (1,293 passed).
- Decided by Maurice: option A.

## 2026-10-23 — SPEC-073 amendment 1: the clock read once (step 396)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "doe 1 nog" (the review's low items, before 0.8.0).
- Produced: SPEC-073 amendment 1 and its Traceability; the clock passed
  through `Verifier::verify()`, `inspect()`, `check()` and
  `IngredientManifestCheck::check()`, `manifest()`; AC6 in
  `tests/Unit/Verifier/ValidationTimeTest.php`;
  `notes/step-396-clock-once.md`; a row in `NOTES.md`.
- Measured: the tests red and green; a wording regression caught; three
  mutations; the corpus before and after (0 of 1,854); `composer check`
  (1,296 passed).
- Decided by Maurice: do the low items.

## 2026-10-23 — SPEC-073 amendment 2: the `--at` year range (step 397)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-073 amendment 2 and its Traceability (the heading the
  first edit dropped restored); `Command::rfc3339()`; AC5 cases in
  `tests/Unit/Verifier/ValidationTimeTest.php`;
  `notes/step-397-at-year-range.md`; a row in `NOTES.md`.
- Measured: the tests red and green; two mutations; `composer check`
  (1,303 passed).
- Decided by Maurice: none beyond the item.

## 2026-10-23 — SPEC-019 amendment 4: stderr escapes (step 398)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-019 amendment 4 and its Traceability; `Command::shown()`
  and its use on every stderr line; AC15 in
  `tests/Unit/Cli/CommandTest.php`; `notes/step-398-stderr-escapes.md`; a
  row in `NOTES.md`.
- Measured: the tests red (7) and green; two mutations; the crJSON
  no-store line seen as hex before; `composer check` (1,310 passed).
- Decided by Maurice: none beyond the item.

## 2026-10-23 — SPEC-075 amendment 3: crJSON own results (step 399)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-075 amendment 3 and its Traceability;
  `CrJsonDocument::ownResultsOf()`; AC11 in
  `tests/Unit/Verifier/CrJsonDocumentTest.php`;
  `notes/step-399-crjson-own-results.md`; a row in `NOTES.md`.
- Measured: the test red on the old logic, green after; crJSON of 927
  fixtures before and after (0 moved); `composer check` (1,311 passed).
- Decided by Maurice: none beyond the item.

## 2026-10-23 — SPEC-076 amendment 1: timeStampInfo (step 400)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-076 amendment 1 and its Traceability;
  `TimestampCheck::readToken()` (`$judged`), `CrJsonDocument::signature()`;
  AC7 in `tests/Unit/Verifier/CrJsonSignatureTest.php`;
  `notes/step-400-timestampinfo-judged.md`; a row in `NOTES.md`.
- Measured: the timeStamp urls over the fixtures; the test red and
  green; two mutations; `composer check` (1,312 passed).
- Decided by Maurice: none beyond the item.

## 2026-10-23 — A test for the fragmented path's time (step 401)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: an AC4 case in `tests/Unit/Verifier/ValidationTimeTest.php`;
  SPEC-073's Traceability; `notes/step-401-fragmented-time-test.md`; a row
  in `NOTES.md`.
- Measured: the fixture at three times; the mutation failing two cases;
  `composer check` (1,315 passed).
- Decided by Maurice: none beyond the item.

## 2026-10-23 — SPEC-079 amendment 3: the backdating limit (step 402)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-079 amendment 3; `notes/step-402-tsa-backdating-limit.md`;
  a row in `NOTES.md`.
- Reasoned: the limit and what a list can do; nothing measured.
- Decided by Maurice: none beyond the item.

## 2026-10-23 — SPEC-007 amendment 9: duplicate assertion labels (step 403)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: the same "doe 1 nog".
- Produced: SPEC-007 amendment 9 and its Traceability; `Manifest::read()`;
  AC21 in `tests/Unit/Manifest/ManifestStoreTest.php`;
  `notes/step-403-duplicate-assertion-label.md`; a row in `NOTES.md`.
- Measured: a forged second box built in the test (red, green); the
  corpus before and after (0 of 1,854); `composer check` (1,316 passed).
- Decided by Maurice: none beyond the items.

## 2026-10-23 — The release commit for 0.8.0 (step 404)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja bereid voor".
- Produced: `CHANGELOG.md` 0.8.0, `README.md`, `Verifier::VERSION`,
  `SECURITY.md` (the review's findings), `notes/step-404-release-0.8.0.md`,
  a row in `NOTES.md`.
- Measured: the corpus against `v0.7.1`; `bin/package-check.php`;
  `bin/api-check.php` (142); `composer check` (1,316 passed); the first
  release of each finding by `git log -S` and `git tag --contains`.
- Decided by Maurice: prepare the release; the push, tag and any
  advisory are still his.

## 2026-10-23 — 0.8.0 released (step 405)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push maar", then "tag maar".
- Produced: the push of `main`, the annotated tag `v0.8.0`,
  `notes/step-405-release-0.8.0.md`, a row in `NOTES.md`.
- Measured: CI on `main` and on the tag (8/8 each); Packagist's metadata;
  a fresh install from Packagist and three calls on it.
- Decided by Maurice: push, tag; no advisory; c2patool's behaviour on the
  offset rewrite not named.

## 2026-10-24 — A plan for testing the manifest graph (step 406)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: what to check or do next on the verifier at 0.8.0; then "schrijf
  de meetopzet voor punt 2" (test the ingredient and graph part), and
  "akkoord, drie keer ja, begin met step 406".
- Produced: `notes/step-406-graph-fuzz-plan.md`, a row in `NOTES.md`.
- Measured: line coverage with pcov of five graph classes under
  `bin/fuzz.php 406 5 --trust`, `406 0 --trust` and the Pest suite; the
  unmutated run on a `v0.7.1` worktree; the 58 suspects against
  `c2patool` 0.27.22, 0.28.1 and 0.28.2. Reasoned: that byte flips cannot
  yield a correctly signed graph of another shape.
- Decided by Maurice: the plan; the attacker may hold a trusted key;
  `c2patool` compared on suspects; the generator committed to `bin/`.

## 2026-10-24 — A fuzzer for the manifest graph (step 407)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met step 407".
- Produced: `bin/graph-fuzz.php`, `notes/step-407-graph-fuzz.md`, a row in
  `NOTES.md`.
- Measured: the calibration and 2,000 random plans (seed 407) against
  this tree and against a `v0.7.1` worktree; `c2patool` 0.28.2 on the
  three 0.8.0 findings; `composer check`. Reasoned: how hard finding 2 is
  to use.
- Decided by Maurice: none in this step beyond step 406's.

## 2026-10-24 — The hash of every reference is checked (step 408)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, eerst repareren, begin met bevinding 1", then
  "akkoord, keuze A".
- Produced: `src/Verifier/IngredientManifestCheck.php`, SPEC-021
  amendment 7 and AC12, AC12 tests, `tests/Fixtures/graph-fuzz/` and
  `tests/Fixtures/c2patool/graph-fuzz/`, `--export`/`--only` and one
  calibration plan in `bin/graph-fuzz.php`, `docs/comparison.md`,
  `docs/reading-c2pa-2.4.md`, `notes/step-408-every-reference-hash.md`,
  a row in `NOTES.md`.
- Measured: the AC12 tests red then green; four mutations; the corpus
  before and after; `bin/graph-fuzz.php 407 2000`; `c2patool` 0.28.2 on
  the fixtures; `composer check`. Reasoned: §15.11.3.3.2 per assertion,
  from the repository's reading of the specification.
- Decided by Maurice: fix first; choice A (hash per reference, manifest
  validated once).

## 2026-10-24 — No redaction of the active manifest through a cycle (step 409)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, keuze 1" (the narrow fix for the second graph-fuzz
  finding).
- Produced: `src/Manifest/ManifestStore.php`, SPEC-035 amendment 7 and
  AC12, AC12 tests in `tests/Unit/Manifest/RedactionScopeTest.php`,
  `tests/Fixtures/graph-fuzz-cycle/` and
  `tests/Fixtures/c2patool/graph-fuzz-cycle/`, the self-redaction
  prediction and one calibration plan in `bin/graph-fuzz.php`,
  `notes/step-409-active-redaction-cycle.md`, a row in `NOTES.md`.
- Measured: the AC12 tests red then green; three mutations; the corpus
  before and after; `bin/graph-fuzz.php` on seeds 407–410, and seed 409
  against the code before the change; `c2patool` 0.28.2 on the fixtures
  and the new calibration plan; `composer check`. Reasoned: that the case
  needs the active manifest's label in advance.
- Decided by Maurice: choice 1; acknowledging a cyclic reference left for a
  separate step.

## 2026-10-24 — No record speaks for a cycle (step 410)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met keuze 2" (a cyclic reference may not be
  acknowledged; corpus measured first).
- Produced: `src/Manifest/ManifestGraph.php` (`$cyclic`),
  `src/Verifier/IngredientManifestCheck.php` (`recordedInStore()`),
  SPEC-070 amendment 4 with AC12 and AC13, AC12 tests in
  `tests/Unit/Verifier/AcknowledgementScopeTest.php`,
  `tests/Fixtures/graph-fuzz-cycle-acknowledged/` and its `c2patool`
  output, the oracle rule and two calibration plans in
  `bin/graph-fuzz.php`, a row in `docs/comparison.md`,
  `notes/step-410-cycle-not-acknowledged.md`, a row in `NOTES.md`.
- Measured: cyclic statuses over the corpus (0 in 7,159 runs); the oracle
  against the unchanged verifier; the tests red then green; four
  mutations; the corpus before and after; `bin/graph-fuzz.php` on seeds
  407–410; `c2patool` 0.28.2 on the fixtures; `composer check`. Reasoned:
  that a cycle is not an error in one ingredient's claim (§18.16.12.4).
- Decided by Maurice: choice 2, with the corpus measured first.

## 2026-10-24 — The graph fuzzer aims at what may be acknowledged (step 411)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met de generatorverbetering. En wat houdt dat
  in?", then "akkoord, bouw het zo".
- Produced: tree plans and aimed records in `bin/graph-fuzz.php`,
  `notes/step-411-graph-fuzz-aimed-records.md`, a row in `NOTES.md`.
- Measured: where the records aim and how many verdicts rest on an
  acknowledgement, before and after (an instrumented copy, not
  committed); the old and new generator against `v0.7.1` and `v0.8.0`,
  WRONG runs classed by cause; seeds 407–410 on the current code;
  `composer check`. Reasoned: that a verdict resting on an acknowledgement
  is where an acknowledgement fault shows.
- Decided by Maurice: 50% tree plans, 70% aimed records.

## 2026-10-24 — The release commit for 0.8.1 (step 412)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bereid 0.8.1 voor".
- Produced: `CHANGELOG.md` (0.8.1), `README.md` (tag), `SECURITY.md`
  (two findings, one changed rule), `src/Verifier/Verifier.php`
  (`VERSION`), `notes/step-412-release-0.8.1.md`, a row in `NOTES.md`.
- Measured: the affected versions from the tags; `v0.8.0` against the
  new fixtures; the corpus against `v0.8.0`; `bin/api-check.php`;
  `bin/package-check.php`; `composer check`. Reasoned: that versions
  before `0.7.1` carry the first finding too (same code, not run).
- Decided by Maurice: to prepare 0.8.1. Push, tag and advisory not yet.

## 2026-10-24 — 0.8.1 released (step 413)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en tag v0.8.1, geen advisory".
- Produced: the push of `main`, the annotated tag `v0.8.1`,
  `notes/step-413-release-0.8.1.md`, a row in `NOTES.md`.
- Measured: CI on the commit and the tag; Packagist's metadata; a fresh
  `composer require` checked on four fixtures and `fixture-signed.jpg`.
- Decided by Maurice: push and tag; no advisory.

## 2026-10-24 — Update manifests in the graph fuzzer (step 414)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg de graph-fuzzer-uitbreiding eerst uit"; "akkoord, begin met
  step 414".
- Produced: update manifests, their faults, the binding manifest and 16
  calibration plans in `bin/graph-fuzz.php`; judging of checkouts older
  than the acknowledged flag; `notes/step-414-graph-fuzz-update-manifests.md`,
  a row in `NOTES.md`.
- Measured: the calibration and seeds 414–416 on this tree; the
  calibration and seed 414 against `v0.2.1` and `v0.2.2` (worktrees with a
  copied `vendor/`), the WRONG plans compared and classed by shape;
  `c2patool` 0.28.2 on an unreached update manifest with a fault; plan
  counts from an instrumented copy (not committed); `composer check`
  (one unexplained failure in a first run, green twice after).
  Reasoned: which of the 0.2.2 fixes the 44 active-update plans belong to.
- Decided by Maurice: the extension as explained; calibration against an
  old checkout.

## 2026-10-24 — The update-manifest rules skip an unreached manifest (step 415)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg het verschil bij het onbereikte update-manifest eerst uit";
  "akkoord, begin met amendment 8".
- Produced: SPEC-022 amendment 8 and AC11; `UpdateManifestCheck::check()`
  and `Verifier` (the graph's `unreferenced` list skipped);
  `tests/Fixtures/graph-fuzz-update/` and its `c2patool` output; AC11 in
  `UpdateManifestTest`; two calibration plans and the reached-only rule in
  `bin/graph-fuzz.php`; the §15.11.3.3 row in `docs/reading-c2pa-2.4.md`;
  `notes/step-415-unreached-update-manifests.md`, a row in `NOTES.md`.
- Measured: AC11 red, then green; two mutations; `c2patool` 0.28.2 and
  0.27.22 on the five fixtures; the corpus (1,882 runs) against `v0.8.1`;
  graph fuzz calibration and seeds 414–416; `composer check`. Reasoned:
  that the strictness protected no verdict.
- Decided by Maurice: amendment 8.

## 2026-10-25 — C2PA 2.5 and the key that fits the algorithm (step 416)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Is er een nieuwe spec voor c2pa uit? En moet deze verifier daar
  aan voldoen?", then "wat adviseer je?", "akkoord, begin met punt 1" (the
  algorithm and key matching) and "akkoord, doe stap 2" (document it).
- Produced: SPEC-009 amendment 4; the 2.5 sentence and the curve row in
  `docs/reading-c2pa-2.4.md`; `notes/step-416-c2pa-2.5-key-fit.md`, a row
  in `NOTES.md`. No code.
- Measured: the 2.5 version selector and Appendix F on spec.c2pa.org; the
  commits of `c2pa-org/specifications` (`gh api`); the 2.5 text fetched
  and hashed, grepped for the 2.4 curve sentence (0 hits); `c2pa-rs`
  releases and issues for 2.5 work (`gh`). Reasoned: that a crossed curve
  pairing makes no verdict wrongly `Valid`; `c2patool` on such a file not
  measured.
- Decided by Maurice: read 2.5's clarifications first and build nothing
  for 2.5 yet; keep AC6 and document it.

## 2026-10-25 — C2PA 2.5 and the references between actions and ingredients (step 417)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met punt 2", then "akkoord, documenteer
  en begin met punt 3".
- Produced: `notes/step-417-c2pa-2.5-action-references.md`; the 2.5
  section in `docs/milestones.md`; five rows of
  `docs/reading-c2pa-2.4.md` annotated; a row in `NOTES.md`. No code.
  Step 416 pushed.
- Measured: the 2.4 text fetched and hashed; the actions, references and
  ingredient sections of 2.4 and 2.5 diffed; `gh search code` on
  `contentauth/c2pa-rs` for the new 2.5 names. Reasoned: that no change
  makes a verdict wrongly `Valid`; that a sentence in 2.5 §14.11.3.2
  contradicts the one before it.
- Decided by Maurice: no code for 2.5's action rules; document them as
  waiting for `c2pa-rs`.

## 2026-10-25 — C2PA 2.5 and the dates of a TSA anchor (step 418)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, documenteer en begin met punt 3" (TSA anchor validity),
  then "akkoord, documenteer en push".
- Produced: SPEC-079 amendment 4; the §13.4.2 row and step 418 in
  `docs/milestones.md`; `notes/step-418-c2pa-2.5-tsa-anchor-dates.md`, a
  row in `NOTES.md`. No code. Steps 417 and 418 pushed.
- Measured: 2.4 §14.4.2 and 2.5 §13.4.2 read side by side in the fetched
  texts; 2.5 grepped for ETSI TS 119 602 and LoTE (two hits, neither a
  date mapping); `src/` and `docs/` grepped for `trustListUris` (none).
  Reasoned: that 2.5 makes SPEC-079's `genTime` normative and leaves
  amendment 1 untouched.
- Decided by Maurice: document without code; push steps 417 and 418.

## 2026-10-25 — The corpus against c2patool 0.28.3 (step 419)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is c2pa-rs en c2patool al bezig met 2.5?", then "akkoord, leg de
  meting tegen 0.28.3 uit", "akkoord, meet tegen 0.28.3" and "akkoord,
  documenteer en push".
- Produced: `notes/step-419-c2patool-0.28.3.md`; a paragraph in
  `docs/comparison.md`; 0.28.3's answer in `tests/Fixtures/jpeg/README.md`;
  a row in `NOTES.md`. No code. Throwaway runner and normaliser in a
  scratch directory, not committed.
- Measured: `gh` searches of `contentauth/c2pa-rs` and `contentauth/c2patool`
  for 2.5 work (live video only, by a contributor); the `c2pa` 0.91.3–0.91.6
  release notes; the 0.28.3 zip's SHA-256 against GitHub's digest;
  0.28.2 and 0.28.3 over 770 fixtures in two settings (3,080 runs; a first
  interleaved attempt discarded); `bin/c2pa-verify` on the moved file.
  Reasoned: why the file moved and that keeping the refusal is right.
- Decided by Maurice: measure, then document without code.

## 2026-10-25 — A time-stamp with a SHA-1 imprint (step 420)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, leg de drie probes uit", "akkoord, begin met probe 1",
  then "akkoord, leg vast en push".
- Produced: the `imprint` option, two probes and version labels in
  `bin/make-tsa-matrix.php`; the two probes' fixtures and `c2patool`
  answers (0.27.22, 0.28.1, 0.28.3); SPEC-062 amendment 3 and AC8;
  `TsaMatrixTest` (count, the named lists, AC8); the matrix README;
  a paragraph in `docs/comparison.md`; `notes/step-420-sha1-imprint-probe.md`,
  a row in `NOTES.md`.
- Measured: `c2pa-rs` PRs 2785 and 2830 read; `TstInfo` read; the matrix
  in scratch with 0.28.2 and 0.28.3 (a first run with the unedited
  generator discarded); the fixtures with 0.28.1 and 0.27.22; 0.28.3 on
  the fixtures; `bin/c2pa-verify` without settings; AC8 red by a SHA-1
  mutation, then green; `composer check`. Reasoned: that no code is
  needed.
- Decided by Maurice: the probe, and SPEC-062 amendment 3.

## 2026-10-25 — An Ed25519 signer certificate with parameters (step 421)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, leg probe 2 uit", "akkoord, meet probe 2", then
  "akkoord, amendement voor alleen de ondertekenaar".
- Produced: `bin/make-ed25519-params-variants.php`; four fixtures under
  `tests/Fixtures/profile-ed25519/` with `c2patool` 0.28.2 and 0.28.3
  answers; `CertificateExtensions::$ed25519Parameters` and a rule in
  `CertificateProfileCheck::checkLeaf()`; `Ed25519ParametersTest`;
  SPEC-015 amendment 11 and AC15; rows in `docs/reading-c2pa-2.4.md` and
  `docs/comparison.md`; `notes/step-421-ed25519-parameters.md`, a row in
  `NOTES.md`.
- Measured: `c2pa-rs` PR 2785's patch read; the probes in scratch and as
  fixtures with 0.28.2, 0.28.3, `openssl verify` and this verifier, with
  and without settings; AC15 red, then green; the corpus before and after
  (no existing file moved); `composer check`. Reasoned: that a parameter
  above the signer prevents no wrong `Valid` (ADR-0005).
- Decided by Maurice: the amendment, for the signer only.

## 2026-10-25 — An ECDSA algorithm under a key on another curve (step 422)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en leg probe 3 uit", "akkoord, meet probe 3", then
  "akkoord, amendement 5, alleen signingCredential.invalid".
- Produced: `bin/make-ecdsa-pairing-variants.php`; six fixtures under
  `tests/Fixtures/ecdsa-pairing/` with `c2patool` 0.28.2 and 0.28.3
  answers; `SignatureVerifier::PAIRED_CURVES` and a rule in
  `requireFit()`; `EcdsaPairingTest` and AC6 restated in
  `SignatureVerifierTest`; the `es256-p384` vector now expects an
  exception; SPEC-009 amendment 5; rows in `docs/reading-c2pa-2.4.md`,
  `docs/milestones.md`, `docs/comparison.md`;
  `notes/step-422-ecdsa-pairing.md`, a row in `NOTES.md`.
- Measured: the probes with `c2patool` 0.27.22, 0.28.1, 0.28.2, 0.28.3,
  `c2pa-web` 0.15.3 (headless Chrome, no network), `openssl dgst -verify`
  and this verifier, with and without settings; `c2pa-rs`
  `cose/verifier.rs` and `c2pa_raw_crypto` 0.1.2's ECDSA validators read;
  AC6 and AC13 red, then green; the corpus before and after (only the new
  probes moved); `composer check`. Reasoned: that the signature is sound,
  so only `signingCredential.invalid` is reported.
- Decided by Maurice: the amendment, with `signingCredential.invalid` only.

## 2026-10-25 — The release commit for 0.8.2 (step 423)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is de verifier nu helemaal in sync met c2patool en c2pa-rs etc?",
  then "akkoord, bereid 0.8.2 voor".
- Produced: CHANGELOG 0.8.2, README, `Verifier::VERSION`, a SECURITY.md
  entry, `notes/step-423-release-0.8.2.md`, a row in `NOTES.md`.
- Measured: `v0.8.1` on the new probes (all `Trusted`); the corpus
  against `v0.8.1` (12 of 1,906 runs moved, all new fixtures);
  `bin/api-check.php` (142 symbols); `bin/package-check.php`;
  `composer check` (1,345 passed, 1 skipped); `bin/spec-check.php`.
  Reasoned: the crossed pairing was accepted from `0.1.0` on; the two
  signatures are not counted among the wrong verdicts.
- Decided by Maurice: preparing 0.8.2; tag and publication not yet.

## 2026-10-25 — 0.8.2 released (step 424)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en tag v0.8.2", then the library, the Drupal
  module, the plugin and the demo, and "akkoord, schrijf de note en push
  alle drie".
- Produced: tag `v0.8.2`; `notes/step-424-release-0.8.2.md`, a row in
  `NOTES.md`.
- Measured: CI on the commit and the tag (8/8 each); Packagist; a fresh
  install of `^0.8.2` and four probes with their settings.
- Decided by Maurice: the release, and each downstream update.

## 2026-10-25 — The reading of C2PA 2.4 brought up to date (step 425)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Ik wil goed nagaan of ik alles van spec 2.4 heb geimplementeerd
  voordat ik 2.5 ga doen", then "akkoord, doe stap 1".
- Produced: `docs/reading-c2pa-2.4.md` (38 rows, the status-code list, the
  tally), `docs/milestones.md` (a section for the four steps),
  `notes/step-425-reading-2.4-up-to-date.md`, a row in `NOTES.md`.
- Measured: the open rows read against `src/`; each cited test found in its
  file with `grep -F`; the 2.4 code table extracted from the spec's HTML
  and compared with `StatusCode` with `comm`; the verdicts counted by
  script before and after (`git show HEAD:` against the working copy).
- Decided by Maurice: the four-step approach; this step first.

## 2026-10-25 — The open rows of the 2.4 reading sorted (step 426)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en doe stap 2".
- Produced: a section *The open rows sorted* in `docs/reading-c2pa-2.4.md`,
  a row in `docs/milestones.md`, `notes/step-426-open-rows-sorted.md`, a
  row in `NOTES.md`; step 425 pushed.
- Measured: none. Reasoned: each of the 60 open rows and its pack note
  read against the question whether it can give a wrong `Valid`.
- Decided by Maurice: none in this step; the probes wait for his word.

## 2026-10-25 — A claim without `alg` (step 427)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en begin met de eerste probe", then "akkoord,
  bouw amendement 9 en optie 1".
- Produced: `bin/make-claim-alg-variants.php`, `tests/Fixtures/claim-alg/`
  (three probes, the public root, settings, README) and their `c2patool`
  answers; SPEC-027 amendment 9 and AC10; `tests/Unit/Hash/ClaimAlgTest.php`;
  the fix in `src/Hash/BmffHashCheck.php`; a row in `docs/comparison.md`;
  `docs/reading-c2pa-2.4.md`, `docs/milestones.md`,
  `notes/step-427-claim-without-alg.md`, a row in `NOTES.md`; step 426
  pushed.
- Measured: the probes with `c2patool` 0.28.1 and 0.28.3 and with this
  verifier; the test red, then green; all 949 fixtures through the
  verifier after the change (only the probe reaches the new status);
  `composer check`.
- Decided by Maurice: amendment 9; for a claim without `alg` whose entries
  name their own, follow the specification and record the difference
  (option 1).

## 2026-10-25 — A claim `alg` outside §13.1 (step 428)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met vraag 2".
- Produced: a fourth probe in `bin/make-claim-alg-variants.php` (all four
  rebuilt with new throw-away keys) and its `c2patool` answers; a second
  AC10 test in `ClaimAlgTest`; SPEC-027 AC10 extended;
  `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, `docs/milestones.md`,
  the fixture README, `notes/step-428-claim-alg-outside-the-list.md`, a
  row in `NOTES.md`; step 427 pushed.
- Measured: the probe with `c2patool` 0.28.1 and 0.28.3 and this verifier
  (all `Trusted`); the pinning test red under a one-run mutation of
  `assertionOf()`, green without it; `composer check`.
- Decided by Maurice: none in this step.

## 2026-10-25 — Every reference of a `c2pa.opened` is the one parent (step 429)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met vraag 3", "akkoord, optie 2, meet
  eerst c2pa.placed", "akkoord, bouw amendement 3", and, after a fifth
  probe showed a second leniency, "akkoord, optie 2, bouw amendement 3".
- Produced: `bin/make-opened-reference-variants.php`,
  `tests/Fixtures/opened-references/` (seven probes, the public root,
  settings, README) and their `c2patool` answers; SPEC-033 amendment 3 and
  AC10; `tests/Unit/Manifest/OpenedReferencesTest.php`; the rule in
  `src/Manifest/ActionsCheck.php`; a row in `docs/comparison.md`;
  `docs/reading-c2pa-2.4.md`, `docs/milestones.md`,
  `notes/step-429-opened-references.md`, a row in `NOTES.md`; step 428
  pushed.
- Measured: probes for `opened`, `placed`, `removed`, `transcoded` and
  `repackaged` with `c2patool` 0.28.1, 0.28.2 and 0.28.3 (scratch), the
  seven kept probes with 0.28.1 and 0.28.3; the test red, then green; all
  957 fixtures before and after; `composer check`.
- Decided by Maurice: option 2 (refuse rather than record); the wider
  rule (every reference must be the one parent) over the narrower one
  (unresolvable references only).

## 2026-10-25 — An ingredient's own stapled `revoked` (step 430)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met vraag 4", then "akkoord, optie 2,
  bouw het amendement".
- Produced: `bin/make-ingredient-staple-variants.php` (built from the
  helpers of `bin/make-revocation-variants.php`),
  `tests/Fixtures/ingredient-staple/` (six probes, the public root,
  settings, README) and their `c2patool` answers; SPEC-066 amendment 2 and
  AC8; `tests/Unit/Trust/IngredientStapleTest.php`; the change in
  `src/Verifier/IngredientManifestCheck.php`; a row in
  `docs/comparison.md`; `docs/reading-c2pa-2.4.md`, `docs/milestones.md`,
  `notes/step-430-ingredient-staple.md`, a row in `NOTES.md`; step 429
  pushed.
- Measured: the probes with `c2patool` 0.28.1, 0.28.2 and 0.28.3 and this
  verifier; the test red, then green; all 963 fixtures before and after,
  every code compared; `composer check`.
- Decided by Maurice: option 2 (read an ingredient's own staple for a
  `revoked` only) over recording the equality alone.

## 2026-10-25 — Step 431: the covered rows of §15.1–§15.9, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en doe eerst stap 3", then, after the proposal, "akkoord, bouw stap 431": check that each covered row has a test that fails when the rule breaks, starting with §15.1–§15.9.
- Produced: `bin/make-anchor-in-chain-variants.php`, `tests/Fixtures/anchor-in-chain/`, `tests/Fixtures/c2patool/anchor-in-chain/`; variants `binding/alg-missing-everywhere` and `claim/signature-uri-other-box` (new entries in `bin/make-data-hash-variants.php` and `bin/make-claim-variants.php`, the existing variants regenerated byte-identical); tests in `DataHashCheckTest` AC7, `ManifestStoreTest` AC10, `RevocationBeyondStapleTest` AC1; ten rows of `docs/reading-c2pa-2.4.md`; `notes/step-431-covered-rows-15-1-to-15-9.md`, a row in `NOTES.md`, `docs/milestones.md`. No change under `src/`.
- Measured: 35 mutations of `src/`, one at a time, with a scratch harness (replace, run the cited tests and then `vendor/bin/pest --parallel`, restore, `git status src`); the three new tests red under their mutation, green without; `c2patool` 0.28.1 and 0.28.3 on the new fixtures; `composer check`.
- Reasoned: that the surviving revoked-CA mutation is equivalent (the branch is reached past the leaf only after the walk would already have refused the path).
- Decided by Maurice: the scope §15.1–§15.9 first; build step 431 as proposed.

## 2026-10-25 — Step 432: the covered rows of §15.10–§15.12, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §15.10 tot en met §15.12", then "akkoord, bouw stap 432".
- Produced: `bin/make-claim-signature-missing-variant.php`; new variants in `bin/make-data-hash-variants.php` (`hard-bindings-mixed`, the second-binding variant made a function of its label; the existing variants regenerated byte-identical) and `bin/make-fragmented-variants.php` (`seg_3-no-merkle`); fixtures `binding/hard-bindings-mixed`, `redactions/claim-signature-missing.png`, `bmff-fragmented/broken/seg_3-no-merkle.m4s`, and `c2patool` output for the last two; tests in `DataHashCheckTest` AC11, `UpdateManifestTest` AC4, `IngredientManifestCheckTest` AC3, `RedactionTest` AC2, `FragmentedVerifierTest` AC3; twelve rows of `docs/reading-c2pa-2.4.md`; `notes/step-432-covered-rows-15-10-to-15-12.md`, a row in `NOTES.md`, `docs/milestones.md`. No change under `src/`.
- Measured: 93 mutations of `src/` with the scratch harness (cited tests, then the whole suite, then the 972-file corpus for the survivors), each restored; the six new tests red under their mutation, green without; `c2patool` 0.28.1 and 0.28.3 on the new fixtures; `composer check` (1,354 passed, 1 skipped).
- Reasoned: that two surviving mutations only make the verifier stricter, and that the past-the-end check is equivalent at the level of the code.
- Decided by Maurice: §15.10–§15.12 next; build step 432 as proposed, with external references in an ingredient manifest as step 433.

## 2026-10-25 — Step 433: external references in an ingredient manifest
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw stap 433".
- Produced: `bin/make-ingredient-reference-variants.php`; `tests/Fixtures/ingredient-reference/` (three probes, the throw-away root, settings, README) and `tests/Fixtures/c2patool/ingredient-reference/`; a test in `IngredientManifestCheckTest` AC7; a row of `docs/reading-c2pa-2.4.md`; `notes/step-433-ingredient-external-reference.md`, a row in `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 432 pushed.
- Measured: the three probes with `c2patool` 0.28.1 and 0.28.3 and this verifier; the test red with the check removed from `IngredientManifestCheck::manifest()`, green with it; `composer check`.
- Decided by Maurice: build step 433 as proposed.

## 2026-10-25 — Step 434: the covered rows of §14, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §14".
- Produced: `bin/make-ocsp-responder-variants.php` and `tests/Fixtures/ocsp/responder/`; two probes in `bin/make-trust-matrix.php` (`int-pss-mgf1-sha384`, `int-version-2`) with their fixtures and `c2patool` answers; `tests/Fixtures/c2patool/allowed-list/`; tests in `ChainCheckTest`, `OcspCheckTest`, `TrustMatrixTest`, `CertificateProfileCheckTest`; SPEC-061 amendment 6; nine rows of `docs/reading-c2pa-2.4.md`; the matrix README; `notes/step-434-covered-rows-14.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 433 pushed.
- Measured: 48 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the seven surviving mutations; `c2patool` 0.27.22, 0.28.1 and 0.28.3 and `openssl verify` on the new probes; each new test red under its mutation; `composer check`.
- Decided by Maurice: push step 433; §14 as the next scope.


## 2026-10-25 — SPEC-061 amendment 6 confirmed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 6 bevestigd, push en ga door met §13".
- Produced: SPEC-061 amendment 6 marked confirmed; the step-434 note says so.
- Measured: none / Reasoned: none.
- Decided by Maurice: SPEC-061 amendment 6 confirmed; push step 434; §13 as the next scope.

## 2026-10-25 — Step 435: the covered rows of §13, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 6 bevestigd, push en ga door met §13".
- Produced: a variant in `bin/make-fragmented-variants.php` and `tests/Fixtures/bmff-fragmented/broken/init-merkle-alg-sha384.mp4`; tests in `BmffHashCheckTest`, `CoseSign1Test`, `SignatureVerifierTest`, `FragmentedVerifierTest`; seven rows of `docs/reading-c2pa-2.4.md`; the fragmented README; `notes/step-435-covered-rows-13.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 434 and the amendment's confirmation pushed.
- Measured: 35 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the six surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: SPEC-061 amendment 6 confirmed; §13 as the next scope.

## 2026-10-25 — Step 436: the covered rows of §10, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §10".
- Produced: tests in `ManifestStoreTest` and `TimeStampTokenTest`; nine rows of `docs/reading-c2pa-2.4.md`; `notes/step-436-covered-rows-10.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 435 pushed.
- Measured: 21 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the five surviving mutations; each new test red under its mutation; `composer check`.
- Decided by Maurice: §10 as the next scope.

## 2026-10-25 — Step 437: the covered rows of §11, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §11".
- Produced: tests in `JumbfParserTest` and `ManifestStoreTest`; six rows of `docs/reading-c2pa-2.4.md`; `notes/step-437-covered-rows-11.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 436 pushed.
- Measured: 28 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the four surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: §11 as the next scope.

## 2026-10-25 — Step 438: the covered rows of §18.15 and §18.16, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §18".
- Produced: tests in `ActionsContentTest`, `AcknowledgementScopeTest`, `IngredientAssertionTest`; five rows of `docs/reading-c2pa-2.4.md`; `notes/step-438-covered-rows-18-15-18-16.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 437 pushed.
- Measured: 25 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the three surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: §18 as the next scope, in two steps.

## 2026-10-25 — Step 439: the other covered rows of §18, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §18" (the second of the two §18 steps).
- Produced: tests in `DataHashCheckTest`, `AssertionRulesTest`, `TimestampAssertionTest`, `BmffHashCheckTest`, `MerkleHashAlgorithmTest`; thirteen rows of `docs/reading-c2pa-2.4.md`; `notes/step-439-covered-rows-18.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`.
- Measured: 50 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the nine surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: none in this step.

## 2026-10-25 — Step 440: the covered rows of Appendix A, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met bijlage A".
- Produced: tests in `JpegManifestStoreExtractorTest`, `BmffV2ExclusionsTest`, `PlainTextTest`; five rows of `docs/reading-c2pa-2.4.md`; `notes/step-440-covered-rows-appendix-a.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Steps 438 and 439 pushed.
- Measured: 35 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the seven surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: Appendix A as the next scope.

## 2026-10-25 — Step 441: the covered rows of §6–§9 and Appendix C, each broken once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met §6–§9 en C".
- Produced: tests in `ManifestStoreTest`, `ActionsCheckTest`; five rows of `docs/reading-c2pa-2.4.md`; `notes/step-441-covered-rows-6-9-c.md`, `NOTES.md`, `docs/milestones.md`. No change under `src/`. Step 440 pushed.
- Measured: 23 mutations of `src/`, each restored; the corpus with per-directory settings, with and without the four surviving mutations (none moved a file); each new test red under its mutation; `composer check`.
- Decided by Maurice: §6–§9 and C as the last scope of step 3.

## 2026-10-25 — Step 442: each refusal its own plural
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met storees".
- Produced: `src/Manifest/Manifest.php` (`theOne()` takes the plural from its callers); `ManifestStoreTest` AC12 asks for the exact words; `notes/step-442-plural.md`, `NOTES.md`, `docs/milestones.md`. Step 441 pushed.
- Measured: the test red before the change ("2 assertion storees"), green after; `composer check`.
- Decided by Maurice: to fix it as a step of its own.

## 2026-10-25 — Step 443: the Merkle tree on a non-fragmented MP4, measured
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, ga door met stap 443" (audit step 4: first measure whether `c2patool` writes the group-E files).
- Produced: `notes/step-443-mdat-merkle-measured.md`; group E and three rows of `docs/reading-c2pa-2.4.md`; `NOTES.md`, `docs/milestones.md`. No code, no fixtures. Step 442 pushed.
- Measured: `c2patool` 0.28.3 signing `fixture-unsigned.mp4` with a throw-away P-256 hierarchy (keys zeroed and deleted), with and without `core.merkle_tree_chunk_size_in_kb`; verdicts from `c2patool` 0.28.3 and 0.28.1 and `bin/c2pa-verify` on the files and on byte-changed copies; leaf, root and proof recomputed by hand. Reasoned: the `c2pa` 0.91.1 source (`bmff_hash.rs`, `settings/mod.rs`).
- Decided by Maurice: to measure first.

## 2026-10-25 — Step 444: SPEC-080 drafted
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en schrijf de SPEC als draft".
- Produced: `specs/SPEC-080-mdat-merkle-tree.md` (draft); `NOTES.md`, `docs/milestones.md`. No code. Step 443 pushed.
- Measured: nothing new; the spec rests on step 443. Reasoned: the `c2pa` 0.91.1 source (`validate_merkle_maps_mdat_boxes()`, `check_merkle_tree()`, `split_bmff_merkle_map()`), this verifier's `BmffHashCheck` and `IsobmffManifestStoreExtractor`, ADR-0005.
- Decided by Maurice: to have a spec for group E; its approval is his.

## 2026-10-25 — Step 445: SPEC-080 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en zet SPEC-080 op approved met je voorstellen".
- Produced: `specs/SPEC-080-mdat-merkle-tree.md` (status, approval, open questions rewritten as decisions); `NOTES.md`, `docs/milestones.md`. No code. Step 444 pushed.
- Measured: none. Reasoned: none new.
- Decided by Maurice: SPEC-080 approved, with the four proposals of the draft (open questions 1–4).

## 2026-10-25 — Step 446: the fixtures of SPEC-080
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met de fixtures".
- Produced: `bin/make-mdat-merkle-variants.php`; `tests/Fixtures/mdat-merkle/` (24 MP4s, public root, settings, README); `tests/Fixtures/c2patool/mdat-merkle/` (48 answers); `notes/step-446-mdat-merkle-fixtures.md`; `NOTES.md`, `docs/milestones.md`. No code in `src/`. Step 445 pushed.
- Measured: `php bin/make-mdat-merkle-variants.php <scratch> <c2patool-0.28.3> <c2patool-0.28.1>` (three runs; the first re-signed without recomputing the file `hash` and was discarded); the stored root against both tree shapes, the shapes compared for counts 1–1,999; `c2patool` 0.28.3 30 times and 0.28.1 20 times on `two-mdat.mp4`, 30 times on each of two changed copies; four changed bytes in each of five variants `c2patool` trusts; `php bin/c2pa-verify` on all 24; `composer check` (1,375 passed, 1 skipped).
- Reasoned: the bytes a whole-`mdat` exclusion leaves unbound; which of the measured answers SPEC-080 refuses where `c2patool` accepts (ADR-0005, SPEC-071).
- Decided by Maurice: none in this step (the fixtures were his go).

## 2026-10-25 — Step 447: SPEC-080 amendment 1 proposed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en schrijf het amendement".
- Produced: `specs/SPEC-080-mdat-merkle-tree.md` (amendment 1, proposed); `NOTES.md`, `docs/milestones.md`. No code. Step 446 pushed.
- Measured: none new; the amendment rests on step 446. Reasoned: ADR-0005 for each difference from `c2patool`; `docs/comparison.md` (the `/mdat` exclusion row of SPEC-071).
- Decided by Maurice: to push step 446 with its findings public; amendment 1 approved as proposed ("akkoord").

## 2026-10-26 — Step 448: SPEC-080 built
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en ga door met de tests"; "akkoord, ga door met de implementatie"; "ga maar door".
- Produced: `tests/Unit/Hash/MdatMerkleTest.php`; `src/Hash/BmffHashCheck.php` (checkMdatMerkle(), climb(), mdatRefusal(), the /mdat rule), `src/Container/IsobmffManifestStoreExtractor.php` (proof boxes, readPurpose(), merkleProofs()), `src/Cbor/CborDecoder.php` (decodePrefix()); `bin/make-mdat-merkle-variants.php` (four more files) and `tests/Fixtures/mdat-merkle/` signed again; `specs/SPEC-080-mdat-merkle-tree.md` (amendment 2 proposed, Traceability); `docs/comparison.md`; `notes/step-448-mdat-merkle-implemented.md`; `NOTES.md`, `docs/milestones.md`. Step 447 pushed.
- Measured: the tests red before the code (24 of 25); 35 mutations against the test file; `c2patool` 0.28.3 and 0.28.1 on four new signed files and four in-memory changes; the corpus before and after (874 files); `composer check`, `composer test:parallel`, `pest` with `memory_limit=-1`; `HostileInputSecondRoundTest` AC2 on the code of step 447 in a worktree, with memory dumped.
- Reasoned: ADR-0005 for each case where this verifier was stricter or more lenient than `c2patool`.
- Decided by Maurice: amendment 2 approved ("akkoord"); SPEC-080 implemented.

## 2026-10-26 — Step 449: the memory a timing test leaned on
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en pak de geheugentest op".
- Produced: `tests/Unit/Verifier/HostileInputSecondRoundTest.php` (AC2 raises `memory_limit` for what it times); `notes/step-449-memory-in-the-serial-suite.md`; `NOTES.md`. Step 448 pushed, SPEC-080 implemented (amendment 2 approved).
- Measured: the failing report dumped in a full serial run; memory after every test (a temporary `afterEach`, removed); `gc_collect_cycles()` before the test; `composer check` before (red on this test) and after (green, 1,410 passed, 1 skipped).
- Reasoned: the test measures time and a single hash, not the budget, which SPEC-024's tests measure in a process of their own.
- Decided by Maurice: amendment 2 of SPEC-080 approved; to take up this test.

## 2026-10-26 — Step 450: the 2.4 reading after SPEC-080
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "loopt nu de verifier in pas met spec 2.4?"; then "akkoord, werk het leesverslag bij".
- Produced: `docs/reading-c2pa-2.4.md` (six group E rows, the §18.6.2 purpose row, the tally after step 448); `notes/step-450-reading-group-e.md`; `NOTES.md`.
- Measured: the cited tests exist; the codes of `fixed-and-variable`, `count-five` and `init-hash` read from the stored `c2patool` 0.28.3 answers; the verdict column counted by script before and after (+6 covered, −3 partial, −3 candidate).
- Decided by Maurice: none beyond the go.

## 2026-10-26 — Step 451: the release commit for 0.8.3
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Ik wil dat de verifier de spec goed volgt. Wat adviseer je?"; "ik wil gewoon niet teveel minor-versies achter elkaar. Ik wil dat de Drupal-module rustig wordt aangepast en niet steeds dat moet bij een wijziging van de verifier"; "akkoord, bereid 0.8.3 voor".
- Produced: `CHANGELOG.md` (0.8.3), `README.md`, `SECURITY.md`, `src/Verifier/Verifier.php` (`VERSION`); `notes/step-451-release-0.8.3.md`; `NOTES.md`.
- Measured: the corpus against `v0.8.2` in a worktree with a copied `vendor/` (33 of 874 files moved, all new since 0.8.2); `bin/package-check.php`; `bin/api-check.php`; `composer check`; `bin/spec-check.php`.
- Decided by Maurice: a patch release (0.8.3), not a minor; contract changes to be gathered into one later minor.

## 2026-10-26 — Step 452: 0.8.3 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en tag v0.8.3"; "akkoord, begin met de library"; "akkoord, optie 1, ga door met Drupal"; "akkoord, ga door met de WordPress-plugin"; "akkoord, doe daarna ook de demo".
- Produced: `notes/step-452-release-0.8.3-released.md`; `NOTES.md`. In the other repositories: plugin 0.7.3 and the demo on 0.8.3.
- Measured: CI on `main` and the tag; Packagist; a fresh install with four fixtures; the library's `composer check` and the Drupal module's unit suite, PHPStan and phpcs with 0.8.3 installed.
- Decided by Maurice: a patch; the library's floor stays at 0.8.2; no Drupal change now.

## 2026-10-26 — Step 453: `signingCredential.expired` is a code of older tables
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Er staat een nieuw voorstel. Wat vind je daarvan. Bouw nog niets, maar bekijk het."; "akkoord, begin met C4"; "akkoord, bouw stap 453".
- Produced: `src/Report/StatusCode.php` and `src/Trust/CertificateProfileCheck.php` (docblocks only); `docs/comparison.md`; `docs/reading-c2pa-2.4.md`; `notes/step-453-expired-is-a-legacy-code.md`; `NOTES.md`.
- Measured: both codes counted in the C2PA specifications 1.0, 1.4, 2.0, 2.1, 2.2, 2.3, 2.4 and 2.5 as published on spec.c2pa.org; the stored `c2patool` answers under `tests/Fixtures/` grepped for the code per version; `composer check`.
- Decided by Maurice: documentation only, no release; whether `claimSignature.outsideValidity` is added waits for the minor release that gathers the codes.

## 2026-10-27 — Step 454: SPEC-081 drafted (trust list identity)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je doorgaan?"; "akkoord, beide voorstellen" (a `trustLists()` method returning value objects, and in the contract).
- Produced: `specs/SPEC-081-trust-list-identity.md` (draft); `NOTES.md`.
- Measured: `c2patool` 0.28.1, 0.28.2 and 0.28.3 `--crjson` on the sister repository's `out/signed.png` with its trust settings (no trust-list field), and `strings` over the three binaries (`trustListUri`, `timestampTrustListUri`, no `trustListUris`); `shasum -a 256` and the LoTE number and date of the four fixture lists; `php bin/spec-check.php`.
- Decided by Maurice: a `trustLists()` method returning `readonly` value objects; part of the contract, so it waits for the next minor.

## 2026-10-27 — Step 455: SPEC-081 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-081 approved met beide voorstellen".
- Produced: `specs/SPEC-081-trust-list-identity.md` (status, approval, the two open questions settled); `NOTES.md`.
- Reasoned: nothing new; the decisions are the draft's proposals.
- Decided by Maurice: SPEC-081 approved; open question 1 (settings document not named for now) and 2 (malformed number or date becomes null) as proposed.

## 2026-10-27 — Step 456: SPEC-081 built (trust list identity)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-081 approved met beide voorstellen" (then tests first and the build, per the way of working).
- Produced: `src/Trust/TrustListIdentity.php` (new); `src/Trust/TrustAnchorSet.php`, `src/Trust/TrustSettings.php`, `src/Verifier/Verifier.php`, `src/Verifier/VerificationReport.php`; `bin/api-check.php`; `tests/Unit/Trust/TrustListIdentityTest.php` (new); `tests/Unit/ApiSurfaceTest.php`; `tests/Fixtures/api/public-surface.txt`; `README.md`; `specs/SPEC-081-trust-list-identity.md` (implemented, traceability); `docs/milestones.md`; `notes/step-456-trust-list-identity.md`; `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-081 --group=SPEC-025` red (23 + 1) then green; four hand mutations of `TrustSettings`, each red; `composer check` (1,432 passed, 1 skipped); a scratch script verifying every fixture under both list forms before (worktree at `3dbbe28`, `vendor/` copied) and after, digests compared with `cmp` (identical, 2,040 runs).
- Decided by Maurice: none in this step beyond the approval of SPEC-081.

## 2026-10-27 — Step 457: SPEC-082 drafted (evidence: time and anchor)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en leg daarna C1 uit"; "akkoord, alle drie voorstellen, schrijf SPEC-082" (an `evidence()` method with readonly value objects, in the contract, C1 split into four specs starting with time and anchor).
- Produced: `specs/SPEC-082-evidence-time-and-anchor.md` (draft); `NOTES.md`. Pushed steps 454–456 before (CI green on `e01b800`).
- Measured: the anchors, depths and verdict of `timestamp/tsa-matrix/control.png` with its settings (a PHP one-liner over the verifier at `e01b800`); the section numbers checked in `docs/reading-c2pa-2.4.md`.
- Decided by Maurice: C1 split into four specs; `evidence()` returning readonly value objects; part of the contract, in the same minor as SPEC-081.

## 2026-10-27 — Step 458: SPEC-082 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-082 approved met beide voorstellen".
- Produced: `specs/SPEC-082-evidence-time-and-anchor.md` (status, approval, the two open questions settled); `NOTES.md`.
- Reasoned: nothing new; the decisions are the draft's proposals.
- Decided by Maurice: SPEC-082 approved; open questions 1 and 2 as proposed.

## 2026-10-27 — Step 459: SPEC-082 built (evidence: time and anchor), amendment 1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-082 approved met beide voorstellen" (then tests first and the build); "akkoord, amendment 1 approved, commit stap 459".
- Produced: `src/Trust/AnchorEvidence.php`, `src/Verifier/ManifestEvidence.php` (new); `src/Trust/ChainCheck.php`, `src/Timestamp/TimestampCheck.php`, `src/Timestamp/TimestampResult.php`, `src/Verifier/IngredientManifestCheck.php`, `src/Verifier/Verifier.php`, `src/Verifier/VerificationReport.php`; `bin/api-check.php`; `tests/Unit/Verifier/EvidenceTest.php` (new); `tests/Unit/ApiSurfaceTest.php`; `tests/Fixtures/api/public-surface.txt`; `README.md`; `specs/SPEC-082-evidence-time-and-anchor.md` (amendment 1, implemented, traceability); `docs/milestones.md`; `notes/step-459-evidence-time-and-anchor.md`; `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-082 --group=SPEC-025` red (13 + 1) then green; a scratch search for the AC5 and AC6 fixtures; eight hand mutations, each red; `composer check` (1,446 passed, 1 skipped); a scratch script over every fixture under three settings for AC7 (no disagreement, 8 not compared) and, before (worktree at `4ef8b02`, `vendor/` copied) and after, for AC9 (identical, 3,060 runs).
- Decided by Maurice: amendment 1 (`AnchorEvidence` in `Trust`; an ingredient manifest whose recorded success lines are dropped keeps its evidence).

## 2026-10-27 — Step 460: SPEC-083 drafted (evidence: the certificates of x5chain)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en leg daarna SPEC-083 uit"; "akkoord, alle voorstellen, schrijf SPEC-083".
- Produced: `specs/SPEC-083-evidence-certificates.md` (draft); `NOTES.md`. Pushed steps 457–459 before (CI green on `15d378c`).
- Measured: the `x5chain` of `control.png`, `certificate-time-nul.jpg`, the three `cose/` probes and `CACA.jpg` with `CoseSign1::ofManifest()` (PHP one-liners over the verifier at `15d378c`); a corpus search for certificates X.509 refuses; `php bin/spec-check.php`.
- Decided by Maurice: raw DER as an optional last parameter of `ManifestEvidence`; refused certificates handed out as bytes, an empty list where COSE refuses; `x5chain` only (the TSA's certificates come with the tokens); the header bucket left for later.

## 2026-10-27 — Step 461: SPEC-083 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-083 approved".
- Produced: `specs/SPEC-083-evidence-certificates.md` (status, approval); `NOTES.md`.
- Reasoned: nothing new; the draft had no open questions.
- Decided by Maurice: SPEC-083 approved.

## 2026-10-27 — Step 462: SPEC-083 built, the certificates of x5chain
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-083 approved" — then tests first, the build, and the log.
- Produced: `src/Verifier/ManifestEvidence.php` (`$certificates`), `src/Verifier/IngredientManifestCheck.php` (`evidenceOf()` takes the manifest and reads its chain), `src/Verifier/Verifier.php`; `tests/Unit/Verifier/EvidenceCertificatesTest.php` (new, 9 tests); `tests/Fixtures/api/public-surface.txt`, `tests/Unit/ApiSurfaceTest.php` (172); `README.md`; `specs/SPEC-083-evidence-certificates.md` (implemented, traceability); `notes/step-462-evidence-certificates.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-083` red (9 failed) before the build, green after; `composer check` 1,455 passed, 1 skipped; six hand mutations, each caught; a corpus walk (1,025 files, 755 manifests; 35 files whose manifests have different chains); 3,060 runs before (worktree at `9eecfc2`, own `vendor/` copy) and after, SHA-256 of `toJson()` and `toCrJson()` identical. / Reasoned: `CACA.jpg`'s two manifests share one chain, so AC3 also reads `ocsp.jpg` to show each manifest gets its own (recorded in the traceability).
- Decided by Maurice: none in this step beyond the approval (step 461).

## 2026-10-27 — Step 463: SPEC-084 drafted, the time-stamps found
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, alle voorstellen, schrijf SPEC-084" (one entry per token with source, url, DER, genTime, the TSA certificates, outcome and its own codes; the certificates handed out apart; both tokens of a two-token header listed as rejected; an unreadable header gives no entry; one entry per token across the forms of the countersigned bytes).
- Produced: `specs/SPEC-084-evidence-timestamps.md` (draft); `NOTES.md`.
- Measured: a scratch walk over every file under `tests/Fixtures/` with `TimestampHeader`, `TimestampAssertions` and `TimeStampToken` (verifier at `ebecb10`): 755 manifests, 125 with a header token (78 `sigTst`, 47 `sigTst2`), 14 assertion tokens for 13 manifests, one manifest with both, 2 two-token headers, 3 unreadable tokens, 1 unreadable header, 138 readable tokens with 1–3 certificates each; the tokens, times, certificates and statuses of the AC fixtures. / Reasoned: the AC8 invariants follow from SPEC-064's order; the corpus run will hold them.
- Decided by Maurice: all five proposals.

## 2026-10-27 — Step 464: SPEC-084 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-084 approved".
- Produced: `specs/SPEC-084-evidence-timestamps.md` (status, approval); `NOTES.md`.
- Reasoned: nothing new; the draft had no open questions.
- Decided by Maurice: SPEC-084 approved.

## 2026-10-27 — Step 465: SPEC-084 built, the time-stamps found
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-084 approved" — then tests first and the build; then "akkoord, amendment 1 approved, commit stap 465".
- Produced: `src/Timestamp/TimestampEvidence.php` (new, contract), `src/Timestamp/TimestampResult.php` (`$evidence`, `with()`), `src/Timestamp/TimestampCheck.php` (`checkHeader()`, `forManifest()`, `untried()`, `evidence()`), `src/Verifier/ManifestEvidence.php` (`$timestamps`), `src/Verifier/IngredientManifestCheck.php`; `bin/api-check.php`; `tests/Unit/Verifier/EvidenceTimestampsTest.php` (new, 16 tests); `tests/Fixtures/api/public-surface.txt`, `tests/Unit/ApiSurfaceTest.php` (187); `README.md`; `specs/SPEC-084-evidence-timestamps.md` (amendment 1, implemented, traceability); `notes/step-465-evidence-timestamps.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-084` red (14 failed) before the build, green after; `composer check` 1,471 passed, 1 skipped; ten hand mutations, eight caught at once, two (M7, M9) caught after two tests were added; AC8 over the corpus under three settings, no disagreement; 3,060 runs before (worktree at `3e8ec9a`, own `vendor/` copy) and after, SHA-256 of `toJson()` and `toCrJson()` identical; 0 corpus manifests offered an assertion token while COSE refuses their signature. / Reasoned: the two added tests use a real file with settings built from the token's own chain, and a TimestampAssertions built in the test (no corpus file has an unreadable assertion token).
- Decided by Maurice: amendment 1 (tokens offered to a manifest whose signature COSE refuses are listed as notTried).

## 2026-10-27 — Step 466: SPEC-085 drafted, the OCSP responses offered
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, alle voorstellen, schrijf SPEC-085" (one entry per response in the pool with source, url, DER, outcome, the chosen one's code, and status and times when usable; the signer's check only, not the CA check; an unreadable rVals gives no entries; no reason text per response).
- Produced: `specs/SPEC-085-evidence-ocsp.md` (draft); `NOTES.md`.
- Measured: a scratch walk over every file under `tests/Fixtures/` (verifier at `13839bf`): 18 manifests in 16 files with one stapled response each, all readable, matched and verified, all `skipped` now; `openai-20260826-c2pa_2x.png` and `adobe-20260425-lightroom-classic-church.jpg` give `notRevoked` at a validation time inside the response's week; 5 stores with 7 certificate-status responses; per-response readings (through `OcspCheck`'s private methods, by reflection, in the scratch script only) for `ocsp_with_assertion.jpg`, `cs-two.png`, `cs-good.png` and the `tests/Fixtures/ocsp/` responses; `good.der` then `revoked.der` gives `revoked`. / Reasoned: the AC8 invariants follow from `OcspCheck::check()`'s loop; the corpus run will hold them.
- Decided by Maurice: all four proposals.

## 2026-10-27 — Step 467: SPEC-085 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-085 approved".
- Produced: `specs/SPEC-085-evidence-ocsp.md` (status, approval); `NOTES.md`.
- Reasoned: nothing new; the draft had no open questions.
- Decided by Maurice: SPEC-085 approved.

## 2026-10-27 — Step 468: CI fix, a test helper borrowed across files
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "run failed" (the CI of step 465).
- Produced: `tests/Unit/Verifier/EvidenceTimestampsTest.php` (its own `spec084Epoch()`); `NOTES.md`.
- Measured: `gh run view` of the failed run: 4 failures in `EvidenceTimestampsTest` (AC1–AC4) on PHP 8.3, 8.4 and 8.5, each at a call to `spec082Epoch()`; after the fix `vendor/bin/pest --parallel` passes everything except the 14 SPEC-085 tests that are red by design (uncommitted, not in this commit). / Reasoned: Pest's parallel workers load only the files they run, so a function defined in another test file is missing there; the serial `composer check` used locally always loads every file.
- Decided by Maurice: none.

## 2026-10-27 — Step 469: CI fix, the helper of step 468 took a docblock
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw daarna SPEC-085"; the CI of the push (step 468) failed again.
- Produced: `tests/Unit/Verifier/EvidenceTimestampsTest.php` (the helper moved above the docblock it had taken); `NOTES.md`.
- Measured: `gh run view` of the failed run: PHPStan, 30 errors in `EvidenceTimestampsTest`, all from `spec084Timestamps()` returning mixed; after the fix, in a clean worktree of this commit with its own `vendor/` copy, `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,471 passed, 1 skipped each). / Reasoned: inserting the helper before the first `function` put it between a function and its docblock.
- Decided by Maurice: none.

## 2026-10-27 — Step 470: SPEC-085 built, the OCSP responses offered
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push en bouw daarna SPEC-085"; then "akkoord, push 469, amendment 1 approved, commit stap 470".
- Produced: `src/Trust/OcspEvidence.php` (new, contract), `src/Trust/OcspCheck.php` (`checkWithEvidence()`, `evidence()`; `check()` its first half), `src/Verifier/ManifestEvidence.php` (`$ocsp`), `src/Verifier/Verifier.php` and `src/Verifier/IngredientManifestCheck.php` (the evidence recorded after the revocation check); `bin/api-check.php`; `tests/Unit/Verifier/EvidenceOcspTest.php` (new, 15 tests); `tests/Fixtures/api/public-surface.txt`, `tests/Unit/ApiSurfaceTest.php` (204); `README.md`; `specs/SPEC-085-evidence-ocsp.md` (amendment 1, implemented, traceability); `notes/step-470-evidence-ocsp.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-085` red (14 failed) before the build, green after; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,486 passed, 1 skipped); twelve hand mutations, eleven caught at once, M8 after a test was added; AC8 over the corpus under three settings, no disagreement (15 chosen, 2 not chosen, 17 unusable under no settings); 3,060 runs before (worktree at `afc911b`, own `vendor/` copy) and after, identical; every manifest with `rVals` listed with its evidence and status, which showed the *Problem* claim wrong (amendment 1). / Reasoned: the lower bound of AC8's guard was set from the measured 15 chosen.
- Decided by Maurice: amendment 1 (the *Problem* measurement corrected).

## 2026-10-27 — Step 471: ADR-0007 proposed, revocation data from an injected source
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 470 en leg daarna ADR-0007 uit"; then "akkoord, alle voorstellen, meet c2patool en schrijf ADR-0007".
- Produced: `docs/adr/ADR-0007-revocation-from-an-injected-source.md` (status proposed); `notes/step-471-adr-0007-proposed.md`; `NOTES.md`.
- Measured: `c2patool` 0.28.3 on the eight `tests/Fixtures/writers/` files with the programme's trust lists, `verify.ocsp_fetch` off, on and absent (live requests to the CAs' OCSP responders, with Maurice's consent); the same files in this verifier with the same lists. / Reasoned: from the `c2pa` 0.91.1 source, the default, the order (stapled, then CAs via AIA, then the signer) and the `inaccessible` code; the TrustNXT side effect read as a second time-stamp validation on the fetch path.
- Decided by Maurice: the six proposals for the ADR's content, and the live measurement.

## 2026-10-27 — Step 472: ADR-0007 accepted
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, beide voorstellen, ADR-0007 accepted, push 471".
- Produced: `docs/adr/ADR-0007-revocation-from-an-injected-source.md` (accepted, decided questions); `notes/step-472-adr-0007-accepted.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: nothing new (step 471 holds the measurement). / Reasoned: none beyond recording the decision.
- Decided by Maurice: ADR-0007 accepted; the `c2patool` side effect not copied on the opt-in path; the source on the `Verifier` constructor.

## 2026-10-27 — Step 473: SPEC-086 drafted, revocation data from an injected source
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 472 en leg daarna SPEC-086 uit"; then "akkoord, alle voorstellen, schrijf SPEC-086".
- Produced: `specs/SPEC-086-revocation-source.md` (draft); `NOTES.md`.
- Measured: over the verifier at `c0eaf42`, the evidence and statuses of `revocation/cs-good.png`, `cs-revoked.png`, `cs-own.png`, `cs-parent.png`, `ca-control.png` under `revocation/throw-away-root.settings.json` and of the Google writer file under the programme's lists (the responses' hashes and windows, the leaves' AIA via `openssl_x509_parse`). / Reasoned: which probe combines with which recorded response for each criterion; the url limits (four, 2,048 bytes) set by analogy with the response limits.
- Decided by Maurice: the nine proposals for the spec's content.

## 2026-10-27 — Step 474: SPEC-086 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-086 approved, push 473".
- Produced: `specs/SPEC-086-revocation-source.md` (status, approval); `NOTES.md`.
- Reasoned: nothing new; the draft had no open questions.
- Decided by Maurice: SPEC-086 approved.

## 2026-10-27 — Step 475: SPEC-086 built, a revocation source the caller injects
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 474 en bouw daarna SPEC-086"; then "akkoord, beide amendementen approved, commit stap 475".
- Produced: `src/Trust/RevocationSource.php`, `src/Trust/NoRevocationSource.php` (new, contract); `src/Trust/OcspCheck.php` (`stored()`, `fetched()`, the source in `checkWithEvidence()`, `statusOf()` for a fetched response); `src/Trust/CertificateExtensions.php` (`ocspUrls()`); `src/Trust/OcspEvidence.php` (`FETCHED`); `src/Report/StatusCode.php` (`SigningCredentialOcspInaccessible`); `src/Verifier/Verifier.php` (constructor parameter, `source()`); `src/Verifier/IngredientManifestCheck.php` (`trusted()`, the source for ingredients); `bin/api-check.php`; `bin/make-aia-certificates.php` and `tests/Fixtures/aia/` (public certificates, keys only in memory); `tests/Unit/Verifier/RevocationSourceTest.php` (new, 24 tests); `tests/Fixtures/api/public-surface.txt`, `tests/Unit/ApiSurfaceTest.php` (208), `tests/Unit/Trust/CertificateProfileCheckTest.php` (70 codes); `README.md`; `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`; `specs/SPEC-086-revocation-source.md` (implemented, traceability); `specs/SPEC-014-trust-settings-and-chain.md` (amendment 9), `specs/SPEC-030-stapled-ocsp.md` (amendment 4); `notes/step-475-revocation-source.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-086` red (21 failed) before the build, green after; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,510 passed, 1 skipped); 3,066 corpus runs before (worktree at `738e1dd`, own `vendor/` copy) and after, with no source and with `NoRevocationSource`, identical; calls per settings with a recording source (0, 222 in 187 files, 2); over 2,197 manifests the evidence's anchor agrees with `signingCredential.trusted`; nineteen hand mutations, fifteen caught at once, three after added tests, one equivalent. / Reasoned: M19 equivalent (a certificate with two AIA extensions is forbidden by RFC 5280 §4.2); the ingredient reporting rule of SPEC-066 amendment 2 kept.
- Decided by Maurice: SPEC-014 amendment 9 and SPEC-030 amendment 4 approved.

## 2026-10-27 — Step 476: SPEC-087 drafted, the revocation source asked about the CAs
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 475 en leg daarna de CA-spec uit"; "wat hebben we nu allemaal al en wat moet er nog gebeuren?"; then "akkoord, alle voorstellen, schrijf SPEC-087".
- Produced: `specs/SPEC-087-revocation-source-cas.md` (draft); `NOTES.md`.
- Measured: over the verifier at `bc3aef5`, the chains, verdicts and stapled responses (status, reason, times via `openssl ocsp -resp_text`) of `revocation/ca-control.png`, `ca-revoked.png`, `ca-good.png`, `ca-removed.png` and `anchor-in-chain/*.png` under their settings; the Google and OpenAI writer files' chains and AIA under the programme's lists; the OpenAI file at 2026-08-26T12:00:00Z (`Trusted`, `notRevoked`). / Reasoned: from `ChainCheck`, that one path per manifest is walked, so each CA is asked once.
- Decided by Maurice: the eight proposals for the spec's content.

## 2026-10-27 — Step 477: SPEC-087 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-087 approved, push 476".
- Produced: `specs/SPEC-087-revocation-source-cas.md` (status, approval); `NOTES.md`.
- Reasoned: nothing new; the draft had no open questions.
- Decided by Maurice: SPEC-087 approved.

## 2026-10-27 — Step 478: SPEC-087 built, the revocation source asked about the CAs
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 477 en bouw daarna SPEC-087"; then "akkoord, amendment 1 approved, commit stap 478".
- Produced: `src/Trust/OcspCheck.php` (`fetchedCaRevocation()`); `src/Trust/ChainCheck.php` (the source in `checkWithAnchor()` and `walk()`, after `revokedCa()`); `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php` (the source passed to the chain check); `src/Trust/RevocationSource.php` (docblock); `tests/Unit/Verifier/RevocationSourceCasTest.php` (new, 23 tests); `tests/Unit/Verifier/RevocationSourceTest.php` (signer calls only, `spec086SignerCalls()`; a spec reference corrected); `README.md`; `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`; `specs/SPEC-087-revocation-source-cas.md` (implemented, traceability); `specs/SPEC-086-revocation-source.md` (amendment 1); `notes/step-478-revocation-source-cas.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-087` before the build (12 failed, 9 guards passed) and after (green); after the build ten SPEC-086 tests failed on the added CA calls, which led to amendment 1; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,533 passed, 1 skipped); 3,066 corpus runs before (worktree at `aa04153`, own `vendor/` copy) and after, with no source and with `NoRevocationSource`, identical; CA and signer calls per settings (0/0, 222/222, 2/2); fifteen hand mutations, ten caught at once, three after added tests, two not caught (documented). A flaky AC9 of my own (two runs straddling a second) fixed with a fixed validation time; a mutation-runner crash that left a mutation in `Verifier.php`, restored by hand and checked. / Reasoned: M14 unreachable for a valid chain; M8 guards work, not the verdict.
- Decided by Maurice: SPEC-086 amendment 1 approved.

## 2026-10-27 — Step 479: group F measured, SPEC-088 drafted
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 478 en leg daarna groep F uit"; then "akkoord, meet eerst en schrijf daarna SPEC-088".
- Produced: `specs/SPEC-088-status-codes-by-the-letter.md` (draft); `NOTES.md`.
- Measured: scratch copies of `bin/make-tsa-matrix.php` (three probes: no certificates, the intermediate only, one bit of the CMS signature flipped), `bin/make-claim-variants.php` (an actions assertion with a reserved and a break first CBOR byte) and `bin/make-claim-alg-variants.php` (a BMFF hash with `alg: sha224`), judged by `c2patool` 0.28.3 and 0.28.1 and this verifier; throw-away keys deleted, nothing written into the repository. A corpus count (1,022 files, three settings) of the three cases: only the two SHA-1 imprint probes. / Reasoned: from `c2pa` 0.91.1 `store.rs` that `c2pa-rs` logs `assertion.cbor.invalid` before it stops.
- Decided by Maurice: none yet (the draft awaits approval).

## 2026-10-27 — Step 480: SPEC-088 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, SPEC-088 approved, push 479".
- Produced: `specs/SPEC-088-status-codes-by-the-letter.md` (status, approval, open question 1 decided); `NOTES.md`.
- Reasoned: nothing new.
- Decided by Maurice: SPEC-088 approved; open question 1 as proposed (`timeStamp.untrusted` where `c2patool` gives no code).

## 2026-10-27 — Step 481: SPEC-088 built, three status codes by the letter
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 480 en bouw daarna SPEC-088"; then "akkoord, alle drie amendementen approved, commit stap 481".
- Produced: `src/Report/StatusCode.php` (`AssertionCborInvalid`); `src/Manifest/Manifest.php`; `src/Timestamp/TimestampException.php` (`UNTRUSTED`, `statusCode()`), `TstInfo.php`, `SignedData.php`, `TimestampCheck.php`; `bin/make-claim-variants.php` (two CBOR variants), `bin/make-tsa-matrix.php` (`certs` option, two probes); fixtures under `tests/Fixtures/claim/`, `tests/Fixtures/timestamp/tsa-matrix/`, `tests/Fixtures/c2patool/tsa-matrix/`, `tests/Fixtures/c2patool/variants/` with their READMEs; `tests/Unit/Report/StatusCodesByTheLetterTest.php` (new, 12 tests); `tests/Unit/Timestamp/TsaMatrixTest.php`, `TimestampCheckTest.php`, `tests/Unit/Verifier/EvidenceTimestampsTest.php` (the amended pins); `tests/Fixtures/api/public-surface.txt`, `tests/Unit/ApiSurfaceTest.php` (209), `tests/Unit/Trust/CertificateProfileCheckTest.php` (71); `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`; `specs/SPEC-088-status-codes-by-the-letter.md` (implemented, traceability); amendments to SPEC-017, SPEC-062, SPEC-084; `notes/step-481-status-codes-by-the-letter.md`; `NOTES.md`; `docs/milestones.md`.
- Measured: `vendor/bin/pest --group=SPEC-088` before the build (7 failed, 4 guards passed) and after (green); five earlier tests failed on the old codes, which led to the amendments; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,545 passed, 1 skipped); `c2patool` 0.28.3, 0.28.1 and 0.27.22 on the new probes; 3,042 corpus runs before (worktree at `1ad620d`, own `vendor/` copy) and after, 18 differ, a full report diff of the six files showing codes and explanations only; eight hand mutations, six caught at once, one after an added test, one equivalent. / Reasoned: the header parser cannot throw the untrusted fault, so that line was put back.
- Decided by Maurice: SPEC-017 amendment 11, SPEC-062 amendment 4 and SPEC-084 amendment 2 approved.

## 2026-10-27 — Step 482: the release commit for 0.9.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 481 en bereid daarna de minor voor".
- Produced: `CHANGELOG.md` (0.9.0), `README.md` (the current tag), `src/Verifier/Verifier.php` (`VERSION`), `notes/step-482-release-0.9.0.md`, `NOTES.md`.
- Measured: the public surface against `v0.8.3` (67 lines added, none removed); 3,042 corpus runs on `v0.8.3` (worktree with a copied `vendor/`, one copy of the current fixtures) and now, 18 differ, no state moved; `bin/package-check.php`; `bin/api-check.php`; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0 (1,545 passed, 1 skipped).
- Decided by Maurice: none yet (tag and release await his word).

## 2026-10-27 — Step 483: the issuer the walk verified, and the second walk's CAs
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik wil nog eerst een goede review over alle nieuwe code voor 0.9"; after the review, "akkoord, alle voorstellen, optie b, begin met 1 en 2".
- Produced: `src/Trust/ChainCheck.php` (`walk()`/`checkWithAnchor()` return the verified issuer, `provenIssuer()`, `timeStampingSigner()` passes header and source), `src/Trust/OcspCheck.php` (`checkWithEvidence()` takes the issuer), `src/Trust/RevocationSource.php` (docblock), `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php`; `bin/make-revocation-issuer-variants.php`; `tests/Fixtures/revocation-issuer/`, `tests/Fixtures/c2patool/revocation-issuer/`; `tests/Unit/Verifier/RevocationIssuerTest.php`; `tests/Unit/Verifier/RevocationSourceTest.php` (one scope test); SPEC-086 amendment 2, SPEC-087 amendment 1, SPEC-066 amendment 3; `CHANGELOG.md` (0.9.0, Fixed), `docs/comparison.md`, `notes/step-483-revocation-issuer.md`, `NOTES.md`.
- Measured: the new test file against a worktree at `6785511` (11 failed, 5 passed) and after (16 passed); ten mutations, all caught (two after adding the twin probes); 3,057 corpus runs before and after, identical; `c2patool` 0.28.3 on the seven probes (all `Trusted`); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: `c2pa-rs` 0.91.1's issuer choice, read in `crypto/cose/ocsp.rs`.
- Decided by Maurice: all review proposals accepted; option b for a signer on the allowed list or itself an anchor; the three amendments approved with that.

## 2026-10-27 — Step 484: a stored `unknown` no longer blocks the revocation source
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 483 en ga verder met bevinding 4"; then "akkoord, amendement 3 approved, bouw bevinding 4".
- Produced: `src/Trust/OcspCheck.php` (`checkWithEvidence()`); `bin/make-revocation-unknown-variants.php`; `tests/Fixtures/revocation-unknown/`, `tests/Fixtures/c2patool/revocation-unknown/`; `tests/Unit/Verifier/RevocationUnknownTest.php`; SPEC-086 amendment 3; `CHANGELOG.md` (0.9.0, Fixed), `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`, `notes/step-484-revocation-unknown.md`, `NOTES.md`.
- Measured: the new tests before the implementation (6 failed, 1 guard passed) and after (7 passed); eight mutations, all caught; 3,066 corpus runs at `2dd9ad3` and now, identical; `c2patool` 0.28.3 on the probe (`Trusted`, no OCSP code); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: `c2pa-rs` 0.91.1 fetches after an indecisive staple, read in `crypto/cose/ocsp.rs`.
- Decided by Maurice: SPEC-086 amendment 3 approved, with an indecisive answer leaving `unknown`.

## 2026-10-27 — Step 485: only CBOR that is not valid is `assertion.cbor.invalid`
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 484 en ga verder met bevinding 3".
- Produced: `src/Cbor/CborException.php` (`LIMIT`), `src/Cbor/CborDecoder.php`, `src/Cbor/CborBudget.php`, `src/Manifest/Manifest.php` (`decodeCbor()`); `bin/make-claim-variants.php` (seven variants); `tests/Fixtures/claim/assertion-cbor-{trailing,utf8,duplicate,depth,undefined,bigint}.*`, `claim-cbor-undefined.*`, their `c2patool` answers; `tests/Unit/Report/StatusCodesByTheLetterTest.php` (three tests); SPEC-088 amendment 1; `CHANGELOG.md`, `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`, fixture READMEs, `notes/step-485-cbor-limits.md`, `NOTES.md`.
- Measured: the new tests before the build (9 failed) and after (green); twelve mutations, all caught (one after adding the claim guard); 3,102 corpus runs at `fa6914d` and now (only the three limit probes differ, in code); `c2patool` 0.28.3 on the seven probes; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: `c2pa-rs` 0.91.1 logs the code only when generic CBOR decoding fails, read in `store.rs`.
- Decided by Maurice: the review proposal for finding 3 (limits back to `general.error`), as SPEC-088 amendment 1.

## 2026-10-28 — Step 486: a stored response never read is `notTried`
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 485 en ga verder met bevinding 6 en 7"; then "ja akkoord" on the two proposed amendments.
- Produced: `src/Trust/OcspCheck.php` (`stored()`), `src/Trust/OcspEvidence.php` (docblock); `bin/make-revocation-notried-variants.php`; `tests/Fixtures/revocation-notried/`, `tests/Fixtures/c2patool/revocation-notried/`; `tests/Unit/Verifier/RevocationNotTriedTest.php`, `tests/Unit/Verifier/EvidenceOcspTest.php` (AC6, AC8); SPEC-085 amendment 2; `CHANGELOG.md` (0.9.0, Fixed), `notes/step-486-ocsp-not-tried.md`, `NOTES.md`.
- Measured: a corpus scan (no file reached the case); the new and changed tests before the build (7 failed) and after (green); three mutations, all caught; 3,111 corpus runs at `3ad2dd9` and now with evidence outcomes (reports identical, only the probe's staple moves); `c2patool` 0.28.3 on the probe (`Trusted`); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: the staple is matched against `x5chain[1]` only, so it stays unread even when the walk verified the anchor as issuer.
- Decided by Maurice: SPEC-085 amendment 2 approved (`notTried`, not `unusable`).

## 2026-10-28 — Step 487: responder urls, visible ASCII only
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 485 en ga verder met bevinding 6 en 7"; then "ja akkoord" on the two proposed amendments.
- Produced: `src/Trust/CertificateExtensions.php` (`ocspUrls()`), `src/Trust/RevocationSource.php` (docblock); `bin/make-aia-certificates.php` (probe names, `control`); `tests/Fixtures/aia/control.crt`; `tests/Unit/Verifier/RevocationSourceTest.php` (AC8 dataset); SPEC-086 amendment 4; `CHANGELOG.md` (0.9.0, Fixed), `docs/comparison.md`, `notes/step-487-ocsp-url-bytes.md`, `NOTES.md`.
- Measured: the new dataset against the old check (four bad urls passed) and the new (only the plain url); seven mutations, all caught (one after adding a final-LF url); the OCSP urls of 414 corpus certificates at `46ec540` and now, identical; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: `c2pa-rs` 0.91.1 strips tab, CR and LF through `url::Url::parse`, read in `crypto/ocsp/fetch.rs`.
- Decided by Maurice: SPEC-086 amendment 4 approved (drop, not repair, a url with bytes outside 0x21–0x7E).

## 2026-10-28 — Step 488: one spelling for "no source"
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 486 en 487 en ga verder met bevinding 10"; then "akkoord, amendement 5 approved, bouw bevinding 10".
- Produced: `src/Verifier/Verifier.php` (constructor parameter, `source()` docblock), `src/Trust/RevocationSource.php` (docblock); `tests/Unit/Verifier/RevocationSourceTest.php` (two tests), the `Verifier` helpers of `RevocationSourceTest`, `RevocationSourceCasTest`, `RevocationIssuerTest`, `RevocationUnknownTest`, `RevocationNotTriedTest`; SPEC-086 amendment 5; `CHANGELOG.md` (0.9.0), `notes/step-488-one-spelling-for-no-source.md`, `NOTES.md`.
- Measured: the new test before the build (failed) and after (passed), the guard passing both times; four mutations, all caught; 3,111 corpus runs at `6ef5017` and now, identical; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: the contract keeps 209 symbols because the recorded surface holds names, not types.
- Decided by Maurice: SPEC-086 amendment 5 approved (a non-nullable parameter defaulting to `NoRevocationSource`; a null answer from a caller's source stays `inaccessible`).

## 2026-10-28 — Step 489: 0.9.0 measured again before the tag
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 488 en doe 489".
- Produced: `CHANGELOG.md` (0.9.0 date, introduction, the SPEC-088 bullet), `notes/step-489-release-0.9.0-remeasured.md`, `NOTES.md`.
- Measured: the corpus at `v0.8.3` and now (3,111 runs, fixed validation time, version string removed; 36 differ in twelve files, no state moved); the status lines of the limit probes in both versions; `bin/package-check.php`, `bin/api-check.php`; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: none in this step (the tag waits for his word).

## 2026-10-28 — Step 490: stored responses read against the issuer the walk verified
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is er nog een review nodig?", "akkoord, start de review"; then "akkoord, amendementen approved, bouw R1 en R2".
- Produced: an independent review of `git diff 6785511..4a090f5 -- src` by one subagent (two findings, both re-measured here); `src/Trust/OcspCheck.php` (`checkWithEvidence()`, `stored()`), `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php`; `bin/make-revocation-stored-issuer-variants.php`; `tests/Fixtures/revocation-stored-issuer/`, `tests/Fixtures/c2patool/revocation-stored-issuer/`; `tests/Unit/Verifier/RevocationStoredIssuerTest.php`, `RevocationNotTriedTest.php`, `EvidenceOcspTest.php` (AC8); SPEC-030 amendment 5, a note under SPEC-085 amendment 2; `CHANGELOG.md`, `docs/comparison.md`, fixture READMEs, `notes/step-490-stored-responses-verified-issuer.md`, `NOTES.md`.
- Measured: the reviewer's script; the probes before the build (the forged staple kept the source from being asked) and `c2patool` 0.28.3 on them (all `Trusted`); the new tests before (8 failed) and after; six mutations, all caught; 3,126 corpus runs at `4a090f5` and now, identical; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: a second review of the fixes before the tag; SPEC-030 amendment 5 approved, its side effect (stricter than `c2patool` on [L]) included.

## 2026-10-28 — Step 491: a CBOR count the bytes cannot hold is truncation
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendementen approved, bouw R1 en R2".
- Produced: `src/Cbor/CborDecoder.php` (`holds()`); `tests/Unit/Report/StatusCodesByTheLetterTest.php` (decoder dataset); SPEC-088 amendment 2; `CHANGELOG.md`, `notes/step-491-cbor-count-truncation.md`, `NOTES.md`.
- Measured: the reviewer's inputs before and after; the dataset before the build (3 rows failed) and after; six mutations, all caught; 3,126 corpus runs at `1696779` and now, identical; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: SPEC-088 amendment 2 approved.

## 2026-10-28 — Step 492: a good from an issuer only its signature proves
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, eerst een korte review van 490 en 491"; then "akkoord, amendementen approved, bouw S1 en S2".
- Produced: an independent review of `git diff 4a090f5..af68ccd -- src` by one subagent (two findings; S2 re-measured here, S1 reasoned); `src/Trust/OcspCheck.php`, `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php` (`anchored()`); `bin/make-revocation-stored-issuer-variants.php` (two probes, all fixtures regenerated); `tests/Unit/Verifier/RevocationStoredIssuerTest.php`; SPEC-030 amendment 6, a limit under SPEC-086 amendment 2; `CHANGELOG.md`, the fixture README, `notes/step-492-signature-proven-issuer.md`, `NOTES.md`.
- Measured: the new tests with the source changes stashed (7 failed) and with them; seven mutations, all caught; `c2patool` 0.28.3 on the probes (all `Trusted`); 3,132 corpus runs at `af68ccd` and now, identical; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned, not built: the RSA key construction.
- Decided by Maurice: a third, short review before the tag; SPEC-030 amendment 6 approved.

## 2026-10-28 — Step 493: the depth before the count
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendementen approved, bouw S1 en S2".
- Produced: `src/Cbor/CborDecoder.php` (`array()`, `map()`: the depth first); `tests/Unit/Report/StatusCodesByTheLetterTest.php` (two rows); a correction note under SPEC-088 amendment 2; `notes/step-493-cbor-depth-before-count.md`, `NOTES.md`.
- Measured: the reviewer's case before (33 × `0x81` code 0); the two rows before (failed) and after; two mutations, both caught; 3,132 corpus runs at `47500b9` and now, identical; against v0.8.3 still twelve files differ, no verdict; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the correction approved with S1.

## 2026-10-28 — Step 494: 0.9.0 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 492 en 493", "akkoord, tag v0.9.0 op cf09fcc", "akkoord, doe de released-notitie".
- Produced: tag `v0.9.0` (annotated) on `cf09fcc`, pushed; `notes/step-494-release-0.9.0-released.md`, `NOTES.md`.
- Measured: CI on `main` and on the tag (8 of 8 each); Packagist's metadata (`v0.9.0`, `cf09fcc`); the zipball's file count against `php bin/package-check.php` (629); a fresh `composer require provemark/c2pa-verifier:^0.9` and five files through it.
- Decided by Maurice: the tag on `cf09fcc`.

## 2026-10-28 — Step 495: the evidence as a document to keep (SPEC-089)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Welke mogelijkheden heeft nu content-credential gekregen? En moet dat niet in de documentatie?", then that the Drupal module should later store the evidence in an archive; "akkoord, merge 198 en schrijf het spec-voorstel"; "akkoord, open vragen zoals voorgesteld, spec approved".
- Produced: `specs/SPEC-089-evidence-document.md` (draft, approved, two amendments confirmed, implemented); `src/Verifier/EvidenceDocument.php`, `src/Verifier/VerificationReport.php` (`evidenceToArray()`, `evidenceToJson()`); `tests/Unit/Verifier/EvidenceDocumentTest.php`; `tests/Fixtures/api/public-surface.txt`; `docs/evidence-format.md`; README, `CHANGELOG.md`, `docs/milestones.md`, `notes/step-495-evidence-document.md`, `NOTES.md`.
- Measured: the tests before the build (16 of 17 failed) and after; fourteen mutations, all caught; 3,132 corpus runs at `0581010` and now, `toJson()`/`toCrJson()` identical; what `mb_scrub()` writes (`?`); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the plan (verifier format first, then the library, then Drupal once); SPEC-089 approved with the open questions as proposed; amendments 1 and 2 confirmed.

## 2026-10-28 — Step 496: the command line writes U+FFFD, as promised
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe eerst punt 2"; then, after the correction that explanations follow SPEC-043 AC13, "akkoord, bouw stap 496".
- Produced: `src/Cli/Command.php` (`shown()`); `tests/Unit/Cli/CommandTest.php` (three cases); a correction note under SPEC-019 amendment 4 and its traceability; SPEC-089 amendment 2's last sentence; `CHANGELOG.md`, `notes/step-496-cli-replacement-character.md`, `NOTES.md`.
- Measured: the new test before (3 failed, `'caf??x'`) and after; what `mb_scrub()` writes; `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: no corpus run, the command is not on its path.
- Decided by Maurice: U+FFFD in the command line as the amendment says; explanations keep `?`.

## 2026-10-28 — Step 497: one answer to "is the signer trusted?"
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met bevindingen 5, 8 en 9"; then, after the proposal of three steps, "akkoord, begin met 497 en 498".
- Produced: `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php` (`trusted()` removed), `src/Trust/ChainCheck.php` (`timeStampingSigner()`); `tests/Unit/Trust/TrustAnchorsTest.php` (one AC9 test), SPEC-031 Traceability; `notes/step-497-one-answer-to-trusted.md`, `NOTES.md`.
- Measured: every return of `ChainCheck::walk()` read for its anchor; hand mutations, first run void (`pest --parallel` with several `--group` options runs one group), run again: three killed, one survivor killed by a new SPEC-031 AC9 test, two equivalent (whole suite and corpus unchanged); the corpus against `7a2098e` with and without a recording source (6,264 runs, identical); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: SPEC-082 AC7 already guards the equivalence, so no new test.
- Decided by Maurice: the order 497 (finding 9), 498 (finding 8), then 499 (finding 5) with an amendment shown first.

## 2026-10-28 — Step 498: a refused time-stamp token is read once
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met 497 en 498".
- Produced: `src/Timestamp/TimestampCheck.php` (`evidence()` takes false for a refused token); `notes/step-498-a-refused-token-read-once.md`, `NOTES.md`.
- Measured: token reads counted in two instrumented scratch copies over the corpus (294 with 16 refused, then 286 with 8); a hand mutation (12 tests fail); the corpus against step 497 (6,264 runs, identical); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0. Reasoned: reading untried tokens lazily would change `TimestampEvidence`, so that part of the finding is left.
- Decided by Maurice: none beyond the go.

## 2026-10-28 — Step 499: one question, one call
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 499"; then "akkoord, amendement approved, bouw 499".
- Produced: SPEC-086 amendment 6 and SPEC-087 amendment 2 with their Traceability (and SPEC-086's AC6 row, which still named the `trusted()` step 497 removed); `src/Trust/RememberedRevocationSource.php` (new, internal); `src/Verifier/Verifier.php` (`check()`); `src/Trust/RevocationSource.php` (docblock); `tests/Unit/Verifier/RevocationSourceTest.php` (AC10, AC12, AC13), `tests/Unit/Verifier/RevocationSourceCasTest.php` (AC10); `CHANGELOG.md`, `notes/step-499-one-question-one-call.md`, `NOTES.md`.
- Measured: repeated calls over the corpus before the amendment (70 of 448, 23 runs); the tests red (6 failed) then green; hand mutations after a green baseline (4 of 4 killed, a fifth killed by a direct test added for it); the corpus against `69a7772` (6,264 runs, reports identical, 448 calls to 378); `composer check` exit 0 and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the amendments.

## 2026-10-28 — Step 500: the release commit for 0.10.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, kijk eerst naar groep F en 2.5"; then "akkoord, bereid 0.10.0 nu voor".
- Produced: `CHANGELOG.md` (0.10.0), `README.md`, `src/Verifier/Verifier.php` (`VERSION`); `notes/step-500-release-0.10.0.md`, `NOTES.md`.
- Measured: group F against SPEC-088 (done in 0.9.0); the latest `c2pa-rs` and `c2patool` releases, `c2pa-rs` `main` since 0.91.7 and its pull requests for the 2.5 rows (`gh`); the corpus against `v0.9.0` (6,264 runs, none differs); `bin/package-check.php`, `bin/api-check.php`, `bin/spec-check.php`; `composer check` exit 0 (after three runs that exhausted the 128 MB limit in a hostile-input test, recorded in the note) and `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: release 0.10.0 now, without the 2.5 additions.

## 2026-10-28 — Step 501: the test suite says how much memory it runs with
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, eerst de geheugenbevinding uitzoeken"; then "akkoord, bouw 501"; then, after the first fix only moved the failure, "akkoord, optie 3" (a limit in `phpunit.xml` now, the suite's memory later as a step of its own).
- Produced: `phpunit.xml` (`memory_limit` 512M); `tests/Unit/Verifier/HostileInputSecondRoundTest.php` (AC2 builds its file under the raised limit and lets it go before restoring); `notes/step-501-memory-for-the-test-suite.md`, `NOTES.md`.
- Measured: AC2 alone under 50–90 MB (fails at the building, lines 146, 87, 74; passes at 90 MB) before, and passing at 80, 60 and 50 MB after; a warning on restoring the limit with the file still held, then gone; a hand mutation of the expected count (fails); `composer check` three times after the first fix (two failed, in `HostileInputTest.php:145`); the whole suite under 100 and 110 MB (fails in `PackageTest`, `GifTest`); `setup-php`'s shipped `php.ini` (`memory_limit=-1`, via `gh api`); after `phpunit.xml`: the suite under `-d memory_limit=100M` passes, `composer check` three times exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`. Reasoned: the run-to-run difference comes from what the earlier tests still hold, not from `src/`.
- Decided by Maurice: option 3 — the limit in `phpunit.xml` now, finding where the suite holds memory later.

## 2026-10-29 — Step 502: a CAWG identity assertion is refused wherever this verifier validates
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is 0.10 helemaal goed nu?", then "kan je nog een security review doen over de volledige code?"; after the findings, "akkoord, alles oplossen voor de tag, geen advisory"; then "akkoord, schrijf de amendementen voor 502" and "akkoord, amendementen approved, bouw 502".
- Produced: a security review of the whole of `src/` by five subagents (parsers; COSE, ASN.1 and time-stamps; trust; hashing and manifests; verifier, report and CLI), each finding re-run before it was reported (their findings are taken up one per step from here); SPEC-013 amendment 24 and AC20, SPEC-021 amendment 8 and AC13 with their Traceability; `src/Verifier/Verifier.php` (the CAWG refusal by base label, over the manifests the graph reaches); `bin/make-cawg-variants.php`; `tests/Fixtures/cawg/` (five PNGs, root, settings, README), `tests/Fixtures/c2patool/cawg/`; `tests/Unit/Verifier/VerifierTest.php`, `tests/Unit/Verifier/IngredientManifestCheckTest.php`; `docs/comparison.md`, `CHANGELOG.md`; `notes/step-502-cawg-refused-everywhere.md`, `NOTES.md`.
- Measured: the reviewers' probes re-run (V1, V2 against `c2patool` 0.28.3 as well); `c2patool` 0.28.3 refusing a chosen `__n` label; the five probes under `c2patool` 0.28.3 (controls `Trusted`, renamed `Invalid` with `assertion.required.missing` only) and this verifier before (`Trusted` on all five); a first generator run whose re-signed claims both tools rejected, fixed; the tests red on `add5cf6` (3 failed) and green after; two hand mutations, both caught; the corpus against `add5cf6` (2,150 runs, only the three probes differ); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: fix every finding before tagging 0.10.0; no advisory; the two amendments.

## 2026-10-29 — Step 503: Time Stamping written twice is still the only EKU
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 503"; then "akkoord, amendement approved, bouw 503".
- Produced: SPEC-031 amendment 5, AC9 extended, its Traceability; `src/Trust/ChainCheck.php` (`timeStampingSigner()`: the set of purposes); `bin/make-tsa-signer-twice-variants.php`; `tests/Fixtures/tsa-signer-twice/`, `tests/Fixtures/c2patool/tsa-signer-twice/`; `tests/Unit/Trust/TrustAnchorsTest.php`; `CHANGELOG.md`; `notes/step-503-time-stamping-twice.md`, `NOTES.md`.
- Measured: the reviewer's probe re-run; the leaf's EKU with `openssl x509 -ext`; `c2patool` 0.28.3 on both probes (`Trusted`); the test red on `7c2723f` (the `twice` case) and green after, repeated on the final files; every whole-list EKU comparison in `src/` (one); the corpus against `7c2723f` (2,154 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0. Reasoned: a repeated purpose is not forbidden by RFC 5280 §4.2.1.12, so it is read, not refused.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 504: an OCSP good without nextUpdate is current for 24 hours
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, route A, schrijf het amendement voor 504"; then "akkoord, amendement approved, bouw 504".
- Produced: SPEC-030 amendment 7 and AC12 with its Traceability; `src/Trust/OcspCheck.php` (`statusOf()`, `WITHOUT_NEXT_UPDATE`); `bin/make-ocsp-window-variants.php`; `tests/Fixtures/ocsp-window/` (two certificates, two responses, README); `tests/Unit/Trust/OcspCheckTest.php`; `docs/reading-c2pa-2.4.md` (P05-7 and the §15.9.1 row corrected); `CHANGELOG.md`; `notes/step-504-ocsp-good-without-next-update.md`, `NOTES.md`.
- Measured: the reviewer's two T1 probes before and after (the old-good route closed, the expired-responder route open for step 505); the responses with `openssl ocsp -resp_text`; AC12 red on `395004a` (the +25-hour case) and green after; SPEC-030's 45 tests; the corpus against `395004a` (2,162 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: route A (close P05-7's two gaps, keep ADR-0007's order); the amendment.

## 2026-10-29 — Step 505: a delegated OCSP responder must be valid when it signed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 505"; then "akkoord, amendement approved, bouw 505".
- Produced: SPEC-030 amendment 8 and AC13 with its Traceability; `src/Trust/OcspCheck.php` (`responder()` takes `producedAt`); `bin/make-ocsp-window-variants.php` (two delegated responders); `tests/Fixtures/ocsp-window/` (made again, two new responses, README); `tests/Unit/Trust/OcspCheckTest.php`; `docs/reading-c2pa-2.4.md`; `CHANGELOG.md`; `notes/step-505-ocsp-responder-valid-when-it-signed.md`, `NOTES.md`.
- Measured: the reviewer's probe before and after; the responders with `openssl ocsp -resp_text`; AC13 red on `dd5c2bf` (the expired case) and green after, repeated on the final files; SPEC-030's 47 tests; the corpus against `dd5c2bf` (2,166 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 506: the handler of an excluded track is read behind a 64-bit header too
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 506"; then "Akkoord" (amendment approved, build).
- Produced: SPEC-072 amendment 1 (the spec's first Amendments section) and AC7 with its Traceability; `src/Hash/BmffHashCheck.php` (`trackRefusal()`); `tests/Unit/Hash/PixelVideoTest.php`; `CHANGELOG.md`; `notes/step-506-hdlr-behind-64-bit-header.md`, `NOTES.md`.
- Measured: the reviewer's probe before and after; both AC7 cases red on `447eb17` (the forged handler `Trusted`, the genuine 64-bit form refused) and green after, repeated on the final test; SPEC-072's tests; the corpus against `447eb17` (2,166 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 507: the BMFF box walk resumes where a container ends
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 507"; then "akkoord, amendement approved, bouw 507".
- Produced: SPEC-029 amendment 4 and AC8 with its Traceability; `src/Container/IsobmffManifestStoreExtractor.php` (`descend()`); `tests/Unit/Hash/BmffV2ExclusionsTest.php`; `CHANGELOG.md`; `notes/step-507-box-walk-resumes-after-container.md`, `NOTES.md`.
- Measured: the review's probe before and after; AC8 on `2a0c2fb` (14 failed, the 2 controls passed) and after (16 passed), repeated on the final test; the extractor's other walks read; SPEC-026 to -029 and -072; the corpus against `2a0c2fb` (2,166 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0. Reasoned: what an out-of-step tree could do, not built end to end.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 508: a huge fixedBlockSize gives a report, not a crash
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 508"; then "akkoord, amendement approved, bouw 508".
- Produced: SPEC-080 amendment 3 and AC10 with its Traceability; `src/Hash/BmffHashCheck.php` (the block count in `checkMdatMerkle()`); `bin/make-mdat-merkle-variants.php` (`block-size-huge`); `tests/Fixtures/mdat-merkle/` and `tests/Fixtures/c2patool/mdat-merkle/` (signed again by the generator, one new file and its two oracles, README row); `tests/Unit/Hash/MdatMerkleTest.php`; `CHANGELOG.md`; `notes/step-508-merkle-block-size-overflow.md`, `NOTES.md`.
- Measured: the reviewer's probe before (`TypeError`) and after (`Invalid`); the generator with `c2patool` 0.28.3 and 0.28.1 (every recorded state unchanged, the new file `Invalid` in both); AC10 red on `4ff78c9` and green after, repeated on the final test; SPEC-080's 36 tests; the corpus against `4ff78c9` (2,168 runs, only the new file differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 509: an empty Extension in a timestamp is a refusal, not a PHP error
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 509"; then "akkoord, amendement approved, bouw 509".
- Produced: SPEC-016 amendment 7 and AC13 with its Traceability; `src/Timestamp/TstInfo.php` (`extensions()`); `tests/Unit/Timestamp/TimeStampTokenTest.php`; `CHANGELOG.md`; `notes/step-509-empty-tstinfo-extension.md`, `NOTES.md`.
- Measured: the reviewer's probe before (`Error`) and after (`timeStamp.malformed`); AC13 red on `c62259a` ("Undefined array key 0") and green after, repeated on the final test; SPEC-016's 72 and SPEC-017's 23 tests; the corpus against `c62259a` (2,168 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 510: a bad Ed25519 signature is a mismatch under sodium_compat too
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 510"; then "akkoord, amendement approved, bouw 510".
- Produced: SPEC-009 amendment 6 and AC12 with its Traceability; `src/Cose/SignatureVerifier.php` (`ed25519()`); `tests/Support/sodium-throws-probe.php`; `tests/Unit/Cose/SignatureVerifierTest.php`; `CHANGELOG.md`; `notes/step-510-sodium-compat-throws.md`, `NOTES.md`.
- Measured: the reviewer's probe with sodium_compat 1.21.1 before (`SodiumException`) and after (`claimSignature.mismatch`); the new probe on `5219a5c` (thrown) and after (`false`), the test repeated on the old code; SPEC-009's 18 tests; the corpus against `5219a5c` (2,168 runs, none differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 511: an assertion label of digits only is a label like any other
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 511"; then "akkoord, amendement approved, bouw 511".
- Produced: SPEC-007 amendment 10 and AC15 with its Traceability; `src/Manifest/Manifest.php` (the type of `$assertions`), `ManifestGraph.php`, `ManifestStore.php`, `IconReferenceCheck.php`, `UpdateManifestCheck.php`; `bin/make-numeric-label-variants.php`; `bin/make-spec035-variants.php`; `tests/Fixtures/numeric-label/` (three PNGs, root, settings, README) and `tests/Fixtures/c2patool/numeric-label/`; `tests/Unit/Manifest/ManifestStoreTest.php`; `CHANGELOG.md`; `notes/step-511-numeric-assertion-label.md`, `NOTES.md`.
- Measured: `c2patool` 0.28.3 signing and reading an assertion labelled `5` (`Valid` with its test key; `Trusted` for all three probes under the throw-away root); this verifier on `a816258` (`TypeError` on `5` and `0`); AC15 red there (2 of 3) and green after, repeated on the old sources; PHPStan's list of places after clearing its result cache; the reviewer's probe after; the corpus against `a816258` (2,174 runs, only the two probes differ); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: the amendment (read such a label as a label, not refuse it).

## 2026-10-29 — Step 512: a manifest label of digits only keeps every document's shape
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 512"; then "akkoord, amendement approved, bouw 512"; then, after the measured correction of AC16, "akkoord, correctie AC16 approved, bouw 512".
- Produced: SPEC-007 amendment 11 (with its correction) and AC16 with its Traceability; `src/Manifest/ManifestStore.php`, `ManifestGraph.php`, `UpdateManifestCheck.php`, `ActionsCheck.php` (types and casts); `src/Verifier/VerificationReport.php` (`toJson()`), `EvidenceDocument.php`, `IngredientManifestCheck.php`, `Verifier.php` (types); `bin/make-numeric-label-variants.php` (`nlBoxes()`, `nlRelabel()`, six relabelled files; the run signed the step-511 probes again); `bin/make-ingredient-manifest-variants.php` (a cast); `tests/Fixtures/numeric-label/` and `tests/Fixtures/c2patool/numeric-label/`; `tests/Unit/Manifest/ManifestStoreTest.php`; casts in six other test files; `CHANGELOG.md`; `notes/step-512-numeric-manifest-label.md`, `NOTES.md`.
- Measured: the claim v2 relabel refused (`claim.malformed`, as `c2patool` 0.28.3); the claim v1 relabel of `databox/c2pasign-logo.png` throwing `TypeError` from `verify()` on `7ac06cf`; `c2patool` 0.28.3 on all six files (`Invalid`; `claimSignature.missing`, `claimSignature.mismatch`, `claim.malformed`); AC16 red on the old sources (4 of 6) and green after; PHPStan after `clear-result-cache`; the corpus against `7ac06cf` (2,186 runs, only the four claim v1 files differ); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: the amendment, and the correction of AC16 to the claim v1 files.

## 2026-10-29 — Step 513: a merkle block smaller than 1 KiB is refused before it costs
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 513"; then "akkoord, amendement approved, bouw 513".
- Produced: SPEC-080 amendment 4 and AC11 with its Traceability; `src/Hash/BmffHashCheck.php` (`MIN_BLOCK_SIZE`, `checkMdatMerkle()`); `bin/make-mdat-merkle-variants.php` (`block-size-512`; the run signed every re-signed file again); `tests/Fixtures/mdat-merkle/` and `tests/Fixtures/c2patool/mdat-merkle/` (one new file, its two oracles, README row); `tests/Unit/Hash/MdatMerkleTest.php`; `docs/comparison.md`, `docs/reading-c2pa-2.4.md`; `CHANGELOG.md`; `notes/step-513-merkle-block-floor.md`, `NOTES.md`.
- Measured: `checkMdatMerkle()` on a 4 MB `mdat` at block sizes 2, 16, 256, 1,024 and 65,536 against SHA-256 over it; the generator with `c2patool` 0.28.3 and 0.28.1 (`block-size-512` `Trusted` in both, every other recorded state unchanged); this verifier on it before (`Trusted`) and after (`Invalid`); AC11 red on `aec67b4` and green after, repeated on the old source; the corpus against `aec67b4` (2,188 runs, only the new file differs); `composer check` exit 0, `vendor/bin/pest --parallel` exit 0, `bin/package-check.php`.
- Decided by Maurice: the amendment, including the deliberate difference from `c2patool` (weight B).

## 2026-10-29 — Step 514: many references to one manifest cost one hash
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 514"; then "akkoord, amendement approved, bouw 514".
- Produced: SPEC-021 amendment 9 and AC14 with its Traceability; `src/Verifier/IngredientManifestCheck.php` (`check()`, `hashOnce()`, `digest()`, `claimSignature()`); `tests/Unit/Verifier/IngredientManifestCheckTest.php` (AC14, with a store built in memory); `CHANGELOG.md`; `notes/step-514-ingredient-digest-once.md`, `NOTES.md`.
- Measured: the reviewer's probe (255 references to a 15 MB manifest) on `61cdf7b` (9.4 s) and after (0.14 s, the same 521 statuses); AC14 red on `61cdf7b` (1.22 s against about 0.03 s) and green after, repeated on the old source; SPEC-021's 24 tests; the corpus against `61cdf7b` (2,188 runs, none differs); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 515: what a DER parse holds does not grow with depth
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 515"; then "akkoord, amendement approved, bouw 515".
- Produced: SPEC-016 amendment 8 and AC14 with its Traceability; `src/Asn1/Der.php` (`$input`, `$contentsLength`, `contents()`, `encoded()`, `length()`; `header()` removed); `src/Asn1/DerReader.php` (`element()` copies nothing); `->contents()` at the reads in `src/Trust/` (RsaExponent, NameConstraints, OcspCheck, CertificateExtensions) and `src/Timestamp/` (TimeStampToken, SignerInfo, TstInfo); `tests/Unit/Asn1/NestedCopiesTest.php` (AC14); `tests/Unit/Asn1/DerReaderTest.php`, `tests/Unit/Trust/RsaExponentTest.php`; `CHANGELOG.md`; `notes/step-515-der-no-copies.md`, `NOTES.md`.
- Measured: memory held by `read()` of a 1 MB OCTET STRING at depths 1, 8, 16 and 31 on `71af85e` (2.2 to 33.6 MB) and after (0.1 MB at 31); the peak of `verify()` with it as a `sigTst2` token at depths 1 and 31 on `71af85e` (13.8 and 44.9 MB) and after (13.8 at both); AC14 red on `71af85e` and green after; the corpus against `71af85e` (2,188 runs, none differs); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 516: a key's kind is its AlgorithmIdentifier, read as a field
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 516"; then "akkoord, amendement approved, bouw 516".
- Produced: SPEC-009 amendment 7 and AC14 with its Traceability; `src/Cose/PublicKey.php` (`fromCertificateDer()` reads the AlgorithmIdentifier through `DerReader`; `OID_RSA_DER` for `asRsaEncryption()`); `deptrac.yaml` (Cose may use Asn1); `tests/Fixtures/cose/ec-key-ed25519-bytes.der` and its README section; `tests/Unit/Cose/SignatureVerifierTest.php` (AC14); `CHANGELOG.md`; `notes/step-516-key-kind-field.md`, `NOTES.md`.
- Measured: a P-256 point with X beginning `06 03 2b 65 70`, certified with `openssl x509 -force_pubkey` by a throw-away CA (key deleted): `openssl x509 -text` says `id-ecPublicKey`, `aaf79ca` said `ed25519`; AC14 red on `aaf79ca` and green after, the eight pinned keys unchanged on `aaf79ca` (the pin for Adobe's `C.jpg` corrected from `rsa` to `rsa-pss`, which `openssl x509 -text` confirms); the corpus against `aaf79ca` (2,190 runs, none differs); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`.
- Decided by Maurice: the amendment.

## 2026-10-29 — Step 517: a `/` in a manifest's label refuses the store
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "hoeveel moet er nog gebeuren voor 0.10?"; then "akkoord, reconstrueer en meet H4"; "akkoord, schrijf het amendement voor 517"; "akkoord, amendement approved, bouw 517".
- Produced: SPEC-005 amendment 3 and AC19 with its Traceability; `bin/make-jumbf-variants.php` (two variants); `tests/Fixtures/jumbf/manifest-label-slash{,-all}.{bin,png}` and README rows; `tests/Unit/Jumbf/JumbfParserTest.php` (AC19); `CHANGELOG.md`; `notes/step-517-manifest-label-slash.md`, `NOTES.md`. No source change.
- Measured: the review's finding text recovered from the session transcript; `fixture-signed.png` with a `/` in its active manifest's label, in the description box only and also in the claim's signature URI: `Invalid`, `general.error`, no store on `2434fb5`; `c2patool` 0.28.3 and 0.28.1 do not read either file, and say `Valid` on the unchanged one; AC19 green on `2434fb5`, red (with AC12) with `/` removed from `LABEL_FORBIDDEN`, green again when restored; existing variants regenerate byte for byte; the corpus against `2434fb5` (2,198 runs, none differs); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`.
- Decided by Maurice: to pin the rule as a step rather than close H4 without one; the amendment.

## 2026-10-29 — Step 518: at most 4,096 JPEG segments before SOS, at most 65,536 PNG chunks
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, schrijf het amendement voor 518"; then "akkoord, amendement approved, bouw 518".
- Produced: SPEC-001 amendment 6 and AC18, SPEC-002 amendment 4 and AC16, with their Traceability; `src/Container/JpegManifestStoreExtractor.php` (`DEFAULT_MAX_SEGMENTS`, `$maxSegments`); `src/Container/PngManifestStoreExtractor.php` (`DEFAULT_MAX_CHUNKS`, `$maxChunks`); `tests/Unit/Container/JpegManifestStoreExtractorTest.php` (AC18), `tests/Unit/Container/PngManifestStoreExtractorTest.php` (AC16), files built in memory; `docs/comparison.md`; `CHANGELOG.md`; `notes/step-518-segment-chunk-limits.md`, `NOTES.md`.
- Measured: the review's probes (8 MB and 64 MB JPEGs of empty COM segments, a 24 MB PNG of empty chunks) on `e1d8f49` (2.8 s, 22.5 s, 4.3 s) and after (0.011 s, 0.011 s, 0.14 s), `c2patool` 0.28.3 on two of them (0.10 s, 6.2 s); the most segments before SOS and chunks in 191 JPEGs and 518 PNGs of three repositories (35, 98); AC18 and AC16 red on `e1d8f49` and green after; the corpus against `e1d8f49` (2,198 runs, none differs); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`.
- Decided by Maurice: the amendments, including the deliberate difference from `c2patool` (weight B).

## 2026-10-29 — Step 519: 0.10.0 dated, its introduction and the security record brought up to date
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push" (steps 502–518 pushed, `8f0a133`, CI 8/8 green); "wat zit er nu allemaal in in 0.10 tov 0.9?"; then "akkoord, vul de introductie aan en zet de datum".
- Produced: `CHANGELOG.md` (0.10.0 dated 2026-10-29, the introduction naming the review's four groups); `README.md` (the current-tag sentence); `SECURITY.md` (27 → 33, an entry for the review before 0.10.0); `notes/step-519-release-0.10.0-date.md`, `NOTES.md`.
- Measured: before the push, `vendor/bin/pest --parallel` (1,709 passed, 1 skipped), the attribution check and a check for issue references in the 17 commits; CI on `8f0a133` (8/8). For `SECURITY.md`: the first release holding each faulty code path, through `git log -S` and `git tag --contains`, and each note's measured or reasoned status; `composer check`.
- Decided by Maurice: push steps 502–518; date and introduction now, the tag on his word.

## 2026-10-29 — Step 520: 0.10.0 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 519"; "akkoord, tag v0.10.0"; then "akkoord, schrijf de released-note".
- Produced: step 519 pushed (`9831ee0`); the annotated tag `v0.10.0` on `9831ee0`, pushed; `notes/step-520-release-0.10.0-released.md`, `NOTES.md`.
- Measured: before the push, `vendor/bin/pest --parallel`, the attribution check and a check for issue references; CI on `9831ee0` and on the tag (8/8 each); Packagist's `p2` metadata (`v0.10.0`, source `9831ee0`); GitHub's zipball of the tag (659 files) against `bin/package-check.php` (659); a fresh `composer require provemark/c2pa-verifier:^0.10` in an empty directory, `Verifier::VERSION`, four fixtures and `evidenceToJson()`.
- Decided by Maurice: push 519, tag `v0.10.0`, no GitHub release, no advisory (decided at the start of the review).

## 2026-11-10 — Step 521: the corpus against `c2patool` 0.28.6
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Wat is je advies om deze verifier up to date te houden? Zijn er wijzigingen die verwerkt moeten worden? Of ergens updates of security issues?"; then "ja, begin met de corpusmeting tegen 0.28.6"; then "akkoord, documenteer stap 521".
- Produced: `notes/step-521-c2patool-0.28.6.md`, `NOTES.md`; `docs/comparison.md` (a paragraph for 0.28.6, two rows brought up to date); `tests/Fixtures/mdat-merkle/README.md` (0.28.6's answer for `two-mdat`). No code, no tests.
- Measured: `composer audit` (three advisories, all in `symfony/*` reached through dev tools only) and `composer outdated --direct`; the releases of `contentauth/c2pa-rs` and `contentauth/c2patool` since 0.28.4 and the commits `c2pa-v0.91.7...c2pa-v0.91.11`; the date of the C2PA trust lists against the WordPress plugin's copy (2026-10-17 there, updated upstream 10-26 and 11-04); the 0.28.6 macOS zip's SHA-256 against GitHub's digest; 0.28.3 and 0.28.6 on 897 media files with and without `trust/full.settings.json` (3,588 runs, one output file each), compared file by file; the moved files through `bin/c2pa-verify`; `two-mdat.mp4` 20 times per settings file under 0.28.6; for the three code moves, whether `bin/c2pa-verify` reports the code on each file it moved on. Reasoned: which upstream change explains each move (from the release notes, the commit list and the patch of #3003).
- Decided by Maurice: measure against 0.28.6; document it as step 521.

## 2026-11-10 — Step 522: an icon that is not a hashed URI is `hashedURI.missing`
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push 521 en schrijf het amendement voor 522"; then "akkoord, amendement approved met hashedURI.missing, bouw 522"; then "akkoord, amendement 4 approved, schrijf de tests".
- Produced: step 521 pushed (`de5f05f`, CI green); SPEC-034 amendments 3 and 4 and the Traceability row for AC7; `src/Report/StatusCode.php` (`HashedUriMissing`); `src/Manifest/IconReferenceCheck.php`; `bin/make-icon-form-variants.php`; `tests/Fixtures/icon-forms/` (eight probes, root, settings, README) and `tests/Fixtures/c2patool/icon-forms/`; `tests/Unit/Manifest/IconReferenceTest.php` (AC4, AC7), `tests/Unit/ApiSurfaceTest.php`, `tests/Fixtures/api/public-surface.txt`, `tests/Unit/Trust/CertificateProfileCheckTest.php`; `CHANGELOG.md` (Unreleased), `docs/comparison.md`, `docs/conformance.md`, `docs/reading-c2pa-2.4.md`; `notes/step-522-icon-not-hashed-uri.md`, `NOTES.md`.
- Measured: the upstream patch of `c2pa` 0.91.11 (`claim_verify.rs` in commit `8ce4f2f5`, `to_claim_uri()`, `UriOrResource` and `ResourceRef` at tag `c2pa-v0.91.11`); eight probes under `c2patool` 0.28.6 and 0.28.3 and under `bin/c2pa-verify` before the change (all `Trusted` here); the tests red before the source change (six in SPEC-034, and the contract test) and green after, repeated on the fixtures of the final script; the corpus before (worktree on `de5f05f`, `vendor/` copied) and after (2,214 runs each: only `agents-icon.png` and the four failing probes move); `composer check`, `vendor/bin/pest --parallel`, `bin/package-check.php`. Reasoned: a map with `url`, `format`, `identifier` and no `hash` differs in code only (unprobed); the v1 claim url.
- Decided by Maurice: amendment 3 with `hashedURI.missing` (a new contract symbol, so a minor); amendment 4 (a map with a url stays a hashed URI; a text icon is `hashedURI.missing`, a named difference).

## 2026-11-10 — Step 523: a stale OCSP `good`, and redacted Claim-v1 ingredients
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met de dev-dependencies" (done without a commit: `composer.lock` is not tracked, and CI resolves fresh); "akkoord, begin met de probes"; then "akkoord, documenteer stap 523".
- Produced: `notes/step-523-ocsp-window-and-v1-ingredients.md`, `NOTES.md`; `docs/comparison.md` (a paragraph). No code, no tests, no fixtures.
- Measured: `composer update` within the constraints (30 packages; symfony 8.1.11, phpstan 2.3.5, opis 2.6.1), then `composer audit` (no advisories), `composer check` and `vendor/bin/pest --parallel` (1,718 passed, 1 skipped); a scratch probe (throw-away hierarchy, keys deleted; `c2patool` 0.28.6 signing; `openssl ocsp -nmin 1 -resp_no_certs`; the `pad` swapped for `rVals`) judged by `c2patool` 0.28.6, 0.28.3 and `bin/c2pa-verify` inside its one-minute window and after it. Read: the upstream PRs #3006, #3021 and #2921 (descriptions), `IngredientManifestCheck` (the route's gate). Reasoned: the four cases of a redacted ingredient; why `c2patool` ignores the staple (a guess, stated as one).
- Decided by Maurice: probes first; record it as step 523; the WP plugin is handled in its own session.

## 2026-11-10 — Step 524: the box hash, refused and never reached
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, begin met box-hash"; then "akkoord, documenteer 524 en schrijf het amendement voor de test".
- Produced: `notes/step-524-box-hash.md`, `NOTES.md`; `docs/comparison.md` (a row). No code, no tests, no fixtures.
- Measured: the corpus's two `c2pa.hash.boxes` files through `c2patool` 0.28.3 and 0.28.6 (from step 521's runs) and `bin/c2pa-verify`; a scratch signing with `c2patool` 0.28.6 and `builder.prefer_box_hash` (throw-away keys, deleted), which wrote a data hash, judged untouched and with 23 bytes after EOI by all three. Read: `DataHashCheck::check()`, `Verifier` (the routing), SPEC-012 AC8 and its test. Reasoned: not more lenient (refused, not judged); the refusal has no test.
- Decided by Maurice: document as step 524; propose a test (amendment, next step).

## 2026-11-10 — Step 525: a test that holds the box-hash refusal
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, amendement 12 approved, bouw 525".
- Produced: SPEC-012 amendment 12 (AC13) and a Traceability row; `bin/make-data-hash-variants.php` (one variant); `tests/Fixtures/binding/hard-binding-boxes.{bin,png}` and the README section; AC13 in `tests/Unit/Hash/DataHashCheckTest.php`; `docs/comparison.md`; `notes/step-525-box-hash-test.md`, `NOTES.md`.
- Measured: `php bin/make-data-hash-variants.php` (earlier variants byte-identical); `c2patool` 0.28.6 and 0.28.3 on the variant (no report); `bin/c2pa-verify` on it; the test red (fixture missing), green, red under a mutation of `HardBindings::FAMILIES` in both halves, restored and green; `composer check`, `vendor/bin/pest --parallel`.
- Decided by Maurice: amendment 12 approved.

## 2026-11-11 — Step 526: prepare 0.10.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid verifier 0.10.1 voor"; asked whether a contract symbol makes it 0.11.0 by the project's rule: "0.10.1".
- Produced: `CHANGELOG.md` (0.10.1 heading and introduction), `Verifier::VERSION`, `README.md`, a "not counted" entry in `SECURITY.md`; `notes/step-526-release-0.10.1.md`, `NOTES.md`.
- Measured: the corpus against a `v0.10.0` worktree (953 files, 5,718 runs, 0 exceptions; one verdict moves, `icons/agents-icon.png` `Valid` → `Invalid`; 30 outputs differ, all in that file and the four `icon-forms/` probes); the first tag containing SPEC-034 (`v0.1.0` predates it); `composer check` (1,719 passed), `bin/api-check.php`, `bin/spec-check.php`, `bin/package-check.php`.
- Reasoned: not counted in SECURITY.md, as for 0.8.2 and 0.8.3.
- Decided by Maurice: a patch, 0.10.1, despite the added contract symbol.

## 2026-11-11 — Step 527: 0.10.1 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push maar"; "tag en release v0.10.1 maar".
- Produced: the push of `51c661d`; annotated tag `v0.10.1`; `notes/step-527-release-0.10.1-released.md`, `NOTES.md`.
- Measured: CI on `51c661d` and on the tag (8 of 8 each); Packagist (`v0.10.1`, `51c661d`); a fresh `composer require provemark/c2pa-verifier:^0.10` (666 files, equal to `bin/package-check.php`; `VERSION` 0.10.1; `icons/agents-icon.png` `Invalid` with `hashedURI.missing`, `fixture-signed.jpg` `Valid`).
- Decided by Maurice: push, tag; no GitHub release, as before.

## 2026-11-11 — Step 528: the 0.10.1 entry corrected
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "zet de verifier-changelog recht".
- Produced: the 0.10.1 introduction in `CHANGELOG.md` (five files, the validation time, the correction named); a pointer in `notes/step-526-release-0.10.1.md`; `notes/step-528-changelog-0.10.1-corrected.md`, `NOTES.md`.
- Measured: step 526's comparison again at validation time 2026-11-11 (5,718 runs, 0 exceptions, 30 move `Valid` → `Invalid` in five files); at 2026-10-27 all eight `icon-forms/` probes are `Invalid` under both versions.
- Reasoned: the earlier count was right for its validation time and wrong as a description of the release.
- Decided by Maurice: correct the entry.

## 2026-11-12 — Step 529: box hash and `brob` in the corpus, and the slash-less URI probe
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "meet hoe vaak box hash en brob in het corpus voorkomen"; "schrijf een draft spec voor SPEC-042"; "documenteer de meting als NOTES-stap".
- Produced: `specs/SPEC-042-jumbf-uri-without-leading-slash.md` (draft); `notes/step-529-slash-less-uri-probe.md`, `NOTES.md`.
- Measured: a byte search over the 3,087 files under `tests/Fixtures/` for `c2pa.hash.boxes` (one real file, Bing Image Creator; two own variants), `brob` (one own variant) and `self#jumbf=c2pa/` (Bing, `c2pa-rs/prerelease.jpg`); `bin/c2pa-verify` on both files, now and at 2026-07-01, from a scratch copy whose `resolve()` puts a `/` before a path starting with `c2pa/` (Bing: signature found, stops at the box-hash `general.error`; `prerelease.jpg` stays `Invalid`; no verdict moves); `bin/spec-check.php` exit 0.
- Reasoned: from the code, `absoluteUri()`, SPEC-040's outside-manifest check and `redactionsOf()` read the slash-less form differently from `resolve()`; not probed.
- Decided by Maurice: none (the draft's open questions wait for him).

## 2026-11-12 — Step 530: SPEC-042 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "keur SPEC-042 goed met de voorstellen".
- Produced: `specs/SPEC-042-jumbf-uri-without-leading-slash.md` (status approved, the three open questions marked decided, an empty *Amendments* section); `NOTES.md`.
- Measured: `bin/spec-check.php` (exit 0).
- Decided by Maurice: SPEC-042 approved with every proposal: status urls stay absolute; the box-hash spec is to be written and SPEC-042 is built first; slash-less `redacted_assertions` entries stay out of scope until `c2pa-rs` is read.

## 2026-11-12 — Step 531: SPEC-042 built
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "schrijf de failing tests voor SPEC-042"; "akkoord met amendement 4, implementeer SPEC-042"; SPEC-007 amendment 12 agreed when the conflict came up.
- Produced: `src/Manifest/Manifest.php` (`normalized()`, used by `resolve()`, `absoluteUri()` and SPEC-040's check); `bin/make-spec042-variants.php`; `tests/Fixtures/slashless/`, `tests/Fixtures/c2patool/slashless/`; `tests/Unit/Manifest/SlashlessUriTest.php`; `tests/Unit/Container/FirstPieceSequenceTest.php` (SPEC-041 amendment 4); `tests/Unit/Manifest/ManifestStoreTest.php` (SPEC-007 amendment 12); specs SPEC-042 (implemented, Traceability), SPEC-041, SPEC-007; `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, ADR-0005; `notes/step-531-spec-042-built.md`, `NOTES.md`.
- Measured: both `c2patool` versions (0.28.6, 0.27.22) on the four variants; the SPEC-042 tests red before `src/` changed (6 red, the AC7 guard green), then green; four mutations, each red; the corpus before (`ba95785`, copied `vendor/`) and after: 6,468 runs a side at 2026-11-13T00:00:00Z, 30 differ in five files, only `slashless/all-slashless.png` changes verdict (`Invalid` → `Valid`, as its control); `pest --parallel` 1,726 passed, 1 skipped; phpstan, pint, spec-check, api-check, deptrac clean.
- Reasoned: OpenSSL 4.0.3 no longer adds key identifiers to a leaf, which `c2pa-rs` refuses ("certificate params incorrect"); the other variant scripts would meet it when rerun. URI sites outside SPEC-042's three are unchanged (step note).
- Decided by Maurice: SPEC-041 amendment 4; SPEC-007 amendment 12; implement SPEC-042.

## 2026-11-13 — Step 532: SPEC-090 drafted and approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "schrijf een draft spec voor de box hash"; "ga verder met de box-hash-spec"; "ga verder met de code".
- Produced: `specs/SPEC-090-jpeg-box-hash.md` (approved, five open questions marked decided); `notes/step-532-spec-090-box-hash.md`, `NOTES.md`.
- Measured: the Bing file's `c2pa.hash.boxes` (twelve one-name maps, sha256, no exclusions) and its JPEG segments; all eleven hashed boxes recomputed from a scratch script and matching; `bin/spec-check.php` exit 0.
- Reasoned: from C2PA 2.4 and 2.5 text, `c2pa-rs` `box_hash.rs`, `jpeg_io.rs`, `store.rs`, `labels.rs` at `58b9a092`, and upstream #2949's description (its code not read).
- Decided by Maurice: SPEC-090 approved with every proposal.

## 2026-11-13 — Step 533: SPEC-090 built
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ga verder met de code"; SPEC-090 amendment 1, SPEC-041 amendment 5 and SPEC-042 amendment 1 agreed when the conflicts came up.
- Produced: `src/Hash/JpegBoxMap.php`, `src/Hash/AssetBox.php`, `src/Hash/BoxHashCheck.php`; `src/Report/StatusCode.php` (five cases), `src/Verifier/Verifier.php` (routing, `boxHash`), `src/Hash/DataHashCheck.php` (refusal text); `bin/make-spec090-variants.php`; `tests/Fixtures/box-hash/`, `tests/Fixtures/c2patool/box-hash/`; `tests/Unit/Hash/BoxHashCheckTest.php`; drift alarms in `ApiSurfaceTest`, `CertificateProfileCheckTest`, `DataHashCheckTest`, `HashedUriCheckTest`; `FirstPieceSequenceTest`, `SlashlessUriTest`; `tests/Fixtures/api/public-surface.txt`; specs SPEC-090 (implemented, amendment 1, Traceability), SPEC-041, SPEC-042; `docs/conformance.md`, `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, ADR-0005; `notes/step-533-spec-090-built.md`, `NOTES.md`.
- Measured: both `c2patool` versions on 19 variants; the SPEC-090 tests red before `src/` changed (18 red, two guards green), then 20/20; ten mutations, each red; the corpus before (`e4c2f3f`, copied `vendor/`) and after: 6,582 runs a side at 2026-11-14T00:00:00Z, 126 differ in 21 files, four own variants `Invalid` → `Valid`; the 2.4 CDDL status codes against the enum (39 not held); `composer check` exit 0; `pest --parallel` 1,746 passed, 1 skipped.
- Reasoned: restart markers as boxes of their own follows §18.7.3.1's example, not `c2pa-rs`'s `in_entropy`; not measured, no file carries one.
- Decided by Maurice: SPEC-090 amendment 1 (a non-`JP` APP11 for AC12; the extractor stays strict); SPEC-041 amendment 5; SPEC-042 amendment 1.

## 2026-11-13 — Step 534: prepare 0.11.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid release 0.11.0 van de verifier voor".
- Produced: `CHANGELOG.md` (0.11.0 entry), `src/Verifier/Verifier.php` (`VERSION`), `README.md`; `notes/step-534-prepare-0.11.0.md`, `NOTES.md`.
- Measured: CI on `b895950` (success); the corpus against `v0.10.1` (6,582 runs a side at 2026-11-14T00:00:00Z, 0 exceptions, five probes `Invalid` → `Valid`, 150 runs differ in 25 files); `composer check` exit 0; `bin/package-check.php`.
- Reasoned: `SECURITY.md` unchanged, since neither spec fixes a wrong verdict.
- Decided by Maurice: a minor (SPEC-090 open question 3); commit, push, tag and Packagist wait for his word.

## 2026-11-13 — Steps 536–538: SPEC-075 amendment 4, prepare 0.11.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "schrijf een amendement op SPEC-075 voor de geweigerde stores"; "goedgekeurd, open vragen zoals voorgesteld"; "bereid verifier 0.11.1 voor".
- Produced: SPEC-075 amendment 4 (AC12, AC1/AC8 narrowed, Traceability); `src/Verifier/CrJsonDocument.php` (`of()`); `tests/Unit/Verifier/CrJsonDocumentTest.php` (AC12, AC8 datasets); `docs/conformance-harness.md`; `CHANGELOG.md` (0.11.1), `src/Verifier/Verifier.php` (`VERSION`), `README.md`; `notes/step-538-prepare-0.11.1.md`, `NOTES.md`.
- Measured: the conformance tool's reader and crJSON's schema root (read); AC12 red then green; two mutations red; crJSON over 930 media fixtures before and after (163 gain the field, 767 identical); against `v0.11.0` over 1,227 files in two trust configurations (reports identical, 460 crJSON documents gain only the field); `composer check` exit 0; `bin/package-check.php`; CI on `7aeada1` green.
- Reasoned: a patch, since no verdict, report field or contract symbol moves; `SECURITY.md` unchanged.
- Decided by Maurice: the amendment and its three open questions as proposed; commit, push, tag and Packagist wait for his word.

## 2026-11-13 — Steps 542–543: SPEC-073 amendment 3
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ik zou de verifier dan eerst afmaken"; "goedgekeurd, open vragen zoals voorgesteld".
- Produced: SPEC-073 amendment 3 (AC5 extended to the API, Traceability); `src/Verifier/Verifier.php` (`verify()`); `tests/Unit/Verifier/ValidationTimeTest.php` (four tests, nine cases); `docs/conformance-harness.md`; `CHANGELOG.md` (*Unreleased*); `NOTES.md`.
- Measured: crJSON's schema requires `validationTime` as a `date-time` (read); the tests red first (7 of 9), then green; four mutations red; `composer check` exit 0 (1,757 passed, 1 skipped, 217 symbols); spec-check OK.
- Reasoned: one check in `Verifier::verify()` covers `FragmentedVerifier::verify()`, which reads nothing before it delegates.
- Decided by Maurice: the amendment and its three open questions as proposed (refuse; `\InvalidArgumentException`; 0.11.2); commit and release wait for his word.

## 2026-11-13 — Step 544: prepare 0.11.2
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid verifier 0.11.2 voor".
- Produced: `CHANGELOG.md` (0.11.2 entry), `src/Verifier/Verifier.php` (`VERSION`), `README.md`; `notes/step-544-prepare-0.11.2.md`, `NOTES.md`.
- Measured: CI on `84c52a7` (success, 8/8); against `v0.11.1` over 1,227 files in two trust configurations (reports and exit status identical, crJSON differs only in `jsonGenerator.version`), after a first run that lost the settings file to a relative path; `composer check` exit 0; `bin/package-check.php`.
- Reasoned: a patch, since no verdict, report field or contract symbol moves; `SECURITY.md` unchanged.
- Decided by Maurice: 0.11.2 (SPEC-073 amendment 3, open question 3); commit, push, tag and Packagist wait for his word.

## 2026-11-13 — Step 545: 0.11.2 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "tag en release v0.11.2 maar"; "leg de 0.11.2-release vast".
- Produced: tag `v0.11.2`, GitHub release `v0.11.2`; `notes/step-545-release-0.11.2-released.md`, `NOTES.md`.
- Measured: CI on the tag (8/8); Packagist `v0.11.2` from `c074b44`; a fresh `^0.11` install (684 files, `VERSION` 0.11.2, the refusal and the 9999 edge).
- Reasoned: no advisory, since no verdict moves; nothing downstream has to change.
- Decided by Maurice: the tag and the release.

## 2026-11-14 — Step 546: SPEC-091, ingredient-assertion failures on the holder in crJSON
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "schrijf de verifier-spec voor de crJSON-schrijver"; "goedgekeurd, open vragen zoals voorgesteld".
- Produced: `specs/SPEC-091-crjson-ingredient-reference-failures.md`; `src/Verifier/CrJsonDocument.php`; `tests/Unit/Verifier/CrJsonIngredientReferenceTest.php`; `tests/Unit/Verifier/CrJsonDocumentTest.php` (SPEC-075 AC5, superseded in part); `docs/comparison.md`, `docs/conformance-harness.md`, `CHANGELOG.md`; `notes/step-546-crjson-ingredient-reference-failures.md`, `NOTES.md`.
- Measured: which delta codes `c2patool` repeats under `activeManifest` (60 delta failures); the rubric lists; first-manifest codes against the 59 crJSON answers (46, then 48); the corpus before and after (953 files, 13 documents, exit and stderr identical); 9 of 15 tests red first; 6 mutations red; the integrity rubric by hand on five files; `composer check` exit 0 (1,772 passed, 1 skipped; 217 symbols).
- Reasoned: that a trusted asset with such a fault passed every rubric trait before; that the two codes are about the holder's own assertion and the others about the ingredient's manifest.
- Decided by Maurice: SPEC-091 approved, open questions as proposed (both codes; the holder, whichever manifest; release as 0.11.3).

## 2026-11-14 — Step 546 (continued): CI red on a test helper
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "commit en push maar".
- Produced: commit `56659da` (SPEC-091), pushed; then `tests/Shared.php` and `tests/Unit/Verifier/CrJsonDocumentTest.php` (helper moved), `notes/step-546-crjson-ingredient-reference-failures.md`.
- Measured: CI run 43597872418 red on PHP 8.3/8.4/8.5 (3 errors, undefined `spec075Groups()` under parallel runs); reproduced by running the file alone; after the move each file alone green, `composer check` and `composer test:parallel` exit 0.
- Reasoned: a helper shared between test files must live in `tests/Shared.php`.
- Decided by Maurice: the fix commit and push ("ja, commit en push maar").

## 2026-11-14 — Step 547: prepare 0.11.3
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid verifier 0.11.3 maar voor".
- Produced: `CHANGELOG.md` (0.11.3 entry), `src/Verifier/Verifier.php` (`VERSION`), `README.md`; `notes/step-547-prepare-0.11.3.md`, `NOTES.md`.
- Measured: against `v0.11.2` over 1,221 files in three trust configurations (reports and exit status identical; 1,208 crJSON documents per configuration differ only in `jsonGenerator.version`, 13 also gain only SPEC-091's entries, each re-checked per configuration); `composer check` and `composer test:parallel` exit 0; package 687 files; CI on `c2fde5e` green.
- Reasoned: a patch, since no verdict, report field or contract symbol moves; `SECURITY.md` unchanged.
- Decided by Maurice: 0.11.3 (SPEC-091 open question 3); commit, push, tag and Packagist wait for his word.

## 2026-11-14 — Step 548: 0.11.3 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "commit en push maar" (step 547); "tag en release v0.11.3 maar"; "leg de 0.11.3-release vast".
- Produced: commit `3ef897d`, tag `v0.11.3`, GitHub release `v0.11.3`; `notes/step-548-release-0.11.3-released.md`, `NOTES.md`.
- Measured: CI on `3ef897d` and on the tag (8/8 each); Packagist `v0.11.3` from `3ef897d`; a fresh `^0.11` install (688 files, `VERSION` 0.11.3, SPEC-091's entry on `E-clm-CAICAI`).
- Reasoned: no advisory, since no verdict moves; nothing downstream has to change.
- Decided by Maurice: the commit, the tag and the release.


## 2026-11-22 — Step 549: the corpus against c2patool 0.29.0, and the C2PA 2.5 table
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Moet voor deze verifier nog iets gedaan worden?"; "er is ook een nieuwe c2pa spec uit. Moet die ook meegenomen worden?"; "ja, werk die stap uit"; "akkoord, samen".
- Produced: `notes/step-549-c2patool-0.29.0.md`, `NOTES.md`, `docs/milestones.md` (2.5 table: a §13.2/§13.5 row and step 549).
- Measured: `c2patool` 0.28.6 and 0.29.0 on the 930 media fixtures, without and with `tests/Fixtures/trust/full.settings.json` (3,720 runs); `bin/c2pa-verify` on the 20 files that moved; the `chain-constraints/` and `revocation/` probes under their own roots in all three; a missing `--settings` path (exit 0, silent); `c2pa-rs` source at `c2pa-v0.91.11` and `c2pa-v0.92.0` searched and diffed; C2PA 2.5 §13.2, §13.5, H.2 and the time-stamp validation steps read.
- Reasoned: no wrong `Valid` or `Trusted`; the TSA-profile difference (SPEC-017 AC14) is now stricter than both `c2patool` and the 2.5 text, a candidate amendment; the SPEC-047 shapes stay a deliberate difference.
- Decided by Maurice: the step, with the corpus and the 2.5 table together.

## 2026-11-22 — Step 550: SPEC-017 amendment 12, a TSA off the profile is an untrusted time-stamp
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push maar, en werk het TSA-amendement uit"; "akkoord, volgen; geen credentialInvalid; patch 0.11.4"; "akkoord amendement 5".
- Produced: `src/Timestamp/TimestampCheck.php`; SPEC-017 amendment 12 (AC14 rewritten, AC15); SPEC-062 amendment 5; `tests/Unit/Timestamp/TsaProfileTest.php`, `TsaMatrixTest.php`; two variants in `bin/make-tsa-matrix.php` and their probes; 0.28.6/0.29.0 answer files; `tests/Fixtures/timestamp/tsa-profile/README.md`; `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, `CHANGELOG.md` (Unreleased); `notes/step-550-tsa-profile-untrusted.md`, `NOTES.md`. Step 549 pushed first (`44ce16e`).
- Measured: the probes under 0.28.6, 0.29.0 and this verifier; 6 tests red, then green; a mutation trusting the TSA (AC14, AC15 red); corpus before/after at 2026-11-22T12:00:00Z in three configurations (1,991 runs a side, 39 differ: the eleven probes and the two new ones); `composer check` and `composer test:parallel` exit 0 (1,775 passed, 1 skipped, 217 symbols).
- Reasoned: C2PA 2.4 §15.8.2 makes an invalid TSA certificate an untrusted time-stamp; the lenient direction is guarded by AC15.
- Decided by Maurice: follow `c2patool` 0.29.0 and the specification; no `timeStamp.credentialInvalid`; release as patch 0.11.4; SPEC-062 amendment 5.

## 2026-11-22 — Step 551: prepare 0.11.4
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord amendement 5, push maar en bereid 0.11.4 voor".
- Produced: SPEC-062 amendment 5 marked approved in step 550's commit before the push (`0d236dc`); `CHANGELOG.md` (0.11.4 entry), `src/Verifier/Verifier.php` (`VERSION`), `README.md`; `notes/step-551-prepare-0.11.4.md`, `NOTES.md`.
- Measured: CI on `0d236dc` (8/8); against `v0.11.3` over 1,229 files in four trust configurations, report and crJSON (13 probes differ, the same as step 550; the rest only in `jsonGenerator.version` or not at all; no exit 2); `composer check` and `composer test:parallel` exit 0 (1,775 passed, 217 symbols); package 691 files.
- Reasoned: a patch, since no report field or contract symbol moves; `SECURITY.md` unchanged, the lenient direction being guarded by SPEC-017 AC15.
- Decided by Maurice: SPEC-062 amendment 5; the push of step 550; preparing 0.11.4. Commit, tag and Packagist wait for his word.

## 2026-11-22 — Step 552: 0.11.4 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "commit en push maar" (step 551); "moet er niet nog meer in deze release?"; "tag en release v0.11.4 maar".
- Produced: commit `70d683e`, tag `v0.11.4`, GitHub release `v0.11.4`; `notes/step-552-release-0.11.4-released.md`, `NOTES.md`.
- Measured: CI on `70d683e` and on the tag (8/8 each); Packagist `v0.11.4` from `70d683e`; a fresh `^0.11` install (692 files, `VERSION` 0.11.4, two probes spot-checked).
- Reasoned: nothing else from the 0.29 round had to go in, since none of it corrects a wrong `Valid` or `Trusted`; no advisory.
- Decided by Maurice: release now, without the status-code moves; the commit, the tag and the release.

## 2026-11-22 — Step 553: `docs/comparison.md` against `c2patool` 0.29.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de comparison.md-rijen uit"; "ja".
- Produced: `docs/comparison.md` (a 0.29.0 paragraph; EKU, unprotected `x5chain`, label-33-in-both and SPEC-066 rows); `tests/Fixtures/revocation/README.md` (0.29.0 column); 0.29.0 answer files for ten revocation probes and six `x5chain` probes; `notes/step-553-comparison-0.29.0.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on the ten revocation probes, the five `chain-constraints/x5chain-*` probes and `manifest-probes/x5chain-unprotected-too`, each under its own root; `conformance-test/signed.*` under the test root in 0.29.0 and here; `composer check` exit 0.
- Reasoned: C2PA 2.5 §13.2/§13.5 (read in step 549) support the protected-header rule without requiring a refusal; why 0.29.0 keeps `cs-revoked` and `cs-two` `Trusted` was not traced.
- Decided by Maurice: the step and its scope.

## 2026-11-22 — Step 554: the drift alarms compare with `c2patool` 0.29.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de drift-alarmen uit"; "ja akkoord".
- Produced: 116 `c2patool` 0.29.0 answers under `tests/Fixtures/c2patool/0.29.0/`; `DRIFT_ORACLE` in `tests/Pest.php`; `tests/Unit/Verifier/VerifierTest.php` (`spec013DriftOracle()`, AC10–AC13, two assertions), `MatrixTest.php`, `tests/Unit/Trust/ChainCheckTest.php`; SPEC-013 amendment 25, SPEC-014 amendment 10; `docs/comparison.md`; four fixture READMEs; `notes/step-554-drift-alarms-0.29.0.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on the 116 files against the 0.27.22 answers (111 equal, 4 state moves to `Invalid`, 1 code move); the new assertions red before and green after the switch; each of the six alarms red on a hand-changed answer; `composer check` and `composer test:parallel` exit 0.
- Reasoned: no file is more lenient in 0.29.0, so no exception changes; the remote-manifest answer depends on a server `c2patool` fetches from.
- Decided by Maurice: move the alarms (2026-11-10) and this step's scope.

## 2026-11-22 — Step 555: `claimSignature.insideValidity` not beside an expired signer
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de statuscode-verschuivingen uit"; "ja akkoord".
- Produced: SPEC-039 amendment 3 (AC2, AC4 rewritten, AC7 new); `ClaimSignatureCheck::withinValidity()` and its calls in `Verifier` and `IngredientManifestCheck`; `tests/Unit/Cose/InsideValidityTest.php`; three `c2patool` 0.29.0 answer files; `docs/comparison.md`; `CHANGELOG.md` (*Unreleased*); `notes/step-555-inside-validity-beside-expired.md`, `NOTES.md`.
- Measured: this verifier against step 549's 0.29.0 answers (1,860 runs) to list the code moves; `c2patool` 0.29.0 on `profile/expired.png` and `expired-signer-trusted-tsa`; tests red before (AC2, AC4) and green after; a mutation per call; corpus before/after with a copied `vendor/` (1,991 runs a side, 68 differ by the one code); `composer check` and `composer test:parallel` exit 0.
- Reasoned: the rule read in `c2pa` 0.92.0 `claim/claim_verify.rs`; the 22 runs further from 0.29.0 follow from the named TSA-trust difference.
- Decided by Maurice: follow the move (SPEC-039 amendment 3); the moves one at a time.

## 2026-11-23 — Step 556: `claimSignature.validated` not on a refused credential
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de volgende verschuiving uit"; "ja akkoord, volg c2pa-rs".
- Produced: SPEC-010 amendment 7 (AC11–AC15); SPEC-039 amendment 4 (AC4); `ClaimSignatureCheck::withRefusals()` and its calls in `Verifier` and `IngredientManifestCheck`; `tests/Unit/Report/ValidatedRefusalTest.php`, `tests/Unit/Cose/InsideValidityTest.php`; two `c2patool` 0.29.0 answer files and the profile README; `docs/comparison.md`; `CHANGELOG.md`; `notes/step-556-validated-on-refused-credential.md`, `NOTES.md`.
- Measured: 0.29.0's answers (step 549) for which refusals stand beside the code; `c2patool` 0.29.0 on `profile/eku-any.png` with and without its root; tests red before, green after; three mutations; corpus before/after with a copied `vendor/` (166 of 1,991 runs differ by the one code); `composer check` and `composer test:parallel` exit 0.
- Reasoned: the rule read in `c2pa` 0.92.0 `claim/claim_verify.rs`; the 50 runs further from 0.29.0 follow from refusals already named.
- Decided by Maurice: follow the move, and `c2pa`'s reading that `untrusted` is no refusal.

## 2026-11-23 — Step 557: `signingCredential.trusted` not on a refused credential
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de volgende verschuiving uit"; "ja akkoord"; on the evidence: "Bewijs volgt rapport".
- Produced: SPEC-014 amendment 11 (AC15–AC19), SPEC-015 amendment 12, SPEC-031 amendment 6; `ChainCheck::withoutRefused()`, `trustedIn()` and their calls in `Verifier` and `IngredientManifestCheck`; `tests/Unit/Trust/TrustedRefusalTest.php`, `CertificateProfileCheckTest.php`, `TrustAnchorsTest.php`; three `c2patool` 0.29.0 answer files and two README notes; `docs/comparison.md`; `CHANGELOG.md`; `notes/step-557-trusted-on-refused-credential.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on the 127 probes with their own settings and on `child-staple-revoked`; tests red before, green after; three mutations; corpus before/after with a copied `vendor/` (34 of 1,991 runs differ by the one code); `composer check` and `composer test:parallel` exit 0.
- Reasoned: the rule read in `c2pa` 0.92.0 `crypto/cose/verifier.rs` and `claim/claim_verify.rs`.
- Decided by Maurice: follow the move; the evidence follows the report.

## 2026-11-23 — Step 558: an expired leaf makes the chain untrusted
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de volgende verschuiving uit"; "ja akkoord".
- Produced: SPEC-014 amendment 12 (AC20–AC23), SPEC-061 amendment 7, SPEC-062 amendment 6, SPEC-015 amendment 12 extended; `ChainCheck::withoutRefused()` replaces trusted by untrusted beside a profile expiry; `TrustedRefusalTest.php`, `TrustMatrixTest.php`, `TsaMatrixTest.php`, `CertificateProfileCheckTest.php`; two `c2patool` 0.29.0 answer files and two README updates; `docs/comparison.md`; `CHANGELOG.md`; `notes/step-558-expired-leaf-untrusted.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on `profile/expired.png` under its root and with `verify_trust` off; 0.29.0's answers under the probes' own settings (step 557); tests red before, green after; a mutation; corpus before/after with a copied `vendor/` (14 of 1,991 runs gain the code); `composer check` and `composer test:parallel` exit 0.
- Reasoned: the rule read in `c2pa` 0.92.0 `crypto/cose/certificate_trust/rust_native.rs`; the recorded 0.27.22 and 0.28.1 answers date the move.
- Decided by Maurice: follow the move.

## 2026-11-23 — Step 559: three untrusted codes from one backend (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "werk de volgende verschuiving uit"; "ja akkoord" (on the proposal not to follow).
- Produced: SPEC-061 amendment 8; a comment in `tests/Unit/Trust/TrustMatrixTest.php`; `tests/Fixtures/profile-ed25519/README.md`; `docs/comparison.md`; `notes/step-559-openssl-only-untrusted.md`, `NOTES.md`.
- Measured: 0.29.0's codes under the probes' own settings against this verifier's (step 557 and 558 runs); `composer check` exit 0.
- Reasoned: `c2pa` 0.92.0 `crypto/cose/verifier.rs`, `certificate_trust/openssl.rs` (`X509_STRICT`) and `rust_native.rs` read; the binary carries OpenSSL (its strings); the chain-matrix README's OpenSSL column shows the same refusals.
- Decided by Maurice: do not follow these codes; name them.

## 2026-11-23 — Step 560: how far the label 33 swap reaches (measurement, docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat is dat label 33?"; "waar moet ik het prive melden?"; "ga goed na of het label 33 probleem er echt is"; "ja, leg de meting vast als stap".
- Produced: `notes/step-560-label-33-swap-measured.md`, `NOTES.md`, the `x5chain` row of `docs/comparison.md`.
- Measured: `c2patool` 0.29.0 and `bin/c2pa-verify` on three scratch probes (a chain added to the unprotected header of `chain-constraints/plain.png`, signature untouched) and on the existing probes, with `chain-constraints/root.settings.json`; a byte scan of the 932 corpus files for where each COSE_Sign1 keeps its chain.
- Reasoned: that a real CA's proof-of-possession limits a swap to the key holder's own certificates; the upstream security policy (`contentauth/c2pa-rs` SECURITY.md) read for where to report.
- Decided by Maurice: record the measurement as a step. An earlier suggestion in the session to report it privately as a vulnerability was withdrawn after this measurement.

## 2026-11-23 — Step 561: prepare 0.11.5
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "bereid patch 0.11.5 voor"; "commit en push maar".
- Produced: `CHANGELOG.md` (0.11.5), `src/Verifier/Verifier.php` (`VERSION`), `README.md`, `notes/step-561-prepare-0.11.5.md`, `NOTES.md`.
- Measured: `bin/c2pa-verify` of `v0.11.4` (a worktree with a copied `vendor/`) and of this tree over 1,230 fixtures in four configurations, report and crJSON (3,817 runs a side); `composer check`, `composer test:parallel`, `bin/package-check.php`.
- Reasoned: that the release is a patch (no contract symbol, no verdict), and that `SECURITY.md` needs no change (nothing more lenient).
- Decided by Maurice: a patch release 0.11.5 with steps 555–558; tag, release and Packagist each on his word.

## 2026-11-23 — Step 562: 0.11.5 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "tag en release 0.11.5 als de CI groen is".
- Produced: tag `v0.11.5` on `193a046`, the GitHub release, `notes/step-562-release-0.11.5-released.md`, `NOTES.md`.
- Measured: CI on the commit and the tag; the Packagist metadata; a fresh `composer require` with three probes checked.
- Reasoned: no advisory, since no verdict changes.
- Decided by Maurice: release 0.11.5 once CI was green.

## 2026-11-23 — Step 563: corrections to steps 559 and 560 (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push maar en werk de correctiestap uit"; "ja akkoord".
- Produced: `notes/step-563-corrections-559-560.md`; corrections in the notes of 559 and 560, `NOTES.md`, `docs/comparison.md`, SPEC-061 (amendment 9) and `tests/Fixtures/profile-ed25519/README.md`.
- Measured: the COSE headers of the active manifest in the 932 corpus files, read with the verifier's own parser; `openssl verify -partial_chain` (4.1.0) with and without `-x509_strict` on three probes and two controls.
- Reasoned: `c2pa`'s native chain check, read in the 0.92.0 source and not run. The OpenSSL version inside the `c2patool` binary is unknown.
- Decided by Maurice: correct the published texts. The overclaims (a byte scan's files called real writers' files, and one refusal's cause given without a measurement) were the model's own, found by it after they were pushed.

## 2026-11-29 — Step 564: five c2pa-rs fixes after 0.92.0 read (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is deze verifier nog up to date?"; "lees de vijf fixes maar door"; "ja, leg het vast als step 564".
- Produced: `notes/step-564-c2pa-rs-0.92.3-fixes-read.md`, `NOTES.md`, `docs/milestones.md` (a §13.4.3 row and the step row).
- Measured: `git tag`, `gh release list` for `contentauth/c2pa-rs` and `contentauth/c2patool` (latest stable `c2patool` still 0.29.0; `c2pa` 0.92.1–0.92.3 since), `gh api .../compare/c2pa-v0.92.0...c2pa-v0.92.3`.
- Reasoned: the diffs of pull requests 2922, 3088, 3091, 3121 and 3146, read against `JpegManifestStoreExtractor`, `DataHashCheck`, `TrustAnchorSet`, `ChainCheck` and `BmffHashCheck`; no corpus run, since no `c2patool` carries the fixes.
- Decided by Maurice: record the reading as step 564. That fix 4 waits for a `c2patool` carrying it is the model's proposal, recorded with the step.

## 2026-12-04 — Step 565: c2pa 0.92.4 and 0.92.5 read (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Moet deze verifier niet weer eens een update? Zijn er geen wijzigingen in c2pa en moet er iets gedaan worden met post-quantum encryptie?"; then "akkoord, doe 1 en 2".
- Produced: `notes/step-565-c2pa-rs-0.92.5-read.md`, `NOTES.md`, `docs/milestones.md` (step row).
- Measured: `git tag`; `gh release list` for `contentauth/c2pa-rs` and `contentauth/c2patool` (latest stable `c2patool` still 0.29.0; `c2pa` 0.92.4 and 0.92.5 since step 564); `gh release view` on both; `gh api .../pulls/3158`.
- Reasoned: the changes judged from their titles against `src/Container/` (no ZIP or Office container) and `SignatureVerifier::ed25519()` (no Rust code); no corpus run.
- Decided by Maurice: no update or release now; record the reading as a step (option 1 of the model's proposal).

## 2026-12-04 — Step 566: ML-DSA feasibility in PHP (measurement, docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe 1 en 2" (option 2: measure whether PHP's OpenSSL can verify ML-DSA, without building anything).
- Produced: `notes/step-566-ml-dsa-feasibility.md`, `NOTES.md`, `docs/milestones.md` (the §12.3.1 row and a step row).
- Measured: `gh search issues` and `gh search prs` on `contentauth/c2pa-rs` (no ML-DSA or post-quantum work); throw-away ML-DSA-44/65/87 keys and certificates with the OpenSSL 4.1.0 CLI in a scratch directory; a PHP script on PHP 8.3.36 and 8.5.12 (both OpenSSL 4.0.3) calling `openssl_x509_parse`, `openssl_pkey_get_details`, `openssl_verify` (good, flipped bit, changed message, wrong digest) and `openssl_x509_verify`.
- Reasoned: what the results mean for `SignatureVerifier`, `CertificateProfileCheck` and shared hosts; that OpenSSL 3.5 is the first release with ML-DSA (from its release notes, not measured); PHP 8.4 not measured.
- Decided by Maurice: measure only, no spec and no code (option 2 of the model's proposal).

## 2026-12-04 — Step 567: PHPStan 2.4.0, redundant null checks removed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe stap 567" (after the model reported that CI on step 566 was red through PHPStan 2.4.0).
- Produced: five one-line changes in `src/Container/{Gif,Id3,Jpeg,Png}ManifestStoreExtractor.php` and `src/Hash/BmffHashCheck.php`; `notes/step-567-phpstan-2.4.md`, `NOTES.md`.
- Measured: `gh run view 47365376752 --log-failed` (7 PHPStan messages, PHPStan 2.4.0 installed in CI); the same 7 locally with PHPStan 2.4.0; after the change PHPStan clean, `composer check` and `vendor/bin/pest --parallel` 1,790 passed.
- Reasoned: each removed check tests a variable set in the same branch as the one still checked, so it could never decide; no corpus run.
- Decided by Maurice: remove the checks rather than pin PHPStan (the model's proposal).

## 2026-12-04 — Step 568: SPEC-092 drafted (ML-DSA, opt-in)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Maar waarom moet ik wachten op de andere tools voordat ik ML-DSA implementeer?"; "akkoord, doe de middenweg en wat zijn NIST testvectoren?"
- Produced: `specs/SPEC-092-ml-dsa-opt-in.md` (draft), `notes/step-568-spec-092-draft.md`, `NOTES.md`.
- Measured: NIST ACVP `ML-DSA-sigVer-FIPS204` case counts by interface and context; the Wycheproof ML-DSA verify vectors (SHA-256 recorded) through `openssl_verify(..., 0)` on PHP 8.5.12 and 8.3.36 (OpenSSL 4.0.3); OpenSSL's long names for ML-DSA certificate signatures; the SPKI shape with `openssl asn1parse`.
- Reasoned: C2PA 2.5 and RFC 9964 read through a fetching subagent (C2PA quotes paraphrased, Appendix D not read); that `openssl_verify(..., 0)` is pure ML-DSA with an empty context (consistent with the vectors, source not read).
- Decided by Maurice: the middle way (opt-in, off by default, not measured against `c2patool`). The spec's content is the model's proposal and waits for his approval.

## 2026-12-04 — Step 569: SPEC-092 built (ML-DSA, opt-in)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, goedgekeurd met beide voorstellen"; "ok, maak stap 569 af".
- Produced: `src/Cose/MlDsa.php` (new); changes in `src/Cose/{PublicKey,SignatureVerifier,ClaimSignatureCheck}.php`, `src/Trust/{Certificate,CertificateExtensions,CertificateProfileCheck,ChainCheck}.php`, `src/Verifier/{Verifier,IngredientManifestCheck}.php`; `bin/make-ml-dsa-variants.php`; `tests/Unit/Cose/MlDsaTest.php`; `tests/Fixtures/ml-dsa/` (five probes, settings, README, Wycheproof vectors with their Apache-2.0 licence); `tests/Fixtures/c2patool/ml-dsa/`; SPEC-092 approved, then implemented; `README.md`, `CHANGELOG.md`, `docs/milestones.md`, `NOTES.md`, `notes/step-569-ml-dsa-opt-in-built.md`.
- Measured: the probes made with throw-away keys (OpenSSL 4.1.0 CLI; keys deleted by the script), `c2patool` 0.29.0 on each; the 9 tests red, then green on PHP 8.5.12, and 2 passed with 7 skipped on PHP 8.3.36; 610/610 Wycheproof cases; the corpus before and after with the option off (2,268 runs equal); 11 mutations (8 red, 3 green, named in the note); `composer check` (1,799 passed).
- Reasoned: that the three surviving mutations are covered by OpenSSL's own answer (length, parameters) or not covered at all (ingredients, stated as untested); that ML-DSA time-stamps stay outside, as the spec scopes them.
- Decided by Maurice: approval of SPEC-092 with open questions 1 (one `Verifier` option) and 4 (throw-away fixture script) as proposed.

## 2026-12-04 — Step 570: SPEC-092 on an OpenSSL without ML-DSA (test fix)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe stap 570" (after the model reported CI red on step 569 and proposed the fix).
- Produced: `tests/Unit/Cose/MlDsaTest.php` (AC1), `tests/Fixtures/ml-dsa/README.md`, `README.md`, `CHANGELOG.md`, `notes/step-570-ml-dsa-old-openssl.md`, `NOTES.md`.
- Measured: `gh run view 47371551544 --log-failed`; SPEC-092 tests in `php:8.4-cli` (OpenSSL 3.5.9) and `php:8.4-cli-bookworm` (OpenSSL 3.0.22) under colima, step 569's test file red under 3.0.22; locally on PHP 8.5.12 and 8.3.36.
- Reasoned: that refusing settings with an unreadable anchor is the existing fail-closed behaviour, so the test, not the source, was wrong.
- Decided by Maurice: the fix as proposed.

## 2026-12-04 — Step 571: a data box twin of unknown type (SPEC-067 amendment 2)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je deze verifier nog goed reviewen?" (scope chosen: all of `src/` since 0.10.0); then "ja, push 570 en doe stap 571".
- Produced: `src/Manifest/IconReferenceCheck.php` (`dataBox()`, `labelled()`); `bin/make-databox-variants.php` (new variant); `tests/Fixtures/databox/databox-twin-unknown-uuid.png`; three tests in `tests/Unit/Manifest/DataBoxIconTest.php`; SPEC-067 amendment 2; `CHANGELOG.md`, `notes/step-571-databox-twin-unknown-type.md`, `NOTES.md`.
- Measured: the review by two subagents with fresh context (scope split: hash and report code; signature, trust, time-stamp, verifier and ML-DSA code), each finding reproduced by the agent and again by the model; the twin file under this verifier and `c2patool` 0.29.0 before the fix; the tests red, then green; 4 mutations; the corpus before and after (2,280 runs equal); `composer check` and `pest --parallel`.
- Reasoned: the severity (the hashed box was always the real one; the risk is a renderer taking the first box with the label); that one reviewer note on `signingCredential.trusted` beside a signature-check refusal matches `c2patool` 0.29.0 (checked on `ecdsa-pairing/es256-p384`), so it is no finding.
- Decided by Maurice: the review's scope; the fix as proposed.

## 2026-12-05 — Step 572: a CI job where ML-DSA runs
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat zou er nog meer in 0.12 kunnen?", then "akkoord, doe 1 t/m 4" (1: a CI job with OpenSSL 3.5 or later).
- Produced: `.github/workflows/ci.yml` (job `ml-dsa`, `all green` needs it), `notes/step-572-ml-dsa-ci-job.md`, `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-092 --fail-on-skipped` in `php:8.4-cli-trixie` (OpenSSL 3.5.9: 9 passed, exit 0) and `php:8.4-cli-bookworm` (OpenSSL 3.0.22: 7 skipped, exit 1), under colima; the workflow parsed with Ruby's YAML.
- Decided by Maurice: the four items for 0.12.0, this the first.

## 2026-12-05 — Step 573: an ingredient signed with ML-DSA (SPEC-092 amendment 1)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe 1 t/m 4" (3: a test for ML-DSA in ingredients).
- Produced: `bin/make-ml-dsa-ingredient-variant.php`; `tests/Fixtures/ml-dsa/mldsa44-ingredient.jpg` and `.settings.json`; `tests/Fixtures/c2patool/ml-dsa/mldsa44-ingredient--0.29.0.json`; two tests in `tests/Unit/Cose/MlDsaTest.php`; SPEC-092 amendment 1; `tests/Fixtures/ml-dsa/README.md`, `notes/step-573-ml-dsa-ingredient.md`, `NOTES.md`.
- Measured: the fixture under this verifier (option off and on) and `c2patool` 0.29.0; 4 mutations of the wiring (a first fixture left one green, so the ingredient moved under an ML-DSA root); SPEC-092 on PHP 8.5, 8.3 and in `php:8.4-cli-trixie` and `php:8.4-cli-bookworm`; `composer check` and `pest --parallel`.
- Decided by Maurice: the four items for 0.12.0, this the third.

## 2026-12-05 — Step 574: FragmentedVerifier takes the ML-DSA option (SPEC-092 amendment 2)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe 1 t/m 4" (2: `FragmentedVerifier` gets the ML-DSA option).
- Produced: `src/Verifier/FragmentedVerifier.php` (constructor); `bin/make-ml-dsa-fragmented-variant.php`; `tests/Fixtures/ml-dsa/mldsa44-fragmented-init.mp4` and `.settings.json`; two tests in `tests/Unit/Cose/MlDsaTest.php`; `tests/Fixtures/api/public-surface.txt` and `tests/Unit/ApiSurfaceTest.php` (218); SPEC-092 amendment 2; `README.md`, `CHANGELOG.md`, `notes/step-574-fragmented-ml-dsa.md`, `NOTES.md`.
- Measured: the tests red first (unknown named parameter; the API surface test on the new symbol); the stream under `c2patool` 0.29.0 (`fragment` mode) and this verifier both ways; SPEC-092 on PHP 8.5, 8.3 and in two PHP 8.4 images; `bin/api-check.php`; `composer check` and `pest --parallel`.
- Decided by Maurice: the four items for 0.12.0, this the second.

## 2026-12-05 — Step 575: `--ml-dsa`, the explanation, and PHP 8.4 (SPEC-092 amendment 3)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, doe 1 t/m 4" (4: close SPEC-092's open questions 2, 3 and 5 as proposed).
- Produced: `src/Cli/Command.php` (`--ml-dsa`, two optional constructor parameters), `bin/c2pa-verify`, `src/Cose/ClaimSignatureCheck.php` (`mlDsaNote()`); tests in `tests/Unit/Cli/CommandTest.php` and `tests/Unit/Cose/MlDsaTest.php`; SPEC-092 amendment 3 and status lines; `README.md`, `CHANGELOG.md`, `docs/comparison.md`, `notes/step-575-ml-dsa-cli-and-explanation.md`, `NOTES.md`.
- Measured: six tests red, then green; the executable with `--ml-dsa` on `mldsa65.png`; `composer check` and `pest --parallel`.
- Reasoned: no corpus run, because the default path is unchanged (see the note).
- Decided by Maurice: the four items for 0.12.0, this the fourth; the proposals of questions 2 and 3 as written in SPEC-092.

## 2026-12-05 — Step 576: prepare 0.12.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, bereid 0.12.0 voor".
- Produced: `src/Verifier/Verifier.php` (`VERSION`), `CHANGELOG.md` (0.12.0 entry), `README.md`, `SECURITY.md` (the 2026-12-04 review), `notes/step-576-prepare-0.12.0.md`, `NOTES.md`.
- Measured: the corpus against a `v0.11.5` worktree with its own `vendor/`, through the command in process, four trust configurations, report and crJSON (7,702 runs a side); `bin/package-check.php`; `composer check` and `pest --parallel`.
- Reasoned: that the review's finding is not counted in SECURITY.md (this verifier's own rule, stricter than `c2patool`; no unhashed byte).
- Decided by Maurice: to prepare 0.12.0; tag and release wait for his word.

## 2026-12-05 — Step 577: 0.12.0 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en tag v0.12.0", "ja, maak de GitHub-release ook", "ja, maak stap 577 de released-note"; and whether the library and the Drupal module should move to 0.12 now.
- Produced: tag `v0.12.0` and its GitHub release; `notes/step-577-release-0.12.0-released.md`, `NOTES.md`.
- Measured: CI on the commit and on the tag; Packagist's metadata; a fresh `composer require 'provemark/c2pa-verifier:^0.12'` with four behaviour checks; the downstream constraints (`^0.11` in the library, the Drupal module and the WordPress plugin) and a search of their source for rendered manifest icons (none).
- Decided by Maurice: the tag and the release. Downstream: the model advised staying on `^0.11` for now; Maurice took no decision on it.

## 2026-12-05 — Step 578: gap #8 read against C2PA 2.5 (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "voldoet deze verifier helemaal aan de nieuwste spec?", "wat kost het om de twee gaten te dichten?", "akkoord, begin met #8", then "akkoord, doe a" (record the reading instead of building the check alone).
- Produced: `docs/conformance.md` (the `PRED-CRYP-024` row and the laxer-gaps list), `notes/step-578-session-keys-read-2.5.md`, `NOTES.md`.
- Measured: the C2PA 2.5 HTML specification, read by a subagent (sections 12.3.2, 14.10.4.2.6 as a summary, 15.4, 15.5.5, 15.8.3, 16.7.3; Appendix D and Annex G not reachable); `c2pa-rs` 0.92.1's source for `session_keys`, `signerBinding`, `livevideo` (none) and `c2pa.hash.multi-asset` (a label only).
- Reasoned: that a check of `signerBinding` alone has no purpose outside live media; the first estimate (one session) did not read `docs/reading-c2pa-2.4.md`, which had set the rule aside already.
- Decided by Maurice: option a, record the reading; #8 is not built on its own.

## 2026-12-05 — Step 579: reading C2PA 2.5, the rows that carry over
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "dus de verifier is zover mogelijk nu met 2.5?", then "akkoord, begin met de lezing van 2.5" and "akkoord, begin met stap 579" (a whole reading of 2.5 in six steps, as a difference on the 2.4 reading).
- Produced: `docs/reading-c2pa-2.5.md` (method, chapter map, 147 carried rows), a pointer in `docs/reading-c2pa-2.4.md`, `notes/step-579-reading-2.5-carried.md`, `NOTES.md`.
- Measured: the 2.5 and 2.4 specification pages fetched 2026-12-05 and hashed; scratch Python scripts that split them into sections and compare section text (221 of 609 identical) and normative sentences; the 2.4 reading's rows classified (147 carried, 419 to read); ten carried rows compared by hand with the 2.5 text.
- Reasoned: that identical section text holds the same rule; what the method cannot see.
- Decided by Maurice: the six-step plan, and that the reading is done in this session without parallel agents.

## 2026-12-05 — Step 580: reading C2PA 2.5, §12 and §13
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 580".
- Produced: the §12 and §13 section of `docs/reading-c2pa-2.5.md` (rows and candidates S1, S2), `notes/step-580-reading-2.5-crypto-trust.md`, `NOTES.md`.
- Measured: a per-section diff of the 2.5 and 2.4 pages (scratch script); `c2pa-rs` 0.92.1 searched for ESP identifiers.
- Reasoned: each changed rule against the code (`CoseSign1`, `PublicKey`, `ChainCheck`, SPEC-079, step 560's table).
- Decided by Maurice: none (S1 and S2 are put to him).

## 2026-12-05 — Step 581: reading C2PA 2.5, §14.1 to §14.9
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 581".
- Produced: the §14.1 to §14.9 section of `docs/reading-c2pa-2.5.md` (rows, candidate S4, the revised plan), `notes/step-581-reading-2.5-validation-1.md`, `NOTES.md`.
- Measured: the per-section diff of §14; the 2.4 and 2.5 status-code lists against `StatusCode.php`; `c2pa-rs` 0.92.1's source for the new 2.5 codes and rules.
- Reasoned: each changed rule against the code named in the rows.
- Decided by Maurice: none (the split of §14 into steps 581 and 582 is put to him with this step).

## 2026-12-05 — Step 582: reading C2PA 2.5, §14.10 to §14.12
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 582".
- Produced: the §14.10 to §14.12 section of `docs/reading-c2pa-2.5.md` (rows, candidate S3, the rules waiting for `c2pa-rs`), `notes/step-582-reading-2.5-validation-2.md`, `NOTES.md`.
- Measured: the per-section diff of §14.10 to §14.12; `c2pa-rs` 0.92.1's source for the 2.5 rules of these sections.
- Reasoned: each changed rule against the code named in the rows.
- Decided by Maurice: none.

## 2026-12-05 — Step 583: reading C2PA 2.5, §16
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 583".
- Produced: the §16 section of `docs/reading-c2pa-2.5.md`, a correction to one row of step 582's section, `notes/step-583-reading-2.5-assertions.md`, `NOTES.md`.
- Measured: the per-section diff of 2.5 §16 against 2.4 §18, filtered to validator-relevant lines.
- Reasoned: the changed rules against `IngredientAssertion` and `BmffHashCheck`.
- Decided by Maurice: none.

## 2026-12-05 — Step 584: reading C2PA 2.5, Appendix A and the rest
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 584".
- Produced: the step-584 section of `docs/reading-c2pa-2.5.md` and its tally, a fix to a broken table there, `notes/step-584-reading-2.5-embedding-and-rest.md`, `NOTES.md`.
- Measured: the per-section diffs of 2.5 chapters 5 to 11, Appendix A, Appendices E and H against 2.4; the status-of-constructs table of both pages compared column by column.
- Reasoned: the changed rules against `UpdateManifestCheck`, `JumbfParser`, `PlainTextManifestStoreExtractor`, `JpegManifestStoreExtractor`, `HashedUriCheck`.
- Decided by Maurice: none.

## 2026-12-05 — Step 585: reading C2PA 2.5, closing
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en doe stap 585".
- Produced: the closing section of `docs/reading-c2pa-2.5.md` (dropped rules, tally, decisions S1–S4), five rows and a step row in `docs/milestones.md`, `notes/step-585-reading-2.5-close.md`, `NOTES.md`.
- Measured: nearest-sentence matching of the 80 dropped 2.4 sentences against 2.5; the verdict column of the reading's tables, counted.
- Reasoned: each dropped sentence against the verifier's behaviour as read in steps 580–584.
- Decided by Maurice: none (S1–S4 are open).

## 2026-12-05 — Step 586: S3 and S4 measured, the four decisions
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en laat S3 en S4 eerst meten"; then "akkoord, doe stap 586 en volg je advies".
- Produced: *The four decisions* and *The measurements behind S3 and S4* in `docs/reading-c2pa-2.5.md`, a decisions table in `docs/milestones.md`, `notes/step-586-reading-2.5-s3-s4-measured.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 and this verifier on a probe with a zeroed Redaction UUID box planted in `redactions/redacted-with-action.png` (store length kept through the unprotected COSE `pad`) and on a non-zero control; both tools on the two-store container fixtures; the text-enabled `c2patool` 0.28.1 and this verifier on the text fixtures.
- Reasoned: the advice per point from the measurements and C2PA 2.5 §14.5.1, §14.10.3, A.8.4.
- Decided by Maurice: S1 keep the profile above the signer; S2 follow 2.5; S3 follow 2.5; S4 containers unchanged, text follows 2.5 (length-too-long stays `Invalid`).

## 2026-12-05 — Step 587: SPEC-035 amendment 8 proposed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en bereid S3 voor"; then "akkoord, schrijf het amendement (stap 587)".
- Produced: amendment 8 and open question 5 in `specs/SPEC-035-redactions.md` (proposed, not approved), `notes/step-587-redacted-placeholder-amendment.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 and this verifier on a probe with a `uuid` box of another ID and only zeros at the redacted URI (planted as in step 586): `Trusted` and `Invalid`.
- Reasoned: the rule and its limits from C2PA 2.5 §14.10.3, §14.10.4.1, §14.11.3 and `c2pa-rs` `store.rs`.
- Decided by Maurice: to write the amendment; its approval and open question 5 are open.

## 2026-12-05 — Step 588: a zeroed Redaction UUID box is a redaction
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, letter van 2.5, push maar en bouw".
- Produced: `src/Manifest/Manifest.php` (`withoutPlaceholders()`, `isPlaceholder()`), `src/Jumbf/Superbox.php` (`withChildren()`), `bin/make-redaction-uuid-variants.php`, `tests/Fixtures/redaction-uuid/` (four files, README) and their `c2patool` answers, `tests/Unit/Manifest/RedactedPlaceholderTest.php`, SPEC-035 amendment 8 approved with traceability, `docs/comparison.md`, `docs/milestones.md`, `docs/reading-c2pa-2.5.md`, `CHANGELOG.md`, `notes/step-588-redacted-placeholder.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on the four fixtures; the tests red then green (`vendor/bin/pest tests/Unit/Manifest/RedactedPlaceholderTest.php`); the corpus before and after (`corpus-norm241.php`, worktree with copied `vendor/`); `composer check`; `vendor/bin/pest --parallel`.
- Reasoned: setting the box aside rather than special-casing each check, since every check already handles a removed box.
- Decided by Maurice: amendment 8 approved; open question 5 answered as the letter of C2PA 2.5.

## 2026-12-05 — Step 589: SPEC-047 amendment 3 proposed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en bereid S2 voor"; then "akkoord met (b), schrijf het amendement (stap 589)".
- Produced: amendment 3 in `specs/SPEC-047-x5chain-placement.md` (proposed, not approved), `notes/step-589-label-33-amendment.md`, `NOTES.md`.
- Measured: nothing new (step 560's measurement is cited).
- Reasoned: the rule from C2PA 2.5 §13.2 and §13.5 in form (b), and its extension to a protected header holding both labels with different chains.
- Decided by Maurice: form (b), the same chain only; the amendment's text is open for approval.

## 2026-12-05 — Step 590: label 33 and "x5chain" as one credential (SPEC-047 amendment 3)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push maar en bouw" (step 589 pushed, then build the amendment).
- Produced: `src/Cose/CoseSign1.php` (`findChain()`, `sameChain()`); `bin/make-x5chain-same-variant.php`; `tests/Fixtures/chain-constraints/x5chain-same-unprotected.png` and its 0.29.0 oracle; tests AC7–AC10 in `tests/Unit/Cose/X5chainPlacementTest.php`; SPEC-008 AC11 test replaced; SPEC-047 amendment 3 marked approved with traceability; SPEC-008 amendment 4; `tests/Fixtures/cose/README.md`; `docs/comparison.md`, `CHANGELOG.md`, `docs/milestones.md`, `docs/reading-c2pa-2.5.md`; `notes/step-590-label-33-one-credential.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.0 on the new fixture (`Trusted`); tests red before the code (SPEC-047 AC7, AC8; the new SPEC-008 AC11 on the old tree); corpus before/after with `corpus-norm241.php` (2,294 shared runs, three probes change reasons, all `Invalid`); `composer check`, `pest --parallel` (1,821 passed, 1 skipped).
- Reasoned: only the protected label 33 chain is used, so nothing unsigned chooses the signer; SPEC-008 AC11 falls under the amendment's "wherever they sit".
- Decided by Maurice: approval of SPEC-047 amendment 3 ("akkoord, push maar en bouw").

## 2026-12-05 — Step 591: SPEC-060 amendment 4 proposed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push maar en bereid S4 voor"; then "akkoord, corruptedWrapper houden, schrijf het amendement (stap 591)".
- Produced: amendment 4 in `specs/SPEC-060-plain-text.md` (proposed, not approved), `notes/step-591-text-wrappers-amendment.md`, `NOTES.md`.
- Measured: the current verdicts on the text fixtures with `bin/c2pa-verify --text`.
- Reasoned: the rule from C2PA 2.5 §14.5.2.6, A.8.4.2, §14.12.1.3.3 and `c2pa` 0.92.1 `plain_text_io.rs`; no file can become `Valid`.
- Decided by Maurice: follow 2.5 for text (S4); keep `manifest.text.corruptedWrapper` for a store fault inside a valid wrapper. The amendment's text is open for approval.

## 2026-12-05 — Step 592: a cut or doubled text wrapper is no manifest (SPEC-060 amendment 4)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord, push maar en bouw" (step 591 pushed, then build the amendment).
- Produced: `src/Container/PlainTextManifestStoreExtractor.php` (`scan()`, `wrapper()`), a comment in `src/Report/StatusCode.php`; tests AC4–AC7 and the two amendment-2 cases in `tests/Unit/Verifier/PlainTextTest.php`; SPEC-060 amendment 4 marked approved with traceability; `docs/comparison.md`, `CHANGELOG.md`, `docs/milestones.md`, `docs/reading-c2pa-2.5.md`; `notes/step-592-text-wrappers-no-manifest.md`, `NOTES.md`.
- Measured: tests red before the code (8 failed), green after (76); every fixture with text on, old tree against new (1,184 files, five moved, the ones the amendment names); `composer check`, `pest --parallel`.
- Reasoned: no file can become `Valid` or `Trusted`.
- Decided by Maurice: approval of SPEC-060 amendment 4 ("akkoord, push maar en bouw"); keep `manifest.text.corruptedWrapper` (step 591).

## 2026-12-05 — Step 593: the C2PA 2.5 reading after the four decisions (docs only)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is nu 2.5 geimplementeerd?"; then "ja, doe die documentatiestap".
- Produced: `docs/reading-c2pa-2.5.md` (rows updated, section *After the decisions (step 593)*), `docs/milestones.md` (one row), `notes/step-593-c2pa-2.5-after-decisions.md`, `NOTES.md`.
- Measured: verdict keywords counted before and after with a scratch script (deltas only); CI of step 592 green.
- Reasoned: which rows the builds of steps 588, 590 and 592 touch.
- Decided by Maurice: none.

## 2026-12-05 — Step 594: prepare 0.12.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ok, niet voorlopen. bereid de patch-release voor".
- Produced: `Verifier::VERSION` 0.12.1, `CHANGELOG.md` (0.12.1 section), `README.md`, `notes/step-594-prepare-0.12.1.md`, `NOTES.md`.
- Measured: the corpus against `v0.12.0` in four configurations, report and crJSON (1,245 files, 7,738 runs a side; 66 differ, in eleven files); `bin/package-check.php`; CI of step 592.
- Reasoned: a patch, since the contract is unchanged.
- Decided by Maurice: no running ahead of the official tools on 2.5; prepare the patch release. Tag and publication wait for his word.

## 2026-12-08 — Step 595: TIFF measured before a spec
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je kijken naar het TIFF-voorstel?", then "ja, schrijf de meetstap uit", then "akkoord, DNG optie a", "kan je het goed nagaan of het echt een issue is", "ja, stel de issue-tekst op", "ok, plaats de issue en werk §6 bij".
- Produced: `notes/step-595-tiff-measured.md`, an upstream bug report on `contentauth/c2pa-rs` (BigTIFF count-field exclusion, issue 3181, posted with Maurice's go), a correction section in `notes/step-203-format-survey.md`, `NOTES.md`.
- Measured: seven TIFFs (from the `c2pa-rs` fixtures, with `tiffcp -B` and `tiffcp -8` variants) signed and read with `c2patool` 0.29.0 and 0.28.1 (`--settings`, `--detailed`); the IFD chain walked with a scratch script; one byte flipped in the count field, value-offset field, image data and store; a store moved into IFD0; every file read with `php bin/c2pa-verify` at `v0.12.1`; `gh api` listing of `c2pa-org/public-testfiles` (no DNG).
- Reasoned: the reader and hash-check rules a TIFF spec would need; the BigTIFF exclusion checked against `c2pa-rs` main and its security policy (an ordinary bug, no exploit file built); a read of `tiff_io.rs` suggesting a store in IFD0 would not verify, refuted by measurement.
- Decided by Maurice: measure first (this step); DNG from public-testfiles, else left open (none there); report the BigTIFF exclusion as an ordinary upstream issue.

## 2026-12-08 — Step 596: SPEC-093 drafted (TIFF)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "schrijf de SPEC-draft voor TIFF".
- Produced: `specs/SPEC-093-tiff.md` (status `draft`), `NOTES.md`.
- Measured: `php bin/spec-check.php` (94 specs, SPEC-093 draft); CI of step 595 green (9/9).
- Reasoned: the reader, the allowance and the acceptance criteria from step 595 and from SPEC-059, SPEC-069 and `DataHashCheck`; seven open questions, one blocking (the BigTIFF exclusion).
- Decided by Maurice: none yet; the spec waits for approval.

## 2026-12-08 — Step 597: SPEC-093 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met alle voorstellen".
- Produced: `specs/SPEC-093-tiff.md` (status `approved`, the seven decisions and their status lines), `NOTES.md`.
- Measured: `php bin/spec-check.php` (OK, 94 specs).
- Reasoned: none beyond recording the decisions.
- Decided by Maurice: all seven open questions of SPEC-093 as proposed, including refusing the misplaced BigTIFF exclusion.

## 2026-12-08 — Step 598: the TIFF fixtures
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met alle voorstellen" (the spec, and then fixtures and tests).
- Produced: `bin/make-tiff-variants.php`, `tests/Fixtures/fixture-unsigned.tif`, `tests/Fixtures/fixture-signed.tif`, `tests/Fixtures/fixture-signed-tif.manifest.json`, `tests/Fixtures/tiff/` (25 files and a README), `tests/Fixtures/c2patool/tiff/` (four recordings and a README), `notes/step-598-tiff-fixtures.md`, `NOTES.md`.
- Measured: signed with `c2patool` 0.29.0 (thumbnail off); every file read with 0.29.0 and 0.28.1; the exclusions of the signed files with `--detailed`; `composer check` (1,822 passed, 1 skipped).
- Reasoned: two variants corrected before commit (`flip-count` duplicated `count-minus-1`; `flip-store` hit the claim without a thumbnail); AC8's two hand-made exclusions need an amendment.
- Decided by Maurice: none in this step.

## 2026-12-08 — Step 599: SPEC-093 amendment 1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met optie a".
- Produced: `specs/SPEC-093-tiff.md` (amendment 1), `NOTES.md`.
- Measured: `php bin/spec-check.php` (OK).
- Reasoned: `DataHashCheck` checks the allowance before hashing, so a test-built assertion reaches the rule without a signature.
- Decided by Maurice: option (a), AC8's two exclusions built in the test rather than re-signed with a throw-away key.

## 2026-12-08 — Step 600: SPEC-093's tests, red
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met optie a" (then the tests, red before green).
- Produced: `tests/Unit/Verifier/TiffTest.php` (44 tests, group SPEC-093), `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-093`: 44 failed (26 × `TiffManifestStoreExtractor` not found, 3 × `TiffExclusionAllowance` not found, 15 assertion failures because a TIFF is still `unknown`); Pint passes.
- Reasoned: AC8 amendment 1 by rewriting the fixture's `{start: 1098, length: 4}` in the store's CBOR (same length) and recomputing the hash, so a refusal can only come from the allowance.
- Decided by Maurice: none in this step.

## 2026-12-08 — Step 601: TIFF built (SPEC-093)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met optie a" (then tests red, then the build).
- Produced: `src/Container/TiffManifestStoreExtractor.php`, `src/Hash/TiffExclusionAllowance.php`; `ExclusionAllowance::unsigned()` in the interface, `JpegExclusionAllowance`, `NoExclusionAllowance`, `DataHashCheck` and four test doubles; `FormatDetector`, `Verifier`, `bin/fuzz.php`; `tests/Unit/Container/ResourceBoundsTest.php` (the TIFF bound); SPEC-093 implemented with its traceability, SPEC-013 amendment 26, SPEC-024 amendment 7, SPEC-069 amendment 2; `docs/comparison.md`, `docs/milestones.md`, `docs/reading-c2pa-2.4.md`, `docs/reading-c2pa-2.5.md`, `README.md`, `CHANGELOG.md` (Unreleased); `notes/step-601-tiff-built.md`, `NOTES.md`.
- Measured: `vendor/bin/pest --group=SPEC-093` 44 failed before, 44 passed after; `composer check` 1,866 passed, 1 skipped; `vendor/bin/pest --parallel` the same; the corpus against `v0.12.1` (scratch script, worktree with `vendor/` copied): 56 of 2,352 runs differ, all TIFF.
- Reasoned: a tag in a middle IFD is ignored for AC5 as the approved spec says (a first build counted it; corrected before commit).
- Decided by Maurice: none in this step (the spec's decisions were taken in steps 597 and 599).

## 2026-12-08 — Step 602: the TIFF review, and its fixes
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "doe een goede review", then "akkoord met stap 602".
- Produced: a code review of `7215532..134d65a` (run as a separate review agent, its findings checked here); `src/Container/TiffManifestStoreExtractor.php` (count bound, `claim()` for overlapping IFDs, the inline count); `tests/Unit/Verifier/TiffTest.php` (three tests); `specs/SPEC-093-tiff.md` (amendment 2, traceability); `bin/fuzz.php`; `README.md`, `docs/comparison.md`, `CHANGELOG.md`; `notes/step-602-tiff-review-fixes.md`, `NOTES.md`.
- Measured: the review's two reproductions before (`LogicException`; 3.03 s) and after (an `Invalid` report; 0.00 s); the three new tests red (3 failed) then green (47 passed); `composer check` 1,869 passed, 1 skipped; `vendor/bin/pest --parallel` the same; the corpus against step 601: 0 of 2,352 runs differ.
- Reasoned: the other places a value above `PHP_INT_MAX` reads as −1 already end in a `ContainerException`.
- Decided by Maurice: fix all five findings in one step, including refusing overlapping IFDs (amendment 2).

## 2026-12-08 — Step 603: the TIFF walk's memory bound
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "is het veilig genoeg de nieuwe toevoegingen", then "ja, laat de fixes van 602 reviewen", then "akkoord met stap 603".
- Produced: a fuzz run over the TIFF fixtures; a second review of step 602 (a separate review agent, its findings checked here); `src/Container/TiffManifestStoreExtractor.php` (two IFDs kept, two entries each; docblock); `tests/Unit/Verifier/TiffTest.php` (one test); `specs/SPEC-093-tiff.md` (amendment 3, traceability); `notes/step-603-tiff-memory-bound.md`, `NOTES.md`.
- Measured: `bin/fuzz.php` seeds 604 and 605 (`--trust`), 400 rounds over the TIFF fixtures, 0 faults, 136 suspects all inside `pad` and agreed by c2patool 0.29.0 and 0.28.1; the review's memory reproduction before (326 MB; fatal at 128 MB) and after (2.1 MB); the new test red then green; `composer check` 1,870 passed, 1 skipped; `vendor/bin/pest --parallel` the same; the corpus against step 602: 4 of 2,352 runs differ, the two AC5 files, message wording only.
- Decided by Maurice: have step 602's fixes reviewed; fix the memory issue as amendment 3.

## 2026-12-08 — Step 604: prepare 0.13.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "maak release 0.13.0 klaar".
- Produced: `CHANGELOG.md` (0.13.0), `src/Verifier/Verifier.php` (`VERSION`), `README.md`, `SECURITY.md` (the two TIFF reviews, not counted, never released), `notes/step-604-prepare-0.13.0.md`, `NOTES.md`.
- Measured: a comparison against a `v0.12.1` worktree (copied `vendor/`), `Command::run()` in process over every fixture, four configurations, report and crJSON: 0 of 7,738 shared runs differ after replacing the version and the new word in the "unsupported file type" message; `bin/fuzz.php` seeds 606 and 607 (`--trust`), 1,000 rounds over the TIFF fixtures, 0 faults, 349 suspects all inside `pad`; `bin/package-check.php`, `bin/api-check.php`, `composer check` 1,870 passed.
- Decided by Maurice: prepare 0.13.0. Tag, release and Packagist wait for his word.

## 2026-12-08 — Step 605: 0.13.0 released
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, push het", then "ja, tag en maak de release".
- Produced: push of step 604; tag `v0.13.0` (annotated, on `3ac7caf`); the GitHub release `v0.13.0` (the CHANGELOG entry); `notes/step-605-release-0.13.0-released.md`, `NOTES.md`.
- Measured: CI on the commit (run 48132389806) and on the tag (run 48133441435), 9 of 9 `success` each; Packagist's metadata (`v0.13.0`, `3ac7caf`); a fresh `composer require 'provemark/c2pa-verifier:^0.13'` (747 files, `VERSION` 0.13.0) and `vendor/bin/c2pa-verify` on three TIFF fixtures.
- Decided by Maurice: push step 604, tag `v0.13.0`, make the GitHub release.

## 2026-12-09 — Step 606: the middle-IFD question decided
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "akkoord met optie 3, leg het vast in SPEC-093".
- Produced: `specs/SPEC-093-tiff.md` (amendment 4), `notes/step-601-tiff-built.md` (marked decided), `notes/step-606-middle-ifd-decided.md`, `NOTES.md`.
- Measured: `php bin/spec-check.php` (OK). Reasoned: the case cannot give a wrong `Valid`, because the data hash covers the middle IFD and its store; the case does not occur in any file measured in step 595.
- Decided by Maurice: a tag in a middle IFD beside one in the last or first IFD stays ignored, not refused.

## 2026-12-09 — Step 607: one clock per byte-for-byte comparison
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: why CI on step 606 was red, then "akkoord met stap 607".
- Produced: `tests/Unit/Trust/TrustAnchorsTest.php` (`Spec031Clock`, `spec031Now()`, `spec031Verify` takes a time), `tests/Unit/Verifier/RevocationSourceCasTest.php` (AC6), `tests/Unit/Verifier/RevocationSourceTest.php` (amendment 5, `spec086Parent` takes a time), `notes/step-607-one-clock-per-comparison.md`, `NOTES.md`.
- Measured: the CI log of run 48257615689; a scratch script verifying 140 file/settings pairs at two instants one second apart (26 differ today, 102 in 2040); AC7 with a forced one-second skew (1 failed, the CI difference); `vendor/bin/pest --group=SPEC-031|SPEC-086|SPEC-087` (12, 52, 25 passed); `composer check`; `vendor/bin/pest --parallel`.
- Decided by Maurice: step 607 as proposed.

## 2026-12-16 — Step 608: Pint 1.33, past its advisory
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: whether the verifier needs an update (specification, upstream, downstream); then "ja" to updating Pint and committing it locally.
- Produced: `composer.json` (`laravel/pint` `^1.33`), `notes/step-608-pint-1.33.md`, `NOTES.md`.
- Measured: `composer audit` (one advisory before, none after); `composer check` 1,870 passed, 1 skipped.
- Decided by Maurice: update Pint, commit locally.

## 2026-12-16 — Step 609: the drift alarms compare with c2patool 0.29.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" to recording the answers of `c2patool` 0.29.1 and drafting the amendment on `/free` and `/skip`.
- Produced: `tests/Fixtures/c2patool/0.29.1/` (116 answers, replacing `0.29.0/`), `tests/Pest.php`, two test comments, SPEC-013 amendment 27, SPEC-014 amendment 13, `docs/comparison.md`, four fixture READMEs, `notes/step-609-drift-alarms-0.29.1.md`, `NOTES.md`.
- Measured: 0.29.0 against its own recorded answers (115 of 116 byte for byte); 0.29.1 on the same 116; both over 962 media files, two settings each (0 states moved, 98 runs differ); the exclusions of every BMFF file through `c2patool --detailed`; six answers changed by hand, each turning its alarm red; `composer check`; `vendor/bin/pest --parallel`.
- Decided by Maurice: move the alarms to 0.29.1.

## 2026-12-16 — Step 610: free and skip are not additional exclusions
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" to approving SPEC-038 amendment 3 and building it.
- Produced: `specs/SPEC-038-bmff-hash-shape.md` (amendment 3), `src/Hash/BmffHashCheck.php`, `tests/Unit/Hash/BmffShapeTest.php`, `tests/Unit/Hash/BmffExclusionAllowListTest.php`, `tests/Fixtures/c2patool/bmff-shape/corpus-additional-exclusions--0.29.1.json`, `CHANGELOG.md`, four files under `docs/`, a fixture README, `notes/step-610-free-and-skip.md`, `NOTES.md`.
- Measured: AC5 red, then green; `Verifier::verify()` over 962 media files with two settings, before (a worktree with a copied `vendor/`) and after: 70 of 1,924 runs differ, by this code only; three mutations, each failing; `composer check`; `vendor/bin/pest --parallel`.
- Decided by Maurice: approve amendment 3.

## 2026-12-16 — Step 611: SPEC-094 drafted
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" to writing the specification of the multi-asset hash as a draft.
- Produced: `specs/SPEC-094-multi-asset-hash.md` (draft), `notes/step-611-spec-094-draft.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on the corpus's Pixel 10 file and the sample of `c2pa-rs` issue 1890, as signed and with parts removed, cut, changed and appended; the same variants of the corpus file here. Read: C2PA 2.4 §18.9, §15.12.4, §A.2; `multi_asset_hash.rs` of `c2pa` 0.92.8.
- Decided by Maurice: none yet; the draft has three blocking questions.

## 2026-12-16 — Step 612: SPEC-094 approved, probes measured, tests red
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: why this verifier would not follow `c2patool` on the draft's differences; whether `c2patool` has a fault here; then "ja" to adapting and approving SPEC-094 and writing the red tests.
- Produced: `specs/SPEC-094-multi-asset-hash.md` (approved; amendment 1 proposed), `bin/make-multi-asset-variants.php`, `tests/Fixtures/multi-asset/` (51 probes, two settings files, README), `tests/Fixtures/c2patool/multi-asset/` (58 answers), `tests/Unit/Hash/MultiAssetHashTest.php`, `tests/Unit/Hash/BoxHashCheckTest.php` (its corpus guard names one probe), `notes/step-612-spec-094-red.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on every probe and on seven variants of the Pixel 10 file; a fully excluded part changed after signing, still `Trusted` there; `vendor/bin/pest tests/Unit/Hash/MultiAssetHashTest.php`: 53 failed, 6 passed.
- Decided by Maurice: approve SPEC-094, following `c2patool` except for the limit of 64 parts.

## 2026-12-16 — Step 613: the multi-asset hash built (SPEC-094)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" to amendment 1 of SPEC-094 and to building step 613.
- Produced: `src/Hash/MultiAssetHashCheck.php`, `src/Hash/MultiAssetHashException.php`; changes in `src/Hash/DataHashCheck.php`, `BmffHashCheck.php`, `HardBindings.php`, `src/Report/StatusCode.php`, `src/Verifier/Verifier.php`; four probes more in `bin/make-multi-asset-variants.php` (all signed again) and their recorded answers; tests; SPEC-094 implemented, with amendment 2; `README.md`, `SECURITY.md`, `CHANGELOG.md`, `docs/comparison.md`, `docs/conformance.md`, `docs/milestones.md`, both readings; `notes/step-613-multi-asset-hash.md`, `NOTES.md`.
- Measured: `vendor/bin/pest` and `composer check`; `c2patool` 0.29.1 on the 55 probes, seven Pixel variants and one completed probe; 23 mutations, 22 caught; the corpus before and after (1,017 files, two settings): five probes from `Invalid` to `Valid`, nothing outside the probes. / Reasoned: that a match cannot hide a change, as the parts are contiguous and each is hashed under the rules of a whole file.
- Decided by Maurice: amendment 1 approved; amendment 2 confirmed after the build, with the push of steps 608 to 613.

## 2026-12-16 — Step 614: 0.13.1 prepared
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja" to preparing the release 0.14.0 locally; then "kan het niet in een 13.1?".
- Produced: `Verifier::VERSION` 0.13.1, `CHANGELOG.md`, `README.md`, `SECURITY.md`, SPEC-094 amendment 3, `docs/milestones.md`; `src/Hash/HashedUriCheck.php` and `src/Hash/MultiAssetHashCheck.php` (each box hashed once); `notes/step-614-prepare-0.13.1.md`, `NOTES.md`.
- Measured: `composer check` and `pest --parallel`: 1,938 passed, 1 skipped; `bin/api-check.php`: 222 symbols, matches; `bin/package-check.php`: passes; 8,378 runs a side against `v0.13.0`; every byte and every cut of three probes; 25,000 fuzz runs; a hostile file timed before and after; the library's suite on this code. / Reasoned: that no known caller on `^0.13` breaks on four more codes, from a search for `match` on `StatusCode`.
- Decided by Maurice: the patch number 0.13.1, at his request. The tag waits for his word.

## 2026-12-16 — Step 615: two bounds from an independent review
- Model: Claude Opus 5.5, Claude Code CLI; the review by a separate Claude Code subagent
- Asked: "ja" to a review by a separate agent before the tag; then "ja" to steps 615, 616 and 617 as proposed.
- Produced: `src/Hash/MultiAssetHashCheck.php`, `src/Manifest/Manifest.php`, `src/Manifest/IngredientAssertion.php`, `src/Hash/BmffHashCheck.php`, `tests/Unit/Verifier/HostileInputSecondRoundTest.php`, SPEC-094 amendment 4, SPEC-045 amendment 3, `notes/step-615-review-bounds.md`, `NOTES.md`.
- Measured: the reviewer's hostile files before and after; both tests red, then green; `vendor/bin/pest`: 1,940 passed, 1 skipped.
- Decided by Maurice: fix the review's findings before the tag.

## 2026-12-16 — Step 616: one answer to "what is a hard binding"
- Model: Claude Opus 5.5, Claude Code CLI; the review by a separate Claude Code subagent
- Asked: as step 615.
- Produced: `src/Manifest/UpdateManifestCheck.php`, `src/Verifier/Verifier.php`, `bin/make-binding-kind-variants.php`, `tests/Fixtures/binding-kind/` and `c2patool`'s answers, `tests/Unit/Verifier/BindingKindTest.php`, `tests/Unit/Hash/BoxHashCheckTest.php`, SPEC-022 amendment 9, SPEC-013 amendment 28, `notes/step-616-one-hard-binding.md`, `NOTES.md`.
- Measured: nine probes with `c2patool` 0.29.1; five tests red, then green.
- Decided by Maurice: both amendments, before they were built.

## 2026-12-16 — Step 617: what a match does not say, and the release texts
- Model: Claude Opus 5.5, Claude Code CLI; the review by a separate Claude Code subagent
- Asked: as step 615.
- Produced: `src/Hash/AlternativeContentCheck.php`, `src/Hash/BmffHashCheck.php`, `src/Verifier/Verifier.php`, `src/Verifier/FragmentedVerifier.php`, their tests, two more probes, SPEC-038 amendment 4, SPEC-065 amendment 1, SPEC-094 amendment 5, `docs/comparison.md`, `CHANGELOG.md`, `SECURITY.md`, `README.md`, `docs/milestones.md`, `notes/step-617-review-texts.md`, `NOTES.md`.
- Measured: two probes with `c2patool` 0.29.1; tests red, then green; 14 mutations; 8,710 runs a side against `v0.13.0`; `composer check` and `pest --parallel`. / Reasoned: that no real file has both a box hash and a list of parts; none is known.
- Decided by Maurice: none in this step. The stream without fragments was not among the points he approved; it was added because the review suspected it, and it refuses more, not less. Afterwards he confirmed it, and the count in `SECURITY.md` (thirty-five), and gave his word for the push, the tag and the release.

## 2026-12-19 — Step 618: SPEC-095 drafted (CAWG identity claims aggregation)
- Model: Claude Opus 5.5, Claude Code CLI; CAWG spec read in part by a separate Claude Code subagent, the validation sections re-read directly
- Asked: "begin in de verifier met de spec" — a spec for validating the CAWG identity assertion that Media Campus Nederland uses.
- Produced: `specs/SPEC-095-cawg-identity-claims-aggregation.md` (draft), `notes/step-618-spec-095-draft.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on the 32 CAWG identity images, with and without the issuer in `trusted_ica_issuers`. / Reasoned: what Media Campus writes, from their public code.
- Decided by Maurice: that this verifier work comes first (the signer's ADR-0007); nothing on the spec yet.

## 2026-12-19 — Step 619: SPEC-095 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat doet de verifier van DAWN?", then "ja, keur goed".
- Produced: SPEC-095 status and open questions, `notes/step-619-spec-095-approved.md`, `NOTES.md`.
- Measured: nothing new. / Reasoned: Dawn Technology's verifier, from their public code.
- Decided by Maurice: SPEC-095 approved, its four open questions as proposed.

## 2026-12-19 — Step 620: the CAWG identity test images
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: permission to download the 33 identity images from `c2pa-rs` ("ja"), then to commit them with their source and `c2patool`'s answers ("ja").
- Produced: `tests/Fixtures/cawg-identity/` (33 images, README), `tests/Fixtures/c2patool/cawg-identity/` (33 answers), `notes/step-620-cawg-identity-fixtures.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 and this verifier on the 33 images without settings (the table in the note). / Reasoned: nothing new.
- Decided by Maurice: the download, this step, and SPEC-042 amendment 2 (confirmed).

## 2026-12-19 — Step 621: the envelope of a CAWG identity assertion
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg stap 621 uit", then "ja" to the step with its amendment.
- Produced: SPEC-095 amendment 1; `src/Cawg/` (three classes), five `StatusCode` cases, the call in `Verifier`, the Deptrac layer; `tests/Unit/Cawg/IdentityEnvelopeTest.php`; the recorded API surface; a row in `docs/comparison.md`; `notes/step-621-cawg-identity-envelope.md`, `NOTES.md`.
- Measured: the tests red then green; 13 mutations caught; the corpus before and after with one clock (no verdict moves). / Reasoned: c2pa-rs's envelope checks, read in its source.
- Decided by Maurice: SPEC-095 amendment 1 and this step.

## 2026-12-19 — Step 622: an empty gathered_assertions is read as none (SPEC-007 amendment 13)
- Model: Claude Opus 5.5, Claude Code CLI; the VPRO article read by a Claude Code subagent
- Asked: "zoek ook een afbeelding bij de vpro die een manifest heeft"; then, on the finding, "zit er geen fout in c2patool en c2pa-rs?" and "ja, beide" (lift the refusal, and draft an issue text for c2pa-ts that he posts himself).
- Produced: `src/Manifest/Claim.php`, `tests/Unit/Manifest/ManifestStoreTest.php`, SPEC-007 amendment 13, rows in `docs/comparison.md`, `docs/reading-c2pa-2.4.md`, `docs/reading-c2pa-2.5.md`, `notes/step-622-empty-gathered-assertions.md`, `NOTES.md`.
- Measured: VPRO's image with `c2patool` 0.29.1 and this verifier; the raw CBOR of both claims; the C2PA 2.5 text (§10.2.2, its CDDL, §13.3.4, §15); the test red then green; the corpus before and after (2,550 runs a side, none moved). / Reasoned: that an empty list cannot hide anything.
- Decided by Maurice: read the empty list as c2pa-rs does; report the writer's side to c2pa-ts himself.

## 2026-12-19 — Step 623: an empty gathered_assertions is refused again (SPEC-007 amendment 14)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "Deze verifier moet strict de spec volgen en alleen afwijken als dat beter is omdat c2patool of c2pa-rs een bewuste keuze maakt", then "ja, draai 622 terug".
- Produced: `src/Manifest/Claim.php`, `tests/Unit/Manifest/ManifestStoreTest.php`, `docs/reading-c2pa-2.4.md` and `2.5.md` as at `e618adb2`; SPEC-007 amendment 13 marked withdrawn, amendment 14; `docs/comparison.md` row; `notes/step-623-strict-again.md`, `NOTES.md`.
- Measured: c2pa-rs's claim decoder at `4851e617` (the CDDL quoted, the `1*` unchecked); the restored test red against 622's code and green after; VPRO's image refused at its claim again. / Reasoned: that an unchecked rule in c2pa-rs is not a deliberate choice.
- Decided by Maurice: the strict-spec rule, and to withdraw step 622.

## 2026-12-19 — Step 624: a signing certificate with a path length is refused (SPEC-015 amendment 13)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "meet c2patool met de lijst van verifieermij.nl"; then "leg de certificaatcontrole-stap uit", "leg het eenvoudig uit" and "ja, laat hem die pas afkeuren".
- Produced: `src/Trust/Certificate.php`, `src/Trust/CertificateProfileCheck.php`, `bin/make-trust-matrix.php` (probe `leaf-pathlen`), its fixture and three `c2patool` answers, `tests/Unit/Trust/LeafPathLenTest.php`, `tests/Unit/Trust/TrustMatrixTest.php`, SPEC-015 amendment 13, SPEC-061 amendment 10, the matrix README, `docs/comparison.md`, `notes/step-624-leaf-path-length.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on VPRO's image with four trust settings and a control; OpenSSL with and without `-x509_strict` on its chain; the probe with `c2patool` 0.27.22, 0.28.1 and 0.29.1 and this verifier (`Trusted` before); tests red then green; three mutations; the corpus before and after. / Reasoned: c2pa's choice of `X509_STRICT` from its source; that the C2PA text asks `signingCredential.invalid`.
- Decided by Maurice: refuse such a certificate.

## 2026-12-19 — Step 625: the ICA credential, read strictly (SPEC-095 amendment 2)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "begin met stap 625"; on the hash form in `c2paAsset`, "strikt, en meld het nog niet maar onthoud het".
- Produced: `src/Cawg/IcaCredentialCheck.php`, twelve `cawg.ica.*` codes in `src/Report/StatusCode.php`, the call in `src/Verifier/Verifier.php`, `tests/Unit/Cawg/IcaCredentialTest.php`, the public surface list and two code counts, the writers-corpus rule in `tests/Unit/Verifier/VerifierTest.php` (an ICA code only beside `general.error`), SPEC-095 amendment 2 and traceability, `docs/comparison.md`, `notes/step-625-ica-credential.md`, `NOTES.md`.
- Measured: CAWG 1.2 §8.1.2 and §8.1.5 beside `c2pa-rs` at `4851e617`; the tests red against an empty check (11 failed) and green after; twelve mutations, one survived and got a test; the 33 identity images against `c2patool` 0.29.1's codes; the corpus before and after (2,552 runs a side, no state moved, 25 files gained codes). / Reasoned: that `c2pa-rs`'s departures here are absent checks, not choices.
- Decided by Maurice: strict on every point ("ja, strikt op alle punten").

## 2026-12-19 — Step 626: the ICA credential's key and signature (SPEC-095 amendment 3)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, strikt op alle punten, begin met stap 626"; after the explanation, "ja, bouw 626, controleer ook de c2pa-rs testbestanden".
- Produced: `src/Cawg/DidJwk.php`, the key and signature step in `src/Cawg/IcaCredentialCheck.php`, `SignatureVerifier::verifyWith()`, three `cawg.ica.*` codes, `deptrac.yaml` (Cawg may use Cose and Trust), `tests/Unit/Cawg/IcaSignatureTest.php`, the step-625 tests leaving this step's codes out, the public surface list and two code counts, SPEC-095 amendment 3 and traceability, `docs/comparison.md`, `notes/step-626-ica-signature.md`, `NOTES.md`.
- Measured: the did:jwk method text (read through a fetch, quoted in amendment 3); tests red (5) then green; twelve mutations, five survived a first round and were caught after sharper cases; the `c2pa-rs` images against `c2patool` 0.29.1; the corpus before and after (2,552 runs a side, no state moved, five files gained a code). / Reasoned: that padding makes no DID (DID Core §3.1), so `invalid_issuer`.
- Decided by Maurice: strict on every point of amendment 2; build 626; check the `c2pa-rs` test images with the public key in their own `did:jwk`.

## 2026-12-19 — Step 627: the issuer's trust (SPEC-095 amendment 4)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, strikt als fout, maar wat is je advies daarin?", then "ja, volg je advies, bouw 627".
- Produced: `src/Cawg/IcaCredentialCheck.php` (trust, `credential_valid`), `src/Report/ValidationResult.php`, two codes, `TrustAnchorSet::$icaIssuers`, `src/Trust/TrustSettings.php`, `src/Verifier/Verifier.php`, `tests/Unit/Cawg/IcaTrustTest.php`, the earlier ICA tests and three success-code tests, the public surface list and two counts, SPEC-095 amendment 4 (open question 1 superseded), SPEC-031 amendment 7, `docs/comparison.md`, `notes/step-627-ica-trust.md`, `NOTES.md`.
- Measured: C2PA 2.5 §13.3's states and CAWG 1.2 §8.1.5.5 read; tests red (7) then green; twelve mutations; the corpus before and after (2,552 runs a side, no state moved, 20 files gained a code). / Reasoned: that CAWG defines the code and C2PA the state, so an untrusted issuer is a failure that keeps the state at `Valid`.
- Decided by Maurice: `untrusted_issuer` a failure that keeps the state at most `Valid` (the advice), superseding open question 1.

## 2026-12-20 — Step 628: the refusal is lifted where the credential is validated (SPEC-095 amendment 5)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, leg stap 628 uit", then "ja, bouw 628".
- Produced: `src/Cawg/IdentityRefusal.php`, `IcaCredentialCheck::unvalidated()`, the refusal in `src/Verifier/Verifier.php`, `tests/Unit/Cawg/IdentityRefusalTest.php`, the step-625 verifier test, the writers-corpus rule (`VerifierTest`) and the multi-manifest rule (`IngredientManifestCheckTest`), SPEC-095 amendment 5 and traceability, SPEC-013 amendment 29, `docs/comparison.md`, `notes/step-628-ica-refusal-lifted.md`, `NOTES.md`.
- Measured: CAWG 1.2 §5.1.1 and §7.1–§7.1.3 read; tests red (34) then green; thirteen mutations, all caught; the corpus before and after (2,124 runs a side, no state moved, 22 files lose `general.error`); `composer check` exit 0. / Reasoned: that an envelope that does not parse keeps the refusal, its `sig_type` being unknown; that references outside the own claim stay refused because the envelope check cannot judge them.
- Decided by Maurice: build 628 as explained, the three `expected_*` fields kept refused.

## 2026-12-20 — Step 629: files that pass, made at run time (SPEC-095 amendment 6)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 625 tot en met 628", "leg de volgende stap uit", then "ja, bouw 629".
- Produced: `bin/make-ica-variants.php`, `tests/Fixtures/ica/` (four files, the public root, two settings), `tests/Fixtures/c2patool/ica/` (c2patool 0.29.1's answers), `tests/Unit/Cawg/IcaEndToEndTest.php`, the §9.4.6 rule in `src/Cawg/IcaCredentialCheck.php` and `src/Verifier/Verifier.php`, SPEC-095 amendment 6 and traceability, `docs/comparison.md`, `notes/step-629-ica-end-to-end.md`, `NOTES.md`. Steps 625–628 pushed (CI run 50586698120 green).
- Measured: the files with this verifier and with c2patool 0.29.1 (table in the note); a broken data hash still gave `credential_valid`, test red then green after the fix; seven mutations, one surviving until a fourth file was added; the corpus before and after (2,132 runs a side, nothing moved); `composer check` exit 0. / Reasoned: CAWG 1.2 §7.1 and §9.4.6 read as withholding the success, not the fault codes, for a manifest that failed.
- Decided by Maurice: push 625–628; build 629 as explained.

## 2026-12-20 — Step 630: the key in a given did:web document (SPEC-095 amendment 7)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 629", "leg de volgende stap uit", then "ja, bouw 630".
- Produced: `src/Cawg/DidWebDocument.php`, `DidJwk::key()` (shared), the given documents and the any-fitting-key signature check in `src/Cawg/IcaCredentialCheck.php`, `tests/Unit/Cawg/IcaDidWebTest.php`, SPEC-095 amendment 7 and traceability, `docs/comparison.md`, `notes/step-630-did-web-document.md`, `NOTES.md`. Step 629 pushed (CI run 50587854503 green).
- Measured: CAWG 1.2 §8.1.4.2, §8.1.4.3 and §8.1.5.2.3 read, c2pa-rs's resolution read; tests red (23) then green; thirteen mutations, all caught; the corpus before and after (2,132 runs a side, every report the same); `composer check` exit 0. / Reasoned: that every assertion method is authorised to sign (DID Core §5.3.2), so any fitting key may verify.
- Decided by Maurice: build 630 with both `JsonWebKey2020` and `JsonWebKey`.

## 2026-12-20 — Step 631: the way in for a did:web document (SPEC-095 amendment 8)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 630", "leg stap 631 uit", then "ja, bouw 631"; and "hoeveel moet er hierna nog?" (answered in the conversation: one closing step for SPEC-095, then the rest of CAWG, each with its own spec).
- Produced: `TrustSettings::withDidDocuments()`, `$didDocuments`, `MAX_DID_DOCUMENTS`, `MAX_DID_DOCUMENT_BYTES` (`src/Trust/TrustSettings.php`), the documents passed on in `src/Verifier/Verifier.php`, `--did-document` in `src/Cli/Command.php`, the bound shared in `src/Cawg/DidWebDocument.php`; `bin/make-ica-variants.php` makes `tests/Fixtures/ica/ica-did-web.png` and `ica-did-web.did.json` (all ICA files made again); `tests/Unit/Cawg/IcaDidWebFileTest.php`; the recorded contract (`tests/Fixtures/api/public-surface.txt`, 249) and the usage line in `tests/Unit/Cli/CommandTest.php`; SPEC-095 amendment 8, SPEC-031 amendment 8, SPEC-019 amendment 5 (AC16) and traceability; `docs/comparison.md`, `README.md`, `notes/step-631-did-web-way-in.md`, `NOTES.md`. Step 630 pushed (CI run 50588672576 green).
- Measured: tests red (the file does not load without the change) then green (20); thirteen mutations, one surviving until the test copied settings with an allowed list; c2patool 0.29.1's answers for the eight remade files: same state and codes as before; the corpus before and after (2,134 runs a side, every report the same); `composer check` exit 0. / Reasoned: that a document's shape belongs to the settings (refused at once, AC9) and its content to the file (`invalid_did_document`, CAWG 1.2 §8.1.5.2.3); that `c2patool` is not run on the `did:web` file, since it would fetch from `example.org`.
- Decided by Maurice: build 631 as explained, without running `c2patool` on the `did:web` file.

## 2026-12-20 — Step 632: SPEC-095 implemented
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 631", "leg de afsluitende stap uit", then "ja, bouw 632".
- Produced: SPEC-095 status `implemented`, its Traceability table filled (AC6, AC7, AC9, AC10), the confirmations of amendments 5 and 6; a SPEC-095 row in `docs/milestones.md`; `notes/step-632-spec-095-implemented.md`, `NOTES.md`. Step 631 pushed.
- Measured: each criterion against the test names and assertions (`grep` over `tests/Unit/Cawg/`); `php bin/spec-check.php` OK, and failing with the AC7 row set back to "—"; `composer check` exit 0. / Reasoned: that the amendments, not the first wording, define AC1–AC3 and AC6 (the `c2pa-rs` images and `success.jpg` carry `signer_payload.mismatch` here).
- Decided by Maurice: close SPEC-095 as explained; 0.14.0 is prepared in a separate step.

## 2026-12-20 — Step 632b: a third place that names now, masked in the CLI test
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 632", then "doe 633"; CI on step 632 failed and was looked at first.
- Produced: a third pattern in the mask of `tests/Unit/Cli/CommandTest.php`, `notes/step-632b-third-clock-mask.md`, `NOTES.md`.
- Measured: `gh run view 50590114000 --log-failed`: one failure on PHP 8.4, two explanations a second apart; the mask makes them equal (`php -r`); `CommandTest` 31 passed. / Reasoned: a race between two runs at now, like runs 35714422755 and 35838310907; not a change in behaviour.
- Decided by Maurice: none (the fix is test-only and lies within the push of 632 he asked for).

## 2026-12-20 — Step 633: prepare 0.14.0
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "doe 633" (prepare 0.14.0 as explained: final measurement, a table against `c2patool`, the texts; no tag).
- Produced: the 0.14.0 section of `CHANGELOG.md`, `README.md`, a `SECURITY.md` entry for step 624 (and its lost "The method" line restored), `Verifier::VERSION` 0.14.0, `notes/step-633-prepare-0.14.0.md`, `NOTES.md`.
- Measured: `v0.13.1` in a worktree with `vendor/` copied, against this code, on one copy of the fixtures: four trust configurations, report and crJSON, `--at 2026-12-20T12:00:00Z`; 8,956 runs a side, no exception or exit 2, 276 runs in 44 files differ, three verdicts move (two ICA files, the path-length probe, each traced to its step). Every CAWG file against its recorded `c2patool` 0.29.1 answer (table in the note). `bin/package-check.php`, `bin/api-check.php`, `composer check` (2,104 passed). / Reasoned: that it is a minor (contract and verdicts change), and that downstream may stay on `^0.13`.
- Decided by Maurice: none beyond "doe 633"; tag and release wait for his word.

## 2026-12-20 — Step 634: prepare 0.13.2 (branch release-0.13.2)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "wat is je advies, is het beter om nu 0.14 uit te brengen?", "wat houdt die fout 624 in?", then "ja, werk de patch 0.13.2 uit".
- Produced: branch `release-0.13.2` from `v0.13.1` with steps 624 and 632b cherry-picked (log conflicts resolved to their own entries), the 0.13.2 section of `CHANGELOG.md`, `README.md`, `SECURITY.md`, `Verifier::VERSION` 0.13.2, `notes/step-634-prepare-0.13.2.md`, `NOTES.md`.
- Measured: `v0.13.1` in a worktree with `vendor/` copied, against this branch on one copy of its fixtures, four trust configurations, report and crJSON: 8,718 runs a side, no exception or exit 2, only `leaf-pathlen.png` moves (8 runs); `composer check`, `bin/package-check.php`, `bin/api-check.php`. / Reasoned: that a wrong `Trusted` should not wait for the CAWG minor, and that the fix changes no contract.
- Decided by Maurice: 0.14.0 waits until all of CAWG is in; work out 0.13.2 now.

## 2026-12-20 — Step 635: 0.13.2 released, `main` follows
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push de tak release-0.13.2", "tag v0.13.2 en maak de release", then "ja, doe de opruimstap op main".
- Produced: tag `v0.13.2` on `b8017f02` and its GitHub release (in that session); on `main`: `CHANGELOG.md` (0.14.0 back to *Unreleased*, the 0.13.2 section), `SECURITY.md` and the README tag sentence from `v0.13.2`, `Verifier::VERSION` 0.13.2, `notes/step-634-prepare-0.13.2.md` and `notes/step-635-0.13.2-released-main-follows.md`, `NOTES.md`.
- Measured: CI runs 50592015378 (branch, 9/9) and 50592375361 (tag) green; Packagist lists `v0.13.2`; `composer check` on `main` after this change. / Reasoned: that `main` should name the latest release until the next release commit.
- Decided by Maurice: release 0.13.2 (tag and GitHub release); bring `main` in line.

## 2026-12-23 — Step 636: skip PHPStan 2.4.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 635"; CI on it failed, then "ja, bouw 636".
- Produced: `composer.json` (`phpstan/phpstan` `^2.2, !=2.4.1` in `require-dev`), `notes/step-636-skip-phpstan-2.4.1.md`, `NOTES.md`.
- Measured: `gh run view 51296213112 --log-failed` (PHPStan 2.4.1 internal error on `CrJsonSignatureTest.php` line 251, all three PHP versions); the same error with 2.4.1 on a copy of the tracked files, also after rewriting the line; with the new constraint Composer resolves 2.4.0 there and `phpstan analyse` is clean. / Reasoned: that it is a fault in PHPStan, not in the code, and that a `require-dev` constraint reaches no user of the package where `conflict` would.
- Decided by Maurice: exclude 2.4.1 in the development requirements ("ja, bouw 636").

## 2026-12-23 — Step 637: CAWG 1.3 and 1.4 read against 1.2
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg de volgende CAWG-stap uit", then "ja, doe 637".
- Produced: `notes/step-637-cawg-1.3-1.4-reading.md`, `NOTES.md`.
- Measured: the three versions fetched from cawg.io (SHA-256 in the note) and compared paragraph by paragraph; the `url` this verifier and `c2patool` 0.29.1 give; the `cawg.x509.*` names in the `c2patool` 0.29.1 binary (`strings`); `c2pa-rs` 0.92.1 source for the `expected_*` fields; `grep` over `tests/Fixtures` for those fields (none). / Reasoned: that the ICA rules hold unchanged in 1.4, that the `expected_*` refusal is now too strict, and the proposal to pin 1.4.
- Decided by Maurice: pin CAWG Identity Assertion 1.4 for all CAWG work ("ja, leg 1.4 vast en push 637").

## 2026-12-24 — Step 638: CAWG Identity Assertion 1.4 pinned (SPEC-095 amendment 9)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, leg 1.4 vast en push 637", "leg de volgende stap uit", then "ja, bouw 638".
- Produced: SPEC-095 amendment 9 (AC12, AC13, References, Traceability); `tests/Unit/Cawg/CawgVersionTest.php`; "CAWG 1.4" in the explanations and doc comments of `src/Cawg/`, `src/Report/StatusCode.php`, `src/Trust/TrustAnchorSet.php`; test titles and comments; `docs/comparison.md`, `docs/milestones.md`; `notes/step-638-cawg-1.4-pinned.md`, `NOTES.md`.
- Measured: AC13 red before the texts changed; AC12 red through three mutations of the url and of one explanation; corpus before/after (worktree with `vendor/` copied, 8,956 runs a side, one clock): identical with the version masked, 43 CAWG files differ only in it; `composer check` (2,106 passed). / Reasoned: that the 1.4 rules for the ICA equal 1.2's (step 637), so no check changes.
- Decided by Maurice: pin CAWG 1.4 (2026-12-23); build 638.

## 2026-12-24 — Step 639: the expected_* fields ignored (SPEC-095 amendment 10)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 638", "leg de volgende stap uit", then "ja, bouw 639".
- Produced: SPEC-095 amendment 10 (AC8, AC13, AC14, Out of scope, Traceability); `src/Cawg/IdentityRefusal.php` without the refusal; `bin/make-ica-variants.php` with `ica-expected-fields.png`, all ICA fixtures and their `c2patool` 0.29.1 answers made again; tests in `IdentityRefusalTest`, `IcaCredentialTest`, `IcaEndToEndTest`, `CawgVersionTest`; `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-639-expected-fields-ignored.md`, `NOTES.md`.
- Measured: red before the change (nine refusal cases, the end-to-end test); a mutation dropping the fields from the binding fails the guard; `c2patool` 0.29.1 on the new file (`Trusted`); corpus before/after (worktree with `vendor/` copied, 8,964 runs a side, one clock): only the new file differs, and at 2026-12-24 it moves `Invalid` → `Trusted`/`Valid`; a throw-away test for empty containers in the binding; `composer check` (2,116 passed), `bin/api-check.php`. / Reasoned: that "ignore" leaves the bytes in the binding (§8.1.5.3).
- Decided by Maurice: build 639 as explained.

## 2026-12-24 — Step 640: lists and maps kept apart in the binding (SPEC-095 amendment 11)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg de volgende stap uit", "ja, bouw 640", then "push 640".
- Produced: SPEC-095 amendment 11 (AC15); `IcaCredentialCheck::keptSignerPayload()` and the JSON conversion with `CborMap`; `Verifier` hands over the assertion's CBOR bytes; `bin/make-ica-variants.php` with `ica-empty-containers.png`, all ICA fixtures and `c2patool` 0.29.1 answers made again; tests in `IcaCredentialTest`, `IcaEndToEndTest`; `CHANGELOG.md`; `notes/step-640-binding-keeps-maps.md`, `NOTES.md`.
- Measured: red before the change; two mutations caught; the new file's bytes (`80`, `a0`); `c2patool` 0.29.1 (`Trusted`); corpus before/after (8,972 runs a side): only the new file; `composer check` (2,118 passed; Deptrac after moving the box lookup to `Verifier`). / Reasoned: how `c2pa-rs` 0.92.1 compares (typed `SignerPayload`, unknown fields dropped), from its source; that `"role": []` breaks §5.2's CDDL, found while making the file.
- Decided by Maurice: build 640; push it.

## 2026-12-24 — Step 641: the minimums of §5.2's CDDL (SPEC-095 amendment 12)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, bouw 641", then "push 641".
- Produced: SPEC-095 amendment 12 (AC7); `src/Cawg/IdentityAssertion.php` (empty `sig_type`, `role`, `pad2` refused); `bin/make-ica-variants.php` with `ica-empty-role.png`, all ICA fixtures and `c2patool` 0.29.1 answers made again; tests in `IdentityEnvelopeTest`, `IcaEndToEndTest`; `CHANGELOG.md`, `docs/comparison.md`; `notes/step-641-cddl-minimums.md`, `NOTES.md`.
- Measured: `max-tstr-length` in the C2PA 2.5 specification's HTML (120 uses, no value); red before the change; four mutations caught; the test against `c2patool`'s answer for `no_hard_binding.jpg` caught a first version that made an empty `referenced_assertions` `cbor.invalid`; `c2patool` 0.29.1 on the new file (`Trusted`); corpus before/after (8,980 runs a side, no state moves); `composer check` (2,125 passed). / Reasoned: that `c2pa-rs`'s `hard_binding_missing` for an empty list is a deliberate choice (its own test file), so followed.
- Decided by Maurice: build 641; push it.

## 2026-12-24 — Step 642: SPEC-096 (the X.509 identity) as a draft
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "leg de volgende stap uit", then "ja, doe 642".
- Produced: `specs/SPEC-096-cawg-x509-identity.md` (draft), a row in `docs/milestones.md`, `notes/step-642-spec-096-draft.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on `C_with_CAWG_data.jpg` and the nine `validation_method` images, no settings (state and `cawg.*` codes); this verifier's answers on three of them. / Reasoned: from CAWG 1.4 §7.2, §8.2, §9.3.1 and `c2pa-rs` 0.92.1 `x509_status_remap.rs`: the scope, the criteria and seven open questions.
- Decided by Maurice: write the draft; open questions 1 and 5 as proposed (an untrusted X.509 signer keeps a file at `Valid`; a failure of the assertion makes it `Invalid`, where `c2patool` keeps `Valid`); push. Approval of the spec and the other questions still his.

## 2026-12-24 — Step 643: SPEC-096 approved
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, neem de andere voorstellen over en keur SPEC-096 goed".
- Produced: `specs/SPEC-096-cawg-x509-identity.md` (status approved, a status line under each question), `docs/milestones.md`, `notes/step-643-spec-096-approved.md`, `NOTES.md`.
- Measured: `php bin/spec-check.php` (it asked for a status line under each question of an approved spec). / Reasoned: nothing new.
- Decided by Maurice: SPEC-096 approved; open questions 2, 3, 4, 6 and 7 as proposed (1 and 5 in step 642).

## 2026-12-24 — Step 644: SPEC-096 build 1, the X.509 identity's status codes and run-time files
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 643 en bouw 644".
- Produced: `src/Report/StatusCode.php` (twenty codes), `tests/Fixtures/api/public-surface.txt`; `bin/make-x509-identity-variants.php`; `tests/Fixtures/x509/` (three files, two roots, two settings, README) and `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509StatusCodeTest.php`, `X509FixturesTest.php`; counts and kind loops in `ApiSurfaceTest`, `CertificateProfileCheckTest`, `DataHashCheckTest`, `HashedUriCheckTest`, `ReportTest`; `CHANGELOG.md`; `notes/step-644-x509-codes-and-files.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 writes a `cawg.x509.cose` identity from its `cawg_x509_signer` setting (probe, then the script); its answers on the three files under both settings; this verifier's refusal on them; red before green (21 of 22, 11 of 11); one mutation caught; `composer check` (2,158 passed). / Reasoned: the kinds from CAWG 1.4 §7.2 and §8.2.2.4; which codes to leave out from SPEC-096's scope and decision 2.
- Decided by Maurice: push 643; build 644.

## 2026-12-24 — Step 645: SPEC-096 build 2, the X.509 identity's signature and algorithm
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 644 en bouw 645".
- Produced: `src/Cawg/X509IdentityCheck.php`, `src/Verifier/Verifier.php` (the check wired beside the ICA one); `bin/make-x509-identity-variants.php` (two altered files, all files made again) and `tests/Fixtures/x509/`, `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509SignatureTest.php`, `X509FixturesTest.php`; `CHANGELOG.md`, `docs/comparison.md`; `notes/step-645-x509-signature.md`, `NOTES.md`.
- Measured: the identity signature over `signer_payload` as held, on 11 files (a probe in scratch); `c2patool` 0.29.1 on the two altered files (`mismatch`, `Valid`); red before green (15 of 18); four mutations caught; corpus before/after (9,010 runs a side, 13 files gain codes, no state moves); `composer check` (2,176 passed). / Reasoned: a COSE_Sign1 that cannot be read, has no chain or whose payload bytes cannot be found is a mismatch, since §8.2.2.1 names no other code and the assertion must not pass.
- Decided by Maurice: push 644; build 645.

## 2026-12-24 — Step 646: SPEC-096 build 3, the X.509 identity's trust, validity and outcome
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 645 en bouw 646".
- Produced: `src/Cawg/X509IdentityCheck.php` (trust, validity, outcome, `unvalidated()`), `src/Cawg/IdentityRefusal.php` (lifted for X.509), `src/Report/ValidationResult.php` (`credential.untrusted` keeps `Valid`), `src/Verifier/Verifier.php`; `bin/make-x509-identity-variants.php` (four files, two settings) and the regenerated `tests/Fixtures/x509/`, `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509TrustTest.php`; moved with the lifted refusal: `X509FixturesTest`, `IdentityEnvelopeTest`, `IdentityRefusalTest`, `VerifierTest`, `CrJsonIngredientReferenceTest`, `tests/Pest.php`; `CHANGELOG.md`, `docs/comparison.md`; `notes/step-646-x509-trust.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 signing with and judging an emailProtection, a no-AKI and an expired certificate, a crossed and a `trust_config` setting; red before green (24 of 26); six mutations caught; which file moved the crJSON count from 48 to 49 (lists before and after); corpus before/after (9,034 runs a side, two files `Invalid` → `Valid`); `composer check` (2,202 passed). / Reasoned: that a `"cawg"` entry's `trust_config` should not widen the EKU (CAWG 1.4 §8.2.4 names documentSigning; `c2patool` agrees), and that `inside_validity` is issued only without a trusted time stamp, as §8.2.2.4 defines it.
- Decided by Maurice: push 645; build 646.

## 2026-12-24 — Step 647: SPEC-096 build 4, the interim S/MIME trust model
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 646 en bouw 647".
- Produced: pushed step 646; `src/Trust/CertificateExtensions.php` (`policiesOf()`), `src/Cawg/X509IdentityCheck.php` (the interim model in `trust()`, `interimRefusal()`); `bin/make-x509-identity-variants.php` (two S/MIME files) and the regenerated `tests/Fixtures/x509/`, `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509InterimTest.php`; `tests/Fixtures/x509/README.md`, `CHANGELOG.md`, `docs/comparison.md`; `notes/step-647-x509-interim.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 signing with and judging a sponsor-validated and a mailbox-validated S/MIME certificate (`Trusted` / `Valid` under the `"cawg"` anchor); red before green (7 of 9); seven mutations caught; corpus before/after (9,046 runs a side, no state moves, ten reports differ in explanation or at the fixed clock); `composer check` (2,211 passed, 1 skipped); `pest --parallel` before the push of 646 (2,202 passed). / Reasoned: from `c2pa-rs` 0.92.1's `crypto/cose/cawg.rs`, that it ends the interim model at 31 March 2027 (CAWG 1.3) and refuses a doubled or broken certificatePolicies; that "on or before" includes 23:59:59; that the manifest's time stamp establishes when the identity assertion existed.
- Decided by Maurice: push 646; build 647.

## 2026-12-24 — Step 648: SPEC-096 build 5, the X.509 identity's own time stamp
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 647 en bouw 648".
- Produced: pushed step 647; `src/Cawg/X509IdentityCheck.php` (`timeStamp()`, the time order own stamp / manifest stamp / validation time, `unvalidated()` now `rVals` only), `deptrac.yaml` (Cawg may use Timestamp); `bin/make-x509-identity-variants.php` (a throw-away TSA, `xiGrow`, `xiWithHeader`, five files, the setting `x509-cawg-tsa`) and the regenerated `tests/Fixtures/x509/`, `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509TimeStampTest.php`; `tests/Unit/Cawg/X509TrustTest.php` (the refusal test moves with the lifted refusal); `tests/Fixtures/x509/README.md`, `CHANGELOG.md`, `docs/comparison.md`; `notes/step-648-x509-time-stamp.md`, `NOTES.md`.
- Measured: that `c2patool` 0.29.1 writes no identity time stamp (`c2pa-rs` 0.92.1 drops `tsa_url` for the CAWG signer; its reserve is 1,024 bytes beyond signature and certificates); token sizes (1,185 and 948 bytes against `pad1`'s 799; the claim signature's `pad` 996); `c2patool` on the five files under five settings (the same codes as here); the generator's own hash fault caught by `c2patool` and corrected; red before green (9 of 9; two assertions added after the code, each seen red under its mutation); six mutations caught; corpus before/after (9,076 runs a side, only the new files differ); `composer check` (2,221 passed, 1 skipped); `pest --parallel` before the push of 647 (2,211 passed). / Reasoned: that the manifest's time stamp gets no `cawg.x509.time_stamp.*` code (§8.2.2.2.2 ties them to a token over the identity's signature), where `c2pa-rs` gives `.trusted` and `.validated` for it; not measured, left for the closing step.
- Decided by Maurice: push 647; build 648.

## 2026-12-24 — Step 649: SPEC-096 build 6, the X.509 identity's revocation
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 648 en bouw 649".
- Produced: pushed step 648; `src/Trust/OcspCheck.php` (`readings()`, `REASON_REMOVE_FROM_CRL` public), `src/Cawg/X509IdentityCheck.php` (`revocation()`, the second walk with `rVals` in `trust()`, `rVals()`, `unvalidated()` removed), `src/Cawg/IdentityRefusal.php` (no refusal for an X.509 identity's signature), `src/Verifier/Verifier.php` (the store's certificate-status responses passed); `bin/make-x509-identity-variants.php` (`xiOcsp`, eight files, one response alone) and the regenerated `tests/Fixtures/x509/`, `tests/Fixtures/c2patool/x509/`; `tests/Unit/Cawg/X509RevocationTest.php`; `tests/Unit/Cawg/X509TrustTest.php`, `X509InterimTest.php`, `X509TimeStampTest.php` (`ocsp.skipped` in the expected codes, the `rVals` refusal tests gone); `tests/Fixtures/x509/README.md`, `CHANGELOG.md`, `docs/comparison.md`; `notes/step-649-x509-revocation.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on the eight files under five settings (`Trusted` under the `"cawg"` anchor, the revoked ones included, no `cawg.x509.ocsp.*` code); the 16 older files after regeneration (80 of 80 runs the same state and codes); red before green (9 of 9; three tests added after the code, each seen red under its mutation); eight mutations caught; corpus before/after (9,130 runs a side, no state moves, 31 files gain only `cawg.x509.ocsp.skipped`); `composer check` (2,232 passed, 1 skipped); `pest --parallel` before the push of 648 (2,221 passed). / Reasoned: from `c2pa-rs` 0.92.1 (`rVals` read only in `crypto/cose/ocsp.rs`), that it checks no revocation of a CAWG identity; three readings of §8.2.2.3.1, each failing closed (a revocation stands once made and is judged at the validation time without a time stamp; revoked wins over good; a revocation after the attested time is none at signing).
- Decided by Maurice: push 648; build 649; on 2026-12-25, the three readings of §8.2.2.3.1 as built, and push 649.

## 2026-12-26 — Step 650: SPEC-096 build 7, closed
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, neem de drie lezingen over en push 649", then "ja, bouw 650".
- Produced: pushed step 649 (its note and log entry recording the three readings confirmed); `tests/Unit/Cawg/X509BoundsTest.php`; `tests/Unit/Cawg/X509SignatureTest.php` (decision 6, amendment 1); `specs/SPEC-096-cawg-x509-identity.md` (amendment 1, status `implemented`, Traceability); `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-650-x509-closing.md`, `NOTES.md`.
- Measured: a scratch walker over the held `signer_payload` of every `cawg.x509.cose` identity (`C_with_CAWG_data.jpg`, seven `validation_method/` images, the 24 files of `tests/Fixtures/x509/`): none is core deterministic, each with `referenced_assertions` before `sig_type`; `c2patool` 0.29.1's answers on file: no `cawg.x509.time_stamp.*` code for the manifest's time stamp; the seven bounds tests green at once, each seen red under a mutation of the identity's use of the bound (five mutations, one first placed at the wrong line and moved); `composer check` (2,240 passed, 1 skipped); `pest --parallel` before the push of 649 (2,232 passed). / Reasoned: from `c2pa-rs` 0.92.1 (`x509_credential_holder.rs`, `x509_signature_verifier.rs`) that it signs and verifies over its own re-encoding, so a truly deterministic identity would fail there and validate here; that an `rVals` over its bounds is read as SPEC-030 AC10 reads a claim's.
- Decided by Maurice: the three readings of §8.2.2.3.1 as built; push 649; build 650; not to refuse a `signer_payload` that is not core deterministic (SPEC-096 amendment 1); on 2026-12-27, an `rVals` over its bounds as `cawg.x509.ocsp.skipped` (amendment 1), and push 650.

## 2026-12-27 — Step 651: SPEC-095 amendment 13, the ICA's own time stamp
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, neem rVals als skipped over en push 650", "ja, leg de volgende stap uit", then "ja, bouw 651 met punt 1 streng".
- Produced: pushed step 650; `src/Cawg/IcaCredentialCheck.php` (`timeStamp()`, the time in the validity comparison, `credential_valid` beside a success, the `sigTst2` refusal lifted), `src/Report/StatusCode.php` (two codes), `src/Verifier/Verifier.php` (the settings passed); `bin/make-ica-variants.php` (a throw-away TSA, five files, `ica-listed-tsa.settings.json`) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaTimeStampTest.php`; `IdentityRefusalTest.php`, `IcaTrustTest.php`, `ApiSurfaceTest.php`, `ReportTest.php`, `HashedUriCheckTest.php`, `DataHashCheckTest.php`, `CertificateProfileCheckTest.php`, `tests/Fixtures/api/public-surface.txt`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 13, AC16), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-651-ica-time-stamp.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on the five files under three settings (any TSA trusted; a v1 `sigTst` `.invalid`); red before green (9 of 10; the v1 test green at once, red under its mutation); six mutations caught; corpus before/after (9,170 runs a side, no state moves, nine files differ in text); `composer check` (2,247 passed, 1 skipped); `pest --parallel` before the push of 650 (2,240 passed). / Reasoned: from `c2pa-rs` 0.92.1 (`ica_signature_verifier.rs`) that it validates the ICA's token under a pass-through trust policy.
- Decided by Maurice: `rVals` over its bounds as `skipped` (SPEC-096 amendment 1); push 650; build 651; a TSA not trusted is `cawg.ica.time_stamp.invalid` (strict).

## 2026-12-28 — Step 652: SPEC-095 amendment 14, the ICA's revocation status
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 651 en leg 652 uit", then "ja, bouw 652".
- Produced: pushed step 651; `src/Cawg/IcaCredentialCheck.php` (`revocation()`, `unvalidated()` removed), `src/Cawg/IdentityRefusal.php` (no credential refusal left), `src/Report/StatusCode.php` (two codes); `bin/make-ica-variants.php` (a `credentialStatus` entry, two files) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaRevocationTest.php`; `IdentityRefusalTest.php`, `IcaTrustTest.php`, `ApiSurfaceTest.php`, `CertificateProfileCheckTest.php`, `tests/Fixtures/api/public-surface.txt`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 14, AC17), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-652-ica-revocation-status.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 651 (2,247 passed); CI on 651 green; `c2patool` 0.29.1 on the two files under three settings (`Trusted`, `credential_valid`, the status ignored); red before green (11 tests); six mutations, five caught at once, the sixth after the test checked the explanation; corpus before/after (9,186 runs a side, no state moves, two files differ in text) and the ICA files at a 2030 clock; `composer check` (2,256 passed, 1 skipped). / Reasoned: from `c2pa-rs` 0.92.1 (`ica_signature_verifier.rs`, "TO DO (CAI-7993)") that it checks no revocation; the text of §8.1.5.2.7 read from the CAWG 1.4 source.
- Decided by Maurice: push 651; build 652 as proposed (no fetching; `unavailable` or `unsupported`, both failures; a status list from the caller is the next step).

## 2026-12-28 — Step 653: SPEC-095 amendment 15, a bitstring status list checked
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 652 en leg 653 uit", then "ja, bouw 653 met de drie voorstellen".
- Produced: pushed step 652; `src/Cawg/BitstringStatusList.php` (new), `src/Cawg/IcaCredentialCheck.php` (the lists taken, the issuer's keys kept, `revocation()` asks the list and stops after `revoked`; `coseSign1()`, `bstr()`, `dateTime()` shared), `src/Report/StatusCode.php` (two codes); `composer.json` (`ext-zlib` suggested), `README.md`; `tests/Unit/Cawg/IcaStatusListTest.php`; `ApiSurfaceTest.php`, `CertificateProfileCheckTest.php`, `ReportTest.php`, `HashedUriCheckTest.php`, `DataHashCheckTest.php`, `tests/Fixtures/api/public-surface.txt`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 15, AC18), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-653-ica-status-list.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 652 (2,256 passed); red before green (38 tests); `gzdecode()`'s `max_length` on PHP 8.5.12 (a limit of 99 returned 100 bytes); 13 mutations, twelve caught at once, the issuer check after a test was added; corpus before/after (9,186 runs a side, no state moves, one file differs in an explanation); `composer check` (2,294 passed, 1 skipped). / Reasoned: W3C Bitstring Status List 1.0 (Recommendation, 15 May 2025) §2, §3.2, §3.6 read through a fetch; no reference implementation to compare with, as `c2pa-rs` checks no revocation.
- Decided by Maurice: push 652; build 653 with the three proposals (GZIP through `ext-zlib`, suggested; the credential's own issuer only; a list outside its validity is `unavailable`).

## 2026-12-28 — Step 654: SPEC-095 amendment 16, the way to give a status list
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 653 en leg 654 uit", then "ja, bouw 654 met de URL door de aanroeper genoemd".
- Produced: committed and pushed step 653; `src/Trust/TrustSettings.php` (`withStatusLists()`, `$statusLists`, two bounds), `src/Cli/Command.php` (`--status-list`), `src/Verifier/Verifier.php` (the lists passed), `src/Cawg/BitstringStatusList.php` (a list's `id` must be its URL; the bound from the settings); `bin/make-ica-variants.php` (two status lists) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaStatusFileTest.php`; `IcaStatusListTest.php`, `CommandTest.php`, `ApiSurfaceTest.php`, `tests/Fixtures/api/public-surface.txt`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 16, AC19), `specs/SPEC-019-command-line.md` (amendment 6, AC19), `README.md`, `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-654-status-list-way-in.md`, `NOTES.md`.
- Measured: `composer check` and `pest --parallel` before the push of 653 (2,294 passed); red before green (the file test did not load, then eight command-line tests failed); ten mutations, all caught; the 42 regenerated `c2patool` 0.29.1 answers keep their states and codes; corpus before/after (9,202 runs a side, no state moves, no report differs); `composer check` (2,317 passed, 1 skipped). / Reasoned: W3C Bitstring Status List 1.0 §2.2 (a list's `id` "MAY" match), so a list without `id` is taken as named.
- Decided by Maurice: push 653; build 654 with the URL named by the caller.

## 2026-12-28 — Step 655: SPEC-095 amendment 17, an identity that references another identity
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 654 en leg de volgende stap uit", then "ja, bouw 655".
- Produced: pushed step 654; `src/Cawg/IdentityRefusal.php` (the refusal for a reference to another identity assertion lifted); `bin/make-ica-variants.php` (two placeholders, `icReplaceTwo()`, `icResign()`, three files) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaIdentityReferenceTest.php`; `IdentityRefusalTest.php`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 17, AC20), `specs/SPEC-096-cawg-x509-identity.md` (amendment 2), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-655-identity-references-identity.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 654 (2,317 passed); the CAWG 1.4 source read (`assertion-definition/overview.adoc`, `validating/validation-method.adoc`, `status-codes.adoc`); `c2patool` 0.29.1 on the three files under three settings; red before green (5 tests); one mutation caught; the 42 regenerated answers keep their states and codes; corpus before/after (9,226 runs a side, no state moves); `composer check` (2,320 passed, 1 skipped). / Reasoned: a cycle needs a SHA-2 fixed point, so it cannot match the claim (falsified with a crafted cycle); from `c2pa-rs` 0.92.1 `signer_payload.rs` that it looks a reference up in its own claim only and does not compare `alg`.
- Decided by Maurice: push 654; build 655 as proposed.

## 2026-12-28 — Step 656: SPEC-095 amendment 18, a reference's `alg` compared
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 655 en leg de alg-vergelijking uit", then "ja, bouw 656 met de letterlijke vergelijking".
- Produced: pushed step 655; `src/Cawg/IdentityEnvelopeCheck.php` (`alg` compared as written, named in the explanation); `tests/Unit/Cawg/IdentityEnvelopeTest.php` (five cases, helper `spec095EnvelopeWithAlg()`); `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 18, AC7), `specs/SPEC-096-cawg-x509-identity.md` (amendment 3), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-656-reference-alg.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 655 (2,320 passed); a scratch probe over the corpus (83 references whose `url` the claim lists, `alg` absent on both sides in all); red before green (3 tests); two mutations caught (comparing only when both are present; filling an absent `alg` with sha256); corpus before/after (9,226 runs a side, nothing moves); `composer check` (2,325 passed, 1 skipped). / Reasoned: from `c2pa-rs` 0.92.1 `signer_payload.rs` that the comparison is commented out as open work; that matching hash bytes bind the assertion whatever `alg` says, so this closes no wrong `Valid`.
- Decided by Maurice: push 655; compare `alg` as written, not by meaning.

## 2026-12-28 — Step 657: SPEC-095 amendment 19, an identity that references an ingredient's assertion
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 656 en leg 657 uit", then "ja, bouw 657".
- Produced: pushed step 656; `src/Cawg/IdentityEnvelopeCheck.php` (the claims of the manifests reached through ingredients), `src/Cawg/IdentityRefusal.php` (the refusal for another manifest lifted), `src/Verifier/Verifier.php` (passes them); `bin/make-ica-variants.php` (`icSignPlain()`, `icSignWithParent()`, `icReplace(more:)`, four files) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaIngredientReferenceTest.php`; `IdentityRefusalTest.php`, `X509TrustTest.php`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 19, AC21), `specs/SPEC-096-cawg-x509-identity.md` (amendment 4), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-657-identity-references-ingredient.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 656 (2,325 passed); CAWG 1.4 `validation-method.adoc` read; a scratch probe over the corpus (one identity references another manifest: `extra_assertion_claim_v1.jpg`, a manifest not in the store); `c2patool` 0.29.1 on the four files under three settings (mismatch on all, `Valid`); red before green (6 tests); three mutations caught; the 51 regenerated answers keep their states and codes; corpus before/after (9,258 runs a side, no state moves); `composer check` (2,330 passed, 1 skipped). / Reasoned: from `c2pa-rs` 0.92.1 `signer_payload.rs` that a reference is looked up in the identity's own claim only; that the ingredient need not be valid, as the identity's own signature covers the hash it names.
- Decided by Maurice: push 656; build 657 as proposed.

## 2026-12-28 — Step 658: SPEC-095 amendment 20, the specific hard binding
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 657 en leg 658 uit", then "ja, bouw 658".
- Produced: pushed step 657; `src/Cawg/IdentityEnvelopeCheck.php` (specific vs other hard binding), `src/Hash/HardBindings.php` (`uris()`), `src/Manifest/UpdateManifestCheck.php` (`bindingManifest($from)`), `src/Verifier/Verifier.php`, `src/Report/StatusCode.php` (`cawg.identity.hard_binding_incorrect`); `bin/make-ica-variants.php` (`icSignUpdate()`, `icReplace(hardBinding:)`, five files) and the regenerated `tests/Fixtures/ica/`, `tests/Fixtures/c2patool/ica/`; `tests/Unit/Cawg/IcaHardBindingTest.php`; `tests/Fixtures/api/public-surface.txt`, `ApiSurfaceTest.php`, `CertificateProfileCheckTest.php`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 20, AC22), `specs/SPEC-096-cawg-x509-identity.md` (amendment 5), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-658-specific-hard-binding.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 657 (2,330 passed); C2PA 2.4 §15.12 read from the spec; `c2patool --update` writes an update manifest with the placeholder and no hard binding (probe); `c2patool` 0.29.1 on the five files under three settings; red before green (2 tests; two others pinned behaviour of 657); four mutations caught, one only after a fifth file; the 63 regenerated answers keep their states and codes; corpus before/after (9,298 runs a side, no state moves); `composer check` (2,335 passed, 1 skipped). / Reasoned: §15.12 applied to the identity's own manifest, also when that is an ingredient's; that `c2pa-rs` does not match an absolute reference against a relative claim entry (its prefix is stripped on the claim side only).
- Decided by Maurice: push 657; build 658 as proposed.

## 2026-12-28 — Step 659: SPEC-095 amendment 21, no identity assertion refused any more
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 658 en leg 659 uit"; then "wat moet er nog allemaal, we zijn al een tijd bezig" (an overview of the CAWG work left was given); then "ja, inkorten zonder schema, bouw 659".
- Produced: pushed step 658; `src/Cawg/IdentityEnvelopeCheck.php` (`SIG_TYPES`, `sig_type.unknown`), `src/Cawg/IdentityRefusal.php` removed, `src/Verifier/Verifier.php`, `src/Report/StatusCode.php` (`cawg.identity.sig_type.unknown`); `tests/Unit/Cawg/IdentityRefusalTest.php` rewritten; `tests/Unit/Verifier/IngredientManifestCheckTest.php`, `VerifierTest.php`; `tests/Fixtures/api/public-surface.txt`, `ApiSurfaceTest.php`, `CertificateProfileCheckTest.php`; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 21, AC23), `specs/SPEC-096-cawg-x509-identity.md` (amendment 6), `specs/SPEC-013-verifier.md` (amendment 30), `specs/SPEC-021-ingredient-validation.md` (amendment 10), `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-659-no-identity-refused.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 658 (2,335 passed); CAWG 1.4 `validation-method.adoc` §7.1 read; `c2patool` 0.29.1's answer on `invalid_sig_type.jpg` read; a scratch probe of the `sig_type`s in the corpus; red before green (4 tests); two mutations caught; corpus before/after (9,298 runs a side, no state moves); `composer check` (2,324 passed, 1 skipped). / Reasoned: that the refusal beside `cbor.invalid` added nothing; that the schema check is RECOMMENDED and its fields are checked one by one.
- Decided by Maurice: push 658; shorten the remaining CAWG work and leave out the JSON schema check of §8.1.5.2.8; build 659.

## 2026-12-28 — Step 660: SPEC-097 drafted, who signed in the report
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 659 en leg de identiteit in het rapport uit", then "ja, schrijf SPEC-097 zo als concept".
- Produced: pushed step 659; `specs/SPEC-097-cawg-identity-in-report.md` (draft); `notes/step-660-spec-097-draft.md`, `NOTES.md`.
- Measured: `pest --parallel` before the push of 659 (2,324 passed); CAWG 1.4 `validating.adoc` §8.1.5.4 and `tech.adoc` (the verified identity fields) read; `c2patool` 0.29.1's recorded answers for an ICA, an X.509 and a failing identity read; this verifier's CLI output for `ica-ed25519.png` and `x509-es256.png`. / Reasoned: that content without a state misleads a caller that shows only the name.
- Decided by Maurice: push 659; draft SPEC-097 with three build steps and a failing identity shown in the JSON.

## 2026-12-28 — Step 661: SPEC-097 approved, an ICA credential in the JSON report
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "ja, keur SPEC-097 goed, push 660 en bouw 661"; after a measurement contradicted AC1, "ja, toon de credential zoals ondertekend en bouw 661".
- Produced: pushed step 660; `specs/SPEC-097-cawg-identity-in-report.md` (approved, amendment 1, open questions given a status); `src/Cawg/IcaCredentialCheck.php` (`shownCredential()`), `src/Verifier/VerificationReport.php` (`withIdentities()`); `tests/Unit/Verifier/IdentityReportTest.php`; `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-661-ica-in-report.md`, `NOTES.md`.
- Measured: `c2pa-rs` 0.92.1 `ica_credential.rs` read (the credential parsed into its own types); `c2patool` 0.29.1's recorded `data` against ours over the run-time ICA files (equal in 18 once ours is put in `c2pa-rs`'s form); red on purpose after the rewrite (three mutations caught); JSON report before/after over 1,294 corpus files (only identity `data` moves, in 48); `composer check` (2,341 passed, 1 skipped). / Reasoned: that the credential as signed is the content, and a rebuilt `c2pa-rs` form would drop what an issuer adds.
- Decided by Maurice: approve SPEC-097 with the five proposals; push 660; show the credential as signed (amendment 1).

## 2026-12-28 — Step 662: an X.509 identity in the JSON report
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 661 en bouw 662".
- Produced: pushed step 661; `src/Verifier/SignatureInfo.php` (new, internal; the claim signer's `signature_info` moved there from `Verifier`), `src/Verifier/VerificationReport.php`, `src/Verifier/Verifier.php`; `specs/SPEC-097-cawg-identity-in-report.md` (amendment 2); `tests/Unit/Verifier/IdentityReportTest.php`; `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-662-x509-in-report.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1's recorded `data` for the run-time X.509 files (`signature_info` + `signer_payload` in 22, raw in the 2 whose own signature fails); red first (11 tests); four mutations, one survived until a test with a sound X.509 signature under another `sig_type` was added; JSON report before/after over 1,294 corpus files, which found a bug (the manifest replaced by the identity's data, 41 files) that was fixed and pinned by a test; after the fix only identity `data` moves, in 32; `composer check` (2,355 passed, 1 skipped). / Reasoned: that AC3's "as in `c2patool`" does not hold for a failing X.509 identity and is read as "as AC2 describes" (amendment 2).
- Decided by Maurice: none (amendment 2 records a measured fact; the behaviour is AC3's).

## 2026-12-28 — Step 663: who signed, with a state per identity
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 662 en bouw 663".
- Produced: pushed step 662; `src/Verifier/IdentityReport.php`, `src/Verifier/VerifiedIdentity.php` (new, in the contract), `src/Verifier/IdentityReports.php` (new, internal), `src/Verifier/VerificationReport.php` (`identities()`), `src/Verifier/Verifier.php`; `specs/SPEC-097-cawg-identity-in-report.md` (amendment 3); `tests/Unit/Verifier/IdentityReportTest.php`, `tests/Unit/ApiSurfaceTest.php`, `tests/Fixtures/api/public-surface.txt`, `bin/api-check.php`; `README.md`, `CHANGELOG.md`, `docs/comparison.md`, `docs/milestones.md`; `notes/step-663-identities.md`, `NOTES.md`.
- Measured: the statuses each identity's checks give, per file (`ica-ed25519-pixel.png` without settings shows `cawg.ica.untrusted_issuer` alone though the content changed); red first (17 tests); six mutations, all caught; `identities()` over the corpus at clock 2030-01-01 with no settings, the ICA list and the CAWG X.509 anchor (276 identities, none `Trusted` or `Valid` in a file whose C2PA validation failed, after a probe filter that wrongly counted `signingCredential.untrusted` was corrected); the JSON report before/after over 1,294 files (unchanged); `composer check` (2,381 passed, 1 skipped). / Reasoned: amendment 3, AC5 read with SPEC-096 Q1.
- Decided by Maurice: none (amendment 3 follows SPEC-096 Q1 and AC5).

## 2026-12-28 — Step 664: SPEC-097 implemented
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 663 en bouw 664".
- Produced: pushed step 663; `specs/SPEC-097-cawg-identity-in-report.md` (implemented, Traceability), `specs/SPEC-007-claim-and-manifest.md` (amendment 15), `README.md` (section "Who signed: CAWG identities"), `docs/milestones.md`; `notes/step-664-spec-097-implemented.md`, `NOTES.md`.
- Measured: the README example run against `tests/Fixtures/ica/ica-ed25519.png` and `tests/Fixtures/x509/x509-es256.png` (both `Trusted`, the web site listed); `php bin/spec-check.php`; `composer check`. / Reasoned: that SPEC-007's JSON-view rule needs an amendment naming SPEC-097 for identity data.
- Decided by Maurice: none.

## 2026-12-28 — Step 665: CAWG training-mining and metadata, read
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 664 en leg training-mining uit"; then "ja, alleen documenteren in 665".
- Produced: pushed step 664; `docs/comparison.md`, `docs/milestones.md`; `notes/step-665-cawg-training-mining-metadata.md`, `NOTES.md`.
- Measured: read CAWG Training and Data Mining Assertion 1.1 and CAWG Metadata Assertion 1.1 (tag `v1.1-final` of each repository); C2PA 2.4 §15.10.3.2.4; `c2pa-rs` 0.92.1 (`assertions/metadata.rs`, `claim/claim_verify.rs` `verify_metadata`, `assertions/labels.rs` `METADATA_LABEL_REGEX`); the corpus (4 files with `cawg.training-mining`, 5 with `c2pa.metadata`, 2 with the C2PA 1.4 `c2pa.training-mining`, none with `cawg.metadata`); our JSON against `c2patool` 0.29.1's for `C_with_CAWG_data.jpg`. / Reasoned: that inventing a check would depart from the specification and from `c2pa-rs`.
- Decided by Maurice: document only; no `trainingMining()` accessor.

## 2026-12-28 — Step 666: the second issuer list of CAWG §8.1.5.1
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 665 en leg §8.1.5.1 uit"; then "ja, leg amendment 22 vast in 666".
- Produced: pushed step 665; `specs/SPEC-095-cawg-identity-claims-aggregation.md` (amendment 22, the out-of-scope line), `docs/comparison.md`, `docs/milestones.md`; `notes/step-666-second-issuer-list.md`, `NOTES.md`.
- Measured: read CAWG 1.4 §8.1.5.1 and §8.1.5.2.3; `c2pa-rs` 0.92.1 `identity/claim_aggregation/ica_signature_verifier.rs` (`check_issuer_trust`: `trusted_ica_issuers` only, fragment stripped); our `IcaCredentialCheck` (exact comparison, an issuer with `#` is not a DID). / Reasoned: that CAWG 1.4 defines no tracing mechanism, and that its absence only trusts fewer issuers.
- Decided by Maurice: record the second list as not built (SPEC-095 amendment 22).

## 2026-12-28 — Step 666 pushed, the CAWG review, step 667
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 666 en start de review met drie reviewers"; then "ja, neem de voorstellen over en leg de onterechte Trusted uit"; then "ja, bouw 667".
- Produced: pushed step 666; a review of all CAWG code by three fresh subagents (wrong Trusted/Valid; crashes and hostile input; the letter of CAWG 1.4 against the code), each finding re-checked here; step 667: `src/Verifier/Verifier.php` (the §9.4.6 flag per manifest), `bin/make-ica-variants.php` and `bin/make-x509-identity-variants.php` (seven new files), the ICA and X.509 fixtures and `c2patool` answers regenerated, `tests/Unit/Cawg/IdentityIngredientFailureTest.php`, `tests/Fixtures/x509/README.md`; SPEC-095 amendment 23, SPEC-096 amendment 7; `CHANGELOG.md`, `docs/comparison.md`; `notes/step-667-identity-per-manifest.md`, `NOTES.md`.
- Measured: the reviewer's probe re-run here and the fault rebuilt with repository files (`claimSignature.mismatch` and `assertion.hashedURI.mismatch` acknowledged, identity `Trusted`); `c2patool` 0.29.1 on the new files (`Trusted`, the acknowledged failure dropped); the 198 earlier `c2patool` answers for ICA and X.509 (state and `cawg.*` codes unmoved); red first (4 tests); four mutations, all caught; the corpus before/after, 3,903 runs a side at clock 2030-01-01 with three settings (no state moves; only the new files' identities); `composer check` (2,391 passed, 1 skipped). / Reasoned: that §9.4.6 speaks of the manifest the identity sits in.
- Decided by Maurice: the review's proposals for its spec-letter findings (network_traffic_blocked beside the unavailable codes; §7.2 outcome codes for ICA after measuring `c2patool`; `cawg.identity.credential_revoked` beside the ICA code; X.509 success codes withheld when the C2PA validation failed; every bad verifiedIdentities entry named; a revoked X.509 intermediate `Invalid`), each to be built as its own step; build 667.

## 2026-12-28 — Step 667 pushed, step 668
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 667 en leg 668 uit"; then "ja, bouw 668".
- Produced: pushed step 667; step 668: `src/Verifier/Verifier.php` (an identity's own manifest's trusted time), `bin/make-ica-variants.php` and `bin/make-x509-identity-variants.php` (four new files; `xiAlter` takes the assertion's label), the ICA and X.509 fixtures and `c2patool` answers regenerated, `tests/Unit/Cawg/IdentityIngredientTimeStampTest.php`, `tests/Fixtures/x509/README.md`; SPEC-095 amendment 24, SPEC-096 amendment 8; `CHANGELOG.md`, `docs/comparison.md`; `notes/step-668-identity-own-time-stamp.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 on the new files (`cawg.ica.valid_from.invalid` for the ICA one; `cawg.x509.time_stamp.trusted` and `credential.trusted` for the X.509 one); the 225 earlier `c2patool` answers for ICA and X.509 unmoved; red first (2 tests); two mutations, one surviving until the explanation was pinned; the corpus before/after at clock 2030-01-01 (3,915 runs a side at three settings: nothing moves; 2,610 at the two TSA settings: only the two new files); `composer check` (2,396 passed, 1 skipped). / Reasoned: that the explanation of step 668 was wrong to say `c2patool` gives no CAWG code for an identity in an ingredient; measured, it does.
- Decided by Maurice: build 668.

## 2026-12-28 — Step 668 pushed, review findings 2 to 6 (steps 669 to 673)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 668 en doe F2 tm F6".
- Produced: pushed step 668; step 669 (finding 2): `src/Verifier/Verifier.php`, `tests/Unit/Cawg/IdentityVerifyTrustTest.php`, SPEC-095 amendment 25, `CHANGELOG.md`, `docs/comparison.md`, `notes/step-669-verify-trust-issuer.md`, `NOTES.md`.
- Measured: `c2patool` 0.29.1 with `verify_trust` false (both CAWG lists still applied); red first (1 test); the corpus before/after, 5,220 runs a side (only the 32 runs with the list and trust off move, no file state); `composer check` (2,399 passed, 1 skipped).
- Decided by Maurice: build findings 2 to 6. That `verify_trust` false holds for the ICA list (one meaning for the setting, never `Trusted` with trust judging off) is my reading, put to him in the report after the step.
- Step 670 (finding 3): `src/Cawg/IcaCredentialCheck.php` (`shownCredential`), a test in `tests/Unit/Verifier/IdentityReportTest.php`, SPEC-097 amendment 4, `CHANGELOG.md`, `notes/step-670-credential-past-float-range.md`, `NOTES.md`. Measured: red first (1 test); a CBOR float already rendered as text (`ManifestStore`, `CrJsonValue`); `composer check` (2,400 passed, 1 skipped).
- Step 671 (finding 4): `src/Cawg/X509IdentityCheck.php` (`signerPayloadBytes` walks in place), `src/Cbor/CborDecoder.php` (`decodePrefix` takes a start offset), `tests/Unit/Cawg/X509SignerPayloadWalkTest.php`, SPEC-096 amendment 9, `CHANGELOG.md`, `notes/step-671-signer-payload-walk.md`, `NOTES.md`. Measured: the probe, 7.2 s before and 0.014 s after; red first (7.37 s against 1 s); `composer check` (2,402 passed, 1 skipped).
- Step 672 (finding 5): `src/Cawg/BitstringStatusList.php` (the list read once, `bits()`), `src/Cawg/IcaCredentialCheck.php`, a test in `tests/Unit/Cawg/IcaStatusListTest.php`, SPEC-095 amendment 26, `CHANGELOG.md`, `notes/step-672-status-list-once.md`, `NOTES.md`. Measured: finding 5 was reasoned in the review; reproduced here, 300 entries and a 2 MB list took 0.27 s for one credential; red first (0.279 s against 0.1 s); `composer check` (2,403 passed, 1 skipped).
- Step 673 (finding 6): `src/Cli/Command.php` (every read bounded), `tests/Unit/Cli/CommandBoundedReadTest.php`, SPEC-019 amendment 7, `CHANGELOG.md`, `notes/step-673-bounded-reads.md`, `NOTES.md`. Measured: `bin/c2pa-verify` with `/dev/zero` for `--settings`, `--trust-list`, `--did-document` and `--status-list`, exit 255 (memory exhausted, `memory_limit` 128M) before and exit 2 after; the test not run red, since the old code would exhaust the runner's memory; `composer check` (2,408 passed, 1 skipped).

## 2026-12-28 — Steps 669 to 673 pushed, the review's spec-letter items (steps 674 onward)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "push 669 tm 673 en doe S1 tm S6 en A3 en de fix".
- Produced: pushed steps 669–673; step 674 (S1): `src/Report/StatusCode.php`, `src/Cawg/IcaCredentialCheck.php`, `src/Cawg/BitstringStatusList.php` (`NOT_GIVEN`), `tests/Unit/Cawg/IdentityNetworkTrafficTest.php`, ten existing ICA tests updated to the new code, the API surface (305), SPEC-095 amendment 27, `CHANGELOG.md`, `notes/step-674-network-traffic-blocked.md`, `NOTES.md`.
- Measured: red first (2 tests); the corpus before/after, 3,915 runs a side (no state moves; the codes of six files, 18 runs); `pest --parallel` (2,414 passed, 1 skipped).
- Decided by Maurice: build S1 to S6, A3 and the printable() fix; the proposals for them were taken over earlier the same day.
- Step 675 (S2): `src/Cawg/IcaCredentialCheck.php` (the outcome), `src/Verifier/IdentityReports.php` (one rule for both kinds), 21 existing tests updated to the outcome codes, five cases in `tests/Unit/Verifier/IdentityReportTest.php`, SPEC-095 amendment 28, `CHANGELOG.md`, `docs/comparison.md`, `notes/step-675-ica-outcome.md`, `NOTES.md`. Measured: the 96 ICA `c2patool` answers (never an outcome code); red first (22 tests, the outcome absent); the corpus before/after, 3,915 runs a side (no file or identity state moves; 45 runs' codes); `pest --parallel` (2,417 passed, 1 skipped; one earlier run had one failure that two reruns did not repeat, the timing tests of steps 671 and 672 measured at 0.014 s and 0.005 s against bounds of 1 s and 0.1 s).
- Step 676 (S3): `src/Cawg/IcaCredentialCheck.php`, a test and seven updated expectations in `tests/Unit/Cawg/IcaStatusListTest.php` and `IcaStatusFileTest.php`, SPEC-095 amendment 29, `CHANGELOG.md`, `notes/step-676-ica-identity-revoked.md`, `NOTES.md`. Measured: red first (1 test); the corpus before/after, 3,915 runs a side (nothing moves); `pest --parallel` (2,418 passed, 1 skipped).
- Step 677 (S5): `src/Cawg/X509IdentityCheck.php` (`check()` filters, `checked()` holds the old body), `tests/Unit/Cawg/X509ManifestFailedTest.php`, one test in `X509TrustTest.php` turned to the new reading, SPEC-096 amendment 10, `CHANGELOG.md`, `notes/step-677-x509-failed-manifest.md`, `NOTES.md`. Measured: red first (3 tests); the corpus before/after, 3,915 runs a side (three files' codes, no state); `pest --parallel` (2,423 passed, 1 skipped).
- Step 678 (S6): `src/Cawg/IcaCredentialCheck.php`, a test in `tests/Unit/Cawg/IcaCredentialTest.php`, SPEC-095 amendment 30, `CHANGELOG.md`, `notes/step-678-verified-identities-named.md`, `NOTES.md`. Measured: red first (1 test); the corpus before/after, 3,915 runs a side (nothing moves); `pest --parallel` (2,424 passed, 1 skipped).
- Step 679 (A3): `src/Cawg/X509IdentityCheck.php`, the CA test in `tests/Unit/Cawg/X509RevocationTest.php` turned to the new reading, `tests/Fixtures/x509/README.md`, SPEC-096 amendment 11, `CHANGELOG.md`, `notes/step-679-revoked-ca.md`, `NOTES.md`. Measured: red first (1 test); the corpus before/after, 3,915 runs a side (one verdict: `x509-ocsp-ca.png` with `x509-cawg`, `Valid` to `Invalid`); `pest --parallel` (2,424 passed, 1 skipped).
- Step 680 (the minor finding): `src/Cawg/IdentityEnvelopeCheck.php` (`shownUrl`), a test in `tests/Unit/Cawg/IdentityEnvelopeTest.php`, SPEC-095 amendment 31, `CHANGELOG.md`, `notes/step-680-printable-url.md`, `NOTES.md`. Measured: red first (1 test); the corpus before/after, 3,915 runs a side (nothing moves); `composer check` (2,425 passed, 1 skipped).

## 2026-12-28 — Step 681, a time-stamp assertion's token coded for an X.509 identity
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: steps 674 to 680 pushed; explain the difference noted in step 668 and prepare 0.14.0; then "ja, bouw 681".
- Produced: `src/Cawg/X509IdentityCheck.php` (`mappedStamps`, a `$manifestStamps` argument), `src/Verifier/Verifier.php` (the tokens judged per manifest passed in), four tests in `tests/Unit/Cawg/IdentityIngredientTimeStampTest.php`, SPEC-096 amendment 12, `docs/comparison.md` (also a sentence on a revoked CA that step 679 had made stale), `CHANGELOG.md`, `notes/step-681-time-stamp-assertion-codes.md`, `NOTES.md`.
- Measured: CAWG 1.4 §8.2.2.2–§8.2.2.2.2 read at cawg.io/identity/1.4; `c2patool` 0.29.1's recorded answers for `x509-ingredient-stamped.png` (the two success codes with `x509-cawg-tsa`, none otherwise); red first (3 tests); the corpus before/after, 3,915 and 2,610 runs a side (five runs of that file move, no state); `pest --parallel` (2,429 passed, 1 skipped).
- Decided by Maurice: build 681 as proposed.

## 2026-12-29 — The second review after step 681, and its fixes (steps 682 onward)
- Model: Claude Opus 5.5, Claude Code CLI
- Asked: "kan je alle nieuwe code goed reviewen"; after the findings, "ja, bouw alles van W1 tot en met P2".
- Produced: a review of `git diff v0.13.2..HEAD -- src` by three independent subagents (fail-closed, hostile input, the letter of CAWG 1.4), each finding checked again before it was proposed; then one step per finding, below.
- Decided by Maurice: build W1 to P2 as proposed; S5 and P1 recorded only.
- Step 682 (W1): `src/Cawg/X509IdentityCheck.php` (the CA walk offered the certificate-status responses), a test in `tests/Unit/Cawg/X509RevocationTest.php`, SPEC-096 amendment 13, `CHANGELOG.md`, `notes/step-682-ca-from-certificate-status.md`, `NOTES.md`. Measured: red first (1 test); the corpus before/after, 3,915 and 2,610 runs a side (nothing moves); `composer check` (2,430 passed, 1 skipped).
- `NOTES.md` restored: from step 669 to step 682 the file held its last row only. A helper that appended the row opened the file for writing before reading it, so each step kept just its own row. The index as it stood after step 668 is put back, followed by the rows of steps 669 to 682, each taken from its own commit's diff. No other file was affected; `AI-LOG.md` had the same fault in step 682 only, before that commit was pushed, and was repaired in it. Measured: `git diff 571f9e75 -- NOTES.md` removes no line; `php bin/spec-check.php` OK.
- Step 683 (W2): `src/Verifier/Verifier.php` (`referencesFailed`), `bin/make-ica-variants.php` (`ica-ingredient-acknowledged.png`), the ICA fixtures and their `c2patool` 0.29.1 answers regenerated, a test in `tests/Unit/Cawg/IdentityIngredientFailureTest.php`, SPEC-095 amendment 32, `CHANGELOG.md`, `notes/step-683-identity-vouches-for-failed-manifest.md`, `NOTES.md`. Measured: the wrong `Trusted` reproduced on the new file; red first (2 tests); the corpus before/after, 3,918 and 2,612 runs a side (that file's identity only); the old ICA set against the new one under the new code (no state or identity moves); `pest --parallel` (2,432 passed, 1 skipped).
- Step 684 (W3): `src/Verifier/IdentityReports.php` (`failedManifests`), `src/Verifier/Verifier.php`, `tests/Unit/Cawg/IdentityManifestFailedTest.php`, SPEC-095 amendment 33, `CHANGELOG.md`, `notes/step-684-manifest-url-forms.md`, `NOTES.md`. Measured: red first (3 of 5 tests with the old rule in the new function); the corpus before/after, 3,918 and 2,612 runs a side (nothing moves); `composer check` (2,437 passed, 1 skipped).
- Step 685 (W4): `src/Cawg/X509IdentityCheck.php`, `tests/Unit/Cawg/X509ProtectedChainTest.php`, SPEC-096 amendment 14, `CHANGELOG.md`, `notes/step-685-protected-x5chain.md`, `NOTES.md`. Measured: red first (the `"x5chain"` case; label 33 unprotected was already refused); the corpus before/after, 3,918 and 2,612 runs a side (nothing moves). Reasoned: `c2pa-rs` 0.92.1 `cert_chain_from_sign1` read from its source; `pest --parallel` (2,439 passed, 1 skipped).
- Step 686 (R1): `src/Verifier/Verifier.php`, `src/Cawg/IdentityEnvelopeCheck.php`, `src/Cawg/BitstringStatusList.php`, `bin/make-many-identities.php`, `tests/Fixtures/cawg/many-identities.png` and `many-identities-claim.png` (byte for byte the reviewer's probes), `tests/Unit/Cawg/IdentityManyTest.php`, `tests/Fixtures/cawg/README.md`, SPEC-095 amendment 34, `CHANGELOG.md`, `notes/step-686-work-once-per-manifest.md`, `NOTES.md`. Measured: `/usr/bin/time` on both files at `v0.13.2`, before and after; the time split by temporary timers in a throw-away worktree (0.74 s below and hard binding, 1.36 s envelope claim entries); red first (2 tests: 4.3 s and 0.81 s against bounds of 0.5 s and 0.6 s); the corpus before/after, 3,924 and 2,616 runs a side (nothing moves); `pest --parallel` (2,441 passed, 1 skipped).
- Step 687 (T1): `src/Verifier/IdentityReports.php` (`shown`), `src/Verifier/Verifier.php`, `README.md` (the `identities()` example), `tests/Unit/Cawg/IdentityTextTest.php`, SPEC-095 amendment 35, `CHANGELOG.md`, `notes/step-687-explanations-printable.md`, `NOTES.md`. Measured: red first (1 test); the README example run on the file with escapes in its common name; the corpus before/after, 3,924 and 2,616 runs a side (nothing moves).
- Step 688 (T2): `src/Verifier/IdentityReports.php`, a test in `tests/Unit/Cawg/IdentityTextTest.php`, SPEC-095 amendment 36, `CHANGELOG.md`, `notes/step-688-explanations-bounded.md`, `NOTES.md`. Measured: red first (1 test, a 60,033-byte explanation); the corpus before/after, 3,924 runs a side (nothing moves).
- Step 689 (S1): `src/Cawg/IcaCredentialCheck.php`, `tests/Unit/Cawg/IcaUntrustedIssuerTest.php`, `tests/Unit/Cawg/IcaTrustTest.php` (AC6 pinned the old codes), SPEC-095 amendment 37, `CHANGELOG.md`, `notes/step-689-unverifiable-issuer-untrusted.md`, `NOTES.md`. Measured: red first (2 data sets); c2patool 0.29.1 on `invalid_issuer_did.jpg` and `unsupported_did_method.jpg` (only `cawg.ica.invalid_issuer`); the corpus before/after, 3,924 runs a side (6 runs move: the two images under 3 settings, by one code, state unchanged).
- Step 690 (S2): `src/Cawg/Labels.php` (new, internal), `src/Cawg/IcaCredentialCheck.php`, `src/Cawg/IdentityAssertion.php`, `tests/Unit/Cawg/LabelsTest.php`, `tests/Unit/Cawg/IdentityEnvelopeTest.php` (amendment 12 pinned a one-character role), SPEC-095 amendment 38, `CHANGELOG.md`, `notes/step-690-labels.md`, `NOTES.md`. Read: CAWG 1.4 §5.3 and §5.1.2 from the specification's source at tag `v1.4` (with `gh api`), §8.1.2.5 from the local copy; c2pa-rs 0.92.1 `ica_credential.rs` (NonEmptyString only). Measured: red first (14 of 19); `pest --parallel` 2,464 passed, 1 skipped; the corpus before/after, 3,924 runs a side (nothing moves). Open for Maurice: ASCII for alphanumeric; a digit may begin a component.
- Step 691 (S3): `src/Cawg/IcaCredentialCheck.php`, `src/Cawg/X509IdentityCheck.php`, `tests/Unit/Cawg/IdentityProtectedTimeStampTest.php`, `tests/Unit/Cawg/IcaTimeStampTest.php` (the both-headers test followed the old rule), SPEC-095 amendment 39, SPEC-096 amendment 15, `CHANGELOG.md`, `notes/step-691-time-stamp-unprotected.md`, `NOTES.md`. Read: c2pa-rs 0.92.1 `crypto/cose/sigtst.rs` (unprotected only); `src/Cose/CoseSign1.php` (the claim's, unprotected only). Measured: red first (2 tests: the old code judged a protected sigTst2, invalid and mismatch); the corpus before/after, 3,924 and 2,616 runs a side (nothing moves); `pest --parallel` 2,466 passed, 1 skipped. Decided by Maurice: S2's two readings (ASCII alphanumeric; a label component may begin with a digit), recorded in SPEC-095 amendment 38's step.
- Step 692 (S4): `src/Cawg/IcaCredentialCheck.php` (`dateTime`, `LEAP_SECOND_DAYS`), `tests/Unit/Cawg/IcaDateTimeTest.php`, SPEC-095 amendment 40, `CHANGELOG.md`, `notes/step-692-rfc3339-ranges.md`, `NOTES.md`. Measured: red first (8 of 14); the leap-second list compared with `/usr/share/zoneinfo/leapseconds` (equal, 27 days); the corpus before/after, 3,924 runs a side (nothing moves); `pest --parallel` 2,480 passed, 1 skipped.
- Step 693 (P2): `src/Verifier/IdentityReports.php`, `src/Verifier/IdentityReport.php` (docblock), `tests/Unit/Verifier/IdentityReportDatesTest.php`, SPEC-097 amendment 5, `CHANGELOG.md`, `notes/step-693-vc11-dates.md`, `NOTES.md`. Measured: red first (null, null for a 1.1 credential); the corpus before/after, 3,924 runs a side (nothing moves); `pest --parallel` 2,481 passed, 1 skipped.
- Step 694 (S5, P1; record only, as Maurice asked): SPEC-096 amendment 16, SPEC-008 amendment 5, `notes/step-694-recorded-limits.md`, `NOTES.md`. Reasoned: `X509IdentityCheck::checked` (an unreadable certificate gives `cawg.x509.credential.untrusted` and no signature check); grep of c2pa-rs 0.92.1 `crypto/cose` and `identity` for `crit` (no use). Not measured: such a file cannot be made without a key. No code changed.
- Step 695 (third review, finding A): `src/Trust/OcspCheck.php` (`pool`, `segment`, bounded `evidence` and `joined`, a reading kept per response, certificate and issuer), `src/Trust/OcspMemo.php` (new), `src/Trust/ChainCheck.php` (`walk` takes the store's responses), `src/Cawg/X509IdentityCheck.php`, `src/Cawg/X509RevocationMemo.php` (new), `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php`, `tests/Unit/Trust/ManyResponsesTest.php`, SPEC-066 amendment 4, SPEC-096 amendment 17, `CHANGELOG.md`, `notes/step-695-every-response-read.md`, `NOTES.md`. Asked: "kan je nog een review doen, want het moet wel een veilige verifier zijn", then "ja, bouw eerst de OCSP-fix en dan de rest". Measured: the reviewer's probe reproduced (5 responses: `cawg.identity.trusted`); red first (9 of 12: the signer, the CA and the leaf behind 4, 5 and 40 others); 1,300 identities × 38,000 responses 6.4 s before the memo, 1.2 s after; 1,000 signers × 38,000 responses 0.13 s with the memo; the corpus before/after, 3,924 and 2,616 runs a side (nothing moves); `pest --parallel` 2,493 passed, 1 skipped.
- Step 696 (third review, finding B2): `src/Cawg/X509IdentityCheck.php` (`untrusted()`), `src/Trust/OcspCheck.php` (a response about another certificate named as such), `bin/make-x509-ca-chain.php` (new), `tests/Fixtures/x509/ca-chain/` (new: payload, two identities, two responses, the root), `tests/Fixtures/x509/README.md`, `tests/Unit/Cawg/X509CaWithoutAnchorTest.php` (new), `tests/Unit/Cawg/X509FixturesTest.php` (the key check reads subfolders), SPEC-096 amendment 18, `CHANGELOG.md`, `notes/step-696-revoked-ca-without-anchor.md`, `NOTES.md`. Asked: "ga door met de uitleg van de ingetrokken CA", then "ja, akkoord, bouw B2 met de CA-controle zonder anker". Measured: before the fix `x509-ocsp-ca.png` with `x509-none` was `Valid` with the explanation "response 0 answers about no certificate in this chain"; red first (5 of 7 new cases), green after; the corpus before/after, 3,927 and 2,618 runs a side, no state moves; the 56 moved runs of the main set inspected, explanation text only; `pest --parallel` 2,499 passed, 1 skipped; PHPStan clean.
- Step 697 (third review, finding B3): `src/Cawg/IdentityEnvelopeCheck.php` (`WeakMap` per Manifest), `src/Cawg/BitstringStatusList.php` (the keys in the key), `src/Cawg/X509RevocationMemo.php` and `src/Trust/OcspMemo.php` (`for()`), `src/Cawg/X509IdentityCheck.php`, `src/Trust/OcspCheck.php`, `tests/Unit/Cawg/CacheKeyTest.php` (new), SPEC-095 amendment 41, `CHANGELOG.md`, `notes/step-697-cache-keys.md`, `NOTES.md`. Asked: "ja, bouw eerst de OCSP-fix en dan de rest". Measured: red first (all 6 new cases: the label-keyed claim entries, the key-less list read, the X.509 memo for the leaf and the CA, the OCSP memo), green after; a comparison of an unchanged 38,000-entry list 1,300 times 0.000 s; the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,505 passed, 1 skipped; PHPStan clean. Found while measuring: the X.509 path of step 695 joins every reason of the store's responses into each identity's explanation (6.6 s for 1,300 identities × 38,000 responses), fixed in step 698.
- Step 698 (found while building step 697): `src/Cawg/X509IdentityCheck.php`, `src/Cawg/X509RevocationMemo.php`, `src/Trust/OcspCheck.php` (`MAX_SHOWN` public), `tests/Unit/Trust/ManyResponsesTest.php` (one case), SPEC-096 amendment 19, `CHANGELOG.md`, `notes/step-698-explanation-bounded.md`, `NOTES.md`. Measured: red first (40 reasons named, not 16); the reviewer's files: cs-1300-0 1.19 s, cs-1300-38000 6.6 s before and 1.34 s after, cs-0-60000 0.22 s; the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,506 passed, 1 skipped; PHPStan clean.
- Step 699 (third review, finding C1): `src/Cawg/X509IdentityCheck.php` (`timeStamp()` reads both buckets again), `tests/Unit/Cawg/IdentityProtectedTimeStampTest.php` (the X.509 case: either bucket, both malformed), SPEC-096 amendment 20, `CHANGELOG.md` (the step 691 entry narrowed to ICA), `notes/step-699-x509-either-bucket.md`, `NOTES.md`. Asked: "ja, bouw eerst de OCSP-fix en dan de rest". Reasoned: CAWG 1.4 §8.2.1 (the union of both buckets, "a header MAY appear in either bucket"). Measured: red first (the moved token gave no code), green after (moved: `cawg.x509.time_stamp.mismatch`; in both: `.malformed`); the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,506 passed, 1 skipped; PHPStan clean.
- Step 700 (third review, finding C2): `src/Cawg/IdentityAssertion.php` (no label check on a role), `src/Cawg/Labels.php` (`ROLES` removed), `tests/Unit/Cawg/LabelsTest.php`, `tests/Unit/Cawg/IdentityEnvelopeTest.php`, SPEC-095 amendment 42, `CHANGELOG.md` (the step 690 entry narrowed), `notes/step-700-role-as-written.md`, `NOTES.md`. Asked: "ja, bouw eerst de OCSP-fix en dan de rest". Reasoned: CAWG 1.4 §5.1.2 ("subject to the restrictions described in" §5.3), §9 (`cbor.invalid` for the CDDL `identity` rule). Measured: red first (both changed cases), green after; the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,506 passed, 1 skipped; PHPStan clean.
- Step 701 (third review, finding C3): `src/Cawg/IcaCredentialCheck.php` (`trust()` told when no key was had; the key reading simplified), `tests/Unit/Cawg/IcaUnverifiableIssuerTest.php` (new), `tests/Unit/Cawg/IcaDidWebFileTest.php`, `IcaDidWebTest.php`, `IcaTrustTest.php` (the code added where they pinned the list), SPEC-095 amendment 43, `CHANGELOG.md`, `notes/step-701-unverifiable-issuer.md`, `NOTES.md`. Asked: "ja, bouw eerst de OCSP-fix en dan de rest". Measured: red first (2 of 3 new cases; the third, a document given, is the guard), green after; the corpus before/after, 3,927 and 2,618 runs a side: only `ica/ica-did-web.png` under the listed settings moves (one code added, state `Invalid` both); `pest --parallel` 2,509 passed, 1 skipped; PHPStan clean.
- Step 702 (third review, the points to record): `specs/SPEC-095-cawg-identity-claims-aggregation.md` (open questions 5–7), `specs/SPEC-066-revocation-beyond-the-staple.md` (open questions 3–4), `notes/step-694-recorded-limits.md` (one sentence corrected), `notes/step-702-recorded.md`, `NOTES.md`. Docs only. Reasoned: CAWG 1.4 §8.1.2.5 and the glossary's "natural language string"; VC data model 1.1 `issuanceDate` as an XML Schema dateTime; §8.1.2.5.2's `uri` example; `src/Trust/ChainCheck.php` (the claim signer's walk is offered the signature's `rVals` only). Decided by Maurice: on 2026-12-29 the X.509 CA check without an anchor (step 696), the C2PA signer's as a later step of its own.
- Step 703 (SPEC-095 open question 5): `src/Cawg/IcaCredentialCheck.php` (`naturalLanguage()`, `LANGUAGE_TAG`), `src/Verifier/IdentityReports.php` (`providerName()`), `tests/Unit/Cawg/IcaProviderNameTest.php` (new), SPEC-095 amendment 44, `CHANGELOG.md`, `notes/step-703-provider-name.md`, `NOTES.md`. Asked: "ja, versoepel provider.name en de VC 1.1-datums". Reasoned: CAWG 1.4 §3 (natural language string), §8.1.2.5; VC data model 2.0 §11.1 (read from w3.org/TR/vc-data-model-2.0); RFC 5646 §2.1. Measured: red first (the five map forms and the report case), green after; one test case of mine was wrong (`english` is a well-formed BCP 47 tag, 4–8 letters), replaced by `en_GB`; the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,529 passed, 1 skipped; PHPStan clean. Decided by Maurice: take the language map forms.
- Step 704 (SPEC-095 open question 6): `src/Cawg/IcaCredentialCheck.php` (`xmlDateTime()`), `tests/Unit/Cawg/IcaXmlDateTimeTest.php` (new), `tests/Unit/Cawg/IcaCredentialTest.php` (two cases), SPEC-095 amendment 45, `CHANGELOG.md`, `notes/step-704-vc11-dates.md`, `NOTES.md`. Asked: "ja, bouw de VC 1.1-datums zo". Reasoned: VC data model 1.1 §4.6 and §4.8 (read from w3.org/TR/vc-data-model-1.1: "[XMLSCHEMA11-2] combined date-time"); VC 2.0 §4.9 (`dateTimeStamp`, zone required); XML Schema 1.1 §3.3.7. Measured: red first (23 cases), green after, the data model 2.0 guard green before and after; the corpus before/after, 3,927 and 2,618 runs a side, nothing moves; `pest --parallel` 2,553 passed, 1 skipped; PHPStan clean. Decided by Maurice: read the 1.1 dates as XML Schema, a value without a zone at the instant least in the credential's favour.
- Step 705 (SPEC-066 open questions 3 and 4): `src/Trust/ChainCheck.php` (`checkWithAnchor()` takes the store's responses and a memo; `revokedCa()`), `src/Trust/OcspMemo.php` (`cas`), `src/Verifier/Verifier.php`, `src/Verifier/IngredientManifestCheck.php`, `bin/make-revocation-ca-store-variants.php` (new), `tests/Fixtures/revocation-ca-store/` (4 probes, root, settings, README), `tests/Fixtures/c2patool/revocation-ca-store/` (4 answers), `tests/Unit/Verifier/CaInStoreRevocationTest.php` (new), SPEC-066 amendment 5 and open questions 3–4, `CHANGELOG.md`, `notes/step-705-ca-in-the-store.md`, `NOTES.md`. Asked: "ja, bouw 705 en leg open vraag 3 vast". Reasoned: C2PA 2.4 §15.9; `ChainCheck::checkWithAnchor()` offered the walk no store responses. Measured: the probes made with c2patool 0.29.1 (keys deleted); before the fix `ca-store-revoked` and `ca-store-own` `Trusted` here, c2patool 0.29.1 `Trusted` on all four; red first (2 of 7), green after; `cs-1300-38000.png` (1,300 signers, 38,000 responses) 1.32 s before, 1.29 s after; the corpus before/after, 3,939 and 2,626 runs a side, nothing moves (its settings do not anchor the probes' root); `pest --parallel` 2,560 passed, 1 skipped; PHPStan clean. Decided by Maurice: build open question 4; open question 3 not built.

- Step 706 (SPEC-095 open question 7): `tests/Unit/Cawg/IcaCredentialTest.php` (one case: the example's `uri`), SPEC-095 open question 7 status, `notes/step-706-uri-example.md`, `NOTES.md`. Asked: "ja, leg vraag 7". Reasoned: CAWG 1.4 §8.1.2.5.2 (the example `named-actor-site.example`, no scheme; the text asks for "a valid URI"). Measured: with `isUri()` temporarily accepting the example the case failed (1 failed, 18 passed), restored 19 passed; `pest --parallel` 2,560 passed, 1 skipped; `bin/spec-check.php` OK. No code changes. Decided by Maurice: the example stays refused.
- Step 707 (prepare 0.14.0): `CHANGELOG.md` (the Unreleased section dated 0.14.0 with a new opening; the stale *Changed* bullet on refusals removed; the `c2patool` bullet updated), `README.md` (tag sentence, *Status*, two "not in a release yet" notes), `SECURITY.md` (38 cases; steps 695 and 705 counted; the unreleased identity faults listed), `docs/comparison.md` (one row), `src/Verifier/Verifier.php` (`VERSION` 0.14.0), `notes/step-707-prepare-0.14.0.md`, `NOTES.md`. Asked: "push 706 en bereid 0.14.0 voor". Measured: against a `v0.13.2` worktree with a copied `vendor/` (each side printed its own `src/`), every fixture in four trust configurations as a report and as crJSON, `--at 2026-12-29T12:00:00Z`: 1,455 files, 10,166 runs a side, no exception, no exit 2, 818 runs differ in 119 files, 39 verdicts move (15 ICA and 22 X.509 or `c2pa-rs` identity files from refused to `Valid`/`Trusted`; `ca-store-revoked` and `ca-store-own` `Trusted` → `Valid`), 80 files text only (five non-CAWG ones diffed in full: step 696's wording); `bin/fuzz.php 706 5` 1,590 runs, 0 faults, 30 suspects, 29 the same under `v0.13.2`, the thirtieth (`C_with_CAWG_data.jpg`, a block in a certificate signature of the time-stamp token) read byte for byte and against `c2patool` 0.29.1 (`Valid`); `bin/fuzz.php 707 20 --trust` over the CAWG and revocation folders 1,360 runs, 0 faults, 0 suspects, 0 raised; 277 recorded `c2patool` 0.29.1 answers for identity files run here, 168 the same state, the rest grouped against `docs/comparison.md`; `pest --parallel` 2,560 passed, 1 skipped; `bin/api-check.php` 305 symbols, matches; `bin/package-check.php` 871 files, 8.0 MB; PHPStan, Pint, `bin/spec-check.php` clean. Reasoned: which faults count in `SECURITY.md` (released code, a wrong `Trusted` of the file). Decided by Maurice: none in this step.
- Step 708 (a review of steps 703–705 before the tag): `src/Asn1/Der.php` (`time()` by `DateTimeImmutable`), `src/Cawg/IcaCredentialCheck.php` (`xmlDateTime()` likewise), `tests/Unit/Asn1/DerReaderTest.php`, `tests/Unit/Trust/CertificateValidityTest.php`, `tests/Unit/Cawg/IcaXmlDateTimeTest.php`, `tests/Unit/Cawg/IcaCredentialTest.php`, SPEC-016 amendment 9, SPEC-095 amendment 46, `CHANGELOG.md`, `README.md`, `SECURITY.md` (39 cases), `notes/step-708-year-as-written.md`, `NOTES.md`. Asked: "is er nog een review nodig?", then "ja, laat 703 tot en met 705 reviewen" and "ja, bouw 708 en tel de DER-lezer mee". The review was a Claude Code subagent given the three commits and the specifications only. Measured: `gmmktime(0,0,0,1,1,50)` gives 2050-01-01; `Der::time()` on `00501231235959Z` gave 2556143999, `xmlDateTime('0050-01-01T00:00:00Z')` 2050-01-01; the new tests red (13 failed, the 2050 case passed), then green; this tree against a `5be8476f` worktree with a copied `vendor/`, 10,166 runs a side, 0 differ; `pest --parallel` 2,574 passed, 1 skipped; spec-check, api-check, PHPStan, Pint clean. Reasoned: the effect on OCSP `nextUpdate` and `revocationTime` (`revokedAt <= $time`) and on a certificate's `notAfter`, from the code; the first release affected (OCSP times from `0.1.0`, a certificate's validity from `0.2.3`, by `git grep` on the tags). Decided by Maurice: build 708; count the DER reader's case in `SECURITY.md`.
- Step 709 (the release date): `CHANGELOG.md` (0.14.0 dated 2026-12-30), `notes/step-709-release-date.md`, `NOTES.md`. Asked: "ja, zet de datum op 30 december en tag v0.14.0". Measured: nothing beyond the checks before the tag. Reasoned: only the CHANGELOG carries the release date; the dates in `SECURITY.md` are days of finding. Decided by Maurice: the date 2026-12-30 and the tag v0.14.0.
- Step 710 (0.14.0 released): `notes/step-710-release-0.14.0-released.md`, `NOTES.md`. Asked: "ja, maak ook de GitHub-release", then "schrijf de released-note". Produced before this step, on his word: tag `v0.14.0` (annotated, on `a1500d00`) and the GitHub release `v0.14.0`. Measured: CI on the tag, run 52767309056, 9 of 9 success; Packagist lists `v0.14.0` at `a1500d00`; in a fresh project with its own empty Composer cache `composer require provemark/c2pa-verifier:^0.14` gives `v0.14.0` at `a1500d00`, 874 files, `Verifier::VERSION` 0.14.0 from the package; its `vendor/bin/c2pa-verify` on `C_with_CAWG_data.jpg`, `adobe_connected_identities.jpg` and `pad1_invalid.jpg`, with `--at 2026-12-30T12:00:00Z`, byte for byte as `bin/c2pa-verify` here. Reasoned: none. Decided by Maurice: the GitHub release; no advisory ("push 710, geen advisory").
