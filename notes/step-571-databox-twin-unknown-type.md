# Step 571 — A data box twin of unknown type (SPEC-067 amendment 2)

*2026-12-04. From the review of `src/` since v0.10.0.*

## The finding

The review of 2026-12-04 reproduced a way around SPEC-067 AC5, which says
that two boxes under one label resolve to nothing. The parser keeps a
superbox of an unknown type UUID as an `UnknownBox` (C2PA 2.4 §11.1.2:
"skip over and ignore"), and `IconReferenceCheck::dataBox()` counted only
`Superbox` children. So a second `c2pa.data` box of unknown type was
never counted, the real box was hashed, and the file stayed `Trusted`.

The c2db store is not covered by the claim, so anyone can insert such a box
without breaking a signature. Nothing wrong was hashed: the box the icon
was checked against is the real one. The risk is a renderer that takes the
first box with the label, which is then the attacker's. `c2patool` 0.29.0
says `Trusted` too, but it checks no data box at all.

## The fix

`dataBox()` now counts every child carrying the label, `Superbox` and
`UnknownBox` alike, for the `c2pa.databoxes` store and for the box
inside it. A box resolves only when exactly one child has the label and
that child is a superbox (for the store: of the `c2db` type). Approved by
Maurice as SPEC-067 amendment 2.

## Measured

- Fixture: `databox-twin-unknown-uuid.png`, from
  `bin/make-databox-variants.php` (new variant). A copy of `c2pa.data`
  with its type UUID set to `AB…AB` and its last byte changed is inserted
  before the real box. The signature's unprotected `pad` shrinks by the
  same length, so the store keeps its length and the claim, its signature
  and the PNG's hard binding are untouched. The four existing variants come
  out byte for byte as before. SHA-256 `90d23ca9f788c920212a3ecf0fb5c9a2cb766abab6a9835c1b4a0d0cc6f4d5ff`.
- Before the fix: `Trusted` here, `Trusted` in `c2patool` 0.29.0.
  After: `Invalid`, `assertion.missing` on the icon.
- Tests: three new, the first two seen red, then 23/23 in the SPEC-067
  group.
- Mutations (4, each reverted): not counting unknown boxes, not checking
  the store's type, and not checking the count all turn tests red. Dropping
  the store's `instanceof Superbox` check stays green: an `UnknownBox`
  has no description, so PHP warns and the type comparison still fails.
  The check prevents a warning, not a wrong answer.
- Corpus before and after (`corpus-norm241.php`, a worktree at
  `91715b6` with its own `vendor/`): 2,280 runs equal; only the new
  fixture is added.

## Not done

- The reviewer's second, unreproduced suspicion (an icon URL without the
  leading slash, `self#jumbf=c2pa/…`, is `assertion.missing` for a data
  box) fails closed, so it can give a false `Invalid`, never a false
  `Valid`. There is no signed file to measure it with.
