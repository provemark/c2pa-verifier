# Step 592 — A cut or doubled text wrapper is no manifest

*2026-12-05.* Builds SPEC-060 amendment 4 (approved by Maurice van Loon
on 2026-12-05), the text part of decision S4 of the C2PA 2.5 reading.

## What changed

`PlainTextManifestStoreExtractor::scan()` follows C2PA 2.5 §14.5.2.6 and
A.8.4.2, as `c2pa` 0.92.1 (`plain_text_io.rs`, `decode_frame()`) does:

- A valid wrapper is a candidate whose run holds the magic, version 1
  and the declared length. Any other candidate is ignored; its bytes stay
  text, inside the data hash.
- None, or more than one valid wrapper: no manifest. The second is
  counted with `skipSelectors()`, never held.
- The one valid wrapper's store is judged as a store: under 8 bytes, or an
  LBox that differs from the length field, stays `Invalid` with
  `manifest.text.corruptedWrapper` (Maurice's choice: keep the 2.4 code;
  2.5 names none).
- Unchanged: the store bound, the memory budget and the padding bound
  are `general.error`. A candidate over the store bound is refused before
  its validity is known.
- `manifest.text.multipleWrappers` is no longer emitted; the `StatusCode`
  case stays (contract).

## Measured

- Tests seen red before the code: eight of the new or changed tests in
  `tests/Unit/Verifier/PlainTextTest.php` (AC4, AC5 ×2, AC6 ×2, AC7, and
  the two amendment-2 cases now under amendment 4) failed; the two
  corrupted-wrapper guards (`length-too-long`, a length under 8) passed
  before and after. After: 76 passed.
- Every fixture with text on, old tree (worktree, `vendor/` copied) and
  new: 1,184 files each; five moved, exactly those AC4 to AC7 name:

  | file | before | after |
  |---|---|---|
  | `text/two-wrappers.txt` | `Invalid`, `manifest.text.multipleWrappers` | no manifest |
  | `text/version-2.txt` | `Invalid`, `manifest.text.corruptedWrapper` | no manifest |
  | `text/cut-in-store.txt` | the same | no manifest |
  | `text/letter-in-run.txt` | the same | no manifest |
  | `text/bad-then-good.txt` | the same | `Invalid`, `assertion.dataHash.mismatch`, `claimSignature.validated` |

  These now match `c2patool` 0.28.1's text build (step 586).
  `length-too-long.txt` stays `Invalid` (`c2patool`: `Valid`). Text is
  opt-in, so a run without text cannot move.

## Reasoned

No file becomes `Valid` or `Trusted`: an ignored candidate is hashed as
text, so a broken candidate beside a signed wrapper fails the hash; none
or two valid wrappers give no manifest, which removing the wrapper gives
anyway. 2.5's optional "fragment" hint is not built (it would need a
report field).
