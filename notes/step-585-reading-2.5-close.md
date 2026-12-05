# Step 585 — Reading C2PA 2.5: what was dropped, the tally, the decisions

*2026-12-05.* The last step of the 2.5 reading (steps 579 to 585). Docs only.

## What was done

- **Dropped rules.** 80 normative sentences of 2.4 have no identical
  sentence in 2.5. Each was matched to its nearest 2.5 sentence and read.
  Almost all moved or were reworded. Ten changed what a validator meets;
  none makes this verifier more lenient than 2.5. The one with an effect
  is S4 (text wrappers and several stores: 2.5 says "no manifests", this
  verifier says `Invalid`).
- **The waiting list.** Five rows added to `docs/milestones.md`, *C2PA
  2.5: what waits for `c2pa-rs`*: the segment hash as a binding and as a
  forbidden label, `claim.actions.missing`, the `processStart` check, and
  linked resource integrity. `c2pa-rs` 0.92.1 applies none of them, so the
  verdict here equals `c2patool`'s.
- **The tally.** 314 table rows in `docs/reading-c2pa-2.5.md`: 168
  covered, 25 partial, 9 waiting, 34 by design, 59 n/a, 2 gaps (issues #7
  and #8), 11 grouped "as in the 2.4 reading", 6 pointing at S1 to S4.
  No row gives a wrong `Valid` or `Trusted` under 2.5.
- **The four decisions**, set out with advice for Maurice: S1 keep
  (profile above the signer), S2 follow 2.5 for label 33 protected beside
  an unprotected `"x5chain"`, S3 probe first (zeroed redaction box), S4
  measure `c2patool` first (several stores or wrappers).

## Measured and reasoned

- Measured: the nearest-sentence match of the 80 dropped sentences; the
  verdict column of every table in the 2.5 reading, counted by keyword.
- Read: each dropped sentence against its 2.5 neighbour and the code
  named in the earlier steps.
