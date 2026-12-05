# Step 593 — The C2PA 2.5 reading after the four decisions

*2026-12-05. Documentation only.* Steps 588, 590 and 592 built S3, S2
and the text part of S4. The reading (`docs/reading-c2pa-2.5.md`) still
described the state before them, and so did one row of
`docs/milestones.md`.

## What changed

- The verdict and "here" columns of the rows the builds touch:
  §13.2/§13.5, §13.5.1.1 (S1's note), §14.5.1, §14.5.2.6, §14.10.3,
  §14.12.1.3.1 to .3, §8.8, A.8.4 and the dropped 2.4 §15.12.1.3 rule.
- A new subsection, *After the decisions (step 593)*, with the tally of
  step 585 recounted for those rows: covered 168 → 174, partial 25 → 23,
  by design 34 → 36, candidate 6 → 0; the total stays 314.
- `docs/milestones.md`, the §13.2/§13.5 row of *what waits for
  `c2pa-rs`*: the label rule as built in step 590.

## Measured and reasoned

- Measured: the verdict keywords of every table before and after the
  edit, with a scratch script counting by first keyword; the deltas match
  the moves listed (its absolute counts differ from step 585's because it
  also counts tables 585 left out, so only the deltas were used).
- Reasoned: which rows each build touches, from the rows that named S1
  to S4.
- Also: the CI of step 592 (`d8e6a9d`) completed green, nine jobs.
