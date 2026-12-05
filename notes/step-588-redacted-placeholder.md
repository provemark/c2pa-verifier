# Step 588 — A zeroed Redaction UUID box is a redaction (SPEC-035 amendment 8)

*2026-12-05.* Built from the amendment of step 587, approved by Maurice
("akkoord, letter van 2.5"), with open question 5 answered: the letter of
C2PA 2.5.

## What changed

C2PA 2.5 §14.10.3 lets a redacted assertion stay in the store, its content
replaced by one UUID content box with the C2PA Redaction UUID and only
zeros. `Manifest::withRedactions()` now sets such a box aside when its URI
is redacted with effect: the assertion store and the manifest box lose it
as a child (`Superbox::withChildren()`), and the assertion map loses its
label. Every check then sees what it sees for a removed box. The bytes, and
so every hash over the manifest, are untouched: a superbox's payload is
read from the store, not rebuilt from its children.

Not a placeholder, and judged as before: another UUID (stricter than
`c2patool`, which accepts any), a non-zero byte, a second content box, or
the placeholder shape at a URI nothing redacts.

## Fixtures

`bin/make-redaction-uuid-variants.php` plants the box in
`redactions/redacted-with-action.png` without re-signing: the child's COSE
`pad`, an unprotected header outside the signature, shrinks by the bytes
the new box takes. Four files in `tests/Fixtures/redaction-uuid/`; the
zeroed and non-zero ones are byte-identical to the probes of step 586.

## Tests, red before green

`tests/Unit/Manifest/RedactedPlaceholderTest.php` (group SPEC-035):

- AC13 red before the code ("Failed asserting that two strings are
  identical": `Invalid`, not `Trusted`), green after.
- AC14 and AC15 were green before the code and stay green: they pin what
  must not change (the non-zero box, another UUID, the shape where nothing
  is redacted). The first run had all four red because the test took the
  parent as `manifests[0]` in an array keyed by label; fixed before the
  code was written.

## Measured

- `c2patool` 0.29.0 on the four files: `Trusted`, `Invalid`
  (`assertion.notRedacted`), `Trusted`, error ("required JUMBF box not
  found"), recorded under `tests/Fixtures/c2patool/redaction-uuid/`.
- AC16: the corpus script over `tests/Fixtures` (no settings and
  `trust/full.settings.json`) on the tree before (a worktree of `e3ab902`
  with `vendor/` copied, not linked) and after: 2,286 shared runs, none
  moved; the 8 new runs are the new files. Checked that the before tree ran
  the old code: it says `Invalid` for `zeroed.png`, the after tree
  `Trusted`.
- `composer check` and `pest --parallel`: 1,816 passed, 1 skipped.
