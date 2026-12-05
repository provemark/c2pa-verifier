# Step 579 — Reading C2PA 2.5: the rows that carry over

*2026-12-05.* Maurice asked whether this verifier meets the newest
specification. 2.5 had been read only where its own change list pointed
(steps 416 to 418), and step 578 showed that this misses things. He agreed
to a whole reading of 2.5 in six steps, built as a difference on the 2.4
reading ("akkoord, begin met stap 579"). This step sets the document up and
carries over every row whose text did not change. Nothing in `src/` moves.

## What was done

`docs/reading-c2pa-2.5.md`. The 2.5 and 2.4 HTML pages were fetched on
2026-12-05 and turned into text, section by section, by a scratch script.
A section's text includes its subsections. Section numbers, punctuation and
case are taken out before comparing, so a cross-reference that only moved
does not count. A row of `docs/reading-c2pa-2.4.md` carries over only when
its section's text is identical to exactly one section of 2.5; its verdict
and evidence are copied word for word, with the 2.5 section in front.

The first attempt compared only the sentences with *shall*, *should*,
*must* or *required*. A hand check of ten rows showed why that is not
enough: a rule such as "an `icon` is a hashed URI" sits in a sentence
without any of those words. The second attempt missed sections that hold
only subsections (§15.2.2 in 2.4). The third, used here, compares whole
sections with their subsections.

## Measured

- The pages: 2.5 `9a6f89ce…c7d6`, 2.4 `46b1fab9…f7f0`. The 2.4 page hashed
  `d55caebd…d26d` on 2026-10-09, so it has been edited since; today's copy
  is used for the comparison.
- 609 numbered sections in 2.4, 221 identical in 2.5, none ambiguous.
- 566 rows with a section number: 147 carried (98 covered, 21 by design,
  21 n/a, 7 partial, no candidate), 419 to read again.
- The sentence count: 1,005 unchanged, 152 changed, 440 new, 80 gone. It
  shows where the new text is, not which rows carry.
- Ten carried rows drawn at random, compared by hand with the 2.5 text of
  their section: all ten agree.

## Reasoned

- That a section whose text is identical apart from numbers holds the same
  rule. The method cannot see a cross-reference that now names a different
  rule, or a rule changed elsewhere and applied in an unchanged section;
  steps 580 to 583 read the changed chapters and cover that side.

## Next

Step 580: §12 and §13, cryptography and the trust model.
