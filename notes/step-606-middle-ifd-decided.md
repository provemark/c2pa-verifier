# Step 606 — A tag in a middle IFD stays ignored (SPEC-093 amendment 4)

*2026-12-09. A decision; no code or test changes.*

## The question

Step 601 left one question open. A tag 52545 in a middle IFD, **beside**
one in the last or the first IFD, is ignored. This follows from open
question 2 (a middle IFD is not looked at, as in `c2pa-rs`). Should that
case be refused instead?

## Decided by Maurice: no

- **It cannot give a wrong `Valid`.** The middle IFD and whatever its tag
  points to are covered by the data hash like any other bytes, so any
  change to them breaks the binding.
- **Refusing it would read a middle IFD after all**, which open question 2
  decided against. It would also make this verifier stricter than
  `c2pa-rs` on a file that no measured tool writes.
- **Measured (step 595):** `c2patool` 0.29.0 and 0.28.1 put the tag in
  IFD 0 for one page, and in an IFD of its own at the end for more. No
  fixture and no corpus file has a tag in a middle IFD beside another.

## Changed

- `specs/SPEC-093-tiff.md`: amendment 4.
- `notes/step-601-tiff-built.md`: the open question is marked as decided.
- `bin/spec-check.php`: OK.
