# Step 611 — SPEC-094 drafted: the multi-asset hash

*2026-12-16. A draft; no code.*

A file can be several files in a row: a Pixel 10 photo is a JPEG, a gain
map and sometimes a video. Its manifest has a hash over the whole file and
a list of the parts (`c2pa.hash.multi-asset`), each with its own hash and
marked optional or not. When the whole-file hash fails, C2PA 2.4 §15.12.4
sends the validator to the list. This verifier does not read it, so a photo
without its optional part is `Invalid` here and `Trusted` in `c2patool`
0.29.1.

Issue #7 was parked on 2026-10-23 because there was no oracle, no writer,
and, it was thought, no access to the other asset. 0.29.1 is the oracle.
The Pixel file that has been in the corpus since step 46 is the writer, and
its second part is optional. All parts are in the one file.

## Measured

Seven variants of that file, and nine of the samples in `c2pa-rs` issue
1890, under `c2patool` 0.29.1 with the C2PA trust lists as anchors; the
corpus file's seven, and the two samples with optional parts removed, here
too. SPEC-094's *References* has the table. `c2patool` accepts a file only
when optional parts are gone from the end and all the rest is untouched.

## Open

Three questions block approval: which codes a failed list reports, how a
missing part is shown, and what a form that is not read reports.
