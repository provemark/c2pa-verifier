# Which manifest's hard binding speaks for the asset (steps 616 and 617)

Made by `bin/make-binding-kind-variants.php <c2patool-0.29.1>` and signed
under a throw-away root (`probe-root.settings.json`; the keys were deleted).
`c2patool` 0.29.1's answers are under `../c2patool/binding-kind/`.

- `box-`, `bmff-` and `instance-mismatch`: a manifest whose `c2pa.hash.data`
  matches is the parent of one whose own binding (a box hash, a BMFF hash, a
  `c2pa.hash.data__1`) does not. `-updated` has an update manifest on top.
  All six are `Invalid`.
- `box-match`, `box-match-updated`: one manifest with a box hash that
  matches, alone and updated. Both `Trusted`.
- `box-gathered`: the same box hash, listed only in `gathered_assertions`.
- `list-one-file`, `list-fragments`: a BMFF hash that fails beside a list of
  parts that covers the file; the second in the form of an init segment.
